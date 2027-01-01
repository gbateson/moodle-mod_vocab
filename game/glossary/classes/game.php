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

use mod_vocab\dictionary;
use mod_vocab\glossary;
use mod_vocab\progress;
use mod_vocab\pronunciation;
use mod_vocab\word_marks;

/**
 * A glossary of the words, to browse, in the language of the words and the students' language.
 *
 * Each word has a definition, a gloss and sample sentences at several levels, with translations
 * and audio. They come from the dictionary (see \mod_vocab\glossary). Students mark the words that
 * they know, have studied, or have written in their notebooks. Teachers choose which marks count:
 * a word passes the "learn" stage when it gets one of them, and completes it only when it has them all,
 * whatever number of successes the activity asks for.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\dictionarygame {
    /**
     * The glossary is for meeting words for the first time.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_LEARN];
    }

    /**
     * Students can always come back to the glossary, even when they have completed all its words.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return true;
    }

    /**
     * Add the glossary's settings to the game's settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $name = $prefix . 'countedmarks';
        $marks = [];
        foreach (word_marks::MARKS as $mark) {
            $marks[$mark] = word_marks::get_name($mark);
        }
        $mform->addElement('autocomplete', $name, get_string('countedmarks', $plugin), $marks, ['multiple' => true]);
        $mform->addHelpButton($name, 'countedmarks', $plugin);
        $mform->setDefault($name, word_marks::MARKS);

        self::add_level_settings($mform, $prefix);

        $name = $prefix . 'allsenses';
        $mform->addElement('select', $name, get_string('senses', $plugin), [
            0 => get_string('sensesmain', $plugin),
            1 => get_string('sensesall', $plugin),
        ]);
        $mform->addHelpButton($name, 'senses', $plugin);
        $mform->setType($name, PARAM_INT);

        self::add_audio_settings($mform, $prefix, $context);
        self::add_material_settings($mform, $prefix, $context);
    }

    /**
     * Get the settings from the game's settings form.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        return [
            'countedmarks' => array_values(array_intersect(word_marks::MARKS, (array) ($data->{$prefix . 'countedmarks'} ?? []))),
            'allsenses' => empty($data->{$prefix . 'allsenses'}) ? 0 : 1,
        ] + parent::get_settings($data, $prefix);
    }

    /**
     * At least one mark must count, or students could never pass the "learn" stage with the glossary.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        $errors = parent::validate_settings($data);
        if (empty(static::get_settings($data, '')['countedmarks'])) {
            $errors['countedmarks'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Get the marks that count towards passing and completing the stage.
     *
     * @return string[]
     */
    public function get_counted_marks(): array {
        return (array) $this->get_config('countedmarks', word_marks::MARKS);
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Add a student's mark to a word, or remove it. The first time that a word gets a mark that counts,
     * it is recorded as a success. Removing a mark does not undo any progress.
     *
     * @param int $userid
     * @param int $wordinstanceid a word of this activity.
     * @param string $mark one of word_marks::MARKS.
     * @param bool $marked
     */
    public function set_mark(int $userid, int $wordinstanceid, string $mark, bool $marked): void {
        global $DB;
        $progress = $this->get_progress();
        if (!isset($progress->get_words()[$wordinstanceid])) {
            throw new \invalid_parameter_exception("Word $wordinstanceid is not in this activity");
        }
        $stage = $this->instance->stage;
        $counted = $this->get_counted_marks();
        $transaction = $DB->start_delegated_transaction();
        $record = word_marks::set_mark($userid, $wordinstanceid, $mark, $marked);
        if ($marked && in_array($mark, $counted, true) && isset($progress->get_stages()[$stage])) {
            if (!$record->timecounted) {
                $attempt = $progress->start_attempt($this->instance, $userid, [$wordinstanceid], 0, ['mark' => $mark]);
                // One mark only passes the word. If it now has them all, pass_word() completes it.
                $progress->finish_attempt($attempt, [$wordinstanceid => 1.0], null, $progress::OUTCOME_PASS);
                word_marks::set_counted($record);
            }
            $marks = word_marks::get_marks((int) $this->vocab->id, $userid)[$wordinstanceid];
            $missing = array_filter($counted, fn($name) => empty($marks[$name]->marked));
            $progress->pass_word($userid, $wordinstanceid, $this->instance, empty($missing));
        }
        $transaction->allow_commit();
    }

    /**
     * After a teacher has deleted the attempt of a mark, the mark is removed, and can count again if the
     * student gives it again. The word no longer has all its marks, so they no longer complete it.
     *
     * @param \stdClass $attempt the attempt, as it was.
     * @param int[] $wordinstanceids its words.
     */
    public static function attempt_deleted(\stdClass $attempt, array $wordinstanceids): void {
        $mark = json_decode((string) $attempt->data, true)['mark'] ?? '';
        foreach ($wordinstanceids as $wordinstanceid) {
            word_marks::reset_mark((int) $attempt->userid, (int) $wordinstanceid, (string) $mark);
            progress::uncomplete_word((int) $attempt->userid, (int) $wordinstanceid, (int) $attempt->gameinstanceid);
        }
    }

    /**
     * Get the start of a text, to show as a hint when the text is hidden: its first word, or
     * its first three characters if it is in a language without spaces, e.g. Japanese.
     *
     * @param string $text
     * @return string
     */
    public static function get_hint(string $text): string {
        $hint = explode(' ', trim($text))[0];
        if (\core_text::strlen($hint) > 0.8 * \core_text::strlen($text)) {
            $hint = \core_text::substr($hint, 0, 3);
        }
        return $hint . ' ...';
    }

    /**
     * The game can be played in the Moodle app.
     *
     * @return bool
     */
    public static function supports_app(): bool {
        return true;
    }

    /**
     * Get the glossary, with the student's marks.
     *
     * @param int $userid
     * @return string[] [HTML, ""], as the glossary can always be opened.
     */
    public function render_game(int $userid): array {
        global $OUTPUT, $PAGE;
        $regionid = \html_writer::random_id('vocabgame-glossary-');
        $PAGE->requires->js_call_amd('vocabgame_glossary/glossary', 'init', [$regionid]);
        $data = ['regionid' => $regionid] + $this->export_for_student($userid);
        return [$OUTPUT->render_from_template('vocabgame_glossary/glossary', $data), ''];
    }

    /**
     * Get the glossary as a student sees it, for templates/glossary.mustache.
     *
     * @param int $userid
     * @return array
     */
    public function export_for_student(int $userid): array {
        [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
        $words = $this->get_progress()->get_words();
        $entries = $this->get_glossary()->get_entries(array_values(array_map(fn($word) => (int) $word->wordid, $words)));
        $marks = word_marks::get_marks((int) $this->vocab->id, $userid);
        $speaker = $this->get_speaker($words, $entries, $wordlang);
        $strman = get_string_manager();

        $list = [];
        $wordlevels = [];
        foreach ($words as $id => $word) {
            if (!isset($entries[$word->wordid])) {
                continue;
            }
            $senses = [];
            $samplelevels = [];
            foreach ($entries[$word->wordid] as $sense) {
                $groups = [];
                foreach ($sense['samples'] as $level => $samples) {
                    $samplelevels[$level] = true;
                    $groups[] = $this->export_level($level) + ['samples' => array_map(fn($sample) => [
                        'text' => $sample['text'],
                        'texthint' => self::get_hint($sample['text']),
                        'translation' => $sample['translation'],
                        'translationhint' => self::get_hint($sample['translation']),
                        'audio' => $speaker($sample['text'], pronunciation::AREA_SAMPLE, $sample['id']),
                    ], $samples)];
                }
                $pos = 'pos_' . strtolower($sense['pos']);
                $senses[] = [
                    'posname' => $strman->string_exists($pos, 'mod_vocab') ? get_string($pos, 'mod_vocab') : '',
                    'definition' => $sense['definition'],
                    'definitiontranslation' => $sense['definitiontranslation'],
                    'gloss' => $sense['gloss'],
                    'hassamples' => !empty($groups),
                    'samplegroups' => $groups,
                ];
            }
            $level = $entries[$word->wordid][0]['level'];
            if ($level !== '') {
                $wordlevels[$level] = true;
            }
            $list[] = $this->export_level($level) + [
                'wordinstanceid' => $id,
                'word' => $word->word,
                'audio' => $speaker($word->word, pronunciation::AREA_WORD, (int) $word->wordid),
                'senses' => $senses,
                'hassamples' => !empty($samplelevels),
                'samplelevels' => $this->export_levels($samplelevels),
                'marks' => array_map(fn($mark) => [
                    'mark' => $mark,
                    'label' => word_marks::get_name($mark),
                    'checked' => !empty($marks[$id][$mark]->marked),
                ], word_marks::MARKS),
            ];
        }
        return [
            'instanceid' => (int) $this->instance->id,
            'wordlang' => str_replace('_', '-', $wordlang),
            'glosslang' => str_replace('_', '-', $glosslang),
            'wordlangcode' => strtoupper(dictionary::get_base_langcode($wordlang)),
            'glosslangcode' => strtoupper(dictionary::get_base_langcode($glosslang)),
            'hastranslations' => $this->get_glossary()->has_translations(),
            'haswords' => !empty($list),
            'words' => $list,
            'wordlevels' => $this->export_levels($wordlevels),
            'marks' => array_map(fn($mark) => ['mark' => $mark, 'label' => word_marks::get_name($mark)], word_marks::MARKS),
        ];
    }
}
