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

namespace vocabgame_memory\external;

/**
 * Web service function vocabgame_memory_save_answers: a student found the pairs of some words.
 *
 * @package    vocabgame_memory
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
        return \vocabgame_memory\game::class;
    }
}
