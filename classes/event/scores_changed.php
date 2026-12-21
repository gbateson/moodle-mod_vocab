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
 * A teacher changed the scores of words in a student's attempt at a game in a Vocabulary activity.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scores_changed extends \core\event\base {
    /**
     * Initialise the event.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'vocab_game_attempts';
    }

    /**
     * Get the event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventscores_changed', 'mod_vocab');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' changed {$this->other['count']} scores in the attempt with id " .
            "'$this->objectid' by the user with id '$this->relateduserid' in the Vocabulary activity with course module id " .
            "'$this->contextinstanceid'.";
    }

    /**
     * Get the URL of the report about the attempt.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/vocab/report.php', ['id' => $this->contextinstanceid, 'attemptid' => $this->objectid]);
    }

    /**
     * Check that the event has what it needs.
     */
    protected function validate_data() {
        parent::validate_data();
        if (empty($this->relateduserid) || !isset($this->other['count'])) {
            throw new \coding_exception('The student must be set in relateduserid, and the count in other.');
        }
    }

    /**
     * The attempt's id is mapped when logs are restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'vocab_game_attempts', 'restore' => 'vocab_game_attempt'];
    }

    /**
     * Nothing in "other" is mapped.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
