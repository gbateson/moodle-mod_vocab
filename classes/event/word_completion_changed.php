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
 * A teacher marked a word as completed for a student in a Vocabulary activity, or undid that.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class word_completion_changed extends \core\event\base {
    /**
     * Initialise the event.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    /**
     * Get the event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventword_completion_changed', 'mod_vocab');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' " . ($this->other['completed'] ? 'marked' : 'unmarked') .
            " the word instance with id '{$this->other['wordinstanceid']}' as completed for the user with id " .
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
        if (empty($this->relateduserid) || !isset($this->other['wordinstanceid']) || !isset($this->other['completed'])) {
            throw new \coding_exception('The student must be set in relateduserid, and the word and completed in other.');
        }
    }

    /**
     * The word's id is mapped when logs are restored.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['wordinstanceid' => ['db' => 'vocab_word_instances', 'restore' => 'vocab_word_instance']];
    }
}
