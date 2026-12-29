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

use vocabtool_questionbank\task\questions;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabtool_questionbank\task\questions::class)]
/**
 * Tests for the task that generates questions.
 *
 * @package    vocabtool_questionbank
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabtool_questionbank\task\questions
 */
final class questions_test extends \advanced_testcase {
    /**
     * Questions are generated with the AI bridge, with an image and the audio of a conversation.
     */
    public function test_execute(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        // The media is kept as the provider sends it (the AI bridge's tests cover converting it).
        set_config('imageformat', 'keep', 'tool_aibridge');
        set_config('imagemaxside', 0, 'tool_aibridge');
        set_config('audioformat', 'keep', 'tool_aibridge');

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['report']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);

        $this->setUser($teacher);
        $bridge = $generator->get_plugin_generator('tool_aibridge');
        $text = $bridge->create_provider(['name' => 'Text', 'contextid' => $coursecontext->id]);
        $image = $bridge->create_provider(['name' => 'Image', 'capability' => 'image', 'contextid' => $coursecontext->id]);
        $speech = $bridge->create_provider(['name' => 'Speech', 'capability' => 'speech', 'contextid' => $coursecontext->id]);
        $prompt = \tool_aibridge\library\template::find('tool_aibridge:generate-questions');

        $logid = tool::insert_log([
            'userid' => $teacher->id,
            'vocabid' => $vocab->id,
            'wordid' => key($words),
            'qtype' => 'multichoice',
            'qlevel' => 'A2',
            'qcount' => 1,
            'qformat' => '',
            'maxtries' => 3,
            'parentcatid' => $category->id,
            'subcattype' => 0,
            'subcatname' => '',
            'tagtypes' => form::QTAG_AI,
            'tagnames' => '',
            'textid' => $text->get_id(),
            'promptid' => $prompt->get_id(),
            'formatid' => 0,
            'imageid' => \mod_vocab\aibridge::AUTOMATIC,
            'audioid' => $speech->get_id(),
            'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED,
            'review' => 0,
        ]);

