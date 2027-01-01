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

use core_text;

/**
 * The letters of words, in any language that is spelled with an alphabet or kana, for games in which
 * students spell words, e.g. "Grow a Word" and the crossword.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class letters {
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
     * Split a word into the characters that people see, e.g. an accented letter is one character.
     *
     * @param string $word
     * @return string[]
     */
    public static function split(string $word): array {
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
    public static function get_key(string $character): string {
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
     * Can a word be spelled with letters, by choosing them one at a time? Not if it has Chinese characters: there are
     * too many to choose from.
     *
     * @param string $word
     * @return bool
     */
    public static function can_spell(string $word): bool {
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
}
