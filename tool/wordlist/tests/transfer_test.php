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

namespace vocabtool_wordlist;

use mod_vocab\dictionary;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * Tests for exporting and importing word lists.
 *
 * @package    vocabtool_wordlist
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabtool_wordlist\exporter
 * @covers     \vocabtool_wordlist\importer
 */
final class transfer_test extends \advanced_testcase {
    /** The start of an MP3 file. */
    const AUDIO = "ID3\x03\x00\x00\x00\x00\x00\x00\xFF\xFB\x90\x00\x00\x01\x02\x03";

    /** @var \stdClass the course. */
    protected $course;

    /** @var \stdClass the activity whose words are exported. */
    protected $vocab;

    /**
     * Make an activity with a word that has a full dictionary entry, another form of it, and a word without an entry.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->vocab = $this->make_activity();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_vocab');
        $words = $generator->add_words($this->vocab->id, ['ran', 'run', 'R&D']);
        dictionary::get_word_lemmaid(array_search('R&D', $words), 'en');
        $sense = ['lemma' => 'run', 'pos' => 'VERB', 'meaning' => 'move fast', 'level' => 'A1', 'form' => 'ran'];
        $sense += ['definition' => 'To move fast & far.', 'gloss' => '走る', 'translation' => '彼は走った。'];
        $generator->create_dictionary_sense(['word' => 'ran', 'sample' => 'He ran.', 'synonym' => 'dash'] + $sense);
        $generator->create_dictionary_sense(['word' => 'run', 'sample' => 'She ran.'] + $sense);
        $DB->set_field('vocab_definitions', 'status', dictionary::STATUS_APPROVED, []);

        // Add audio to the first word and the first sample, and a pronunciation as text.
        $wordid = array_search('ran', $words);
        foreach (['', '/ræn/'] as $phonetic) {
            $id = $DB->insert_record('vocab_pronunciations', (object) [
                'wordid' => $wordid,
                'langid' => dictionary::get_langid('en'),
                'notation' => ($phonetic ? 'ipa' : ''),
                'phonetic' => $phonetic,
                'fileid' => 0,
                'status' => dictionary::STATUS_APPROVED,
            ]);
            if ($phonetic === '') {
                $file = $this->make_audio(pronunciation::AREA_WORD, $id, 'ran');
                $DB->set_field('vocab_pronunciations', 'fileid', $file->get_id(), ['id' => $id]);
            }
        }
        $sampleid = (int) $DB->get_field('vocab_samples', 'MIN(id)', ['originalid' => 0]);
        $this->make_audio(pronunciation::AREA_SAMPLE, $sampleid, 'He ran.');
    }

    /**
     * Make an activity, with no words.
     *
     * @return \stdClass
     */
    protected function make_activity(): \stdClass {
        return $this->getDataGenerator()->create_module('vocab', ['course' => $this->course->id, 'wordlang' => 'en']);
    }

