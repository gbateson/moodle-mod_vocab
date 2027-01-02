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

namespace vocabgame_quiz;

use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_quiz\game::class)]
/**
 * Tests for the quiz game.
 *
 * @package    vocabgame_quiz
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_quiz\game
 */
final class game_test extends \advanced_testcase {
    /**
     * A student answers questions about their words, and each word gets the score of its question.
     */
    public function test_play(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple', 'banana', 'cherry']);
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        $student = $generator->create_and_enrol($course, 'student');

        // True/false questions about apple and banana; none about cherry.
        $questions = $generator->get_plugin_generator('core_question');
        $questioncontext = $generator->get_plugin_generator('mod_vocab')->get_question_context($course);
        $category = $questions->create_question_category(['contextid' => $questioncontext->id]);
        $words = $DB->get_records_menu('vocab_words', null, '', 'word, id');
        foreach (['apple', 'banana'] as $word) {
            $question = $questions->create_question('truefalse', null, ['category' => $category->id, 'name' => $word]);
            progress::link_questions((int) $words[$word], [$question->id]);
        }

        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, ['wordcount' => 5]);
        $progress = progress::create($vocab->id);
        $instances = $progress->get_game_instances();
        $instance = reset($instances);
        $game = \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $instance);
        $this->assertInstanceOf(game::class, $game);
        $this->assertSame('Quiz (Recognize)', $game->get_label());

        // Only words with questions are ready.
        $wordinstances = $progress->get_words();
        $ids = array_flip(array_map(function ($word) {
            return $word->word;
        }, $wordinstances));
        $this->assertEqualsCanonicalizing([$ids['apple'], $ids['banana']], $game->get_ready_words(array_keys($wordinstances)));
        $this->assertSame([true, ''], $progress->get_game_state($game, (int) $student->id));

        // The attempt has a question about each word that has one.
        $this->setUser($student);
        $attempt = $game->start_attempt((int) $student->id);
        $slots = game::get_slots($attempt);
        $this->assertEqualsCanonicalizing([$ids['apple'], $ids['banana']], array_values($slots));

        // The student answers apple's question correctly, and banana's wrongly.
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $responses = [];
        foreach ($slots as $slot => $wordinstanceid) {
            $responses[$slot] = ['answer' => ($wordinstanceid == $ids['apple']) ? 1 : 0];
        }
        $postdata = $quba->prepare_simulated_post_data($responses);
        $scores = $game->process_attempt($attempt, true, $postdata);
        $this->assertEquals([$ids['apple'] => 1.0, $ids['banana'] => 0.0], $scores);

        // The scores are recorded: apple is mastered, banana is in progress, cherry is not started.
        $this->assertSame([3, 1, 1, 1], $progress->get_counts((int) $student->id));
        $this->assertNull(progress::get_unfinished_attempt($instance->id, (int) $student->id));

        // The report about the attempt shows the questions, with the student's marks.
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $GLOBALS['PAGE']->set_url('/mod/vocab/report.php', ['id' => $cm->id]);
        $html = $game->render_attempt($DB->get_record('vocab_game_attempts', ['id' => $attempt->id]));
        $this->assertSame(2, substr_count($html, 'class="que truefalse deferredfeedback'));
        $this->assertStringContainsString('Mark 1.00 out of 1.00', $html);

        // Only banana is left, and it has a question, so the game can be played again.
        $this->assertSame([true, ''], $progress->get_game_state($game, (int) $student->id));
    }

    /**
     * A category limits the questions that are used.
     */
    public function test_category(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple']);
        progress::save_stages($vocab->id, [progress::STAGE_RECALL => [1, 1]]);
        $questions = $generator->get_plugin_generator('core_question');
        $questioncontext = $generator->get_plugin_generator('mod_vocab')->get_question_context($course);
        $one = $questions->create_question_category(['contextid' => $questioncontext->id]);
        $two = $questions->create_question_category(['contextid' => $questioncontext->id]);
        $question = $questions->create_question('truefalse', null, ['category' => $one->id]);
        progress::link_questions((int) $DB->get_field('vocab_words', 'id', ['word' => 'apple']), [$question->id]);
        $wordinstanceid = (int) $DB->get_field('vocab_word_instances', 'id', ['vocabid' => $vocab->id]);

        foreach ([0 => 1, $one->id => 1, $two->id => 0] as $categoryid => $expected) {
            $instance = (object) ['id' => 1, 'stage' => 'recall', 'name' => 'quiz',
                'configdata' => json_encode(['categoryid' => $categoryid])];
            $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
            $this->assertCount($expected, $game->get_ready_words([$wordinstanceid]), "category $categoryid");
        }
        $menu = game::get_category_menu(\context_module::instance($cm->id));
        $this->assertArrayHasKey($one->id, $menu);
        $this->assertArrayHasKey(0, $menu);
    }

    /**
     * Questions for words that have none are made in the background, by the question bank tool.
     */
    public function test_make_materials(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple', 'banana']);
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        $questions = $generator->get_plugin_generator('core_question');
        $questioncontext = $generator->get_plugin_generator('mod_vocab')->get_question_context($course);
        $category = $questions->create_question_category(['contextid' => $questioncontext->id]);
        $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
        progress::link_questions((int) $DB->get_field('vocab_words', 'id', ['word' => 'apple']), [$question->id]);

        $config = ['materialqtype' => 'truefalse', 'materiallevel' => 'B1', 'materialcount' => 3];
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, $config);
        $progress = progress::create($vocab->id);
        $instances = $progress->get_game_instances();
        $game = \mod_vocab\gamebase::create($progress->get_vocab(), $cm, reset($instances));
        $this->assertTrue($game->can_make_materials());

        $banana = (int) $DB->get_field_sql("SELECT vwi.id FROM {vocab_word_instances} vwi
            JOIN {vocab_words} vw ON vw.id = vwi.wordid WHERE vw.word = 'banana'");
        $summary = $game->get_materials_summary();
        $this->assertSame(['total' => 2, 'ready' => 1, 'pending' => 0, 'missing' => [$banana]], $summary);

        $this->setUser($teacher);
        $this->assertSame(1, $game->make_materials($summary['missing'], (int) $teacher->id));
        $log = $DB->get_record('vocabtool_questionbank_log', ['vocabid' => $vocab->id], '*', MUST_EXIST);
        $this->assertSame('truefalse', $log->qtype);
        $this->assertSame('B1', $log->qlevel);
        $this->assertEquals(3, $log->qcount);
        $this->assertEquals(\vocabtool_questionbank\tool::TASKSTATUS_QUEUED, $log->status);
        $this->assertEquals(game::get_default_promptid(), $log->promptid);
        $this->assertTrue($DB->record_exists('task_adhoc', ['id' => $log->taskid]));

        // Now banana's questions are being made, so they are not made again.
        $this->assertSame(['total' => 2, 'ready' => 1, 'pending' => 1, 'missing' => []], $game->get_materials_summary());
    }

    /**
     * Teachers are told when the quiz's category has been deleted, has no questions,
     * or has no questions about the activity's words. A deleted category is treated
     * as any category, so that students can still play.
     */
    public function test_problems(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple']);
        $questions = $generator->get_plugin_generator('core_question');
        $questioncontext = $generator->get_plugin_generator('mod_vocab')->get_question_context($course);
        $linked = $questions->create_question_category(['contextid' => $questioncontext->id, 'name' => 'Linked']);
        $empty = $questions->create_question_category(['contextid' => $questioncontext->id, 'name' => 'Empty']);
        $other = $questions->create_question_category(['contextid' => $questioncontext->id, 'name' => 'Other']);
        $question = $questions->create_question('truefalse', null, ['category' => $linked->id]);
        $questions->create_question('truefalse', null, ['category' => $other->id]);
        progress::link_questions((int) $DB->get_field('vocab_words', 'id', ['word' => 'apple']), [$question->id]);
        $wordinstanceid = (int) $DB->get_field('vocab_word_instances', 'id', ['vocabid' => $vocab->id]);
        $deleted = $questions->create_question_category(['contextid' => $questioncontext->id]);
        $DB->delete_records('question_categories', ['id' => $deleted->id]);

        $plugin = 'vocabgame_quiz';
        $expected = [
            0 => [[], 1],
            $linked->id => [[], 1],
            $empty->id => [[get_string('problemcategoryempty', $plugin, 'Empty')], 0],
            $other->id => [[get_string('problemcategorynowords', $plugin, 'Other')], 0],
            $deleted->id => [[get_string('problemcategorymissing', $plugin)], 1],
        ];
        foreach ($expected as $categoryid => [$problems, $ready]) {
            $instance = (object) ['id' => 1, 'stage' => 'recognize', 'name' => 'quiz',
                'configdata' => json_encode(['categoryid' => $categoryid])];
            $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
            $this->assertSame($problems, $game->get_problems(), "category $categoryid");
            $this->assertCount($ready, $game->get_ready_words([$wordinstanceid]), "category $categoryid");
            $this->assertSame($categoryid == $deleted->id, $game->is_category_missing());
        }

        // Missing questions are made in the default category, not in the deleted one.
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $instance = (object) ['id' => 1, 'stage' => 'recognize', 'name' => 'quiz',
            'configdata' => json_encode(['categoryid' => $deleted->id])];
        $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
        $this->assertSame(1, $game->make_materials([$wordinstanceid], (int) $teacher->id));
        $this->assertEquals(
            \mod_vocab\question_banks::get_default_category($course)->id,
            $DB->get_field('vocabtool_questionbank_log', 'parentcatid', ['vocabid' => $vocab->id])
        );
    }

    /**
     * In the app, each type of question that is allowed there can be answered, and is marked. An answer that is saved, then
     * changed, or sent again because the reply was lost, is not an error.
     */
    public function test_save_answers(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        $questions = $generator->get_plugin_generator('core_question');
        $contextid = $vocabgenerator->get_question_context($course)->id;
        $category = $questions->create_question_category(['contextid' => $contextid])->id;
        foreach (game::APP_QTYPES as $qtype) {
            $which = ($qtype === 'gapselect') ? 'missingchoiceno' : null;
            $question = $questions->create_question($qtype, $which, ['category' => $category]);
            $vocabgenerator->create_word(['vocabid' => $vocab->id, 'word' => "word$qtype"]);
            progress::link_questions((int) $DB->get_field('vocab_words', 'id', ['word' => "word$qtype"]), [$question->id]);
        }
        $id = progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, ['wordcount' => 20]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $game = \mod_vocab\mobile_support::get_game($id);
        $GLOBALS['PAGE']->set_url('/mod/vocab/game/frame.php');
        [$html, $reason] = $game->render_game((int) $student->id);
        $this->assertSame('', $reason);
        $this->assertStringContainsString('data-attemptid', $html);
        $this->assertStringNotContainsString('sesskey', $html);
        $this->assertStringNotContainsString('type="submit"', $html);
        $attempt = progress::get_unfinished_attempt($id, (int) $student->id);
        $this->assertCount(count(game::APP_QTYPES), game::get_slots($attempt));

        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $correct = [];
        foreach ($quba->get_slots() as $slot) {
            foreach ($quba->get_question($slot)->get_correct_response() as $name => $value) {
                $correct[] = ['name' => $quba->get_field_prefix($slot) . $name, 'value' => (string) $value];
            }
        }
        $send = function (array $answers, bool $finish) use ($attempt): bool {
            return external\save_answers::execute((int) $attempt->id, $answers, $finish)['finished'];
        };
        $this->assertFalse($send([], false));
        $this->assertFalse($send($correct, false));
        $this->assertFalse($send($correct, false));
        $this->assertTrue($send($correct, true));
        $this->assertTrue($send([], true), 'It is finished already, so nothing changes.');
        $this->assertEquals(100, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));

        // Another student cannot change it.
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $this->expectException(\dml_missing_record_exception::class);
        $send([], true);
    }

    /**
     * A recording for a SpeakUp question is saved in the app, each time that the answers are sent, if SpeakUp can be used
     * there.
     */
    public function test_speakup_in_app(): void {
        global $CFG, $DB;
        if (!method_exists('\\qtype_speakup\\mobile_support', 'works_in_frames')) {
            $this->markTestSkipped('This needs qtype_speakup.');
        }
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        [$game, $student, , $ids] = $this->create_late_quiz('speakup', 'manual');
        $userid = (int) $student->id;
        $this->setUser($student);
        $game->set_in_app();

        set_config('enablewebservices', 1);
        set_config('enablemobilewebservice', 1);
        set_config('mobileapp', 0, 'qtype_speakup');
        $this->assertNotContains('speakup', game::get_app_qtypes());
        $this->assertArrayNotHasKey($ids['banana'], $game->get_questions(array_values($ids)));
        set_config('mobileapp', 1, 'qtype_speakup');
        $this->assertContains('speakup', game::get_app_qtypes());
        $this->assertArrayHasKey($ids['banana'], $game->get_questions(array_values($ids)));

        $GLOBALS['PAGE']->set_url('/mod/vocab/game/frame.php');
        [$html, $reason] = $game->render_game($userid);
        $this->assertSame('', $reason);
        $this->assertStringContainsString('id="qtype_speakup-mobile"', $html);
        $attempt = progress::get_unfinished_attempt((int) $game->get_instance()->id, $userid);
        $slot = array_search($ids['banana'], game::get_slots($attempt));
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $name = $quba->get_field_prefix($slot) . 'recording';
        $this->assertSame(1, preg_match('/name="' . preg_quote($name, '/') . '" value="(\d+)"/', $html, $matches));

        $getfiles = function () use ($attempt, $slot, $game): array {
            $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
            $files = $quba->get_question_attempt($slot)->get_last_qt_files('recording', $game->get_context()->id);
            return array_values(array_map(fn($file) => $file->get_content(), $files));
        };
        $record = [
            'contextid' => \context_user::instance($userid)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => (int) $matches[1], 'filepath' => '/', 'filename' => 'recording.ogg',
        ];
        $fs = get_file_storage();
        $file = $fs->create_file_from_string($record, 'First');
        $game->save_app_answers($attempt, [$name => $matches[1]], false);
        $this->assertSame(['First'], $getfiles());
        // The student records it again. The field is the same, but the file is not.
        $file->delete();
        $fs->create_file_from_string($record, 'Second');
        $game->save_app_answers($attempt, [$name => $matches[1]], false);
        $this->assertSame(['Second'], $getfiles());
        $game->save_app_answers($attempt, [$name => $matches[1]], true);
        $this->assertSame(['Second'], $getfiles());
        $this->assertCount(1, progress::get_waiting_words((int) $attempt->id));
    }

    /**
     * Make a quiz with a true/false question about "apple", and another question about "banana".
     *
     * @param string $qtype the type of the other question.
     * @param string|null $which
     * @return array [the game, the student, the teacher, word => word instance id, the id of the other question]
     */
    protected function create_late_quiz(string $qtype, ?string $which = null): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id, 'name' => 'Words']);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple', 'banana']);
        progress::save_stages($vocab->id, [progress::STAGE_PRODUCE => [1, 1]]);
        $questions = $generator->get_plugin_generator('core_question');
        $contextid = $generator->get_plugin_generator('mod_vocab')->get_question_context($course)->id;
        $category = $questions->create_question_category(['contextid' => $contextid])->id;
        $words = $DB->get_records_menu('vocab_words', null, '', 'word, id');
        $question = $questions->create_question('truefalse', null, ['category' => $category]);
        progress::link_questions((int) $words['apple'], [$question->id]);
        $question = $questions->create_question($qtype, $which, ['category' => $category, 'name' => 'Late']);
        progress::link_questions((int) $words['banana'], [$question->id]);
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_PRODUCE);
        $progress = progress::create($vocab->id);
        $instances = $progress->get_game_instances();
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $game = \mod_vocab\gamebase::create($progress->get_vocab(), $cm, reset($instances));
        $ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $student = $generator->create_and_enrol($course, 'student', ['firstname' => 'Sam']);
        return [$game, $student, $generator->create_and_enrol($course, 'editingteacher'), $ids, (int) $question->id];
    }

    /**
     * Answer both questions, the first one correctly, and finish.
     *
     * @param game $game
     * @param int $userid
     * @param int $late the word instance id of the other question's word.
     * @param array $response the answer to it.
     * @return \stdClass the attempt.
     */
    protected function finish_late_quiz(game $game, int $userid, int $late, array $response): \stdClass {
        $attempt = $game->start_attempt($userid);
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $post = [];
        foreach (game::get_slots($attempt) as $slot => $wordinstanceid) {
            $post[$quba->get_field_prefix($slot) . ':sequencecheck'] = 1;
            foreach (($wordinstanceid == $late) ? $response : ['answer' => 1] as $name => $value) {
                $post[$quba->get_field_prefix($slot) . $name] = $value;
            }
        }
        $game->process_attempt($attempt, true, $post);
        return $attempt;
    }

    /**
     * A word whose answer a teacher must mark has no score, and does not change the student's progress, until the teacher
     * gives it one. An answer that was left empty gets 0.
     */
    public function test_waiting_for_teacher(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        [$game, $student, $teacher, $ids] = $this->create_late_quiz('essay', 'plain');
        $userid = (int) $student->id;
        $progress = $game->get_progress();
        $this->setUser($student);
        $response = ['answer' => 'I eat one.', 'answerformat' => FORMAT_PLAIN];
        $attempt = $this->finish_late_quiz($game, $userid, $ids['banana'], $response);

        // The apple is done. The banana is not started, and does not count in the attempt's score.
        $this->assertEquals(100, $attempt->score);
        $this->assertSame([2, 1, 0, 1], $progress->get_counts($userid));
        $waiting = progress::get_waiting_words((int) $attempt->id);
        $this->assertEquals([$ids['banana']], array_values($waiting));
        $this->assertSame([false, 'waiting'], $progress->get_game_state($game, $userid));
        $this->assertNull($game->start_attempt($userid));
        $statistics = $progress->get_score_statistics('userid', (string) $userid, []);
        $this->assertSame(1, $statistics[$userid]->scores);

        // After a day, the student can answer it again.
        $DB->set_field('vocab_word_attempts', 'timecreated', time() - DAYSECS - 1, ['id' => key($waiting)]);
        $this->assertSame([true, ''], $progress->get_game_state($game, $userid));

        // The teacher leaves it, and then gives it a score.
        $this->assertSame([], $progress->change_scores($attempt, [key($waiting) => null], (int) $teacher->id));
        $changes = $progress->change_scores($attempt, [key($waiting) => 70], (int) $teacher->id);
        $this->assertCount(1, $changes);
        $this->assertNull($changes[0]->oldscore);
        $this->assertEquals(85, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
        $this->assertSame([], progress::get_waiting_words((int) $attempt->id));
        $this->assertSame([2, 1, 1, 0], $progress->get_counts($userid));

        // A mark that comes later does not replace the teacher's score.
        $this->assertSame(0, $progress->add_late_scores($attempt, [$ids['banana'] => 1]));

        // Another student does not answer, so there is nothing to mark.
        $other = $this->getDataGenerator()->create_and_enrol(get_course($progress->get_vocab()->course), 'student');
        $this->setUser($other);
        $response['answer'] = '';
        $attempt = $this->finish_late_quiz($game, (int) $other->id, $ids['banana'], $response);
        $this->assertSame([], progress::get_waiting_words((int) $attempt->id));
        $this->assertEquals(50, $attempt->score);

        // Teachers who preview the quiz do not have to wait.
        $this->setUser($teacher);
        $response['answer'] = 'I eat one.';
        $attempt = $this->finish_late_quiz($game, (int) $teacher->id, $ids['banana'], $response);
        $this->assertCount(1, progress::get_waiting_words((int) $attempt->id));
        $this->assertSame([], $game->get_waiting_words((int) $teacher->id));
        $this->assertSame([true, ''], $progress->get_game_state($game, (int) $teacher->id));
        $this->assertNotNull($game->start_attempt((int) $teacher->id));
    }

    /**
     * A SpeakUp answer is assessed by AI in the background, and then its word gets a score, and the student is told. If it
     * cannot be assessed, the teachers are told.
     */
    public function test_speakup(): void {
        global $CFG, $DB;
        if (!method_exists('\\qtype_speakup\\ai_queue', 'queue_attempt')) {
            $this->markTestSkipped('This needs qtype_speakup.');
        }
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/type/speakup/tests/helper.php');
        $this->resetAfterTest();
        $this->preventResetByRollback(); // Needed to send messages.
        $this->setAdminUser();
        \qtype_speakup_test_helper::allow_any_curl_url();
        [$game, $student, $teacher, $ids, $questionid] = $this->create_late_quiz('speakup', 'basic');
        $provider = \qtype_speakup_test_helper::create_provider();
        $DB->set_field('qtype_speakup_options', 'aiproviderid', $provider->id, ['questionid' => $questionid]);
        $DB->set_field('qtype_speakup_options', 'aiweighting', 100, ['questionid' => $questionid]);
        $DB->set_field('qtype_speakup_options', 'aiassessment', 1, ['questionid' => $questionid]);
        \question_bank::notify_question_edited($questionid);

        $play = function (\stdClass $user) use ($game, $ids): \stdClass {
            $this->setUser($user);
            $draftid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($user->id)->id, 'component' => 'user', 'filearea' => 'draft',
                'itemid' => $draftid, 'filepath' => '/', 'filename' => 'recording.mp3',
            ], "ID3\x04\x00\x00\x00\x00\x00\x00audio");
            $response = ['recording' => $draftid, 'browsertranscript' => 'I eat a banana'];
            $attempt = $this->finish_late_quiz($game, (int) $user->id, $ids['banana'], $response);
            $this->setAdminUser();
            return $attempt;
        };
        $assess = function (array $reply): array {
            $tasks = \core\task\manager::get_adhoc_tasks(\qtype_speakup\task\assess_response::class);
            $this->assertCount(1, $tasks);
            $task = reset($tasks);
            $task->set_attempts_available(1);
            \curl::mock_response(json_encode($reply));
            $sink = $this->redirectMessages();
            ob_start();
            try {
                $task->execute();
            } finally {
                ob_end_clean();
            }
            \core\task\manager::clear_static_caches();
            $GLOBALS['DB']->delete_records('task_adhoc', ['id' => $task->get_id()]);
            return $sink->get_messages();
        };

        $attempt = $play($student);
        $this->assertEquals([$ids['banana']], array_values(progress::get_waiting_words((int) $attempt->id)));
        $content = "Good.\nSCORE: 80";
        $messages = $assess(['choices' => [['message' => ['content' => $content]]]]);
        $this->assertSame([], progress::get_waiting_words((int) $attempt->id));
        // The question's mark combines the AI's score with its target phrases.
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $fraction = $quba->get_question_fraction(array_search($ids['banana'], game::get_slots($attempt)));
        $this->assertGreaterThan(0.5, $fraction);
        $score = $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]);
        $this->assertEqualsWithDelta(50 * (1 + $fraction), $score, 0.01);
        $this->assertCount(1, $messages);
        $this->assertEquals($student->id, $messages[0]->useridto);
        $this->assertStringContainsString("review=$attempt->id", $messages[0]->contexturl);
        $this->assertStringContainsString('Words', $messages[0]->fullmessage);

        // The AI gives no answer, so the word still waits, and the teacher is asked to give a score.
        $course = get_course($game->get_cm()->course);
        $other = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Olly']);
        $attempt = $play($other);
        $messages = $assess(['error' => ['message' => 'No']]);
        $this->assertCount(1, progress::get_waiting_words((int) $attempt->id));
        $this->assertCount(1, $messages);
        $this->assertEquals($teacher->id, $messages[0]->useridto);
        $this->assertStringContainsString('/mod/vocab/report.php', $messages[0]->contexturl);
        $this->assertStringContainsString('Olly', $messages[0]->fullmessage);
    }
}
