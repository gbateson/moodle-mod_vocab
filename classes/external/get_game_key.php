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

namespace mod_vocab\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\mobile_support;
use mod_vocab\opening;

/**
 * Web service function mod_vocab_get_game_key: get a single-use key that opens a game in a frame in the Moodle app
 * (see game/frame.php). The frame has no session, so the key identifies the student.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_game_key extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The id of the game instance'),
        ]);
    }

    /**
     * Get a key for the current user.
     *
     * @param int $instanceid
     * @return array
     */
    public static function execute(int $instanceid): array {
        global $USER;
        ['instanceid' => $instanceid] = self::validate_parameters(self::execute_parameters(), ['instanceid' => $instanceid]);
        // The page may show results, after the games close. If not, game/frame.php says that they are closed.
        $game = mobile_support::get_game($instanceid, opening::VIEW);
        self::validate_context($game->get_context());
        return ['key' => mobile_support::create_key((int) $USER->id, $instanceid)];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'key' => new external_value(PARAM_ALPHANUM, 'A single-use key for game/frame.php'),
        ]);
    }
}
