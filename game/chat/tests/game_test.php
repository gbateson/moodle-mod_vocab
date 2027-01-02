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

namespace vocabgame_chat;

use mod_vocab\dictionary;
use mod_vocab\progress;
use tool_aibridge\policy;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_chat\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_chat\external\talk::class)]
/**
 * Tests for the "Chat" game.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_chat\game
 * @covers     \vocabgame_chat\external\talk
 */
final class game_test extends \advanced_testcase {
    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /** The AI's first message. */
    const OPENING = ['situation' => 'You are ill.', 'character' => 'Nurse', 'message' => 'Hello! What is wrong?'];

    /**
     * Make a game with two words.
     *
     * @param array $config the settings of the game.
     * @param bool $hasprovider
     * @return game
     */
    protected function make_game(array $config = [], bool $hasprovider = true): game {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        if ($hasprovider) {
            $generator->get_plugin_generator('tool_aibridge')->create_provider();
        }
        set_config('coreroute', \tool_aibridge\core_bridge::ROUTE_NEVER, 'tool_aibridge');
        set_config('requirepolicy', 0, 'tool_aibridge');
        policy::reset();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja']);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($vocab->id, ['go', 'doctor']);
        $senses = [
            ['word' => 'go', 'gloss' => '行く', 'definition' => 'To move.', 'sample' => 'We went home.', 'form' => 'went'],
            ['word' => 'doctor', 'gloss' => '医者', 'definition' => 'A person who helps sick people.',
                'sample' => 'My mother is a doctor.', 'form' => 'doctor'],
        ];
        foreach ($senses as $sense) {
            $vocabgenerator->create_dictionary_sense($sense + ['pos' => 'NOUN', 'meaning' => 'main']);
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($vocab->id, [progress::STAGE_PRODUCE => [1, 1]]);
        $id = progress::add_game_instance($vocab->id, 'chat', progress::STAGE_PRODUCE, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Set what the AI will reply.
     *
     * @param array ...$replies
     */
    protected function mock_replies(array ...$replies): void {
        // The last one is used first.
        foreach (array_reverse($replies) as $reply) {
            \curl::mock_response(json_encode(['choices' => [['message' => ['content' => json_encode($reply)]]]]));
        }
    }

    /**
     * Call the web service function, as the student.
     *
     * @param \stdClass $attempt
     * @param int $step
     * @param string $action
     * @param string $text
     * @param bool $spoken
     * @return array the state.
     */
    protected function talk(
        \stdClass $attempt,
        int $step,
        string $action,
        string $text = '',
        bool $spoken = false
    ): array {
        $this->setUser($this->userid);
        return \core_external\external_api::clean_returnvalue(
            external\talk::execute_returns(),
            external\talk::execute((int) $attempt->id, $step, $action, $text, $spoken)
        );
    }

    /**
     * Get the audio of a message, as the student.
     *
     * @param \stdClass $attempt
     * @param int $number
     * @return array
     */
    protected function speak(\stdClass $attempt, int $number): array {
        $this->setUser($this->userid);
        return \core_external\external_api::clean_returnvalue(
            external\voice::execute_returns(),
            external\voice::execute((int) $attempt->id, $number)
        );
    }

    /**
     * A whole conversation. Words that were not used are not scored, and come back later.
     */
    public function test_chat(): void {
        global $DB, $OUTPUT;
        $game = $this->make_game(['turns' => 2]);
        $attempt = $game->get_round($this->userid);
        $html = $OUTPUT->render_from_template('vocabgame_chat/chat', $game->export_round($attempt) + ['regionid' => 'test']);
        $this->assertStringContainsString('医者', $html);
        $this->assertStringContainsString('data-action="start"', $html);

        $this->mock_replies(self::OPENING);
        $state = $this->talk($attempt, 0, 'start');
        $this->assertSame([1, 'open', 'Nurse', 2, false, false], [
            $state['step'], $state['phase'], $state['character'], $state['turnsleft'], $state['canfinish'], $state['waiting'],
        ]);

        // Nothing is asked for an empty message, or if the page is not up to date.
        $this->assertSame($state, $this->talk($attempt, 1, 'say', ' '));
        $this->assertSame($state, $this->talk($attempt, 0, 'say', 'Hello'));
        $this->assertSame($state, $this->talk($attempt, 1, 'finish'));

        $this->mock_replies(['message' => 'Where?', 'used' => []]);
        $state = $this->talk($attempt, 1, 'say', "I <b>went</b> out.\x07");
        $this->assertSame([3, 1, true, ['go']], [$state['step'], $state['turnsleft'], $state['canfinish'], $state['used']]);
        $this->assertSame(['student', 'I <b>went</b> out.'], array_values($state['messages'][1]));

        // After the last message, the results come.
        $this->mock_replies(['message' => 'Bye!', 'tips' => ['Write <i>more</i>.'], 'words' => [
            ['word' => 'go', 'form' => 'went', 'verdict' => 'right', 'comment' => 'Good!'],
            ['word' => 'doctor', 'form' => '', 'verdict' => 'unused', 'comment' => ''],
        ]]);
        $state = $this->talk($attempt, 3, 'say', 'To the park.');
        $this->assertSame(['done', 0, false, false], [
            $state['phase'], $state['turnsleft'], $state['canfinish'], $state['waiting'],
        ]);
        $this->assertSame('Bye!', end($state['messages'])['text']);
        $this->assertStringContainsString('Good!', $state['results']);
        $this->assertStringContainsString('Write &lt;i&gt;more&lt;/i&gt;.', $state['results']);

        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attempt->id]);
        $this->assertEquals([progress::ATTEMPT_FINISHED, 100], [$attempt->status, $attempt->score]);
        $this->assertSame([$this->ids['go']], array_map('intval', array_values(progress::get_attempt_words($attempt->id))));
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['go']]['produce']->timecompleted);
        $this->assertEmpty($records[$this->ids['doctor']]['produce']->timecompleted ?? 0);

