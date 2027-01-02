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

namespace vocabgame_talk;

use mod_vocab\dictionary;
use mod_vocab\progress;
use tool_aibridge\live\conversation as live;
use tool_aibridge\live\service;
use tool_aibridge\policy;
use vocabgame_talk\fixtures\openai;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_talk\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_talk\external\act::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_talk\external\open::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_talk\external\wrap_up::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_talk\external\finish::class)]
/**
 * Tests for the "Talk" game.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_talk\game
 * @covers     \vocabgame_talk\external\act
 * @covers     \vocabgame_talk\external\open
 * @covers     \vocabgame_talk\external\wrap_up
 * @covers     \vocabgame_talk\external\finish
 */
final class game_test extends \advanced_testcase {
    /** The AI's plan. */
    const PLAN = ['situation' => 'You are ill.', 'scene' => 'You are a nurse.', 'character' => 'Nurse', 'voice' => 'male'];

    /** What was said. */
    const MESSAGES = [
        ['from' => 'ai', 'text' => 'Hello! What did you do?'],
        ['from' => 'student', 'text' => " Um, I went\nhome. <b>Yes</b> "],
        ['from' => 'ai', 'text' => 'I see.'],
    ];

    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Use the pretend service.
     */
    protected function setUp(): void {
        require_once(__DIR__ . '/fixtures/openai.php');
        parent::setUp();
        service::register('api.openai.com', openai::class);
        openai::$calls = [];
    }

    /**
     * Use the real service again.
     */
    protected function tearDown(): void {
        service::register('api.openai.com', \tool_aibridge\live\openai::class);
        parent::tearDown();
    }

