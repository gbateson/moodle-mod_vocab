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
use mod_vocab\progress;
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
class game extends \mod_vocab\dictionarygame {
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

    /** The default number of cards in a round. */
    const DEFAULT_WORD_COUNT = 10;

    /** The default levels of the sample sentences. A card has room for only a few. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students say for themselves whether they knew a word, so this is for learning, not for testing.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_LEARN];
    }

    /**
     * Students can always revise, even when they have completed all the words.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return true;
    }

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
     * How many cards are in a round?
     *
     * @return int
     */
    public function get_word_count(): int {
        return max(1, (int) $this->get_config('wordcount', self::DEFAULT_WORD_COUNT));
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

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Choose the words for a round: the words to learn, most urgent first (see progress::choose_words()).
     * If there are not enough, the rest are completed words, least recently played first.
     *
     * @param int $userid
     * @return int[] word instance ids.
     */
    protected function choose_words(int $userid): array {
        $progress = $this->get_progress();
        $stage = $this->instance->stage;
        $count = $this->get_word_count();
        $ready = $this->get_ready_words(array_keys($progress->get_words()));
        if (!$ready) {
            return [];
        }
        $chosen = $progress->choose_words($userid, $stage, $count, $ready);
        if (count($chosen) < $count) {
            $records = $progress->get_progress($userid);
            $completed = [];
            foreach (array_diff($ready, $chosen) as $id) {
                if (!empty($records[$id][$stage]->timecompleted)) {
                    $completed[$id] = (int) $records[$id][$stage]->timelastplayed;
                }
            }
            asort($completed);
            $chosen = array_merge($chosen, array_slice(array_keys($completed), 0, $count - count($chosen)));
        }
        return $chosen;
    }

    /**
     * Get the round that a student is playing, or start a new one.
     *
     * @param int $userid
     * @return \stdClass|null the attempt, or null if there are no cards.
     */
    public function get_round(int $userid): ?\stdClass {
        $progress = $this->get_progress();
        if ($attempt = progress::get_unfinished_attempt((int) $this->instance->id, $userid)) {
            // If the cards that had no answer yet can no longer be shown, the round is over.
            if (!$this->finish_round($attempt)) {
                return $attempt;
            }
        }
        $words = $this->choose_words($userid);
        if (!$words) {
            return null;
        }
        shuffle($words);
        return $progress->start_attempt($this->instance, $userid, $words, 0, ['answers' => []]);
    }

    /**
     * Get the first answers in a round.
     *
     * @param \stdClass $attempt
     * @return int[] word instance id => 1 if the student knew the word, or 0.
     */
    public static function get_answers(\stdClass $attempt): array {
        $data = json_decode((string) $attempt->data, true);
        return array_map('intval', (array) ($data['answers'] ?? []));
    }

    /**
     * Save a student's answers. Only the first answer for each word counts. When all the
     * cards have an answer, the round is finished, and the answers are scored.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param bool[] $answers word instance id => whether the student knew the word.
     * @return bool whether the round is finished.
     */
    public function save_answers(\stdClass $attempt, array $answers): bool {
        global $DB;
        $words = progress::get_attempt_words((int) $attempt->id);
        if ($unknown = array_diff(array_keys($answers), $words)) {
            throw new \invalid_parameter_exception('Words that are not in this round: ' . implode(', ', $unknown));
        }
        $answers = self::get_answers($attempt) + array_map('intval', $answers);
        $attempt->data = json_encode(['answers' => $answers]);
        $attempt->timemodified = time();
        $DB->update_record('vocab_game_attempts', $attempt);
        return $this->finish_round($attempt);
    }

    /**
     * Finish a round, if all its cards have an answer. A word that can no longer be shown, e.g. because it
     * was removed from the activity, is taken out of the round, so that it is not scored as unknown.
     *
     * @param \stdClass $attempt
     * @return bool whether the round is finished.
     */
    protected function finish_round(\stdClass $attempt): bool {
        global $DB;
        $answers = self::get_answers($attempt);
        $words = progress::get_attempt_words((int) $attempt->id);
        $unanswered = array_diff($words, array_keys($answers));
        if ($unanswered && $this->get_ready_words(array_values($unanswered))) {
            return false;
        }
        $transaction = $DB->start_delegated_transaction();
        if ($unanswered) {
            $DB->delete_records_list('vocab_word_usages', 'id', array_keys($unanswered));
        }
        $this->get_progress()->finish_attempt($attempt, array_map('floatval', array_intersect_key($answers, array_flip($words))));
        $transaction->allow_commit();
        return true;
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
        $words = [];
        $all = $this->get_progress()->get_words();
        foreach (progress::get_attempt_words((int) $attempt->id) as $id) {
            if (isset($all[$id])) {
                $words[$id] = $all[$id];
            }
        }
        $entries = $this->get_glossary()->get_entries(array_values(array_map(fn($word) => (int) $word->wordid, $words)));
        $speaker = $this->get_speaker($words, $entries, $wordlang);
        $answers = self::get_answers($attempt);
        $strman = get_string_manager();

        $cards = [];
        foreach ($words as $id => $word) {
            if (!isset($entries[$word->wordid])) {
                continue;
            }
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
