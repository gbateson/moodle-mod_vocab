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
 * External functions of the "Word Builder" game.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

if (class_exists('\\core_external\\external_api')) {
    $functions['vocabgame_builder_check'] = [
        'classname' => \vocabgame_builder\external\check::class,
        'description' => 'Check the order of the tiles of a word or sentence that the current user built, and score the word.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
}
