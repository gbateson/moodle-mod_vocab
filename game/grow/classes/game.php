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

namespace vocabgame_grow;

use core_text;
use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * "Grow a Word": students guess a word one letter at a time, to help something grow, e.g. a seedling.
 * Each right letter makes it grow. Each wrong letter, and each clue, uses a drop of water. When there is
 * no water left, the word comes back in a later round.
 *
 * The browser sends the letters that were guessed, and how many clues were used, and the score is worked
 * out from them here (see get_result()). A word that was found scores 1, or 0. They are sent after each guess and clue, so that
 * a student who loads the page again has the same letters, clues and water as before.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The clue is the definition. */
    const CLUE_DEFINITION = 'definition';

    /** The clue is a sample sentence, with a gap for the word. */
    const CLUE_SENTENCE = 'sentence';

    /** The clue is the word in the students' language. */
    const CLUE_GLOSS = 'gloss';

    /** The clue is the audio of the word. */
    const CLUE_AUDIO = 'audio';

    /** The kinds of clue, in the order in which students get them: the most helpful ones are last. */
    const CLUES = [self::CLUE_DEFINITION, self::CLUE_SENTENCE, self::CLUE_GLOSS, self::CLUE_AUDIO];

    /** The clues that a new game has. With the audio, students only have to spell the word. */
    const DEFAULT_CLUES = [self::CLUE_DEFINITION, self::CLUE_SENTENCE, self::CLUE_GLOSS];

    /** The drops of water for each word. A wrong letter or a clue uses one. */
    const DROPS = 6;

    /** The default number of words in a round. */
    const DEFAULT_WORD_COUNT = 5;

    /** The choices for the number of words in a round. */
    const WORD_COUNTS = [3, 5, 8, 10];

    /** The default levels of the sample sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /** What is shown instead of the word in a clue. */
    const GAP = '_____';

    /** The letters that are always offered, for each script that the words use. */
    const ALPHABETS = [
        'Latin' => 'abcdefghijklmnopqrstuvwxyz',
        'Greek' => 'αβγδεζηθικλμνξοπρσςτυφχψω',
        'Cyrillic' => 'абвгдежзийклмнопрстуфхцчшщъыьэюя',
        'Hiragana' => 'あいうえおかきくけこさしすせそたちつてとなにぬねのはひふへほまみむめもやゆよらりるれろわをん',
        'Katakana' => 'アイウエオカキクケコサシスセソタチツテトナニヌネノハヒフヘホマミムメモヤユヨラリルレロワヲン',
    ];

    /**
     * Students bring the word to mind, without choices.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECALL];
    }

    /**
     * As with the quiz, the game is closed when all the words are completed.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return false;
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

        $name = $prefix . 'clues';
        $clues = [];
        foreach (self::CLUES as $clue) {
            $clues[$clue] = get_string('clue' . $clue, $plugin);
        }
        $mform->addElement('autocomplete', $name, get_string('clues', $plugin), $clues, ['multiple' => true]);
        $mform->addHelpButton($name, 'clues', $plugin);
        $mform->setDefault($name, self::DEFAULT_CLUES);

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
        return [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'clues' => array_values(array_intersect(self::CLUES, (array) ($data->{$prefix . 'clues'} ?? []))),
        ] + parent::get_settings($data, $prefix);
    }

    /**
     * There must be clues, and not only audio if there is none.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        $errors = parent::validate_settings($data);
        $settings = static::get_settings($data, '');
        if (!$settings['clues']) {
            $errors['clues'] = get_string('required');
        } else if ($settings['clues'] === [self::CLUE_AUDIO] && $settings['audio'] === aibridge::NONE) {
            $errors['clues'] = get_string('errorclueaudio', static::get_component());
        }
        return $errors;
    }

    /*////////////////////////////////////////
    // Letters.
    ////////////////////////////////////////*/

    /**
     * Split a word into the characters that people see, e.g. an accented letter is one character.
     *
     * @param string $word
     * @return string[]
     */
    protected static function split(string $word): array {
        if (class_exists('\\Normalizer')) {
            $word = \Normalizer::normalize($word, \Normalizer::FORM_C) ?: $word;
        }
        return preg_match_all('/\X/u', $word, $matches) ? $matches[0] : [];
    }

    /**
     * Get the letter that students choose for a character, i.e. in lower case.
     *
     * @param string $character
     * @return string the letter, or "" if it is not one, e.g. a space, hyphen or apostrophe. Those are always shown.
     */
    protected static function get_key(string $character): string {
        return preg_match('/\p{L}/u', $character) ? core_text::strtolower($character) : '';
    }

    /**
     * Get the different letters of a word.
     *
     * @param string $word
     * @return string[]
     */
    public static function get_letters(string $word): array {
        return array_values(array_unique(array_filter(array_map([self::class, 'get_key'], self::split($word)), 'strlen')));
    }

    /**
     * Can a word be guessed one letter at a time? Not if it has Chinese characters: there are too many to choose from.
     *
     * @param string $word
     * @return bool
     */
    public static function can_guess(string $word): bool {
        return count(self::get_letters($word)) > 1 && !preg_match('/\p{Han}/u', $word);
    }

    /**
     * Get the letters that students choose from: the alphabets that the words use, and any other letters in them.
     *
     * @param string[] $words
     * @return string[]
     */
    public static function get_keyboard(array $words): array {
        $keys = [];
        foreach (self::ALPHABETS as $script => $alphabet) {
            if (preg_match('/\p{' . $script . '}/u', implode('', $words))) {
                $keys = array_merge($keys, self::split($alphabet));
            }
        }
        $others = array_diff(array_merge([], ...array_map([self::class, 'get_letters'], array_values($words))), $keys);
        sort($others);
        return array_values(array_unique(array_merge($keys, $others)));
    }

    /**
     * Work out how far a student has got with a word.
     *
     * @param string $word
     * @param string[] $guesses the letters, in the order in which they were guessed.
     * @param int $clues how many clues were used. It does not matter when, because the word is only found if
     *     there is water left after all of them.
     * @return bool|null true if the word was found, false if there is no water left, or null if neither has happened yet.
     */
    public static function get_result(string $word, array $guesses, int $clues = 0): ?bool {
        $missing = self::get_letters($word);
        $drops = self::DROPS - max(0, $clues);
        if ($drops <= 0) {
            return false;
        }
        foreach (array_unique(array_map([self::class, 'get_key'], $guesses)) as $guess) {
            if (in_array($guess, $missing, true)) {
                $missing = array_diff($missing, [$guess]);
                if (!$missing) {
                    return true;
                }
            } else if (--$drops <= 0) {
                return false;
            }
        }
        return null;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Find the words that students can guess, and that have a clue.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $words = $this->get_progress()->get_words();
        return parent::get_ready_words(array_values(array_filter(
            $wordinstanceids,
            fn($id) => isset($words[$id]) && self::can_guess($words[$id]->word)
        )));
    }

    /**
     * Get what a student has done so far with the word that they are guessing.
     *
     * @param \stdClass $attempt
     * @param int $wordinstanceid
     * @return array [the letters that were guessed, how many clues were used]
     */
    protected static function get_current(\stdClass $attempt, int $wordinstanceid): array {
        $current = json_decode((string) $attempt->data, true)['current'] ?? [];
        if (($current['wordinstanceid'] ?? 0) !== $wordinstanceid) {
            return [[], 0];
        }
        return [$current['guesses'], $current['clues']];
    }

    /**
     * Save a student's guesses, and score the words that are finished. Guesses and clues are only ever added
     * to those that were saved before, so nobody gets water back by starting a word again.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param array $answers each with wordinstanceid, guesses and clues.
     * @return bool whether the round is finished.
     */
    public function save_guesses(\stdClass $attempt, array $answers): bool {
        $words = array_intersect_key(
            $this->get_progress()->get_words(),
            array_flip(progress::get_attempt_words((int) $attempt->id))
        );
        $known = [];
        foreach ($answers as $answer) {
            $id = (int) $answer['wordinstanceid'];
            if (!isset($words[$id])) {
                throw new \invalid_parameter_exception('A word that is not in this round: ' . $id);
            }
            if (isset(self::get_answers($attempt)[$id])) {
                continue;
            }
            [$guesses, $clues] = self::get_current($attempt, $id);
            $guesses = array_values(array_unique(array_merge($guesses, $answer['guesses'])));
            $clues = max($clues, $answer['clues']);
            $result = self::get_result($words[$id]->word, $guesses, $clues);
            $data = (array) json_decode((string) $attempt->data, true);
            unset($data['current']);
            if ($result === null) {
                $data['current'] = ['wordinstanceid' => $id, 'guesses' => $guesses, 'clues' => $clues];
            } else {
                $known[$id] = $result;
            }
            $attempt->data = json_encode($data);
        }
        return $this->save_answers($attempt, $known);
    }

    /**
     * Hide a word in a text, and also longer forms of it, e.g. "doctors" for "doctor".
     *
     * @param string $text
     * @param string[] $forms the word, and any other forms of it that may be in the text.
     * @return string
     */
    public static function hide_word(string $text, array $forms): string {
        // Longer forms are first, so that they are hidden completely.
        usort($forms, fn($a, $b) => core_text::strlen($b) - core_text::strlen($a));
        foreach (array_filter(array_map('trim', $forms), 'strlen') as $form) {
            $pattern = preg_quote($form, '/');
            if (!preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $form)) {
                // Other words may only contain this one, e.g. "art" in "start". A short word has too many longer ones.
                $ending = core_text::strlen($form) < 4 ? '' : '\p{L}{0,3}';
                $pattern = '(?<!\p{L})' . $pattern . $ending . '(?!\p{L})';
            }
            $text = preg_replace('/' . $pattern . '/iu', self::GAP, $text) ?? $text;
        }
        return $text;
    }

    /**
     * Get the clues to a word.
     *
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @return string[] clue => text. The text of CLUE_AUDIO is the word.
     */
    public function get_clues(string $word, array $sense): array {
        $wanted = array_intersect(self::CLUES, (array) $this->get_config('clues', self::DEFAULT_CLUES));
        if ($this->get_audio() === aibridge::NONE) {
            $wanted = array_diff($wanted, [self::CLUE_AUDIO]);
        }
        $samples = array_merge([], ...array_values($sense['samples']));
        $forms = array_merge([$word], array_column($samples, 'form'));
        $texts = [
            self::CLUE_DEFINITION => self::hide_word($sense['definition'], $forms),
            self::CLUE_SENTENCE => '',
            self::CLUE_GLOSS => $sense['gloss'],
            self::CLUE_AUDIO => $word,
        ];
        foreach ($samples as $sample) {
            $text = self::hide_word($sample['text'], [$word, $sample['form']]);
            if ($text !== $sample['text']) {
                $texts[self::CLUE_SENTENCE] = $text;
                break;
            }
        }
        $texts = array_filter($texts, 'strlen');
        $clues = array_intersect_key($texts, array_flip($wanted));
        if (!array_diff(array_keys($clues), [self::CLUE_AUDIO])) {
            // The word has none of the clues that the teacher chose, or only audio, which some browsers cannot
            // play. Every word that is ready has a definition or a gloss.
            $clues += array_slice(array_diff_key($texts, [self::CLUE_AUDIO => '', self::CLUE_SENTENCE => '']), 0, 1);
        }
        return $clues;
    }

    /**
     * Get the characters of a word, for templates/word.mustache. Characters that belong together are in one part,
     * so that a phrase is only broken at its spaces.
     *
     * @param string $word
     * @return array
     */
    protected static function export_parts(string $word): array {
        return array_map(fn($part) => [
            'characters' => array_map(fn($character) => [
                'character' => $character,
                'key' => self::get_key($character),
            ], self::split($part)),
        ], preg_split('/\s+/u', trim($word)));
    }

    /**
     * Get the words of a round, for templates/grow.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_round(\stdClass $attempt): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $plugin = static::get_component();
        [$records, $entries] = $this->get_round_words($attempt);
        $speaker = $this->get_speaker($records, $entries, $wordlang);
        $answers = self::get_answers($attempt);

        $words = [];
        foreach ($records as $id => $record) {
            $sense = $entries[$record->wordid][0];
            $audio = $speaker($record->word, pronunciation::AREA_WORD, (int) $record->wordid);
            $clues = [];
            foreach ($this->get_clues($record->word, $sense) as $clue => $text) {
                $isaudio = ($clue === self::CLUE_AUDIO);
                $clues[] = [
                    'name' => get_string('clue' . $clue, $plugin),
                    'text' => $isaudio ? '' : $text,
                    'lang' => ($clue === self::CLUE_GLOSS ? $glosslang : $wordlang),
                    'audio' => $isaudio ? $audio : null,
                ];
            }
            $sample = array_merge([], ...array_values($sense['samples']))[0] ?? null;
            [$guesses, $cluesused] = self::get_current($attempt, $id);
            $words[] = [
                'wordinstanceid' => $id,
                'answer' => $answers[$id] ?? '',
                'guesses' => json_encode($guesses),
                'cluesused' => $cluesused,
                'word' => $record->word,
                'parts' => self::export_parts($record->word),
                'clues' => $clues,
                'audio' => $audio,
                'gloss' => $sense['gloss'],
                'definition' => $sense['definition'],
                'sample' => $sample ? ['text' => $sample['text'], 'translation' => $sample['translation']] : null,
            ];
        }
        $all = array_map(fn($word) => $word->word, $this->get_progress()->get_words());
        return [
            'instanceid' => (int) $this->instance->id,
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'drops' => array_fill(0, self::DROPS, true),
            'keys' => self::get_keyboard(array_filter($all, [self::class, 'can_guess'])),
            'words' => $words,
        ];
    }
}
