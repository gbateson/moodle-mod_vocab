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

namespace vocabgame_chat\external;

use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service function vocabgame_chat_voice: get the audio of one of the AI's messages.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class voice extends chat_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the conversation (a game attempt)'),
            'number' => new external_value(PARAM_INT, 'The number of the message in the conversation, from 0'),
        ]);
    }

    /**
     * Get the audio.
     *
     * @param int $attemptid
     * @param int $number
     * @return array
     */
    public static function execute(int $attemptid, int $number): array {
        $params = self::validate_parameters(self::execute_parameters(), ['attemptid' => $attemptid, 'number' => $number]);
        [$game, $attempt] = self::get_game($params['attemptid']);
        // The AI may need some time. Let the student use other pages, and answer, until then.
        \core\session\manager::write_close();
        return $game->speak_message($attempt, $params['number']);
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'mimetype' => new external_value(PARAM_RAW, 'The type of the audio, or "" if there is none'),
            'audio' => new external_value(PARAM_RAW, 'The audio, as base64, or "" if the browser must speak the text'),
        ]);
    }
}
