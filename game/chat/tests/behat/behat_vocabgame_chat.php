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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

use Behat\Gherkin\Node\PyStringNode;

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps for testing the game "Chat".
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabgame_chat extends behat_base {
    /**
     * Set what the AI will reply, as tests have no AI (see \vocabgame_chat\partner::send()).
     *
     * @Given /^the AI will reply:$/
     * @param PyStringNode $replies one on each line. An empty line, or the end, means that the AI does not answer.
     */
    public function the_ai_will_reply(PyStringNode $replies): void {
        set_config('testreplies', json_encode(array_map('trim', $replies->getStrings())), 'vocabgame_chat');
    }
}