    /**
     * Make an audio file.
     *
     * @param string $filearea
     * @param int $itemid
     * @param string $text
     * @return \stored_file
     */
    protected function make_audio(string $filearea, int $itemid, string $text): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => SYSCONTEXTID,
            'component' => 'mod_vocab',
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => pronunciation::get_basename($text) . '.mp3',
        ], self::AUDIO);
    }

    /**
     * Export an activity's words.
     *
     * @param \stdClass $vocab
     * @param bool $audio
     * @param int[]|null $wordids
     * @return string the content of the file.
     */
    protected function export(\stdClass $vocab, bool $audio = true, ?array $wordids = null): string {
        $path = make_request_directory() . '/wordlist.xml';
        (new exporter((int) $vocab->id, $audio))->export($path, $wordids);
        return file_get_contents($path);
    }

    /**
     * Import a file into an activity.
     *
     * @param \stdClass $vocab
     * @param string $content
     * @return \stdClass
     */
    protected function import(\stdClass $vocab, string $content): \stdClass {
        return (new importer((int) $vocab->id, \context_module::instance($vocab->cmid), 'words.xml'))->import($content);
    }

    /**
     * Delete the whole dictionary, as if this were another site.
     */
    protected function delete_dictionary(): void {
        global $DB;
        $tables = ['vocab_words', 'vocab_lemmas', 'vocab_sample_words', 'vocab_sources', 'vocab_word_instances'];
        foreach (array_merge($tables, dictionary::get_item_tables()) as $table) {
            $DB->delete_records($table);
        }
        get_file_storage()->delete_area_files(SYSCONTEXTID, 'mod_vocab');
    }

    /**
     * Count the records in the tables of the dictionary.
     *
     * @return int[]
     */
    protected function count_dictionary(): array {
        global $DB;
        $counts = [];
        foreach (array_merge(['vocab_words', 'vocab_lemmas', 'vocab_sample_words'], dictionary::get_item_tables()) as $table) {
            $counts[$table] = $DB->count_records($table);
        }
        $counts['files'] = $DB->count_records('files', ['component' => 'mod_vocab']);
        return $counts;
    }

    /**
     * On a site that does not have the words, everything in the file is added, as it was.
     */
    public function test_round_trip(): void {
        $file = $this->export($this->vocab);
        $before = $this->count_dictionary();
        $this->delete_dictionary();

        $vocab = $this->make_activity();
        $result = $this->import($vocab, $file);
        $this->assertSame(['ran', 'run', 'R&D'], $result->words);
        $this->assertSame([
            'senses' => 1,
            'definitions' => 1,
            'glosses' => 1,
            'samples' => 2,
            'translations' => 1,
            'related' => 1,
            'pronunciations' => 1,
            'audio' => 2,
        ], array_replace($result->counts, ['translations' => 1]));
        $this->assertSame(0, $result->drafts);
        $this->assertSame($before, $this->count_dictionary());
        $this->assertSame($file, $this->export($vocab));
    }

    /**
     * Words can be chosen, and audio, rejected items and removed words are left out.
     */
    public function test_export_options(): void {
        global $DB;
        $this->assertSame(2, substr_count($this->export($this->vocab), '<audio '));
        $file = $this->export($this->vocab, false);
        $this->assertStringNotContainsString('<audio', $file);
        $this->assertStringContainsString('/ræn/', $file);
        $this->assertSame(1, substr_count($file, '<sense '));

        $DB->set_field('vocab_definitions', 'status', dictionary::STATUS_REJECTED, ['deftype' => dictionary::DEFTYPE_GLOSS]);
        $this->assertStringNotContainsString('走る', $this->export($this->vocab));

        $wordid = $DB->get_field('vocab_words', 'id', ['word' => 'run']);
        $xml = simplexml_load_string($this->export($this->vocab, false, [$wordid]));
        $this->assertCount(1, $xml->word);
        $this->assertSame('run', (string) $xml->word->text);

        $DB->set_field('vocab_word_instances', 'enabled', 0, ['wordid' => $wordid]);
        $this->assertCount(2, simplexml_load_string($this->export($this->vocab, false))->word);
    }

    /**
     * Only what is missing is added, and nothing that is there is changed.
     */
    public function test_import_missing(): void {
        global $DB;
        $file = $this->export($this->vocab);
        $before = $this->count_dictionary();

        // Everything is there already.
        $result = $this->import($this->vocab, $file);
        $this->assertSame([], $result->words);
        $this->assertSame(3, $result->found);
        $this->assertSame(0, array_sum($result->counts));
        $this->assertSame($before, $this->count_dictionary());

        // A teacher here rejected the definition, changed the gloss, and deleted a sample and the word's audio.
        $DB->set_field('vocab_definitions', 'status', dictionary::STATUS_REJECTED, ['deftype' => dictionary::DEFTYPE_DEFINITION]);
        $DB->set_field('vocab_definitions', 'definition', '駆ける', ['deftype' => dictionary::DEFTYPE_GLOSS]);
        $DB->delete_records_select('vocab_samples', 'originalid = 0 AND ' . $DB->sql_like('sample', '?'), ['She%']);
        $DB->delete_records('vocab_pronunciations', ['notation' => '']);
        $result = $this->import($this->vocab, $file);
        $this->assertSame(
            ['glosses' => 1, 'samples' => 1, 'audio' => 1],
            array_diff_key(array_filter($result->counts), ['translations' => 1])
        );
        $this->assertEquals(
            dictionary::STATUS_REJECTED,
            $DB->get_field('vocab_definitions', 'status', ['deftype' => dictionary::DEFTYPE_DEFINITION])
        );
        $this->assertTrue($DB->record_exists('vocab_definitions', ['definition' => '駆ける']));
    }

    /**
     * Items that a teacher imports are drafts, and without permission to edit the dictionary, only words are added.
     */
    public function test_import_permissions(): void {
        global $DB;
        $file = $this->export($this->vocab);
        $this->delete_dictionary();
        $vocab = $this->make_activity();
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $context = \context_module::instance($vocab->cmid);
        assign_capability('vocabtool/dictionary:edit', CAP_PROHIBIT, $roleid, $context->id);
        $result = $this->import($vocab, $file);
        $this->assertFalse($result->canedit);
        $this->assertCount(3, $result->words);
        $this->assertSame(0, $DB->count_records('vocab_senses'));

        assign_capability('vocabtool/dictionary:edit', CAP_ALLOW, $roleid, $context->id, true);
        $result = $this->import($vocab, $file);
        $this->assertSame(3, $result->found);
        $this->assertSame(1, $result->counts['senses']);
        $this->assertGreaterThan(0, $result->drafts);
        foreach (['vocab_senses', 'vocab_definitions', 'vocab_samples', 'vocab_pronunciations'] as $table) {
            $this->assertSame(0, $DB->count_records($table, ['status' => dictionary::STATUS_APPROVED]));
        }
        $this->assertSame('words.xml', $DB->get_field('vocab_sources', 'name', ['sourcetype' => dictionary::SOURCE_IMPORT]));
    }

    /**
     * A word stays with its own entry on this site, and gets its lemma from the file if it has no entry.
     */
    public function test_import_lemmas(): void {
        global $DB;
        $file = $this->export($this->vocab, false);
        $this->delete_dictionary();
        $langid = dictionary::get_langid('en');
        $lemmaid = $DB->insert_record('vocab_lemmas', (object) ['langid' => $langid, 'lemma' => 'ran']);
        $wordid = $DB->insert_record('vocab_words', (object) ['lemmaid' => $lemmaid, 'word' => 'ran']);

        $vocab = $this->make_activity();
        $this->import($vocab, $file);
        $this->assertSame(1, $DB->count_records('vocab_words', ['word' => 'ran']));
        $lemmaid = $DB->get_field('vocab_words', 'lemmaid', ['id' => $wordid]);
        $this->assertSame('run', $DB->get_field('vocab_lemmas', 'lemma', ['id' => $lemmaid]));
    }

    /**
     * Files that are not word lists are refused, and files that only claim to be audio are ignored.
     */
    public function test_bad_files(): void {
        global $DB;
        $files = [
            'error_notwordlistfile' => ['', 'cat', '<GLOSSARY></GLOSSARY>', '<!DOCTYPE a><vocabwordlist version="1"/>'],
            'error_newerwordlistfile' => ['<vocabwordlist version="99"/>'],
        ];
        foreach ($files as $error => $contents) {
            foreach ($contents as $content) {
                try {
                    $this->import($this->vocab, $content);
                    $this->fail("This file should be refused: $content");
                } catch (\moodle_exception $e) {
                    $this->assertSame($error, $e->errorcode);
                }
            }
        }
        $audio = base64_encode('<html><script>alert(1)</script></html>');
        foreach (['mp3', 'html'] as $type) {
            $result = $this->import($this->vocab, '<vocabwordlist version="1"><word lang="en"><text>zebra</text>' .
                "<pronunciation><audio type=\"$type\">$audio</audio></pronunciation></word></vocabwordlist>");
            $this->assertSame(0, $result->counts['audio']);
        }
        $this->assertContains('zebra', array_column(progress::create($this->vocab->id)->get_words(), 'word'));
    }
}
