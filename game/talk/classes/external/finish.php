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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\progress;
use vocabgame_talk\conversation;

/**
 * Web service function vocabgame_talk_finish: end the conversation, and save what was said.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class finish extends talk_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the conversation (a game attempt)'),
            'messages' => new external_multiple_structure(new external_single_structure([
                'from' => new external_value(PARAM_ALPHA, conversation::FROM_AI . ' or ' . conversation::FROM_STUDENT),
                'text' => new external_value(PARAM_RAW, 'What was said, as plain text'),
            ])),
            'waits' => new external_multiple_structure(
                new external_value(PARAM_FLOAT, 'How long the student waited before they spoke, in seconds')
            ),
        ]);
    }

    /**
     * End the conversation.
     *
     * @param int $attemptid
     * @param array $messages
     * @param float[] $waits
     * @return array
     */
    public static function execute(int $attemptid, array $messages, array $waits): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'messages' => $messages, 'waits' => $waits,
        ]);
        [$game, $attempt] = self::get_game($params['attemptid']);
        $errorcode = '';
        if ($attempt->status == progress::ATTEMPT_INPROGRESS) {
            [$attempt, $errorcode] = $game->finish_live($attempt, $params['messages'], $params['waits']);
        }
        return $game->export_state($attempt, $errorcode);
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return self::get_state_structure();
    }
}
