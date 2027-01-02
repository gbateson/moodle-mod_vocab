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

use vocabgame_chat\game;

/**
 * What the web service functions of the "Chat" game share.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class chat_api extends \core_external\external_api {
    /**
     * Get a conversation of the current user, and its game, if they can play it now.
     *
     * @param int $attemptid
     * @return array [game, \stdClass the attempt].
     */
    protected static function get_game(int $attemptid): array {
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
        $game->require_access(\mod_vocab\opening::SAVE);
        return [$game, $attempt];
    }
}
