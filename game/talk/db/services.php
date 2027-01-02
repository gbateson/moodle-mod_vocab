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
 * External functions of the "Talk" game.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

if (class_exists('\\core_external\\external_api')) {
    $functions = [
        'vocabgame_talk_act' => [
            'classname' => \vocabgame_talk\external\act::class,
            'description' => 'Prepare a live conversation of the current user with an AI, get its results, or start it again.',
        ],
        'vocabgame_talk_open' => [
            'classname' => \vocabgame_talk\external\open::class,
            'description' => 'Connect the browser of the current user to a live conversation with an AI.',
        ],
        'vocabgame_talk_wrap_up' => [
            'classname' => \vocabgame_talk\external\wrap_up::class,
            'description' => 'Tell the AI that the live conversation of the current user will end soon.',
        ],
        'vocabgame_talk_finish' => [
            'classname' => \vocabgame_talk\external\finish::class,
            'description' => 'End the live conversation of the current user with an AI, and save what was said.',
        ],
    ];
    foreach (array_keys($functions) as $name) {
        $functions[$name] += [
            'type' => 'write',
            'ajax' => true,
            'capabilities' => 'mod/vocab:attempt',
            'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
        ];
    }
}
