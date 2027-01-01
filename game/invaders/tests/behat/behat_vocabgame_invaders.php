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

use Behat\Mink\Exception\ExpectationException;

/**
 * Steps for testing the game "Word Invaders".
 *
 * @package    vocabgame_invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabgame_invaders extends behat_base {
    /**
     * Check that the falling words have left the top of the scene, and are still falling.
     *
     * @Then the falling words should be lower than before
     */
    public function the_falling_words_should_be_lower_than_before(): void {
        $script = 'return document.querySelector(".vocabgame-invaders-group").getBoundingClientRect().top
            - document.querySelector(".vocabgame-invaders-scene").getBoundingClientRect().top';
        $before = (float) $this->evaluate_script($script);
        $this->getSession()->wait(500);
        $after = (float) $this->evaluate_script($script);
        if ($before <= 11 || $after <= $before) {
            throw new ExpectationException("The words do not fall: $before, $after", $this->getSession());
        }
    }
}
