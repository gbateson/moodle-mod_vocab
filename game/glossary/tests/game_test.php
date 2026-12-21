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

namespace vocabgame_glossary;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\progress;
use mod_vocab\pronunciation;
use mod_vocab\task\make_audio;
use mod_vocab\word_marks;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_glossary\game::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabgame_glossary\external\set_mark::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\glossary::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\pronunciation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\word_marks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\task\make_audio::class)]
/**
 * Tests for the glossary game.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabgame_glossary\game
 * @covers     \vocabgame_glossary\external\set_mark
 * @covers     \mod_vocab\glossary
 * @covers     \mod_vocab\pronunciation
 * @covers     \mod_vocab\word_marks
 * @covers     \mod_vocab\task\make_audio
 */
final class game_test extends \advanced_testcase {
    /** @var \stdClass the activity. */
    protected $vocab;

    /** @var \stdClass a student. */
    protected $student;

    /** @var \stdClass a teacher. */
    protected $teacher;

    /** @var int[] word => word id. */
    protected $wordids;

    /**
     * Make an activity with two English words, for Japanese students, and a glossary.
     *
     * @param array $config the glossary's settings.
     * @param array $stages the activity's stages.
     * @return game
     */
    protected function make_game(array $config = [], array $stages = [progress::STAGE_LEARN => [1, 5]]): game {
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->vocab = $generator->create_module('vocab', ['course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja']);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $this->wordids = array_flip($vocabgenerator->add_words($this->vocab->id, ['doctor', 'dream']));
        progress::save_stages($this->vocab->id, $stages);
        progress::add_game_instance($this->vocab->id, 'glossary', progress::STAGE_LEARN, $config);
        $this->student = $generator->create_and_enrol($course, 'student');
        $this->teacher = $generator->create_and_enrol($course, 'editingteacher');
        $instances = progress::create($this->vocab->id)->get_game_instances();
        return $this->get_game((int) key($instances));
    }

    /**
     * Get a new game object, as each page or task has its own.
     *
     * @param int $id the game instance.
     * @return game
     */
    protected function get_game(int $id): game {
        $progress = progress::create($this->vocab->id);
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        return \mod_vocab\gamebase::create($progress->get_vocab(), $cm, $progress->get_game_instances()[$id]);
    }

    /**
     * Add the entry of "doctor" to the dictionary, as a draft.
     */
    protected function add_entry(): void {
        $this->getDataGenerator()->get_plugin_generator('mod_vocab')->create_dictionary_sense([
            'word' => 'doctor', 'meaning' => 'medical person', 'level' => 'A1',
            'definition' => 'A person who helps sick people.', 'gloss' => '医者',
            'sample' => 'My mother is a doctor.', 'form' => 'doctor', 'translation' => '私の母は医者です。',
        ]);
    }

    /**
     * Approve every draft.
     */
    protected function approve(): void {
        $this->setAdminUser();
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        \vocabtool_dictionary\tool::approve_drafts((int) $this->vocab->id, \context_module::instance($cm->id));
    }

    /**
     * Get the word instance of a word.
     *
     * @param string $name
     * @return int
     */
    protected function get_wordinstanceid(string $name): int {
        global $DB;
        return (int) $DB->get_field('vocab_word_instances', 'id', [
            'vocabid' => $this->vocab->id, 'wordid' => $this->wordids[$name],
        ], MUST_EXIST);
    }

