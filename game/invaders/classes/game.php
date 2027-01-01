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

namespace vocabgame_invaders;

use core_text;
use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * The game "Word Invaders": shoot the falling word that matches the clue.
 *
 * Each word of a round has a wave: its clue, and a few words that fall, one of which is the right one. Only the
 * first shot for each word is scored. It is saved straight away (see \mod_vocab\roundgame). The points that students
 * see while they play are only for fun, and are not saved.
 *
 * @package    vocabgame_invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The clue is the definition of the word, with the word itself hidden. */
    const CLUE_DEFINITION = 'definition';

    /** The clue is the word in the students' language. */
    const CLUE_GLOSS = 'gloss';

    /** The clue is a sample sentence, with a gap for the word. */
    const CLUE_SENTENCE = 'sentence';

    /** The clue is the audio of the word. */
    const CLUE_AUDIO = 'audio';

    /** The kinds of clue. Each word gets one of them. */
    const CLUES = [self::CLUE_DEFINITION, self::CLUE_GLOSS, self::CLUE_SENTENCE, self::CLUE_AUDIO];

    /** The clues that a new game has. More than one of the falling words may fit the gap in a sentence. */
    const DEFAULT_CLUES = [self::CLUE_DEFINITION, self::CLUE_GLOSS];

    /** How fast the words fall. With the first one, they do not fall. Students can choose another speed. */
    const SPEEDS = ['still', 'slow', 'normal', 'fast'];

    /** The default speed. */
    const DEFAULT_SPEED = 'normal';

    /** How many words can fall at the same time. At the first levels, there are fewer (see amd/src/invaders.js). */
    const INVADERS = 6;

    /** The choices for the number of words in a round. */
    const WORD_COUNTS = [5, 10, 15, 20];

    /** The default levels of the sample sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students choose a word from a few.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECOGNIZE];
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
        $mform->addElement('select', $name, get_string('wordcount', $plugin), array_combine(self::WORD_COUNTS, self::WORD_COUNTS));
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);

        $name = $prefix . 'speed';
        $mform->addElement('select', $name, get_string('speed', $plugin), self::get_menu('speed', self::SPEEDS));
        $mform->addHelpButton($name, 'speed', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::DEFAULT_SPEED);

        $name = $prefix . 'clues';
        $clues = self::get_menu('clue', self::CLUES);
        $mform->addElement('autocomplete', $name, get_string('clues', $plugin), $clues, ['multiple' => true]);
        $mform->addHelpButton($name, 'clues', $plugin);
        $mform->setDefault($name, self::DEFAULT_CLUES);

        self::add_level_settings($mform, $prefix);
        self::add_audio_settings($mform, $prefix, $context);
        self::add_material_settings($mform, $prefix, $context);
    }

    /**
     * Get the names of some choices.
     *
     * @param string $prefix of their strings.
     * @param string[] $values
     * @return string[] value => name.
     */
    protected static function get_menu(string $prefix, array $values): array {
        return array_combine($values, array_map(fn($value) => get_string($prefix . $value, static::get_component()), $values));
    }

    /**
     * Get the settings from the game's settings form.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        $speed = (string) ($data->{$prefix . 'speed'} ?? '');
        return [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'speed' => in_array($speed, self::SPEEDS, true) ? $speed : self::DEFAULT_SPEED,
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
    // Playing.
    ////////////////////////////////////////*/

    /**
     * A word can only be recognized if there is another word to choose from.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $words = array_map(fn($word) => self::get_key($word->word), $this->get_progress()->get_words());
        return count(array_unique($words)) > 1 ? parent::get_ready_words($wordinstanceids) : [];
    }

    /**
     * Get a text in a form that can be compared.
     *
     * @param string $text
     * @return string
     */
    protected static function get_key(string $text): string {
        return core_text::strtolower(trim($text));
    }

    /**
     * Get the clue to a word, and another one for browsers that cannot play the audio.
     *
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @param int $seed which of the kinds of clue is used. The word gets another one in another round.
     * @return string[] clue => text. The text of CLUE_AUDIO is the word.
     */
    public function get_clues(string $word, array $sense, int $seed): array {
        $wanted = array_intersect(self::CLUES, (array) $this->get_config('clues', self::DEFAULT_CLUES));
        if ($this->get_audio() === aibridge::NONE) {
            $wanted = array_diff($wanted, [self::CLUE_AUDIO]);
        }
        $texts = $this->get_clue_texts($word, $sense);
        $clues = array_intersect_key($texts + [self::CLUE_AUDIO => $word], array_flip($wanted));
        $kinds = array_keys($clues);
        $kind = $kinds ? $kinds[$seed % count($kinds)] : self::CLUE_AUDIO;
        if (isset($clues[$kind]) && $kind !== self::CLUE_AUDIO) {
            return [$kind => $clues[$kind]];
        }
        // Every word that is ready has a definition or a gloss.
        return array_intersect_key($clues, [$kind => true]) + array_slice($texts, 0, 1);
    }

    /**
     * Choose the words that fall with a word, the most difficult first. A word that the clue may also fit,
     * e.g. a synonym, is not used.
     *
     * @param int $id word instance id.
     * @param string[] $words word instance id => word, for all the words in the activity.
     * @param array $senses word instance id => its main sense, from glossary::get_entries(), for the words that have one.
     * @param string $seed the same words are chosen each time that a round is shown.
     * @return int[] word instance ids.
     */
    public static function choose_others(int $id, array $words, array $senses, string $seed): array {
        $texts = function (int $id) use ($words, $senses): array {
            $sense = $senses[$id] ?? null;
            $texts = $sense ? array_merge([$sense['gloss'], $sense['definition']], $sense['synonyms']) : [];
            return array_filter(array_map([self::class, 'get_key'], array_merge([$words[$id]], $texts)), 'strlen');
        };
        $target = $texts($id);
        $others = [];
        foreach ($words as $other => $word) {
            if ($other !== $id && !array_intersect($target, $texts($other))) {
                // Words with the same part of speech are more difficult, so they are chosen first.
                $same = isset($senses[$other]) && $senses[$other]['pos'] === $senses[$id]['pos'];
                $others[$other] = ($same ? '0' : '1') . md5("$seed-$id-$other");
            }
        }
        asort($others, SORT_STRING);
        // The same word may be in the activity twice, e.g. with capital letters.
        $chosen = [];
        foreach (array_keys($others) as $other) {
            $chosen += [self::get_key($words[$other]) => $other];
        }
        return array_slice(array_values($chosen), 0, self::INVADERS - 1);
    }

    /**
     * Get the words of a round, for templates/invaders.mustache.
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

        $all = array_map(fn($word) => $word->word, $this->get_progress()->get_words());
        $wordids = $this->get_wordids(array_keys($all));
        $entries += $this->get_glossary()->get_entries(array_values(array_diff($wordids, array_keys($entries))));
        $senses = array_map(fn($wordid) => $entries[$wordid][0], array_filter($wordids, fn($wordid) => isset($entries[$wordid])));

        $words = [];
        foreach ($records as $id => $record) {
            $sense = $senses[$id];
            $audio = $speaker($record->word, pronunciation::AREA_WORD, (int) $record->wordid);
            $clues = [];
            foreach ($this->get_clues($record->word, $sense, $attempt->id + $id) as $clue => $text) {
                $isaudio = ($clue === self::CLUE_AUDIO);
                $clues[] = [
                    'name' => get_string('clue' . $clue, $plugin),
                    'text' => $isaudio ? '' : $text,
                    'lang' => ($clue === self::CLUE_GLOSS ? $glosslang : $wordlang),
                    'audio' => $isaudio ? $audio : null,
                ];
            }
            $choices = array_merge([$id], self::choose_others($id, $all, $senses, (string) $attempt->id));
            $words[] = [
                'wordinstanceid' => $id,
                'answer' => $answers[$id] ?? '',
                'word' => $record->word,
                'choices' => json_encode(array_map(fn($choice) => ['id' => $choice, 'word' => $all[$choice]], $choices)),
                'clues' => $clues,
                'audio' => $audio,
                'gloss' => $sense['gloss'],
                'definition' => $sense['definition'],
            ];
        }
        $speed = $this->get_config('speed', self::DEFAULT_SPEED);
        $speeds = self::get_menu('speed', self::SPEEDS);
        return [
            'instanceid' => (int) $this->instance->id,
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'speeds' => array_map(fn($value) => [
                'value' => $value, 'name' => $speeds[$value], 'selected' => ($value === $speed),
            ], self::SPEEDS),
            'invaders' => range(1, self::INVADERS),
            'words' => $words,
        ];
    }
}
