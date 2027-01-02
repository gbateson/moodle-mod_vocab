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

namespace vocabgame_builder;

use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * "Word Builder": students put jumbled tiles in order. At the recall stage, the tiles are the letters of a word. At the
 * produce stage, they are the words of a sample sentence.
 *
 * The browser sends the order of the tiles, and the server checks it.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The clue is the meaning: of the word, or of the sentence. */
    const CLUE_TEXT = 'text';

    /** The clue is the audio of the word or sentence. */
    const CLUE_AUDIO = 'audio';

    /** The clue is the meaning and the audio. */
    const CLUE_BOTH = 'both';

    /** The kinds of clue. */
    const CLUES = [self::CLUE_TEXT, self::CLUE_AUDIO, self::CLUE_BOTH];

    /** Students want to know whether the tiles are in the right order. */
    const ACTION_CHECK = 'check';

    /** Students want to see the answer. */
    const ACTION_GIVEUP = 'giveup';

    /** What students can do. */
    const ACTIONS = [self::ACTION_CHECK, self::ACTION_GIVEUP];

    /** How many times students can try each word or sentence. */
    const TRIES = 2;

    /** The default number of words in a round. */
    const DEFAULT_WORD_COUNT = 5;

    /** The choices for the number of words in a round. */
    const WORD_COUNTS = [3, 5, 8, 10];

    /** The default levels of the sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students build words at the recall stage, and sentences at the produce stage.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECALL, progress::STAGE_PRODUCE];
    }

    /**
     * As with the quiz, the game is closed when all the words are completed.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return false;
    }

    /**
     * The game can be played in the Moodle app.
     *
     * @return bool
     */
    public static function supports_app(): bool {
        return true;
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

        $name = $prefix . 'wordcount';
        $counts = array_combine(self::WORD_COUNTS, self::WORD_COUNTS);
        $mform->addElement('select', $name, get_string('wordcount', $plugin), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);

        $name = $prefix . 'clue';
        $clues = array_combine(self::CLUES, array_map(fn($clue) => get_string('clue' . $clue, $plugin), self::CLUES));
        $mform->addElement('select', $name, get_string('clue', $plugin), $clues);
        $mform->addHelpButton($name, 'clue', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::CLUE_TEXT);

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
        return [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'clue' => in_array($clue, self::CLUES, true) ? $clue : self::CLUE_TEXT,
        ] + parent::get_settings($data, $prefix);
    }

    /**
     * Do students build sentences, and not words?
     *
     * @return bool
     */
    protected function has_sentences(): bool {
        return $this->instance->stage === progress::STAGE_PRODUCE;
    }

    /**
     * Get the kind of clue. If the students' language is the one that they are learning, sentences have no translations.
     *
     * @return string one of CLUES.
     */
    public function get_clue(): string {
        if ($this->has_sentences() && !$this->get_glossary()->has_translations()) {
            return self::CLUE_AUDIO;
        }
        return (string) $this->get_config('clue', self::CLUE_TEXT);
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * Get what students can build for a word.
     *
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @return array each with puzzle, and sample (from the sense, or null for the word itself).
     */
    protected function get_puzzles(string $word, array $sense): array {
        $items = [];
        if ($this->has_sentences()) {
            foreach (array_merge([], ...array_values($sense['samples'])) as $sample) {
                if ($this->get_clue() !== self::CLUE_TEXT || $sample['translation'] !== '') {
                    $puzzle = puzzle::from_sentence($sample['text'], [$word, (string) $sample['form']]);
                    $items[] = ['puzzle' => $puzzle, 'sample' => $sample];
                }
            }
        } else {
            $items[] = ['puzzle' => puzzle::from_word($word), 'sample' => null];
        }
        return array_values(array_filter($items, fn($item) => $item['puzzle']->is_suitable()));
    }

    /**
     * Words are ready when students can build them, or a sentence that has them.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $words = $this->get_progress()->get_words();
        $ready = parent::get_ready_words($wordinstanceids);
        $entries = $this->get_glossary()->get_entries(array_values($this->get_wordids($ready)));
        return array_values(array_filter(
            $ready,
            fn($id) => $this->get_puzzles($words[$id]->word, $entries[$words[$id]->wordid][0])
        ));
    }

    /**
     * Tell teachers if words have entries, but students cannot build them, or a sentence.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        $ids = array_keys($this->get_progress()->get_words());
        $unsuitable = array_diff(parent::get_ready_words($ids), $this->get_ready_words($ids));
        if ($unsuitable) {
            $words = array_intersect_key($this->get_progress()->get_words(), array_flip($unsuitable));
            [$min, $max] = $this->has_sentences() ? puzzle::WORDS : puzzle::LETTERS;
            $key = $this->has_sentences() ? 'problemsentences' : 'problemwords';
            if ($this->has_sentences() && $this->get_clue() === self::CLUE_TEXT) {
                $key = 'problemtranslations';
            }
            $problems[] = get_string($key, static::get_component(), (object) [
                'words' => s(implode(', ', array_map(fn($word) => $word->word, $words))),
                'min' => $min,
                'max' => $max,
            ]);
        }
        return $problems;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get what a student builds for a word in a round. Another round may have another sentence.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array|null record, sense, puzzle and sample, or null if the word cannot be built any more.
     */
    protected function get_item(\stdClass $attempt, int $wordinstanceid): ?array {
        [$records, $entries] = $this->get_round_words($attempt);
        if (!$record = $records[$wordinstanceid] ?? null) {
            return null;
        }
        $sense = $entries[$record->wordid][0];
        $items = $this->get_puzzles($record->word, $sense);
        return $items ? $items[$attempt->id % count($items)] + ['record' => $record, 'sense' => $sense] : null;
    }

    /**
     * Get what a student has done so far with the word that they are practising.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array step (how many times the student did something), tries, and tiles (the last order).
     */
    protected static function get_current(\stdClass $attempt, int $wordinstanceid): array {
        $current = json_decode((string) $attempt->data, true)['current'] ?? [];
        if (($current['wordinstanceid'] ?? 0) !== $wordinstanceid) {
            $current = [];
        }
        return $current + ['wordinstanceid' => $wordinstanceid, 'step' => 0, 'tries' => 0, 'tiles' => []];
    }

    /**
     * A student does something with the word that they are practising: one of ACTIONS.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param int $wordinstanceid
     * @param int $step the step that the student's page shows. If it is not the last one, e.g. because the page did not
     *     get the last answer of the server, nothing is done, so that no try is lost.
     * @param string $action one of ACTIONS.
     * @param string[] $tiles for ACTION_CHECK, all the tiles, in the order of the student.
     * @return bool whether the round is finished.
     */
    public function do_action(\stdClass $attempt, int $wordinstanceid, int $step, string $action, array $tiles = []): bool {
        global $DB;
        if (!$item = $this->get_item($attempt, $wordinstanceid)) {
            throw new \invalid_parameter_exception('A word that is not in this round: ' . $wordinstanceid);
        }
        $current = self::get_current($attempt, $wordinstanceid);
        if (isset(self::get_answers($attempt)[$wordinstanceid]) || $current['step'] !== $step) {
            return false;
        }
        $passed = null; // True or false when the student has finished with the word.
        if ($action === self::ACTION_GIVEUP) {
            $passed = false;
        } else {
            if (!$item['puzzle']->has_tiles($tiles)) {
                throw new \invalid_parameter_exception('These are not the tiles of this word');
            }
            $current = ['tries' => $current['tries'] + 1, 'tiles' => $tiles] + $current;
            if ($tiles === $item['puzzle']->get_solution()) {
                $passed = true;
            } else if ($current['tries'] >= self::TRIES) {
                $passed = false;
            }
        }
        $current['step']++;
        $attempt->data = json_encode(['current' => $current] + (array) json_decode((string) $attempt->data, true));
        if ($passed !== null) {
            return $this->save_answers($attempt, [$wordinstanceid => $passed]);
        }
        $attempt->timemodified = time();
        $DB->update_record('vocab_game_attempts', $attempt);
        return false;
    }

    /**
     * Get what the page shows of a word: the tiles, which of them are in the right place, and, when the student has finished
     * with it, the answer, with its meaning.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array see \vocabgame_builder\external\check::execute_returns().
     */
    public function export_state(\stdClass $attempt, int $wordinstanceid): array {
        if (!$item = $this->get_item($attempt, $wordinstanceid)) {
            throw new \invalid_parameter_exception('A word that is not in this round: ' . $wordinstanceid);
        }
        $current = self::get_current($attempt, $wordinstanceid);
        $answers = self::get_answers($attempt);
        $done = isset($answers[$wordinstanceid]);
        $right = $item['puzzle']->check($current['tiles']);
        $slots = [];
        foreach ($item['puzzle']->get_slots() as $i => $slot) {
            $slots[] = [
                'text' => $slot['fixed'] || $right[$i] || $done ? $slot['text'] : '',
                'fixed' => $slot['fixed'],
                'space' => $slot['space'],
                'right' => $right[$i],
            ];
        }
        $state = [
            'step' => $current['step'],
            'triesleft' => $done ? 0 : self::TRIES - $current['tries'],
            'done' => $done,
            'passed' => $done && $answers[$wordinstanceid],
            'slots' => $slots,
            'tiles' => $item['puzzle']->jumble($attempt->id . '-' . $wordinstanceid),
        ];
        if ($done) {
            $state['answer'] = [
                'word' => $item['record']->word,
                'gloss' => $item['sense']['gloss'],
                'definition' => $item['sense']['definition'],
                'translation' => $item['sample']['translation'] ?? '',
            ];
            if ($audio = $this->get_item_audio($item)) {
                $state['answer']['audio'] = $audio;
            }
        }
        return $state;
    }

    /**
     * Get the audio of what a student builds.
     *
     * @param array $item see get_item().
     * @return array|null text, lang and url, or null if the game has no audio.
     */
    protected function get_item_audio(array $item): ?array {
        [$wordlang] = glossary::get_languages($this->vocab);
        $record = $item['record'];
        $speaker = $this->get_speaker([$record], [$record->wordid => [$item['sense']]], $wordlang);
        return $item['sample']
            ? $speaker($item['sample']['text'], pronunciation::AREA_SAMPLE, (int) $item['sample']['id'])
            : $speaker($record->word, pronunciation::AREA_WORD, (int) $record->wordid);
    }

    /**
     * Get the words of a round, for templates/builder.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_round(\stdClass $attempt): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $clue = $this->get_clue();
        $answers = self::get_answers($attempt);
        $words = [];
        foreach (progress::get_attempt_words((int) $attempt->id) as $id) {
            $id = (int) $id;
            if (!$item = $this->get_item($attempt, $id)) {
                continue;
            }
            $texts = $this->get_clue_texts($item['record']->word, $item['sense']);
            $translation = $item['sample']['translation'] ?? '';
            $audio = null;
            if ($clue !== self::CLUE_TEXT) {
                // If the game has no other audio, the browser speaks.
                $text = $item['sample']['text'] ?? $item['record']->word;
                $audio = $this->get_item_audio($item) ?? ['text' => $text, 'lang' => $wordlang, 'url' => ''];
            }
            $words[] = [
                'wordinstanceid' => $id,
                'answer' => $answers[$id] ?? '',
                // The word is only in the page if the student has finished with it.
                'word' => isset($answers[$id]) ? $item['record']->word : '',
                'state' => isset($answers[$id]) ? '' : json_encode($this->export_state($attempt, $id)),
                'gloss' => $translation !== '' ? $translation : ($texts['gloss'] ?? ''),
                'definition' => $translation !== '' ? '' : ($texts['definition'] ?? ''),
                'audio' => $audio,
                'hidetext' => $clue === self::CLUE_AUDIO,
            ];
        }
        return [
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'sentences' => $this->has_sentences(),
            'words' => $words,
        ];
    }
}
