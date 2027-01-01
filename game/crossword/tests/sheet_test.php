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

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_crossword\sheet::class)]
/**
 * Tests for the letters, hints and scores of a crossword.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_crossword\sheet
 */
final class sheet_test extends \basic_testcase {
    /**
     * Make a sheet for the crossword of grid_test::get_words(). The word instance ids are 1 to 4.
     *
     * @return sheet
     */
    protected function make_sheet(): sheet {
        $words = [];
        foreach (grid_test::get_words() as $i => $word) {
            $words[] = ['wordinstanceid' => $i + 1, 'hints' => 0] + $word;
        }
        return new sheet(['words' => $words]);
    }

    /**
     * Fill the grid with the right letters, except in some squares.
     *
     * @param sheet $sheet
     * @param string[] $wrong "x,y" => letter.
     */
    protected function fill(sheet $sheet, array $wrong = []): void {
        foreach ($wrong + $sheet->get_squares() as $square => $letter) {
            $sheet->set_letter($square, $letter);
        }
    }

    /**
     * Words that are right without hints score 1. Capital letters are accepted.
     */
    public function test_right(): void {
        $sheet = $this->make_sheet();
        $this->assertFalse($sheet->is_complete());
        $this->assertSame([1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 0.0], $sheet->get_scores());
        $this->fill($sheet, ['0,0' => 'T']);
        $this->assertTrue($sheet->is_complete());
        $this->assertFalse($sheet->correct());
        $this->assertSame([1 => 1.0, 2 => 1.0, 3 => 1.0, 4 => 1.0], $sheet->get_scores());
    }

    /**
     * The grid is only checked when it is full. Then wrong letters are removed, and right ones cannot be changed.
     */
    public function test_correct(): void {
        $sheet = $this->make_sheet();
        // One wrong letter in "tea", two in "cake", and one where "tiger" and "rice" cross.
        $wrong = ['0,1' => 'x', '2,3' => 'x', '3,3' => 'x', '4,0' => 'x'];
        $this->fill($sheet, $wrong);
        $sheet->set_letter('1,0', '');
        $this->assertFalse($sheet->correct());
        $this->assertSame('x', $sheet->get_letter('0,1'), 'The grid was not full.');

        $sheet->set_letter('1,0', 'i');
        $this->assertTrue($sheet->correct());
        foreach (array_keys($wrong) as $square) {
            $this->assertSame('', $sheet->get_letter($square));
            $this->assertFalse($sheet->is_fixed($square));
        }
        $this->assertSame([1, 1, 1, 1], array_column($sheet->get_words(), 'hints'), 'One for each word, not each letter.');
        $sheet->set_letter('1,0', 'x');
        $this->assertSame('i', $sheet->get_letter('1,0'));

        // Only the words that are wrong again cost more.
        $this->fill($sheet, ['0,1' => 'y']);
        $this->assertTrue($sheet->correct());
        $this->fill($sheet);
        $this->assertSame([1 => 0.9, 2 => 0.8, 3 => 0.9, 4 => 0.9], $sheet->get_scores());
    }

    /**
     * Filling the grid with guesses does not give a good score.
     */
    public function test_guessing(): void {
        $sheet = $this->make_sheet();
        foreach (range('a', 'z') as $guess) {
            foreach (array_keys($sheet->get_squares()) as $square) {
                $sheet->set_letter($square, $guess);
            }
            $sheet->correct();
        }
        $this->assertTrue($sheet->is_complete());
        $this->assertEquals([1 => 0, 2 => 0, 3 => 0, 4 => 0], $sheet->get_scores());
    }

    /**
     * A hint shows the chosen square, or else the first empty one. More than two hints for a word give it 0.
     */
    public function test_hints(): void {
        $sheet = $this->make_sheet();
        $sheet->set_letter('0,0', 't');
        $sheet->give_hint(0, '2,0');
        $this->assertSame('g', $sheet->get_letter('2,0'));
        $sheet->give_hint(0, '2,0');
        $this->assertSame('i', $sheet->get_letter('1,0'), 'The first empty square.');
        $this->assertSame([2, 0, 0, 0], array_column($sheet->get_words(), 'hints'));
        $this->fill($sheet);
        $this->assertSame([1 => 0.8, 2 => 1.0, 3 => 1.0, 4 => 1.0], $sheet->get_scores());
        // The square where "tiger" and "rice" cross only costs the word that was chosen.
        $sheet->give_hint(0, '4,0');
        $this->assertSame([1 => 0.0, 2 => 1.0, 3 => 1.0, 4 => 1.0], $sheet->get_scores());
        // When all five letters have been shown, there is nothing left to pay for.
        $sheet->give_hint(0, '0,0');
        $sheet->give_hint(0, '0,0');
        $sheet->give_hint(0, '0,0');
        $this->assertSame(5, $sheet->get_words()[0]['hints']);
    }

    /**
     * There are only letters in the squares of the crossword.
     */
    public function test_set_letter_invalid(): void {
        $sheet = $this->make_sheet();
        $sheet->set_letter('0,0', '<b>');
        $this->assertSame('b', $sheet->get_letter('0,0'));
        $sheet->set_letter('0,0', '7');
        $this->assertSame('', $sheet->get_letter('0,0'));
        $this->expectException(\invalid_parameter_exception::class);
        $sheet->set_letter('1,1', 'a');
    }
}
