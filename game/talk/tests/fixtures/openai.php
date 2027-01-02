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

namespace vocabgame_talk\fixtures;

use tool_aibridge\provider;

/**
 * A pretend service for live conversations, with the name of the real one. It remembers what it is asked to do.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class openai extends \tool_aibridge\live\service {
    /** @var string[] what it was asked to do. */
    public static $calls = [];

    /**
     * Find the id of the conversation.
     *
     * @param array $reply
     * @return string
     */
    public function find_sessionid(array $reply): string {
        return (string) ($reply['session']['id'] ?? '');
    }

    /**
     * End a conversation.
     *
     * @param provider $provider
     * @param string $sessionid
     * @return bool
     */
    public function close(provider $provider, string $sessionid): bool {
        self::$calls[] = "close $sessionid";
        return true;
    }

    /**
     * Give the AI an instruction.
     *
     * @param provider $provider
     * @param string $sessionid
     * @param string $instruction
     * @return bool
     */
    public function instruct(provider $provider, string $sessionid, string $instruction): bool {
        self::$calls[] = "instruct $sessionid";
        return true;
    }

    /**
     * Check the provider.
     *
     * @param provider $provider
     */
    public function test(provider $provider): void {
        self::$calls[] = 'test';
    }
}
