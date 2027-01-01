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

use mod_vocab\external\get_game_key;
use mod_vocab\output\mobile;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\mobile_support::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\output\mobile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\external\get_game_key::class)]
/**
 * Tests for the games in the Moodle app.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab\mobile_support
 * @covers     \mod_vocab\output\mobile
 * @covers     \mod_vocab\external\get_game_key
 */
final class mobile_support_test extends \advanced_testcase {
    /** @var \stdClass the course. */
    protected $course;

    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var int a game that works in the app. */
    protected $growid;

    /** @var int a game that does not. */
    protected $quizid;

    /**
     * Make an activity with two games, and log in as a student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', ['course' => $this->course->id, 'stage_recall' => 1]);
        $generator->get_plugin_generator('mod_vocab')->add_words($this->vocab->id, ['apple', 'banana']);
        $this->growid = progress::add_game_instance($this->vocab->id, 'grow', progress::STAGE_RECALL, [], 'Grow {{1 + 1}}');
        $this->quizid = progress::add_game_instance($this->vocab->id, 'quiz', progress::STAGE_RECALL);
        $this->setUser($generator->create_and_enrol($this->course, 'student'));
    }

    /**
     * The app needs web services, and must not be too old.
     */
    public function test_is_supported(): void {
        set_config('enablewebservices', 1);
        set_config('enablemobilewebservice', 1);
        $this->assertTrue(mobile_support::is_supported());
        $this->assertFalse(mobile::mobile_init(['appversioncode' => 44000])['disabled']);
        $this->assertTrue(mobile::mobile_init(['appversioncode' => 41000])['disabled']);
        set_config('enablemobilewebservice', 0);
        $this->assertTrue(mobile::mobile_init(['appversioncode' => 44000])['disabled']);
    }

    /**
     * A key can be used once, for its own game, before it expires.
     */
    public function test_keys(): void {
        global $DB, $USER;
        $key = get_game_key::execute($this->growid)['key'];
        $this->assertEquals($USER->id, mobile_support::use_key($key, $this->growid)->id);
        $expired = mobile_support::create_key((int) $USER->id, $this->growid);
        $DB->set_field('user_private_key', 'validuntil', time() - 1, ['value' => $expired]);
        $bad = [
            'used' => $key,
            'for another game' => mobile_support::create_key((int) $USER->id, $this->quizid),
            'unknown' => 'abc123',
        ];
        foreach ($bad as $name => $value) {
            try {
                mobile_support::use_key($value, $this->growid);
                $this->fail($name);
            } catch (\moodle_exception $e) {
                $this->assertSame('mobilebadkey', $e->errorcode, $name);
            }
        }
        $this->assertFalse($DB->record_exists('user_private_key', ['value' => $expired]), 'Expired keys are deleted.');

        $expired = mobile_support::create_key((int) $USER->id, $this->growid);
        $DB->set_field('user_private_key', 'validuntil', time() - 1, ['value' => $expired]);
        $this->expectExceptionMessage(get_string('mobilebadkey', 'mod_vocab'));
        mobile_support::use_key($expired, $this->growid);
    }

    /**
     * The key of a suspended user does not work.
     */
    public function test_key_of_suspended_user(): void {
        global $DB, $USER;
        $key = mobile_support::create_key((int) $USER->id, $this->growid);
        $DB->set_field('user', 'suspended', 1, ['id' => $USER->id]);
        $this->expectException(\moodle_exception::class);
        mobile_support::use_key($key, $this->growid);
    }

