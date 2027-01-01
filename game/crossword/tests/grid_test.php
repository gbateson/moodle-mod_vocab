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

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\grid::class)]
/**
 * Tests for the grid of a crossword.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_crossword\grid
 */
final class grid_test extends \basic_testcase {
    /**
     * Make a crossword:
     *
     *     tiger
     *     e...i
     *     a...c
     *     .cake
     *
     * @return array "cake" crosses "rice" at its last letter.
     */
    public static function get_words(): array {
        return [
            ['word' => 'tiger', 'x' => 0, 'y' => 0, 'down' => 0],
            ['word' => 'Tea', 'x' => 0, 'y' => 0, 'down' => 1],
            ['word' => 'rice', 'x' => 4, 'y' => 0, 'down' => 1],
            ['word' => 'cake', 'x' => 1, 'y' => 3, 'down' => 0],
        ];
    }

    /**
     * Check changes to the crossword.
     *
     * @dataProvider changes_provider
     * @param array $changes word index => changes, or null to remove the word.
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('changes_provider')]
    public function test_is_valid(array $changes, bool $expected): void {
        $words = self::get_words();
        foreach ($changes as $i => $change) {
            if ($change === null) {
                unset($words[$i]);
            } else {
                $words[$i] = $change + ($words[$i] ?? []);
            }
        }
        $this->assertSame($expected, grid::is_valid($words));
    }

    /**
     * Changes to the crossword, and whether it is still a crossword.
     *
     * @return array
     */
    public static function changes_provider(): array {
        return [
            'none' => [[], true],
            'fewer than four words' => [[1 => null], false],
            'different letters in a square' => [[2 => ['word' => 'nice']], false],
            'outside, on the left' => [[3 => ['x' => -1]], false],
            'outside, on the right' => [[3 => ['x' => 8, 'y' => 6]], false],
            'too low' => [[2 => ['y' => 10]], false],
            'not connected' => [[3 => ['x' => 0, 'y' => 6]], false],
            'touches without crossing' => [[1 => ['word' => 'team']], false],
            'runs into another word' => [[4 => ['word' => 'gas', 'x' => 2, 'y' => 0, 'down' => 1]], false],
            'side by side' => [[3 => ['x' => 0, 'y' => 1]], false],
            'end to end' => [[4 => ['word' => 'sun', 'x' => 5, 'y' => 0, 'down' => 0]], false],
            'the same word twice' => [[4 => ['word' => 'tea', 'x' => 2, 'y' => 2, 'down' => 1]], false],
            'one word in the same squares as part of another' => [[4 => ['word' => 'tig', 'x' => 0, 'y' => 0, 'down' => 0]], false],
            'a fifth word' => [[4 => ['word' => 'kit', 'x' => 3, 'y' => 3, 'down' => 1]], true],
        ];
    }

    /**
     * Spaces, hyphens, apostrophes and capital letters are not in the squares.
     */
    public function test_letters(): void {
        $this->assertSame(['i', 'c', 'e', 'c', 'r', 'e', 'a', 'm'], grid::get_letters('Ice cream'));
        $this->assertSame('3, 5', grid::get_lengths('Ice cream'));
        $this->assertSame('4, 2', grid::get_lengths('make-up'));
        $this->assertSame('6', grid::get_lengths('o\'clock'));
        $this->assertSame('4', grid::get_lengths('café'));
    }

    /**
     * Words that are too short, too long, or not spelled with letters, cannot be in a crossword.
     */
    public function test_get_problem(): void {
        $this->assertSame('', grid::get_problem('cat'));
        $this->assertSame('', grid::get_problem('o\'clock'));
        $this->assertSame('', grid::get_problem('conversation'));
        $this->assertSame('short', grid::get_problem('go'));
        $this->assertSame('long', grid::get_problem('international'));
        $this->assertSame('spelling', grid::get_problem('医者'));
        $this->assertSame('spelling', grid::get_problem('食べ物屋さん'));
    }
}
