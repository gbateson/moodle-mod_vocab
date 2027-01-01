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
     * Move the ship under a word with the arrow keys, and fire with the space bar.
     *
     * @When /^I move the ship under "(?P<word>[^"]+)" and fire$/
     * @param string $word
     */
    public function i_move_the_ship_under_and_fire(string $word): void {
        $this->execute_script('
            const press = (type, key) => document.activeElement.dispatchEvent(new KeyboardEvent(type, {key, bubbles: true}));
            const getMiddle = (element) => {
                const {left, width} = element.getBoundingClientRect();
                return left + width / 2;
            };
            const ship = document.querySelector(".vocabgame-invaders-ship");
            const word = [...document.querySelectorAll(".vocabgame-invaders-invader:not([hidden])")]
                .find((invader) => invader.textContent.trim() === ' . json_encode($word) . ');
            let key = "";
            const timer = setInterval(() => {
                const distance = getMiddle(word) - getMiddle(ship);
                const wanted = Math.abs(distance) < 20 ? "" : (distance < 0 ? "ArrowLeft" : "ArrowRight");
                if (wanted !== key) {
                    key && press("keyup", key);
                    wanted && press("keydown", wanted);
                    key = wanted;
                }
                if (!wanted) {
                    clearInterval(timer);
                    press("keydown", " ");
                    ship.dataset.fired = Number(ship.dataset.fired || 0) + 1;
                }
            }, 20);
            ship.dataset.wanted = Number(ship.dataset.wanted || 0) + 1;
        ');
        $this->spin(
            fn() => $this->evaluate_script('return ((ship) => ship.fired === ship.wanted)(
                document.querySelector(".vocabgame-invaders-ship").dataset)'),
            [],
            10,
            new ExpectationException('The ship did not get there.', $this->getSession())
        );
    }

    /**
     * Shoot the right words, until a level is announced.
     *
     * @When /^I shoot the right words until level (?P<level>\d) of "Word Invaders"$/
     * @param int $level
     */
    public function i_shoot_the_right_words_until_level(int $level): void {
        $this->spin(
            fn() => $this->evaluate_script('return (() => {
                const get = (name) => document.querySelector(".vocabgame-invaders [data-region=" + name + "]");
                const word = document.querySelector(".vocabgame-invaders [data-region=\'word\']:not([hidden])");
                const meaning = word && word.querySelector("[data-region=\'meaning\']");
                if (get("levelnumber").textContent.endsWith(" ' . $level . '") && get("level").hidden) {
                    return true;
                }
                if (word && meaning.hidden) {
                    [...document.querySelectorAll(".vocabgame-invaders-invader:not([hidden])")]
                        .find((invader) => invader.textContent.trim() === word.dataset.word).click();
                }
                return false;
            })()'),
            [],
            30,
            new ExpectationException("Level $level did not start.", $this->getSession())
        );
    }

    /**
     * Check how many words there are to shoot, and that none covers another or is outside the scene.
     *
     * @Then /^(?P<count>\d) falling words should be easy to see$/
     * @param int $count
     */
    public function falling_words_should_be_easy_to_see(int $count): void {
        $script = 'return (() => {
            const boxes = [...document.querySelectorAll(".vocabgame-invaders-invader:not([hidden])")]
                .map((invader) => invader.getBoundingClientRect());
            const scene = document.querySelector(".vocabgame-invaders-scene").getBoundingClientRect();
            const outside = boxes.filter((box) => box.left < scene.left || box.right > scene.right || box.top < scene.top);
            const covered = boxes.filter((a, i) => boxes.some((b, j) => j > i && a.left < b.right - 2 && b.left < a.right - 2
                && a.top < b.bottom - 2 && b.top < a.bottom - 2));
            return [boxes.length, outside.length, covered.length].join();
        })()';
        for ($i = 0; $i < 5; $i++) {
            $result = $this->evaluate_script($script);
            if ($result !== "$count,0,0") {
                throw new ExpectationException("Words, outside, covered: $result", $this->getSession());
            }
            $this->getSession()->wait(300);
        }
    }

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
