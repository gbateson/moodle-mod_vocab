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

namespace vocabgame_say;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_say\sentence::class)]
/**
 * Tests for comparing what students say with a sentence.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_say\sentence
 */
final class sentence_test extends \basic_testcase {
    /**
     * Sentences, replies, and how much of them is the same.
     *
     * @return array[] sentence, target word, reply, percentage, whether the target word was heard, language
     */
    public static function compare_provider(): array {
        return [
            'the same' => ['My mother is a doctor.', 'doctor', 'my mother is a doctor', 100, true],
            'one word missing' => ['I have a plan for my birthday.', 'plan', 'I have plan for my birthday', 85, true],
            'the target word missing' => ['My mother is a doctor.', 'doctor', 'my mother is a teacher', 80, false],
            'extra words' => ['I have a plan.', 'plan', 'I do not have a plan', 66, true],
            'another order' => ['I have a plan.', 'plan', 'a plan I have', 50, true],
            'nothing' => ['I have a plan.', 'plan', '', 0, false],
            'short forms' => ["I'm sure she's a doctor.", 'doctor', 'I am sure she is a doctor', 100, true],
            'long forms' => ['I am sure she has been there.', 'sure', "I’m sure she's been there", 100, true],
            'not' => ["I can't go and won't try.", 'go', 'I cannot go and will not try', 100, true],
            'would' => ["I'd like some tea.", 'tea', 'I would like some tea', 100, true],
            'a name with an apostrophe' => ["Meet me at 5 o'clock.", 'meet', 'meet me at five oclock', 100, true],
            'numbers' => ['She is twenty-five years old.', 'old', 'she is 25 years old', 100, true],
            'numbers in two words' => ['I have thirty two books.', 'book', 'I have 32 books', 100, false],
            'spelling' => ['My favourite colour at the theatre.', 'colour', 'my favorite color at the theater', 100, true],
            'a hyphen' => ['I want an ice-cream now.', 'ice cream', 'I want an ice cream now', 100, true],
            'the target word twice' => ['The plan is a good plan.', 'plan', 'is a good plan', 66, true],
            'Japanese' => ['私の母は医者です。', '医者', '私の母は医者です', 100, true, 'ja'],
            'Japanese, one character wrong' => ['私の母は医者です。', '医者', '私の父は医者です', 87, true, 'ja'],
            'French' => ["J'ai un bon livre.", 'livre', 'j’ai un bon livre', 100, true, 'fr'],
        ];
    }

    /**
     * Ways to write the same words do not matter, but the words and their order do.
     *
     * @dataProvider compare_provider
     * @param string $text
     * @param string $word
     * @param string $reply
     * @param int $percent
     * @param bool $target
     * @param string $lang
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('compare_provider')]
    public function test_compare(
        string $text,
        string $word,
        string $reply,
        int $percent,
        bool $target,
        string $lang = 'en'
    ): void {
        $result = (new sentence($text, [$word], $lang))->compare($reply);
        $this->assertSame([$percent, $target], [$result->percent, $result->target]);
    }

    /**
     * The words that were heard are shown, with their punctuation.
     */
    public function test_parts(): void {
        $sentence = new sentence("She's twenty five, isn't she?", ['twenty five'], 'en');
        $parts = $sentence->get_parts();
        $this->assertSame(["She's", 'twenty', 'five,', "isn't", 'she?'], array_column($parts, 'text'));
        $this->assertSame([false, true, true, false, false], array_column($parts, 'target'));
        $this->assertSame([true, true, true, true, false], array_column($parts, 'space'));
        $this->assertSame([0, 1, 2, 4], $sentence->compare('she is 25 is she')->parts, 'Only a half of "is not" was heard.');
        $parts = (new sentence('The plan is a good plan.', ['plan'], 'en'))->get_parts();
        $this->assertSame([false, true, false, false, false, true], array_column($parts, 'target'));
        $this->assertTrue($sentence->is_empty_reply(' ?! '));
        $this->assertFalse($sentence->is_empty_reply('a'));
    }

    /**
     * Sentences must have the word, and not be too short or too long.
     */
    public function test_is_suitable(): void {
        $this->assertTrue((new sentence('We went home.', ['went', 'go'], 'en'))->is_suitable());
        $this->assertTrue((new sentence('We go home.', ['', 'go'], 'en'))->is_suitable());
        $this->assertFalse((new sentence('We went home.', ['go'], 'en'))->is_suitable());
        $this->assertFalse((new sentence('Go home - !', ['go'], 'en'))->is_suitable());
        $this->assertTrue((new sentence(str_repeat('very ', 11) . 'good', ['good'], 'en'))->is_suitable());
        $this->assertFalse((new sentence(str_repeat('very ', 12) . 'good', ['good'], 'en'))->is_suitable());
        $this->assertTrue((new sentence('私の母は医者です。', ['医者'], 'ja'))->is_suitable());
        $this->assertFalse((new sentence('医者だ。', ['医者'], 'ja'))->is_suitable());
    }
}