    /**
     * Students see only approved entries, in both languages, with hints.
     */
    public function test_export_for_student(): void {
        $game = $this->make_game(['audio' => game::AUDIO_BROWSER]);
        $this->add_entry();
        $progress = $game->get_progress();
        $this->assertSame([false, 'notready'], $progress->get_game_state($game, (int) $this->student->id));
        $this->assertFalse($game->export_for_student((int) $this->student->id)['haswords']);
        $this->assertCount(1, $game->get_problems());

        $this->approve();
        $this->assertSame([], $game->get_problems());
        $this->assertSame([true, ''], $progress->get_game_state($game, (int) $this->student->id));
        $data = $game->export_for_student((int) $this->student->id);
        $this->assertSame(['doctor'], array_column($data['words'], 'word'));
        $word = $data['words'][0];
        $this->assertSame('A1', $word['level']);
        $this->assertSame(['text' => 'doctor', 'lang' => 'en', 'url' => ''], $word['audio']);
        $this->assertSame('医者', $word['senses'][0]['gloss']);
        $sample = $word['senses'][0]['samplegroups'][0]['samples'][0];
        $this->assertSame('My ...', $sample['texthint']);
        $this->assertSame('私の母 ...', $sample['translationhint']);

        // The templates can be rendered.
        global $OUTPUT;
        $html = $OUTPUT->render_from_template('vocabgame_glossary/glossary', $data + ['regionid' => 'test']);
        $this->assertStringContainsString('私の母は医者です。', $html);
        $this->assertSame(3, substr_count($html, 'data-action="mark"'));
        $this->assertSame(2, substr_count($html, 'data-action="speak"'));
    }

    /**
     * A mark that counts passes the word, all of them complete it, and no mark counts twice.
     */
    public function test_set_mark(): void {
        global $DB;
        $game = $this->make_game(['countedmarks' => [word_marks::STUDIED, word_marks::NOTEBOOK]]);
        $userid = (int) $this->student->id;
        $id = $this->get_wordinstanceid('doctor');
        $get = fn() => $DB->get_record('vocab_word_stages', ['userid' => $userid, 'wordinstanceid' => $id]);

        $game->set_mark($userid, $id, word_marks::KNOWN, true);
        $this->assertFalse($get(), 'This mark does not count.');

        $game->set_mark($userid, $id, word_marks::STUDIED, true);
        $this->assertNotEmpty($get()->timepassed);
        $this->assertEmpty($get()->timecompleted);
        $this->assertEquals(1, $get()->interactions);
        $this->assertEquals(0, $get()->successes, 'One mark does not count towards completing the word.');

        $game->set_mark($userid, $id, word_marks::STUDIED, false);
        $this->assertNotEmpty($get()->timepassed, 'Progress is kept.');
        $game->set_mark($userid, $id, word_marks::NOTEBOOK, true);
        $this->assertEmpty($get()->timecompleted, 'One of the two marks was removed.');
        $game->set_mark($userid, $id, word_marks::STUDIED, true);
        $this->assertEquals(2, $get()->interactions, 'The mark was counted before.');
        $this->assertNotEmpty($get()->timecompleted);
        $this->assertSame([2, 1, 0, 1], $game->get_progress()->get_counts($userid));

        // The glossary stays open when every word is completed.
        $this->add_entry();
        $this->approve();
        foreach ([word_marks::STUDIED, word_marks::NOTEBOOK] as $mark) {
            $game->set_mark($userid, $this->get_wordinstanceid('dream'), $mark, true);
        }
        $this->assertSame([2, 2, 0, 0], $game->get_progress()->get_counts($userid));
        $this->assertSame([true, ''], $game->get_progress()->get_game_state($game, $userid));
    }

    /**
     * Even if one success is enough to complete a word, the glossary completes it only when it has all the marks.
     */
    public function test_set_mark_completes_only_with_all_marks(): void {
        $game = $this->make_game([], [progress::STAGE_LEARN => [1, 1]]);
        $this->add_entry();
        $this->approve();
        $userid = (int) $this->student->id;
        $id = $this->get_wordinstanceid('doctor');
        $get = fn() => $game->get_progress()->get_progress($userid)[$id][progress::STAGE_LEARN] ?? null;

        // Looking at the glossary records nothing.
        $game->export_for_student($userid);
        $this->assertNull($get());

        foreach ([word_marks::KNOWN, word_marks::STUDIED] as $mark) {
            $game->set_mark($userid, $id, $mark, true);
            $this->assertNotEmpty($get()->timepassed);
            $this->assertEmpty($get()->timecompleted, "The word is not completed by the mark: $mark");
        }
        $game->set_mark($userid, $id, word_marks::NOTEBOOK, true);
        $this->assertNotEmpty($get()->timecompleted);
        $this->assertSame([2, 1, 0, 1], $game->get_progress()->get_counts($userid));
    }

