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

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_builder\puzzle::class)]
/**
 * Tests for the words and sentences that students build.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_builder\puzzle
 */
final class puzzle_test extends \basic_testcase {
    /**
     * Words, and what is on their tiles.
     *
     * @return array[] word, tiles joined by "|", fixed parts joined by "|", whether students can build it
     */
    public static function word_provider(): array {
        return [
            'a word' => ['river', 'r|i|v|e|r', '', true],
            'an accent in two characters' => ["cafe\u{301}", 'c|a|f|é', '', true],
            'a hyphen and a space' => ['ice-cream van', 'i|c|e|c|r|e|a|m|v|a|n', '-| ', true],
            'a short word' => ['go', 'g|o', '', false],
            'only one letter' => ['aaa', 'a|a|a', '', false],
            'kana' => ['ともだち', 'と|も|だ|ち', '', true],
            'Chinese characters' => ['医者です', '医|者|で|す', '', false],
        ];
    }

    /**
     * Words are split into letters. Other characters are always shown.
     *
     * @dataProvider word_provider
     * @param string $word
     * @param string $tiles
     * @param string $fixed
     * @param bool $suitable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('word_provider')]
    public function test_from_word(string $word, string $tiles, string $fixed, bool $suitable): void {
        $this->check_puzzle(puzzle::from_word($word), $tiles, $fixed, $suitable);
    }

    /**
     * Sentences, and what is on their tiles.
     *
     * @return array[] sentence, tiles joined by "|", fixed parts joined by "|", whether students can build it
     */
    public static function sentence_provider(): array {
        return [
            'a sentence' => ['We saw the river.', 'We|saw|the|river', '.', true],
            'quotes and commas' => ['"Yes, the river is long!"', 'Yes,|the|river|is|long', '"|!"', true],
            'Spanish' => ['¿Está lejos el river?', 'Está|lejos|el|river', '¿|?', true],
            'an apostrophe' => ["It's my river now.", "It's|my|river|now", '.', true],
            'a dash' => ['The river - not the sea.', 'The|river|not|the|sea', '-|.', true],
            'a form of the word' => ['The rivers are long.', 'The|rivers|are|long', '.', true],
            'without the word' => ['We saw the sea.', 'We|saw|the|sea', '.', false],
            'too short' => ['A long river.', 'A|long|river', '.', false],
            'too long' => ['a b c d e f g h i j river', 'a|b|c|d|e|f|g|h|i|j|river', '', false],
            'without spaces' => ['この river は とても 長いです。', 'この|river|は|とても|長いです', '。', false],
        ];
    }

    /**
     * Sentences are split at spaces. Punctuation at the start and the end is always shown.
     *
     * @dataProvider sentence_provider
     * @param string $sentence
     * @param string $tiles
     * @param string $fixed
     * @param bool $suitable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sentence_provider')]
    public function test_from_sentence(string $sentence, string $tiles, string $fixed, bool $suitable): void {
        $puzzle = puzzle::from_sentence($sentence, ['river']);
        $this->check_puzzle($puzzle, $tiles, $fixed, $suitable);
        $text = implode('', array_map(fn($slot) => $slot['text'] . ($slot['space'] ? ' ' : ''), $puzzle->get_slots()));
        $this->assertSame($sentence, $text);
    }

    /**
     * Check a puzzle.
     *
     * @param puzzle $puzzle
     * @param string $tiles
     * @param string $fixed
     * @param bool $suitable
     */
    protected function check_puzzle(puzzle $puzzle, string $tiles, string $fixed, bool $suitable): void {
        $this->assertSame($tiles, implode('|', $puzzle->get_solution()));
        $others = array_filter($puzzle->get_slots(), fn($slot) => $slot['fixed']);
        $this->assertSame($fixed, implode('|', array_column($others, 'text')));
        $this->assertSame($suitable, $puzzle->is_suitable());
    }

    /**
     * The tiles are never in the right order, and are in the same order each time.
     */
    public function test_jumble(): void {
        $puzzle = puzzle::from_word('moo');
        for ($i = 0; $i < 50; $i++) {
            $tiles = $puzzle->jumble((string) $i);
            $this->assertNotSame(['m', 'o', 'o'], $tiles);
            $this->assertTrue($puzzle->has_tiles($tiles));
            $this->assertSame($tiles, $puzzle->jumble((string) $i));
        }
        // Few tiles are in the right place, and the order is not always the same.
        $solution = str_split('doctor');
        $jumbles = array_map(fn($i) => puzzle::from_word('doctor')->jumble((string) $i), range(1, 50));
        foreach ($jumbles as $tiles) {
            $this->assertLessThan(3, count(array_intersect_assoc($tiles, $solution)));
        }
        $this->assertGreaterThan(10, count(array_unique(array_map('implode', $jumbles))));
        $this->assertFalse($puzzle->has_tiles(['m', 'm', 'o']));
        $this->assertFalse($puzzle->has_tiles(['m', 'o']));
        // Numbers are compared as text.
        $puzzle = puzzle::from_sentence('The river is 10 km long.', ['river']);
        $this->assertFalse($puzzle->has_tiles(['The', 'river', 'is', '1e1', 'km', 'long']));
    }

    /**
     * Tiles with the same text can be used for each other, and fixed slots need no tile.
     */
    public function test_check(): void {
        $puzzle = puzzle::from_word('co-op');
        $this->assertSame([true, true, false, true, true], $puzzle->check(['c', 'o', 'o', 'p']));
        $this->assertSame([false, true, false, true, false], $puzzle->check(['p', 'o', 'o', 'c']));
        $this->assertSame([false, false, false, false, false], $puzzle->check([]));
    }
}
