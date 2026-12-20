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

namespace vocabtool_dictionary;

use core_form\external\dynamic_form;
use mod_vocab\dictionary;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabtool_dictionary\itemform::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\vocabtool_dictionary\tool::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_vocab\dictionary::class)]
/**
 * Tests for adding items to dictionary entries, and editing them, in the item form.
 *
 * @package    vocabtool_dictionary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabtool_dictionary\itemform
 * @covers     \vocabtool_dictionary\tool
 * @covers     \mod_vocab\dictionary
 */
final class items_test extends \advanced_testcase {
    /** @var \stdClass the activity */
    protected $vocab;

    /** @var \context_module the activity's context */
    protected $context;

    /** @var \stdClass a teacher in the activity's course */
    protected $teacher;

    /** @var \stdClass a manager in the activity's course */
    protected $manager;

    /** @var int the id of the word "apples", whose entry has one sense, made by AI */
    protected $wordid;

    /** @var int the id of the word "pear", which has no entry */
    protected $pearid;

    /**
     * Make an activity with the words "apples", which has an entry, and "pear", which has none.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->manager = $generator->create_and_enrol($course, 'manager');
        $this->vocab = $generator->create_module('vocab', ['course' => $course->id, 'wordlang' => 'en', 'glosslang' => 'ja']);
        $this->context = \context_module::instance($this->vocab->cmid);
        $vocabgenerator = $generator->get_plugin_generator('mod_vocab');
        $words = $vocabgenerator->add_words($this->vocab->id, ['apples', 'pear']);
        $this->wordid = (int) array_search('apples', $words);
        $this->pearid = (int) array_search('pear', $words);
        $vocabgenerator->create_dictionary_sense([
            'word' => 'apples', 'lemma' => 'apple', 'meaning' => 'a round fruit',
            'definition' => 'A round fruit.', 'gloss' => 'りんご', 'sample' => 'I like apples.', 'form' => 'apples',
            'translation' => '私はりんごが好きです。',
        ]);
    }

    /**
     * Submit the item form in the same way as the popup on the "Edit dictionary" page.
     *
     * @param array $data the form's fields.
     * @return array the result of the dynamic_form web service function.
     */
    protected function submit(array $data): array {
        $_POST['sesskey'] = sesskey();
        $data += ['id' => $this->vocab->cmid, 'wordid' => $this->wordid, 'itemid' => 0, 'parentid' => 0,
            'status' => dictionary::STATUS_DRAFT, 'sesskey' => sesskey(), '_qf__vocabtool_dictionary_itemform' => 1];
        return dynamic_form::execute(itemform::class, http_build_query($data, '', '&'));
    }

    /**
     * Get the entry of a word.
     *
     * @param int $wordid
     * @return array
     */
    protected function get_entry(int $wordid): array {
        return dictionary::get_entries([$wordid])[$wordid];
    }

    /**
     * A teacher adds a related word to a sense, and changes it. The same one cannot be added twice.
     */
    public function test_related(): void {
        global $DB;
        $this->setUser($this->teacher);
        $senseid = $this->get_entry($this->wordid)['senses'][0]['id'];
        $data = ['kind' => 'related', 'parentid' => $senseid, 'relation' => 'synonym', 'text' => 'pome'];
        $this->assertTrue($this->submit($data)['submitted']);
        $this->assertFalse($this->submit(['text' => 'Pome'] + $data)['submitted']);
        $this->assertFalse($this->submit(['relation' => 'other'] + $data)['submitted']);
        $this->assertTrue($this->submit(['relation' => 'family', 'text' => 'pear'] + $data)['submitted']);

        // The word "pear" was in the dictionary already, but now it has a lemma.
        $related = $this->get_entry($this->wordid)['senses'][0]['related'];
        $this->assertSame(['pome', 'pear'], array_column($related, 'text'));
        $this->assertSame(['synonym', 'family'], array_column($related, 'relation'));
        $this->assertSame(['en', 'en'], array_column($related, 'lang'));
        $this->assertSame(dictionary::get_teacher_source_id(), $related[0]['sourceid']);
        $this->assertSame([$this->wordid => 7], dictionary::count_drafts([$this->wordid]));

        $data = ['kind' => 'related', 'itemid' => $related[0]['id'], 'relation' => 'antonym', 'text' => 'pome'];
        $this->assertTrue($this->submit($data)['submitted']);
        $related = $this->get_entry($this->wordid)['senses'][0]['related'];
        $this->assertSame(['antonym', 'family'], array_column($related, 'relation'));
        $this->assertSame(2, $DB->count_records('vocab_relationships'));

        // Related words are approved with the other items, and can be exported.
        $this->setUser($this->manager);
        $this->assertSame(7, tool::approve_drafts((int) $this->vocab->id, $this->context));
        $result = external\get_entries::execute((int) $this->vocab->id, [$this->wordid]);
        $result = \core_external\external_api::clean_returnvalue(external\get_entries::execute_returns(), $result);
        $entry = reset($result);
        $entry = $entry['senses'] ?? $entry[0]['senses'];
        $this->assertSame('Antonym', $entry[0]['related'][0]['relationname']);
        $this->assertTrue($entry[0]['related'][0]['isapproved']);
    }

