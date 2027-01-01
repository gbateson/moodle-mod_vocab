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

/**
 * Support for games in the Moodle app.
 *
 * The app lists the games of an activity, and shows a game in a frame, from game/frame.php on this site, so that it
 * works as it does in a browser. Phones may not keep cookies in frames, so the frame has no session: it is opened
 * with a single-use key, and then uses the app's web service token. (This is how SpeakUp questions work in the app
 * too: see \qtype_speakup\mobile_support.)
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_support {
    /** The oldest Moodle app version supported: 4.2.0. */
    const MIN_APP_VERSION = 42000;

    /** The "script" of the single-use keys for game/frame.php, in the user_private_key table. */
    const KEY_SCRIPT = 'mod_vocab_game';

    /** How long a key can be used, in seconds. */
    const KEY_LIFETIME = 300;

    /**
     * Do the games work in the Moodle app on this site? Web services for mobile devices must be enabled. Moodle lets the
     * app show its pages in frames, whatever "Allow frame embedding" is.
     *
     * @param int|null $appversion the app's version code, e.g. 44000 for 4.4.0, if known.
     * @return bool
     */
    public static function is_supported(?int $appversion = null): bool {
        global $CFG;
        if ($appversion && $appversion < self::MIN_APP_VERSION) {
            return false;
        }
        return !empty($CFG->enablewebservices) && !empty($CFG->enablemobilewebservice)
            && class_exists('\\core_external\\external_api');
    }

    /**
     * Create a single-use key that lets a user open a game in the app's frame, within a few minutes.
     *
     * @param int $userid
     * @param int $instanceid the game instance.
     * @return string
     */
    public static function create_key(int $userid, int $instanceid): string {
        global $DB;
        // Remove the user's keys that have expired.
        $select = 'script = ? AND userid = ? AND validuntil < ?';
        $DB->delete_records_select('user_private_key', $select, [self::KEY_SCRIPT, $userid, time()]);
        return create_user_key(self::KEY_SCRIPT, $userid, $instanceid, null, time() + self::KEY_LIFETIME);
    }

    /**
     * Use a key from create_key(): check it, and delete it, so that it cannot be used again.
     *
     * @param string $key
     * @param int $instanceid the game instance that it must be for.
     * @return \stdClass the user that it is for.
     * @throws \moodle_exception if the key is not valid, or has expired, or the user cannot log in.
     */
    public static function use_key(string $key, int $instanceid): \stdClass {
        global $DB;
        $user = null;
        if ($record = $DB->get_record('user_private_key', ['script' => self::KEY_SCRIPT, 'value' => $key])) {
            $DB->delete_records('user_private_key', ['id' => $record->id]);
            if ((int) $record->instance === $instanceid && $record->validuntil >= time()) {
                $user = $DB->get_record('user', ['id' => $record->userid, 'deleted' => 0, 'suspended' => 0]);
            }
        }
        if (!$user) {
            throw new \moodle_exception('mobilebadkey', 'mod_vocab');
        }
        return $user;
    }

    /**
     * Get a game that the current user can play in the app.
     *
     * @param int $instanceid
     * @param string|null $action what for: one of the constants of \mod_vocab\opening, or null for what the page shows.
     * @return gamebase
     * @throws \moodle_exception if they cannot.
     */
    public static function get_game(int $instanceid, ?string $action = null): gamebase {
        global $DB, $USER;
        $instance = $DB->get_record('vocab_game_instances', ['id' => $instanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        [$course, $cm] = get_course_and_cm_from_instance($vocab, 'vocab', 0, $USER->id);
        if (!can_access_course($course, $USER, '', true) || !$cm->uservisible) {
            throw new \moodle_exception('errorgamenotavailable', 'mod_vocab');
        }
        $game = gamebase::create($vocab, $cm, $instance);
        if (!$game || !$game::supports_app()) {
            throw new \moodle_exception('errorgamenotavailable', 'mod_vocab');
        }
        $game->require_access($action ?? $game->get_page_action((int) $USER->id));
        $game->set_in_app();
        return $game;
    }

    /**
     * Let the files in some HTML, e.g. the pictures and audio of questions, load in the app's frame, which has no session.
     * Their addresses get the user's key for files, as Moodle does for the pictures in emails.
     *
     * @param string $html
     * @param int $userid
     * @return string
     */
    public static function add_file_keys(string $html, int $userid): string {
        global $CFG;
        $url = "$CFG->wwwroot/pluginfile.php";
        if (strpos($html, $url) === false) {
            return $html;
        }
        $key = get_user_key('core_files', $userid);
        return str_replace(
            ["$url/", "$url?"],
            ["$CFG->wwwroot/tokenpluginfile.php/$key/", "$CFG->wwwroot/tokenpluginfile.php?token=$key&amp;"],
            $html
        );
    }
}
