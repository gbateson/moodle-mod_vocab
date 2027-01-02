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

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\progress;
use vocabgame_chat\conversation;
use vocabgame_chat\game;

/**
 * Web service function vocabgame_chat_talk: start a conversation with the AI, send a message, or finish and get the results.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class talk extends external_api {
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
            'text' => new external_value(PARAM_RAW, 'The message, as plain text', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Do what the student wants.
     *
     * @param int $attemptid
     * @param int $step
     * @param string $action
     * @param string $text
     * @return array
     */
    public static function execute(int $attemptid, int $step, string $action, string $text = ''): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'step' => $step, 'action' => $action, 'text' => $text,
        ]);
        if (!in_array($params['action'], game::ACTIONS, true)) {
            throw new \invalid_parameter_exception('Unknown action: ' . $params['action']);
        }
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $params['attemptid'], 'userid' => $USER->id], '*', MUST_EXIST);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof game) {
            throw new \invalid_parameter_exception('This is another game');
        }
        $game->require_access(\mod_vocab\opening::SAVE);
        $errorcode = '';
        if ($attempt->status == progress::ATTEMPT_INPROGRESS) {
            // The AI may need some time. Let the student use other pages until then.
            \core\session\manager::write_close();
            // Control characters are removed. The text is never shown as HTML.
            $text = preg_replace('/[^\P{C}\n]+/u', ' ', fix_utf8($params['text']));
            [$attempt, $errorcode] = $game->do_action($attempt, $params['step'], $params['action'], $text);
        }
        return $game->export_state($attempt, $errorcode);
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'step' => new external_value(PARAM_INT, 'How many times the conversation has changed'),
            'phase' => new external_value(PARAM_ALPHA, 'new, open, finishing or done'),
            'situation' => new external_value(PARAM_RAW, 'The situation'),
            'character' => new external_value(PARAM_RAW, 'Who the AI is'),
            'messages' => new external_multiple_structure(new external_single_structure([
                'from' => new external_value(PARAM_ALPHA, conversation::FROM_AI . ' or ' . conversation::FROM_STUDENT),
                'text' => new external_value(PARAM_RAW, 'The message, as plain text'),
            ])),
            'used' => new external_multiple_structure(new external_value(PARAM_RAW, 'A word that the student has used')),
            'turnsleft' => new external_value(PARAM_INT, 'How many messages the student can still send'),
            'canfinish' => new external_value(PARAM_BOOL, 'Whether the student can finish now'),
            'waiting' => new external_value(PARAM_BOOL, 'Whether the AI must still answer, e.g. after an error'),
            'needspolicy' => new external_value(PARAM_BOOL, 'Whether the student must accept the AI policy first'),
            'error' => new external_value(PARAM_RAW, 'Why the AI did not answer, or ""'),
            'results' => new external_value(PARAM_RAW, 'The results, as HTML, or ""'),
        ]);
    }
}
