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
 * Steps for testing the game "Talk".
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabgame_talk extends behat_base {
    /**
     * Add a provider of live conversations. Nothing is sent to it (see \vocabgame_talk\game::send_open()).
     *
     * @Given /^there is an AI for live conversations$/
     */
    public function there_is_an_ai_for_live_conversations(): void {
        $generator = testing_util::get_data_generator()->get_plugin_generator('tool_aibridge');
        $generator->create_provider(['preset' => 'openailive', 'name' => 'Live AI', 'ownerid' => get_admin()->id]);
    }

    /**
     * Replace the microphone and the service, until the next page. The AI and the student say what is given, and then the
     * conversation goes on until the student stops it, or until the AI is asked to end it.
     *
     * @Given /^the live conversation will be:$/
     * @param PyStringNode $lines "AI: ..." or "Student: ..." on each line.
     */
    public function the_live_conversation_will_be(PyStringNode $lines): void {
        $this->set_microphone('new AudioContext().createMediaStreamDestination().stream');
        $this->execute_script('
            require(["vocabgame_talk/services"], ({register}) => register("openai", class {
                constructor(callbacks) {
                    this.callbacks = callbacks;
                }
                async open(microphone, getAnswer) {
                    await getAnswer("offer");
                    this.callbacks.onSound(new AudioContext().createMediaStreamDestination().stream);
                    this.callbacks.onStarted();
                    for (const line of ' . json_encode(array_map('trim', $lines->getStrings())) . ') {
                        const [, name, text] = line.match(/^(AI|Student): (.*)$/);
                        for (const word of text.split(/(?= )/)) {
                            this.callbacks.onText(name.toLowerCase(), word);
                        }
                    }
                }
                close() {
                    setTimeout(() => this.callbacks.onEnded(), 100);
                }
                disconnect() {}
            }));
        ');
    }

    /**
     * The browser cannot keep anything for the next page, so the server must get it when the page is closed.
     *
     * @Given /^the browser cannot keep what was said$/
     */
    public function the_browser_cannot_keep_what_was_said(): void {
        $this->execute_script('Storage.prototype.setItem = () => { throw new Error("No storage"); };');
    }

    /**
     * Do not allow the microphone, until the next page.
     *
     * @Given /^the microphone is not allowed$/
     */
    public function the_microphone_is_not_allowed(): void {
        $this->set_microphone('Promise.reject(new DOMException("No", "NotAllowedError"))');
    }

    /**
     * Replace the microphone. The test site has no https, without which browsers have none.
     *
     * @param string $stream JavaScript
     */
    protected function set_microphone(string $stream): void {
        $this->execute_script('
            Object.defineProperty(navigator, "mediaDevices", {
                value: {getUserMedia: async() => ' . $stream . '},
                configurable: true,
            });
        ');
    }
}
