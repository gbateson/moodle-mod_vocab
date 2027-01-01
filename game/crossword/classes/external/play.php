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

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\gamebase;
use mod_vocab\progress;

/**
 * Web service function vocabgame_crossword_play: save the letters that a student puts in a crossword, give a hint,
 * check the grid when it is full, and finish.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class play extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the game attempt'),
            'letters' => new external_multiple_structure(new external_single_structure([
                'x' => new external_value(PARAM_INT, 'The column, from 0'),
                'y' => new external_value(PARAM_INT, 'The row, from 0'),
                'letter' => new external_value(PARAM_TEXT, 'The letter, or "" if the square was cleared'),
            ]), 'The squares that have changed'),
            'hints' => new external_multiple_structure(new external_single_structure([
                'word' => new external_value(PARAM_INT, 'The index of the word'),
                'x' => new external_value(PARAM_INT, 'The column of the chosen square'),
                'y' => new external_value(PARAM_INT, 'The row of the chosen square'),
            ]), 'The hints that the student wants', VALUE_DEFAULT, []),
            'finish' => new external_value(PARAM_BOOL, 'Whether the student wants to stop', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Save what the current user did.
     *
     * @param int $attemptid
     * @param array $letters
     * @param array $hints
     * @param bool $finish
     * @return array
     */
    public static function execute(int $attemptid, array $letters, array $hints = [], bool $finish = false): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'letters' => $letters, 'hints' => $hints, 'finish' => $finish,
        ]);
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $params['attemptid'], 'userid' => $USER->id], '*', MUST_EXIST);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof \vocabgame_crossword\game) {
            throw new \invalid_parameter_exception('This is not a crossword game');
        }
        $game->require_access(\mod_vocab\opening::SAVE);
        if ($attempt->status != progress::ATTEMPT_INPROGRESS) {
            // E.g. it was finished in another window, or the last reply was lost.
            return ['finished' => true, 'corrected' => false, 'squares' => [], 'hints' => []];
        }
        [$sheet, $corrected, $finished] = $game->play($attempt, $params['letters'], $params['hints'], $params['finish']);
        $squares = [];
        foreach (array_keys($sheet->get_squares()) as $square) {
            [$x, $y] = explode(',', $square);
            $squares[] = [
                'x' => (int) $x,
                'y' => (int) $y,
                'letter' => $sheet->get_letter($square),
                'fixed' => $sheet->is_fixed($square),
            ];
        }
        return [
            'finished' => $finished,
            'corrected' => $corrected,
            'squares' => $squares,
            'hints' => array_column($sheet->get_words(), 'hints'),
        ];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'finished' => new external_value(PARAM_BOOL, 'Whether the crossword is finished, and has been scored'),
            'corrected' => new external_value(PARAM_BOOL, 'Whether the grid was full, and wrong letters were removed'),
            'squares' => new external_multiple_structure(new external_single_structure([
                'x' => new external_value(PARAM_INT, 'The column'),
                'y' => new external_value(PARAM_INT, 'The row'),
                'letter' => new external_value(PARAM_TEXT, 'The letter that the student has there, or ""'),
                'fixed' => new external_value(PARAM_BOOL, 'Whether it is known to be right, so it cannot be changed'),
            ]), 'All the squares'),
            'hints' => new external_multiple_structure(
                new external_value(PARAM_INT, 'A count'),
                'How many hints each word has had, in the order of the words'
            ),
        ]);
    }
}
