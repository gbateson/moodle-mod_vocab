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

namespace vocabgame_crossword;

use mod_vocab\letters;

/**
 * The grid of a crossword: the words, with their places and directions. The top left square is at (0, 0).
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grid {
    /** The most columns, so that a crossword fits on a phone. */
    const MAX_COLUMNS = 10;

    /** The most rows. */
    const MAX_ROWS = 12;

    /** A crossword with fewer words is not used. */
    const MIN_WORDS = 4;

    /** The fewest letters that a word can have. */
    const MIN_LETTERS = 3;

    /**
     * Get the letters of a word that go in the squares, i.e. without spaces, hyphens and apostrophes.
     *
     * @param string $word
     * @return string[]
     */
    public static function get_letters(string $word): array {
        return array_values(array_filter(array_map([letters::class, 'get_key'], letters::split($word)), 'strlen'));
    }

    /**
     * Get the number of letters in each part of a word, for its clue, e.g. "3, 5" for "ice cream".
     *
     * @param string $word
     * @return string
     */
    public static function get_lengths(string $word): string {
        $lengths = array_map(fn($part) => count(self::get_letters($part)), preg_split('/[\s\-]+/u', $word));
        return implode(', ', array_filter($lengths));
    }

    /**
     * Why can a word not be in a crossword?
     *
     * @param string $word
     * @return string spelling, short or long, or "" if it can be in a crossword.
     */
    public static function get_problem(string $word): string {
        $count = count(self::get_letters($word));
        if ($count && !letters::can_spell($word) && $count >= self::MIN_LETTERS) {
            return 'spelling';
        }
        if ($count < self::MIN_LETTERS) {
            return preg_match('/\p{Han}/u', $word) ? 'spelling' : 'short';
        }
        return $count > max(self::MAX_COLUMNS, self::MAX_ROWS) ? 'long' : '';
    }

    /**
     * Get the squares of a word.
     *
     * @param array $word word, x, y and down.
     * @return string[] "x,y" => letter.
     */
    public static function get_squares(array $word): array {
        $squares = [];
        foreach (self::get_letters($word['word']) as $i => $letter) {
            $squares[($word['x'] + ($word['down'] ? 0 : $i)) . ',' . ($word['y'] + ($word['down'] ? $i : 0))] = $letter;
        }
        return $squares;
    }

    /**
     * Number the squares where words start, from left to right, and from top to bottom.
     *
     * @param array $words each with x and y.
     * @return int[] "x,y" => number.
     */
    public static function get_numbers(array $words): array {
        usort($words, fn($a, $b) => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);
        $starts = array_values(array_unique(array_map(fn($word) => $word['x'] . ',' . $word['y'], $words)));
        return array_combine($starts, range(1, count($starts)));
    }

    /**
     * Is this a crossword? Its words must all be connected, and may only touch where they cross. The browser
     * makes crosswords like that, but what it sends cannot be trusted.
     *
     * @param array $words each with word, x, y and down.
     * @return bool
     */
    public static function is_valid(array $words): bool {
        if (count($words) < self::MIN_WORDS) {
            return false;
        }
        $squares = []; // The letter in each square: x => y => letter.
        $users = []; // The words that use each square.
        $places = []; // Where each word starts, its direction and its length.
        $answers = [];
        foreach (array_values($words) as $i => $word) {
            $letters = self::get_letters($word['word']);
            $answers[] = implode('', $letters);
            $places[] = implode(',', [$word['x'], $word['y'], (int) $word['down'], count($letters)]);
            foreach ($letters as $n => $letter) {
                $x = $word['x'] + ($word['down'] ? 0 : $n);
                $y = $word['y'] + ($word['down'] ? $n : 0);
                if ($x < 0 || $y < 0 || $x >= self::MAX_COLUMNS || $y >= self::MAX_ROWS) {
                    return false;
                }
                if (($squares[$x][$y] ?? $letter) !== $letter) {
                    return false;
                }
                $squares[$x][$y] = $letter;
                $users["$x,$y"][] = $i;
            }
        }
        if (array_unique($answers) !== $answers) {
            return false;
        }

        // Every line of two or more letters must be one of the words, and every word must be a whole line.
        $lines = [];
        foreach ($squares as $x => $column) {
            foreach (array_keys($column) as $y) {
                foreach ([[1, 0], [0, 1]] as $down => [$dx, $dy]) {
                    if (isset($squares[$x - $dx][$y - $dy]) || !isset($squares[$x + $dx][$y + $dy])) {
                        continue;
                    }
                    $length = 2;
                    while (isset($squares[$x + $dx * $length][$y + $dy * $length])) {
                        $length++;
                    }
                    $lines[] = implode(',', [$x, $y, $down, $length]);
                }
            }
        }
        sort($lines);
        sort($places);
        if ($lines !== $places) {
            return false;
        }

        // Follow the crossings from the first word. Every word must be reached.
        $reached = [0 => true];
        do {
            $before = count($reached);
            foreach ($users as $ids) {
                if (array_intersect_key(array_flip($ids), $reached)) {
                    $reached += array_fill_keys($ids, true);
                }
            }
        } while (count($reached) > $before);
        return count($reached) === count($words);
    }
}
