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
 * The marks that students give their words, to show what they have done with them:
 * they know the word, they have studied it, or it is in their notebook.
 *
 * A word can have any number of marks. They belong to the word in the activity, not to
 * one game, so that every game can use them, e.g. to leave out words that are known.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class word_marks {
    /** The table of marks. */
    const TABLE = 'vocab_word_marks';

    /** The student knows the word. */
    const KNOWN = 'known';

    /** The student has studied the word. */
    const STUDIED = 'studied';

    /** The student has written the word in their notebook. */
    const NOTEBOOK = 'notebook';

    /** All the marks, in the order in which they are shown. */
    const MARKS = [self::KNOWN, self::STUDIED, self::NOTEBOOK];

    /**
     * Get the name of a mark, as students see it, e.g. "I know this word".
     *
     * @param string $mark one of MARKS.
     * @return string
     */
    public static function get_name(string $mark): string {
        return get_string('wordmark_' . $mark, 'mod_vocab');
    }

    /**
     * Get a student's marks in an activity.
     *
     * @param int $vocabid
     * @param int $userid
     * @return array word instance id => mark => record. Marks that were removed have "marked" = 0.
     */
    public static function get_marks(int $vocabid, int $userid): array {
        global $DB;
        $sql = 'SELECT vwm.*
                  FROM {vocab_word_marks} vwm
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwm.wordinstanceid
                 WHERE vwi.vocabid = ? AND vwm.userid = ?';
        $marks = [];
        foreach ($DB->get_records_sql($sql, [$vocabid, $userid]) as $record) {
            $marks[$record->wordinstanceid][$record->mark] = $record;
        }
        return $marks;
    }

    /**
     * Add a mark to a word, or remove it.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param string $mark one of MARKS.
     * @param bool $marked
     * @return \stdClass the record. Its "timecounted" is when the mark counted as a success, or 0.
     */
    public static function set_mark(int $userid, int $wordinstanceid, string $mark, bool $marked): \stdClass {
        global $DB;
        if (!in_array($mark, self::MARKS, true)) {
            throw new \invalid_parameter_exception("Unknown mark: $mark");
        }
        $params = ['userid' => $userid, 'wordinstanceid' => $wordinstanceid, 'mark' => $mark];
        if ($record = $DB->get_record(self::TABLE, $params)) {
            $record->marked = (int) $marked;
            $record->timemodified = time();
            $DB->update_record(self::TABLE, $record);
        } else {
            $record = (object) ($params + ['marked' => (int) $marked, 'timecounted' => 0, 'timemodified' => time()]);
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        return $record;
    }

    /**
     * Remember that a mark has counted as a success, so that it is not counted again
     * if the student removes it and adds it again.
     *
     * @param \stdClass $record from set_mark().
     */
    public static function set_counted(\stdClass $record): void {
        global $DB;
        $record->timecounted = time();
        $DB->set_field(self::TABLE, 'timecounted', $record->timecounted, ['id' => $record->id]);
    }

    /**
     * Remove a mark, and forget that it has counted as a success, so that it can be given, and count, again.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param string $mark
     */
    public static function reset_mark(int $userid, int $wordinstanceid, string $mark): void {
        global $DB;
        $params = ['userid' => $userid, 'wordinstanceid' => $wordinstanceid, 'mark' => $mark];
        if ($record = $DB->get_record(self::TABLE, $params)) {
            $record->marked = 0;
            $record->timecounted = 0;
            $record->timemodified = time();
            $DB->update_record(self::TABLE, $record);
        }
    }
}