    /**
     * When a teacher deletes the attempt of a mark, the mark is removed and the word is not completed,
     * until the student gives the mark again.
     */
    public function test_delete_attempt(): void {
        global $DB;
        $game = $this->make_game([], [progress::STAGE_LEARN => [1, 1]]);
        $userid = (int) $this->student->id;
        $id = $this->get_wordinstanceid('doctor');
        $get = fn() => $game->get_progress()->get_progress($userid)[$id][progress::STAGE_LEARN] ?? null;
        foreach (word_marks::MARKS as $mark) {
            $game->set_mark($userid, $id, $mark, true);
        }
        $this->assertNotEmpty($get()->timecompleted);

        // Delete the first mark. The last one is what completed the word.
        $attempts = array_values($DB->get_records('vocab_game_attempts', ['userid' => $userid], 'id'));
        $game->get_progress()->delete_attempt($attempts[0]);
        $marks = word_marks::get_marks((int) $this->vocab->id, $userid)[$id];
        $this->assertEquals([0, 1, 1], array_map(fn($mark) => $marks[$mark]->marked, word_marks::MARKS));
        $this->assertNotEmpty($get()->timepassed);
        $this->assertEmpty($get()->timecompleted);

        $game->set_mark($userid, $id, word_marks::KNOWN, true);
        $this->assertNotEmpty($get()->timecompleted);

        // Without its attempts, the word is not started.
        foreach ($DB->get_records('vocab_game_attempts', ['userid' => $userid]) as $attempt) {
            $game->get_progress()->delete_attempt($attempt);
        }
        $this->assertNull($get());
        $this->assertSame(0, $DB->count_records(word_marks::TABLE, ['userid' => $userid, 'marked' => 1]));
    }

