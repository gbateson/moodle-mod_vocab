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
use core_external\external_value;

/**
 * Web service function vocabgame_crossword_delete_crossword: delete a crossword.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_crossword extends crossword_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The id of the game instance'),
            'id' => new external_value(PARAM_INT, 'The id of the crossword'),
        ]);
    }

    /**
     * Delete the crossword.
     *
     * @param int $instanceid
     * @param int $id
     */
    public static function execute(int $instanceid, int $id): void {
        $params = self::validate_parameters(self::execute_parameters(), ['instanceid' => $instanceid, 'id' => $id]);
        self::get_game($params['instanceid'])->delete_crossword($params['id']);
    }

    /**
     * There is no result.
     *
     * @return null
     */
    public static function execute_returns() {
        return null;
    }
}
