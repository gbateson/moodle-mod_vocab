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

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps for testing the game "How do you say that?".
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabgame_say extends behat_base {
    /**
     * Replace the browser's speech recognition, which tests cannot speak to, until the next page. The game looks for it
     * each time that it shows a result or a sentence.
     *
     * @Given /^the browser will hear "(?P<text>[^"]*)"$/
     * @param string $text what is heard, or the code of an error, e.g. "error: not-allowed".
     */
    public function the_browser_will_hear(string $text): void {
        $this->execute_script('
            const text = ' . json_encode($text) . ';
            // The test site has no https, without which browsers do not allow the microphone.
            Object.defineProperty(window, "isSecureContext", {value: true, configurable: true});
            delete window.webkitSpeechRecognition;
            window.SpeechRecognition = class {
                start() {
                    setTimeout(() => {
                        if (text.startsWith("error: ")) {
                            this.onerror({error: text.substring(7)});
                        } else {
                            this.onresult({results: [[{transcript: "something else"}, {transcript: text}]]});
                        }
                        this.onend();
                    }, 100);
                }
                stop() {}
                abort() {}
            };
        ');
    }
}