    /**
     * Students only get keys for games that they can play, and that work in the app.
     */
    public function test_get_game_access(): void {
        $student = $GLOBALS['USER'];
        $this->assertInstanceOf(\vocabgame_grow\game::class, mobile_support::get_game($this->growid));
        $checks = [
            'a game that does not work in the app' => fn() => mobile_support::get_game($this->quizid),
            'not enrolled' => function () {
                $this->setUser($this->getDataGenerator()->create_user());
                mobile_support::get_game($this->growid);
            },
            'a hidden game' => function () use ($student) {
                $this->setUser($student);
                progress::set_game_instance_enabled($this->growid, false);
                mobile_support::get_game($this->growid);
            },
            'a hidden activity' => function () {
                progress::set_game_instance_enabled($this->growid, true);
                set_coursemodule_visible($this->vocab->cmid, 0);
                get_fast_modinfo($this->course->id, 0, true);
                mobile_support::get_game($this->growid);
            },
        ];
        foreach ($checks as $name => $check) {
            try {
                $check();
                $this->fail($name);
            } catch (\moodle_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    /**
     * The app lists the games. A title cannot have code that the app would run.
     */
    public function test_mobile_view_activity(): void {
        global $DB;
        $args = ['cmid' => $this->vocab->cmid, 'courseid' => $this->course->id];
        $gethtml = fn() => mobile::mobile_view_activity($args)['templates'][0]['html'];
        // The words have no entries, so the games are not ready.
        $html = $gethtml();
        $this->assertStringContainsString('Grow { {1 + 1} }', $html);
        $this->assertStringContainsString(get_string('gamenotready', 'mod_vocab'), $html);
        $this->assertStringNotContainsString('mobile_view_game', $html);

        // Games that work in the app open there, when they are ready. The quiz has no questions yet.
        $this->getDataGenerator()->get_plugin_generator('mod_vocab')->create_dictionary_sense([
            'word' => 'apple', 'pos' => 'NOUN', 'meaning' => 'main', 'gloss' => 'りんご', 'definition' => 'A fruit.',
        ]);
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::add_game_instance($this->vocab->id, 'memory', progress::STAGE_RECALL);
        $html = $gethtml();
        $this->assertStringNotContainsString('{{', $html);
        $this->assertStringContainsString("{cmid: {$this->vocab->cmid}, instanceid: $this->growid}", $html);
        $this->assertSame(2, substr_count($html, 'mobile_view_game'));
        $this->assertStringNotContainsString('play.php', $html);

        // Nothing is listed when the activity is closed.
        $DB->set_field('vocab', 'activityopen', time() - DAYSECS, ['id' => $this->vocab->id]);
        $this->assertStringContainsString('mobile_view_game', $gethtml(), 'It is open.');
        $DB->set_field('vocab', 'activityclose', time() - 1, ['id' => $this->vocab->id]);
        $html = $gethtml();
        $this->assertStringContainsString(get_string('mobilenotavailable', 'mod_vocab'), $html);
        $this->assertStringNotContainsString('mobile_view_game', $html);
    }

    /**
     * The app can tell a new list of games from a copy that it kept, so each list has its own id.
     */
    public function test_mobile_view_activity_javascript(): void {
        $args = ['cmid' => $this->vocab->cmid, 'courseid' => $this->course->id];
        $ids = [];
        foreach ([1, 2] as $i) {
            $result = mobile::mobile_view_activity($args);
            $this->assertStringContainsString("mod_vocab-view-{$this->vocab->cmid}", $result['templates'][0]['html']);
            $this->assertStringContainsString("var CMID = {$this->vocab->cmid};", $result['javascript']);
            $this->assertStringContainsString('refreshContent', $result['javascript']);
            $this->assertSame(1, preg_match('/var VIEWID = "(\w+)";/', $result['javascript'], $matches));
            $ids[] = $matches[1];
        }
        $this->assertNotEquals($ids[0], $ids[1]);
    }

    /**
     * The app gets the page for a game, with its JavaScript.
     */
    public function test_mobile_view_game(): void {
        $result = mobile::mobile_view_game(['cmid' => $this->vocab->cmid, 'instanceid' => $this->growid]);
        $this->assertSame(1, preg_match('/var CONTAINERID = "([\w-]+)";/', $result['javascript'], $matches));
        $this->assertStringContainsString('id="' . $matches[1] . '"', $result['templates'][0]['html']);
        $this->assertStringContainsString("var INSTANCEID = $this->growid;", $result['javascript']);
        $this->assertStringContainsString('mod_vocab_get_game_key', $result['javascript']);
    }

    /**
     * The functions that a game's JavaScript calls are in the app's service, if the game works in the app.
     */
    public function test_game_services(): void {
        global $CFG;
        $supported = [];
        foreach (array_keys(\core_component::get_plugin_list('vocabgame')) as $name) {
            $class = "\\vocabgame_$name\\game";
            if (!class_exists($class) || !$class::supports_app()) {
                continue;
            }
            $supported[] = $name;
            $functions = [];
            require("$CFG->dirroot/mod/vocab/game/$name/db/services.php");
            // Teachers' pages are not in the app.
            $functions = array_filter($functions, fn($details) => $details['capabilities'] === 'mod/vocab:attempt');
            $this->assertNotEmpty($functions, $name);
            foreach ($functions as $function => $details) {
                $this->assertContains(MOODLE_OFFICIAL_MOBILE_SERVICE, $details['services'] ?? [], $function);
            }
        }
        $this->assertEmpty(array_diff(['crossword', 'flashcards', 'glossary', 'grow', 'memory'], $supported));
    }
}
