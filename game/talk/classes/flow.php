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

/**
 * How well a conversation flowed: how much the student said, in how long sentences, and how long they waited before they
 * answered. This is measured, not judged by an AI, so it is the same for everyone.
 *
 * It is kind to thinking: a few seconds cost nothing.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class flow {
    /**
     * What is needed for the full score at each level of the CEFR: the words that the student says in each minute of the
     * conversation, of which the AI needs about half, and the words in each answer.
     */
    const TARGETS = [
        'A1' => [15, 3], 'A2' => [20, 5], 'B1' => [30, 7], 'B2' => [40, 9], 'C1' => [45, 10], 'C2' => [50, 10],
    ];

    /** Waiting for so many seconds costs nothing. */
    const WAIT_FREE = 4;

    /** After so many seconds, there are no points for speaking without a long wait. */
    const WAIT_MOST = 12;

    /** How much each part counts: the words in a minute, the words in an answer, and the wait. */
    const WEIGHTS = ['amount' => 50, 'length' => 25, 'wait' => 25];

    /** The shortest time, in seconds, for which words are counted, so that a few quick words are not a full score. */
    const MIN_SECONDS = 60;

    /**
     * Get the score.
     *
     * @param string[] $texts what the student said.
     * @param float[] $waits how long they waited before they spoke, in seconds.
     * @param int $seconds how long the conversation lasted.
     * @param string $level of the CEFR.
     * @return int from 0 to 100.
     */
    public static function get_score(array $texts, array $waits, int $seconds, string $level): int {
        [$amount, $length] = self::TARGETS[$level] ?? self::TARGETS['A2'];
        $counts = array_filter(array_map([self::class, 'count_words'], $texts));
        if (!$counts) {
            return 0;
        }
        $words = array_sum($counts);
        $parts = [
            'amount' => $words / (max($seconds, self::MIN_SECONDS) / 60) / $amount,
            'length' => $words / count($counts) / $length,
        ];
        if ($waits) {
            $wait = self::get_median($waits);
            $parts['wait'] = (self::WAIT_MOST - $wait) / (self::WAIT_MOST - self::WAIT_FREE);
        }
        $total = 0;
        $most = 0;
        foreach ($parts as $name => $part) {
            $total += self::WEIGHTS[$name] * max(0, min(1, $part));
            $most += self::WEIGHTS[$name];
        }
        return (int) round(100 * $total / $most);
    }

    /**
     * Count the words in a text. In languages that are written without spaces, two characters count as a word.
     * "Um" does not count.
     *
     * @param string $text
     * @return int
     */
    public static function count_words(string $text): int {
        $text = preg_replace('/(?<!\p{L})(u+[hm]+|e+r+m*|h+m+|m+)(?!\p{L})/iu', ' ', $text);
        $unspaced = '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]/u';
        $characters = preg_match_all($unspaced, $text);
        $words = preg_match_all("/[\p{L}\p{N}][\p{L}\p{M}\p{N}'’-]*/u", preg_replace($unspaced, ' ', $text));
        return $words + (int) ceil($characters / 2);
    }

    /**
     * Get the median, which one long wait does not change much.
     *
     * @param float[] $values
     * @return float
     */
    protected static function get_median(array $values): float {
        sort($values);
        $middle = intdiv(count($values), 2);
        return count($values) % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }
}
