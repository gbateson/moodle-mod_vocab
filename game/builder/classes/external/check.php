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

namespace vocabgame_builder\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_vocab\progress;
use vocabgame_builder\game;

/**
 * Web service function vocabgame_builder_check: the order in which a student put the tiles of a word or sentence. Students
 * can also ask for the answer.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'The id of the round (a game attempt)'),
            'wordinstanceid' => new external_value(PARAM_INT, 'The id of the word in the activity'),
            'step' => new external_value(PARAM_INT, 'The step that the page shows'),
            'action' => new external_value(PARAM_ALPHA, 'One of: ' . implode(', ', game::ACTIONS)),
            'tiles' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'The text of a tile'),
                'To check: all the tiles, in the order of the student',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Do what the student wants.
     *
     * @param int $attemptid
     * @param int $wordinstanceid
     * @param int $step
     * @param string $action
     * @param string[] $tiles
     * @return array
     */
    public static function execute(int $attemptid, int $wordinstanceid, int $step, string $action, array $tiles = []): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid, 'wordinstanceid' => $wordinstanceid, 'step' => $step, 'action' => $action, 'tiles' => $tiles,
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
        // If the round was finished in another window, this only shows the answer.
        if ($attempt->status == progress::ATTEMPT_INPROGRESS) {
            $game->do_action($attempt, $params['wordinstanceid'], $params['step'], $params['action'], $params['tiles']);
        }
        return $game->export_state($attempt, $params['wordinstanceid']);
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'step' => new external_value(PARAM_INT, 'How many times the student has done something with this word'),
            'triesleft' => new external_value(PARAM_INT, 'How many times the student can still try'),
            'done' => new external_value(PARAM_BOOL, 'Whether the student has finished with the word'),
            'passed' => new external_value(PARAM_BOOL, 'Whether the order was right'),
            'slots' => new external_multiple_structure(new external_single_structure([
                'text' => new external_value(PARAM_RAW, 'The text, or "" if the student must still find it'),
                'fixed' => new external_value(PARAM_BOOL, 'Whether this is always shown, e.g. a full stop, and needs no tile'),
                'space' => new external_value(PARAM_BOOL, 'Whether there is a space after it'),
                'right' => new external_value(PARAM_BOOL, 'Whether the student put the right tile here'),
            ])),
            'tiles' => new external_multiple_structure(new external_value(PARAM_RAW, 'The text of a tile, in a jumbled order')),
            'answer' => new external_single_structure([
                'word' => new external_value(PARAM_RAW, 'The word'),
                'gloss' => new external_value(PARAM_RAW, 'The word in the language of the students'),
                'definition' => new external_value(PARAM_RAW, 'The definition of the word'),
                'translation' => new external_value(PARAM_RAW, 'The translation of the sentence, or ""'),
                'audio' => new external_single_structure([
                    'text' => new external_value(PARAM_RAW, 'The word or sentence'),
                    'lang' => new external_value(PARAM_RAW, 'Its language'),
                    'url' => new external_value(PARAM_RAW, 'The audio file, or "" if the browser speaks the text'),
                ], 'The audio, if the game has audio', VALUE_OPTIONAL),
            ], 'The meaning, when the student has finished with the word', VALUE_OPTIONAL),
        ]);
    }
}
