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

namespace vocabgame_crossword\external;

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service function vocabgame_crossword_save_crossword: save a crossword that was made in a teacher's browser.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_crossword extends crossword_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The id of the game instance'),
            'words' => new external_multiple_structure(new external_single_structure([
                'wordinstanceid' => new external_value(PARAM_INT, 'The id of the word in the activity'),
                'x' => new external_value(PARAM_INT, 'The column of the first letter, from 0'),
                'y' => new external_value(PARAM_INT, 'The row of the first letter, from 0'),
                'down' => new external_value(PARAM_BOOL, 'Whether the word goes down, not across'),
                'clue' => new external_value(PARAM_ALPHA, 'The type of clue that the word has if the clues are random'),
            ])),
        ]);
    }

    /**
     * Save the crossword.
     *
     * @param int $instanceid
     * @param array $words
     * @return array
     */
    public static function execute(int $instanceid, array $words): array {
        $params = self::validate_parameters(self::execute_parameters(), ['instanceid' => $instanceid, 'words' => $words]);
        return ['id' => self::get_game($params['instanceid'])->save_crossword($params['words'])];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'The id of the crossword'),
        ]);
    }
}
