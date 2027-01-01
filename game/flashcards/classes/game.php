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

namespace vocabgame_flashcards;

use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\pronunciation;

/**
 * Flashcards, to revise the words.
 *
 * In each round, a student gets some cards. The front of a card shows a word, its gloss or its
 * definition, or plays its audio. The student thinks of the rest, turns the card over, and says
 * whether they knew it. Cards that they did not know come back until they do, but only the first
 * answer for each word is scored: 1 if they knew it, or 0. The answers are kept in the attempt's
 * data until every card has one. Then the attempt is finished.
 *
 * @package    vocabgame_flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** The front of the card shows the word. */
    const FRONT_WORD = 'word';

    /** The front of the card plays the word. */
    const FRONT_AUDIO = 'audio';

    /** The front of the card shows the word in the students' language. */
    const FRONT_GLOSS = 'gloss';

    /** The front of the card shows the definition. */
    const FRONT_DEFINITION = 'definition';

    /** What can be on the front of the cards. */
    const FRONTS = [self::FRONT_WORD, self::FRONT_AUDIO, self::FRONT_GLOSS, self::FRONT_DEFINITION];

    /** The choices for the number of cards in a round. */
    const WORD_COUNTS = [5, 10, 15, 20, 30];

    /** The default levels of the sample sentences. A card has room for only a few. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Add the flashcards' settings to the game's settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $name = $prefix . 'wordcount';
        $counts = array_combine(self::WORD_COUNTS, self::WORD_COUNTS);
        $mform->addElement('select', $name, get_string('cardcount', $plugin), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);

        $name = $prefix . 'front';
        $fronts = [];
        foreach (self::FRONTS as $front) {
            $fronts[$front] = get_string('front' . $front, $plugin);
        }
        $mform->addElement('select', $name, get_string('frontsetting', $plugin), $fronts);
        $mform->addHelpButton($name, 'frontsetting', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::FRONT_WORD);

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
        $front = (string) ($data->{$prefix . 'front'} ?? '');
        return [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'front' => in_array($front, self::FRONTS, true) ? $front : self::FRONT_WORD,
        ] + parent::get_settings($data, $prefix);
    }

    /**
     * If there is no audio, it cannot be on the front of the cards.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        $errors = parent::validate_settings($data);
        $settings = static::get_settings($data, '');
        if ($settings['front'] === self::FRONT_AUDIO && $settings['audio'] === aibridge::NONE) {
            $errors['front'] = get_string('errorfrontaudio', static::get_component());
        }
        return $errors;
    }

    /**
     * Get what can be on the front of the cards in this activity.
     *
     * @return string[]
     */
    public function get_fronts(): array {
        $fronts = self::FRONTS;
        if ($this->get_audio() == aibridge::NONE) {
            $fronts = array_diff($fronts, [self::FRONT_AUDIO]);
        }
        if (!$this->get_glossary()->has_translations()) {
            $fronts = array_diff($fronts, [self::FRONT_GLOSS]);
        }
        return array_values($fronts);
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
     * Get a round, with what the student chose for the front of the cards.
     *
     * @param \stdClass $attempt
     * @return array
     */
    protected function export_chosen_round(\stdClass $attempt): array {
        return $this->export_round($attempt, optional_param('front', '', PARAM_ALPHA));
    }

    /**
     * Get the cards of a round, for templates/flashcards.mustache.
     *
     * @param \stdClass $attempt
     * @param string $front what the student chose for the front of the cards, or "" for the teacher's choice.
     * @return array
     */
    public function export_round(\stdClass $attempt, string $front = ''): array {
        [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
        $plugin = static::get_component();
        [$words, $entries] = $this->get_round_words($attempt);
        $speaker = $this->get_speaker($words, $entries, $wordlang);
        $answers = self::get_answers($attempt);
        $strman = get_string_manager();

        $cards = [];
        foreach ($words as $id => $word) {
            $sense = $entries[$word->wordid][0];
            $samples = [];
            foreach ($sense['samples'] as $level => $list) {
                // There is room for only one sentence at each level.
                $samples[] = $this->export_level($level) + [
                    'text' => $list[0]['text'],
                    'translation' => $list[0]['translation'],
                    'audio' => $speaker($list[0]['text'], pronunciation::AREA_SAMPLE, $list[0]['id']),
                ];
            }
            $pos = 'pos_' . strtolower($sense['pos']);
            $cards[] = $this->export_level($sense['level']) + [
                'wordinstanceid' => $id,
                'answer' => $answers[$id] ?? '',
                'word' => $word->word,
                'audio' => $speaker($word->word, pronunciation::AREA_WORD, (int) $word->wordid),
                'posname' => $strman->string_exists($pos, 'mod_vocab') ? get_string($pos, 'mod_vocab') : '',
                'gloss' => $sense['gloss'],
                'definition' => $sense['definition'],
                'definitiontranslation' => $sense['definitiontranslation'],
                'samples' => $samples,
            ];
        }
        $fronts = $this->get_fronts();
        if (!in_array($front, $fronts, true)) {
            $front = (string) $this->get_config('front', self::FRONT_WORD);
        }
        return [
            'instanceid' => (int) $this->instance->id,
            'attemptid' => (int) $attempt->id,
            'wordlang' => str_replace('_', '-', $wordlang),
            'glosslang' => str_replace('_', '-', $glosslang),
            'playurl' => $this->get_url()->out(false),
            'fronts' => array_map(fn($name) => [
                'front' => $name,
                'name' => get_string('front' . $name, $plugin),
                'selected' => ($name === $front),
            ], $fronts),
            'cards' => $cards,
        ];
    }
}
