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
 * External functions of the flashcards game.
 *
 * @package    vocabgame_flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

if (class_exists('\\core_external\\external_api')) {
    $functions['vocabgame_flashcards_save_answers'] = [
        'classname' => \vocabgame_flashcards\external\save_answers::class,
        'description' => 'Save whether the current user knew the words of some flashcards.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
}
