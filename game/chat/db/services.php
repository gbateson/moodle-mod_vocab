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
 * External functions of the "Chat" game.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];

if (class_exists('\\core_external\\external_api')) {
    $functions['vocabgame_chat_talk'] = [
        'classname' => \vocabgame_chat\external\talk::class,
        'description' => 'Send what the current user wrote in a conversation with an AI, and get the reply or the results.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
    $functions['vocabgame_chat_voice'] = [
        'classname' => \vocabgame_chat\external\voice::class,
        'description' => "Get the audio of one of the AI's messages in a conversation of the current user.",
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/vocab:attempt',
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ];
}
