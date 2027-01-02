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

namespace vocabgame_say;

use mod_vocab\glossary;
use mod_vocab\letters;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * "How do you say that?": students see or hear a sentence in their own language, or with a gap, and say the
 * whole sentence in the language that they are learning. If they cannot speak, they type it.
 *
 * The browser turns the speech into text (see mod_vocab/listener). The text is sent to the server, which compares it with
 * the sentence, and says which words were heard. The sentence is not in the page until the student has finished with it.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The prompt is the translation of the sentence, as text. */
    const PROMPT_TRANSLATION = 'translation';

    /** The prompt is the translation of the sentence, spoken by the browser. */
    const PROMPT_SPOKEN = 'spoken';

    /** The prompt is the sentence, with a gap for the word, and the meaning of the word. */
    const PROMPT_GAP = 'gap';

    /** The kinds of prompt. */
    const PROMPTS = [self::PROMPT_TRANSLATION, self::PROMPT_SPOKEN, self::PROMPT_GAP];

    /** Students reply to a prompt. */
    const ACTION_REPLY = 'reply';

    /** Students say that the browser did not hear them properly: the last try does not count. */
    const ACTION_MISHEARD = 'misheard';

    /** Students want to see the sentence. */
    const ACTION_GIVEUP = 'giveup';

    /** What students can do. */
    const ACTIONS = [self::ACTION_REPLY, self::ACTION_MISHEARD, self::ACTION_GIVEUP];

    /** How many times students can try each sentence. */
    const TRIES = 2;

    /** How many times students can say that they were misheard, for each sentence. */
    const MAX_MISHEARD = 2;

    /** The default number of words in a round. */
    const DEFAULT_WORD_COUNT = 5;

    /** The choices for the number of words in a round. */
    const WORD_COUNTS = [3, 5, 8, 10];

    /** The default levels of the sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /** How much of the sentence must be right, as a percentage. The word itself must always be right. */
    const DEFAULT_MATCH = 70;

    /** The choices for how much must be right. */
    const MATCHES = [50, 60, 70, 80, 90, 100];

    /** The default time for a quick start, in seconds. */
    const DEFAULT_QUICK_TIME = 10;

    /** The choices for the time for a quick start. 0 means that there is none. */
    const QUICK_TIMES = [0, 5, 10, 15, 20, 30];

    /**
     * Students use the words in whole sentences.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_PRODUCE];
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

        $name = $prefix . 'prompt';
        $prompts = [];
        foreach (self::PROMPTS as $prompt) {
            $prompts[$prompt] = get_string('prompt' . $prompt, $plugin);
        }
        $mform->addElement('select', $name, get_string('prompt', $plugin), $prompts);
        $mform->addHelpButton($name, 'prompt', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::PROMPT_TRANSLATION);

        $name = $prefix . 'speaking';
        $answers = [1 => get_string('speakingon', $plugin), 0 => get_string('speakingoff', $plugin)];
        $mform->addElement('select', $name, get_string('speaking', $plugin), $answers);
        $mform->addHelpButton($name, 'speaking', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 1);

        $name = $prefix . 'match';
        $matches = [];
        foreach (self::MATCHES as $match) {
            $matches[$match] = get_string('percents', 'moodle', $match);
        }
        $mform->addElement('select', $name, get_string('match', $plugin), $matches);
        $mform->addHelpButton($name, 'match', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_MATCH);

        $name = $prefix . 'quicktime';
        $times = [];
        foreach (self::QUICK_TIMES as $time) {
            $times[$time] = $time ? get_string('numseconds', 'moodle', $time) : get_string('none');
        }
        $mform->addElement('select', $name, get_string('quicktime', $plugin), $times);
        $mform->addHelpButton($name, 'quicktime', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_QUICK_TIME);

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
        $prompt = (string) ($data->{$prefix . 'prompt'} ?? '');
        return [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'prompt' => in_array($prompt, self::PROMPTS, true) ? $prompt : self::PROMPT_TRANSLATION,
            'speaking' => (int) !empty($data->{$prefix . 'speaking'} ?? 1),
            'match' => min(100, max(1, (int) ($data->{$prefix . 'match'} ?? self::DEFAULT_MATCH))),
            'quicktime' => max(0, (int) ($data->{$prefix . 'quicktime'} ?? self::DEFAULT_QUICK_TIME)),
        ] + parent::get_settings($data, $prefix);
    }

    /**
     * Get the kind of prompt. If the students' language is the one that they are learning, there are no translations.
     *
     * @return string one of PROMPTS.
     */
    public function get_prompt(): string {
        return $this->get_glossary()->has_translations()
            ? (string) $this->get_config('prompt', self::PROMPT_TRANSLATION)
            : self::PROMPT_GAP;
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * Find the sample sentences of a word that students can practise with.
     *
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @return array each with sample (from the sense) and sentence.
     */
    protected function get_suitable_samples(string $word, array $sense): array {
        [$wordlang] = glossary::get_languages($this->vocab);
        $result = [];
        foreach (array_merge([], ...array_values($sense['samples'])) as $sample) {
            if ($this->get_prompt() !== self::PROMPT_GAP && $sample['translation'] === '') {
                continue;
            }
            $sentence = new sentence($sample['text'], [(string) $sample['form'], $word], $wordlang);
            if ($sentence->is_suitable()) {
                $result[] = ['sample' => $sample, 'sentence' => $sentence];
            }
        }
        return $result;
    }

    /**
     * Words are ready when they have a suitable sentence.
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
            fn($id) => $this->get_suitable_samples($words[$id]->word, $entries[$words[$id]->wordid][0])
        ));
    }

    /**
     * Tell teachers if words have entries, but no suitable sentence, so that students cannot practise them.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        $ids = array_keys($this->get_progress()->get_words());
        $unsuitable = array_diff(parent::get_ready_words($ids), $this->get_ready_words($ids));
        if ($unsuitable) {
            $words = array_intersect_key($this->get_progress()->get_words(), array_flip($unsuitable));
            $problems[] = get_string(
                $this->get_prompt() === self::PROMPT_GAP ? 'problemsentences' : 'problemtranslations',
                static::get_component(),
                (object) [
                    'words' => s(implode(', ', array_map(fn($word) => $word->word, $words))),
                    'min' => sentence::WORDS[0],
                    'max' => sentence::WORDS[1],
                ]
            );
        }
        return $problems;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get the sentence of a word in a round. Another round may have another sentence.
     *
     * @param \stdClass $attempt
     * @param \stdClass $record the word, from progress::get_words().
     * @param array $sense from glossary::get_entries().
     * @return array|null sample and sentence, or null if the word has no suitable sentence any more.
     */
    protected function get_sentence(\stdClass $attempt, \stdClass $record, array $sense): ?array {
        $samples = $this->get_suitable_samples($record->word, $sense);
        return $samples ? $samples[$attempt->id % count($samples)] : null;
    }

    /**
     * Get what a student has done so far with the word that they are practising.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array step (how many times the student did something), tries, misheard (how many times), spoken (whether the
     *     last reply was spoken) and text (the last reply).
     */
    protected static function get_current(\stdClass $attempt, int $wordinstanceid): array {
        $current = json_decode((string) $attempt->data, true)['current'] ?? [];
        if (($current['wordinstanceid'] ?? 0) !== $wordinstanceid) {
            $current = [];
        }
        return $current + [
            'wordinstanceid' => $wordinstanceid, 'step' => 0, 'tries' => 0, 'misheard' => 0, 'spoken' => false, 'text' => '',
        ];
    }

    /**
     * Can the student still say that they were misheard?
     *
     * @param array $current see get_current().
     * @return bool
     */
    protected static function can_be_misheard(array $current): bool {
        return $current['spoken'] && $current['tries'] > 0 && $current['misheard'] < self::MAX_MISHEARD;
    }

    /**
     * Is a reply good enough? It must have the word, and enough of the rest of the sentence.
     *
     * @param \stdClass $result see sentence::compare().
     * @return bool
     */
    protected function is_pass(\stdClass $result): bool {
        return $result->target && $result->percent >= (int) $this->get_config('match', self::DEFAULT_MATCH);
    }

    /**
     * A student does something with the word that they are practising: one of ACTIONS.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param int $wordinstanceid
     * @param int $step the step that the student's page shows. If it is not the last one, e.g. because the page did not
     *     get the last answer of the server, nothing is done, so that no try is lost.
     * @param string $action one of ACTIONS.
     * @param string[] $texts for ACTION_REPLY, what the student typed, or may have said. The best one counts.
     * @param bool $spoken for ACTION_REPLY, whether the student spoke.
     * @return bool whether the round is finished.
     */
    public function do_action(
        \stdClass $attempt,
        int $wordinstanceid,
        int $step,
        string $action,
        array $texts = [],
        bool $spoken = false
    ): bool {
        global $DB;
        [$records, $entries] = $this->get_round_words($attempt);
        $record = $records[$wordinstanceid] ?? null;
        $item = $record ? $this->get_sentence($attempt, $record, $entries[$record->wordid][0]) : null;
        if (!$item) {
            throw new \invalid_parameter_exception('A word that is not in this round: ' . $wordinstanceid);
        }
        $current = self::get_current($attempt, $wordinstanceid);
        if (isset(self::get_answers($attempt)[$wordinstanceid]) || $current['step'] !== $step) {
            return false;
        }
        $passed = null; // True or false when the student has finished with the word.
        if ($action === self::ACTION_GIVEUP) {
            $passed = false;
        } else if ($action === self::ACTION_MISHEARD) {
            if (!self::can_be_misheard($current)) {
                return false;
            }
            $current = ['tries' => $current['tries'] - 1, 'misheard' => $current['misheard'] + 1, 'spoken' => false] + $current;
        } else {
            $texts = array_filter($texts, fn($text) => !$item['sentence']->is_empty_reply($text));
            if (!$texts || $current['tries'] >= self::TRIES) {
                return false;
            }
            $best = null;
            foreach ($texts as $text) {
                $result = $item['sentence']->compare($text);
                if (!$best || [$result->target, $result->percent] > [$best->target, $best->percent]) {
                    $best = $result;
                    $current['text'] = $text;
                }
            }
            $current = ['tries' => $current['tries'] + 1, 'spoken' => $spoken] + $current;
            if ($this->is_pass($best)) {
                $passed = true;
            } else if ($current['tries'] >= self::TRIES && !self::can_be_misheard($current)) {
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
     * Get what the page shows of a word: which words of the sentence were heard and, when the student has finished with
     * it, the whole sentence, with its meaning.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array see \vocabgame_say\external\reply::execute_returns().
     */
    public function export_state(\stdClass $attempt, int $wordinstanceid): array {
        [$records, $entries] = $this->get_round_words($attempt);
        $record = $records[$wordinstanceid] ?? null;
        $sense = $record ? $entries[$record->wordid][0] : null;
        $item = $record ? $this->get_sentence($attempt, $record, $sense) : null;
        if (!$item) {
            throw new \invalid_parameter_exception('A word that is not in this round: ' . $wordinstanceid);
        }
        $current = self::get_current($attempt, $wordinstanceid);
        $answers = self::get_answers($attempt);
        $done = isset($answers[$wordinstanceid]);
        $heard = $item['sentence']->compare($current['text'])->parts;
        $showothers = $done || $this->get_prompt() === self::PROMPT_GAP;
        $parts = [];
        foreach ($item['sentence']->get_parts() as $i => $part) {
            $isheard = in_array($i, $heard, true);
            $parts[] = [
                'text' => $isheard || $done || ($showothers && !$part['target']) ? $part['text'] : '',
                'space' => $part['space'],
                'heard' => $isheard,
                'target' => $done && $part['target'],
            ];
        }
        $state = [
            'step' => $current['step'],
            'reply' => $current['text'],
            'triesleft' => $done ? 0 : self::TRIES - $current['tries'],
            'canbemisheard' => !$done && self::can_be_misheard($current),
            'done' => $done,
            'passed' => $done && $answers[$wordinstanceid],
            'parts' => $parts,
        ];
        if ($done) {
            [$wordlang] = glossary::get_languages($this->vocab);
            $sample = $item['sample'];
            $speaker = $this->get_speaker([$record], [$record->wordid => [$sense]], $wordlang);
            $state['answer'] = [
                'word' => $record->word,
                'gloss' => $sense['gloss'],
                'definition' => $sense['definition'],
                'translation' => $sample['translation'],
            ];
            if ($audio = $speaker($sample['text'], pronunciation::AREA_SAMPLE, (int) $sample['id'])) {
                $state['answer']['audio'] = $audio;
            }
        }
        return $state;
    }

    /**
     * Get what the student last said or typed, for a privacy request.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public static function export_personal_data(\stdClass $attempt): array {
        $text = (string) (json_decode((string) $attempt->data, true)['current']['text'] ?? '');
        return $text === '' ? [] : ['lastreply' => $text];
    }

    /**
     * Get the words of a round, for templates/say.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_round(\stdClass $attempt): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $prompt = $this->get_prompt();
        [$records, $entries] = $this->get_round_words($attempt);
        $answers = self::get_answers($attempt);
        $words = [];
        foreach ($records as $id => $record) {
            $sense = $entries[$record->wordid][0];
            $item = $this->get_sentence($attempt, $record, $sense);
            if (!$item) {
                continue;
            }
            $word = [
                'wordinstanceid' => $id,
                'answer' => $answers[$id] ?? '',
                // The word is only in the page if the student has finished with it.
                'word' => isset($answers[$id]) ? $record->word : '',
                'state' => isset($answers[$id]) ? '' : json_encode($this->export_state($attempt, $id)),
                'prompt' => $item['sample']['translation'],
                'promptlang' => $glosslang,
                'spoken' => null,
                'clue' => '',
            ];
            if ($prompt === self::PROMPT_SPOKEN) {
                $word['spoken'] = ['text' => $item['sample']['translation'], 'lang' => $glosslang, 'url' => ''];
            } else if ($prompt === self::PROMPT_GAP) {
                $text = '';
                $ingap = false;
                foreach ($item['sentence']->get_parts() as $part) {
                    if (!$part['target']) {
                        $text .= $part['text'];
                    } else if (!$ingap) {
                        $text .= letters::GAP;
                    }
                    $ingap = $part['target'];
                    $text .= $part['space'] ? ' ' : '';
                }
                $clues = $this->get_clue_texts($record->word, $sense);
                $word['prompt'] = preg_replace('/(' . preg_quote(letters::GAP, '/') . ') +(?=\1)/', '', $text);
                $word['promptlang'] = $wordlang;
                $word['clue'] = $clues['gloss'] ?? $clues['definition'] ?? '';
                $word['cluelang'] = isset($clues['gloss']) ? $glosslang : $wordlang;
            }
            $words[] = $word;
        }
        return [
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'speaking' => (int) $this->get_config('speaking', 1),
            'quicktime' => (int) $this->get_config('quicktime', self::DEFAULT_QUICK_TIME),
            'words' => $words,
        ];
    }
}
