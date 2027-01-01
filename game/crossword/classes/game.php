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

namespace vocabgame_crossword;

use mod_vocab\glossary;
use mod_vocab\letters;
use mod_vocab\progress;

/**
 * A crossword game. Teachers make crosswords from the words of the activity, on the page manage.php. They are
 * made in the teacher's browser (amd/src/generator.js), and checked here before they are saved.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\dictionarygame {
    /** The clue is the definition. */
    const CLUE_DEFINITION = 'definition';

    /** The clue is a sample sentence, with a gap for the word. */
    const CLUE_SENTENCE = 'sentence';

    /** The clue is the word in the students' language. */
    const CLUE_GLOSS = 'gloss';

    /** Each word in a crossword has a clue of a random type. */
    const CLUE_RANDOM = 'random';

    /** The types of clue. If a word does not have the type that is wanted, it gets the first of these that it has. */
    const CLUES = [self::CLUE_DEFINITION, self::CLUE_SENTENCE, self::CLUE_GLOSS];

    /** The default number of words in a crossword. */
    const DEFAULT_WORD_COUNT = 8;

    /** The choices for the number of words in a crossword. */
    const WORD_COUNTS = [4, 5, 6, 7, 8, 9, 10, 12];

    /** The most crosswords that can be made at once. */
    const MAX_CROSSWORDS = 20;

    /** The default levels of the sample sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students bring the words to mind, without choices.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECALL];
    }

    /*////////////////////////////////////////
    // Settings.
    ////////////////////////////////////////*/

    /**
     * Add the game's settings to its settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $name = $prefix . 'clue';
        $clues = [];
        foreach (array_merge(self::CLUES, [self::CLUE_RANDOM]) as $clue) {
            $clues[$clue] = get_string('clue' . $clue, $plugin);
        }
        $mform->addElement('select', $name, get_string('clue', $plugin), $clues);
        $mform->addHelpButton($name, 'clue', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::CLUE_DEFINITION);

        self::add_level_settings($mform, $prefix);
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
        $clue = (string) ($data->{$prefix . 'clue'} ?? '');
        $clues = array_merge(self::CLUES, [self::CLUE_RANDOM]);
        return [
            'clue' => in_array($clue, $clues, true) ? $clue : self::CLUE_DEFINITION,
        ] + parent::get_settings($data, $prefix);
    }

    /*////////////////////////////////////////
    // Crosswords.
    ////////////////////////////////////////*/

    /**
     * Get the page where teachers make crosswords.
     *
     * @return array [\moodle_url, the text of the link]
     */
    public function get_prepare_link(): ?array {
        $url = new \moodle_url('/mod/vocab/game/crossword/manage.php', [
            'id' => $this->cm->id,
            'instanceid' => $this->instance->id,
        ]);
        return [$url, get_string('makecrosswords', static::get_component())];
    }

    /**
     * Get the game's crosswords.
     *
     * @return array crossword id => its words, each with wordinstanceid, word, x, y, down and clue (the type of clue
     *     that it has if the clues are random).
     */
    public function get_crosswords(): array {
        global $DB;
        $records = $DB->get_records('vocab_crosswords', ['gameinstanceid' => $this->instance->id], 'wordcount, id');
        return array_map(fn($record) => (array) json_decode((string) $record->layout, true), $records);
    }

    /**
     * Get the words that can be in crosswords, with their clues, and why the others cannot.
     *
     * @return array [word instance id => [word, letters, lengths, clues: type => text], word instance id => [word, reason:
     *     spelling, short, long or noclue]]
     */
    public function get_usable_words(): array {
        $records = $this->get_progress()->get_words();
        $entries = $this->get_glossary()->get_entries(array_map(fn($record) => (int) $record->wordid, array_values($records)));
        $usable = [];
        $unusable = [];
        foreach ($records as $id => $record) {
            $reason = grid::get_problem($record->word);
            $clues = [];
            if ($reason === '') {
                $clues = isset($entries[$record->wordid])
                    ? $this->get_clue_texts($record->word, $entries[$record->wordid][0]) : [];
                $reason = $clues ? '' : 'noclue';
            }
            if ($reason !== '') {
                $unusable[$id] = ['word' => $record->word, 'reason' => $reason];
                continue;
            }
            $usable[$id] = [
                'word' => $record->word,
                'letters' => grid::get_letters($record->word),
                'lengths' => grid::get_lengths($record->word),
                'clues' => $clues,
            ];
        }
        return [$usable, $unusable];
    }

    /**
     * Save a crossword that was made in a teacher's browser.
     *
     * @param array $words each with wordinstanceid, x, y, down and clue.
     * @return int the id of the crossword.
     */
    public function save_crossword(array $words): int {
        global $DB;
        [$usable] = $this->get_usable_words();
        $layout = [];
        foreach ($words as $word) {
            $id = (int) $word['wordinstanceid'];
            if (!isset($usable[$id]) || !in_array($word['clue'], self::CLUES, true)) {
                throw new \invalid_parameter_exception('This word, or its clue, cannot be used: ' . $id);
            }
            // The word is kept too, so that the crossword still works if the word is removed from the activity.
            $layout[] = [
                'wordinstanceid' => $id,
                'word' => $usable[$id]['word'],
                'x' => (int) $word['x'],
                'y' => (int) $word['y'],
                'down' => (int) !empty($word['down']),
                'clue' => $word['clue'],
            ];
        }
        if (!grid::is_valid($layout)) {
            throw new \invalid_parameter_exception('This is not a crossword');
        }
        return $DB->insert_record('vocab_crosswords', (object) [
            'gameinstanceid' => $this->instance->id,
            'wordcount' => count($layout),
            'layout' => json_encode($layout),
            'timecreated' => time(),
        ]);
    }

    /**
     * Delete a crossword.
     *
     * @param int $id
     */
    public function delete_crossword(int $id): void {
        global $DB;
        $DB->delete_records('vocab_crosswords', ['id' => $id, 'gameinstanceid' => $this->instance->id]);
    }

    /**
     * Get what the page that makes crosswords needs, for templates/manage.mustache.
     *
     * @return array
     */
    public function export_manage(): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $plugin = static::get_component();
        [$usable, $unusable] = $this->get_usable_words();
        $current = $this->get_progress()->get_words();
        $crosswords = [];
        foreach ($this->get_crosswords() as $id => $words) {
            $crosswords[] = [
                'id' => $id,
                'words' => array_map(fn($word) => $word + [
                    'letters' => grid::get_letters($word['word']),
                    'lengths' => grid::get_lengths($word['word']),
                    'removed' => !isset($current[$word['wordinstanceid']]),
                ], $words),
            ];
        }
        $reasons = [];
        foreach ($unusable as $word) {
            $reasons[$word['reason']][] = $word['word'];
        }
        $words = [];
        foreach ($usable as $id => $word) {
            $words[] = ['id' => $id] + $word;
        }
        $count = min(self::MAX_CROSSWORDS, max(1, (int) ceil(count($usable) / self::DEFAULT_WORD_COUNT)));
        $export = fn($numbers, $default) => array_map(fn($number) => [
            'number' => $number,
            'selected' => ($number === $default),
        ], $numbers);
        return [
            'wordlang' => $wordlang,
            'canmake' => count($usable) >= grid::MIN_WORDS,
            'minwords' => grid::MIN_WORDS,
            'usablecount' => count($usable),
            'crosswordcounts' => $export(range(1, self::MAX_CROSSWORDS), $count),
            'wordcounts' => $export(self::WORD_COUNTS, self::DEFAULT_WORD_COUNT),
            'unusable' => array_map(fn($reason) => [
                'reason' => get_string('unusable' . $reason, $plugin),
                'words' => implode(', ', $reasons[$reason]),
            ], array_keys($reasons)),
            // This is too long to be an argument of js_call_amd().
            'data' => json_encode([
                'instanceid' => (int) $this->instance->id,
                'clue' => (string) $this->get_config('clue', self::CLUE_DEFINITION),
                'cluetypes' => self::CLUES,
                'wordlang' => $wordlang,
                'glosslang' => $glosslang,
                'minwords' => grid::MIN_WORDS,
                'columns' => grid::MAX_COLUMNS,
                'rows' => grid::MAX_ROWS,
                'words' => $words,
                'crosswords' => $crosswords,
            ]),
        ];
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * The words that students can play are those in the crosswords.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $used = array_column(array_merge([], ...array_values($this->get_crosswords())), 'wordinstanceid');
        return parent::get_ready_words(array_values(array_intersect($wordinstanceids, $used)));
    }

    /**
     * Tell teachers if there are no crosswords, or if words in them have been removed from the activity.
     *
     * @return string[] messages, which may contain HTML.
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        $crosswords = $this->get_crosswords();
        $url = $this->get_prepare_link()[0]->out();
        if (!$crosswords) {
            $problems[] = get_string('problemnocrosswords', static::get_component(), $url);
        }
        $current = $this->get_progress()->get_words();
        $count = count(array_filter(
            $crosswords,
            fn($words) => array_diff(array_column($words, 'wordinstanceid'), array_keys($current))
        ));
        if ($count) {
            $problems[] = get_string('problemremovedwords', static::get_component(), (object) ['count' => $count, 'url' => $url]);
        }
        return $problems;
    }
}
