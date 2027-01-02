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

namespace vocabgame_talk;

use core_text;
use mod_vocab\letters;

/**
 * A live conversation between a student and the AI, as it is kept in the data of the attempt.
 *
 * What was said is known when the conversation is over, as the sound goes directly between the browser and the AI.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conversation {
    /** There is no situation yet. */
    const PHASE_NEW = 'new';

    /** The student can talk. If the page is closed before anything is said, this does not change. */
    const PHASE_READY = 'ready';

    /** The conversation is over, and the results are needed from the AI. */
    const PHASE_FINISHING = 'finishing';

    /** The student has the results. */
    const PHASE_DONE = 'done';

    /** The AI said this. */
    const FROM_AI = 'ai';

    /** The student said this. */
    const FROM_STUDENT = 'student';

    /** The most messages that are kept. */
    const MAX_MESSAGES = 300;

    /** The most characters in a message. */
    const MAX_LENGTH = 1500;

    /** @var array the whole data of the attempt. */
    protected $data;

    /** @var array the conversation. */
    protected $talk;

    /**
     * Constructor.
     *
     * @param \stdClass $attempt
     */
    public function __construct(\stdClass $attempt) {
        $this->data = (array) json_decode((string) $attempt->data, true);
        $this->talk = (array) ($this->data['talk'] ?? []) + [
            'step' => 0, 'phase' => self::PHASE_NEW, 'wanted' => '', 'situation' => '', 'scene' => '', 'character' => '',
            'voice' => '', 'wordids' => [], 'liveid' => 0, 'seconds' => 0, 'messages' => [], 'waits' => [], 'used' => [],
            'results' => [], 'scores' => [], 'comments' => [], 'feedback' => [], 'previous' => null,
        ];
    }

    /**
     * Get the data of the attempt, with the conversation.
     *
     * @return string JSON
     */
    public function get_data(): string {
        return json_encode(['talk' => $this->talk] + $this->data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Get one of the values of the conversation.
     *
     * @param string $name
     * - step (int): how many times the conversation has changed;
     * - phase: see the PHASE constants;
     * - wanted: the situation that the teacher wants, or "" if the AI chooses one;
     * - situation: for the student, and scene: for the AI;
     * - character: who the AI is, and voice: "female", "male", or "" for any;
     * - wordids (int[]): the words that the conversation started with;
     * - liveid (int): the last conversation in the AI bridge, and seconds (int): how long it lasted;
     * - messages: each with from (see the FROM constants) and text;
     * - waits (float[]): how long the student waited before each answer, in seconds;
     * - used (string[]): the words that were heard;
     * - results, scores, comments, feedback: see partner::assess();
     * - previous: if the student tries again, what they did before (see get_next()), or else null.
     * @return mixed
     */
    public function get(string $name) {
        return $this->talk[$name];
    }

    /**
     * Set the situation that the teacher wants.
     *
     * @param string $situation
     */
    public function set_wanted_situation(string $situation): void {
        $this->talk['wanted'] = $situation;
    }

    /**
     * The student can talk now.
     *
     * @param array $setting see partner::prepare().
     * @param int[] $wordids the word instance ids.
     */
    public function prepare(array $setting, array $wordids): void {
        $this->talk = array_merge($this->talk, $setting);
        $this->talk['wordids'] = array_values($wordids);
        $this->talk['phase'] = self::PHASE_READY;
        $this->talk['step']++;
    }

    /**
     * Keep the id of the conversation in the AI bridge. The step stays the same: if the connection fails, the student can
     * start the conversation again.
     *
     * @param int $liveid
     */
    public function set_live(int $liveid): void {
        $this->talk['liveid'] = $liveid;
    }

    /**
     * The conversation is over. If the student did not say anything, they can start again.
     *
     * @param array $messages each with from and text.
     * @param float[] $waits
     * @param int $seconds
     * @param array $words word => string[], the forms that it may have.
     * @return bool whether the student said anything.
     */
    public function finish(array $messages, array $waits, int $seconds, array $words): bool {
        $kept = [];
        foreach ($messages as $message) {
            $from = $message['from'] === self::FROM_AI ? self::FROM_AI : self::FROM_STUDENT;
            $text = core_text::substr(trim(preg_replace('/[\s\p{C}]+/u', ' ', fix_utf8($message['text']))), 0, self::MAX_LENGTH);
            if ($text !== '' && count($kept) < self::MAX_MESSAGES) {
                $kept[] = ['from' => $from, 'text' => $text];
            }
        }
        $this->talk['step']++;
        if (!in_array(self::FROM_STUDENT, array_column($kept, 'from'), true)) {
            return false;
        }
        $this->talk['messages'] = $kept;
        $this->talk['seconds'] = $seconds;
        $this->talk['waits'] = array_slice(array_map(fn($wait) => round(max(0, $wait), 1), $waits), 0, self::MAX_MESSAGES);
        $this->talk['phase'] = self::PHASE_FINISHING;
        $text = implode("\n", $this->get_student_texts());
        $this->talk['used'] = [];
        foreach ($words as $word => $forms) {
            if (letters::hide_word($text, $forms) !== $text) {
                $this->talk['used'][] = (string) $word;
            }
        }
        return true;
    }

    /**
     * Get what the student said.
     *
     * @return string[]
     */
    public function get_student_texts(): array {
        $messages = array_filter($this->talk['messages'], fn($message) => $message['from'] === self::FROM_STUDENT);
        return array_values(array_column($messages, 'text'));
    }

    /**
     * Did the student say this? Capitals and punctuation do not matter, as the student did not write them.
     *
     * @param string $text
     * @return bool
     */
    public function is_said(string $text): bool {
        $simplify = fn($text) => trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', core_text::strtolower($text)));
        $text = $simplify($text);
        return $text !== '' && core_text::strpos($simplify(implode(' ', $this->get_student_texts())), $text) !== false;
    }

    /**
     * Add the results.
     *
     * @param array $assessment see partner::assess().
     * @param int|null $flow see flow::get_score().
     */
    public function set_results(array $assessment, ?int $flow): void {
        $this->talk['results'] = $assessment['results'];
        $this->talk['scores'] = $assessment['scores'] + ['flow' => $flow];
        $this->talk['comments'] = $assessment['comments'];
        $this->talk['feedback'] = $assessment['feedback'];
        $this->talk['phase'] = self::PHASE_DONE;
        $this->talk['step']++;
    }

    /**
     * Get the best score that a word has had, in this conversation and those before it about the same words.
     *
     * @param bool $now whether this conversation counts, or only those before it.
     * @return float[] word => score, from 0 to 1, for the words that have been used.
     */
    public function get_best_scores(bool $now = true): array {
        $best = (array) ($this->talk['previous']['best'] ?? []);
        foreach ($now ? $this->talk['results'] : [] as $result) {
            $score = partner::VERDICTS[$result['verdict']];
            if ($score !== null) {
                $best[$result['word']] = max($score, $best[$result['word']] ?? 0);
            }
        }
        return array_map('floatval', $best);
    }

    /**
     * Get the data of a new attempt, in which the student tries the same conversation again.
     *
     * @return array
     */
    public function get_next(): array {
        $keep = array_flip(['wanted', 'situation', 'scene', 'character', 'voice', 'wordids']);
        return ['talk' => array_intersect_key($this->talk, $keep) + [
            'step' => 1,
            'phase' => self::PHASE_READY,
            'previous' => [
                'scores' => $this->talk['scores'],
                'best' => $this->get_best_scores(),
                'feedback' => $this->talk['feedback'],
            ],
        ]];
    }
}
