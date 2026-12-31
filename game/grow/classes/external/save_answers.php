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

namespace vocabgame_grow\external;

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service function vocabgame_grow_save_answers: the letters that a student has guessed so far for
 * some words. This is called after each guess and clue. The server works out whether each word was found.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_answers extends \mod_vocab\external\save_round_answers {
    /**
     * Get the class of the game.
     *
     * @return string
     */
    protected static function get_game_class(): string {
        return \vocabgame_grow\game::class;
    }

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
                'guesses' => new external_multiple_structure(
                    new external_value(PARAM_TEXT, 'A letter'),
                    'The letters that the student has guessed so far, in order'
                ),
                'clues' => new external_value(PARAM_INT, 'How many clues the student has used so far'),
            ])),
        ]);
    }

    /**
     * Save the guesses. The word is only scored when it has been found, or there is no water left.
     *
     * @param \mod_vocab\roundgame $game
     * @param \stdClass $attempt
     * @param array $answers
     * @return bool whether the round is finished.
     */
    protected static function save(\mod_vocab\roundgame $game, \stdClass $attempt, array $answers): bool {
        return $game->save_guesses($attempt, $answers);
    }
}
