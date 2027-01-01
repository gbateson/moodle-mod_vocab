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

namespace vocabgame_quiz\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\gamebase;
use mod_vocab\progress;

/**
 * Web service function vocabgame_quiz_save_answers: save a student's answers in the Moodle app, where the quiz has no
 * session, so it cannot send its form to play.php.
 *
 * @package    vocabgame_quiz
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_answers extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the game attempt'),
            'answers' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_RAW, 'The name of a field in the form'),
                'value' => new external_value(PARAM_RAW, 'Its value'),
            ]), 'The fields of the questions'),
            'finish' => new external_value(PARAM_BOOL, 'Whether to finish the quiz', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Save the current user's answers.
     *
     * @param int $attemptid
     * @param array $answers
     * @param bool $finish
     * @return array
     */
    public static function execute(int $attemptid, array $answers, bool $finish = false): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'answers' => $answers, 'finish' => $finish,
        ]);
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $params['attemptid'], 'userid' => $USER->id], '*', MUST_EXIST);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof \vocabgame_quiz\game) {
            throw new \invalid_parameter_exception('This is not a quiz game');
        }
        $game->require_access(\mod_vocab\opening::SAVE);
        if ($attempt->status != progress::ATTEMPT_INPROGRESS) {
            // E.g. it was finished on the website, or the last reply was lost.
            return ['finished' => true];
        }
        $game->save_app_answers($attempt, array_column($params['answers'], 'value', 'name'), $params['finish']);
        return ['finished' => $params['finish']];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'finished' => new external_value(PARAM_BOOL, 'Whether the quiz is finished, and has been marked'),
        ]);
    }
}
