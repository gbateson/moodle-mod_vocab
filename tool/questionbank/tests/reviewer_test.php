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

namespace vocabtool_questionbank;

use tool_aibridge\response;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabtool_questionbank\reviewer::class)]
/**
 * Tests for the AI review of questions. The AI's replies are made by the tests.
 *
 * @package    vocabtool_questionbank
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabtool_questionbank\reviewer
 */
final class reviewer_test extends \advanced_testcase {
    /** @var string[] the prompts that were sent. */
    protected $sent = [];

    /**
     * Load the question library.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Make a question from its GIFT code, or its Cloze code, and review it.
     *
     * @param string $code
     * @param array $replies the AI's replies, as arrays or strings.
     * @param string $qformat
     * @return array the result of the review.
     */
    protected function review(string $code, array $replies, string $qformat = 'gift'): array {
        global $CFG;
        require_once("$CFG->dirroot/question/format.php");
        require_once("$CFG->dirroot/question/format/$qformat/format.php");
        $classname = "qformat_$qformat";
        $format = new $classname();
        if ($qformat === 'gift') {
            $question = $format->readquestion(explode("\n", $code));
        } else {
            $questions = $format->readquestions([$code]);
            $question = reset($questions);
        }
        $course = $this->getDataGenerator()->create_course();
        $context = $this->getDataGenerator()->get_plugin_generator('mod_vocab')->get_question_context($course);
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
        $question->category = $category->id;
        $question->context = $context;
        $question->name = 'Test';
        if (is_string($question->questiontext)) {
            $question->questiontext = ['text' => $question->questiontext, 'format' => FORMAT_HTML];
        }
        $options = $question->options ?? null;
        $qtype = \question_bank::get_qtype($question->qtype);
        $question = $qtype->save_question($question, $question);
        if ($qformat === 'multianswer') {
            $question->context = $context;
            $question->options = $options;
            $qtype->save_question_options($question);
            \question_bank::notify_question_edited($question->id);
        }

        $this->sent = [];
        $sender = function (string $text) use (&$replies): response {
            $this->sent[] = $text;
            $reply = array_shift($replies);
            if ($reply === null) {
                return response::failure('noproviders');
            }
            return response::success(response::ROUTE_EXTERNAL, 0, '')
                ->set_content(is_string($reply) ? $reply : json_encode($reply));
        };
        $reviewer = new reviewer($sender, \context_system::instance(), (int) get_admin()->id);
        return $reviewer->review((int) $question->id);
    }

    /**
     * Make a reply about options.
     *
     * @param array $values id => bool.
     * @param string $list "options" or "feedback".
     * @return array
     */
    protected static function reply(array $values, string $list = 'options'): array {
        $name = ($list === 'options' ? 'plausible' : 'matches');
        $items = [];
        foreach ($values as $id => $value) {
            $items[] = ['id' => (string) $id, 'reason' => "Reason $id", $name => $value];
        }
        return [$list => $items];
    }

    /**
     * A good multiple-choice question passes. The AI is not told which answer is correct until it checks the feedback.
     */
    public function test_multichoice(): void {
        $code = "::Q::I can't _____ what to eat. [[IMAGE A menu.]] {\n=decide #Yes. <b>Well done</b>.\n~wish #No.\n~choose #No.\n}";
        // The options are in alphabetical order: choose, decide, wish.
        $result = $this->review($code, [
            self::reply(['1a' => false, '1b' => true, '1c' => false]),
            self::reply(['1a' => true, '1b' => true, '1c' => true], 'feedback'),
        ]);
        $this->assertSame(['status' => 'ok', 'problems' => [], 'error' => ''], $result);
        $this->assertCount(2, $this->sent);
        [$first, $second] = $this->sent;
        $this->assertStringContainsString("I can't _____ what to eat. [[IMAGE A menu.]]", $first);
        $this->assertStringContainsString("Options:\n[1a] choose\n[1b] decide\n[1c] wish", $first);
        $this->assertStringNotContainsString('Well done', $first);
        $this->assertStringNotContainsString('Marked as', $first);
        $this->assertStringNotContainsString('{{', $first . $second);
        $this->assertStringContainsString("[1b] Answer: decide\nMarked as: correct\nFeedback: Yes. Well done.", $second);
        $this->assertStringContainsString("[1c] Answer: wish\nMarked as: wrong\nFeedback: No.", $second);

        // Another plausible answer, a correct answer that is not plausible, and feedback that does not match.
        $result = $this->review($code, [
            self::reply(['1a' => true, '1b' => false, '1c' => false]),
            // The AI may add some text around the JSON.
            "Here is my review:\n" . json_encode(self::reply(['1a' => true, '1b' => true, '1c' => false], 'feedback')),
        ]);
        $this->assertSame('problems', $result['status']);
        $this->assertSame([
            ['type' => 'other', 'part' => '', 'answer' => 'choose', 'reason' => 'Reason 1a'],
            ['type' => 'key', 'part' => '', 'answer' => 'decide', 'reason' => 'Reason 1b'],
            ['type' => 'feedback', 'part' => '', 'answer' => 'wish', 'reason' => 'Reason 1c'],
        ], $result['problems']);
        $html = reviewer::format_results(json_encode([12 => $result]));
        $this->assertStringContainsString('12: Please check this question', $html);
        $this->assertStringContainsString('&quot;choose&quot; is also a plausible answer.', $html);
        $this->assertSame('', reviewer::format_results(''));
        $this->assertSame('', reviewer::format_results(null));
    }

