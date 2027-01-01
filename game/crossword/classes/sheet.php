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

namespace vocabgame_crossword;

/**
 * What a student has done in a crossword: the letters, the hints, and the scores. It has its own copy of the words,
 * so that it can be finished, and shown, if the teacher deletes the crossword.
 *
 * It is kept in the attempt's data: crosswordid; words, each with wordinstanceid, word, x, y, down, clue (its type), text
 * (of the clue) and hints (a count); letters ("x,y" => letter); and fixed ("x,y"): the squares that are known to be right,
 * so they cannot be changed.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sheet {
    /** The score of a word that is right, by the number of hints. With more hints, it is 0. */
    const SCORES = [1, 0.9, 0.8];

    /** @var array the data. */
    protected $data;

    /** @var string[] the answers: "x,y" => letter. */
    protected $squares;

    /**
     * Constructor.
     *
     * @param array $data
     */
    public function __construct(array $data) {
        $this->data = $data + ['crosswordid' => 0, 'words' => [], 'letters' => [], 'fixed' => []];
        $this->squares = array_merge([], ...array_map([grid::class, 'get_squares'], $this->data['words']));
    }

    /**
     * Get the sheet of an attempt.
     *
     * @param \stdClass $attempt
     * @return self
     */
    public static function load(\stdClass $attempt): self {
        return new self((array) json_decode((string) $attempt->data, true));
    }

    /**
     * Get the data, to save in the attempt.
     *
     * @return array
     */
    public function get_data(): array {
        return $this->data;
    }

    /**
     * Get the words.
     *
     * @return array
     */
    public function get_words(): array {
        return $this->data['words'];
    }

    /**
     * Get the answers.
     *
     * @return string[] "x,y" => letter.
     */
    public function get_squares(): array {
        return $this->squares;
    }

    /**
     * Get the letter that the student has in a square.
     *
     * @param string $square "x,y"
     * @return string the letter, or "".
     */
    public function get_letter(string $square): string {
        return $this->data['letters'][$square] ?? '';
    }

    /**
     * Is a square known to be right, because of a hint or a correction?
     *
     * @param string $square "x,y"
     * @return bool
     */
    public function is_fixed(string $square): bool {
        return in_array($square, $this->data['fixed'], true);
    }

    /**
     * Is the letter in a square right?
     *
     * @param string $square "x,y"
     * @return bool
     */
    public function is_right(string $square): bool {
        return $this->get_letter($square) === $this->squares[$square];
    }

    /**
     * Put a letter in a square. Squares that are known to be right do not change.
     *
     * @param string $square "x,y"
     * @param string $letter a letter, or "" to clear the square.
     */
    public function set_letter(string $square, string $letter): void {
        if (!isset($this->squares[$square])) {
            throw new \invalid_parameter_exception("There is no square at $square");
        }
        if ($this->is_fixed($square)) {
            return;
        }
        // If more is sent than one letter, only the first is used.
        $letter = grid::get_letters($letter)[0] ?? '';
        if ($letter === '') {
            unset($this->data['letters'][$square]);
        } else {
            $this->data['letters'][$square] = $letter;
        }
    }

    /**
     * Show a letter of a word. It costs a hint, for this word only.
     *
     * @param int $i the index of the word.
     * @param string $square the square that the student chose. If that is known to be right, or is not in the word, the
     *     first empty square is shown, or else the first that is not known to be right.
     */
    public function give_hint(int $i, string $square): void {
        if (!isset($this->data['words'][$i])) {
            throw new \invalid_parameter_exception("There is no word $i");
        }
        $squares = array_keys(grid::get_squares($this->data['words'][$i]));
        $unknown = array_values(array_filter($squares, fn($item) => !$this->is_fixed($item)));
        if (!$unknown) {
            return;
        }
        if (!in_array($square, $unknown, true)) {
            $empty = array_filter($unknown, fn($item) => $this->get_letter($item) === '');
            $square = $empty ? reset($empty) : $unknown[0];
        }
        $this->data['letters'][$square] = $this->squares[$square];
        $this->data['fixed'][] = $square;
        $this->data['words'][$i]['hints']++;
    }

    /**
     * If every square has a letter, check them: take out the wrong ones, and fix the right ones. This costs a hint for
     * each word that had wrong letters. Otherwise, students could find letters free by filling the grid with guesses.
     *
     * @return bool whether there were wrong letters.
     */
    public function correct(): bool {
        if (count($this->data['letters']) < count($this->squares)) {
            return false;
        }
        $wrong = array_filter(array_keys($this->squares), fn($square) => !$this->is_right($square));
        foreach ($this->data['words'] as $i => $word) {
            if (array_intersect(array_keys(grid::get_squares($word)), $wrong)) {
                $this->data['words'][$i]['hints']++;
            }
        }
        $this->data['letters'] = array_diff_key($this->data['letters'], array_flip($wrong));
        $this->data['fixed'] = array_keys($this->data['letters']);
        return (bool) $wrong;
    }

    /**
     * Is every letter right?
     *
     * @return bool
     */
    public function is_complete(): bool {
        return !array_filter(array_keys($this->squares), fn($square) => !$this->is_right($square));
    }

    /**
     * Get the score that a word has if it is right.
     *
     * @param int $hints
     * @return float from 0 to 1.
     */
    public static function get_hint_score(int $hints): float {
        return self::SCORES[$hints] ?? 0;
    }

    /**
     * Get the scores of the words as they are now. A word that is not right, or not finished, scores 0.
     *
     * @return float[] word instance id => score from 0 to 1.
     */
    public function get_scores(): array {
        $scores = [];
        foreach ($this->data['words'] as $word) {
            $wrong = array_filter(array_keys(grid::get_squares($word)), fn($square) => !$this->is_right($square));
            $scores[$word['wordinstanceid']] = $wrong ? 0.0 : self::get_hint_score($word['hints']);
        }
        return $scores;
    }
}
