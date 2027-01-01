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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\progress;

/**
 * A web service function that saves a student's answers in a round of a game (see \mod_vocab\roundgame).
 * Each game of this kind has its own function, which extends this one.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class save_round_answers extends external_api {
    /**
     * Get the class of the game.
     *
     * @return string the name of a class that extends \mod_vocab\roundgame.
     */
    abstract protected static function get_game_class(): string;

    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the round (a game attempt)'),
            'answers' => new external_multiple_structure(new external_single_structure([
                'wordinstanceid' => new external_value(PARAM_INT, 'The id of the word in the activity'),
                'known' => new external_value(PARAM_BOOL, 'Whether the student knew the word'),
            ])),
        ]);
    }

    /**
     * Save the answers of the current user.
     *
     * @param int $attemptid
     * @param array $answers
     * @return array
     */
    public static function execute(int $attemptid, array $answers): array {
        global $DB, $USER;
        $params = self::validate_parameters(static::execute_parameters(), ['attemptid' => $attemptid, 'answers' => $answers]);
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $params['attemptid'], 'userid' => $USER->id], '*', MUST_EXIST);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
        $class = static::get_game_class();
        if (!$game instanceof $class) {
            throw new \invalid_parameter_exception("This game is not a $class");
        }
        $game->require_access(\mod_vocab\opening::SAVE);
        if ($attempt->status != progress::ATTEMPT_INPROGRESS) {
            // E.g. the round was finished in another window, or the reply to the last answer was lost.
            return ['finished' => true];
        }
        return ['finished' => static::save($game, $attempt, $params['answers'])];
    }

    /**
     * Save the answers. A game can override this, e.g. to work out from what the student did whether they knew a word.
     *
     * @param \mod_vocab\roundgame $game
     * @param \stdClass $attempt
     * @param array $answers as described by execute_parameters().
     * @return bool whether the round is finished.
     */
    protected static function save(\mod_vocab\roundgame $game, \stdClass $attempt, array $answers): bool {
        return $game->save_answers($attempt, array_column($answers, 'known', 'wordinstanceid'));
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'finished' => new external_value(PARAM_BOOL, 'Whether all the words have an answer, so the round has been scored'),
        ]);
    }
}