    /**
     * If the question has several correct answers, all of them should be plausible.
     */
    public function test_several_correct_answers(): void {
        $code = "::Q::Which are fruits? {\n~%50%apple\n~%50%banana\n~%-100%car\n}";
        $result = $this->review($code, [self::reply(['1a' => true, '1b' => true, '1c' => false])]);
        $this->assertSame('ok', $result['status']);
        $this->assertCount(1, $this->sent, 'There is no feedback to check.');
    }

    /**
     * True/false questions.
     */
    public function test_truefalse(): void {
        $code = '::Q::A career is a kind of food.{FALSE#Oops.#Right!}';
        $result = $this->review($code, [
            self::reply(['1a' => true, '1b' => false]),
            self::reply(['1a' => true, '1b' => true], 'feedback'),
        ]);
        $this->assertSame('ok', $result['status'], $result['error']);
        $this->assertStringContainsString("[1a] False\n[1b] True", $this->sent[0]);
        $this->assertStringContainsString("Answer: False\nMarked as: correct\nFeedback: Right!", $this->sent[1]);
    }

    /**
     * In matching questions, each item should match only one answer.
     */
    public function test_match(): void {
        $code = "::Q::Match the words. {\n=car -> a vehicle\n=apple -> a fruit\n=chair -> furniture\n}";
        // The answers are: a fruit, a vehicle, furniture.
        $values = ['1a' => false, '1b' => true, '1c' => false, '2a' => true, '2b' => false, '2c' => false,
            '3a' => false, '3b' => false, '3c' => true];
        $this->assertSame('ok', $this->review($code, [self::reply($values)])['status']);
        $this->assertStringContainsString("Options for \"car\":\n[1a] a fruit\n[1b] a vehicle", $this->sent[0]);
        $result = $this->review($code, [self::reply(['1c' => true] + $values)]);
        $expected = ['type' => 'other', 'part' => '"car"', 'answer' => 'furniture', 'reason' => 'Reason 1c'];
        $this->assertSame([$expected], $result['problems']);
    }

    /**
     * When students type the answer, the AI's own answers should be accepted.
     */
    public function test_open_answers(): void {
        $code = "::Q::A place to borrow books is a _____. {\n=library #Yes.\n=%50%librar* #Check your spelling.\n}";
        $open = ['options' => [], 'open' => [['id' => '1', 'reason' => 'Why', 'answers' => ['Library']]]];
        $feedback = self::reply(['1.1' => true, '1.2' => true], 'feedback');
        $this->assertSame('ok', $this->review($code, [$open, $feedback])['status']);
        $this->assertStringContainsString('Open question [1]: students type their own answer.', $this->sent[0]);
        $this->assertStringNotContainsString('library', $this->sent[0]);

        $open['open'][0]['answers'] = ['library', 'school'];
        $this->assertSame(['other'], array_column($this->review($code, [$open, $feedback])['problems'], 'type'));
        $open['open'][0]['answers'] = ['school'];
        $this->assertSame(['key', 'other'], array_column($this->review($code, [$open, $feedback])['problems'], 'type'));

        $open['open'][0]['answers'] = ['7.05'];
        $this->assertSame('ok', $this->review('::Q::How many days are in a week? {#7:0.1}', [$open])['status']);
        $open['open'][0]['answers'] = ['8'];
        $this->assertSame('problems', $this->review('::Q::How many days are in a week? {#7:0.1}', [$open])['status']);
    }

    /**
     * Each gap of a Cloze question is reviewed.
     */
    public function test_multianswer(): void {
        $code = '<p>[[AUDIO A: Hello. I lost my bag.]]</p><p>What did she lose? {1:MCVS:=Her bag#Yes.~Her hat#No.}</p>' .
            '<p>She said: {1:SHORTANSWER:=Hello}</p>';
        $result = $this->review($code, [
            self::reply(['1a' => true, '1b' => true]) + ['open' => [['id' => 2, 'reason' => '', 'answers' => ['hello']]]],
            self::reply(['1a' => true, '1b' => true], 'feedback'),
        ], 'multianswer');
        $expected = ['type' => 'other', 'part' => 'gap 1', 'answer' => 'Her hat', 'reason' => 'Reason 1b'];
        $this->assertSame([$expected], $result['problems']);
        $expected = "[[AUDIO A: Hello. I lost my bag.]]\nWhat did she lose? [gap 1]\nShe said: [gap 2]";
        $this->assertStringContainsString($expected, $this->sent[0]);
        $this->assertStringContainsString("Options for gap 1:\n[1a] Her bag\n[1b] Her hat", $this->sent[0]);
        $this->assertStringContainsString('Open question [2] for gap 2', $this->sent[0]);
    }

    /**
     * Questions without a definite answer are not sent to the AI.
     */
    public function test_essay(): void {
        $this->assertSame('none', $this->review('::Q::Describe your town. {}', [])['status']);
        $this->assertSame([], $this->sent);
    }

    /**
     * If there is no reply, or it cannot be understood or leaves something out, the question is not reviewed.
     */
    public function test_bad_replies(): void {
        $code = "::Q::Text {\n=a\n~b\n}";
        $replies = [
            null,
            'Sorry, I cannot do that.',
            ['options' => 'none'],
            self::reply(['1a' => true]),
            self::reply(['1a' => 1, '1b' => 0]),
        ];
        foreach ($replies as $reply) {
            $result = $this->review($code, [$reply]);
            $this->assertSame('error', $result['status']);
            $this->assertNotSame('', $result['error']);
            $this->assertSame([], $result['problems']);
        }
    }
}
