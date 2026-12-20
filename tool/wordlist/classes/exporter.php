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
 * Write the words of a Vocabulary activity, with their dictionary entries, to an XML file
 * that the importer class can read.
 *
 * Rejected items are left out, and so is everything about students.
 *
 * @package    vocabtool_wordlist
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exporter {
    /** The name of the root element of the file. */
    const ROOT = 'vocabwordlist';

    /** The version of the file's format. */
    const VERSION = 1;

    /** @var \stdClass the activity's record. */
    protected $vocab;

    /** @var bool whether to include audio files. */
    protected $audio;

    /** @var \XMLWriter */
    protected $xml;

    /** @var string[] language id => code */
    protected $langs;

    /** @var \stdClass[] level id => record */
    protected $levels;

    /**
     * Constructor.
     *
     * @param int $vocabid
     * @param bool $audio whether to include audio files.
     */
    public function __construct(int $vocabid, bool $audio) {
        global $DB;
        $this->vocab = $DB->get_record('vocab', ['id' => $vocabid], '*', MUST_EXIST);
        $this->audio = $audio;
        $this->langs = $DB->get_records_menu('vocab_langs', null, '', 'id, langcode');
        $this->levels = $DB->get_records('vocab_levels');
    }

    /**
     * Write the file.
     *
     * @param string $path the file to write.
     * @param int[]|null $wordids the words to export, or null for the whole word list.
     * @return int the number of words that were exported.
     */
    public function export(string $path, ?array $wordids = null): int {
        global $DB;
        $sql = 'SELECT vwi.id, w.id AS wordid, w.word, w.lemmaid, l.lemma, l.langid
                  FROM {vocab_word_instances} vwi
                  JOIN {vocab_words} w ON w.id = vwi.wordid
             LEFT JOIN {vocab_lemmas} l ON l.id = w.lemmaid
                 WHERE vwi.vocabid = ? AND vwi.enabled = 1
              ORDER BY vwi.sortorder, w.word, vwi.id';
        $words = $DB->get_records_sql($sql, [$this->vocab->id]);
        if ($wordids !== null) {
            $words = array_filter($words, fn($word) => in_array($word->wordid, $wordids));
        }

        $this->xml = new \XMLWriter();
        if (!$this->xml->openUri($path)) {
            throw new \moodle_exception('cannotcreatetempdir');
        }
        $this->xml->setIndent(true);
        $this->xml->startDocument('1.0', 'UTF-8');
        $this->xml->startElement(self::ROOT);
        $this->xml->writeAttribute('version', self::VERSION);
        $lemmaids = [];
        foreach ($words as $word) {
            $this->xml->startElement('word');
            $this->attributes(['lang' => $this->langs[$word->langid] ?? $this->vocab->wordlang]);
            $this->element('text', $word->word);
            $this->element('lemma', $word->lemma ?? '');
            $this->write_pronunciations($word, 0);
            // Words with the same lemma, e.g. "run" and "ran", share one entry.
            if ($word->lemmaid && !isset($lemmaids[$word->lemmaid])) {
                $lemmaids[$word->lemmaid] = true;
                $this->write_senses($word);
            }
            $this->xml->endElement();
            $this->xml->flush();
        }
        $this->xml->endElement();
        $this->xml->endDocument();
        $this->xml->flush();
        $this->xml = null;
        return count($words);
    }

    /**
     * Get the items of a table that have not been rejected.
     *
     * @param string $table
     * @param array $params
     * @param string $sort
     * @return \stdClass[]
     */
    protected function get_items(string $table, array $params, string $sort = 'id'): array {
        global $DB;
        $records = $DB->get_records($table, $params, $sort);
        return array_filter($records, fn($record) => (int) $record->status !== dictionary::STATUS_REJECTED);
    }

    /**
     * Write the pronunciations of a word, with their audio.
     *
     * @param \stdClass $word with wordid and word.
     * @param int $senseid the sense to which the pronunciations belong, or 0 for any sense.
     */
    protected function write_pronunciations(\stdClass $word, int $senseid): void {
        $params = ['wordid' => $word->wordid, 'senseid' => $senseid];
        foreach ($this->get_items('vocab_pronunciations', $params) as $item) {
            $file = $this->get_audio(pronunciation::AREA_WORD, (int) $item->id, $word->word);
            if (!$file && (string) $item->phonetic === '') {
                continue; // There is only audio, which is not wanted or is missing.
            }
            $this->start_item('pronunciation', $item, ['notation' => $item->notation]);
            $this->element('phonetic', $item->phonetic);
            $this->write_audio($file);
            $this->xml->endElement();
        }
    }

    /**
     * Write the senses of a word's lemma, with their definitions, glosses, samples and related words.
     *
     * @param \stdClass $word with wordid, word and lemmaid.
     */
    protected function write_senses(\stdClass $word): void {
        global $DB;
        $entry = array_column(dictionary::get_entries([(int) $word->wordid])[$word->wordid]['senses'], null, 'id');
        foreach ($this->get_items('vocab_senses', ['lemmaid' => $word->lemmaid], 'pos, sensenum') as $sense) {
            $this->start_item('sense', $sense, ['pos' => $sense->pos]);
            $this->element('meaning', $sense->meaning);
            $this->write_pronunciations($word, (int) $sense->id);
            foreach ($this->get_items('vocab_definitions', ['senseid' => $sense->id]) as $item) {
                $isgloss = ((int) $item->deftype === dictionary::DEFTYPE_GLOSS);
                $this->start_item($isgloss ? 'gloss' : 'definition', $item);
                $this->element('text', $item->definition);
                $this->xml->endElement();
            }
            $samples = $this->get_items('vocab_samples', ['senseid' => $sense->id]);
            foreach ($samples as $item) {
                if ($item->originalid) {
                    continue; // Translations are written with the samples that they translate.
                }
                $this->start_item('sample', $item);
                $this->element('text', $item->sample);
                $sql = 'SELECT sw.id, w.word
                          FROM {vocab_sample_words} sw
                          JOIN {vocab_words} w ON w.id = sw.wordid
                         WHERE sw.sampleid = ?
                      ORDER BY sw.id';
                foreach ($DB->get_records_sql_menu($sql, [$item->id]) as $form) {
                    $this->element('form', $form);
                }
                $this->write_audio($this->get_audio(pronunciation::AREA_SAMPLE, (int) $item->id, $item->sample));
                foreach ($samples as $translation) {
                    if ((int) $translation->originalid === (int) $item->id) {
                        $this->start_item('translation', $translation);
                        $this->element('text', $translation->sample);
                        $this->xml->endElement();
                    }
                }
                $this->xml->endElement();
            }
            foreach ($entry[$sense->id]['related'] as $related) {
                if ($related['status'] === dictionary::STATUS_REJECTED) {
                    continue;
                }
                $this->xml->startElement('related');
                $this->attributes([
                    'relation' => $related['relation'],
                    'status' => ($related['status'] === dictionary::STATUS_APPROVED ? 'approved' : 'draft'),
                ]);
                $this->element('text', $related['text']);
                $this->xml->endElement();
            }
            $this->xml->endElement();
        }
    }

    /**
     * Start the element of a dictionary item, with its language, level and status.
     *
     * @param string $name
     * @param \stdClass $item a record with langid, status and optionally levelid.
     * @param array $attributes any other attributes.
     */
    protected function start_item(string $name, \stdClass $item, array $attributes = []): void {
        $level = $this->levels[$item->levelid ?? 0] ?? null;
        $this->xml->startElement($name);
        $this->attributes($attributes + [
            'lang' => $this->langs[$item->langid] ?? '',
            'framework' => $level->framework ?? '',
            'level' => $level->levelcode ?? '',
            'status' => ((int) $item->status === dictionary::STATUS_APPROVED ? 'approved' : 'draft'),
        ]);
    }

    /**
     * Find the audio file that speaks a text, if audio files are wanted.
     *
     * @param string $filearea
     * @param int $itemid
     * @param string $text
     * @return \stored_file|null
     */
    protected function get_audio(string $filearea, int $itemid, string $text): ?\stored_file {
        if ($this->audio) {
            $files = get_file_storage()->get_area_files(SYSCONTEXTID, 'mod_vocab', $filearea, $itemid, 'id', false);
            foreach ($files as $file) {
                if (pathinfo($file->get_filename(), PATHINFO_FILENAME) === pronunciation::get_basename($text)) {
                    return $file;
                }
            }
        }
        return null;
    }

    /**
     * Write an audio file, in base 64.
     *
     * @param \stored_file|null $file
     */
    protected function write_audio(?\stored_file $file): void {
        if ($file) {
            $this->xml->startElement('audio');
            $this->attributes(['type' => pathinfo($file->get_filename(), PATHINFO_EXTENSION)]);
            $this->xml->text(base64_encode($file->get_content()));
            $this->xml->endElement();
        }
    }

    /**
     * Write attributes, leaving out empty ones.
     *
     * @param string[] $attributes name => value
     */
    protected function attributes(array $attributes): void {
        foreach ($attributes as $name => $value) {
            if ((string) $value !== '') {
                $this->xml->writeAttribute($name, self::clean($value));
            }
        }
    }

    /**
     * Write an element that has only text, unless it is empty.
     *
     * @param string $name
     * @param string|null $text
     */
    protected function element(string $name, ?string $text): void {
        if ((string) $text !== '') {
            $this->xml->writeElement($name, self::clean($text));
        }
    }

    /**
     * Remove control characters, which XML does not allow.
     *
     * @param string $text
     * @return string
     */
    protected static function clean(string $text): string {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
    }
}
