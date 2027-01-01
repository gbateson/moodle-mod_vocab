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

use mod_vocab\gamebase;

/**
 * Shared code for the web service functions that manage the crosswords of a game.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class crossword_api extends \mod_vocab\external\game_instance_api {
    /**
     * Check that the user can manage a crossword game, and get it.
     *
     * @param int $instanceid
     * @return \vocabgame_crossword\game
     */
    protected static function get_game(int $instanceid): \vocabgame_crossword\game {
        global $DB;
        $instance = self::validate_game_instance($instanceid);
        $vocab = $DB->get_record('vocab', ['id' => $instance->vocabid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('vocab', $vocab->id, $vocab->course, false, MUST_EXIST);
        $game = gamebase::create($vocab, $cm, $instance);
        if (!$game instanceof \vocabgame_crossword\game) {
            throw new \invalid_parameter_exception('This is not a crossword game');
        }
        return $game;
    }
}