    /**
     * The web service saves the marks of students who can use the glossary, for words of its own activity.
     */
    public function test_external_set_mark(): void {
        $game = $this->make_game();
        $id = $this->get_wordinstanceid('doctor');
        $instanceid = (int) $game->get_instance()->id;
        $this->setUser($this->student);
        external\set_mark::execute($instanceid, $id, 'known', true);
        $marks = word_marks::get_marks((int) $this->vocab->id, (int) $this->student->id);
        $this->assertEquals(1, $marks[$id]['known']->marked);

        foreach ([[$id, 'other'], [$id + 1000, 'known']] as [$wordinstanceid, $mark]) {
            try {
                external\set_mark::execute($instanceid, $wordinstanceid, $mark, true);
                $this->fail('This mark should not be saved.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        progress::set_game_instance_enabled($instanceid, false);
        $this->expectExceptionMessage(get_string('errorgamenotavailable', 'mod_vocab'));
        external\set_mark::execute($instanceid, $id, 'known', false);
    }

    /**
     * The AI fills only the gaps in an entry, with samples at each level, as drafts.
     */
    public function test_make_text(): void {
        global $DB;
        $game = $this->make_game(['levels' => ['A1', 'B1'], 'audio' => aibridge::NONE]);
        $this->add_entry();
        $this->setUser($this->teacher);
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        $this->getDataGenerator()->get_plugin_generator('tool_aibridge')->create_provider([
            'contextid' => \context_course::instance($cm->course)->id,
        ]);
        $doctor = $this->get_wordinstanceid('doctor');
        $this->assertCount(2, $game->get_materials_summary()['missing']);
        $this->assertSame(1, $game->make_materials([$doctor], (int) $this->teacher->id));
        $this->assertSame([$doctor], $game->get_pending_words([$doctor]));
        $this->assertSame(0, $game->make_materials([$doctor], (int) $this->teacher->id));

        $sample = fn($level, $sentence) => [
            'level' => $level, 'sentence' => $sentence, 'form' => 'doctor', 'translation' => "訳: $sentence",
        ];
        $reply = json_encode(['lemma' => 'doctor', 'senses' => [[
            'pos' => 'NOUN', 'meaning' => 'someone who treats patients', 'level' => 'A1',
            'definition' => 'Another definition.', 'definitiontranslation' => '病気の人を治す人。', 'gloss' => '医師',
            'samples' => [
                $sample('A1', 'I see a doctor.'), $sample('A1', 'One doctor too many.'),
                $sample('B1', 'She became a doctor.'), $sample('B1', 'The doctor explained it.'), $sample('C2', 'No such doctor.'),
            ],
        ]]]);
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $reply]]]]));
        $logs = \vocabtool_dictionary\tool::get_logs((int) $this->vocab->id);
        $task = new \vocabtool_dictionary\task\fill();
        $task->set_custom_data(['logid' => key($logs)]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $log = \vocabtool_dictionary\tool::get_log(key($logs));
        $this->assertEquals(\vocabtool_dictionary\tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        $this->assertStringContainsString('the sense "medical person" (NOUN)', $log->prompt);
        $this->assertStringContainsString('CEFR levels: A1, B1.', $log->prompt);
        $this->assertStringNotContainsString('{{', $log->prompt);

        // Nothing that was there is duplicated: the new items belong to the same sense.
        $this->assertEquals(1, $DB->count_records('vocab_senses'));
        $this->assertEquals(1, $DB->count_records('vocab_definitions', ['deftype' => dictionary::DEFTYPE_GLOSS]));
        $definitions = $DB->get_fieldset_select('vocab_definitions', 'definition', 'deftype = ?', [dictionary::DEFTYPE_DEFINITION]);
        $this->assertEqualsCanonicalizing(['A person who helps sick people.', '病気の人を治す人。'], $definitions);
        $this->assertEquals(4, $DB->count_records('vocab_samples', ['originalid' => 0]));
        $this->assertSame([], array_intersect($game->get_materials_summary()['missing'], [$doctor]));

        // A translated definition keeps its language when it is edited.
        $id = (int) $DB->get_field('vocab_definitions', 'id', ['definition' => '病気の人を治す人。']);
        $item = dictionary::save_item('definition', $id, 0, ['text' => '病気を治す人。', 'level' => ''], 0);
        $this->assertSame('ja', $item->lang);

        $this->approve();
        $word = $this->get_game((int) $game->get_instance()->id)->export_for_student((int) $this->student->id)['words'][0];
        $this->assertSame(['A1', 'B1'], array_column($word['samplelevels'], 'level'));
        $this->assertSame('病気を治す人。', $word['senses'][0]['definitiontranslation']);
    }

    /**
     * The audio of approved words and samples is made, and only people in the activity can have it.
     */
    public function test_make_audio(): void {
        global $DB;
        $game = $this->make_game(['audio' => aibridge::AUTOMATIC]);
        $this->add_entry();
        $words = [$this->wordids['doctor'] => 'doctor'];
        $glossary = new \mod_vocab\glossary('en', 'ja', ['A1']);
        $this->assertSame([], $glossary->get_missing_audio($words), 'Drafts are not spoken.');
        $this->approve();
        $this->assertCount(1, $glossary->get_missing_audio($words));

        $this->getDataGenerator()->get_plugin_generator('tool_aibridge')->create_provider(['capability' => 'speech']);
        $queue = fn() => make_audio::queue(
            (int) $this->vocab->id,
            array_keys($words),
            (int) $this->teacher->id,
            aibridge::AUTOMATIC,
            ['A1'],
            false
        );
        $this->assertSame(1, $queue());
        $this->assertSame(0, $queue(), 'The word is waiting already.');
        \curl::mock_response('ID3' . str_repeat("\0", 50));
        \curl::mock_response('ID3' . str_repeat("\0", 60));
        ob_start();
        $this->runAdhocTasks(make_audio::class);
        $output = ob_get_clean();
        $this->assertSame([], $glossary->get_missing_audio($words), $output);
        $this->assertSame([], make_audio::get_pending_wordids());

        $word = $game->export_for_student((int) $this->student->id)['words'][0];
        $this->assertStringContainsString('/mod_vocab/wordaudio/', $word['audio']['url']);
        $sampleaudio = $word['senses'][0]['samplegroups'][0]['samples'][0]['audio'];
        $this->assertStringContainsString('/mod_vocab/sampleaudio/', $sampleaudio['url']);

        // The files can be had through this activity, but not through one without the word.
        $sample = $DB->get_record('vocab_samples', ['originalid' => 0], '*', MUST_EXIST);
        $filename = basename($sampleaudio['url']);
        $other = $this->getDataGenerator()->create_module('vocab', ['course' => $this->vocab->course]);
        $get = fn($vocabid, $drafts) => pronunciation::get_activity_file(
            (int) $vocabid,
            pronunciation::AREA_SAMPLE,
            (int) $sample->id,
            $filename,
            $drafts
        );
        $this->assertNotNull($get($this->vocab->id, false));
        $this->assertNull($get($other->id, false));
        $DB->set_field('vocab_samples', 'status', dictionary::STATUS_REJECTED, ['id' => $sample->id]);
        $this->assertNull($get($this->vocab->id, false));
        $this->assertNotNull($get($this->vocab->id, true));

        // When the sentence is edited, the old audio is not used.
        $DB->update_record('vocab_samples', (object) [
            'id' => $sample->id, 'status' => dictionary::STATUS_APPROVED, 'sample' => 'My father is a doctor.',
        ]);
        $missing = $glossary->get_missing_audio($words)[$this->wordids['doctor']];
        $this->assertSame(['word' => false, 'samples' => [(int) $sample->id => 'My father is a doctor.']], $missing);
    }

    /**
     * If the speech provider cannot be reached, the audio is tried again later.
     */
    public function test_make_audio_later(): void {
        $this->make_game();
        $this->add_entry();
        $this->approve();
        $this->getDataGenerator()->get_plugin_generator('tool_aibridge')->create_provider([
            'capability' => 'speech', 'url' => 'http://127.0.0.1:1/v1/audio/speech',
        ]);
        make_audio::queue((int) $this->vocab->id, [$this->wordids['doctor']], (int) $this->teacher->id, -1, ['A1'], false);
        ob_start();
        $this->runAdhocTasks(make_audio::class);
        ob_end_clean();
        $tasks = \core\task\manager::get_adhoc_tasks('\\' . make_audio::class);
        $this->assertCount(1, $tasks);
        $this->assertEquals(1, reset($tasks)->get_custom_data()->tries);
        $this->assertGreaterThan(time(), reset($tasks)->get_next_run_time());
    }

    /**
     * The settings are cleaned, and must have at least one mark and level.
     */
    public function test_settings(): void {
        $this->resetAfterTest();
        $data = (object) ['countedmarks' => ['notebook', 'bad'], 'levels' => ['B1', 'A1'], 'audio' => '0'];
        $settings = game::get_settings($data, '');
        $this->assertSame(['notebook'], $settings['countedmarks']);
        $this->assertSame(['A1', 'B1'], $settings['levels']);
        $this->assertSame(aibridge::NONE, $settings['audio']);
        $this->assertSame([], game::validate_settings($data));
        $this->assertEqualsCanonicalizing(['countedmarks', 'levels'], array_keys(game::validate_settings((object) [])));
    }
}
