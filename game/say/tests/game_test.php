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

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_say\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_say\external\reply::class)]
/**
 * Tests for the "How do you say that?" game.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_say\game
 * @covers     \vocabgame_say\external\reply
 */
final class game_test extends \advanced_testcase {
    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make a game with two words that have a suitable sentence, one without a translation, one whose sentence is too short,
     * and one without an entry.
     *
     * @param array $config the settings of the game.
     * @param array $settings fields of the activity.
     * @return game
     */
    protected function make_game(array $config = [], array $settings = []): game {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', $settings + [
            'course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja',
        ]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($vocab->id, ['go', 'doctor', 'river', 'hello', 'new']);
        $senses = [
            ['word' => 'go', 'gloss' => '行く', 'definition' => 'To move.', 'sample' => 'We went home.', 'form' => 'went',
                'translation' => '家に帰った。'],
            ['word' => 'doctor', 'gloss' => '医者', 'definition' => 'A person who helps sick people.',
                'sample' => 'My mother is a doctor.', 'form' => 'doctor', 'translation' => '私の母は医者です。'],
            ['word' => 'river', 'gloss' => '川', 'definition' => 'Moving water.', 'sample' => 'The river is long.',
                'form' => 'river'],
            ['word' => 'hello', 'gloss' => 'やあ', 'definition' => 'A greeting.', 'sample' => 'Hello!', 'form' => 'hello',
                'translation' => 'やあ！'],
        ];
        foreach ($senses as $sense) {
            $vocabgenerator->create_dictionary_sense($sense + ['pos' => 'NOUN', 'meaning' => 'main']);
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($vocab->id, [progress::STAGE_PRODUCE => [1, 1]]);
        $id = progress::add_game_instance($vocab->id, 'say', progress::STAGE_PRODUCE, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Call the web service function, as the student.
     *
     * @param \stdClass $attempt
     * @param string $word
     * @param int $step
     * @param string $action
     * @param string[] $texts
     * @param bool $spoken
     * @return array the state.
     */
    protected function reply(
        \stdClass $attempt,
        string $word,
        int $step,
        string $action,
        array $texts = [],
        bool $spoken = false
    ): array {
        $this->setUser($this->userid);
        return \core_external\external_api::clean_returnvalue(
            external\reply::execute_returns(),
            external\reply::execute((int) $attempt->id, $this->ids[$word], $step, $action, $texts, $spoken)
        );
    }

    /**
     * Words need a suitable sentence, with a translation if it is the prompt. Teachers are told which have none.
     */
    public function test_ready_words(): void {
        $game = $this->make_game();
        $ready = fn($game) => array_keys(array_intersect($this->ids, $game->get_ready_words(array_values($this->ids))));
        $this->assertSame(['go', 'doctor'], $ready($game));
        $problems = implode($game->get_problems());
        $this->assertStringContainsString('river, hello', $problems);
        $this->assertStringContainsString('translation', $problems);

        $game = $this->make_game(['prompt' => game::PROMPT_GAP]);
        $this->assertSame(['go', 'doctor', 'river'], $ready($game));
        $this->assertStringNotContainsString('translation', implode($game->get_problems()));

        // If the students' language is the one that they are learning, there are no translations.
        $game = $this->make_game([], ['glosslang' => 'en']);
        $this->assertSame(game::PROMPT_GAP, $game->get_prompt());
        $this->assertSame(['go', 'doctor', 'river'], $ready($game));
    }

    /**
     * The sentences and the words are not in the page.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game();
        $data = $game->export_round($game->get_round($this->userid));
        $html = $OUTPUT->render_from_template('vocabgame_say/say', $data + ['regionid' => 'test']);
        $this->assertStringContainsString('私の母は医者です。', $html);
        foreach (['doctor', 'mother', '医者<', 'sick'] as $text) {
            $this->assertStringNotContainsString($text, $html);
        }

        $game = $this->make_game(['prompt' => game::PROMPT_GAP]);
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'wordinstanceid');
        $this->assertSame('We _____ home.', $words[$this->ids['go']]['prompt']);
        $this->assertSame(['行く', 'ja'], [$words[$this->ids['go']]['clue'], $words[$this->ids['go']]['cluelang']]);

        $game = $this->make_game(['prompt' => game::PROMPT_SPOKEN]);
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'wordinstanceid');
        $this->assertSame('家に帰った。', $words[$this->ids['go']]['spoken']['text']);
    }

    /**
     * Students have two tries, and see the sentence when they have finished with it.
     */
    public function test_tries(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $state = $this->reply($attempt, 'doctor', 0, 'reply', ['my father is a teacher']);
        $this->assertSame([1, 1, false, false], [$state['step'], $state['triesleft'], $state['canbemisheard'], $state['done']]);
        $this->assertSame(['My', '', 'is', 'a', ''], array_column($state['parts'], 'text'));
        $this->assertArrayNotHasKey('answer', $state);

        // If the page did not get the reply, and sends it again, no try is lost. An empty reply is not a try.
        $this->assertSame($state, $this->reply($attempt, 'doctor', 0, 'reply', ['something else']));
        $this->assertSame($state, $this->reply($attempt, 'doctor', 1, 'reply', ['', '...']));
        // The same is shown when the page is loaded again.
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'wordinstanceid');
        $this->assertSame($state, json_decode($words[$this->ids['doctor']]['state'], true));

        $state = $this->reply($attempt, 'doctor', 1, 'reply', ['my mother is a teacher']);
        $this->assertSame([true, false, 0], [$state['done'], $state['passed'], $state['triesleft']]);
        $this->assertSame(['My', 'mother', 'is', 'a', 'doctor.'], array_column($state['parts'], 'text'));
        $this->assertSame([true, true, true, true, false], array_column($state['parts'], 'heard'));
        $this->assertSame('doctor', $state['answer']['word']);
        $this->assertSame('My mother is a doctor.', $state['answer']['audio']['text']);

        // The first result counts.
        $state = $this->reply($attempt, 'doctor', 2, 'reply', ['my mother is a doctor']);
        $this->assertFalse($state['passed']);

        $state = $this->reply($attempt, 'go', 0, 'reply', ['We went home!']);
        $this->assertTrue($state['passed']);
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['go']]['produce']->timecompleted);
        $this->assertEmpty($records[$this->ids['doctor']]['produce']->timecompleted);
        // The round is finished, e.g. in another window: the sentence is shown, and nothing changes.
        $this->assertTrue($this->reply($attempt, 'go', 1, 'giveup')['passed']);
    }

    /**
     * Browsers mishear students. The best of the texts counts, and students can say that they were misheard.
     */
    public function test_misheard(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $texts = ['my mother is adopted', 'my mother is a doctor', 'my other is a doctor'];
        $state = $this->reply($attempt, 'doctor', 0, 'reply', $texts, true);
        $this->assertSame([true, $texts[1]], [$state['passed'], $state['reply']]);

        $state = $this->reply($attempt, 'go', 0, 'reply', ['wheat'], true);
        $this->assertTrue($state['canbemisheard']);
        $state = $this->reply($attempt, 'go', 1, 'misheard');
        $this->assertSame([2, false], [$state['triesleft'], $state['canbemisheard']]);
        $this->assertSame($state, $this->reply($attempt, 'go', 2, 'misheard'), 'Only once for each try.');
        $this->reply($attempt, 'go', 2, 'reply', ['wheat'], true);
        // After the last try, the sentence is not shown if the student can still say that they were misheard.
        $state = $this->reply($attempt, 'go', 3, 'reply', ['wheat'], true);
        $this->assertSame([0, true, false], [$state['triesleft'], $state['canbemisheard'], $state['done']]);
        $this->assertSame($state, $this->reply($attempt, 'go', 4, 'reply', ['we went home'], true));
        $state = $this->reply($attempt, 'go', 4, 'misheard');
        $this->assertSame(1, $state['triesleft']);
        $state = $this->reply($attempt, 'go', 5, 'reply', ['wheat'], true);
        $this->assertSame([true, false], [$state['done'], $state['passed']], 'They were misheard twice before.');
    }

    /**
     * Students can ask for the sentence, and the teacher chooses how much must be right.
     */
    public function test_giveup_and_match(): void {
        $game = $this->make_game(['match' => 60, 'audio' => aibridge::NONE]);
        $attempt = $game->get_round($this->userid);
        $state = $this->reply($attempt, 'go', 0, 'giveup');
        $this->assertSame([true, false, ''], [$state['done'], $state['passed'], $state['reply']]);
        $this->assertArrayNotHasKey('audio', $state['answer']);
        $this->assertTrue($this->reply($attempt, 'doctor', 0, 'reply', ['mother is doctor'])['passed']);
    }

    /**
     * Only words in the round can be practised.
     */
    public function test_other_words(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->expectException(\invalid_parameter_exception::class);
        $this->reply($attempt, 'new', 0, 'giveup');
    }

    /**
     * The settings are checked.
     */
    public function test_settings(): void {
        $settings = game::get_settings((object) ['prompt' => 'other', 'speaking' => '0', 'match' => '90', 'quicktime' => '0'], '');
        $this->assertSame(
            ['prompt' => 'translation', 'speaking' => 0, 'match' => 90, 'quicktime' => 0],
            array_intersect_key($settings, array_flip(['prompt', 'speaking', 'match', 'quicktime']))
        );
        $this->assertSame([progress::STAGE_PRODUCE], game::get_supported_stages());
    }
}
