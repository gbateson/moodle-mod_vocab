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

/**
 * External functions of the crossword game.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

if (class_exists('\\core_external\\external_api')) {
    $functions['vocabgame_crossword_save_crossword'] = [
        'classname' => \vocabgame_crossword\external\save_crossword::class,
        'description' => 'Save a crossword that was made in a teacher\'s browser.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:manage',
    ];
    $functions['vocabgame_crossword_delete_crossword'] = [
        'classname' => \vocabgame_crossword\external\delete_crossword::class,
        'description' => 'Delete a crossword.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:manage',
    ];
    $functions['vocabgame_crossword_play'] = [
        'classname' => \vocabgame_crossword\external\play::class,
        'description' => 'Save what a student did in a crossword, give a hint, or finish.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
}