        // A late request shows the results again, and the report has the conversation.
        $this->assertSame($state['results'], $this->talk($attempt, 3, 'retry')['results']);
        $report = $game->render_attempt($attempt);
        $this->assertStringContainsString('I &lt;b&gt;went&lt;/b&gt; out.', $report);
        $this->assertStringContainsString('Good!', $report);
        $this->assertSame('To the park.', game::export_personal_data($attempt)['messages'][3]['text']);

        $next = $game->get_round($this->userid);
        $this->assertNotEquals($attempt->id, $next->id);
        $this->assertSame([$this->ids['doctor']], array_map('intval', array_values(progress::get_attempt_words($next->id))));
    }

    /**
     * If no word was used, the conversation is finished with no scores.
     */
    public function test_nothing_used(): void {
        global $DB;
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->mock_replies(self::OPENING, ['message' => 'Yes?'], ['message' => 'Bye!', 'words' => []]);
        $this->talk($attempt, 0, 'start');
        $this->talk($attempt, 1, 'say', 'Hello');
        $state = $this->talk($attempt, 3, 'finish');
        $this->assertSame('done', $state['phase']);
        $this->assertEquals(progress::ATTEMPT_FINISHED, $DB->get_field('vocab_game_attempts', 'status', ['id' => $attempt->id]));
        $this->assertEmpty(progress::get_attempt_words($attempt->id));
        $this->assertSame(0, $DB->count_records('vocab_word_attempts'));
        $this->assertCount(2, progress::get_attempt_words($game->get_round($this->userid)->id));
    }

    /**
     * If the AI does not answer, the message is kept, and the student can try again.
     */
    public function test_errors(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->mock_replies(['sorry' => 1], ['sorry' => 1]);
        $state = $this->talk($attempt, 0, 'start');
        $this->assertSame(['new', 0], [$state['phase'], $state['step']]);
        $this->assertSame(get_string('errornoanswer', 'vocabgame_chat'), $state['error']);

        $this->mock_replies(self::OPENING, ['sorry' => 1], ['sorry' => 1]);
        $this->assertSame('', $this->talk($attempt, 0, 'retry')['error']);
        $state = $this->talk($attempt, 1, 'say', 'I am ill.');
        $this->assertSame([2, true], [$state['step'], $state['waiting']]);
        $this->assertNotSame('', $state['error']);
        // No other message can be sent now.
        $this->assertCount(2, $this->talk($attempt, 2, 'say', 'Hello?')['messages']);
        $this->mock_replies(['message' => 'Oh no!']);
        $state = $this->talk($attempt, 2, 'retry');
        $this->assertSame(['Oh no!', false, ''], [end($state['messages'])['text'], $state['waiting'], $state['error']]);
    }

    /**
     * In a spoken conversation, a speech provider speaks the AI's messages, always with the same voice.
     */
    public function test_spoken(): void {
        global $DB;
        $game = $this->make_game();
        $speech = $this->getDataGenerator()->get_plugin_generator('tool_aibridge')
            ->create_provider(['capability' => \tool_aibridge\provider::CAPABILITY_SPEECH]);
        $attempt = $game->get_round($this->userid);
        $this->mock_replies(self::OPENING + ['voice' => 'male']);
        $state = $this->talk($attempt, 0, 'start', '', true);
        $this->assertSame([true, false, true], [$state['spoken'], $state['hastext'], $state['hasvoice']]);

        $sound = 'ID3' . str_repeat("\0", 50);
        \curl::mock_response($sound);
        $result = $this->speak($attempt, 0);
        $this->assertSame(['audio/mpeg', $sound], [$result['mimetype'], base64_decode($result['audio'])]);
        // It is kept, so this needs no other request.
        $count = $DB->count_records('tool_aibridge_log');
        $this->assertSame($result, $this->speak($attempt, 0));
        $this->assertSame($count, $DB->count_records('tool_aibridge_log'));

        // Only the AI's messages are spoken.
        $this->mock_replies(['message' => 'Where?']);
        $this->talk($attempt, 1, 'say', 'I went out.');
        foreach ([1, 99, -1] as $number) {
            $this->assertSame('', $this->speak($attempt, $number)['audio']);
        }
        // If the provider does not answer, the browser speaks.
        \curl::mock_response('{"error": {"message": "Busy"}}');
        $this->assertSame(['mimetype' => '', 'audio' => ''], $this->speak($attempt, 2));

        $voice = new voice(\context_module::instance($game->get_url()->param('id')), $this->userid, $speech->get_id());
        $voices = $speech->get_voices();
        $this->assertSame('male', $voices[$voice->choose('male', 5)]['gender']);
        $this->assertSame($voice->choose('male', 5), $voice->choose('male', 5));
        $this->assertNotSame($voice->choose('female', 5), $voice->choose('female', 6));
    }

    /**
     * The teacher decides whether students can speak. Typed conversations have no audio.
     */
    public function test_modes(): void {
        $game = $this->make_game(['mode' => game::MODE_TYPED]);
        $attempt = $game->get_round($this->userid);
        $this->assertFalse($game->export_round($attempt)['canchoose']);
        $this->mock_replies(self::OPENING);
        $state = $this->talk($attempt, 0, 'start', '', true);
        $this->assertSame([false, true, false], [$state['spoken'], $state['hastext'], $state['hasvoice']]);
        $this->assertSame('', $this->speak($attempt, 0)['audio']);

        // There is no speech provider, so the browser speaks.
        $game = $this->make_game(['mode' => game::MODE_SPOKEN, 'hidetext' => 0, 'voice' => 99999]);
        $this->assertContains(get_string('problemvoice', 'vocabgame_chat'), $game->get_problems());
        $attempt = $game->get_round($this->userid);
        $this->mock_replies(self::OPENING);
        $state = $this->talk($attempt, 0, 'start');
        $this->assertSame([true, true, false], [$state['spoken'], $state['hastext'], $state['hasvoice']]);
        $this->assertSame('', $this->speak($attempt, 0)['audio']);
    }

    /**
     * Nothing is sent before the student accepts the policy.
     */
    public function test_policy(): void {
        $game = $this->make_game();
        set_config('requirepolicy', 1, 'tool_aibridge');
        policy::reset();
        $attempt = $game->get_round($this->userid);
        $this->assertNotEmpty($game->export_round($attempt)['policy']['text']);
        $state = $this->talk($attempt, 0, 'start');
        $this->assertSame(['new', true, ''], [$state['phase'], $state['needspolicy'], $state['error']]);
        $this->mock_replies(self::OPENING);
        $state = $this->talk($attempt, 0, 'accept');
        $this->assertSame(['open', false], [$state['phase'], $state['needspolicy']]);
        $this->assertNull($game->export_round($attempt)['policy']);
    }

    /**
     * Students cannot use the conversations of others.
     */
    public function test_other_students(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $course = get_course($game->get_progress()->get_vocab()->course);
        $this->userid = (int) $this->getDataGenerator()->create_and_enrol($course)->id;
        $this->expectException(\dml_missing_record_exception::class);
        $this->talk($attempt, 0, 'start');
    }

    /**
     * Teachers are told if students have no AI.
     */
    public function test_problems(): void {
        $none = get_string('problemnoproviders', 'vocabgame_chat');
        $this->assertContains($none, $this->make_game([], false)->get_problems());
        $this->assertNotContains($none, $this->make_game()->get_problems());
        $this->assertContains(
            get_string('problemprovider', 'vocabgame_chat'),
            $this->make_game(['provider' => 99999])->get_problems()
        );

        // A provider that always sends a file cannot be used.
        $provider = $this->getDataGenerator()->get_plugin_generator('tool_aibridge')->create_provider([
            'capability' => \tool_aibridge\provider::CAPABILITY_MULTIMODAL,
            'requesttemplate' => '{"text": "{{PROMPT}}", "data": "{{FILE_BASE64}}"}',
        ]);
        $this->assertContains(
            get_string('problemprovider', 'vocabgame_chat'),
            $this->make_game(['provider' => $provider->get_id()])->get_problems()
        );
    }

    /**
     * The settings are checked.
     */
    public function test_settings(): void {
        $settings = game::get_settings((object) [
            'wordcount' => '0', 'turns' => '99', 'situations' => " A cafe \n", 'feedbacklang' => 'other', 'provider' => '3',
            'mode' => 'other', 'voice' => '4', 'hidetext' => '0',
        ], '');
        $this->assertSame(['choice', 4, 0], [$settings['mode'], $settings['voice'], $settings['hidetext']]);
        $this->assertSame(
            ['turns' => 10, 'wordcount' => 1, 'situations' => 'A cafe', 'feedbacklang' => 'glosslang', 'provider' => 3],
            array_intersect_key($settings, array_flip(['wordcount', 'turns', 'situations', 'feedbacklang', 'provider']))
        );
        $this->assertSame([progress::STAGE_PRODUCE], game::get_supported_stages());
    }
}
