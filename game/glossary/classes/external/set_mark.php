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

namespace vocabgame_glossary\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;

/**
 * Web service function vocabgame_glossary_set_mark: a student adds a mark to a word in
 * a glossary, e.g. "I know this word", or removes it.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_mark extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The id of the game instance'),
            'wordinstanceid' => new external_value(PARAM_INT, 'The id of the word in the activity'),
            'mark' => new external_value(PARAM_ALPHA, 'The mark: known, studied or notebook'),
            'marked' => new external_value(PARAM_BOOL, 'True to add the mark, false to remove it'),
        ]);
    }

    /**
     * Add or remove the mark, for the current user.
     *
     * @param int $instanceid
     * @param int $wordinstanceid
     * @param string $mark
     * @param bool $marked
     */
    public static function execute(int $instanceid, int $wordinstanceid, string $mark, bool $marked): void {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'instanceid' => $instanceid,
            'wordinstanceid' => $wordinstanceid,
            'mark' => $mark,
            'marked' => $marked,
        ]);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $params['instanceid']], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof \vocabgame_glossary\game) {
            throw new \invalid_parameter_exception('This game is not a glossary');
        }
        $game->require_access(\mod_vocab\opening::SAVE);
        $game->set_mark((int) $USER->id, $params['wordinstanceid'], $params['mark'], $params['marked']);
    }

    /**
     * Describe the result.
     *
     * @return null
     */
    public static function execute_returns() {
        return null;
    }
}
