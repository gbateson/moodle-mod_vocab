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

namespace mod_vocab;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\letters::class)]
/**
 * Tests for the letters of words.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_vocab\letters
 */
final class letters_test extends \basic_testcase {
    /**
     * Words are split into letters, whatever their language. Other characters are not guessed.
     */
    public function test_letters(): void {
        $this->assertSame(['i', 'c', 'e', 'r', 'a', 'm'], letters::get_letters('Ice cream'));
        $this->assertSame(['c', 'a', 'f', 'é'], letters::get_letters("cafe\u{301}"));
        $this->assertSame(['ば', 'な'], letters::get_letters('ばなな'));
        $this->assertTrue(letters::can_spell("o'clock"));
        $this->assertFalse(letters::can_spell('食べる'));
        $this->assertFalse(letters::can_spell('24'));
        $this->assertFalse(letters::can_spell('a'));

        $this->assertSame(range('a', 'z'), letters::get_keyboard(['dog', 'ice cream']));
        $this->assertSame(array_merge(range('a', 'z'), ['é']), letters::get_keyboard(['café']));
        $keys = letters::get_keyboard(['ばなな']);
        $this->assertContains('あ', $keys);
        $this->assertContains('ば', $keys);
        $this->assertNotContains('a', $keys);
    }

    /**
     * The word is hidden in the clues, but other words that contain it are not.
     */
    public function test_hide_word(): void {
        $gap = letters::GAP;
        $this->assertSame("My $gap is kind.", letters::hide_word('My doctor is kind.', ['doctor']));
        $this->assertSame("$gap help people.", letters::hide_word('Doctors help people.', ['doctor']));
        $this->assertSame("We $gap, not gone.", letters::hide_word('We went, not gone.', ['go', 'went']));
        $this->assertSame("Start your $gap.", letters::hide_word('Start your art.', ['art', '']));
        $this->assertSame("私は{$gap}を食べる。", letters::hide_word('私はばななを食べる。', ['ばなな']));
    }
}
