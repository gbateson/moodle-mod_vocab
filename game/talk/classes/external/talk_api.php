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

use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use vocabgame_talk\conversation;
use vocabgame_talk\game;

/**
 * What the web service functions of the "Talk" game share.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class talk_api extends \core_external\external_api {
    /**
     * Get a conversation of the current user, and its game, if they can play it now. Other pages of the user do not wait
     * until the request is finished, as an AI may need some time.
     *
     * @param int $attemptid
     * @param string $action what for: one of the constants of \mod_vocab\opening.
     * @return array [game, \stdClass the attempt].
     */
    protected static function get_game(int $attemptid, string $action = \mod_vocab\opening::SAVE): array {
        global $DB, $USER;
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attemptid, 'userid' => $USER->id], '*', MUST_EXIST);
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        self::validate_context(\context_module::instance($cm->id));
        $game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof game) {
            throw new \invalid_parameter_exception('This is another game');
        }
        $game->require_access($action);
        \core\session\manager::write_close();
        return [$game, $attempt];
    }

    /**
     * Describe what the page shows of a conversation.
     *
     * @return external_single_structure
     */
    protected static function get_state_structure(): external_single_structure {
        return new external_single_structure([
            'step' => new external_value(PARAM_INT, 'How many times the conversation has changed'),
            'phase' => new external_value(PARAM_ALPHA, 'new, ready, finishing or done'),
            'situation' => new external_value(PARAM_RAW, 'The situation'),
            'character' => new external_value(PARAM_RAW, 'Who the AI is'),
            'messages' => new external_multiple_structure(new external_single_structure([
                'from' => new external_value(PARAM_ALPHA, conversation::FROM_AI . ' or ' . conversation::FROM_STUDENT),
                'text' => new external_value(PARAM_RAW, 'What was said, as plain text'),
            ]), 'What was said, when the conversation is over'),
            'used' => new external_multiple_structure(new external_value(PARAM_RAW, 'A word that the student has used')),
            'secondsleft' => new external_value(PARAM_INT, 'How long the student can still talk today, or -1 for no limit'),
            'canstart' => new external_value(PARAM_BOOL, 'Whether that is long enough for a conversation'),
            'needspolicy' => new external_value(PARAM_BOOL, 'Whether the student must accept the AI policy first'),
            'error' => new external_value(PARAM_RAW, 'What went wrong, or ""'),
            'reload' => new external_value(PARAM_BOOL, 'Whether the page must be loaded again, as there is another attempt'),
            'results' => new external_value(PARAM_RAW, 'The results, as HTML, or ""'),
        ]);
    }
}
