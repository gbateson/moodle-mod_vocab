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

namespace vocabgame_builder;

use mod_vocab\letters;

/**
 * A word or sentence that students build from tiles: the letters of the word, or the words of the sentence.
 *
 * It is a list of slots. Most are for a tile. The others are fixed, and always shown, e.g. the full stop at the end of a
 * sentence, which would show which word is the last one, or a hyphen in a word.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class puzzle {
    /** The fewest and the most letters in a word. */
    const LETTERS = [3, 20];

    /** The fewest and the most words in a sentence. */
    const WORDS = [4, 10];

    /** The characters of languages that are written without spaces, for regular expressions. */
    const UNSPACED = '\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}';

    /** @var array the slots: each has text, fixed (bool), and space (bool: whether there is a space after it). */
    protected $slots = [];

    /** @var bool whether students can build it. */
    protected $suitable = false;

    /**
     * Make a puzzle from the letters of a word.
     *
     * @param string $word
     * @return self
     */
    public static function from_word(string $word): self {
        $puzzle = new self();
        foreach (letters::split(trim($word)) as $character) {
            $puzzle->slots[] = ['text' => $character, 'fixed' => letters::get_key($character) === '', 'space' => false];
        }
        $puzzle->suitable = letters::can_spell($word) && $puzzle->has_size(self::LETTERS, 2);
        return $puzzle;
    }

    /**
     * Make a puzzle from the words of a sentence.
     *
     * @param string $sentence
     * @param string[] $forms the word that the sentence must have, in the forms that it may have.
     * @return self
     */
    public static function from_sentence(string $sentence, array $forms): self {
        $puzzle = new self();
        $parts = preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY);
        $last = count($parts) - 1;
        foreach ($parts as $i => $part) {
            // The punctuation at the start and the end of the sentence is not on the tiles.
            preg_match('/^([^\p{L}\p{N}]*)(.*?)([^\p{L}\p{N}]*)$/us', $part, $matches);
            [, $before, $text, $after] = $matches;
            if ($text !== '' && $i > 0) {
                [$before, $text] = ['', $before . $text];
            }
            if ($text !== '' && $i < $last) {
                [$text, $after] = [$text . $after, ''];
            }
            foreach ([[$before, true], [$text, false], [$after, true]] as [$value, $fixed]) {
                if ($value !== '') {
                    $puzzle->slots[] = ['text' => $value, 'fixed' => $fixed, 'space' => false];
                }
            }
            $puzzle->slots[count($puzzle->slots) - 1]['space'] = ($i < $last);
        }
        $puzzle->suitable = !preg_match('/[' . self::UNSPACED . ']/u', $sentence)
            && letters::hide_word($sentence, $forms) !== $sentence
            && $puzzle->has_size(self::WORDS, 3);
        return $puzzle;
    }

    /**
     * Is the number of tiles right, and are enough of them different, so that there are wrong orders?
     *
     * @param int[] $range the fewest and the most tiles.
     * @param int $different the fewest different tiles.
     * @return bool
     */
    protected function has_size(array $range, int $different): bool {
        $tiles = $this->get_solution();
        return count($tiles) >= $range[0] && count($tiles) <= $range[1] && count(array_unique($tiles)) >= $different;
    }

    /**
     * Can students build it?
     *
     * @return bool
     */
    public function is_suitable(): bool {
        return $this->suitable;
    }

    /**
     * Get the slots.
     *
     * @return array each with text, fixed and space.
     */
    public function get_slots(): array {
        return $this->slots;
    }

    /**
     * Get the tiles in the right order.
     *
     * @return string[]
     */
    public function get_solution(): array {
        return array_column(array_filter($this->slots, fn($slot) => !$slot['fixed']), 'text');
    }

    /**
     * Get the tiles in another order, with as few as possible in the right place. It is the same each time that the page is
     * loaded.
     *
     * @param string $seed e.g. the id of the attempt.
     * @return string[]
     */
    public function jumble(string $seed): array {
        $solution = $this->get_solution();
        $best = $solution;
        $fewest = count($solution);
        for ($try = 0; $try < 20 && $fewest > 0; $try++) {
            $keys = array_map(fn($i) => sha1("$seed-$try-$i"), array_keys($solution));
            $tiles = $solution;
            array_multisort($keys, $tiles);
            $count = count(array_intersect_assoc($tiles, $solution));
            if ($count < $fewest) {
                [$best, $fewest] = [$tiles, $count];
            }
        }
        return $best;
    }

    /**
     * Are these the tiles of this puzzle, in any order?
     *
     * @param string[] $tiles
     * @return bool
     */
    public function has_tiles(array $tiles): bool {
        $solution = $this->get_solution();
        sort($solution, SORT_STRING);
        sort($tiles, SORT_STRING);
        return $solution === $tiles;
    }

    /**
     * Which slots have the right tile? Tiles with the same text can be used for each other.
     *
     * @param string[] $tiles in the order of the student, or [] if there are none yet.
     * @return bool[] one for each slot. Those that are fixed are false.
     */
    public function check(array $tiles): array {
        $right = [];
        foreach ($this->slots as $slot) {
            $right[] = !$slot['fixed'] && array_shift($tiles) === $slot['text'];
        }
        return $right;
    }
}
