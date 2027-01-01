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
 * A game that students play in rounds, e.g. flashcards. Most are for the learn stage, but a game can support others.
 *
 * A round has some words, and each word gets one answer: whether the student knew it. Only the first
 * answer for each word is scored: 1 if they knew it, or 0. The answers are kept in the attempt's data
 * until every word has one, so a round can be continued. Then the attempt is finished.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class roundgame extends dictionarygame {
    /** The default number of words in a round. */
    const DEFAULT_WORD_COUNT = 10;

    /**
     * The answers are the students' own word, or depend on luck, so these games are for learning, not for testing.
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
     * How many words are in a round?
     *
     * @return int
     */
    public function get_word_count(): int {
        return max(1, (int) $this->get_config('wordcount', static::DEFAULT_WORD_COUNT));
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Choose the words for a round: the words to learn, most urgent first (see progress::choose_words()).
     * If there are not enough, and the game is always open, the rest are completed words, least recently played first.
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
        if (static::is_always_open() && count($chosen) < $count) {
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
     * @return \stdClass|null the attempt, or null if there are no words.
     */
    public function get_round(int $userid): ?\stdClass {
        $progress = $this->get_progress();
        if ($attempt = progress::get_unfinished_attempt((int) $this->instance->id, $userid)) {
            // If the words that had no answer yet can no longer be shown, the round is over.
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
     * Get the content of a round, for the game's template.
     *
     * @param \stdClass $attempt
     * @return array
     */
    abstract public function export_round(\stdClass $attempt): array;

    /**
     * Get the content of a round, with what the student chose on the page, e.g. the front of the flashcards.
     * Games with such a choice can override this.
     *
     * @param \stdClass $attempt
     * @return array
     */
    protected function export_chosen_round(\stdClass $attempt): array {
        return $this->export_round($attempt);
    }

    /**
     * Continue the student's round, or start a new one. The game's template and its JavaScript have the name of the game.
     *
     * @param int $userid
     * @return string[] [HTML, the reason why the game cannot be played now, or ""]
     */
    public function render_game(int $userid): array {
        global $OUTPUT, $PAGE;
        if (!$attempt = $this->get_round($userid)) {
            [, $reason] = $this->get_progress()->get_game_state($this, $userid);
            return ['', get_string('game' . ($reason ?: 'notready'), 'mod_vocab')];
        }
        $name = static::get_component() . '/' . static::get_name();
        $regionid = \html_writer::random_id('vocabgame-' . static::get_name() . '-');
        $PAGE->requires->js_call_amd($name, 'init', [$regionid]);
        $data = ['regionid' => $regionid] + $this->export_chosen_round($attempt);
        return [$OUTPUT->render_from_template($name, $data), ''];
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
     * words have an answer, the round is finished, and the answers are scored.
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
        $data = (array) json_decode((string) $attempt->data, true);
        $attempt->data = json_encode(['answers' => $answers] + $data);
        $attempt->timemodified = time();
        $DB->update_record('vocab_game_attempts', $attempt);
        return $this->finish_round($attempt);
    }

    /**
     * Finish a round, if all its words have an answer. A word that can no longer be shown, e.g. because it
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
     * Get the words of a round that are still in the activity, with their dictionary entries.
     *
     * @param \stdClass $attempt
     * @return array [word instance id => word (see progress::get_words()), word id => senses (see glossary::get_entries())],
     *     only for words that have an entry that students can see.
     */
    protected function get_round_words(\stdClass $attempt): array {
        $all = $this->get_progress()->get_words();
        $words = [];
        foreach (progress::get_attempt_words((int) $attempt->id) as $id) {
            if (isset($all[$id])) {
                $words[$id] = $all[$id];
            }
        }
        $entries = $this->get_glossary()->get_entries(array_values(array_map(fn($word) => (int) $word->wordid, $words)));
        return [array_filter($words, fn($word) => isset($entries[$word->wordid])), $entries];
    }
}
