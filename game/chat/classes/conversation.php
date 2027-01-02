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

namespace vocabgame_chat;

use core_text;
use mod_vocab\letters;

/**
 * A conversation between a student and the AI, as it is kept in the data of the attempt.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conversation {
    /** The AI has not said anything yet. */
    const PHASE_NEW = 'new';

    /** The student and the AI are talking. */
    const PHASE_OPEN = 'open';

    /** The student has finished, and the results are needed from the AI. */
    const PHASE_FINISHING = 'finishing';

    /** The student has the results. */
    const PHASE_DONE = 'done';

    /** A message of the AI. */
    const FROM_AI = 'ai';

    /** A message of the student. */
    const FROM_STUDENT = 'student';

    /** The most characters in a message of the student. */
    const MAX_LENGTH = 300;

    /** @var array the whole data of the attempt. */
    protected $data;

    /** @var array the conversation. */
    protected $chat;

    /**
     * Constructor.
     *
     * @param \stdClass $attempt
     */
    public function __construct(\stdClass $attempt) {
        $this->data = (array) json_decode((string) $attempt->data, true);
        $this->chat = (array) ($this->data['chat'] ?? []) + [
            'step' => 0, 'phase' => self::PHASE_NEW, 'wanted' => '', 'situation' => '', 'character' => '',
            'spoken' => false, 'voice' => '', 'messages' => [], 'used' => [], 'results' => [], 'tips' => [],
        ];
    }

    /**
     * Get the data of the attempt, with the conversation.
     *
     * @return string JSON
     */
    public function get_data(): string {
        return json_encode(['chat' => $this->chat] + $this->data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * How many times has the conversation changed?
     *
     * @return int
     */
    public function get_step(): int {
        return $this->chat['step'];
    }

    /**
     * Get the phase.
     *
     * @return string PHASE_xxx
     */
    public function get_phase(): string {
        return $this->chat['phase'];
    }

    /**
     * Get the situation that the teacher wants, or "" if the AI chooses one.
     *
     * @return string
     */
    public function get_wanted_situation(): string {
        return $this->chat['wanted'];
    }

    /**
     * Set the situation that the teacher wants.
     *
     * @param string $situation
     */
    public function set_wanted_situation(string $situation): void {
        $this->chat['wanted'] = $situation;
    }

    /**
     * Get the situation, for the student.
     *
     * @return string
     */
    public function get_situation(): string {
        return $this->chat['situation'];
    }

    /**
     * Get who the AI is.
     *
     * @return string
     */
    public function get_character(): string {
        return $this->chat['character'];
    }

    /**
     * Does the student speak, and hear the AI? If not, they only type and read.
     *
     * @return bool
     */
    public function is_spoken(): bool {
        return (bool) $this->chat['spoken'];
    }

    /**
     * Say whether the student speaks, and hears the AI.
     *
     * @param bool $spoken
     */
    public function set_spoken(bool $spoken): void {
        $this->chat['spoken'] = $spoken;
    }

    /**
     * Get which kind of voice suits the AI's role.
     *
     * @return string "female", "male", or "" for any.
     */
    public function get_voice(): string {
        return $this->chat['voice'];
    }

    /**
     * Get the messages.
     *
     * @return array each with from (FROM_xxx) and text.
     */
    public function get_messages(): array {
        return $this->chat['messages'];
    }

    /**
     * How many messages has the student sent?
     *
     * @return int
     */
    public function count_turns(): int {
        return count($this->get_student_texts());
    }

    /**
     * Get what the student wrote.
     *
     * @return string[]
     */
    public function get_student_texts(): array {
        $messages = array_filter($this->chat['messages'], fn($message) => $message['from'] === self::FROM_STUDENT);
        return array_values(array_column($messages, 'text'));
    }

    /**
     * Get the words that the student has used.
     *
     * @return string[]
     */
    public function get_used_words(): array {
        return $this->chat['used'];
    }

    /**
     * Get the results.
     *
     * @return array each with word, form (as the student wrote it), verdict (see partner::VERDICTS) and comment.
     */
    public function get_results(): array {
        return $this->chat['results'];
    }

    /**
     * Get the tips.
     *
     * @return string[]
     */
    public function get_tips(): array {
        return $this->chat['tips'];
    }

    /**
     * Is the AI's answer needed now?
     *
     * @return bool
     */
    public function is_waiting(): bool {
        $last = end($this->chat['messages']);
        return $this->chat['phase'] === self::PHASE_FINISHING
            || ($this->chat['phase'] === self::PHASE_OPEN && $last['from'] === self::FROM_STUDENT);
    }

    /**
     * The AI starts the conversation.
     *
     * @param array $opening see partner::open().
     */
    public function open(array $opening): void {
        $this->chat['situation'] = $opening['situation'];
        $this->chat['character'] = $opening['character'];
        $this->chat['voice'] = $opening['voice'] ?? '';
        $this->chat['phase'] = self::PHASE_OPEN;
        $this->add_reply($opening['message']);
    }

    /**
     * Add a message of the AI.
     *
     * @param string $text
     */
    public function add_reply(string $text): void {
        if ($text !== '') {
            $this->chat['messages'][] = ['from' => self::FROM_AI, 'text' => $text];
        }
        $this->chat['step']++;
    }

    /**
     * Add a message of the student, and see which words are in it.
     *
     * @param string $text
     * @param array $words word => string[], the forms that it may have.
     * @param int $turns how many messages the student can send. After the last one, the conversation is finished.
     */
    public function add_message(string $text, array $words, int $turns): void {
        $this->chat['messages'][] = ['from' => self::FROM_STUDENT, 'text' => core_text::substr($text, 0, self::MAX_LENGTH)];
        foreach ($words as $word => $forms) {
            if (letters::hide_word($text, $forms) !== $text) {
                $this->add_used_word((string) $word);
            }
        }
        $this->chat['step']++;
        if ($this->count_turns() >= $turns) {
            $this->chat['phase'] = self::PHASE_FINISHING;
        }
    }

    /**
     * The student used a word.
     *
     * @param string $word
     */
    public function add_used_word(string $word): void {
        if (!in_array($word, $this->chat['used'], true)) {
            $this->chat['used'][] = $word;
        }
    }

    /**
     * Did the student write this, in any of their messages?
     *
     * @param string $form
     * @return bool
     */
    public function is_written(string $form): bool {
        $form = core_text::strtolower(trim($form));
        return $form !== '' && core_text::strpos(core_text::strtolower(implode("\n", $this->get_student_texts())), $form) !== false;
    }

    /**
     * The student wants to finish.
     */
    public function finish(): void {
        $this->chat['phase'] = self::PHASE_FINISHING;
        $this->chat['step']++;
    }

    /**
     * Add the results.
     *
     * @param array $results see get_results().
     * @param string[] $tips
     */
    public function set_results(array $results, array $tips): void {
        $this->chat['results'] = $results;
        $this->chat['tips'] = $tips;
        $this->chat['phase'] = self::PHASE_DONE;
        $this->chat['step']++;
    }
}
