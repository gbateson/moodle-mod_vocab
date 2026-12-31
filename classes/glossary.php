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
 * The glossary of an activity: what the dictionary says about each word, in the languages
 * of the activity, ready for games at the "learn" stage, e.g. the glossary game.
 *
 * Each word has its main sense, or all its senses. Each sense has a definition (in the
 * language of the words), its translation, a gloss, and sample sentences at some levels,
 * each with its translation. Students are only given items that have been approved.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class glossary {
    /** The levels of the sample sentences, unless the teacher chooses others. */
    const DEFAULT_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    /** How many sample sentences to make at each level. */
    const SAMPLES_PER_LEVEL = 2;

    /** @var string the language of the words. */
    protected $wordlang;

    /** @var string the students' language. */
    protected $glosslang;

    /** @var string[] the levels of the sample sentences. */
    protected $levels;

    /** @var bool whether words have all their senses, not only the main one. */
    protected $allsenses;

    /**
     * Constructor.
     *
     * @param string $wordlang the language of the words.
     * @param string $glosslang the students' language.
     * @param string[] $levels the levels of the sample sentences.
     * @param bool $allsenses whether words have all their senses, not only the main one.
     */
    public function __construct(string $wordlang, string $glosslang, array $levels, bool $allsenses = false) {
        $this->wordlang = $wordlang;
        $this->glosslang = $glosslang;
        $this->levels = $levels;
        $this->allsenses = $allsenses;
    }

    /**
     * Get the languages of an activity.
     *
     * @param \stdClass $vocab the activity's record.
     * @return string[] [the language of the words, the students' language]
     */
    public static function get_languages(\stdClass $vocab): array {
        global $CFG;
        $wordlang = ($vocab->wordlang ?? '') ?: 'en';
        $glosslang = ($vocab->glosslang ?? '') ?: dictionary::get_base_langcode($CFG->lang);
        return [$wordlang, $glosslang];
    }

    /**
     * Do the students need translations, i.e. do they have another language than the words?
     *
     * @return bool
     */
    public function has_translations(): bool {
        return !self::is_same_language($this->wordlang, $this->glosslang);
    }

    /**
     * Are two languages the same, whatever their varieties, e.g. "en" and "en_us"?
     *
     * @param string $a
     * @param string $b
     * @return bool
     */
    protected static function is_same_language(string $a, string $b): bool {
        return dictionary::get_base_langcode($a) === dictionary::get_base_langcode($b);
    }

    /**
     * Get the first item of a list in a language.
     *
     * @param array $items from dictionary::get_entries().
     * @param string $lang
     * @return string the text, or "".
     */
    protected static function get_text(array $items, string $lang): string {
        foreach ($items as $item) {
            if (self::is_same_language($item['lang'], $lang)) {
                return $item['text'];
            }
        }
        return '';
    }

    /**
     * Get the glossary entries of some words.
     *
     * @param int[] $wordids
     * @param bool $approvedonly false to include drafts too. Rejected items are never included.
     * @return array word id => senses, for the words that have any. Each sense has id, pos, meaning, level,
     *      definition, definitiontranslation, gloss, samples: level => [id, text, form, translation][], and
     *      synonyms and antonyms (string[]).
     */
    public function get_entries(array $wordids, bool $approvedonly = true): array {
        $usable = function (array $item) use ($approvedonly): bool {
            if ($approvedonly) {
                return $item['status'] === dictionary::STATUS_APPROVED;
            }
            return $item['status'] !== dictionary::STATUS_REJECTED;
        };
        $result = [];
        foreach (dictionary::get_entries($wordids) as $wordid => $entry) {
            foreach (self::sort_senses($entry['senses']) as $sense) {
                if (!$usable($sense)) {
                    continue;
                }
                $definitions = array_filter($sense['definitions'], $usable);
                $translated = $this->has_translations();
                $samples = array_fill_keys($this->levels, []);
                foreach (array_filter($sense['samples'], $usable) as $sample) {
                    if (isset($samples[$sample['level']])) {
                        $translations = array_filter($sample['translations'], $usable);
                        $samples[$sample['level']][] = [
                            'id' => $sample['id'],
                            'text' => $sample['text'],
                            'form' => $sample['form'],
                            'translation' => $translated ? self::get_text($translations, $this->glosslang) : '',
                        ];
                    }
                }
                $item = [
                    'id' => $sense['id'],
                    'pos' => $sense['pos'],
                    'meaning' => $sense['text'],
                    'level' => $sense['level'],
                    'definition' => self::get_text($definitions, $this->wordlang),
                    'definitiontranslation' => $translated ? self::get_text($definitions, $this->glosslang) : '',
                    'gloss' => $translated ? self::get_text(array_filter($sense['glosses'], $usable), $this->glosslang) : '',
                    'samples' => array_filter($samples),
                    'synonyms' => [],
                    'antonyms' => [],
                ];
                foreach (array_filter($sense['related'], $usable) as $related) {
                    if (isset($item[$related['relation'] . 's'])) {
                        $item[$related['relation'] . 's'][] = $related['text'];
                    }
                }
                if ($approvedonly && $item['definition'] === '' && $item['gloss'] === '') {
                    continue; // There is nothing yet to say what it means.
                }
                $result[$wordid][] = $item;
                if (!$this->allsenses) {
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * Get the main sense of each word: its oldest sense, leaving out rejected ones.
     *
     * @param int[] $wordids
     * @return array word id => sense (see dictionary::get_entries()), or null if it has none yet.
     */
    public static function get_main_senses(array $wordids): array {
        $result = [];
        foreach (dictionary::get_entries($wordids) as $wordid => $entry) {
            $senses = array_filter($entry['senses'], fn($sense) => $sense['status'] !== dictionary::STATUS_REJECTED);
            $result[$wordid] = self::sort_senses($senses)[0] ?? null;
        }
        return $result;
    }

    /**
     * Find the words whose main sense has no related words. Rejected ones count as being there,
     * because the AI would only suggest them again.
     *
     * @param int[] $wordids
     * @return int[] word ids.
     */
    public static function get_words_without_related(array $wordids): array {
        return array_keys(array_filter(self::get_main_senses($wordids), fn($sense) => empty($sense['related'])));
    }

    /**
     * Put senses in order of importance. The dictionary numbers the senses of each part of speech, in
     * the order in which they were added, so the main sense is the oldest of the first senses.
     *
     * @param array $senses
     * @return array
     */
    protected static function sort_senses(array $senses): array {
        usort($senses, function ($a, $b) {
            return [$a['sensenum'], $a['id']] <=> [$b['sensenum'], $b['id']];
        });
        return $senses;
    }

    /**
     * What does the main sense of a word still need? Drafts count as being there.
     *
     * @param int $wordid
     * @return array "sense" (the main sense, or null if there is none yet), "definition",
     *      "definitiontranslation" and "gloss" (bool), and "samples": level => how many.
     */
    public function get_missing(int $wordid): array {
        return $this->get_missing_items([$wordid])[$wordid];
    }

    /**
     * What do the main senses of some words still need? See get_missing().
     *
     * @param int[] $wordids
     * @return array word id => what is missing.
     */
    public function get_missing_items(array $wordids): array {
        $entries = (new self($this->wordlang, $this->glosslang, $this->levels))->get_entries($wordids, false);
        $translated = $this->has_translations();
        $result = [];
        foreach ($wordids as $wordid) {
            $sense = $entries[$wordid][0] ?? null;
            $missing = [
                'sense' => $sense,
                'definition' => empty($sense['definition']),
                'definitiontranslation' => $translated && empty($sense['definitiontranslation']),
                'gloss' => $translated && empty($sense['gloss']),
                'samples' => [],
            ];
            foreach ($this->levels as $level) {
                $count = self::SAMPLES_PER_LEVEL - count($sense['samples'][$level] ?? []);
                if ($count > 0) {
                    $missing['samples'][$level] = $count;
                }
            }
            $result[$wordid] = $missing;
        }
        return $result;
    }

    /**
     * Is anything missing?
     *
     * @param array $missing from get_missing().
     * @return bool
     */
    public static function is_incomplete(array $missing): bool {
        return $missing['definition'] || $missing['definitiontranslation'] || $missing['gloss'] || $missing['samples'];
    }

    /**
     * Keep only the parts of an AI's entry that a word still needs, so that nothing that is there already,
     * e.g. a definition that a teacher wrote, gets a second version. If the word has a main sense, the
     * new items are added to it.
     *
     * @param array $entry from dictionary_ai::parse_entry().
     * @param array $missing from get_missing().
     * @return array the entry, with one sense.
     */
    public function filter_entry(array $entry, array $missing): array {
        $sense = reset($entry['senses']);
        if ($missing['sense']) {
            $sense['pos'] = $missing['sense']['pos'];
            $sense['meaning'] = $missing['sense']['meaning'];
        }
        foreach (['definition', 'definitiontranslation', 'gloss'] as $name) {
            if (!$missing[$name]) {
                $sense[$name] = '';
            }
        }
        if (!$this->has_translations()) {
            foreach (array_keys($sense['samples']) as $i) {
                $sense['samples'][$i]['translation'] = '';
            }
        }
        $counts = $missing['samples'];
        $sense['samples'] = array_values(array_filter($sense['samples'], function ($sample) use (&$counts) {
            $level = $sample['level'] ?? '';
            return !empty($counts[$level]) && $counts[$level]-- > 0;
        }));
        $entry['senses'] = [$sense];
        return $entry;
    }

    /**
     * Find the words and sample sentences that students can see, and that have no audio yet.
     *
     * @param string[] $words word id => word.
     * @return array word id => ['word' => bool, 'samples' => [sample id => sentence]], for words that need audio.
     */
    public function get_missing_audio(array $words): array {
        $entries = $this->get_entries(array_keys($words));
        $samples = [];
        foreach ($entries as $wordid => $senses) {
            foreach ($senses as $sense) {
                foreach ($sense['samples'] as $list) {
                    foreach ($list as $sample) {
                        $samples[$wordid][$sample['id']] = $sample['text'];
                    }
                }
            }
        }
        $all = [];
        foreach ($samples as $list) {
            $all += $list;
        }
        $wordfiles = pronunciation::get_word_files($words);
        $samplefiles = pronunciation::get_sample_files($all);
        $result = [];
        foreach (array_keys($entries) as $wordid) {
            $item = [
                'word' => !isset($wordfiles[$wordid]),
                'samples' => array_diff_key($samples[$wordid] ?? [], $samplefiles),
            ];
            if ($item['word'] || $item['samples']) {
                $result[$wordid] = $item;
            }
        }
        return $result;
    }
}
