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

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab_renderer::class)]
/**
 * Tests of the game tiles on the activity's page.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab_renderer
 */
final class renderer_test extends \advanced_testcase {
    /**
     * Get the game tiles of an activity, as a user sees them.
     *
     * @param \stdClass $course
     * @param \stdClass $vocab
     * @param \stdClass $user
     * @param string $method the renderer's method: view_games or view_materials.
     * @return string HTML
     */
    protected function view_games(\stdClass $course, \stdClass $vocab, \stdClass $user, string $method = 'view_games'): string {
        global $PAGE;
        $this->setUser($user);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/vocab/view.php', ['id' => $cm->id]);
        $PAGE->set_cm($cm, $course);
        $renderer = $PAGE->get_renderer('mod_vocab');
        $renderer->attach_activity(activity::create($course, $cm, $vocab, \context_module::instance($cm->id)));
        return $renderer->$method();
    }

    /**
     * Teachers see all games, with their controls; students see only the games they can play.
     */
    public function test_view_games(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        $shown = progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, [], 'Food quiz');
        $hidden = progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, [], 'Old quiz');
        progress::set_game_instance_enabled($hidden, false);
        $offstage = progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_PRODUCE, [], 'Chat');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');

        $html = $this->view_games($course, $vocab, $teacher);
        foreach ([$shown, $hidden, $offstage] as $id) {
            $this->assertStringContainsString('data-instanceid="' . $id . '"', $html);
            $this->assertStringContainsString('/mod/vocab/game/delete.php?id=' . $id, $html);
        }
        $this->assertStringContainsString(get_string('hiddenfromstudents'), $html);
        $this->assertStringContainsString(get_string('stagenotenabled', 'mod_vocab'), $html);
        $this->assertMatchesRegularExpression('~/mod/vocab/game/add\.php\?cmid=\d+&amp;stage=recognize"~', $html);
        $this->assertStringContainsString('enabled=1', $html); // The "Show game" item of the hidden game.

        // The quiz game has a picture, on teachers' and students' tiles.
        $this->assertStringContainsString('vocab-game-has-image', $html);
        $this->assertStringContainsString('/vocabgame_quiz/', $html);

        $html = $this->view_games($course, $vocab, $student);
        $this->assertStringContainsString('Food quiz', $html);
        $this->assertStringContainsString('vocab-game-has-image', $html);
        $this->assertStringNotContainsString('Old quiz', $html);
        $this->assertStringNotContainsString('data-instanceid', $html);
        $this->assertStringNotContainsString('/mod/vocab/game/add.php', $html);
    }

    /**
     * The games are in a section for each stage, in the order of the stages.
     */
    public function test_stage_sections(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple', 'banana', 'cherry']);
        progress::save_stages($vocab->id, [
            progress::STAGE_LEARN => [1, 1],
            progress::STAGE_RECOGNIZE => [1, 1],
            progress::STAGE_RECALL => [1, 1],
        ]);
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECALL);
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_LEARN, [], 'Quiz (Learn)');
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_PRODUCE);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $DB->insert_record('vocab_word_stages', (object) [
            'wordinstanceid' => $DB->get_field_sql('SELECT MIN(id) FROM {vocab_word_instances} WHERE vocabid = ?', [$vocab->id]),
            'userid' => $student->id,
            'stage' => progress::STAGE_LEARN,
            'successcount' => 1,
            'timepassed' => time(),
        ]);
        $getstages = function (string $html): array {
            preg_match_all('~<section class="vocab-stage vocab-stage-(\w+)"~', $html, $matches);
            return $matches[1];
        };
        $gettitles = function (string $html): array {
            preg_match_all('~vocab-game-title"[^>]*>([^<]*)<~', $html, $matches);
            return $matches[1];
        };
        $getcount = fn($passed) => get_string('stagewordspassed', 'mod_vocab', ['passed' => $passed, 'total' => 3]);

        // Students see the stages that have games, and how many words they have passed.
        // A suggested title does not repeat the stage, but a title that the teacher typed is not changed.
        $html = $this->view_games($course, $vocab, $student);
        $this->assertSame(['learn', 'recall'], $getstages($html));
        $this->assertSame(['Quiz (Learn)', 'Quiz'], $gettitles($html));
        $this->assertSame(1, substr_count($html, $getcount(1)));
        $this->assertSame(1, substr_count($html, $getcount(0)));

        // Teachers see every stage that is used, and the games at other stages at the end.
        $html = $this->view_games($course, $vocab, $teacher);
        $this->assertSame(['learn', 'recognize', 'recall', 'unused'], $getstages($html));
        $this->assertSame(['Quiz (Learn)', 'Quiz', 'Quiz (Produce)'], $gettitles($html));
        $this->assertSame(1, substr_count($html, get_string('nogamesatstage', 'mod_vocab')));
        $this->assertStringNotContainsString($getcount(0), $html);
    }

    /**
     * A teacher sees a message when the activity has no games yet, or no stages.
     */
    public function test_no_games_yet(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        progress::save_stages($vocab->id, []);
        $html = $this->view_games($course, $vocab, $teacher);
        $this->assertStringContainsString(s(get_string('nostagesyet', 'mod_vocab')), $html);
        progress::save_stages($vocab->id, [progress::STAGE_RECALL => [1, 1]]);
        $this->assertStringContainsString(get_string('nogamesyet', 'mod_vocab'), $this->view_games($course, $vocab, $teacher));
    }

    /**
     * Teachers see the problems with a game on its tile and in the materials box;
     * students don't.
     */
    public function test_game_problems(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['apple']);
        progress::save_stages($vocab->id, [progress::STAGE_RECOGNIZE => [1, 1]]);
        // A category that does not exist.
        progress::add_game_instance($vocab->id, 'quiz', progress::STAGE_RECOGNIZE, ['categoryid' => 999999]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $problem = get_string('problemcategorymissing', 'vocabgame_quiz');

        $html = $this->view_games($course, $vocab, $teacher);
        $this->assertStringContainsString(get_string('gameproblem', 'mod_vocab'), $html);
        $this->assertStringContainsString(s($problem), $html);
        $this->assertStringContainsString($problem, $this->view_games($course, $vocab, $teacher, 'view_materials'));

        $html = $this->view_games($course, $vocab, $student);
        $this->assertStringNotContainsString(get_string('gameproblem', 'mod_vocab'), $html);
    }
}
