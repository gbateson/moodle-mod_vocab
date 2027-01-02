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

namespace vocabgame_crossword;

use mod_vocab\dictionary;
use mod_vocab\progress;
use vocabgame_crossword\external\delete_crossword;
use vocabgame_crossword\external\play;
use vocabgame_crossword\external\save_crossword;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\external\play::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\external\save_crossword::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\external\delete_crossword::class)]
/**
 * Tests for the crosswords of a game: making them, and doing them.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_crossword\game
 * @covers     \vocabgame_crossword\external\play
 * @covers     \vocabgame_crossword\external\save_crossword
 * @covers     \vocabgame_crossword\external\delete_crossword
 */
final class game_test extends \advanced_testcase {
    /** @var \stdClass the course. */
    protected $course;

    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Set up: an activity with words for the crossword of grid_test::get_words(), and some that cannot be used.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', [
            'course' => $this->course->id, 'wordlang' => 'en', 'glosslang' => 'ja',
        ]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $words = ['tiger', 'Tea', 'rice', 'cake', 'go', '医者', 'new'];
        $vocabgenerator->add_words($this->vocab->id, $words);
        foreach (array_slice($words, 0, 6) as $word) {
            $vocabgenerator->create_dictionary_sense([
                'word' => $word, 'pos' => 'NOUN', 'meaning' => 'main', 'gloss' => 'ja', 'definition' => "About $word.",
            ] + ($word === 'rice' ? ['level' => 'A1', 'sample' => 'I eat rice.', 'form' => 'rice', 'translation' => 'ja'] : []));
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($this->vocab->id, [progress::STAGE_RECALL => [1, 1]]);
        $this->ids = array_flip(array_map(fn($word) => $word->word, progress::create($this->vocab->id)->get_words()));
    }

    /**
     * Add a game to the activity.
     *
     * @param string $name
     * @return \mod_vocab\gamebase
     */
    protected function make_game(string $name = 'crossword'): \mod_vocab\gamebase {
        return $this->load_game(progress::add_game_instance($this->vocab->id, $name, progress::STAGE_RECALL, []));
    }

    /**
     * Load a game, with the activity's words as they are now.
     *
     * @param int $id
     * @return \mod_vocab\gamebase
     */
    protected function load_game(int $id): \mod_vocab\gamebase {
        $progress = progress::create($this->vocab->id);
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Get a crossword as a browser sends it.
     *
     * @return array
     */
    protected function get_words(): array {
        return array_map(fn($word) => [
            'wordinstanceid' => $this->ids[$word['word']],
            'x' => $word['x'],
            'y' => $word['y'],
            'down' => (bool) $word['down'],
            'clue' => game::CLUE_DEFINITION,
        ], grid_test::get_words());
    }

    /**
     * Words can be used if they can be spelled in a crossword and have a clue. Clues do not show the word.
     */
    public function test_get_usable_words(): void {
        [$usable, $unusable] = $this->make_game()->get_usable_words();
        $this->assertSame(['tiger', 'Tea', 'rice', 'cake'], array_values(array_column($usable, 'word')));
        $this->assertSame(
            ['go' => 'short', '医者' => 'spelling', 'new' => 'noclue'],
            array_column($unusable, 'reason', 'word')
        );
        $clues = $usable[$this->ids['rice']]['clues'];
        $this->assertSame(['definition', 'sentence', 'gloss'], array_keys($clues));
        foreach (['definition', 'sentence'] as $type) {
            $this->assertStringNotContainsString('rice', $clues[$type]);
        }
        $this->assertSame(['definition', 'gloss'], array_keys($usable[$this->ids['cake']]['clues']));
    }

    /**
     * A teacher saves and deletes a crossword. Its words are then ready for students.
     */
    public function test_save_and_delete(): void {
        global $DB;
        $this->setAdminUser();
        $game = $this->make_game();
        $instanceid = (int) $game->get_instance()->id;
        $this->assertSame([], $game->get_ready_words(array_values($this->ids)));
        $this->assertCount(1, preg_grep('/manage\.php/', $game->get_problems()));

        $result = \core_external\external_api::clean_returnvalue(
            save_crossword::execute_returns(),
            save_crossword::execute($instanceid, $this->get_words())
        );
        $crosswords = $game->get_crosswords();
        $this->assertSame([$result['id']], array_keys($crosswords));
        $this->assertSame(['tiger', 'Tea', 'rice', 'cake'], array_column($crosswords[$result['id']], 'word'));
        $this->assertEquals(4, $DB->get_field('vocab_crosswords', 'wordcount', ['id' => $result['id']]));
        $this->assertCount(4, $game->get_ready_words(array_values($this->ids)));
        $this->assertCount(0, preg_grep('/manage\.php/', $game->get_problems()));

        // Another game's crossword cannot be deleted.
        delete_crossword::execute((int) $this->make_game()->get_instance()->id, $result['id']);
        $this->assertCount(1, $game->get_crosswords());
        delete_crossword::execute($instanceid, $result['id']);
        $this->assertSame([], $game->get_crosswords());
    }

    /**
     * What is not a crossword of the activity's words is not saved.
     */
    public function test_save_invalid(): void {
        $game = $this->make_game();
        $words = $this->get_words();
        $invalid = [
            'unconnected' => array_replace($words, [3 => ['y' => 6] + $words[3]]),
            'too short' => array_replace($words, [3 => ['wordinstanceid' => $this->ids['go']] + $words[3]]),
            'unknown word' => array_replace($words, [3 => ['wordinstanceid' => 0] + $words[3]]),
            'unknown clue' => array_replace($words, [3 => ['clue' => 'answer'] + $words[3]]),
        ];
        foreach ($invalid as $name => $crossword) {
            try {
                $game->save_crossword($crossword);
                $this->fail($name);
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame([], $game->get_crosswords(), $name);
            }
        }
    }

    /**
     * Students cannot make crosswords.
     */
    public function test_save_as_student(): void {
        $id = (int) $this->make_game()->get_instance()->id;
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->expectException(\required_capability_exception::class);
        save_crossword::execute($id, $this->get_words());
    }

    /**
     * Other games do not have crosswords.
     */
    public function test_save_in_other_game(): void {
        $this->setAdminUser();
        $id = (int) $this->make_game('grow')->get_instance()->id;
        $this->expectException(\invalid_parameter_exception::class);
        save_crossword::execute($id, $this->get_words());
    }

    /**
     * A crossword keeps a word that is removed from the activity, and teachers are told.
     */
    public function test_removed_word(): void {
        global $DB;
        $game = $this->make_game();
        $game->save_crossword($this->get_words());
        $DB->set_field('vocab_word_instances', 'enabled', 0, ['id' => $this->ids['cake']]);
        $game = $this->load_game((int) $game->get_instance()->id);
        $this->assertCount(1, preg_grep('/manage\.php/', $game->get_problems()));
        $words = json_decode($game->export_manage()['data'])->crosswords[0]->words;
        $this->assertSame([false, false, false, true], array_column($words, 'removed'));
        $this->assertSame('cake', $words[3]->word);
    }

    /**
     * Deleting a game deletes its crosswords, but not those of other games.
     */
    public function test_delete_game(): void {
        $game = $this->make_game();
        $other = $this->make_game();
        $game->save_crossword($this->get_words());
        $other->save_crossword($this->get_words());
        progress::delete_game_instance((int) $game->get_instance()->id);
        $this->assertCount(0, $game->get_crosswords());
        $this->assertCount(1, $other->get_crosswords());
    }

    /**
     * Make a game with a crossword, and log in as a student.
     *
     * @return array [game, crossword id, student id]
     */
    protected function make_player(): array {
        $game = $this->make_game();
        $crosswordid = $game->save_crossword($this->get_words());
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        return [$game, $crosswordid, (int) $student->id];
    }

    /**
     * Get the right letters as the browser sends them.
     *
     * @param \stdClass $attempt
     * @param string[] $changes "x,y" => another letter.
     * @return array
     */
    protected function get_letters(\stdClass $attempt, array $changes = []): array {
        $letters = [];
        foreach ($changes + sheet::load($attempt)->get_squares() as $square => $letter) {
            [$x, $y] = array_map('intval', explode(',', $square));
            $letters[] = ['x' => $x, 'y' => $y, 'letter' => $letter];
        }
        return $letters;
    }

    /**
     * Call the web service function.
     *
     * @param mixed ...$args
     * @return array
     */
    protected function play(...$args): array {
        return \core_external\external_api::clean_returnvalue(play::execute_returns(), play::execute(...$args));
    }

    /**
     * A student does a crossword, with a hint and a correction. It can be continued, and is scored when it is right.
     */
    public function test_play(): void {
        global $DB;
        [$game, $crosswordid, $userid] = $this->make_player();
        $attempt = $game->start_crossword($crosswordid, $userid);
        $id = (int) $attempt->id;
        $this->assertEquals($attempt->id, $game->start_crossword($crosswordid, $userid)->id, 'It is continued.');

        // The page does not have the answers.
        $json = json_encode($game->export_play($attempt));
        foreach (['tiger', 'rice', 'cake'] as $word) {
            $this->assertStringNotContainsString('"' . $word . '"', $json);
            $this->assertStringNotContainsString("About $word", $json);
        }

        $result = $this->play($id, [['x' => 0, 'y' => 1, 'letter' => 'e']], [['word' => 0, 'x' => 2, 'y' => 0]]);
        $this->assertFalse($result['finished']);
        $this->assertSame([1, 0, 0, 0], $result['hints']);
        $letters = array_filter(array_column($result['squares'], 'letter'));
        $this->assertEqualsCanonicalizing(['g', 'e'], $letters);

        $result = $this->play($id, $this->get_letters($attempt, ['2,3' => 'o']));
        $this->assertFalse($result['finished']);
        $this->assertTrue($result['corrected']);
        $this->assertSame([1, 0, 0, 1], $result['hints']);
        $this->assertSame(0, $DB->count_records('vocab_word_attempts'));

        $result = $this->play($id, [['x' => 2, 'y' => 3, 'letter' => 'a']]);
        $this->assertTrue($result['finished']);
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $id]);
        $this->assertEquals(95, $attempt->score);
        $progress = progress::create($this->vocab->id)->get_progress($userid);
        $this->assertCount(4, $progress);
        $this->assertNotEmpty($progress[$this->ids['tiger']][progress::STAGE_RECALL]->timecompleted);

        // Anything that arrives later is ignored, and the result can be shown.
        $this->assertTrue($this->play($id, [['x' => 2, 'y' => 3, 'letter' => 'x']])['finished']);
        $html = $game->render_attempt($attempt);
        foreach (['tiger', 'Tea', 'rice', 'cake', 'Score: 95%'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    /**
     * If a student stops, the words that are not finished score 0.
     */
    public function test_finish_early(): void {
        global $DB;
        [$game, $crosswordid, $userid] = $this->make_player();
        $attempt = $game->start_crossword($crosswordid, $userid);
        $letters = array_values(array_filter($this->get_letters($attempt), fn($letter) => $letter['x'] == 0));
        $this->assertTrue($this->play((int) $attempt->id, $letters, [], true)['finished']);
        $this->assertEquals(25, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
    }

    /**
     * A crossword cannot be done again until a day after it was finished. Another one can.
     */
    public function test_repeat(): void {
        global $DB;
        [$game, $crosswordid, $userid] = $this->make_player();
        $other = $game->save_crossword($this->get_words());
        $attempt = $game->start_crossword($crosswordid, $userid);
        $this->play((int) $attempt->id, $this->get_letters($attempt));
        $this->assertNull($game->start_crossword($crosswordid, $userid));
        $this->assertNotNull($game->start_crossword($other, $userid));
        $choices = array_column($game->get_choices($userid), null, 'crosswordid');
        $this->assertEquals(100, $choices[$crosswordid]['best']);
        $this->assertGreaterThan(time(), $choices[$crosswordid]['timeopen']);
        $this->assertSame(0, $choices[$other]['timeopen']);

        $DB->set_field('vocab_game_attempts', 'timecompleted', time() - DAYSECS - 1, ['id' => $attempt->id]);
        $again = $game->start_crossword($crosswordid, $userid);
        $this->assertNotNull($again);
        $this->assertNotEquals($attempt->id, $again->id);
    }

    /**
     * Teachers who preview a crossword can do it again at once.
     */
    public function test_teacher_repeats(): void {
        [$game, $crosswordid] = $this->make_player();
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $attempt = $game->start_crossword($crosswordid, (int) $teacher->id);
        $this->assertTrue($this->play((int) $attempt->id, $this->get_letters($attempt))['finished']);
        $this->assertSame(0, $game->get_choices((int) $teacher->id)[0]['timeopen']);
        $again = $game->start_crossword($crosswordid, (int) $teacher->id);
        $this->assertNotNull($again);
        $this->assertNotEquals($attempt->id, $again->id);
    }

    /**
     * Words that a student has not reached are in the crossword, but are not scored. At least one must be reached.
     */
    public function test_words_not_reached(): void {
        global $DB;
        [$game, $crosswordid, $userid] = $this->make_player();
        progress::save_stages($this->vocab->id, [progress::STAGE_RECOGNIZE => [1, 1], progress::STAGE_RECALL => [1, 1]]);
        $game = $this->load_game((int) $game->get_instance()->id);
        $this->assertTrue($game->get_choices($userid)[0]['locked']);
        $this->assertNull($game->start_crossword($crosswordid, $userid));
        // The game is closed on the activity's page too, like the other games at this stage, but not for teachers.
        $this->assertSame([false, 'locked'], $game->get_progress()->get_game_state($game, $userid));
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->assertSame([true, ''], $game->get_progress()->get_game_state($game, (int) $teacher->id));

        $DB->insert_record('vocab_word_stages', (object) [
            'userid' => $userid, 'wordinstanceid' => $this->ids['rice'], 'stage' => progress::STAGE_RECOGNIZE,
            'timepassed' => time(), 'timecompleted' => time(), 'timemodified' => time(),
        ]);
        $this->assertSame([true, ''], $game->get_progress()->get_game_state($game, $userid));
        $attempt = $game->start_crossword($crosswordid, $userid);
        $words = array_merge([], ...array_column($game->export_play($attempt)['directions'], 'words'));
        $this->assertCount(4, $words);
        $this->assertSame(1, array_sum(array_column($words, 'scored')));
        $hints = array_fill(0, 2, ['word' => 2, 'x' => 4, 'y' => 1]);
        $this->play((int) $attempt->id, $this->get_letters($attempt), $hints);
        $this->assertSame(1, $DB->count_records('vocab_word_attempts'));
        $this->assertEquals(80, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
    }

    /**
     * A student can finish a crossword that the teacher has deleted. A word that was removed is not scored.
     */
    public function test_deleted_crossword(): void {
        global $DB;
        [$game, $crosswordid, $userid] = $this->make_player();
        $attempt = $game->start_crossword($crosswordid, $userid);
        $game->delete_crossword($crosswordid);
        $DB->set_field('vocab_word_instances', 'enabled', 0, ['id' => $this->ids['cake']]);
        $choices = $game->get_choices($userid);
        $this->assertSame([(int) $attempt->id], array_column($choices, 'attemptid'));
        $letters = array_values(array_filter($this->get_letters($attempt), fn($letter) => $letter['y'] < 3));
        $letters[] = ['x' => 4, 'y' => 3, 'letter' => 'e'];
        $this->play((int) $attempt->id, $letters, [], true);
        $this->assertSame(3, $DB->count_records('vocab_word_attempts'));
        $this->assertEquals(100, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
        $this->assertSame([], $game->get_choices($userid));
    }

    /**
     * The clue is of the type that the teacher chose, if the word has it. Without any clue, a crossword is closed.
     */
    public function test_clues(): void {
        global $DB;
        $game = $this->load_game(
            progress::add_game_instance($this->vocab->id, 'crossword', progress::STAGE_RECALL, ['clue' => game::CLUE_SENTENCE])
        );
        $crosswordid = $game->save_crossword($this->get_words());
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $attempt = $game->start_crossword($crosswordid, (int) $student->id);
        $clues = array_column(sheet::load($attempt)->get_words(), 'clue', 'word');
        $expected = ['tiger' => 'definition', 'Tea' => 'definition', 'rice' => 'sentence', 'cake' => 'definition'];
        $this->assertSame($expected, $clues);

        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_DRAFT);
        }
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->assertSame([], $game->get_choices((int) $other->id));
        $this->assertNull($game->start_crossword($crosswordid, (int) $other->id));
        $this->assertCount(1, preg_grep('/no longer have/', $game->get_problems()));
    }

    /**
     * Students can only play their own attempts.
     */
    public function test_play_other_student(): void {
        [$game, $crosswordid, $userid] = $this->make_player();
        $attempt = $game->start_crossword($crosswordid, $userid);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->expectException(\dml_missing_record_exception::class);
        play::execute((int) $attempt->id, []);
    }
}