    /**
     * A teacher adds a definition, a gloss, a sample and its translation to a sense,
     * and they get the teacher source.
     */
    public function test_add_items(): void {
        global $DB;
        $this->setUser($this->teacher);
        $sense = $this->get_entry($this->wordid)['senses'][0];

        $result = $this->submit(['kind' => 'definition', 'parentid' => $sense['id'], 'text' => ' A fruit. ', 'level' => 'A2']);
        $this->assertTrue($result['submitted']);
        $this->assertEquals($this->get_entry($this->wordid)['lemmaid'], json_decode($result['data'])->lemmaid);
        $this->submit(['kind' => 'gloss', 'parentid' => $sense['id'], 'text' => 'pomme', 'lang' => 'fr']);
        $this->submit(['kind' => 'sample', 'parentid' => $sense['id'], 'text' => 'An apple a day.', 'form' => 'apple']);

        $sense = $this->get_entry($this->wordid)['senses'][0];
        $this->assertSame(['A round fruit.', 'A fruit.'], array_column($sense['definitions'], 'text'));
        $this->assertSame(['en', 'A2'], [$sense['definitions'][1]['lang'], $sense['definitions'][1]['level']]);
        $this->assertSame(['ja', 'fr'], array_column($sense['glosses'], 'lang'));
        $this->assertSame(['apples', 'apple'], array_column($sense['samples'], 'form'));
        $teacherid = dictionary::get_teacher_source_id();
        $this->assertSame($teacherid, $sense['definitions'][1]['sourceid']);
        $this->assertNotSame($teacherid, $sense['definitions'][0]['sourceid']);
        $this->assertSame('teacher', $DB->get_field('vocab_sources', 'sourcetype', ['id' => $teacherid]));

        $sampleid = $sense['samples'][1]['id'];
        $this->submit(['kind' => 'translation', 'parentid' => $sampleid, 'text' => '一日一個のりんご。', 'lang' => 'ja']);
        $sample = $this->get_entry($this->wordid)['senses'][0]['samples'][1];
        $this->assertSame('一日一個のりんご。', $sample['translations'][0]['text']);

        // The text is needed.
        $result = $this->submit(['kind' => 'definition', 'parentid' => $sense['id'], 'text' => '  ']);
        $this->assertFalse($result['submitted']);
    }

    /**
     * A sense added to a word that has no entry makes the word its own lemma.
     * A sense with the same part of speech and meaning as another cannot be added.
     */
    public function test_add_sense(): void {
        $this->setUser($this->teacher);
        $data = ['kind' => 'sense', 'parentid' => $this->pearid, 'wordid' => $this->pearid,
            'pos' => 'NOUN', 'text' => 'a sweet fruit', 'level' => 'A2'];
        $this->assertTrue($this->submit($data)['submitted']);
        $entry = $this->get_entry($this->pearid);
        $this->assertSame('pear', $entry['lemma']);
        $sense = $entry['senses'][0];
        $actual = [$sense['pos'], $sense['sensenum'], $sense['text'], $sense['lang'], $sense['level']];
        $this->assertSame(['NOUN', 1, 'a sweet fruit', 'en', 'A2'], $actual);

        $data['text'] = 'A Sweet Fruit';
        $this->assertFalse($this->submit($data)['submitted']);
        $data['pos'] = 'ADJ';
        $this->assertTrue($this->submit($data)['submitted']);
        $this->assertCount(2, $this->get_entry($this->pearid)['senses']);
    }

    /**
     * Editing an item changes its text and its source; changing only its status keeps its source.
     * A sense moved to another part of speech gets a number for it, and the others are numbered again.
     */
    public function test_edit_items(): void {
        $this->setUser($this->teacher);
        $lemmaid = $this->get_entry($this->wordid)['lemmaid'];
        $teacherid = dictionary::get_teacher_source_id();
        $item = ['status' => dictionary::STATUS_DRAFT, 'pos' => 'NOUN', 'level' => 'A1'];
        $second = dictionary::save_item('sense', 0, $lemmaid, $item + ['text' => 'a tree'], $teacherid);
        $third = dictionary::save_item('sense', 0, $lemmaid, $item + ['text' => 'a city'], $teacherid);
        $this->assertSame([1, 2, 3], array_column($this->get_entry($this->wordid)['senses'], 'sensenum'));

        $first = $this->get_entry($this->wordid)['senses'][0];
        $this->assertTrue($this->submit(['kind' => 'sense', 'itemid' => $first['id'], 'pos' => 'VERB',
            'text' => 'to pick apples', 'level' => 'B1'])['submitted']);
        $senses = $this->get_entry($this->wordid)['senses'];
        $actual = array_map(fn($s) => [$s['pos'], $s['sensenum'], $s['text']], $senses);
        $this->assertSame([['NOUN', 1, 'a tree'], ['NOUN', 2, 'a city'], ['VERB', 1, 'to pick apples']], $actual);
        $this->assertSame([$second->id, $third->id, $first['id']], array_column($senses, 'id'));
        $this->assertSame($teacherid, $senses[2]['sourceid']);

        // Only the status of the AI's definition changes, so it keeps its source.
        $definition = $senses[2]['definitions'][0];
        $this->assertTrue($this->submit(['kind' => 'definition', 'itemid' => $definition['id'],
            'text' => $definition['text'], 'level' => $definition['level'], 'status' => dictionary::STATUS_REJECTED])['submitted']);
        $after = $this->get_entry($this->wordid)['senses'][2]['definitions'][0];
        $this->assertSame([dictionary::STATUS_REJECTED, $definition['sourceid']], [$after['status'], $after['sourceid']]);

        // The word form of a sample can be changed or removed.
        $sample = $senses[2]['samples'][0];
        $this->submit(['kind' => 'sample', 'itemid' => $sample['id'], 'text' => $sample['text'], 'form' => '']);
        $this->assertSame('', $this->get_entry($this->wordid)['senses'][2]['samples'][0]['form']);
    }

