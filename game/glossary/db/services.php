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
 * External functions of the glossary game.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

// The external API of Moodle 4.2 and later.
if (class_exists('\\core_external\\external_api')) {
    $functions['vocabgame_glossary_set_mark'] = [
        'classname' => \vocabgame_glossary\external\set_mark::class,
        'description' => 'Add a mark to a word in a glossary, e.g. "I know this word", or remove it, for the current user.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
}
