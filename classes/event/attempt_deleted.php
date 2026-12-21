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

namespace mod_vocab\event;

/**
 * A teacher deleted a student's attempt at a game in a Vocabulary activity.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_deleted extends \core\event\base {
    /**
     * Initialise the event.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'vocab_game_attempts';
    }

    /**
     * Get the event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventattempt_deleted', 'mod_vocab');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' deleted the attempt with id '$this->objectid' by the user with id " .
            "'$this->relateduserid' in the Vocabulary activity with course module id '$this->contextinstanceid'.";
    }

    /**
     * Get the URL of the report about the student.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/vocab/report.php', ['id' => $this->contextinstanceid, 'userid' => $this->relateduserid]);
    }

    /**
     * Check that the event has what it needs.
     */
    protected function validate_data() {
        parent::validate_data();
        if (empty($this->relateduserid)) {
            throw new \coding_exception('The student must be set in relateduserid.');
        }
    }

    /**
     * The attempt is deleted, so its id is not mapped when logs are restored.
     *
     * @return bool
     */
    public static function get_objectid_mapping() {
        return false;
    }
}
