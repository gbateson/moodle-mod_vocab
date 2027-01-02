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
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\opening;
use vocabgame_talk\game;

/**
 * Web service function vocabgame_talk_act: get a situation, get the results, or try again.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class act extends talk_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the conversation (a game attempt)'),
            'step' => new external_value(PARAM_INT, 'The step that the page shows'),
            'action' => new external_value(PARAM_ALPHA, 'One of: ' . implode(', ', game::ACTIONS)),
        ]);
    }

    /**
     * Do what the student wants.
     *
     * @param int $attemptid
     * @param int $step
     * @param string $action
     * @return array
     */
    public static function execute(int $attemptid, int $step, string $action): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'step' => $step, 'action' => $action,
        ]);
        if (!in_array($params['action'], game::ACTIONS, true)) {
            throw new \invalid_parameter_exception('Unknown action: ' . $params['action']);
        }
        // Another conversation can only be started while the games are open.
        $isnew = ($params['action'] === game::ACTION_AGAIN);
        [$game, $attempt] = self::get_game($params['attemptid'], $isnew ? opening::PLAY : opening::SAVE);
        return $game->export_state(...$game->do_action($attempt, $params['step'], $params['action']));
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
