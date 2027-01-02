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

namespace vocabgame_builder;

use mod_vocab\dictionary;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_builder\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_builder\external\check::class)]
/**
 * Tests for the "Word Builder" game.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_builder\game
 * @covers     \vocabgame_builder\external\check
 */
final class game_test extends \advanced_testcase {
    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make a game with words whose sentences are suitable, have no translation, or are too short, and one without an entry.
     *
     * @param string $stage
     * @param array $config the settings of the game.
     * @param array $settings fields of the activity.
     * @return game
     */
    protected function make_game(string $stage, array $config = [], array $settings = []): game {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', $settings + [
            'course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja',
        ]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($vocab->id, ['go', 'doctor', 'river', 'hello', 'new']);
        $senses = [
            ['word' => 'go', 'gloss' => '行く', 'definition' => 'To move.', 'sample' => 'We went home late.', 'form' => 'went',
                'translation' => '遅く家に帰った。'],
            ['word' => 'doctor', 'gloss' => '医者', 'definition' => 'A person who helps sick people.',
                'sample' => 'My mother is a doctor.', 'form' => 'doctor', 'translation' => '私の母は医者です。'],
            ['word' => 'river', 'gloss' => '川', 'definition' => 'Moving water.', 'sample' => 'The river is very long.',
                'form' => 'river'],
            ['word' => 'hello', 'gloss' => 'やあ', 'definition' => 'A greeting.', 'sample' => 'Hello!', 'form' => 'hello',
                'translation' => 'やあ！'],
        ];
        foreach ($senses as $sense) {
            $vocabgenerator->create_dictionary_sense($sense + ['pos' => 'NOUN', 'meaning' => 'main']);
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($vocab->id, [$stage => [1, 1]]);
        $id = progress::add_game_instance($vocab->id, 'builder', $stage, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Call the web service function, as the student.
     *
     * @param \stdClass $attempt
     * @param string $word
     * @param int $step
     * @param string $action
     * @param string[] $tiles
     * @return array the state.
     */
    protected function check(\stdClass $attempt, string $word, int $step, string $action, array $tiles = []): array {
        $this->setUser($this->userid);
        return \core_external\external_api::clean_returnvalue(
            external\check::execute_returns(),
            external\check::execute((int) $attempt->id, $this->ids[$word], $step, $action, $tiles)
        );
    }

    /**
     * Words and sentences must be suitable. Teachers are told which are not.
     */
    public function test_ready_words(): void {
        $ready = fn($game) => array_keys(array_intersect($this->ids, $game->get_ready_words(array_values($this->ids))));
        $game = $this->make_game(progress::STAGE_RECALL);
        $this->assertSame(['doctor', 'river', 'hello'], $ready($game));
        $this->assertStringContainsString('so students cannot build them: go', implode($game->get_problems()));

        $game = $this->make_game(progress::STAGE_PRODUCE);
        $this->assertSame(['go', 'doctor'], $ready($game));
        $problems = implode($game->get_problems());
        $this->assertStringContainsString('with a translation', $problems);
        $this->assertStringContainsString('river, hello', $problems);

        // With audio, no translation is needed. If there are no translations at all, the clue is always the audio.
        $this->assertSame(['go', 'doctor', 'river'], $ready($this->make_game(progress::STAGE_PRODUCE, ['clue' => 'both'])));
        $game = $this->make_game(progress::STAGE_PRODUCE, [], ['glosslang' => 'en']);
        $this->assertSame(game::CLUE_AUDIO, $game->get_clue());
        $this->assertSame(['go', 'doctor', 'river'], $ready($game));
    }

    /**
     * The word is only in the page as tiles, unless the browser must say it.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game(progress::STAGE_RECALL);
        $data = $game->export_round($game->get_round($this->userid));
        $html = $OUTPUT->render_from_template('vocabgame_builder/builder', $data + ['regionid' => 'test']);
        $this->assertStringContainsString('医者', $html);
        $this->assertStringContainsString('A person who helps sick people.', $html);
        $this->assertStringNotContainsString('doctor', $html);

        $game = $this->make_game(progress::STAGE_PRODUCE, ['clue' => 'audio']);
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'wordinstanceid');
        $word = $words[$this->ids['go']];
        $this->assertSame(['遅く家に帰った。', '', true], [$word['gloss'], $word['definition'], $word['hidetext']]);
        $this->assertSame('We went home late.', $word['audio']['text']);
        // There is no translation, so the meaning of the word is shown.
        $this->assertSame('川', $words[$this->ids['river']]['gloss']);
    }

    /**
     * Students have two tries. Tiles that are in the right place stay there.
     */
    public function test_tries(): void {
        $game = $this->make_game(progress::STAGE_RECALL);
        $attempt = $game->get_round($this->userid);
        $state = $this->check($attempt, 'doctor', 0, 'check', str_split('dortoc'));
        $this->assertSame([1, 1, false], [$state['step'], $state['triesleft'], $state['done']]);
        $this->assertSame(['d', 'o', '', 't', 'o', ''], array_column($state['slots'], 'text'));
        $this->assertArrayNotHasKey('answer', $state);

        // If the page did not get the reply, and sends it again, no try is lost.
        $this->assertSame($state, $this->check($attempt, 'doctor', 0, 'check', str_split('doctor')));
        // The same is shown when the page is loaded again.
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'wordinstanceid');
        $this->assertSame($state, json_decode($words[$this->ids['doctor']]['state'], true));

        $state = $this->check($attempt, 'doctor', 1, 'check', str_split('rotcod'));
        $this->assertSame([true, false, 0], [$state['done'], $state['passed'], $state['triesleft']]);
        $this->assertSame('doctor', implode('', array_column($state['slots'], 'text')));
        $this->assertSame('医者', $state['answer']['gloss']);
        $this->assertSame('doctor', $state['answer']['audio']['text']);
        // The first result counts.
        $this->assertFalse($this->check($attempt, 'doctor', 2, 'check', str_split('doctor'))['passed']);

        $this->check($attempt, 'river', 0, 'check', str_split('revir'));
        $this->assertTrue($this->check($attempt, 'river', 1, 'check', str_split('river'))['passed']);
        $this->assertFalse($this->check($attempt, 'hello', 0, 'giveup')['passed']);
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['river']]['recall']->timecompleted);
        $this->assertEmpty($records[$this->ids['doctor']]['recall']->timecompleted);
        $this->assertEmpty($records[$this->ids['hello']]['recall']->timecompleted);
    }

    /**
     * Students build sentences at the produce stage.
     */
    public function test_sentences(): void {
        $game = $this->make_game(progress::STAGE_PRODUCE);
        $attempt = $game->get_round($this->userid);
        $state = $this->check($attempt, 'go', 0, 'check', ['We', 'went', 'late', 'home']);
        $this->assertSame(['We', 'went', '', '', '.'], array_column($state['slots'], 'text'));
        $state = $this->check($attempt, 'go', 1, 'check', ['We', 'went', 'home', 'late']);
        $this->assertTrue($state['passed']);
        $this->assertSame('遅く家に帰った。', $state['answer']['translation']);
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertEmpty($records[$this->ids['go']]['produce']->timecompleted ?? 0, 'The round is not finished.');
        $this->check($attempt, 'doctor', 0, 'giveup');
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['go']]['produce']->timecompleted);
    }

    /**
     * Only the tiles of the word can be used.
     */
    public function test_other_tiles(): void {
        $game = $this->make_game(progress::STAGE_RECALL);
        $attempt = $game->get_round($this->userid);
        $this->expectException(\invalid_parameter_exception::class);
        $this->check($attempt, 'doctor', 0, 'check', str_split('docter'));
    }

    /**
     * The settings are checked.
     */
    public function test_settings(): void {
        $settings = game::get_settings((object) ['wordcount' => '0', 'clue' => 'other'], '');
        $this->assertSame([1, 'text'], [$settings['wordcount'], $settings['clue']]);
        $this->assertSame([progress::STAGE_RECALL, progress::STAGE_PRODUCE], game::get_supported_stages());
    }
}
