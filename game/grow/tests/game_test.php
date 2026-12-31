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

namespace vocabgame_grow;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\progress;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_grow\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_grow\external\save_answers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\roundgame::class)]
/**
 * Tests for the "Grow a Word" game.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_grow\game
 * @covers     \vocabgame_grow\external\save_answers
 * @covers     \mod_vocab\roundgame
 */
final class game_test extends \advanced_testcase {
    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var int a student. */
    protected $userid;

    /** @var int[] word => word instance id. */
    protected $ids;

    /**
     * Make an activity with two words that can be guessed, one with kanji, one that has no entry, and a game.
     *
     * @param array $config the settings of the game.
     * @return game
     */
    protected function make_game(array $config = []): game {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', [
            'course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja',
        ]);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $vocabgenerator->add_words($this->vocab->id, ['go', 'ice cream', '医者', 'new']);
        $senses = [
            ['word' => 'go', 'gloss' => '行く', 'definition' => 'To move: you go somewhere.',
                'level' => 'A1', 'sample' => 'We went home.', 'form' => 'went', 'translation' => '家に帰った。'],
            ['word' => 'ice cream', 'gloss' => 'アイス', 'definition' => 'A cold, sweet food.'],
            ['word' => '医者', 'gloss' => 'doctor', 'definition' => '病気を治す人。'],
        ];
        foreach ($senses as $sense) {
            $vocabgenerator->create_dictionary_sense($sense + ['pos' => 'NOUN', 'meaning' => 'main']);
        }
        foreach (dictionary::get_item_tables() as $table) {
            $DB->set_field($table, 'status', dictionary::STATUS_APPROVED);
        }
        progress::save_stages($this->vocab->id, [progress::STAGE_RECALL => [1, 1]]);
        $id = progress::add_game_instance($this->vocab->id, 'grow', progress::STAGE_RECALL, $config);
        $this->userid = (int) $generator->create_and_enrol($course, 'student')->id;
        $progress = progress::create($this->vocab->id);
        $this->ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Words are split into letters, whatever their language. Other characters are not guessed.
     */
    public function test_letters(): void {
        $this->assertSame(['i', 'c', 'e', 'r', 'a', 'm'], game::get_letters('Ice cream'));
        $this->assertSame(['c', 'a', 'f', 'é'], game::get_letters("cafe\u{301}"));
        $this->assertSame(['ば', 'な'], game::get_letters('ばなな'));
        $this->assertTrue(game::can_guess("o'clock"));
        $this->assertFalse(game::can_guess('食べる'));
        $this->assertFalse(game::can_guess('24'));
        $this->assertFalse(game::can_guess('a'));

        $this->assertSame(range('a', 'z'), game::get_keyboard(['dog', 'ice cream']));
        $this->assertSame(array_merge(range('a', 'z'), ['é']), game::get_keyboard(['café']));
        $keys = game::get_keyboard(['ばなな']);
        $this->assertContains('あ', $keys);
        $this->assertContains('ば', $keys);
        $this->assertNotContains('a', $keys);
    }

    /**
     * A word is found if all its letters are guessed before the water runs out.
     */
    public function test_get_result(): void {
        $this->assertTrue(game::get_result('Go', ['g', 'o']));
        $this->assertTrue(game::get_result('ice cream', str_split('iceram')));
        $this->assertTrue(game::get_result('go', str_split('abcdego')), 'Five mistakes are allowed.');
        $this->assertFalse(game::get_result('go', str_split('abcdefgo')), 'Six are not.');
        $this->assertTrue(game::get_result('go', str_split('aaaaaaaago')), 'The same mistake only counts once.');
        $this->assertTrue(game::get_result('go', str_split('abcgo'), 2), 'Clues use water too.');
        $this->assertFalse(game::get_result('go', str_split('abcgo'), 3));
        $this->assertFalse(game::get_result('go', ['g', 'o'], 6));
        $this->assertTrue(game::get_result('go', str_split('abcdego'), -5), 'There is no extra water.');
        $this->assertFalse(game::get_result('go', str_split('abcdefgo'), -5));
        $this->assertNull(game::get_result('go', ['g', 'x']));
        $this->assertNull(game::get_result('go', []));
    }

    /**
     * The word is hidden in the clues, but other words that contain it are not.
     */
    public function test_hide_word(): void {
        $gap = game::GAP;
        $this->assertSame("My $gap is kind.", game::hide_word('My doctor is kind.', ['doctor']));
        $this->assertSame("$gap help people.", game::hide_word('Doctors help people.', ['doctor']));
        $this->assertSame("We $gap, not gone.", game::hide_word('We went, not gone.', ['go', 'went']));
        $this->assertSame("Start your $gap.", game::hide_word('Start your art.', ['art', '']));
        $this->assertSame("私は{$gap}を食べる。", game::hide_word('私はばななを食べる。', ['ばなな']));
    }

    /**
     * Only words that can be guessed are used, with the clues that the teacher chose.
     */
    public function test_export_round(): void {
        global $OUTPUT;
        $game = $this->make_game(['audio' => game::AUDIO_BROWSER, 'clues' => ['sentence', 'audio']]);
        $attempt = $game->get_round($this->userid);
        $data = $game->export_round($attempt);
        $words = array_column($data['words'], null, 'word');
        ksort($words);
        $this->assertSame(['go', 'ice cream'], array_keys($words));
        $this->assertSame(range('a', 'z'), $data['keys'], 'Words that cannot be guessed add no letters.');
        $this->assertCount(2, $words['ice cream']['parts']);
        $this->assertSame(['Sentence', 'Audio'], array_column($words['go']['clues'], 'name'));
        $this->assertSame('We ' . game::GAP . ' home.', $words['go']['clues'][0]['text']);
        // There is no sentence, and some browsers have no audio, so there is a definition too.
        $this->assertSame(['Audio', 'Definition'], array_column($words['ice cream']['clues'], 'name'));

        $html = $OUTPUT->render_from_template('vocabgame_grow/grow', $data + ['regionid' => 'test']);
        $this->assertSame(26, substr_count($html, 'data-action="guess"'));
        $this->assertSame(6, substr_count($html, 'class="vocabgame-grow-drop"'));
        $this->assertSame(10, substr_count($html, 'data-character='));
    }

    /**
     * The server scores the guesses. The round's other data is kept, and the game closes when all the words are completed.
     */
    public function test_save_answers(): void {
        global $DB;
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $DB->set_field('vocab_game_attempts', 'data', json_encode(['answers' => [], 'theme' => 'nest']), ['id' => $attempt->id]);
        $this->setUser($this->userid);
        $save = fn($attempt, $word, $guesses, $clues = 0) => \core_external\external_api::clean_returnvalue(
            external\save_answers::execute_returns(),
            external\save_answers::execute((int) $attempt->id, [
                ['wordinstanceid' => $this->ids[$word], 'guesses' => str_split($guesses), 'clues' => $clues],
            ])
        );
        // A word that is not finished is continued when the page is loaded again, with the same guesses and clues.
        $this->assertSame(['finished' => false], $save($attempt, 'go', 'xg', 2));
        $attempt = $game->get_round($this->userid);
        $this->assertSame([], game::get_answers($attempt));
        $words = array_column($game->export_round($attempt)['words'], null, 'word');
        $this->assertSame(['["x","g"]', 2], [$words['go']['guesses'], $words['go']['cluesused']]);
        $this->assertSame(['[]', 0], [$words['ice cream']['guesses'], $words['ice cream']['cluesused']]);
        // Starting again, e.g. in an old window, does not give any water back: 2 clues and 3 mistakes, and 1 drop left.
        $this->assertSame(['finished' => false], $save($attempt, 'go', 'yz', 0));
        $words = array_column($game->export_round($game->get_round($this->userid))['words'], null, 'word');
        $this->assertSame(['["x","g","y","z"]', 2], [$words['go']['guesses'], $words['go']['cluesused']]);

        $this->assertSame(['finished' => false], $save($attempt, 'go', 'o'));
        $attempt = $game->get_round($this->userid);
        $this->assertObjectNotHasProperty('current', json_decode($attempt->data));
        $this->assertSame([$this->ids['go'] => 1], game::get_answers($attempt));
        $this->assertSame('nest', json_decode($attempt->data)->theme);
        // The first answer counts.
        $save($attempt, 'go', 'uvwxyz');
        $this->assertSame([$this->ids['go'] => 1], game::get_answers($game->get_round($this->userid)));

        $this->assertSame(['finished' => true], $save($attempt, 'ice cream', 'uvwxyz'));
        $records = $game->get_progress()->get_progress($this->userid);
        $this->assertNotEmpty($records[$this->ids['go']]['recall']->timecompleted);
        $this->assertEmpty($records[$this->ids['ice cream']]['recall']->timecompleted);

        // Completed words do not come back.
        $attempt = $game->get_round($this->userid);
        $this->assertEquals([$this->ids['ice cream']], array_values(progress::get_attempt_words((int) $attempt->id)));
        $this->assertSame(['finished' => true], $save($attempt, 'ice cream', 'xyzicream', 3), 'Too many clues.');
        $attempt = $game->get_round($this->userid);
        $this->assertSame(['finished' => true], $save($attempt, 'ice cream', 'xyicream', 3));
        $this->assertNull($game->get_round($this->userid));
    }

    /**
     * Only words in the round can be guessed.
     */
    public function test_save_other_words(): void {
        $game = $this->make_game();
        $attempt = $game->get_round($this->userid);
        $this->setUser($this->userid);
        $this->expectException(\invalid_parameter_exception::class);
        external\save_answers::execute((int) $attempt->id, [
            ['wordinstanceid' => $this->ids['new'], 'guesses' => ['n'], 'clues' => 0],
        ]);
    }

    /**
     * The settings must have clues, and audio if it is the only clue.
     */
    public function test_settings(): void {
        $data = (object) ['audio' => (string) aibridge::NONE, 'clues' => ['audio'], 'levels' => ['A1'], 'wordcount' => '8'];
        $this->assertSame(['clues'], array_keys(game::validate_settings($data)));
        $data->clues = [];
        $this->assertSame(['clues'], array_keys(game::validate_settings($data)));
        $data->clues = ['audio', 'definition', 'other'];
        $this->assertSame([], game::validate_settings($data));
        $settings = game::get_settings($data, '');
        $this->assertSame(['definition', 'audio'], $settings['clues']);
        $this->assertSame(8, $settings['wordcount']);
        $this->assertSame([progress::STAGE_RECALL], game::get_supported_stages());
    }
}