        // Replies are given last first: the image, the two lines of the conversation, then the questions.
        $png = base64_encode(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        ));
        \curl::mock_response(json_encode(['data' => [['b64_json' => $png]]]));
        $wav = \tool_aibridge\audio::pcm_to_wav(str_repeat("\x01\x00", 2400), 24000);
        \curl::mock_response($wav);
        \curl::mock_response($wav);
        $gift = "::Q1::[[IMAGE A man reading a report at a desk.]]\n" .
            "[[AUDIO A=woman (worker)\nB=man (manager)\nA: The report is ready.\nB: Thank you.]]\n" .
            "What is ready? {\n=The report #Yes.\n~The lunch #No.\n~The car #No.\n}";
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $gift]]]]));

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        $this->assertSame('gift', $log->qformat);
        $this->assertStringContainsString('"report"', $log->prompt);
        $this->assertEquals(1, $log->tries);

        $questionid = (int) trim($log->questionids);
        $question = $DB->get_record('question', ['id' => $questionid], '*', MUST_EXIST);
        $this->assertMatchesRegularExpression('/<img [^>]*src="@@PLUGINFILE@@\/[^"]+\.png"/', $question->questiontext);
        $this->assertMatchesRegularExpression('/<audio [^>]*>.*\.wav/s', $question->questiontext);
        $this->assertStringNotContainsString('[[', $question->questiontext);

        $files = [];
        $fs = get_file_storage();
        foreach ($fs->get_area_files($category->contextid, 'question', 'questiontext', $questionid, 'id', false) as $file) {
            $files[pathinfo($file->get_filename(), PATHINFO_EXTENSION)] = $file;
        }
        $extensions = array_keys($files);
        sort($extensions);
        $this->assertSame(['png', 'vtt', 'wav'], $extensions);
        $this->assertStringContainsString('A: The report is ready.', $files['vtt']->get_content());

        // Each request is in the AI bridge's log, for this plugin.
        $this->assertEquals(4, $DB->count_records('tool_aibridge_log', ['component' => 'vocabtool_questionbank', 'success' => 1]));
    }

    /**
     * When the provider cannot be reached, the task is tried again later,
     * until the allowed number of tries have been made.
     */
    public function test_execute_failure(): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['report']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $text = $generator->get_plugin_generator('tool_aibridge')->create_provider([
            'contextid' => $coursecontext->id,
            'url' => 'http://127.0.0.1:1/v1/chat/completions',
        ]);
        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => 'multichoice', 'qlevel' => 'A2', 'qcount' => 1, 'qformat' => '', 'maxtries' => 2,
            'parentcatid' => $category->id, 'subcattype' => 0, 'subcatname' => '', 'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(),
            'promptid' => \tool_aibridge\library\template::find('tool_aibridge:generate-questions')->get_id(),
            'formatid' => 0, 'imageid' => 0, 'audioid' => 0, 'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED, 'review' => 0,
        ]);
        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        try {
            $task->execute();
            $this->fail('The task should be tried again later.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_aibridgetryagain', $e->errorcode);
        } finally {
            ob_end_clean();
        }
        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_DELAYED, $log->status);
        $this->assertEquals(1, $log->tries);
        $this->assertNotEmpty($log->error);

        // The second try is the last.
        ob_start();
        $task->execute();
        ob_end_clean();
        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_FAILED, $log->status);
        $this->assertEquals(2, $log->tries);
    }

    /**
     * With the default subcategories, questions go in a category for the activity, then the word,
     * question type and level. A prompt whose name has no head or tail (no colon) adds no
     * subcategories, and no subcategory name ends with a space.
     */
    public function test_execute_subcategories(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id, 'name' => 'Back pain']);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['stiff']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $text = $generator->get_plugin_generator('tool_aibridge')->create_provider(['contextid' => $coursecontext->id]);
        $prompt = \tool_aibridge\library\template::find('tool_aibridge:generate-questions');
        $this->assertStringNotContainsString(':', $prompt->get_name());

        $subcattype = form::SUBCAT_ACTIVITYNAME | form::SUBCAT_WORD | form::SUBCAT_QUESTIONTYPE |
            form::SUBCAT_VOCABLEVEL | form::SUBCAT_PROMPTHEAD | form::SUBCAT_PROMPTTAIL;
        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => 'multichoice', 'qlevel' => 'A2', 'qcount' => 1, 'qformat' => '', 'maxtries' => 1,
            'parentcatid' => $category->id, 'subcattype' => $subcattype, 'subcatname' => '',
            'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(), 'promptid' => $prompt->get_id(), 'formatid' => 0,
            'imageid' => 0, 'audioid' => 0, 'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED, 'review' => 0,
        ]);
        $gift = "::Q1::How does a stiff back feel? {\n=Hard to move #Yes.\n~Soft #No.\n~Hot #No.\n}";
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $gift]]]]));

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();
        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);

        // Follow the question's category up to the parent category.
        $questionid = (int) trim($log->questionids);
        $categoryid = $DB->get_field_sql(
            'SELECT qbe.questioncategoryid
               FROM {question_versions} qv
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              WHERE qv.questionid = ?',
            [$questionid]
        );
        $names = [];
        while ($categoryid && $categoryid != $category->id) {
            $record = $DB->get_record('question_categories', ['id' => $categoryid], 'id, name, info, parent', MUST_EXIST);
            array_unshift($names, $record->name);
            $this->assertNotSame($record->name, $record->info);
            $categoryid = $record->parent;
        }
        $qtype = get_string('pluginname', 'qtype_multichoice');
        $this->assertSame([
            get_string('modulename', 'mod_vocab') . ': Back pain',
            'Word: stiff',
            "Word: stiff ($qtype)",
            "Word: stiff ($qtype) A2",
        ], $names);
    }

    /**
     * Data provider for test_execute_cloze.
     *
     * @return array
     */
    public static function execute_cloze_provider(): array {
        return ['Cloze' => ['multianswer', 1], 'Question set' => ['questionset', 3]];
    }

    /**
     * Questions written with Cloze codes are saved as the question type that the teacher asked for, with the right mark.
     *
     * @dataProvider execute_cloze_provider
     * @param string $qtype the question type that the teacher asked for.
     * @param int $length how many question numbers the question takes up.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('execute_cloze_provider')]
    public function test_execute_cloze(string $qtype, int $length): void {
        global $CFG, $DB;
        if (!\core_component::get_component_directory('qtype_' . $qtype)) {
            $this->markTestSkipped("The $qtype question type is not installed.");
        }
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        set_config('audioformat', 'keep', 'tool_aibridge');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['report']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $bridge = $generator->get_plugin_generator('tool_aibridge');
        $text = $bridge->create_provider(['name' => 'Text', 'contextid' => $coursecontext->id]);
        $speech = $bridge->create_provider(['name' => 'Speech', 'capability' => 'speech', 'contextid' => $coursecontext->id]);

        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => $qtype, 'qlevel' => 'A2', 'qcount' => 2, 'qformat' => '', 'maxtries' => 1,
            'parentcatid' => $category->id, 'subcattype' => 0, 'subcatname' => '', 'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(),
            'promptid' => \tool_aibridge\library\template::find('mod_vocab:toeic-part3')->get_id(),
            'formatid' => \tool_aibridge\library\template::find('mod_vocab:toeic-part3-format')->get_id(),
            'imageid' => 0, 'audioid' => $speech->get_id(), 'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED, 'review' => 0,
        ]);

        // Replies are given last first: the audio of the two lines in each of the two conversations, then the questions.
        $wav = \tool_aibridge\audio::pcm_to_wav(str_repeat("\x01\x00", 2400), 24000);
        for ($i = 0; $i < 4; $i++) {
            \curl::mock_response($wav);
        }
        $cloze = '';
        foreach (['First report', 'Second report'] as $name) {
            $cloze .= "### $name\n<div><p>Questions [[range]]</p><p>[[AUDIO\n" .
                "A=woman (worker)\nB=man (manager)\nA: The report is ready.\nB: Thank you.\n]]</p>\n" .
                "<p>[[Q1]]. What is ready?</p>{1:MCVS: =The report #<b class=\"yes\">Yes</b> ~The lunch #No }\n" .
                "<p>[[Q2]]. Who is speaking?</p>{1:MCVS:=A worker~A driver}\n" .
                "<p>[[Q3]]. What is next?</p>{2:MCVS:=A meeting~A trip}</div>\n";
        }
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $cloze]]]]));

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();
        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        $this->assertSame('multianswer', $log->qformat);

        $questionids = array_map('intval', explode(',', $log->questionids));
        $this->assertCount(2, $questionids);
        foreach ($questionids as $questionid) {
            $question = \question_bank::load_question_data($questionid);
            $this->assertSame($qtype, $question->qtype);
            $this->assertEquals($length, $question->length);
            $this->assertEquals(4, $question->defaultmark);
            $this->assertEquals(FORMAT_HTML, $question->questiontextformat);
            $this->assertCount(3, $question->options->questions);
            $this->assertEquals(3, $DB->count_records('question', ['parent' => $questionid]));
            // The audio has been made, but the number codes have been left alone.
            $this->assertMatchesRegularExpression('/<audio [^>]*>.*\.wav/s', $question->questiontext);
            $this->assertStringContainsString('[[Q3]]. What is next?', $question->questiontext);
            // The subtitles show that the speakers in the conversation were told apart.
            $subtitles = '';
            $fs = get_file_storage();
            foreach ($fs->get_area_files($category->contextid, 'question', 'questiontext', $questionid, 'id', false) as $file) {
                if (pathinfo($file->get_filename(), PATHINFO_EXTENSION) == 'vtt') {
                    $subtitles .= $file->get_content();
                }
            }
            $this->assertStringContainsString('A: The report is ready.', $subtitles);
            $this->assertStringContainsString('B: Thank you.', $subtitles);
            $this->assertStringNotContainsString('[[', $question->name);
            $feedback = array_column($question->options->questions[1]->options->answers, 'feedback');
            $this->assertContains('<b class="yes">Yes</b>', $feedback);
        }
        if ($qtype == 'questionset') {
            $this->assertSame('First report', $DB->get_field('question', 'name', ['id' => min($questionids)]));
        }
    }

    /**
     * A conversation on one line is put on several lines, so that the AI bridge can read it.
     */
    public function test_format_dialogue(): void {
        $this->assertSame(
            "A=woman (customer)\nB=man (staff)\nA: Hello. Is it broken?\nB: Yes, it is.",
            questions::format_dialogue('A=woman (customer) B=man (staff) A: Hello. Is it broken? B: Yes, it is.')
        );
        $this->assertSame("A: Hi.\nB: Hello.", questions::format_dialogue('A: Hi.<br>B: Hello.'));
        $this->assertSame('They are walking to work.', questions::format_dialogue('They are walking to work.'));
        $this->assertSame('Note: one line.', questions::format_dialogue('Note: one line.'));
    }

    /**
     * Questions of a question type that offers itself, e.g. SpeakUp, can be generated.
     */
    public function test_execute_offered_qtype(): void {
        global $CFG, $DB;
        if (!\core_component::get_component_directory('qtype_speakup')) {
            $this->markTestSkipped('SpeakUp is not installed.');
        }
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');

        $this->assertContains('speakup', \mod_vocab\subpluginform::get_offered_question_types());
        $this->assertArrayHasKey('speakup', form::get_question_types());
        set_config('qtypes', 'multichoice', 'vocabtool_questionbank');
        $this->assertSame(['multichoice'], array_keys(form::get_question_types()));

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['weekend']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $text = $generator->get_plugin_generator('tool_aibridge')->create_provider(['contextid' => $coursecontext->id]);
        $prompt = \tool_aibridge\library\template::find('qtype_speakup:speakup-speaking');

        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => 'speakup', 'qlevel' => 'A2', 'qcount' => 1, 'qformat' => '', 'maxtries' => 1,
            'parentcatid' => $category->id, 'subcattype' => 0, 'subcatname' => '', 'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(), 'promptid' => $prompt->get_id(), 'formatid' => 0,
            'imageid' => 0, 'audioid' => 0, 'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED, 'review' => 0,
        ]);
        $gift = "::Weekend plans::[html]<p>Listen to the question, and answer it.</p>{\n" .
            "AUDIO: What are you planning to do this weekend?\n" .
            "TIMELIMIT=45\n" .
            "RUBRIC=Give a score out of 100.\\nThen give one suggestion.\n" .
            "TARGETPHRASE=(\"this weekend\", 20%, /1, partial, nocase)\n" .
            "#### <p>This weekend, I'm going to visit my grandparents.</p>\n}";
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $gift]]]]));

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        // The prompt used SpeakUp's own output format.
        $this->assertStringContainsString('AUDIO: audio-prompt', $log->prompt);
        $question = $DB->get_record('question', ['id' => (int) trim($log->questionids)], '*', MUST_EXIST);
        $this->assertSame('speakup', $question->qtype);
        $options = $DB->get_record('qtype_speakup_options', ['questionid' => $question->id], '*', MUST_EXIST);
        $this->assertSame('What are you planning to do this weekend?', $options->prompttranscript);
        $this->assertEquals(45, $options->timelimitinseconds);
    }

    /**
     * Multiple-choice questions are imported even if the AI omits the braces around the answers.
     */
    public function test_execute_missing_braces(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['travel']);
        $coursecontext = \context_course::instance($course->id);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $text = $generator->get_plugin_generator('tool_aibridge')->create_provider(['contextid' => $coursecontext->id]);
        $prompt = \tool_aibridge\library\template::find('mod_vocab:toeic-part1');
        $format = \tool_aibridge\library\template::find('mod_vocab:toeic-part1-format');

        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => 'multichoice', 'qlevel' => 'A2', 'qcount' => 2, 'qformat' => '', 'maxtries' => 1,
            'parentcatid' => $category->id, 'subcattype' => 0, 'subcatname' => '', 'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(), 'promptid' => $prompt->get_id(), 'formatid' => $format->get_id(),
            'imageid' => 0, 'audioid' => 0, 'videoid' => 0,
            'status' => tool::TASKSTATUS_QUEUED, 'review' => 0,
        ]);
        $gift = '';
        foreach (['one' => 'an airport', 'two' => 'a bus stop'] as $name => $place) {
            $gift .= "::travel-scene-$name::  \n<p>Select the statement that best describes the photograph.</p>  \n" .
                "[[IMAGE A photorealistic image of two adults at $place.]]\n\n" .
                "    =[[AUDIO They are at $place.]] #<span lang=\"en\" class=\"multilang\">They are at $place.</span>" .
                "<span lang=\"ja\" class=\"multilang\">正解です。</span>\n" .
                "    ~[[AUDIO They are at a hotel.]] #<span lang=\"en\" class=\"multilang\">No; look again.</span>\n" .
                "    ~[[AUDIO They are driving a car.]] #<span lang=\"en\" class=\"multilang\">There is no car.</span>\n" .
                "    ~[[AUDIO They are eating.]] #<span lang=\"en\" class=\"multilang\">There is no food.</span>\n\n";
        }
        \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $gift]]]]));

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        // The prompt has a complete example, with braces.
        $this->assertStringContainsString('::office-printer::', $log->prompt);

        $questionids = array_map('intval', explode(',', $log->questionids));
        $this->assertCount(2, $questionids);
        foreach ($questionids as $questionid) {
            $question = $DB->get_record('question', ['id' => $questionid], '*', MUST_EXIST);
            $this->assertSame('multichoice', $question->qtype);
            $this->assertStringNotContainsString('AUDIO', $question->questiontext);
            $answers = array_values($DB->get_records('question_answers', ['question' => $questionid], 'id'));
            $this->assertCount(4, $answers);
            $this->assertEquals([1, 0, 0, 0], array_map(fn($answer) => (float) $answer->fraction, $answers));
            $this->assertStringContainsString('<span lang="en" class="multilang">', $answers[0]->feedback);
        }
    }

    /**
     * The good examples in the multiple-choice formats can be imported, and they follow their own advice.
     *
     * @dataProvider format_examples_provider
     * @param string $promptname
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('format_examples_provider')]
    public function test_format_examples(string $promptname): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');
        $rendering = \tool_aibridge\library::render(
            $promptname,
            \context_system::instance(),
            get_admin()->id,
            ['vocabulary-item' => 'travel'],
            'multichoice'
        );
        $this->assertSame([], $rendering->get_errors());
        $this->assertSame([], $rendering->get_warnings());
        [, $examples] = explode('Here are two good questions.', $rendering->get_text());
        [$good, $bad] = preg_split('/Here are \w+ bad questions\./', $examples);
        // The bad examples are not in GIFT format, so that the AI does not copy them.
        $this->assertStringNotContainsString('::', $bad);

        $gift = (new questions())->fix_gift('multichoice', $good);
        $this->assertSame(2, preg_match_all('/^::.+?^\}/ums', $gift, $matches));
        foreach ($matches[0] as $match) {
            $question = (new \qformat_gift())->readquestion(explode("\n", $match));
            $this->assertSame('multichoice', $question->qtype);
            $this->assertCount(4, $question->answer);
            $this->assertEquals([1, 0, 0, 0], $question->fraction);
            $this->assertCount(4, array_filter(array_column($question->feedback, 'text')));
            // The correct answer is not given away by its length.
            $lengths = array_map('core_text::strlen', array_column($question->answer, 'text'));
            if ($promptname === 'tool_aibridge:generate-questions') {
                $this->assertLessThan(max($lengths), $lengths[0]);
            }
        }
    }

    /**
     * The new questions are reviewed before their media is made, and a review that fails does not stop the task.
     */
    public function test_execute_aireview(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        set_config('requirepolicy', 0, 'tool_aibridge');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $words = $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['decide']);
        $category = \mod_vocab\question_banks::get_default_category($course);
        $this->setUser($teacher);
        $text = $generator->get_plugin_generator('tool_aibridge')
            ->create_provider(['contextid' => \context_course::instance($course->id)->id]);
        $logid = tool::insert_log([
            'userid' => $teacher->id, 'vocabid' => $vocab->id, 'wordid' => key($words),
            'qtype' => 'multichoice', 'qlevel' => 'A2', 'qcount' => 2, 'qformat' => '', 'maxtries' => 1,
            'parentcatid' => $category->id, 'subcattype' => 0, 'subcatname' => '', 'tagtypes' => 0, 'tagnames' => '',
            'textid' => $text->get_id(),
            'promptid' => \tool_aibridge\library\template::find('tool_aibridge:generate-questions')->get_id(),
            'status' => tool::TASKSTATUS_QUEUED, 'aireview' => 1,
        ]);

        // Replies are given last first: the reviews of the second and first questions, then the questions.
        $reply = function (string $content): void {
            \curl::mock_response(json_encode(['choices' => [['message' => ['content' => $content]]]]));
        };
        $reply('This is not JSON.');
        $reply('{"options": [{"id": "1a", "reason": "It is natural.", "plausible": true}, {"id": "1b", "plausible": true}]}');
        $reply("::Q1::I can't _____. {\n=decide\n~choose\n}\n\n::Q2::They _____ to go. {\n=decided\n~sang\n}");

        $task = new questions();
        $task->set_userid($teacher->id);
        $task->set_custom_data(['logid' => $logid]);
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $log = tool::get_log($logid);
        $this->assertEquals(tool::TASKSTATUS_COMPLETED, $log->status, $output . $log->error);
        $questionids = array_map('intval', explode(',', $log->questionids));
        $this->assertCount(2, $questionids);
        $results = json_decode($log->aireviewresults, true);
        $this->assertSame($questionids, array_keys($results));
        $this->assertSame(['problems', 'error'], array_column($results, 'status'));
        $this->assertSame('choose', $results[$questionids[0]]['problems'][0]['answer']);
        $this->assertTrue($DB->record_exists('tool_aibridge_log', ['purpose' => 'mod_vocab:review-answers']));

        // The teacher sees the results in the log, and the setting in the form.
        $PAGE->set_url('/mod/vocab/tool/questionbank/index.php', ['id' => $vocab->cmid]);
        $promptid = \tool_aibridge\library\template::find('mod_vocab:toeic-part1')->get_id();
        \mod_vocab\aibridge::save_prompt_defaults($promptid, ['questionreview' => 0, 'aireview' => 0], (int) $teacher->id);
        $promptid = \tool_aibridge\library\template::find('mod_vocab:toeic-part2')->get_id();
        \mod_vocab\aibridge::save_prompt_defaults($promptid, ['questionreview' => 0], (int) $teacher->id);
        $html = tool::create($vocab->id)->get_mform()->render();
        // The AI review is on, unless the teacher turned it off the last time that they used the prompt.
        $this->assertStringContainsString('{&quot;questionreview&quot;:0,&quot;aireview&quot;:0}', $html);
        $this->assertStringContainsString('{&quot;questionreview&quot;:0,&quot;aireview&quot;:1}', $html);
        $this->assertStringContainsString($questionids[0] . ': Please check this question', $html);
        $this->assertStringContainsString('&quot;choose&quot; is also a plausible answer.', $html);
        $this->assertStringContainsString($questionids[1] . ': Not reviewed', $html);
        $this->assertStringContainsString('name="aireview"', $html);
    }

    /**
     * Data for test_format_examples.
     *
     * @return array
     */
    public static function format_examples_provider(): array {
        return [
            'general' => ['tool_aibridge:generate-questions'],
            'TOEIC Part 5' => ['mod_vocab:toeic-part5'],
        ];
    }

    /**
     * Missing braces are added only where they are needed.
     *
     * @dataProvider fix_gift_braces_provider
     * @param string $text
     * @param string $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('fix_gift_braces_provider')]
    public function test_fix_gift_braces(string $text, string $expected): void {
        $this->assertSame($expected, trim((new questions())->fix_gift('multichoice', $text)));
    }

    /**
     * Data for test_fix_gift_braces.
     *
     * @return array
     */
    public static function fix_gift_braces_provider(): array {
        $good = "::Q1::Text {\n=a #Yes.\n~b #No.\n}";
        $cutshort = "::Q1::Text {\n=a #Yes.\n~b #N";
        $three = "::Q1::Text {\n=a #Yes.\n~b #No.\n~c #No.";
        $four = "$three\n~d #No.";
        $bilingual = "$three\n~d #<span lang=\"en\">No.</span><span lang=\"ja\">違います。</span>";
        return [
            'both braces' => [$good, $good],
            'no braces' => ["::Q1::Text\n=a #Yes.\n~b #No.", $good],
            'no opening brace' => ["::Q1::Text\n=a #Yes.\n~b #No.\n}", $good],
            'only the second question has braces' => ["::Q1::Text\n=a #Yes.\n~b #No.\n\n$good", "$good\n\n$good"],
            'only the first question has braces' => ["$good\n\n::Q1::Text\n=a #Yes.\n~b #No.", "$good\n\n$good"],
            'escaped brace in the text' => ["::Q1::A \\{ B\n=a\n~b", "::Q1::A \\{ B {\n=a\n~b\n}"],
            'reply cut short' => [$cutshort, $cutshort],
            'no closing brace' => [$four, "$four\n}"],
            'no closing brace, after a similar question' => ["$four\n}\n\n$four", "$four\n}\n\n$four\n}"],
            'no closing brace, before another question' => ["$four\n\n$four\n}", "$four\n}\n\n$four\n}"],
            'no closing brace, bilingual feedback' => [$bilingual, str_replace('="', '\\="', $bilingual) . "\n}"],
            'cut short in the feedback' => ["$three\n~d #No, it", "$three\n~d #No, it"],
            'cut short in an HTML tag' => ["$three\n~d #No.</sp", "$three\n~d #No.</sp"],
            'cut short between answers' => ["$four\n}\n\n$three", "$four\n}\n\n$three"],
            'no answers' => ['::Q1::Text', '::Q1::Text'],
        ];
    }
}
