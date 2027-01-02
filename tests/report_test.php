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

namespace mod_vocab;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\progress::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\event\report_viewed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\event\scores_changed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\event\attempt_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\event\word_completion_changed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\form\scores::class)]
/**
 * Tests for the reports about what students have done.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab\report
 * @covers     \mod_vocab\progress
 * @covers     \mod_vocab\event\report_viewed
 * @covers     \mod_vocab\event\scores_changed
 * @covers     \mod_vocab\event\attempt_deleted
 * @covers     \mod_vocab\event\word_completion_changed
 * @covers     \mod_vocab\form\scores
 */
final class report_test extends \advanced_testcase {
    /** @var \stdClass */
    protected $course;

    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var \stdClass[] name => user: teacher, ann, bob and cat. */
    protected $users;

    /** @var \stdClass[] name => attempt. */
    protected $attempts;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make an activity with three words and two stages. Ann has completed "apple" and started "banana",
     * Bob has passed "apple" and has an attempt that is not finished, and Cat has done nothing.
     *
     * @param array $settings of the activity.
     */
    protected function make_activity(array $settings = []): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', ['course' => $this->course->id] + $settings);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($this->vocab->id, ['apple', 'banana', 'cherry']);
        progress::save_stages($this->vocab->id, [progress::STAGE_LEARN => [1, 1], progress::STAGE_RECALL => [1, 2]]);
        progress::add_game_instance($this->vocab->id, 'memory', progress::STAGE_LEARN, [], 'Pairs');
        progress::add_game_instance($this->vocab->id, 'quiz', progress::STAGE_RECALL, []);
        $this->users['teacher'] = $generator->create_and_enrol($this->course, 'teacher');
        $this->users['editor'] = $generator->create_and_enrol($this->course, 'editingteacher');
        foreach (['ann', 'bob', 'cat'] as $name) {
            $user = ['firstname' => ucfirst($name), 'lastname' => 'Student'];
            $this->users[$name] = $generator->create_and_enrol($this->course, 'student', $user);
        }
        $play = fn($name, $game, $words, $scores) => $vocabgenerator->create_game_attempt([
            'vocabid' => $this->vocab->id, 'userid' => $this->users[$name]->id,
            'game' => $game, 'words' => $words, 'scores' => $scores,
        ]);
        $this->attempts['annpairs'] = $play('ann', 'Pairs', 'apple, banana', '100, 0');
        $this->attempts['annquiz'] = $play('ann', 'quiz', 'apple', '100');
        $play('ann', 'quiz', 'apple', '80');
        $this->attempts['bobpairs'] = $play('bob', 'Pairs', 'apple', '100');
        $this->attempts['bobquiz'] = $play('bob', 'quiz', 'apple', '');
        $words = progress::create((int) $this->vocab->id)->get_words();
        $this->ids = array_flip(array_map(fn($word) => $word->word, $words));
    }

    /**
     * Get the reports, as a user sees them.
     *
     * @param string $name of the user.
     * @param string $sort
     * @param bool $desc
     * @return report
     */
    protected function get_report(string $name, string $sort = '', bool $desc = false): report {
        global $PAGE;
        $this->setUser($this->users[$name]);
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/vocab/report.php', ['id' => $cm->id]);
        $PAGE->set_cm($cm, $this->course);
        $renderer = $PAGE->get_renderer('mod_vocab');
        $activity = activity::create($this->course, $cm, $this->vocab);
        $renderer->attach_activity($activity);
        return new report($activity, $renderer, $sort, $desc);
    }

    /**
     * Get the text of the cells of a table.
     *
     * @param array $section from a report.
     * @return string[][]
     */
    protected function get_cells(array $section): array {
        // Without the initials that are shown for users who have no picture.
        $text = fn($html) => trim(strip_tags(preg_replace('~<span[^>]*userinitials[^>]*>[^<]*</span>~', '', $html)));
        return array_map(
            fn($row) => array_map(fn($cell) => $text($cell['html']), $row['cells']),
            $section['table']['rows'] ?? []
        );
    }

    /**
     * The report about the class has the same counts and grades as each student's own results.
     */
    public function test_export_students(): void {
        global $OUTPUT;
        foreach ([[], ['gradepartial' => 1], ['gradecount' => 2]] as $settings) {
            $this->make_activity($settings);
            $progress = progress::create((int) $this->vocab->id);
            $cells = $this->get_cells($this->get_report('teacher')->export_students()['sections'][0]);
            $this->assertCount(3, $cells);
            foreach (['ann', 'bob', 'cat'] as $i => $name) {
                $userid = (int) $this->users[$name]->id;
                [, $completed, $inprogress, $notstarted] = $progress->get_counts($userid);
                $grade = format_float($progress->get_grade($userid), 0) . '%';
                $expected = [fullname($this->users[$name]), "$completed", "$inprogress", "$notstarted"];
                $this->assertSame($expected, array_slice($cells[$i], 0, 4));
                $this->assertSame($grade, $cells[$i][5]);
            }
            $this->assertSame(['1', '1', '1'], array_slice($cells[0], 1, 3));
            $this->assertSame(['3', '2', '0'], array_column($cells, 4));
            $this->assertSame('Never', $cells[2][6]);
        }

        // The students who need help can be shown first.
        $data = $this->get_report('teacher', 'grade')->export_students();
        $this->assertStringStartsWith('Cat', $this->get_cells($data['sections'][0])[0][0]);
        $data = $this->get_report('teacher', 'grade', true)->export_students();
        $this->assertStringStartsWith('Ann', $this->get_cells($data['sections'][0])[0][0]);
        $this->assertTrue($data['sections'][0]['table']['columns'][5]['desc']);
        $html = $OUTPUT->render_from_template('mod_vocab/report', $data);
        $this->assertStringContainsString('aria-sort="descending"', $html);
        // The time is last, whichever the order, if there is none.
        foreach ([false, true] as $desc) {
            $data = $this->get_report('teacher', 'last', $desc)->export_students();
            $this->assertStringStartsWith('Cat', $this->get_cells($data['sections'][0])[2][0]);
        }
    }

    /**
     * The reports about the words show which are hard, and for whom.
     */
    public function test_export_words(): void {
        $this->make_activity();
        $cells = $this->get_cells($this->get_report('teacher')->export_words()['sections'][0]);
        $this->assertSame([
            ['apple', '1', '1', '1', '4', '100%'],
            ['banana', '0', '1', '2', '1', '0%'],
            ['cherry', '0', '0', '3', '0', '-'],
        ], $cells);
        $cells = $this->get_cells($this->get_report('teacher', 'successrate')->export_words()['sections'][0]);
        $this->assertSame(['banana', 'apple', 'cherry'], array_column($cells, 0));

        $data = $this->get_report('teacher')->export_word($this->ids['apple']);
        $this->assertSame('apple', $data['title']);
        $cells = $this->get_cells($data['sections'][0]);
        $this->assertSame(['1 / 1', '2 / 2', '3', '100%'], array_slice($cells[0], 1, 4));
        $this->assertSame(['1 / 1', '0 / 2', '1', '100%'], array_slice($cells[1], 1, 4));
        $this->assertSame(['0 / 1', '0 / 2', '0', '-', 'Never'], array_slice($cells[2], 1));
    }

    /**
     * The report about a student has their words and their attempts.
     */
    public function test_export_student(): void {
        $this->make_activity();
        $ann = $this->users['ann'];
        word_marks::set_mark((int) $ann->id, $this->ids['cherry'], word_marks::NOTEBOOK, true);
        $data = $this->get_report('teacher')->export_student($ann);
        $this->assertSame(['1 / 3', '1 / 3', '1 / 3', '33%'], array_column($data['summary'], 'value'));
        [$words, $attempts] = array_map([$this, 'get_cells'], $data['sections']);
        $this->assertSame(['apple', '1 / 1', '2 / 2', '3', '100%'], array_slice($words[0], 0, 5));
        $this->assertSame(['', '', 'in notebook'], array_column($words, 6));
        $this->assertSame(['Quiz (Recall)', 'Quiz (Recall)', 'Pairs'], array_column($attempts, 0));
        $this->assertSame(['80%', '100%', '50%'], array_column($attempts, 4));
        $this->assertStringContainsString('Quiz (Recall)', $data['sections'][1]['filter']);

        // Only the attempts at one game.
        $data = $this->get_report('teacher')->export_student($ann, (int) $this->attempts['annpairs']->gameinstanceid);
        $this->assertSame(['Pairs'], array_column($this->get_cells($data['sections'][1]), 0));

        // An attempt that is not finished has no score yet.
        $data = $this->get_report('teacher')->export_student($this->users['bob']);
        $attempts = $this->get_cells($data['sections'][1]);
        $this->assertSame(['Not finished', '-'], array_slice($attempts[0], 3));
    }

    /**
     * The report about an attempt has the score of each word.
     */
    public function test_export_attempt(): void {
        $this->make_activity();
        $report = $this->get_report('teacher');
        $data = $report->export_attempt($report->get_attempt((int) $this->attempts['annpairs']->id), $this->users['ann']);
        $this->assertStringStartsWith('Pairs', $data['title']);
        $this->assertSame([['apple', '100%', 'Yes'], ['banana', '0%', 'No']], $this->get_cells($data['sections'][0]));
        $this->assertSame(['Students', 'Ann Student'], array_slice(array_column($data['breadcrumbs'], 'name'), 0, 2));
        $data = $report->export_attempt($report->get_attempt((int) $this->attempts['bobquiz']->id), $this->users['bob']);
        $this->assertSame([['apple', '-', '-']], $this->get_cells($data['sections'][0]));
        $this->assertCount(1, $data['sections']);

        // Attempts in other activities are not found.
        $id = (int) $this->attempts['annpairs']->id;
        $this->make_activity();
        $this->expectException(\moodle_exception::class);
        $this->get_report('teacher')->get_attempt($id);
    }

    /**
     * Students see only their own reports, and teachers only those of students in this activity.
     */
    public function test_access(): void {
        $this->make_activity();
        $ids = array_map(fn($user) => (int) $user->id, $this->users);
        $report = $this->get_report('ann');
        $this->assertFalse($report->can_view_class());
        $this->assertTrue($report->can_view_student($ids['ann']));
        $this->assertFalse($report->can_view_student($ids['bob']));
        $data = $report->export_student($this->users['ann']);
        $this->assertSame([], $data['breadcrumbs']);
        $this->assertStringNotContainsString('wordinstanceid', json_encode($data['sections'][0]['table']));

        $report = $this->get_report('teacher');
        $this->assertTrue($report->can_view_class());
        $this->assertTrue($report->can_view_student($ids['cat']));
        $stranger = $this->getDataGenerator()->create_user();
        $this->assertFalse($report->can_view_student((int) $stranger->id));

        // The attempts of a student who has left can still be seen.
        $manual = enrol_get_plugin('manual');
        foreach (enrol_get_instances($this->course->id, true) as $instance) {
            if ($instance->enrol === 'manual') {
                $manual->unenrol_user($instance, $ids['bob']);
            }
        }
        $this->assertTrue($this->get_report('teacher')->can_view_student($ids['bob']));
        $this->assertCount(2, $this->get_cells($this->get_report('teacher')->export_students()['sections'][0]));
    }

    /**
     * With separate groups, teachers see only the students in their own groups.
     */
    public function test_groups(): void {
        $this->make_activity(['groupmode' => SEPARATEGROUPS]);
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->users['ann']->id]);

        // A teacher who is in no group sees no students.
        $report = $this->get_report('teacher');
        $this->assertNull($report->export_students()['sections'][0]['table']);
        $this->assertFalse($report->can_view_student((int) $this->users['ann']->id));
        $this->assertSame('0', $this->get_cells($report->export_words()['sections'][0])[0][1]);

        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->users['teacher']->id]);
        $report = $this->get_report('teacher');
        $this->assertSame(['Ann Student'], array_column($this->get_cells($report->export_students()['sections'][0]), 0));
        $this->assertTrue($report->can_view_student((int) $this->users['ann']->id));
        $this->assertFalse($report->can_view_student((int) $this->users['bob']->id));
    }

    /**
     * Get the word attempts of an attempt.
     *
     * @param \stdClass $attempt
     * @return int[] word => word attempt id.
     */
    protected function get_word_attempts(\stdClass $attempt): array {
        global $DB;
        $sql = 'SELECT vw.word, vwa.id
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwu.wordinstanceid
                  JOIN {vocab_words} vw ON vw.id = vwi.wordid
                 WHERE vwu.gameattemptid = ?';
        return $DB->get_records_sql_menu($sql, [$attempt->id]);
    }

    /**
     * A teacher changes scores: the attempt's score, and the student's progress and grade, are updated,
     * in the gradebook too, and the original scores are kept.
     */
    public function test_change_scores(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $this->make_activity(['grademax' => 100, 'gradepartial' => 0]);
        $ann = $this->users['ann'];
        $teacher = $this->users['teacher'];
        $id = (int) $this->attempts['annquiz']->id;
        $report = $this->get_report('teacher');
        $progress = progress::create((int) $this->vocab->id);
        $gradebook = function () use ($ann) {
            $grades = grade_get_grades($this->course->id, 'mod', 'vocab', $this->vocab->id, $ann->id);
            return (float) $grades->items[0]->grades[$ann->id]->grade;
        };
        $this->assertEqualsWithDelta(33.33, $gradebook(), 0.01);

        // A success becomes a failure, so the word is no longer completed.
        $sink = $this->redirectEvents();
        $wordattemptid = $this->get_word_attempts($this->attempts['annquiz'])['apple'];
        $this->assertSame(1, $report->change_scores($report->get_attempt($id), [$wordattemptid => 50.5]));
        $events = array_values(array_filter($sink->get_events(), fn($event) => $event instanceof event\scores_changed));
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertEquals([$id, $ann->id, 1], [$events[0]->objectid, $events[0]->relateduserid, $events[0]->other['count']]);
        $this->assertStringContainsString('changed 1 scores', $events[0]->get_description());
        $this->assertEquals($id, $events[0]->get_url()->get_param('attemptid'));
        $this->assertEquals(50.5, $report->get_attempt($id)->score);
        $record = $progress->get_progress((int) $ann->id)[$this->ids['apple']][progress::STAGE_RECALL];
        $this->assertEquals(1, $record->successes);
        $this->assertNotEmpty($record->timepassed);
        $this->assertEmpty($record->timecompleted);
        $this->assertEquals(0, $gradebook());

        // The report shows teachers who changed it, and students only what it was.
        $cells = $this->get_cells($report->export_attempt($report->get_attempt($id), $ann)['sections'][0]);
        $this->assertStringContainsString('100% to 51% by ' . fullname($teacher), $cells[0][3]);
        $report = $this->get_report('ann');
        $data = $report->export_attempt($report->get_attempt($id), $ann);
        $this->assertStringContainsString('Was 100%', $this->get_cells($data['sections'][0])[0][3]);
        $this->assertStringNotContainsString(fullname($teacher), json_encode($data));
        $this->assertSame('', $data['buttons']);

        // The score is changed back, and every change is kept. The same score is not a change.
        $report = $this->get_report('teacher');
        $this->assertSame(1, $report->change_scores($report->get_attempt($id), [$wordattemptid => 100]));
        $this->assertSame(0, $report->change_scores($report->get_attempt($id), [$wordattemptid => 100]));
        $changes = progress::get_score_changes($id)[$wordattemptid];
        $this->assertEquals([100, 50.5], array_column($changes, 'oldscore'));
        $this->assertEquals([$teacher->id, $teacher->id], array_column($changes, 'userid'));
        $this->assertEqualsWithDelta(33.33, $gradebook(), 0.01);
    }

    /**
     * Raising one score of an attempt leaves the others as they were, and scores of other attempts are ignored.
     */
    public function test_change_one_score(): void {
        global $DB;
        $this->make_activity();
        $report = $this->get_report('teacher');
        $id = (int) $this->attempts['annpairs']->id;
        $words = $this->get_word_attempts($this->attempts['annpairs']);
        $other = $this->get_word_attempts($this->attempts['bobpairs'])['apple'];
        $this->assertSame(1, $report->change_scores($report->get_attempt($id), [$words['banana'] => 90, $other => 0]));
        $this->assertEquals(95, $report->get_attempt($id)->score);
        $this->assertEquals(100, $DB->get_field('vocab_word_attempts', 'score', ['id' => $words['apple']]));
        $this->assertEquals(100, $DB->get_field('vocab_word_attempts', 'score', ['id' => $other]));
        $progress = progress::create((int) $this->vocab->id)->get_progress((int) $this->users['ann']->id);
        $this->assertNotEmpty($progress[$this->ids['banana']][progress::STAGE_LEARN]->timecompleted);
    }

    /**
     * The form shows the scores as they are, and accepts only numbers from 0 to 100.
     */
    public function test_scores_form(): void {
        $this->make_activity();
        $report = $this->get_report('teacher');
        $attempt = $report->get_attempt((int) $this->attempts['annpairs']->id);
        $words = $this->get_word_attempts($attempt);
        $report->change_scores($attempt, [$words['apple'] => 50, $words['banana'] => 66.67]);
        $data = $report->export_scores_form($attempt, $this->users['ann'], $report->get_scores_form($attempt));
        $html = $data['sections'][0]['html'];
        $this->assertMatchesRegularExpression('~name="score\[' . $words['apple'] . '\]"[^>]*value="50"~s', $html);
        $this->assertMatchesRegularExpression('~name="score\[' . $words['banana'] . '\]"[^>]*value="66.67"~s', $html);

        $form = $report->get_scores_form($attempt);
        $values = ['0' => true, '100' => true, '12.5' => true, '80%' => true];
        $values += ['' => false, 'x' => false, '-1' => false, '101' => false];
        foreach ($values as $value => $valid) {
            $errors = $form->validation(['score' => [$words['apple'] => (string) $value, $words['banana'] => '1']], []);
            $this->assertSame($valid ? [] : ['group' . $words['apple']], array_keys($errors), "'$value'");
        }

        form\scores::mock_submit(['score' => [$words['apple'] => '20', $words['banana'] => '30.5']]);
        $this->assertSame([$words['apple'] => 20.0, $words['banana'] => 30.5], array_map(
            'floatval',
            $report->get_scores_form($attempt)->get_scores()
        ));

        // An attempt that is not finished has no scores to change.
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('This attempt has no scores to change');
        $report->get_scores_form($report->get_attempt((int) $this->attempts['bobquiz']->id));
    }

    /**
     * A teacher deletes an attempt, with its scores and their changes, and the student's progress is updated.
     */
    public function test_delete_attempt(): void {
        global $DB;
        $this->make_activity();
        $ann = $this->users['ann'];
        $report = $this->get_report('editor');
        $attempt = $report->get_attempt((int) $this->attempts['annpairs']->id);
        $wordattemptid = $this->get_word_attempts($attempt)['apple'];
        $report->change_scores($attempt, [$wordattemptid => 90]);
        $sink = $this->redirectEvents();
        $report->delete_attempt($attempt);
        $events = array_filter($sink->get_events(), fn($event) => $event instanceof event\attempt_deleted);
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertStringContainsString("'$attempt->id'", reset($events)->get_description());
        $this->assertFalse($DB->record_exists('vocab_game_attempts', ['id' => $attempt->id]));
        $this->assertFalse($DB->record_exists('vocab_word_attempts', ['id' => $wordattemptid]));
        $this->assertSame(0, $DB->count_records('vocab_score_changes'));

        // Ann has not started "banana" now, and her other attempts at "apple" still count.
        $progress = progress::create((int) $this->vocab->id);
        $this->assertSame([3, 0, 1, 2], $progress->get_counts((int) $ann->id));
        $apple = $progress->get_progress((int) $ann->id)[$this->ids['apple']];
        $this->assertArrayNotHasKey(progress::STAGE_LEARN, $apple);
        $this->assertNotEmpty($apple[progress::STAGE_RECALL]->timecompleted);

        // An attempt that is not finished can be deleted too.
        $report->delete_attempt($report->get_attempt((int) $this->attempts['bobquiz']->id));
        $this->assertSame(1, $DB->count_records('vocab_game_attempts', ['userid' => $this->users['bob']->id]));
    }

    /**
     * A teacher selects several of a student's attempts, and deletes them.
     */
    public function test_delete_attempts(): void {
        global $DB;
        $this->make_activity();
        $ann = $this->users['ann'];
        $annid = (int) $ann->id;
        $report = $this->get_report('editor');
        $section = $report->export_student($ann)['sections'][1];
        $this->assertStringContainsString('Select all', $section['table']['columns'][0]['html']);
        $this->assertStringContainsString('attemptids[]', $section['table']['rows'][0]['cells'][0]['html']);
        $this->assertSame([false, true], array_slice(array_column($section['table']['rows'][0]['cells'], 'first'), 0, 2));
        $this->assertContains(['name' => 'action', 'value' => 'deleteselected'], $section['form']['params']);

        // Those who cannot delete attempts cannot select them.
        foreach (['teacher', 'ann'] as $name) {
            $section = $this->get_report($name)->export_student($ann)['sections'][1];
            $this->assertArrayNotHasKey('form', $section);
            $this->assertStringNotContainsString('checkbox', json_encode($section));
        }

        // Only this student's attempts can be selected.
        $report = $this->get_report('editor');
        $all = $DB->get_fieldset_select('vocab_game_attempts', 'id', 'userid = ?', [$annid]);
        $others = $DB->count_records_select('vocab_game_attempts', 'userid <> ?', [$annid]);
        $selected = $report->get_selected_attempts($annid, array_merge($all, [$this->attempts['bobquiz']->id, 0]));
        $this->assertEqualsCanonicalizing($all, array_keys($selected));
        $this->assertGreaterThan(1, count($selected));
        $this->assertStringContainsString(': 1</li>', $report->describe_attempts($selected));

        $sink = $this->redirectEvents();
        $report->delete_attempts($selected);
        $events = array_filter($sink->get_events(), fn($event) => $event instanceof event\attempt_deleted);
        $sink->close();
        $this->assertCount(count($all), $events);
        $this->assertSame(0, $DB->count_records('vocab_game_attempts', ['userid' => $annid]));
        $this->assertSame($others, $DB->count_records('vocab_game_attempts'));
        $this->assertSame([3, 0, 0, 3], progress::create((int) $this->vocab->id)->get_counts($annid));
        $this->assertSame([], $report->get_selected_attempts($annid, $all));
    }

    /**
     * A teacher marks words as completed, whether or not the student has started them, and undoes that.
     */
    public function test_set_word_completed(): void {
        $this->make_activity();
        $bob = $this->users['bob'];
        $report = $this->get_report('teacher');
        $progress = progress::create((int) $this->vocab->id);
        $before = $progress->get_progress((int) $bob->id)[$this->ids['apple']];
        $sink = $this->redirectEvents();
        foreach (['apple', 'cherry'] as $word) {
            $this->assertTrue($report->set_word_completed((int) $bob->id, $this->ids[$word], true));
            $this->assertFalse($report->set_word_completed((int) $bob->id, $this->ids[$word], true));
        }
        $this->assertSame([3, 2, 0, 1], $progress->get_counts((int) $bob->id));
        $this->assertEqualsWithDelta(66.67, $progress->get_grade((int) $bob->id), 0.01);
        $cells = $this->get_cells($report->export_student($bob)['sections'][0]);
        $this->assertStringContainsString('Marked as completed by ' . fullname($this->users['teacher']), $cells[0][6]);
        $this->assertStringContainsString('Undo', $cells[0][6]);
        $this->assertSame('Mark as completed', $cells[1][6]);

        // The student sees that a teacher did it, but not who, and has no buttons.
        $data = $this->get_report('bob')->export_student($bob);
        $cells = $this->get_cells($data['sections'][0]);
        $this->assertStringContainsString('Marked as completed by a teacher', $cells[0][6]);
        $this->assertStringNotContainsString('Undo', $cells[0][6]);
        $this->assertSame('', $cells[1][6]);

        // A lower score does not undo what the teacher decided.
        $report = $this->get_report('teacher');
        $attempt = $report->get_attempt((int) $this->attempts['bobpairs']->id);
        $wordattemptid = $this->get_word_attempts($attempt)['apple'];
        $report->change_scores($attempt, [$wordattemptid => 0]);
        $this->assertSame([3, 2, 0, 1], $progress->get_counts((int) $bob->id));
        $report->change_scores($attempt, [$wordattemptid => 100]);

        foreach (['apple', 'cherry'] as $word) {
            $this->assertTrue($report->set_word_completed((int) $bob->id, $this->ids[$word], false));
            $this->assertFalse($report->set_word_completed((int) $bob->id, $this->ids[$word], false));
        }
        $this->assertSame([3, 0, 1, 2], $progress->get_counts((int) $bob->id));
        $after = $progress->get_progress((int) $bob->id)[$this->ids['apple']];
        $this->assertNotEmpty($before[progress::STAGE_LEARN]->timecompleted);
        $this->assertNotEmpty($after[progress::STAGE_LEARN]->timecompleted);
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof event\word_completion_changed));
        $this->assertSame([1, 1, 0, 0], array_map(fn($event) => $event->other['completed'], $events));
        $this->assertStringContainsString(' marked ', $events[0]->get_description());
        $this->assertStringContainsString(' unmarked ', $events[2]->get_description());
    }

    /**
     * Data for test_change_access().
     *
     * @return array[]
     */
    public static function change_access_provider(): array {
        return [
            'A student cannot change their own scores' => ['ann', '', ''],
            'A non-editing teacher cannot delete attempts' => ['teacher', '', 'scores'],
            'A teacher who may not change scores' => ['editor', 'mod/vocab:changescores', 'delete'],
            'A teacher who may not delete attempts' => ['editor', 'mod/vocab:deleteattempts', 'scores'],
            'A teacher who may not see reports' => ['editor', 'mod/vocab:viewreports', ''],
        ];
    }

    /**
     * Only those who may change scores and delete attempts can do so.
     *
     * @param string $name who tries it.
     * @param string $prohibited a capability to take away from teachers.
     * @param string $allowed what they can still do: "scores", "delete" or "".
     * @dataProvider change_access_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('change_access_provider')]
    public function test_change_access(string $name, string $prohibited, string $allowed): void {
        global $DB;
        $this->make_activity();
        if ($prohibited) {
            $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
            assign_capability($prohibited, CAP_PROHIBIT, $roleid, \context_module::instance($this->vocab->cmid)->id, true);
        }
        $report = $this->get_report($name);
        $ann = (int) $this->users['ann']->id;
        $this->assertSame($allowed === 'scores', $report->can_change_scores($ann));
        $this->assertSame($allowed === 'delete', $report->can_delete_attempts($ann));
        $attempt = $report->get_attempt((int) $this->attempts['annpairs']->id);
        $actions = [
            'scores' => [
                fn() => $report->change_scores($attempt, []),
                fn() => $report->get_scores_form($attempt),
                fn() => $report->set_word_completed($ann, $this->ids['cherry'], true),
            ],
            'delete' => [fn() => $report->delete_attempt($attempt), fn() => $report->delete_attempts([$attempt])],
        ];
        unset($actions[$allowed]);
        foreach (array_merge(...array_values($actions)) as $action) {
            try {
                $action();
                $this->fail('This user should not be able to do this.');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
    }

    /**
     * Teachers who may change grades get a link to the gradebook, and see a grade that was changed there.
     */
    public function test_gradebook_link(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $this->make_activity(['grademax' => 100]);
        $ann = $this->users['ann'];
        $this->assertArrayNotHasKey('url', $this->get_report('teacher')->export_student($ann)['summary'][3]);
        $summary = $this->get_report('editor')->export_student($ann)['summary'][3];
        $this->assertStringContainsString("userid=$ann->id", $summary['url']);
        $this->assertSame('', $summary['note']);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'vocab', 'iteminstance' => $this->vocab->id]);
        $item->update_final_grade($ann->id, 75, 'gradebook');
        $summary = $this->get_report('editor')->export_student($ann)['summary'][3];
        $this->assertStringContainsString('75', $summary['note']);
        $this->assertSame('33%', $summary['value']);
    }

    /**
     * When a teacher deletes the attempt of a mark in a glossary, or lowers its score, the word is no longer
     * completed, and after it is deleted, the mark can count again.
     */
    public function test_glossary_mark(): void {
        global $DB;
        $this->make_activity();
        $cat = (int) $this->users['cat']->id;
        $wordinstanceid = $this->ids['cherry'];
        $progress = progress::create((int) $this->vocab->id);
        $attempts = $this->getDataGenerator()->get_plugin_generator('mod_vocab');
        $attempt = $attempts->create_game_attempt([
            'vocabid' => $this->vocab->id, 'userid' => $cat, 'game' => 'quiz', 'words' => 'cherry', 'scores' => '100',
        ]);
        $instance = $progress->get_game_instances(false)[$attempt->gameinstanceid];
        $progress->pass_word($cat, $wordinstanceid, $instance, true);
        $completed = fn() => !empty($progress->get_progress($cat)[$wordinstanceid][progress::STAGE_RECALL]->timecompleted);
        $this->assertTrue($completed());

        $report = $this->get_report('editor');
        $wordattemptid = $this->get_word_attempts($attempt)['cherry'];
        $report->change_scores($report->get_attempt((int) $attempt->id), [$wordattemptid => 10]);
        $this->assertFalse($completed());
        $report->change_scores($report->get_attempt((int) $attempt->id), [$wordattemptid => 100]);
        $this->assertTrue($completed());
        $report->delete_attempt($report->get_attempt((int) $attempt->id));
        $this->assertFalse($completed());

        word_marks::set_mark($cat, $wordinstanceid, word_marks::KNOWN, true);
        $DB->set_field('vocab_word_marks', 'timecounted', time(), ['userid' => $cat]);
        $class = gamebase::get_class('glossary');
        $data = json_encode(['mark' => word_marks::KNOWN]);
        $deleted = (object) ['userid' => $cat, 'gameinstanceid' => $instance->id, 'data' => $data];
        $class::attempt_deleted($deleted, [$wordinstanceid]);
        $mark = $DB->get_record('vocab_word_marks', ['userid' => $cat]);
        $this->assertEquals([0, 0], [$mark->marked, $mark->timecounted]);
    }

    /**
     * Viewing a report is logged.
     */
    public function test_report_viewed_event(): void {
        $this->make_activity();
        $this->setUser($this->users['teacher']);
        $sink = $this->redirectEvents();
        event\report_viewed::create([
            'context' => \context_module::instance($this->vocab->cmid),
            'relateduserid' => $this->users['ann']->id,
            'other' => ['report' => 'student', 'params' => ['userid' => $this->users['ann']->id]],
        ])->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertStringContainsString("'student'", $events[0]->get_description());
        $this->assertSame((string) $this->users['ann']->id, (string) $events[0]->get_url()->get_param('userid'));
        $this->assertEventContextNotUsed($events[0]);
    }

    /**
     * Play a game as a teacher.
     *
     * @param string $name of the user.
     * @param string $scores of "apple" and "banana".
     */
    protected function preview(string $name, string $scores): void {
        $this->getDataGenerator()->get_plugin_generator('mod_vocab')->create_game_attempt([
            'vocabid' => $this->vocab->id, 'userid' => $this->users[$name]->id,
            'game' => 'Pairs', 'words' => 'apple, banana', 'scores' => $scores,
        ]);
    }

    /**
     * Teachers see the results of the class in the chart, and students see their own. Previews do not count.
     */
    public function test_results_chart(): void {
        global $DB, $PAGE;
        $this->make_activity();
        $this->preview('editor', '100, 100');
        // A student who is suspended does not count.
        $this->getDataGenerator()->create_and_enrol(
            $this->course,
            'student',
            null,
            'manual',
            0,
            0,
            ENROL_USER_SUSPENDED
        );
        $view = function (string $name) use (&$PAGE): string {
            $this->get_report($name); // This sets up the page.
            $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
            $renderer = $PAGE->get_renderer('mod_vocab');
            $renderer->attach_activity(activity::create($this->course, $cm, $this->vocab));
            return preg_replace('/\s+/', ' ', $renderer->view_results(['apple', 'banana', 'cherry']));
        };
        // Of the 9 results of 3 students with 3 words, 1 is completed, and 2 are in progress.
        foreach (['teacher', 'editor'] as $name) {
            $html = $view($name);
            $this->assertStringContainsString('<h4>Results for 3 students</h4>', $html);
            $this->assertStringContainsString('Students who have started: 2', $html);
            $this->assertStringContainsString('Completed: 11.1%', $html);
            $this->assertStringContainsString('In progress: 22.2%', $html);
            $this->assertStringContainsString('Not started: 66.7%', $html);
        }
        $html = $view('ann');
        $this->assertStringContainsString('Vocabulary results for Ann Student', $html);
        $this->assertStringContainsString('Completed: 1/3 (33.3%)', $html);

        // Teachers in the role of a student see their own results.
        $this->setUser($this->users['editor']);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
        $renderer = $PAGE->get_renderer('mod_vocab');
        $renderer->attach_activity(activity::create($this->course, $cm, $this->vocab));
        role_switch($roleid, \context_course::instance($this->course->id));
        $html = preg_replace('/\s+/', ' ', $renderer->view_results(['apple', 'banana', 'cherry']));
        $this->assertStringContainsString('Vocabulary results for ' . fullname($this->users['editor']), $html);
        $this->assertStringContainsString('In progress: 2/3', $html);
    }

    /**
     * In the word list, teachers see how many students have completed or passed each word at each stage, and students
     * see their own progress.
     */
    public function test_wordlist_marks(): void {
        global $PAGE;
        $this->make_activity();
        $this->preview('editor', '100, 100');

        $progress = progress::create((int) $this->vocab->id);
        $userids = [$this->users['ann']->id, $this->users['bob']->id, $this->users['cat']->id];
        $summaries = $progress->get_stage_summaries('SELECT id FROM {user} WHERE id IN (' . implode(',', $userids) . ')', []);
        $apple = $summaries[$this->ids['apple']];
        $this->assertEquals((object) ['completed' => 2, 'passed' => 0], $apple[progress::STAGE_LEARN]);
        $this->assertEquals((object) ['completed' => 1, 'passed' => 0], $apple[progress::STAGE_RECALL]);
        $this->assertArrayNotHasKey($this->ids['cherry'], $summaries);

        $view = function (string $name) use (&$PAGE, $progress): string {
            $this->get_report($name); // This sets up the page.
            $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
            $renderer = $PAGE->get_renderer('mod_vocab');
            $renderer->attach_activity(activity::create($this->course, $cm, $this->vocab));
            return $renderer->view_wordlist(array_column($progress->get_words(), 'word', 'wordid'));
        };
        $html = $view('teacher');
        $this->assertSame(6, substr_count($html, 'stageclass'));
        $this->assertStringContainsString('Learn: 2 of 3 students completed, 0 more passed', $html);
        $this->assertStringContainsString('--vocab-completed: 66.7%; --vocab-passed: 66.7%;', $html);
        $this->assertStringContainsString('Recall: 1 of 3 students completed, 0 more passed', $html);
        $this->assertStringContainsString('Recall: 0 of 3 students completed, 0 more passed', $html);
        $this->assertStringContainsString(get_string('stagekeyclass', 'mod_vocab'), $html);

        $html = $view('ann');
        $this->assertStringNotContainsString('stageclass', $html);
        $this->assertStringContainsString('"Recall: completed"', $html);
        $this->assertStringContainsString('"Recall: not started"', $html);
        $this->assertStringContainsString(get_string('stagekey', 'mod_vocab'), $html);

        // A word that is passed, but not completed, has a part of its own.
        $mark = $PAGE->get_renderer('mod_vocab');
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
        $mark->attach_activity(activity::create($this->course, $cm, $this->vocab));
        $html = $mark->stage_class_mark(progress::STAGE_RECALL, (object) ['completed' => 10, 'passed' => 4], 20);
        $this->assertStringContainsString('Recall: 10 of 20 students completed, 4 more passed', $html);
        $this->assertStringContainsString('--vocab-completed: 50%; --vocab-passed: 70%;', $html);
    }

    /**
     * The chart is about the chosen group, and says so if there are no students.
     */
    public function test_results_chart_groups(): void {
        global $PAGE;
        $this->make_activity(['groupmode' => SEPARATEGROUPS]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group->id, $this->users['ann']->id);
        groups_add_member($group->id, $this->users['teacher']->id);
        $view = function () use (&$PAGE): string {
            $cm = get_fast_modinfo($this->course->id)->get_cm($this->vocab->cmid);
            $renderer = $PAGE->get_renderer('mod_vocab');
            $renderer->attach_activity(activity::create($this->course, $cm, $this->vocab));
            return preg_replace('/\s+/', ' ', $renderer->view_results(['apple', 'banana', 'cherry']));
        };
        $this->get_report('teacher');
        $html = $view();
        $this->assertStringContainsString('Results for 1 student<', $html);
        $this->assertStringContainsString('Completed: 33.3%', $html);
        groups_remove_member($group->id, $this->users['teacher']->id);
        $this->get_report('teacher');
        $html = $view();
        $this->assertStringContainsString('Results for 0 students', $html);
        $this->assertStringContainsString(get_string('reportnostudents', 'mod_vocab'), $html);
    }

    /**
     * Teachers' previews are in their own report, and are not counted for the class. Teachers can delete their own, and
     * those who can delete attempts can delete all of them.
     */
    public function test_previews(): void {
        global $DB;
        $this->make_activity();
        $progress = progress::create((int) $this->vocab->id);
        $context = \context_module::instance($this->vocab->cmid);
        $statistics = $progress->get_word_statistics($context);
        $data = $this->get_report('teacher')->export_previews();
        $this->assertSame(get_string('reportnopreviews', 'mod_vocab'), $data['sections'][0]['empty']);
        $this->assertArrayNotHasKey('html', $data['sections'][0]);

        $ids = [(int) $this->users['teacher']->id, (int) $this->users['editor']->id];
        $this->preview('teacher', '0, 0');
        $this->preview('editor', '100, 0');
        $this->preview('editor', '100, 100');
        // Administrators who are not students preview the games too.
        $this->users['admin'] = get_admin();
        $this->preview('admin', '100, 100');
        $this->assertEqualsCanonicalizing(array_merge($ids, [(int) get_admin()->id]), $progress->get_previewers());
        $this->assertEquals($statistics, $progress->get_word_statistics($context));
        $this->assertCount(3, $this->get_cells($this->get_report('teacher')->export_students()['sections'][0]));

        // A teacher who is also a student is a student.
        $this->getDataGenerator()->enrol_user(get_admin()->id, $this->course->id, 'student');
        $this->assertEqualsCanonicalizing($ids, $progress->get_previewers());

        // What the editor changed in the results of students is kept.
        $report = $this->get_report('editor');
        $this->assertTrue($report->set_word_completed((int) $this->users['cat']->id, $this->ids['cherry'], true));

        // A teacher who cannot delete attempts sees all previews, but can only delete their own.
        $report = $this->get_report('teacher');
        $data = $report->export_previews();
        $this->assertCount(2, $data['sections'][0]['table']['rows']);
        $this->assertStringContainsString(get_string('deletemypreviews', 'mod_vocab'), $data['sections'][0]['html']);
        $this->assertSame([$ids[0]], array_keys($report->get_deletable_previewers()));
        $this->assertFalse($report->can_delete_attempts($ids[1]));
        $this->assertFalse($report->can_delete_attempts((int) $this->users['ann']->id));
        try {
            $report->delete_previews([$ids[1] => $this->users['editor']]);
            $this->fail('A teacher deleted the previews of another teacher');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $sink = $this->redirectEvents();
        $report->delete_previews($report->get_deletable_previewers());
        $this->assertCount(1, array_filter($sink->get_events(), fn($event) => $event instanceof event\attempt_deleted));
        $this->assertSame([$ids[1]], $progress->get_previewers());

        // Students are never deleted in this way.
        $report = $this->get_report('editor');
        $this->assertStringContainsString(': 2', $report->describe_previews($report->get_deletable_previewers()));
        $this->preview('teacher', '0, 0');
        $count = $DB->count_records('vocab_game_attempts');
        $this->assertCount(2, $report->get_deletable_previewers());
        $report->delete_previews($report->get_deletable_previewers());
        $this->assertSame([], $progress->get_previewers());
        $this->assertSame($count - 3, $DB->count_records('vocab_game_attempts'));
        $this->assertSame([3, 0, 0, 3], $progress->get_counts($ids[1]));
        $this->assertSame([3, 1, 1, 1], $progress->get_counts((int) $this->users['ann']->id));
        $this->assertTrue($DB->record_exists('vocab_word_stages', ['overriderid' => $ids[1]]));
        $this->expectException(\required_capability_exception::class);
        $report->delete_previews([$this->users['ann']->id => $this->users['ann']]);
    }
}
