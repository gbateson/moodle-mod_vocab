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

use mod_vocab\output\mobile;

/**
 * Tests for the dates between which students can use an activity and play its games.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab\opening
 * @covers     \mod_vocab\dates
 * @covers     \mod_vocab\gamebase
 */
final class opening_test extends \advanced_testcase {
    /**
     * Games can only be played while the activity is open too.
     */
    public function test_get_times(): void {
        $vocab = (object) ['activityopen' => 100, 'activityclose' => 400, 'gamesopen' => 200, 'gamesclose' => 300];
        $this->assertSame([100, 400], opening::get_times($vocab, opening::VIEW));
        $this->assertSame([200, 300], opening::get_times($vocab, opening::PLAY));
        $this->assertSame([200, 300 + opening::GRACE], opening::get_times($vocab, opening::SAVE));
        $vocab->gamesopen = 50;
        $vocab->gamesclose = 0;
        $this->assertSame([100, 400], opening::get_times($vocab, opening::PLAY));
        $this->assertSame([0, 0], opening::get_times((object) [], opening::SAVE));
    }

    /**
     * What students can do, at different times.
     *
     * @return array
     */
    public static function reasons_provider(): array {
        return [
            'no dates' => [[], '', '', ''],
            'open' => [['gamesopen' => -HOURSECS, 'gamesclose' => HOURSECS], '', '', ''],
            'games not open' => [['gamesopen' => HOURSECS], '', 'gamesopenon', 'gamesopenon'],
            'games just closed' => [['gamesclose' => -MINSECS], '', 'gamesclosedon', ''],
            'games closed' => [['gamesclose' => -HOURSECS], '', 'gamesclosedon', 'gamesclosedon'],
            'activity not open' => [['activityopen' => HOURSECS], 'activityopenon', 'gamesopenon', 'gamesopenon'],
            'activity closed' => [['activityclose' => -HOURSECS], 'activityclosedon', 'gamesclosedon', 'gamesclosedon'],
        ];
    }

    /**
     * Students can only do what the dates allow, and teachers can do anything.
     *
     * @dataProvider reasons_provider
     * @param int[] $dates name => seconds from now.
     * @param string $view why students cannot see results, or ''.
     * @param string $play why they cannot play.
     * @param string $save why they cannot save.
     */
    public function test_require_access(array $dates, string $view, string $play, string $save): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $times = array_map(fn($seconds) => time() + $seconds, $dates);
        $vocab = $generator->create_module('vocab', ['course' => $course->id, 'stage_recall' => 1] + $times);
        $id = progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECALL);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $game = gamebase::create($vocab, $cm, progress::create($vocab->id)->get_game_instances()[$id]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        foreach ([opening::VIEW => $view, opening::PLAY => $play, opening::SAVE => $save] as $action => $expected) {
            $this->setUser($teacher);
            $game->require_access($action);
            $this->setUser($student);
            $code = '';
            try {
                $game->require_access($action);
            } catch (\moodle_exception $e) {
                $code = $e->errorcode;
                $this->assertSame(opening::get_message($vocab, $action), $e->getMessage());
            }
            $this->assertSame($expected, $code, $action);
        }
        $activity = activity::create($course, $cm, $vocab, \context_module::instance($cm->id));
        $this->assertSame([$view === '', $play === ''], [$activity->viewable, $activity->playable]);

        // Moodle shows the dates on the course page.
        $shown = \core\activity_dates::get_dates_for_module(get_fast_modinfo($course)->get_cm($cm->id), $student->id);
        $this->assertEqualsCanonicalizing(array_values($times), array_column($shown, 'timestamp'));
    }

    /**
     * After the games close, students can see the results of a quiz, but cannot start or continue one.
     */
    public function test_results_after_close(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', [
            'course' => $course->id, 'stage_recall' => 1, 'gamesclose' => time() - DAYSECS,
        ]);
        $ids = [];
        foreach (['quiz', 'crossword'] as $name) {
            $ids[$name] = progress::add_game_instance($vocab->id, $name, progress::STAGE_RECALL);
        }
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $get = fn($name) => mobile_support::get_game($ids[$name], opening::VIEW)->get_page_action((int) $student->id);
        $this->assertSame(opening::PLAY, $get('quiz'));
        $_POST['review'] = 1;
        $this->assertSame(opening::VIEW, $get('quiz'));
        $this->assertInstanceOf(gamebase::class, mobile_support::get_game($ids['quiz']));

        $attempt = ['gameinstanceid' => $ids['crossword'], 'userid' => $student->id, 'stage' => progress::STAGE_RECALL];
        $actions = [progress::ATTEMPT_INPROGRESS => opening::PLAY, progress::ATTEMPT_FINISHED => opening::VIEW];
        foreach ($actions as $status => $action) {
            $_POST['attemptid'] = $DB->insert_record('vocab_game_attempts', (object) ($attempt + ['status' => $status]));
            $this->assertSame($action, $get('crossword'));
        }

        // The app lists the games, but they cannot be opened.
        $html = mobile::mobile_view_activity(['cmid' => $vocab->cmid, 'courseid' => $course->id])['templates'][0]['html'];
        $this->assertStringContainsString(opening::get_message($vocab, opening::PLAY), $html);
        $this->assertSame(2, substr_count($html, get_string('gameclosed', 'mod_vocab')));
        $this->assertStringNotContainsString('mobile_view_game', $html);
        $_POST = [];
        $this->expectExceptionMessage(opening::get_message($vocab, opening::PLAY));
        mobile_support::get_game($ids['quiz']);
    }
}
