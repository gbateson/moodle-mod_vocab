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

namespace vocabgame_talk\external;

use core_external\external_function_parameters;
use core_external\external_value;

/**
 * Web service function vocabgame_talk_wrap_up: tell the AI to say goodbye, as the time is nearly up.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wrap_up extends talk_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the conversation (a game attempt)'),
        ]);
    }

    /**
     * Tell the AI.
     *
     * @param int $attemptid
     * @return bool
     */
    public static function execute(int $attemptid): bool {
        $params = self::validate_parameters(self::execute_parameters(), ['attemptid' => $attemptid]);
        [$game, $attempt] = self::get_game($params['attemptid']);
        return $game->wrap_up($attempt);
    }

    /**
     * Describe the result.
     *
     * @return external_value
     */
    public static function execute_returns(): external_value {
        return new external_value(PARAM_BOOL, 'Whether the AI was told');
    }
}
