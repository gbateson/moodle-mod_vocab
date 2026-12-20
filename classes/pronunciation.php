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

namespace mod_vocab;

/**
 * The audio of words and sample sentences.
 *
 * Like the rest of the dictionary, the audio belongs to the whole site, so each word or
 * sentence is spoken only once, whatever activities use it. The files are in the system
 * context, but are only sent to people who can see the word in an activity
 * (see vocab_pluginfile()).
 *
 * - A word has a record in vocab_pronunciations, whose id is the file's item id.
 * - A sample's file has the sample's id as its item id. The file is named after the text
 *   that it speaks, so that if the sample is edited, the old audio is no longer used.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pronunciation {
    /** The file area of the audio of words. */
    const AREA_WORD = 'wordaudio';

    /** The file area of the audio of sample sentences. */
    const AREA_SAMPLE = 'sampleaudio';

    /**
     * Get the name, without an extension, of the file that speaks a text.
     *
     * @param string $text
     * @return string
     */
    public static function get_basename(string $text): string {
        return substr(sha1(trim($text)), 0, 16);
    }

    /**
     * Get the audio of some words.
     *
     * @param string[] $words word id => word.
     * @return array word id => [item id, file name], for the words that have audio.
     */
    public static function get_word_files(array $words): array {
        global $DB;
        if (empty($words)) {
            return [];
        }
        [$where, $params] = $DB->get_in_or_equal(array_keys($words));
        $params[] = dictionary::STATUS_REJECTED;
        $select = "wordid $where AND status <> ? AND fileid > 0";
        $wordids = $DB->get_records_select_menu('vocab_pronunciations', $select, $params, 'id', 'id, wordid');
        $texts = [];
        foreach ($wordids as $id => $wordid) {
            $texts[$id] = $words[$wordid];
        }
        $files = [];
        foreach (self::get_files(self::AREA_WORD, $texts) as $id => $filename) {
            $files[$wordids[$id]] = [$id, $filename];
        }
        return $files;
    }

    /**
     * Get the audio of some sample sentences.
     *
     * @param string[] $samples sample id => sentence.
     * @return array sample id => [item id, file name], for the samples that have audio of their current text.
     */
    public static function get_sample_files(array $samples): array {
        $files = [];
        foreach (self::get_files(self::AREA_SAMPLE, $samples) as $id => $filename) {
            $files[$id] = [$id, $filename];
        }
        return $files;
    }

    /**
     * Find the files that speak some texts.
     *
     * @param string $filearea
     * @param string[] $texts item id => text.
     * @return string[] item id => file name.
     */
    protected static function get_files(string $filearea, array $texts): array {
        global $DB;
        $files = [];
        foreach (array_chunk(array_keys($texts), 500) as $itemids) {
            [$where, $params] = $DB->get_in_or_equal($itemids, SQL_PARAMS_NAMED);
            $params += ['contextid' => SYSCONTEXTID, 'component' => 'mod_vocab', 'filearea' => $filearea, 'dot' => '.'];
            $select = "contextid = :contextid AND component = :component AND filearea = :filearea
                       AND itemid $where AND filename <> :dot";
            foreach ($DB->get_records_select('files', $select, $params, 'id', 'id, itemid, filename') as $file) {
                if (pathinfo($file->filename, PATHINFO_FILENAME) === self::get_basename($texts[$file->itemid])) {
                    $files[$file->itemid] = $file->filename;
                }
            }
        }
        return $files;
    }

    /**
     * Get the URL of an audio file, for the people who can see an activity.
     *
     * @param \context $context the activity's context.
     * @param string $filearea
     * @param array $file [item id, file name], see get_word_files() and get_sample_files().
     * @return string
     */
    public static function get_url(\context $context, string $filearea, array $file): string {
        return \moodle_url::make_pluginfile_url($context->id, 'mod_vocab', $filearea, $file[0], '/', $file[1])->out(false);
    }

    /**
     * Save the audio of a word.
     *
     * @param int $wordid
     * @param string $word
     * @param string $langcode
     * @param \tool_aibridge\response $response
     */
    public static function save_word(int $wordid, string $word, string $langcode, \tool_aibridge\response $response): void {
        global $DB;
        $time = time();
        $id = $DB->insert_record('vocab_pronunciations', (object) [
            'wordid' => $wordid,
            'senseid' => 0,
            'langid' => dictionary::get_langid($langcode),
            'notation' => '',
            'phonetic' => '',
            'fileid' => 0,
            'sourceid' => dictionary::get_ai_source_id($response->get_providerid(), 0, $response->get_providername()),
            'status' => dictionary::STATUS_APPROVED,
            'timecreated' => $time,
            'timemodified' => $time,
        ]);
        $file = self::save_file(self::AREA_WORD, $id, $word, $response);
        $DB->set_field('vocab_pronunciations', 'fileid', $file->get_id(), ['id' => $id]);
    }

    /**
     * Save the audio of a sample sentence, instead of any audio of its earlier text.
     *
     * @param int $sampleid
     * @param string $sentence
     * @param \tool_aibridge\response $response
     */
    public static function save_sample(int $sampleid, string $sentence, \tool_aibridge\response $response): void {
        get_file_storage()->delete_area_files(SYSCONTEXTID, 'mod_vocab', self::AREA_SAMPLE, $sampleid);
        self::save_file(self::AREA_SAMPLE, $sampleid, $sentence, $response);
    }

    /**
     * Save an audio file.
     *
     * @param string $filearea
     * @param int $itemid
     * @param string $text the text that it speaks.
     * @param \tool_aibridge\response $response
     * @return \stored_file
     */
    protected static function save_file(
        string $filearea,
        int $itemid,
        string $text,
        \tool_aibridge\response $response
    ): \stored_file {
        return $response->save_audio([
            'contextid' => SYSCONTEXTID,
            'component' => 'mod_vocab',
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => self::get_basename($text) . '.mp3', // The extension is changed to match the audio.
        ]);
    }

    /**
     * Get an audio file, if it belongs to a word in an activity's word list.
     *
     * @param int $vocabid
     * @param string $filearea
     * @param int $itemid
     * @param string $filename
     * @param bool $drafts whether audio of samples that are not approved can be had, i.e. by teachers.
     * @return \stored_file|null
     */
    public static function get_activity_file(
        int $vocabid,
        string $filearea,
        int $itemid,
        string $filename,
        bool $drafts
    ): ?\stored_file {
        global $DB;
        $params = ['vocabid' => $vocabid, 'itemid' => $itemid];
        if ($filearea === self::AREA_WORD) {
            $sql = 'SELECT 1
                      FROM {vocab_pronunciations} i
                      JOIN {vocab_word_instances} vwi ON vwi.wordid = i.wordid
                     WHERE i.id = :itemid AND vwi.vocabid = :vocabid';
        } else if ($filearea === self::AREA_SAMPLE) {
            $sql = 'SELECT 1
                      FROM {vocab_samples} i
                      JOIN {vocab_senses} s ON s.id = i.senseid
                      JOIN {vocab_words} w ON w.lemmaid = s.lemmaid
                      JOIN {vocab_word_instances} vwi ON vwi.wordid = w.id
                     WHERE i.id = :itemid AND vwi.vocabid = :vocabid';
            if (!$drafts) {
                $sql .= ' AND i.status = :approved';
                $params['approved'] = dictionary::STATUS_APPROVED;
            }
        } else {
            return null;
        }
        if (!$DB->record_exists_sql($sql, $params)) {
            return null;
        }
        $file = get_file_storage()->get_file(SYSCONTEXTID, 'mod_vocab', $filearea, $itemid, '/', $filename);
        return ($file && !$file->is_directory()) ? $file : null;
    }
}
