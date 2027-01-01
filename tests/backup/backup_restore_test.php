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

namespace mod_vocab\backup;

use mod_vocab\gamebase;
use mod_vocab\progress;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_vocab_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_vocab_activity_structure_step::class)]
/**
 * Tests for backing up and restoring a Vocabulary activity.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_vocab_activity_structure_step
 * @covers     \restore_vocab_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    /** @var \stdClass the course. */
    protected $course;

    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var \stdClass a student who has played the quiz. */
    protected $student;

    /** @var \stdClass the quiz's question category. */
    protected $category;

    /** @var int the quiz, which uses the category. */
    protected $quizid;

    /**
     * Make an activity with two words, two stages, two quizzes, a question about
     * each word, and a student's finished quiz attempt.
     */
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->vocab = $generator->create_module('vocab', ['course' => $this->course->id, 'name' => 'Fruit words']);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');

        // The word "apple" has a language and lemma, and "banana" does not.
        // English is added on install, with the names of the CEFR levels.
        $langid = $DB->get_field('vocab_langs', 'id', ['langcode' => 'en'], MUST_EXIST);
        $lemmaid = $DB->insert_record('vocab_lemmas', (object) ['langid' => $langid, 'lemma' => 'apple']);
        $DB->insert_record('vocab_words', (object) ['lemmaid' => $lemmaid, 'word' => 'apple']);
        $vocabgenerator->add_words($this->vocab->id, ['apple', 'banana']);
        progress::save_stages($this->vocab->id, [progress::STAGE_RECOGNIZE => [1, 2], progress::STAGE_RECALL => [1, 1]]);

        $questions = $generator->get_plugin_generator('core_question');
        $questioncontext = $vocabgenerator->get_question_context($this->course);
        $this->category = $questions->create_question_category(['contextid' => $questioncontext->id, 'name' => 'Fruit']);
        foreach (['apple', 'banana'] as $word) {
            $question = $questions->create_question('truefalse', null, ['category' => $this->category->id, 'name' => $word]);
            progress::link_questions((int) $DB->get_field('vocab_words', 'id', ['word' => $word]), [$question->id]);
        }
        $this->quizid = progress::add_game_instance(
            $this->vocab->id,
            'quiz',
            progress::STAGE_RECOGNIZE,
            ['categoryid' => (int) $this->category->id, 'wordcount' => 2],
            'Fruit quiz'
        );
        progress::add_game_instance($this->vocab->id, 'quiz', progress::STAGE_RECALL, ['categoryid' => 0]);

        // The student finishes an attempt at the quiz.
        $progress = progress::create($this->vocab->id);
        $instances = $progress->get_game_instances();
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        $game = gamebase::create($progress->get_vocab(), $cm, $instances[$this->quizid]);
        $attempt = $game->start_attempt((int) $this->student->id);
        $this->assertNotNull($attempt);
        $game->process_attempt($attempt, true, []);
        $wordinstanceid = (int) key($progress->get_words());
        \mod_vocab\word_marks::set_mark((int) $this->student->id, $wordinstanceid, \mod_vocab\word_marks::KNOWN, true);
    }

    /**
     * Back up the activity, and restore it into a course.
     *
     * @param \stdClass $course the course to restore into.
     * @param bool $userdata include students' attempts and progress.
     * @param bool $wholecourse back up the whole course, not only the activity.
     * @param callable|null $between what to do after the backup and before the restore.
     * @return \stdClass the restored activity.
     */
    protected function backup_and_restore(
        \stdClass $course,
        bool $userdata,
        bool $wholecourse = false,
        ?callable $between = null
    ): \stdClass {
        global $CFG, $DB, $USER;
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        $bc = new \backup_controller(
            ($wholecourse ? \backup::TYPE_1COURSE : \backup::TYPE_1ACTIVITY),
            ($wholecourse ? $this->course->id : $cm->id),
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($userdata);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $folder = 'vocab-' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), "$CFG->tempdir/backup/$folder");
        $bc->destroy();
        if ($between) {
            $between();
        }

        $before = $DB->get_fieldset_select('vocab', 'id', 'course = ?', [$course->id]);
        $rc = new \restore_controller(
            $folder,
            $course->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->get_plan()->get_setting('users')->set_value($userdata);
        $this->assertTrue($rc->execute_precheck(), json_encode($rc->get_precheck_results()));
        $rc->execute_plan();
        $rc->destroy();

        $after = $DB->get_fieldset_select('vocab', 'id', 'course = ?', [$course->id]);
        $newids = array_values(array_diff($after, $before));
        $this->assertCount(1, $newids);
        return $DB->get_record('vocab', ['id' => reset($newids)], '*', MUST_EXIST);
    }

    /**
     * Restored into another course with user data: the words, stages, games, questions
     * and the student's attempt and progress are restored, with their ids mapped.
     */
    public function test_restore_into_other_course(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->enrol_user($this->student->id, $course->id, 'student');
        $vocab = $this->backup_and_restore($course, true);
        $this->assertSame('Fruit words', $vocab->name);

        // The same words of this site, in the same order.
        $sql = 'SELECT vwi.sortorder, vwi.wordid FROM {vocab_word_instances} vwi WHERE vwi.vocabid = ? ORDER BY vwi.sortorder';
        $this->assertEquals(
            $DB->get_records_sql_menu($sql, [$this->vocab->id]),
            $DB->get_records_sql_menu($sql, [$vocab->id])
        );
        $this->assertEquals(
            $DB->get_records_menu('vocab_stages', ['vocabid' => $this->vocab->id], 'stage', 'stage, completecount'),
            $DB->get_records_menu('vocab_stages', ['vocabid' => $vocab->id], 'stage', 'stage, completecount')
        );

        // The mark that the student gave to the first word.
        $marks = \mod_vocab\word_marks::get_marks((int) $vocab->id, (int) $this->student->id);
        $this->assertSame([(int) key(progress::create($vocab->id)->get_words())], array_keys($marks));

        // Both quizzes, with the first one's category mapped to the restored copy in the other course.
        $progress = progress::create($vocab->id);
        $instances = array_values($progress->get_game_instances(false));
        $this->assertCount(2, $instances);
        $this->assertSame('Fruit quiz', $instances[0]->title);
        $config = json_decode($instances[0]->configdata, true);
        if (\mod_vocab\question_banks::uses_bank_activities()) {
            // Moodle 5.x: on the same site, the original shared question bank is used, as for quizzes.
            $this->assertEquals($this->category->id, $config['categoryid']);
        } else {
            // Moodle 4.x: the questions are copied into the other course.
            $this->assertNotEquals($this->category->id, $config['categoryid']);
            $category = $DB->get_record('question_categories', ['id' => $config['categoryid']], '*', MUST_EXIST);
            $this->assertSame('Fruit', $category->name);
            $this->assertArrayHasKey($category->contextid, \mod_vocab\question_banks::get_contexts($course->id));
        }
        $this->assertSame(0, json_decode($instances[1]->configdata, true)['categoryid']);

        // The words are linked to the restored questions, so the restored quiz has questions.
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $game = gamebase::create($progress->get_vocab(), $cm, $instances[0]);
        $this->assertSame([], $game->get_problems());
        $this->assertCount(2, $game->get_questions(array_keys($progress->get_words())));
        // The other quiz (any category) has questions in the other course: copies (4.x),
        // or the questions of attempts that were saved in a new bank (5.x).
        $game = gamebase::create($progress->get_vocab(), $cm, $instances[1]);
        $this->assertSame([], $game->get_problems());

        // The student's attempt, with its question usage and the words of its questions.
        $attempt = $DB->get_record('vocab_game_attempts', ['gameinstanceid' => $instances[0]->id], '*', MUST_EXIST);
        $this->assertEquals($this->student->id, $attempt->userid);
        $this->assertNotEmpty($attempt->uniqueid);
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $this->assertSame(2, $quba->question_count());
        $slots = json_decode($attempt->data, true)['slots'];
        $this->assertEqualsCanonicalizing(array_keys($progress->get_words()), array_values($slots));
        $this->assertSame(2, $DB->count_records('vocab_word_usages', ['gameattemptid' => $attempt->id]));
        $sql = 'SELECT COUNT(1)
                  FROM {vocab_word_stages} vws
                  JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                 WHERE vwi.vocabid = ? AND vws.userid = ?';
        $this->assertSame(
            $DB->count_records_sql($sql, [$this->vocab->id, $this->student->id]),
            $DB->count_records_sql($sql, [$vocab->id, $this->student->id])
        );
    }

    /**
     * The answers in an unfinished round of flashcards are still about the same words.
     */
    public function test_restore_flashcards_round(): void {
        $id = progress::add_game_instance($this->vocab->id, 'flashcards', progress::STAGE_RECOGNIZE, []);
        $progress = progress::create($this->vocab->id);
        $wordids = array_keys($progress->get_words());
        $instance = $progress->get_game_instances()[$id];
        $progress->start_attempt($instance, (int) $this->student->id, $wordids, 0, ['answers' => [$wordids[1] => 1]]);

        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $vocab = $this->backup_and_restore($course, true);
        $progress = progress::create($vocab->id);
        $instances = array_column($progress->get_game_instances(), 'id', 'name');
        $attempt = progress::get_unfinished_attempt((int) $instances['flashcards'], (int) $this->student->id);
        $newids = array_keys($progress->get_words());
        $this->assertNotEquals($wordids, $newids);
        $this->assertSame([$newids[1] => 1], \vocabgame_flashcards\game::get_answers($attempt));
    }

    /**
     * The word that a student is guessing in "Grow a Word" is still the same word.
     */
    public function test_restore_grow_round(): void {
        $id = progress::add_game_instance($this->vocab->id, 'grow', progress::STAGE_RECOGNIZE, []);
        $progress = progress::create($this->vocab->id);
        $wordids = array_keys($progress->get_words());
        $current = ['wordinstanceid' => $wordids[1], 'guesses' => ['a'], 'clues' => 1];
        $data = ['answers' => [], 'current' => $current];
        $progress->start_attempt($progress->get_game_instances()[$id], (int) $this->student->id, $wordids, 0, $data);

        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $progress = progress::create($this->backup_and_restore($course, true)->id);
        $instances = array_column($progress->get_game_instances(), 'id', 'name');
        $attempt = progress::get_unfinished_attempt((int) $instances['grow'], (int) $this->student->id);
        $current['wordinstanceid'] = array_keys($progress->get_words())[1];
        $this->assertNotEquals($wordids[1], $current['wordinstanceid']);
        $this->assertSame(['answers' => [], 'current' => $current], json_decode($attempt->data, true));
    }

    /**
     * Crosswords are restored without user data too, with their words.
     */
    public function test_restore_crosswords(): void {
        global $DB;
        $id = progress::add_game_instance($this->vocab->id, 'crossword', progress::STAGE_RECALL, []);
        $wordids = array_keys(progress::create($this->vocab->id)->get_words());
        $layout = [
            ['wordinstanceid' => $wordids[1], 'word' => 'banana', 'x' => 0, 'y' => 1, 'down' => 0, 'clue' => 'gloss'],
            ['wordinstanceid' => $wordids[0], 'word' => 'apple', 'x' => 1, 'y' => 1, 'down' => 1, 'clue' => 'definition'],
        ];
        $DB->insert_record('vocab_crosswords', (object) [
            'gameinstanceid' => $id, 'wordcount' => 2, 'layout' => json_encode($layout), 'timecreated' => 1000,
        ]);

        $progress = progress::create($this->backup_and_restore($this->getDataGenerator()->create_course(), false)->id);
        $instances = array_column($progress->get_game_instances(), 'id', 'name');
        $record = $DB->get_record('vocab_crosswords', ['gameinstanceid' => $instances['crossword']], '*', MUST_EXIST);
        $newids = array_keys($progress->get_words());
        $this->assertNotEquals($wordids, $newids);
        $layout[0]['wordinstanceid'] = $newids[1];
        $layout[1]['wordinstanceid'] = $newids[0];
        $this->assertEquals($layout, json_decode($record->layout, true));
        $this->assertEquals(2, $record->wordcount);
    }

    /**
     * A student's unfinished crossword still has the same crossword and words.
     */
    public function test_restore_crossword_attempt(): void {
        global $DB;
        $id = progress::add_game_instance($this->vocab->id, 'crossword', progress::STAGE_RECALL, []);
        $progress = progress::create($this->vocab->id);
        $wordids = array_keys($progress->get_words());
        $word = ['wordinstanceid' => $wordids[1], 'word' => 'banana', 'x' => 0, 'y' => 1, 'down' => 0, 'clue' => 'gloss'];
        $crosswordid = $DB->insert_record('vocab_crosswords', (object) [
            'gameinstanceid' => $id, 'wordcount' => 1, 'layout' => json_encode([$word]), 'timecreated' => 1000,
        ]);
        $data = ['crosswordid' => $crosswordid, 'words' => [$word], 'letters' => ['0,1' => 'b'], 'fixed' => []];
        $progress->start_attempt($progress->get_game_instances()[$id], (int) $this->student->id, [$wordids[1]], 0, $data);

        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $progress = progress::create($this->backup_and_restore($course, true)->id);
        $instances = array_column($progress->get_game_instances(), 'id', 'name');
        $attempt = progress::get_unfinished_attempt((int) $instances['crossword'], (int) $this->student->id);
        $data['crosswordid'] = (int) $DB->get_field('vocab_crosswords', 'id', ['gameinstanceid' => $instances['crossword']]);
        $data['words'][0]['wordinstanceid'] = array_keys($progress->get_words())[1];
        $this->assertNotEquals($crosswordid, $data['crosswordid']);
        $this->assertSame($data, json_decode($attempt->data, true));
    }

    /**
     * Restored from a backup of the whole course, into a new course: the quiz uses the
     * restored copy of its category in the new course, and has questions.
     */
    public function test_restore_course_backup(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $vocab = $this->backup_and_restore($course, false, true);
        $progress = progress::create($vocab->id);
        $instances = array_values($progress->get_game_instances(false));
        $this->assertCount(2, $instances);
        $categoryid = json_decode($instances[0]->configdata, true)['categoryid'];
        $this->assertNotEquals($this->category->id, $categoryid);
        $category = $DB->get_record('question_categories', ['id' => $categoryid], '*', MUST_EXIST);
        $this->assertSame('Fruit', $category->name);
        $this->assertArrayHasKey($category->contextid, \mod_vocab\question_banks::get_contexts($course->id));
        $game = gamebase::create($progress->get_vocab(), get_coursemodule_from_instance('vocab', $vocab->id), $instances[0]);
        $this->assertSame([], $game->get_problems());
        $this->assertCount(2, $game->get_questions(array_keys($progress->get_words())));
    }

    /**
     * Restored without user data: no attempts or progress.
     */
    public function test_restore_without_user_data(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $vocab = $this->backup_and_restore($course, false);
        $instanceids = $DB->get_fieldset_select('vocab_game_instances', 'id', 'vocabid = ?', [$vocab->id]);
        $this->assertCount(2, $instanceids);
        [$select, $params] = $DB->get_in_or_equal($instanceids);
        $this->assertSame(0, $DB->count_records_select('vocab_game_attempts', "gameinstanceid $select", $params));
        $this->assertSame(0, $DB->count_records_sql(
            'SELECT COUNT(1) FROM {vocab_word_stages} vws
               JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid WHERE vwi.vocabid = ?',
            [$vocab->id]
        ));
    }

    /**
     * Every field of every table is restored as it was, except for ids that are different in the copy.
     * If this fails for a new field, the field needs to be mapped on restore, or listed here.
     */
    public function test_restore_all_fields(): void {
        global $DB;
        $wordid = $DB->get_field('vocab_words', 'id', ['word' => 'apple']);
        $lemmaid = $DB->get_field('vocab_words', 'lemmaid', ['id' => $wordid]);
        $senseid = \mod_vocab\dictionary::get_sense_id((int) $lemmaid, 'NOUN', 1);
        $DB->set_field('vocab_word_instances', 'senseid', $senseid, ['wordid' => $wordid]);
        $DB->set_field('vocab_word_instances', 'enabled', 0, ['vocabid' => $this->vocab->id, 'senseid' => 0]);
        $instances = $DB->get_records('vocab_word_instances', ['vocabid' => $this->vocab->id], 'id', 'id');
        $state = ['userid' => $this->student->id, 'wordinstanceid' => key($instances), 'state' => 2];
        $DB->insert_record('vocab_word_states', (object) $state);
        // A teacher changed a score, and marked a word as completed.
        $progress = progress::create($this->vocab->id);
        $attempt = $DB->get_record('vocab_game_attempts', ['userid' => $this->student->id], '*', MUST_EXIST);
        $wordattemptid = $DB->get_field('vocab_word_attempts', 'MIN(id)', []);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $progress->change_scores($attempt, [$wordattemptid => 90], (int) $teacher->id);
        $progress->complete_word((int) $this->student->id, (int) key($progress->get_words()), (int) $teacher->id);

        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $vocab = $this->backup_and_restore($course, true);

        $games = '{vocab_game_instances} g ON g.id = ';
        $words = '{vocab_word_instances} p ON p.id = t.wordinstanceid WHERE p.vocabid = ?';
        $attempts = '{vocab_game_attempts} a ON a.id = ';
        $tables = [
            'vocab' => 'WHERE t.id = ?',
            'vocab_stages' => 'WHERE t.vocabid = ?',
            'vocab_word_instances' => 'WHERE t.vocabid = ?',
            'vocab_game_instances' => 'WHERE t.vocabid = ?',
            'vocab_game_attempts' => "JOIN $games t.gameinstanceid WHERE g.vocabid = ?",
            'vocab_word_usages' => "JOIN $attempts t.gameattemptid JOIN $games a.gameinstanceid WHERE g.vocabid = ?",
            'vocab_word_attempts' => "JOIN {vocab_word_usages} u ON u.id = t.wordusageid
                JOIN $attempts u.gameattemptid JOIN $games a.gameinstanceid WHERE g.vocabid = ?",
            'vocab_score_changes' => "JOIN {vocab_word_attempts} s ON s.id = t.wordattemptid
                JOIN {vocab_word_usages} u ON u.id = s.wordusageid
                JOIN $attempts u.gameattemptid JOIN $games a.gameinstanceid WHERE g.vocabid = ?",
            'vocab_word_stages' => "JOIN $words",
            'vocab_word_states' => "JOIN $words",
            'vocab_word_marks' => "JOIN $words",
        ];
        // These are ids of things that are copied too, or JSON that has such ids in it.
        $mapped = array_flip([
            'id', 'course', 'vocabid', 'gameinstanceid', 'gameattemptid', 'wordinstanceid', 'wordusageid',
            'uniqueid', 'data', 'configdata', 'wordattemptid',
        ]);
        foreach ($tables as $table => $sql) {
            $records = [];
            foreach ([$this->vocab->id, $vocab->id] as $vocabid) {
                $records[] = array_map(
                    fn($record) => array_diff_key((array) $record, $mapped),
                    array_values($DB->get_records_sql("SELECT t.* FROM {{$table}} t $sql ORDER BY t.id", [$vocabid]))
                );
            }
            $this->assertNotEmpty($records[0], $table);
            $this->assertSame($records[0], $records[1], $table);
        }
    }

    /**
     * Restored on a site where no games have been used yet: games that are installed there are restored, with
     * the attempts at them, and other games are skipped.
     */
    public function test_restore_on_new_site(): void {
        global $DB;
        $gameid = $DB->insert_record('vocab_games', (object) ['name' => 'notinstalled', 'enabled' => 1]);
        $other = $DB->get_record('vocab_game_instances', ['id' => $this->quizid]);
        $DB->insert_record('vocab_game_instances', (object) (['gameid' => $gameid, 'sortorder' => 99] + (array) $other));
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $vocab = $this->backup_and_restore($course, true, false, fn() => $DB->delete_records('vocab_games'));

        $instances = array_values(progress::create($vocab->id)->get_game_instances(false));
        $this->assertSame(['quiz', 'quiz'], array_column($instances, 'name'));
        $this->assertSame('Fruit quiz', $instances[0]->title);
        $this->assertSame(1, $DB->count_records('vocab_game_attempts', ['gameinstanceid' => $instances[0]->id]));
        $this->assertSame(['quiz'], $DB->get_fieldset_select('vocab_games', 'name', ''));
        $this->assertSame(2, $DB->count_records('vocab_game_instances', ['vocabid' => $vocab->id]));
    }

    /**
     * Duplicated in the same course: the copy uses the same question category.
     */
    public function test_duplicate(): void {
        global $DB;
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        if (method_exists('\\core_courseformat\\local\\cmactions', 'duplicate')) {
            // Moodle 5.2 and later.
            $newcm = \core_courseformat\formatactions::cm($this->course->id)->duplicate($cm->id);
        } else {
            $newcm = duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($cm->id));
        }
        $instances = array_values(progress::create($newcm->instance)->get_game_instances(false));
        $this->assertCount(2, $instances);
        $this->assertEquals($this->category->id, json_decode($instances[0]->configdata, true)['categoryid']);
        $this->assertSame(2, $DB->count_records('vocab_word_instances', ['vocabid' => $newcm->instance]));
    }
}