    /**
     * A teacher cannot approve an item, or change an approved one, and items can only be changed
     * in an activity whose words have them. An item is only found as its own kind.
     */
    public function test_permissions(): void {
        $sense = $this->get_entry($this->wordid)['senses'][0];
        $this->setUser($this->teacher);
        $menu = tool::get_status_menu($this->context, dictionary::STATUS_DRAFT);
        $this->assertSame([dictionary::STATUS_DRAFT, dictionary::STATUS_REJECTED], array_keys($menu));
        $result = $this->submit(['kind' => 'definition', 'parentid' => $sense['id'], 'text' => 'A fruit.',
            'status' => dictionary::STATUS_APPROVED]);
        $this->assertFalse($result['submitted']);

        $this->setUser($this->manager);
        $this->assertCount(3, tool::get_status_menu($this->context, dictionary::STATUS_DRAFT));
        $result = $this->submit(['kind' => 'definition', 'parentid' => $sense['id'], 'text' => 'A fruit.',
            'status' => dictionary::STATUS_APPROVED]);
        $this->assertTrue($result['submitted']);
        $definition = $this->get_entry($this->wordid)['senses'][0]['definitions'][1];
        $this->assertSame(dictionary::STATUS_APPROVED, $definition['status']);

        $this->setUser($this->teacher);
        try {
            tool::save_item($this->vocab, $this->context, 'definition', $definition['id'], 0, ['text' => 'Changed.']);
            $this->fail('A teacher should not be able to change an approved item.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('dictionary:approve', 'vocabtool_dictionary'), $e->getMessage());
        }

        $glossid = $sense['glosses'][0]['id'];
        try {
            tool::get_form_item($this->vocab->id, 'definition', $glossid, 0);
            $this->fail('A gloss should not be found as a definition.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_itemnotfound', $e->errorcode);
        }

        $other = $this->getDataGenerator()->create_module('vocab', ['course' => $this->vocab->course]);
        $this->expectException(\moodle_exception::class);
        tool::get_form_item($other->id, 'sample', 0, $sense['samples'][0]['id']);
    }

    /**
     * The entries have Edit and Add links for a teacher, but not on approved items.
     */
    public function test_export_links(): void {
        global $PAGE;
        $this->setUser($this->teacher);
        $entry = tool::export_entries($this->context, [$this->wordid])[$this->wordid];
        $this->assertTrue($entry['canadd']);
        $this->assertSame((int) $this->vocab->cmid, $entry['cmid']);
        $sense = $entry['senses'][0];
        $this->assertSame(['sense', true], [$sense['kind'], $sense['canedit']]);
        $this->assertSame('gloss', $sense['glosses'][0]['kind']);
        $this->assertSame('translation', $sense['samples'][0]['translations'][0]['kind']);

        $PAGE->set_context($this->context);
        $html = $PAGE->get_renderer('core')->render_from_template('vocabtool_dictionary/entry', $entry);
        $this->assertStringContainsString('kind=translation&amp;parentid=' . $sense['samples'][0]['id'], $html);
        $this->assertStringContainsString('kind=sense&amp;parentid=' . $this->wordid, $html);
        $this->assertStringContainsString('kind=gloss&amp;itemid=' . $sense['glosses'][0]['id'], $html);

        tool::set_item_status($this->vocab->id, $this->context, 'sense', $sense['id'], dictionary::STATUS_REJECTED);
        $this->setAdminUser();
        tool::set_item_status($this->vocab->id, $this->context, 'sense', $sense['id'], dictionary::STATUS_APPROVED);
        $this->setUser($this->teacher);
        $entry = tool::export_entries($this->context, [$this->wordid])[$this->wordid];
        $this->assertFalse($entry['senses'][0]['canedit']);
    }
}
