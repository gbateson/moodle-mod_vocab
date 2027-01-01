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

namespace vocabgame_invaders;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_invaders\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_invaders\external\save_answers::class)]
/**
 * Tests for the game "Word Invaders".
 *
 * @package    vocabgame_invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_invaders\game
 * @covers     \vocabgame_invaders\external\save_answers
 */
final class game_test extends \advanced_testcase {
    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make an activity with a game.
     *
     * @param string[] $words
     * @param array $config the settings of the game.
     * @return game
     */
    protected function make_game(array $words, array $config = []): game {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja']);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($vocab->id, $words);
        $senses = [
            ['word' => 'go', 'pos' => 'VERB', 'gloss' => '行く', 'definition' => 'To move: you go somewhere.',
                'level' => 'A1', 'sample' => 'We went home.', 'form' => 'went', 'translation' => '家に帰った。'],
            ['word' => 'tea', 'pos' => 'NOUN', 'gloss' => 'お茶', 'definition' => 'A hot drink.'],
        ];
        foreach ($senses as $sense) {
            if (in_array($sense['word'], $words)) {
                $vocabgenerator->create_dictionary_sense($sense + ['meaning' => 'main']);
            }
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        $id = progress::add_game_instance($vocab->id, 'invaders', progress::STAGE_RECOGNIZE, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Words that the clue may also fit do not fall with a word. Words with the same part of speech are chosen first.
     */
    public function test_choose_others(): void {
        $words = [1 => 'big', 2 => 'large', 3 => 'huge', 4 => 'Big', 5 => 'small', 6 => 'run', 7 => 'eat', 8 => 'old', 9 => 'run'];
        $sense = ['pos' => 'ADJ', 'gloss' => '', 'definition' => '', 'synonyms' => []];
        $senses = [
            1 => ['gloss' => '大きい', 'synonyms' => ['Large']] + $sense,
            3 => ['gloss' => '大きい'] + $sense,
            5 => ['gloss' => '小さい'] + $sense,
            8 => ['gloss' => '古い'] + $sense,
        ];
        $chosen = game::choose_others(1, $words, $senses, '7');
        $this->assertCount(4, $chosen);
        $this->assertEqualsCanonicalizing([5, 8], array_slice($chosen, 0, 2));
        $this->assertEqualsCanonicalizing(['run', 'eat'], [$words[$chosen[2]], $words[$chosen[3]]]);
        $this->assertSame($chosen, game::choose_others(1, $words, $senses, '7'), 'They are the same each time.');
        // The word "run" is in the list twice, but only falls once.
        $chosen = array_map(fn($id) => $words[$id], game::choose_others(1, [1 => 'big', 6 => 'run', 9 => 'run'], $senses, '7'));
        $this->assertSame(['run'], $chosen);
        $words = array_combine(range(1, 9), range('a', 'i'));
        $this->assertCount(game::INVADERS - 1, game::choose_others(1, $words, [], '7'));
    }

    /**
     * The round has the clues that the teacher chose, and the words that fall.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game(['go', 'tea', 'new', 'old', 'red'], ['clues' => ['sentence'], 'speed' => 'slow']);
        $data = $game->export_round($game->get_round($this->userid));
        $words = array_column($data['words'], null, 'word');
        ksort($words);
        $this->assertSame(['go', 'tea'], array_keys($words), 'The other words have no entries.');
        $this->assertSame(['Sentence'], array_column($words['go']['clues'], 'name'));
        $this->assertSame(['Definition'], array_column($words['tea']['clues'], 'name'), 'It has no sentence.');
        $choices = json_decode($words['go']['choices'], true);
        $this->assertCount(5, $choices);
        $this->assertSame(['id' => $this->ids['go'], 'word' => 'go'], $choices[0]);
        $this->assertSame([false, true, false, false], array_column($data['speeds'], 'selected'));
        $html = $OUTPUT->render_from_template('vocabgame_invaders/invaders', $data + ['regionid' => 'test']);
        $this->assertSame(game::INVADERS, substr_count($html, 'data-action="shoot"'));
        $this->assertSame(2, substr_count($html, 'data-region="word"'));
    }

    /**
     * Each word gets one of the kinds of clue. If it is audio, there is another one for browsers that cannot play it.
     */
    public function test_get_clues(): void {
        $sense = ['definition' => 'A hot drink.', 'gloss' => 'お茶', 'samples' => []];
        $game = $this->make_game(['go', 'tea'], ['clues' => ['definition', 'gloss', 'audio'], 'audio' => game::AUDIO_BROWSER]);
        $this->assertSame(['definition' => 'A hot drink.'], $game->get_clues('tea', $sense, 0));
        $this->assertSame(['gloss' => 'お茶'], $game->get_clues('tea', $sense, 1));
        $this->assertSame(['audio' => 'tea', 'definition' => 'A hot drink.'], $game->get_clues('tea', $sense, 2));
        $this->assertSame(['definition' => 'A hot drink.'], $game->get_clues('tea', $sense, 3));
        $game = $this->make_game(['go', 'tea'], ['clues' => ['gloss', 'audio'], 'audio' => aibridge::NONE]);
        $this->assertSame(['gloss' => 'お茶'], $game->get_clues('tea', $sense, 1), 'There is no audio.');
        $this->assertSame(['definition' => 'A hot drink.'], $game->get_clues('tea', ['gloss' => ''] + $sense, 1));
    }

    /**
     * Only the first shot for each word is scored, and only the right word gets a score.
     */
    public function test_save_answers(): void {
        $game = $this->make_game(['go', 'tea', 'new']);
        $attempt = $game->get_round($this->userid);
        $this->setUser($this->userid);
        $save = fn($attempt, $word, $shot) => \core_external\external_api::clean_returnvalue(
            external\save_answers::execute_returns(),
            external\save_answers::execute((int) $attempt->id, [
                ['wordinstanceid' => $this->ids[$word], 'shot' => $this->ids[$shot] ?? 0],
            ])
        );
        $this->assertSame(['finished' => false], $save($attempt, 'go', 'new'));
        $this->assertSame(['finished' => false], $save($attempt, 'go', 'go'), 'Another shot changes nothing.');
        $this->assertSame([$this->ids['go'] => 0], game::get_answers($game->get_round($this->userid)));
        $this->assertSame(['finished' => true], $save($attempt, 'tea', 'tea'));
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['tea']]['recognize']->timecompleted);
        $this->assertEmpty($records[$this->ids['go']]['recognize']->timecompleted);

        // The word that was missed comes back. If its words land, it is not known either.
        $attempt = $game->get_round($this->userid);
        $this->assertEquals([$this->ids['go']], array_values(progress::get_attempt_words((int) $attempt->id)));
        $this->assertSame(['finished' => true], $save($attempt, 'go', ''));
        $attempt = $game->get_round($this->userid);
        $this->assertSame(['finished' => true], $save($attempt, 'go', 'go'));
        $this->assertNull($game->get_round($this->userid), 'All the words are completed.');
    }

    /**
     * With only one word, there is nothing to choose from.
     */
    public function test_one_word(): void {
        $game = $this->make_game(['go']);
        $this->assertSame([], $game->get_ready_words(array_values($this->ids)));
        $this->assertNull($game->get_round($this->userid));
    }

    /**
     * The settings must have clues, and audio if it is the only clue.
     */
    public function test_settings(): void {
        $data = (object) ['audio' => (string) aibridge::NONE, 'clues' => ['audio'], 'levels' => ['A1'], 'wordcount' => '15'];
        $this->assertSame(['clues'], array_keys(game::validate_settings($data)));
        $data->clues = [];
        $this->assertSame(['clues'], array_keys(game::validate_settings($data)));
        $data->clues = ['gloss', 'definition', 'other'];
        $this->assertSame([], game::validate_settings($data));
        $settings = game::get_settings($data, '');
        $this->assertSame(['definition', 'gloss'], $settings['clues']);
        $this->assertSame([15, 'normal'], [$settings['wordcount'], $settings['speed']]);
        $this->assertSame('still', game::get_settings((object) ['speed' => 'still'], '')['speed']);
        $this->assertSame([progress::STAGE_RECOGNIZE], game::get_supported_stages());
    }
}
