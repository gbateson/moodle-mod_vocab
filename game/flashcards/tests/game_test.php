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

namespace vocabgame_flashcards;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_flashcards\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_flashcards\external\save_answers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\dictionarygame::class)]
/**
 * Tests for the flashcards game.
 *
 * @package    vocabgame_flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_flashcards\game
 * @covers     \vocabgame_flashcards\external\save_answers
 * @covers     \mod_vocab\dictionarygame
 */
final class game_test extends \advanced_testcase {
    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make an activity with three words that have approved entries, one that has a draft, and flashcards.
     *
     * @param array $config the settings of the flashcards.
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
        $vocabgenerator->add_words($this->vocab->id, ['cat', 'dog', 'fox', 'owl']);
        foreach (['cat' => '猫', 'dog' => '犬', 'fox' => '狐', 'owl' => '梟'] as $word => $gloss) {
            $vocabgenerator->create_dictionary_sense([
                'word' => $word, 'meaning' => 'animal', 'level' => 'A1', 'definition' => "This is a $word.",
                'gloss' => $gloss, 'sample' => "I see a $word.", 'form' => $word, 'translation' => "{$gloss}が見える。",
            ]);
            if ($word === 'fox') {
                foreach (['vocab_senses', 'vocab_definitions', 'vocab_samples'] as $table) {
                    $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
                }
            }
        }
        progress::save_stages($this->vocab->id, [progress::STAGE_LEARN => [1, 1]]);
        $id = progress::add_game_instance($this->vocab->id, 'flashcards', progress::STAGE_LEARN, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($this->vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Get the words of a round.
     *
     * @param \stdClass $attempt
     * @return string[]
     */
    protected function get_words(\stdClass $attempt): array {
        $words = array_flip($this->ids);
        return array_values(array_map(fn($id) => $words[$id], progress::get_attempt_words((int) $attempt->id)));
    }

    /**
     * A round can be continued, is scored with the first answers, and completed words can be revised.
     */
    public function test_rounds(): void {
        global $DB;
        $game = $this->make_game(['wordcount' => 2]);
        $attempt = $game->get_round($this->userid);
        $this->assertEqualsCanonicalizing(['cat', 'dog'], $this->get_words($attempt));
        $this->assertFalse($game->save_answers($attempt, [$this->ids['cat'] => false]));
        $this->assertSame([], $game->get_progress()->get_progress($this->userid));

        // The page is loaded again.
        $again = $game->get_round($this->userid);
        $this->assertEquals($attempt->id, $again->id);
        $answers = array_column($game->export_round($again)['cards'], 'answer', 'word');
        $this->assertSame(0, $answers['cat']);
        $this->assertSame('', $answers['dog']);
        $this->assertTrue($game->save_answers($again, [$this->ids['cat'] => true, $this->ids['dog'] => true]));
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertEquals(0, $records[$this->ids['cat']]['learn']->successes, 'Only the first answer counts.');
        $this->assertNotEmpty($records[$this->ids['dog']]['learn']->timecompleted);
        $this->assertEquals(50, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));

        // The next round has the words that are not completed and, when there are not enough, completed words.
        $attempt = $game->get_round($this->userid);
        $this->assertEqualsCanonicalizing(['cat', 'fox'], $this->get_words($attempt));
        $this->assertTrue($game->save_answers($attempt, [$this->ids['cat'] => true, $this->ids['fox'] => true]));
        $DB->set_field('vocab_word_stages', 'timelastplayed', 5, ['wordinstanceid' => $this->ids['fox']]);
        $DB->set_field('vocab_word_stages', 'timelastplayed', 9, ['wordinstanceid' => $this->ids['dog']]);
        $this->assertSame([true, ''], $game->get_progress()->get_game_state($game, $this->userid));
        $attempt = $game->get_round($this->userid);
        $this->assertEqualsCanonicalizing(['fox', 'dog'], $this->get_words($attempt));

        // Completed words stay completed, even if they are forgotten.
        $this->assertTrue($game->save_answers($attempt, [$this->ids['fox'] => false, $this->ids['dog'] => false]));
        $this->assertSame(3, $game->get_progress()->get_counts($this->userid)[1]);
    }

    /**
     * Words that can no longer be shown do not stop a round from finishing, and get no score.
     */
    public function test_words_removed_during_round(): void {
        global $DB;
        $game = $this->make_game(['wordcount' => 3]);
        $attempt = $game->get_round($this->userid);
        $this->assertFalse($game->save_answers($attempt, [$this->ids['cat'] => true, $this->ids['dog'] => true]));
        $lemmaid = $DB->get_field('vocab_words', 'lemmaid', ['word' => 'fox'], MUST_EXIST);
        $DB->set_field('vocab_senses', 'status', dictionary::STATUS_REJECTED, ['lemmaid' => $lemmaid]);

        $next = $game->get_round($this->userid);
        $this->assertNotEquals($attempt->id, $next->id);
        $this->assertEquals(100, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
        $this->assertArrayNotHasKey($this->ids['fox'], $game->get_progress()->get_progress($this->userid));

        // Without any words, there is no round.
        $DB->set_field('vocab_senses', 'status', dictionary::STATUS_REJECTED);
        $this->assertNull($game->get_round($this->userid));
    }

    /**
     * The cards have what the templates need, and the front that the student or teacher chose.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game(['front' => game::FRONT_GLOSS, 'audio' => game::AUDIO_BROWSER, 'levels' => ['A1']]);
        $data = $game->export_round($game->get_round($this->userid));
        $this->assertSame(game::FRONTS, array_column($data['fronts'], 'front'));
        $this->assertSame([false, false, true, false], array_column($data['fronts'], 'selected'));
        $cards = array_column($data['cards'], null, 'word');
        $this->assertEqualsCanonicalizing(['cat', 'dog', 'fox'], array_keys($cards));
        $this->assertSame('猫', $cards['cat']['gloss']);
        $this->assertSame('猫が見える。', $cards['cat']['samples'][0]['translation']);
        $html = $OUTPUT->render_from_template('vocabgame_flashcards/flashcards', $data + ['regionid' => 'test']);
        $this->assertSame(3, substr_count($html, 'data-region="card"'));
        // Each card has audio on the front (with and without the word) and the back, and for its sample.
        $this->assertSame(12, substr_count($html, 'data-action="speak"'));

        $data = $game->export_round($game->get_round($this->userid), game::FRONT_AUDIO);
        $this->assertSame([false, true, false, false], array_column($data['fronts'], 'selected'));
    }

    /**
     * Without audio or another language, they cannot be on the front of the cards.
     */
    public function test_fronts(): void {
        $game = $this->make_game(['audio' => aibridge::NONE], 'en');
        $this->assertSame([game::FRONT_WORD, game::FRONT_DEFINITION], $game->get_fronts());
        $data = (object) ['front' => 'audio', 'audio' => (string) aibridge::NONE, 'levels' => ['A1'], 'wordcount' => '5'];
        $this->assertSame(['front'], array_keys(game::validate_settings($data)));
        $data->audio = (string) game::AUDIO_BROWSER;
        $this->assertSame([], game::validate_settings($data));
        $this->assertSame(5, game::get_settings($data, '')['wordcount']);
        $data->front = 'other';
        $this->assertSame(game::FRONT_WORD, game::get_settings($data, '')['front']);
    }

    /**
     * The web service saves a student's own answers, for the words in the round.
     */
    public function test_external_save_answers(): void {
        $game = $this->make_game(['wordcount' => 2]);
        $attempt = $game->get_round($this->userid);
        $this->setUser($this->userid);
        $save = fn($word, $known) => external\save_answers::execute((int) $attempt->id, [
            ['wordinstanceid' => $this->ids[$word], 'known' => $known],
        ]);
        $this->assertSame(['finished' => false], $save('cat', true));
        try {
            $save('fox', true);
            $this->fail('This word is not in the round.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString((string) $this->ids['fox'], $e->debuginfo);
        }
        $this->assertSame(['finished' => true], $save('dog', false));
        $this->assertSame(['finished' => true], $save('dog', true), 'The round is over.');
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertEquals(1, $records[$this->ids['dog']]['learn']->interactions);

        $other = $this->getDataGenerator()->create_and_enrol(get_course($this->vocab->course), 'student');
        $this->setUser($other);
        $this->expectException(\dml_missing_record_exception::class);
        $save('cat', true);
    }
}
