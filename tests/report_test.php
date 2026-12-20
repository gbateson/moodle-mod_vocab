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
/**
 * Tests for the reports about what students have done.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab\report
 * @covers     \mod_vocab\progress
 * @covers     \mod_vocab\event\report_viewed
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
}