    /**
     * Make a game with two words.
     *
     * @param array $config the settings of the game.
     * @param string[] $presets the providers.
     * @return game
     */
    protected function make_game(array $config = [], array $presets = ['openai', 'openailive']): game {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        foreach ($presets as $preset) {
            $generator->get_plugin_generator('tool_aibridge')->create_provider(['preset' => $preset]);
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
        progress::save_stages($vocab->id, [progress::STAGE_PRODUCE => [1, 2]]);
        $id = progress::add_game_instance($vocab->id, 'talk', progress::STAGE_PRODUCE, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Set what the AI that reads text will reply to the next request.
     *
     * @param array $reply
     */
    protected function mock_reply(array $reply): void {
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => json_encode($reply)]]]]));
    }

    /**
     * Get the AI's assessment.
     *
     * @param string[] $verdicts word => verdict.
     * @param int $grammar the score.
     * @return array
     */
    protected static function get_assessment(array $verdicts, int $grammar = 60): array {
        $words = [];
        foreach ($verdicts as $word => $verdict) {
            $form = ($word === 'go') ? 'went' : $word;
            $words[] = ['word' => $word, 'form' => $form, 'verdict' => $verdict, 'comment' => "About $word"];
        }
        return [
            'words' => $words,
            'grammar' => ['score' => $grammar, 'comment' => 'Good <i>grammar</i>.'],
            'conversation' => ['score' => 70, 'comment' => 'Ask more.'],
            'good' => 'You spoke clearly.',
            'better' => [['said' => 'I went home', 'better' => 'I went back home.']],
            'missed' => [['word' => 'doctor', 'question' => 'Who helped you?']],
        ];
    }

    /**
     * Call one of the web service functions, as the student.
     *
     * @param string $name act, open, wrap_up or finish.
     * @param mixed ...$args
     * @return mixed
     */
    protected function call(string $name, ...$args) {
        $this->setUser($this->userid);
        $class = "\\vocabgame_talk\\external\\$name";
        return \core_external\external_api::clean_returnvalue($class::execute_returns(), $class::execute(...$args));
    }

    /**
     * Open a conversation that has lasted for some time.
     *
     * @param int $attemptid
     * @param int $seconds
     * @return array the result of the web service function.
     */
    protected function open(int $attemptid, int $seconds = 0): array {
        global $DB;
        \curl::mock_response(json_encode(['session' => ['id' => 'live_1'], 'transport' => ['sdp' => 'the answer']]));
        $result = $this->call('open', $attemptid, "v=0\r\n");
        $DB->set_field(live::TABLE, 'timestarted', time() - $seconds, ['status' => live::STATUS_OPEN]);
        return $result;
    }

    /**
     * Have a whole conversation.
     *
     * @param \stdClass $attempt
     * @param array $assessment see get_assessment().
     * @return array the state at the end.
     */
    protected function talk(\stdClass $attempt, array $assessment): array {
        $this->open((int) $attempt->id, 60);
        $state = $this->call('finish', (int) $attempt->id, self::MESSAGES, [2.5]);
        $this->mock_reply($assessment);
        return $this->call('act', (int) $attempt->id, $state['step'], 'assess');
    }

    /**
     * A whole conversation. Words that were not used are not scored, and come back later.
     */
    public function test_talk(): void {
        global $DB, $OUTPUT;
        $game = $this->make_game();
        set_config('logprompts', 1, 'tool_aibridge');
        $attempt = $game->get_round($this->userid);
        $html = $OUTPUT->render_from_template('vocabgame_talk/talk', $game->export_round($attempt) + ['regionid' => 'test']);
        $this->assertStringContainsString('医者', $html);
        $this->assertStringContainsString('data-action="prepare"', $html);
        $this->assertStringContainsString('data-service="openai"', $html);

        // The student cannot talk before there is a situation.
        $this->assertNotSame('', $this->call('open', $attempt->id, 'v=0')['error']);
        $this->mock_reply(self::PLAN);
        $state = $this->call('act', $attempt->id, 0, 'prepare');
        $this->assertSame([1, 'ready', 'Nurse', 600, true], [
            $state['step'], $state['phase'], $state['character'], $state['secondsleft'], $state['canstart'],
        ]);

        $this->assertSame(['answer' => 'the answer', 'seconds' => 180, 'error' => ''], $this->open($attempt->id, 65));
        $prompt = $DB->get_field('tool_aibridge_log', 'prompt', ['purpose' => 'talk']);
        $this->assertStringContainsString('You are a nurse.', $prompt);
        $this->assertStringContainsString('"doctor" ("A person who helps sick people.")', $prompt);
        $this->assertTrue($this->call('wrap_up', $attempt->id));

        $state = $this->call('finish', $attempt->id, self::MESSAGES, [2.5, -1]);
        $this->assertSame(['instruct live_1', 'close live_1'], openai::$calls);
        $this->assertSame(['finishing', ['go'], 2], [$state['phase'], $state['used'], $state['step']]);
        $this->assertSame('Um, I went home. <b>Yes</b>', $state['messages'][1]['text']);
        $this->assertEqualsWithDelta(535, $state['secondsleft'], 2);
        // It only ends once, e.g. if the page is closed then.
        $this->assertSame($state, $this->call('finish', $attempt->id, [], []));

        $this->mock_reply(self::get_assessment(['go' => 'right', 'doctor' => 'unused']));
        $state = $this->call('act', $attempt->id, 2, 'assess');
        $this->assertSame('done', $state['phase']);
        foreach (['Good &lt;i&gt;grammar&lt;/i&gt;.', 'I went back home.', 'Who helped you?', 'About go'] as $text) {
            $this->assertStringContainsString($text, $state['results']);
        }

        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attempt->id]);
        $this->assertEquals([progress::ATTEMPT_FINISHED, 100], [$attempt->status, $attempt->score]);
        $this->assertSame([$this->ids['go']], array_map('intval', array_values(progress::get_attempt_words($attempt->id))));
        $this->assertSame(
            ['vocabulary' => 50, 'grammar' => 60, 'conversation' => 70],
            array_diff_key((new conversation($attempt))->get('scores'), ['flow' => 0])
        );
        $report = $game->render_attempt($attempt);
        $this->assertStringContainsString('Um, I went home. &lt;b&gt;Yes&lt;/b&gt;', $report);
        $this->assertStringContainsString('I went back home.', $report);
        $this->assertSame('You are ill.', game::export_personal_data($attempt)['situation']);
    }

    /**
     * When students try again, they have the same words and situation, and the best result for each word counts.
     */
    public function test_again(): void {
        global $DB;
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->mock_reply(self::PLAN);
        $this->call('act', $attempt->id, 0, 'prepare');
        $this->assertFalse($this->call('act', $attempt->id, 1, 'again')['reload']);
        $state = $this->talk($attempt, self::get_assessment(['go' => 'nearly']));
        $this->assertStringNotContainsString(get_string('bestcounts', 'vocabgame_talk'), $state['results']);

        $tryagain = function (\stdClass $attempt, int $step, array $assessment) use ($game): array {
            $this->assertTrue($this->call('act', $attempt->id, $step, 'again')['reload']);
            $next = $game->get_round($this->userid);
            $this->assertNotEquals($attempt->id, $next->id);
            $this->assertCount(2, progress::get_attempt_words($next->id));
            $round = $game->export_round($next);
            $this->assertSame('You spoke clearly.', $round['previous']['good']);
            $this->assertSame('You are ill.', json_decode($round['state'])->situation);
            return [$next, $this->talk($next, $assessment)];
        };
        $getscores = fn() => array_map('intval', array_values($DB->get_records_menu('vocab_word_attempts', [], 'id', 'id, score')));

        // A better result counts.
        [$attempt, $state] = $tryagain($attempt, $state['step'], self::get_assessment(['go' => 'right'], 75));
        $this->assertSame([50, 100], $getscores());
        $this->assertStringContainsString(get_string('bestcounts', 'vocabgame_talk'), $state['results']);
        $this->assertMatchesRegularExpression('/vocabgame-talk-old">60 .*<\/span> 75</', $state['results']);

        // The same result does not count twice, and a worse one does not count.
        [$attempt, $state] = $tryagain($attempt, $state['step'], self::get_assessment(['go' => 'right']));
        $this->assertSame([50, 100], $getscores());
        $this->assertEquals(100, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
        [$attempt, $state] = $tryagain($attempt, $state['step'], self::get_assessment(['go' => 'wrong']));
        $this->assertSame([50, 100], $getscores());
        $this->assertEquals(0, $DB->get_field('vocab_game_attempts', 'score', ['id' => $attempt->id]));
        $this->assertSame(1, (int) $game->get_progress()->get_progress($this->userid)[$this->ids['go']]['produce']->successes);

        // They can also leave it, and talk about something else.
        $this->call('act', $attempt->id, $state['step'], 'again');
        $next = $game->get_round($this->userid);
        $this->assertTrue($this->call('act', $next->id, 1, 'skip')['reload']);
        $this->assertFalse($DB->record_exists('vocab_game_attempts', ['id' => $next->id]));
        $next = $game->get_round($this->userid);
        $this->assertNull($game->export_round($next)['previous']);
        $this->assertFalse($this->call('act', $next->id, 0, 'skip')['reload']);
    }

    /**
     * Nothing is lost if an AI does not answer, or if the student says nothing.
     */
    public function test_errors(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->mock_reply(['sorry' => 1]);
        $this->mock_reply(['sorry' => 1]);
        $state = $this->call('act', $attempt->id, 0, 'prepare');
        $this->assertSame(['new', get_string('errornoanswer', 'vocabgame_talk')], [$state['phase'], $state['error']]);
        $this->mock_reply(self::PLAN);
        $this->assertSame('', $this->call('act', $attempt->id, 0, 'prepare')['error']);

        // There was no conversation yet.
        $this->assertSame('ready', $this->call('finish', $attempt->id, self::MESSAGES, [])['phase']);
        $this->assertFalse($this->call('wrap_up', $attempt->id));

        \curl::mock_response('{"error": {"message": "Busy"}}');
        $result = $this->call('open', $attempt->id, 'v=0');
        $this->assertSame(['', get_string('errornoanswer', 'vocabgame_talk')], [$result['answer'], $result['error']]);

        $this->open($attempt->id, 10);
        $messages = [['from' => 'ai', 'text' => 'Hello?'], ['from' => 'student', 'text' => ' ']];
        $state = $this->call('finish', $attempt->id, $messages, []);
        $this->assertSame(['ready', get_string('errornothingsaid', 'vocabgame_talk')], [$state['phase'], $state['error']]);

        $this->open($attempt->id, 10);
        $state = $this->call('finish', $attempt->id, self::MESSAGES, []);
        $this->mock_reply(['words' => []]);
        $this->mock_reply(['words' => []]);
        $state = $this->call('act', $attempt->id, $state['step'], 'assess');
        $this->assertSame('finishing', $state['phase']);
        $this->assertNotSame('', $state['error']);
        $this->mock_reply(self::get_assessment(['go' => 'right']));
        $this->assertSame('done', $this->call('act', $attempt->id, $state['step'], 'assess')['phase']);
    }

    /**
     * Students are told when they have used their time.
     */
    public function test_limits(): void {
        $game = $this->make_game(['seconds' => 300]);
        set_config('liveuserseconds', 90, 'tool_aibridge');
        $attempt = $game->get_round($this->userid);
        $this->mock_reply(self::PLAN);
        $this->assertSame(90, $this->call('act', $attempt->id, 0, 'prepare')['secondsleft']);
        $this->assertSame(90, $this->open($attempt->id, 70)['seconds']);
        $state = $this->call('finish', $attempt->id, self::MESSAGES, []);
        $this->assertFalse($state['canstart']);
        $this->mock_reply(self::get_assessment(['go' => 'right']));
        $state = $this->call('act', $attempt->id, $state['step'], 'assess');
        $this->call('act', $attempt->id, $state['step'], 'again');
        $error = $this->call('open', $game->get_round($this->userid)->id, 'v=0')['error'];
        $this->assertSame(get_string('errorliveuserlimit', 'tool_aibridge'), $error);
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
        $state = $this->call('act', $attempt->id, 0, 'prepare');
        $this->assertSame(['new', true, ''], [$state['phase'], $state['needspolicy'], $state['error']]);
        $this->mock_reply(self::PLAN);
        $state = $this->call('act', $attempt->id, 0, 'accept');
        $this->assertSame(['ready', false], [$state['phase'], $state['needspolicy']]);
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
        $this->call('open', $attempt->id, 'v=0');
    }

    /**
     * Teachers are told if students have no AI, for talking or for the results.
     */
    public function test_problems(): void {
        $live = get_string('problemlive', 'vocabgame_talk');
        $text = get_string('problemnoproviders', 'vocabgame_talk');
        $this->assertSame([$text, $live], array_values($this->make_game([], [])->get_problems()));
        $this->assertSame([$live], array_values($this->make_game([], ['openai'])->get_problems()));
        $this->assertSame([], $this->make_game()->get_problems());
        $this->assertContains($live, $this->make_game(['liveprovider' => 99999])->get_problems());

        // The browser cannot connect to a service that it does not know.
        $unknown = new class extends openai {
        };
        service::register('api.openai.com', get_class($unknown));
        $this->assertContains($live, $this->make_game()->get_problems());
    }

    /**
     * The settings are checked.
     */
    public function test_settings(): void {
        $settings = game::get_settings((object) [
            'seconds' => '9999', 'liveprovider' => '4', 'hidetext' => '0', 'wordcount' => '2',
        ], '');
        $this->assertSame([600, 4, 0, 2], [
            $settings['seconds'], $settings['liveprovider'], $settings['hidetext'], $settings['wordcount'],
        ]);
        $this->assertSame(60, game::get_settings((object) ['seconds' => '1'], '')['seconds']);
        $this->assertSame(game::DEFAULT_SECONDS, game::get_settings((object) [], '')['seconds']);
        $this->assertSame([progress::STAGE_PRODUCE], game::get_supported_stages());
    }
}
