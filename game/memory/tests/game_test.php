<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace vocabgame_memory;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\dictionary_ai;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_memory\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_memory\external\save_answers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\roundgame::class)]
/**
 * Tests for the memory game.
 *
 * @package    vocabgame_memory
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_memory\game
 * @covers     \vocabgame_memory\external\save_answers
 * @covers     \mod_vocab\roundgame
 */
final class game_test extends \advanced_testcase {
    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make an activity with three words that have approved entries, one that has none, and a memory game.
     *
     * @param array $config the settings of the game.
     * @param string $glosslang
     * @return game
     */
    protected function make_game(array $config = [], string $glosslang = 'ja'): game {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', [
            'course' => $course->id, 'wordlang' => 'en', 'glosslang' => $glosslang,
        ]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($this->vocab->id, ['big', 'cold', 'happy', 'new']);
        $senses = [
            ['word' => 'big', 'gloss' => '大きい', 'synonym' => 'large', 'antonym' => 'small'],
            ['word' => 'cold', 'gloss' => '寒い', 'antonym' => 'hot'],
            ['word' => 'happy', 'gloss' => '幸せな', 'synonym' => 'glad'],
        ];
        foreach ($senses as $sense) {
            $vocabgenerator->create_dictionary_sense($sense + [
                'pos' => 'ADJ', 'meaning' => 'feeling or size', 'definition' => "The meaning of {$sense['word']}.",
            ]);
        }
        foreach (['vocab_senses', 'vocab_definitions', 'vocab_relationships'] as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($this->vocab->id, [progress::STAGE_LEARN => [1, 1]]);
        $id = progress::add_game_instance($this->vocab->id, 'memory', progress::STAGE_LEARN, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($this->vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Get what each word is matched with on a board.
     *
     * @param array $data from game::export_round().
     * @return string[][] word => [label, text]
     */
    protected function get_matches(array $data): array {
        $words = array_flip($this->ids);
        $matches = [];
        foreach ($data['cards'] as $card) {
            if ($card['side'] === 'match') {
                $matches[$words[$card['wordinstanceid']]] = [$card['label'], $card['text']];
            }
        }
        ksort($matches);
        return $matches;
    }

    /**
     * Each word has two cards. The board is the same when it is shown again, and the student can change the matches.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game(['audio' => game::AUDIO_BROWSER]);
        $attempt = $game->get_round($this->userid);
        $data = $game->export_round($attempt);
        $this->assertCount(6, $data['cards']);
        $this->assertSame([3, 2, []], [$data['columns'], $data['rows'], $data['blanks']]);
        $this->assertSame($data, $game->export_round($game->get_round($this->userid)));
        $this->assertSame(
            ['mixed', 'gloss', 'definition', 'audio', 'synonym', 'antonym'],
            array_column($data['choices'], 'match')
        );
        $this->assertTrue($data['choices'][0]['selected']);
        $this->assertCount(3, array_unique(array_column($this->get_matches($data), 0)), 'Mixed matches are different.');

        $this->assertSame([
            'big' => ['Translation', '大きい'], 'cold' => ['Translation', '寒い'], 'happy' => ['Translation', '幸せな'],
        ], $this->get_matches($game->export_round($attempt, game::MATCH_GLOSS)));
        // There is no synonym of "cold".
        $this->assertSame([
            'big' => ['Synonym', 'large'], 'cold' => ['Translation', '寒い'], 'happy' => ['Synonym', 'glad'],
        ], $this->get_matches($game->export_round($attempt, game::MATCH_SYNONYM)));

        $data = $game->export_round($attempt, game::MATCH_AUDIO);
        $this->assertSame(['Audio', 'big'], $this->get_matches($data)['big']);
        $html = $OUTPUT->render_from_template('vocabgame_memory/memory', $data + ['regionid' => 'test']);
        $this->assertSame(6, substr_count($html, 'data-action="turnover"'));
        $this->assertSame(3, substr_count($html, 'data-audio="1"'));
    }

    /**
     * All the rows of a board have the same number of tiles, with at most two blank tiles.
     */
    public function test_grids(): void {
        $this->assertSame(range(1, game::MAX_WORD_COUNT), array_keys(game::GRIDS));
        $blanks = [];
        foreach (game::GRIDS as $pairs => [$columns, $rows]) {
            $blanks[$pairs * 2] = $columns * $rows - $pairs * 2;
        }
        $this->assertSame(
            [2 => 0, 4 => 0, 6 => 0, 8 => 1, 10 => 2, 12 => 0, 14 => 1, 16 => 0, 18 => 2, 20 => 0, 22 => 2, 24 => 0],
            $blanks
        );
        $this->assertSame(game::MAX_WORD_COUNT, $this->make_game(['wordcount' => 50])->get_word_count());
    }

    /**
     * Nothing on the board matches two words, unless there is nothing else.
     */
    public function test_choose_matches(): void {
        $sense = fn($gloss, $definition, $synonyms, $antonyms = []) => [
            'gloss' => $gloss, 'definition' => $definition, 'synonyms' => $synonyms, 'antonyms' => $antonyms,
        ];
        $words = [1 => 'big', 2 => 'Large', 3 => 'huge'];
        $senses = [
            1 => $sense('大きい', 'Not small.', ['large', 'great', 'grand']),
            2 => $sense('大きい', 'Of more than usual size.', ['big', 'great']),
            3 => $sense('巨大な', '', ['Great', 'enormous']),
        ];
        $choose = fn($wanted) => game::choose_matches($words, $senses, game::MATCHES, $wanted, 0);
        // The word "large" is on the board, and "great" goes with all the words.
        $this->assertSame(
            [1 => ['synonym', 'grand'], 2 => ['definition', 'Of more than usual size.'], 3 => ['synonym', 'enormous']],
            $choose(game::MATCH_SYNONYM)
        );
        $this->assertSame(
            [1 => ['definition', 'Not small.'], 2 => ['definition', 'Of more than usual size.'], 3 => ['gloss', '巨大な']],
            $choose(game::MATCH_GLOSS)
        );
        $senses[1]['definition'] = $senses[2]['definition'] = '';
        $matches = game::choose_matches($words, $senses, [game::MATCH_GLOSS], game::MATCH_GLOSS, 0);
        $this->assertSame([['gloss', '大きい'], ['gloss', '大きい'], ['gloss', '巨大な']], array_values($matches));
    }

    /**
     * Pairs are saved as they are found, by the web service, and the round is scored when all of them are found.
     */
    public function test_save_answers(): void {
        global $DB;
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->setUser($this->userid);
        $save = fn($word, $known) => external\save_answers::execute((int) $attempt->id, [
            ['wordinstanceid' => $this->ids[$word], 'known' => $known],
        ]);
        $this->assertSame(['finished' => false], $save('big', true));
        $data = $game->export_round($game->get_round($this->userid));
        $found = array_filter($data['cards'], fn($card) => $card['found']);
        $this->assertSame([$this->ids['big']], array_values(array_unique(array_column($found, 'wordinstanceid'))));
        $this->assertCount(2, $found);

        $this->assertSame(['finished' => false], $save('cold', false));
        $this->assertSame(['finished' => true], $save('happy', true));
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['big']]['learn']->timecompleted);
        $this->assertEquals(0, $records[$this->ids['cold']]['learn']->successes);
        $this->assertEqualsWithDelta(66.7, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]), 0.5);
        $this->assertNotEquals($attempt->id, $game->get_round($this->userid)->id);
    }

    /**
     * The web service is only for this game.
     */
    public function test_save_answers_of_another_game(): void {
        $game = $this->make_game();
        $id = progress::add_game_instance($this->vocab->id, 'flashcards', progress::STAGE_LEARN, []);
        $progress = progress::create($this->vocab->id);
        $flashcards = \mod_vocab\gamebase::create($progress->get_vocab(), $game->get_cm(), $progress->get_game_instances()[$id]);
        $attempt = $flashcards->get_round($this->userid);
        $this->setUser($this->userid);
        $this->expectException(\invalid_parameter_exception::class);
        external\save_answers::execute((int) $attempt->id, []);
    }

    /**
     * Words are only matched with what the activity has.
     */
    public function test_settings(): void {
        $game = $this->make_game(['audio' => aibridge::NONE, 'matches' => ['gloss', 'audio']], 'en');
        $this->assertSame([game::MATCH_DEFINITION], $game->get_matches());
        $data = $game->export_round($game->get_round($this->userid));
        $this->assertSame(['definition'], array_column($data['choices'], 'match'));

        $data = (object) ['audio' => (string) aibridge::NONE, 'matches' => ['audio'], 'wordcount' => '8'];
        $this->assertSame(['matches'], array_keys(game::validate_settings($data)));
        $data->matches = [];
        $this->assertSame(['matches'], array_keys(game::validate_settings($data)));
        $data->matches = ['antonym', 'audio', 'other'];
        $this->assertSame([], game::validate_settings($data));
        $settings = game::get_settings($data, '');
        $this->assertSame(['audio', 'antonym'], $settings['matches']);
        $this->assertSame(8, $settings['wordcount']);
    }

    /**
     * Definitions and related words are made, but related words only if the game uses them.
     */
    public function test_materials(): void {
        global $DB;
        $game = $this->make_game();
        $DB->delete_records('vocab_relationships');
        $this->assertSame(
            ['total' => 4, 'ready' => 3, 'pending' => 0],
            array_diff_key($game->get_materials_summary(), ['missing' => 0])
        );
        $missing = $game->get_materials_summary()['missing'];
        $this->assertEqualsCanonicalizing(array_values($this->ids), $missing);
        set_config('enabled', 1, 'tool_aibridge');
        $this->assertTrue($game->can_make_materials());
        $this->assertSame(4, $game->make_materials($missing, (int) get_admin()->id));
        $prompts = array_count_values($DB->get_fieldset_select('vocabtool_dictionary_log', 'promptid', '1 = 1'));
        $find = fn($name) => \tool_aibridge\library\template::find($name)->get_id();
        $this->assertSame(4, $prompts[$find(dictionary_ai::PROMPT_RELATED)]);
        $this->assertSame(4, $game->get_materials_summary()['pending']);

        $DB->delete_records('vocabtool_dictionary_log');
        $DB->set_field('vocab_game_instances', 'configdata', json_encode(['matches' => ['gloss']]));
        $progress = progress::create($this->vocab->id);
        $instances = $progress->get_game_instances();
        $game = \mod_vocab\gamebase::create($progress->get_vocab(), $game->get_cm(), reset($instances));
        $this->assertSame(4, $game->make_materials($missing, (int) get_admin()->id));
        $promptids = $DB->get_fieldset_select('vocabtool_dictionary_log', 'promptid', '1 = 1');
        $this->assertNotContains((string) $find(dictionary_ai::PROMPT_RELATED), array_map('strval', $promptids));
    }
}
