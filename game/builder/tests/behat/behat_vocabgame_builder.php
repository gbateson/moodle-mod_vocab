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

use Behat\Mink\Exception\ExpectationException;

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps for testing the game "Word Builder".
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabgame_builder extends behat_base {
    /**
     * Click on tiles, one after another.
     *
     * @When /^I choose the tiles "(?P<tiles>[^"]*)"$/
     * @param string $tiles their texts, with a space between them.
     */
    public function i_choose_the_tiles(string $tiles): void {
        foreach (explode(' ', $tiles) as $text) {
            $xpath = "//*[@data-region='tiles']/button[not(contains(@class, 'vocabgame-builder-used'))][text()='$text']";
            $buttons = $this->getSession()->getPage()->findAll('xpath', $xpath);
            if (!$buttons) {
                throw new ExpectationException("There is no tile \"$text\"", $this->getSession());
            }
            $buttons[0]->click();
        }
    }

    /**
     * Check what is in the slots of the word or sentence.
     *
     * @Then /^the slots should contain "(?P<text>[^"]*)"$/
     * @param string $expected the texts of all the slots, with "_" for an empty one, and a space between them.
     */
    public function the_slots_should_contain(string $expected): void {
        $this->spin(function () use ($expected) {
            $slots = $this->find_all('css', '.vocabgame-builder-answer > *');
            $texts = array_map(fn($slot) => trim($slot->getText()) === '' ? '_' : trim($slot->getText()), $slots);
            if (implode(' ', $texts) !== $expected) {
                throw new ExpectationException('The slots contain "' . implode(' ', $texts) . '"', $this->getSession());
            }
            return true;
        });
    }

    /**
     * Type a letter. If it places the wrong word, take the word out with Backspace, and type the letter again.
     *
     * @When /^I type "(?P<letter>[^"]*)" and take the word out again until the slots contain "(?P<text>[^"]*)"$/
     * @param string $letter
     * @param string $expected see the_slots_should_contain().
     */
    public function i_type_until_the_slots_contain(string $letter, string $expected): void {
        $this->execute('behat_general::i_type', [$letter]);
        $slots = $this->find_all('css', '.vocabgame-builder-answer > button');
        if (trim(end($slots)->getText()) !== explode(' ', $expected)[0]) {
            $this->execute('behat_general::i_press_named_key', ['', 'backspace']);
            $this->execute('behat_general::i_type', [$letter]);
        }
        $this->the_slots_should_contain($expected);
    }
}
