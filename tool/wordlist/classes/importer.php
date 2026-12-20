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
use mod_vocab\pronunciation;

/**
 * Add words, with their dictionary entries, to a Vocabulary activity from an XML file
 * that the exporter class wrote.
 *
 * Only what is missing is added: an item that is there already is never changed, whatever its
 * status, so an item that was rejected on this site is not added again. New items are drafts,
 * unless they were approved and the user is allowed to approve items here too.
 *
 * @package    vocabtool_wordlist
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** The types of audio file that can be imported. */
    const AUDIO_TYPES = ['mp3', 'wav', 'ogg', 'oga', 'opus', 'm4a', 'aac', 'flac'];

    /** @var \stdClass the activity's record. */
    protected $vocab;

    /** @var bool whether the user can add items to the dictionary. */
    protected $canedit;

    /** @var bool whether the user can approve items in the dictionary. */
    protected $canapprove;

    /** @var int the source of the new items, or 0 if it is not needed yet. */
    protected $sourceid = 0;

    /** @var string the name of the file. */
    protected $filename;

    /** @var int[] how many of each kind of item were added. */
    protected $counts;

    /**
     * Constructor.
     *
     * @param int $vocabid
     * @param \context $context the activity's context.
     * @param string $filename the name of the file, which is the source of the new items.
     */
    public function __construct(int $vocabid, \context $context, string $filename) {
        global $DB;
        $this->vocab = $DB->get_record('vocab', ['id' => $vocabid], '*', MUST_EXIST);
        $this->canedit = has_capability('vocabtool/dictionary:edit', $context);
        $this->canapprove = has_capability('vocabtool/dictionary:approve', $context);
        $this->filename = $filename;
    }

    /**
     * Add the words and items of a file. If anything goes wrong, nothing is added.
     *
     * @param string $content the content of the file.
     * @return \stdClass words (the words added to the word list), found (how many words were in it already),
     *      counts (kind of item => how many were added), drafts (how many approved items became drafts)
     *      and canedit (if false, only words were added).
     * @throws \moodle_exception if the file is not a word list.
     */
    public function import(string $content): \stdClass {
        global $DB;

        // A document type is never needed, and could define harmful entities.
        $xml = false;
        if (stripos($content, '<!DOCTYPE') === false) {
            $errors = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($errors);
        }
        if ($xml === false || $xml->getName() !== exporter::ROOT) {
            throw new \moodle_exception('error_notwordlistfile', 'vocabtool_wordlist');
        }
        if ((int) $xml['version'] > exporter::VERSION) {
            throw new \moodle_exception('error_newerwordlistfile', 'vocabtool_wordlist');
        }

        $this->counts = array_fill_keys([
            'senses', 'definitions', 'glosses', 'samples', 'translations', 'related', 'pronunciations', 'audio', 'drafts',
        ], 0);
        $result = (object) ['words' => [], 'found' => 0, 'canedit' => $this->canedit];

        $transaction = $DB->start_delegated_transaction();
        foreach ($xml->word as $node) {
            $word = self::get_text($node->text, 255);
            if ($word === '') {
                continue;
            }
            [$wordid, $lemmaid] = $this->get_word($node, $word);
            if ($this->add_to_list($wordid)) {
                $result->words[] = $word;
            } else {
                $result->found++;
            }
            if ($this->canedit) {
                $this->import_pronunciations($node, $wordid, $word, 0);
                foreach ($node->sense as $sense) {
                    $this->import_sense($sense, $wordid, $word, $lemmaid);
                }
            }
        }
        $transaction->allow_commit();

        $result->drafts = $this->counts['drafts'];
        unset($this->counts['drafts']);
        $result->counts = $this->counts;
        return $result;
    }

    /**
     * Find a word and its lemma in the dictionary, or add them.
     *
     * @param \SimpleXMLElement $node
     * @param string $text the word
     * @return int[] [word id, lemma id]
     */
    protected function get_word(\SimpleXMLElement $node, string $text): array {
        global $DB;
        $langid = $this->get_langid($node, $this->vocab->wordlang ?: 'en');
        $lemma = self::get_text($node->lemma, 255);
        if ($lemma === '') {
            $lemma = $text;
        }

        // The database may ignore case and accents, so compare the words again here.
        $sql = 'SELECT w.id, w.word, w.lemmaid, l.lemma, l.langid
                  FROM {vocab_words} w
             LEFT JOIN {vocab_lemmas} l ON l.id = w.lemmaid
                 WHERE w.word = ?
              ORDER BY w.id';
        $words = array_filter($DB->get_records_sql($sql, [$text]), function ($word) use ($text, $langid) {
            return $word->word === $text && in_array((int) $word->langid, [0, $langid]);
        });
        foreach ($words as $word) {
            if ($word->lemma === $lemma) {
                return [(int) $word->id, (int) $word->lemmaid];
            }
        }
        foreach ($words as $word) {
            if ($word->lemma === null) {
                return [(int) $word->id, dictionary::get_entry_lemmaid($word, $lemma, $langid)];
            }
            if ($word->lemma === $text) {
                // Until now, this word was its own lemma, so it can be moved to the lemma in
                // the file, but not if that would take it away from its entry on this site.
                if ($DB->record_exists('vocab_senses', ['lemmaid' => $word->lemmaid])) {
                    return [(int) $word->id, (int) $word->lemmaid];
                }
                return [(int) $word->id, dictionary::get_entry_lemmaid($word, $lemma, $langid)];
            }
        }
        if ($words && $lemma === $text && !isset($node->sense)) {
            // The file does not know the word's lemma, but this site does.
            $word = reset($words);
            return [(int) $word->id, (int) $word->lemmaid];
        }
        $lemmaid = dictionary::get_or_create_id('vocab_lemmas', ['langid' => $langid, 'lemma' => $lemma]);
        $wordid = $DB->insert_record('vocab_words', (object) ['lemmaid' => $lemmaid, 'word' => $text]);
        return [(int) $wordid, $lemmaid];
    }

    /**
     * Add a word to the end of the activity's word list, or put it back if it was removed.
     *
     * @param int $wordid
     * @return bool false if the word was in the list already.
     */
    protected function add_to_list(int $wordid): bool {
        global $DB;
        $params = ['vocabid' => $this->vocab->id, 'wordid' => $wordid];
        if ($DB->record_exists('vocab_word_instances', $params + ['enabled' => 1])) {
            return false;
        }
        if ($DB->record_exists('vocab_word_instances', $params)) {
            $DB->set_field('vocab_word_instances', 'enabled', 1, $params);
            return true;
        }
        $sortorder = (int) $DB->get_field('vocab_word_instances', 'MAX(sortorder)', ['vocabid' => $this->vocab->id]);
        $DB->insert_record('vocab_word_instances', (object) ($params + ['enabled' => 1, 'sortorder' => $sortorder + 1]));
        return true;
    }

    /**
     * Add the pronunciations of a word that are missing. Audio is added only if the word has none.
     *
     * @param \SimpleXMLElement $parent the word or sense
     * @param int $wordid
     * @param string $word
     * @param int $senseid the sense to which the pronunciations belong, or 0 for any sense.
     */
    protected function import_pronunciations(\SimpleXMLElement $parent, int $wordid, string $word, int $senseid): void {
        global $DB;
        $params = ['wordid' => $wordid, 'senseid' => $senseid];
        foreach ($parent->pronunciation as $node) {
            $phonetic = self::get_text($node->phonetic, 255);
            $notation = \core_text::substr(clean_param((string) $node['notation'], PARAM_ALPHANUMEXT), 0, 20);
            $langid = $this->get_langid($node, $this->vocab->wordlang ?: 'en');
            $hasaudio = $DB->record_exists_select(
                'vocab_pronunciations',
                'wordid = :wordid AND senseid = :senseid AND fileid > 0',
                $params
            );
            $audio = ($hasaudio ? null : self::get_audio($node));

            $id = 0;
            if ($phonetic !== '') {
                foreach ($DB->get_records('vocab_pronunciations', $params + ['langid' => $langid], 'id') as $item) {
                    if ($item->notation === $notation && $item->phonetic === $phonetic) {
                        $id = (int) $item->id;
                        break;
                    }
                }
            } else if (!$audio) {
                continue;
            }
            if (!$id) {
                $id = $this->add_item('vocab_pronunciations', $node, $params + [
                    'langid' => $langid,
                    'notation' => $notation,
                    'phonetic' => $phonetic,
                    'fileid' => 0,
                ]);
                if ($phonetic !== '') {
                    $this->counts['pronunciations']++;
                }
            }
            if ($audio) {
                $file = $this->save_audio(pronunciation::AREA_WORD, $id, $word, $audio);
                $DB->set_field('vocab_pronunciations', 'fileid', $file->get_id(), ['id' => $id]);
            }
        }
    }

    /**
     * Add a sense, unless it is there already, and then the definitions, glosses and samples that it does not have.
     *
     * @param \SimpleXMLElement $node
     * @param int $wordid
     * @param string $word
     * @param int $lemmaid
     */
    protected function import_sense(\SimpleXMLElement $node, int $wordid, string $word, int $lemmaid): void {
        global $DB;
        $pos = strtoupper((string) $node['pos']);
        $sense = [
            'pos' => (in_array($pos, dictionary::POS_TAGS) ? $pos : ''),
            'meaning' => self::get_text($node->meaning, 255),
            'level' => (string) $node['level'],
        ];
        $langid = $this->get_langid($node, $this->vocab->wordlang ?: 'en');
        [$senseid, $isnew] = dictionary::save_sense(
            $lemmaid,
            $sense,
            $langid,
            (string) $node['framework'],
            $this->get_item_fields($node)
        );
        if ($isnew) {
            $this->counts['senses']++;
            $this->count_draft($node);
        }
        $this->import_pronunciations($node, $wordid, $word, $senseid);

        $types = ['definition' => dictionary::DEFTYPE_DEFINITION, 'gloss' => dictionary::DEFTYPE_GLOSS];
        foreach ($types as $name => $deftype) {
            foreach ($node->$name as $child) {
                $text = self::get_text($child->text, 255);
                $fields = [
                    'senseid' => $senseid,
                    'langid' => $this->get_langid($child, $this->vocab->wordlang ?: 'en'),
                    'deftype' => $deftype,
                ];
                $existing = $DB->get_records_menu('vocab_definitions', $fields, 'id', 'id, definition');
                if ($text === '' || in_array($text, $existing, true)) {
                    continue;
                }
                $this->add_item('vocab_definitions', $child, $fields + [
                    'levelid' => self::get_levelid($child),
                    'definition' => $text,
                ]);
                $this->counts[$name === 'gloss' ? 'glosses' : 'definitions']++;
            }
        }
        foreach ($node->sample as $child) {
            $this->import_sample($child, $senseid, $lemmaid);
        }
        foreach ($node->related as $child) {
            $text = self::get_text($child->text, 255);
            $relation = (string) $child['relation'];
            if ($text === '' || !in_array($relation, dictionary::RELATIONS, true)) {
                continue;
            }
            $fields = $this->get_item_fields($child);
            $related = [['relation' => $relation, 'item' => $text]];
            if (dictionary::save_related($senseid, $related, $fields['sourceid'], $fields['status'])) {
                $this->counts['related']++;
                $this->count_draft($child);
            }
        }
    }

    /**
     * Add a sample sentence, unless it is there already, and then its forms, audio and translations, if it has none.
     *
     * @param \SimpleXMLElement $node
     * @param int $senseid
     * @param int $lemmaid
     */
    protected function import_sample(\SimpleXMLElement $node, int $senseid, int $lemmaid): void {
        global $DB;
        if (($text = self::get_text($node->text)) === '') {
            return;
        }
        $langid = $this->get_langid($node, $this->vocab->wordlang ?: 'en');
        $fields = ['senseid' => $senseid, 'langid' => $langid, 'originalid' => 0];
        $id = (int) array_search($text, $DB->get_records_menu('vocab_samples', $fields, 'id', 'id, sample'));
        if (!$id) {
            $id = $this->add_item('vocab_samples', $node, $fields + ['levelid' => self::get_levelid($node), 'sample' => $text]);
            $this->counts['samples']++;
        }

        if (!$DB->record_exists('vocab_sample_words', ['sampleid' => $id])) {
            foreach ($node->form as $form) {
                if (($form = self::get_text($form, 255)) !== '') {
                    $formid = dictionary::get_or_create_id('vocab_words', ['lemmaid' => $lemmaid, 'word' => $form]);
                    $DB->insert_record('vocab_sample_words', (object) ['wordid' => $formid, 'sampleid' => $id]);
                }
            }
        }

        if (($audio = self::get_audio($node)) && !pronunciation::get_sample_files([$id => $text])) {
            // Any audio that is there speaks an earlier version of the sentence.
            get_file_storage()->delete_area_files(SYSCONTEXTID, 'mod_vocab', pronunciation::AREA_SAMPLE, $id);
            $this->save_audio(pronunciation::AREA_SAMPLE, $id, $text, $audio);
        }

        foreach ($node->translation as $child) {
            $text = self::get_text($child->text);
            $fields = [
                'senseid' => $senseid,
                'langid' => $this->get_langid($child, $this->vocab->glosslang ?: current_language()),
                'originalid' => $id,
            ];
            // A sample needs only one translation in each language.
            if ($text !== '' && !$DB->record_exists('vocab_samples', $fields)) {
                $this->add_item('vocab_samples', $child, $fields + ['levelid' => 0, 'sample' => $text]);
                $this->counts['translations']++;
            }
        }
    }

    /**
     * Add a dictionary item.
     *
     * @param string $table
     * @param \SimpleXMLElement $node
     * @param array $fields
     * @return int the id of the item.
     */
    protected function add_item(string $table, \SimpleXMLElement $node, array $fields): int {
        global $DB;
        $this->count_draft($node);
        return (int) $DB->insert_record($table, (object) ($fields + $this->get_item_fields($node)));
    }

    /**
     * Get the source, status and times of a new item.
     *
     * @param \SimpleXMLElement $node
     * @return int[]
     */
    protected function get_item_fields(\SimpleXMLElement $node): array {
        if (!$this->sourceid) {
            $this->sourceid = dictionary::get_import_source_id($this->filename);
        }
        $approved = ($this->canapprove && (string) $node['status'] === 'approved');
        $time = time();
        return [
            'sourceid' => $this->sourceid,
            'status' => ($approved ? dictionary::STATUS_APPROVED : dictionary::STATUS_DRAFT),
            'timecreated' => $time,
            'timemodified' => $time,
        ];
    }

    /**
     * Count an item that is approved in the file, if it has to be a draft here.
     *
     * @param \SimpleXMLElement $node
     */
    protected function count_draft(\SimpleXMLElement $node): void {
        if (!$this->canapprove && (string) $node['status'] === 'approved') {
            $this->counts['drafts']++;
        }
    }

    /**
     * Get the text of an element, without any HTML tags.
     *
     * @param \SimpleXMLElement|null $node
     * @param int $maxlength the most characters that can be stored, or 0 for any number.
     * @return string
     */
    protected static function get_text(?\SimpleXMLElement $node, int $maxlength = 0): string {
        $text = trim(clean_param((string) $node, PARAM_TEXT));
        return $maxlength ? trim(\core_text::substr($text, 0, $maxlength)) : $text;
    }

    /**
     * Get the id of an item's language.
     *
     * @param \SimpleXMLElement $node
     * @param string $default the code to use if the item has no language.
     * @return int
     */
    protected function get_langid(\SimpleXMLElement $node, string $default): int {
        $langcode = substr(clean_param((string) $node['lang'], PARAM_ALPHANUMEXT), 0, 20);
        return dictionary::get_langid($langcode === '' ? $default : $langcode);
    }

    /**
     * Get the id of an item's level, or 0 if it has none or this site does not have it.
     *
     * @param \SimpleXMLElement $node
     * @return int
     */
    protected static function get_levelid(\SimpleXMLElement $node): int {
        return dictionary::get_levelid((string) $node['level'], (string) $node['framework']);
    }

    /**
     * Get the audio file in an element, if there is one that can be used.
     *
     * @param \SimpleXMLElement $node
     * @return string[]|null [type, content]
     */
    protected static function get_audio(\SimpleXMLElement $node): ?array {
        if (!isset($node->audio)) {
            return null;
        }
        $type = strtolower((string) $node->audio['type']);
        $content = base64_decode(preg_replace('/\s+/', '', (string) $node->audio), true);
        if (!in_array($type, self::AUDIO_TYPES) || (string) $content === '') {
            return null;
        }
        // Web pages, scripts and other text are not audio, whatever the file says.
        $mimetype = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        return (strpos($mimetype, 'text/') === 0 || strpos($mimetype, 'image/') === 0) ? null : [$type, $content];
    }

    /**
     * Save an audio file.
     *
     * @param string $filearea
     * @param int $itemid
     * @param string $text the text that it speaks, from which the file gets its name.
     * @param string[] $audio [type, content]
     * @return \stored_file
     */
    protected function save_audio(string $filearea, int $itemid, string $text, array $audio): \stored_file {
        $this->counts['audio']++;
        return get_file_storage()->create_file_from_string([
            'contextid' => SYSCONTEXTID,
            'component' => 'mod_vocab',
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => pronunciation::get_basename($text) . '.' . $audio[0],
        ], $audio[1]);
    }
}
