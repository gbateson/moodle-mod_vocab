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

namespace vocabgame_memory;

use core_text;
use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\pronunciation;

/**
 * A memory game: find the pairs of cards that belong together.
 *
 * Each word has two cards, face down: one with the word, and one with something that matches it: its
 * audio, its definition, a synonym, an antonym, or the word in the students' language. Students turn
 * over two cards at a time. A pair stays face up.
 *
 * A word is known if its pair was found with at most one mistake, i.e. choosing the wrong card when
 * the right one had been seen already. Pairs are saved as they are found (see \mod_vocab\roundgame).
 *
 * The board of a round is always the same, so that it can be continued: which card is where, and
 * what is on it, depend only on the attempt, the student's choice of matches, and the dictionary.
 *
 * @package    vocabgame_memory
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The word is matched with its audio. */
    const MATCH_AUDIO = 'audio';

    /** The word is matched with its definition. */
    const MATCH_DEFINITION = 'definition';

    /** The word is matched with a synonym. */
    const MATCH_SYNONYM = 'synonym';

    /** The word is matched with an antonym. */
    const MATCH_ANTONYM = 'antonym';

    /** The word is matched with the word in the students' language. */
    const MATCH_GLOSS = 'gloss';

    /** Each word is matched with one of the other kinds. Students can choose this, but it is not a setting. */
    const MATCH_MIXED = 'mixed';

    /** What words can be matched with. */
    const MATCHES = [
        self::MATCH_GLOSS, self::MATCH_DEFINITION, self::MATCH_AUDIO, self::MATCH_SYNONYM, self::MATCH_ANTONYM,
    ];

    /**
     * The shape of the board, for each number of pairs: [columns, rows]. All the rows have the same number of
     * tiles, so some boards have one or two blank tiles. On narrow screens, the columns and rows are swapped.
     */
    const GRIDS = [
        1 => [2, 1], 2 => [2, 2], 3 => [3, 2], 4 => [3, 3], 5 => [4, 3], 6 => [4, 3],
        7 => [5, 3], 8 => [4, 4], 9 => [5, 4], 10 => [5, 4], 11 => [6, 4], 12 => [6, 4],
    ];

    /** The smallest number of pairs that teachers can choose for a round. */
    const MIN_WORD_COUNT = 2;

    /** The largest number of pairs in a round. */
    const MAX_WORD_COUNT = 12;

    /** The default number of pairs in a round. */
    const DEFAULT_WORD_COUNT = 6;

    /*////////////////////////////////////////
    // Settings.
    ////////////////////////////////////////*/

    /**
     * Add the memory game's settings to the game's settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $name = $prefix . 'wordcount';
        $counts = range(self::MIN_WORD_COUNT, self::MAX_WORD_COUNT);
        $counts = array_combine($counts, $counts);
        $mform->addElement('select', $name, get_string('paircount', $plugin), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);

        $name = $prefix . 'matches';
        $matches = [];
        foreach (self::MATCHES as $match) {
            $matches[$match] = get_string('match' . $match, $plugin);
        }
        $mform->addElement('autocomplete', $name, get_string('matches', $plugin), $matches, ['multiple' => true]);
        $mform->addHelpButton($name, 'matches', $plugin);
        $mform->setDefault($name, self::MATCHES);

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
        $settings = [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'matches' => array_values(array_intersect(self::MATCHES, (array) ($data->{$prefix . 'matches'} ?? []))),
        ] + parent::get_settings($data, $prefix);
        unset($settings['levels']); // The cards have no sample sentences.
        return $settings;
    }

    /**
     * The words must be matched with something, and not only with audio if there is none.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        $settings = static::get_settings($data, '');
        if (!$settings['matches']) {
            return ['matches' => get_string('required')];
        }
        if ($settings['matches'] === [self::MATCH_AUDIO] && $settings['audio'] === aibridge::NONE) {
            return ['matches' => get_string('errormatchaudio', static::get_component())];
        }
        return [];
    }

    /**
     * How many pairs are in a round? There is no board for more than the maximum.
     *
     * @return int
     */
    public function get_word_count(): int {
        return min(self::MAX_WORD_COUNT, parent::get_word_count());
    }

    /**
     * The cards have no sample sentences.
     *
     * @return string[]
     */
    public function get_levels(): array {
        return [];
    }

    /**
     * Get what the words can be matched with in this activity.
     *
     * @return string[]
     */
    public function get_matches(): array {
        $matches = array_intersect(self::MATCHES, (array) $this->get_config('matches', self::MATCHES));
        if ($this->get_audio() == aibridge::NONE) {
            $matches = array_diff($matches, [self::MATCH_AUDIO]);
        }
        if (!$this->get_glossary()->has_translations()) {
            $matches = array_diff($matches, [self::MATCH_GLOSS]);
        }
        // If nothing is left, words are matched with their definitions.
        return array_values($matches) ?: [self::MATCH_DEFINITION];
    }

    /**
     * Synonyms and antonyms are related words.
     *
     * @return bool
     */
    protected function uses_related_words(): bool {
        return (bool) array_intersect([self::MATCH_SYNONYM, self::MATCH_ANTONYM], $this->get_matches());
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get the texts that a word can be matched with.
     *
     * @param string $match one of MATCHES.
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @return string[]
     */
    protected static function get_texts(string $match, string $word, array $sense): array {
        switch ($match) {
            case self::MATCH_AUDIO:
                return [$word];
            case self::MATCH_SYNONYM:
                return $sense['synonyms'];
            case self::MATCH_ANTONYM:
                return $sense['antonyms'];
            default:
                return array_filter([$sense[$match]], fn($text) => $text !== '');
        }
    }

    /**
     * Choose what each word is matched with.
     *
     * Nothing on the board may match two words, e.g. "large" is not used as a synonym of "big" if "large"
     * is also one of the words, or is also a synonym of "huge", which is one of the words. A word that does
     * not have what is wanted is matched with something else: first with the other things that the teacher
     * chose, and then with its gloss or definition. Every word that is ready has one of those.
     *
     * @param string[] $words id => word.
     * @param array $senses id => the word's main sense, from glossary::get_entries().
     * @param string[] $matches what the teacher chose.
     * @param string $wanted one of $matches, or MATCH_MIXED.
     * @param int $seed with mixed matches, which one the first word gets.
     * @return string[][] id => [match, text]
     */
    public static function choose_matches(array $words, array $senses, array $matches, string $wanted, int $seed): array {
        $key = fn($text) => core_text::strtolower(trim($text));
        $fallback = array_merge($matches, [self::MATCH_GLOSS, self::MATCH_DEFINITION]);

        // Count the words that each text could match.
        $counts = array_count_values(array_map($key, $words));
        foreach ($words as $id => $word) {
            $texts = [];
            foreach (array_diff(self::MATCHES, [self::MATCH_AUDIO]) as $match) {
                $texts = array_merge($texts, array_map($key, self::get_texts($match, $word, $senses[$id])));
            }
            foreach (array_unique($texts) as $text) {
                $counts[$text] = ($counts[$text] ?? 0) + 1;
            }
        }

        $result = [];
        $i = $seed;
        foreach ($words as $id => $word) {
            if ($wanted === self::MATCH_MIXED) {
                $first = $i++ % count($matches);
                $order = array_merge(array_slice($matches, $first), array_slice($matches, 0, $first));
            } else {
                $order = [$wanted];
            }
            $order = array_unique(array_merge($order, $fallback));
            $spare = null;
            foreach ($order as $match) {
                foreach (self::get_texts($match, $word, $senses[$id]) as $text) {
                    if ($match === self::MATCH_AUDIO || $counts[$key($text)] === 1) {
                        $result[$id] = [$match, $text];
                        break 2;
                    }
                    $spare = $spare ?? [$match, $text];
                }
            }
            // If everything also matches another word, the student may use either of the cards.
            $result[$id] = $result[$id] ?? $spare;
        }
        return $result;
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
     * Get a round, with what the student chose to match the words with.
     *
     * @param \stdClass $attempt
     * @return array
     */
    protected function export_chosen_round(\stdClass $attempt): array {
        return $this->export_round($attempt, optional_param('match', '', PARAM_ALPHA));
    }

    /**
     * Get the board of a round, for templates/memory.mustache.
     *
     * @param \stdClass $attempt
     * @param string $wanted what the student chose to match the words with, or "" for the default:
     *     a mixture, if the teacher chose more than one.
     * @return array
     */
    public function export_round(\stdClass $attempt, string $wanted = ''): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $plugin = static::get_component();
        [$records, $entries] = $this->get_round_words($attempt);
        $words = array_map(fn($record) => $record->word, $records);
        $senses = array_map(fn($record) => $entries[$record->wordid][0], $records);
        $speaker = $this->get_speaker($records, $entries, $wordlang);
        $answers = self::get_answers($attempt);

        // The student can choose anything that at least one of the words has.
        $matches = array_values(array_filter($this->get_matches(), function ($match) use ($words, $senses) {
            foreach ($words as $id => $word) {
                if (self::get_texts($match, $word, $senses[$id])) {
                    return true;
                }
            }
            return false;
        })) ?: [self::MATCH_DEFINITION];
        $choices = count($matches) > 1 ? array_merge([self::MATCH_MIXED], $matches) : $matches;
        if (!in_array($wanted, $choices, true)) {
            $wanted = $choices[0];
        }

        $cards = [];
        $chosen = self::choose_matches($words, $senses, $matches, $wanted, (int) $attempt->id);
        foreach ($records as $id => $record) {
            [$match, $text] = $chosen[$id];
            $common = [
                'wordinstanceid' => $id,
                'found' => isset($answers[$id]),
                'isaudio' => false,
                'audio' => null,
            ];
            $cards[] = [
                'side' => 'word',
                'isword' => true,
                'text' => $record->word,
                'lang' => $wordlang,
                'label' => '',
            ] + $common;
            $isaudio = ($match === self::MATCH_AUDIO);
            $cards[] = [
                'side' => 'match',
                'isword' => false,
                'text' => $text,
                'lang' => ($match === self::MATCH_GLOSS ? $glosslang : $wordlang),
                'label' => get_string('match' . $match, $plugin),
                'isaudio' => $isaudio,
                'audio' => $isaudio ? $speaker($text, pronunciation::AREA_WORD, (int) $record->wordid) : null,
            ] + $common;
        }
        // Shuffle the cards, in the same way each time that the round is shown.
        $order = array_map(fn($card) => md5($attempt->id . '-' . $card['wordinstanceid'] . '-' . $card['side']), $cards);
        array_multisort($order, SORT_STRING, $cards);
        foreach (array_keys($cards) as $i) {
            $cards[$i]['number'] = $i + 1;
        }
        [$columns, $rows] = self::GRIDS[count($records)];

        return [
            'instanceid' => (int) $this->instance->id,
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'choices' => array_map(fn($name) => [
                'match' => $name,
                'name' => get_string('match' . $name, $plugin),
                'selected' => ($name === $wanted),
            ], $choices),
            'columns' => $columns,
            'rows' => $rows,
            'cards' => $cards,
            'blanks' => array_fill(0, $columns * $rows - count($cards), true),
            'words' => array_values(array_map(fn($id) => [
                'wordinstanceid' => $id,
                'word' => $words[$id],
                'answer' => $answers[$id] ?? '',
                'gloss' => $senses[$id]['gloss'],
                'definition' => $senses[$id]['definition'],
            ], array_keys($words))),
        ];
    }
}
