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

namespace vocabgame_say;

use core_text;

/**
 * A sentence that students say or type, and the rules for comparing it with what they said.
 *
 * Capitals and punctuation do not matter, nor do other ways to write the same words, e.g. "I'm" and "I am",
 * or "three" and "3", because browsers that turn speech into text choose one of them. Languages that are written
 * without spaces, e.g. Japanese, are compared one character at a time.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sentence {
    /** The fewest and the most words in a sentence. */
    const WORDS = [3, 12];

    /** The fewest and the most characters in a sentence that is written without spaces. */
    const CHARACTERS = [4, 40];

    /** The characters of languages that are written without spaces, for regular expressions. */
    const UNSPACED = '\p{Han}\p{Hiragana}\p{Katakana}ー\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}';

    /** The most words of a reply that are compared. */
    const MAX_REPLY = 100;

    /** English short forms, and words that are often written in another way. */
    const ENGLISH = [
        "won't" => 'will not', "can't" => 'can not', "shan't" => 'shall not', 'cannot' => 'can not',
        'gonna' => 'going to', 'wanna' => 'want to', 'gotta' => 'got to', 'ok' => 'okay',
        'mr' => 'mister', 'mrs' => 'missus', 'dr' => 'doctor',
        'zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6',
        'seven' => '7', 'eight' => '8', 'nine' => '9', 'ten' => '10', 'eleven' => '11', 'twelve' => '12',
        'thirteen' => '13', 'fourteen' => '14', 'fifteen' => '15', 'sixteen' => '16', 'seventeen' => '17',
        'eighteen' => '18', 'nineteen' => '19', 'twenty' => '20', 'thirty' => '30', 'forty' => '40', 'fifty' => '50',
        'sixty' => '60', 'seventy' => '70', 'eighty' => '80', 'ninety' => '90',
        'first' => '1st', 'second' => '2nd', 'third' => '3rd', 'fourth' => '4th', 'fifth' => '5th', 'sixth' => '6th',
        'seventh' => '7th', 'eighth' => '8th', 'ninth' => '9th', 'tenth' => '10th',
    ];

    /** English endings that can be short for more than one word, e.g. "she's" for "she is" or "she has". */
    const ENDINGS = ["'s" => ['is', 'has', 'us'], "'d" => ['would', 'had']];

    /** @var string the language, e.g. "en". */
    protected $lang;

    /** @var array the parts of the sentence: words, with their punctuation, or characters. Each has text and space. */
    protected $parts = [];

    /** @var array what is compared: each has text, and parts (the indexes of its parts). */
    protected $tokens = [];

    /** @var array the places of the target word in the sentence: each has the indexes of its tokens. */
    protected $targets = [];

    /**
     * Constructor.
     *
     * @param string $text
     * @param string[] $forms the target word, in the forms that it may have in the sentence. The first that is found is used.
     * @param string $lang the language of the sentence.
     */
    public function __construct(string $text, array $forms, string $lang) {
        $this->lang = substr(strtolower($lang), 0, 2);
        $this->parts = self::split($text);
        $this->tokens = $this->get_tokens($this->parts);
        $all = array_column($this->tokens, 'text');
        foreach ($forms as $form) {
            $wanted = array_column($this->get_tokens(self::split($form)), 'text');
            for ($i = 0; $wanted && $i + count($wanted) <= count($all); $i++) {
                if (array_slice($all, $i, count($wanted)) === $wanted) {
                    $this->targets[] = range($i, $i + count($wanted) - 1);
                }
            }
            if ($this->targets) {
                return;
            }
        }
    }

    /**
     * Split a text at its spaces, and between the characters of languages that do not use spaces.
     *
     * @param string $text
     * @return array each with text, and space (bool): whether there is a space after it.
     */
    protected static function split(string $text): array {
        $unspaced = self::UNSPACED;
        preg_match_all("/([$unspaced]\p{M}*|[^\s$unspaced]+)(\s*)/u", trim($text), $matches, PREG_SET_ORDER);
        return array_map(fn($match) => ['text' => $match[1], 'space' => $match[2] !== ''], $matches);
    }

    /**
     * Get what is compared in some parts of a text.
     *
     * @param array $parts from split().
     * @return array each with text, and parts (the indexes of its parts). Punctuation has none.
     */
    protected function get_tokens(array $parts): array {
        $tokens = [];
        foreach ($parts as $i => $part) {
            foreach ($this->normalize($part['text']) as $text) {
                $last = count($tokens) - 1;
                if ($last >= 0 && preg_match('/^[2-9]0$/', $tokens[$last]['text']) && preg_match('/^[1-9]$/', $text)) {
                    // E.g. "twenty five" is the same as "25".
                    $tokens[$last]['text'] = (string) ((int) $tokens[$last]['text'] + (int) $text);
                    $tokens[$last]['parts'][] = $i;
                } else {
                    $tokens[] = ['text' => $text, 'parts' => [$i]];
                }
            }
        }
        return $tokens;
    }

    /**
     * Get the words of a part of a text, in the way in which they are compared.
     *
     * @param string $text
     * @return string[]
     */
    protected function normalize(string $text): array {
        if (class_exists('\\Normalizer')) {
            $text = \Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text;
        }
        $text = str_replace(['’', '‘'], "'", core_text::strtolower($text));
        $text = trim(preg_replace("/[^\p{L}\p{M}\p{N}'ー]+/u", ' ', $text));
        $result = [];
        foreach (preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $word = trim($word, "'");
            if ($this->lang === 'en') {
                $word = self::ENGLISH[$word] ?? $word;
                $word = preg_replace(
                    ["/n't$/", "/'m$/", "/'re$/", "/'ll$/", "/'ve$/"],
                    [' not', ' am', ' are', ' will', ' have'],
                    $word
                );
                $word = preg_replace("/('[sd])$/", ' $1', $word);
                // British and American spelling.
                $word = preg_replace(
                    ['/(\w{2,})our(s|ed|ing|ite|ites)?$/', '/(\w{3,})is(e|es|ed|ing)$/', '/(\w{2,})tre(s?)$/'],
                    ['$1or$2', '$1iz$2', '$1ter$2'],
                    $word
                );
            }
            foreach (explode(' ', $word) as $item) {
                $item = isset(self::ENDINGS[$item]) ? $item : str_replace("'", '', $item);
                if ($item !== '') {
                    $result[] = $item;
                }
            }
        }
        return $result;
    }

    /**
     * Are two words the same, or can one be short for the other?
     *
     * @param string $a
     * @param string $b
     * @return bool
     */
    protected static function is_same(string $a, string $b): bool {
        return $a === $b || in_array($b, self::ENDINGS[$a] ?? [], true) || in_array($a, self::ENDINGS[$b] ?? [], true);
    }

    /**
     * Can students practise with this sentence? It must have the target word, and not be too short or too long.
     *
     * @return bool
     */
    public function is_suitable(): bool {
        $words = count(array_unique(array_merge([], ...array_column($this->tokens, 'parts'))));
        $characters = count(preg_grep('/^[' . self::UNSPACED . ']/u', array_column($this->parts, 'text')));
        [$min, $max] = ($characters * 2 > count($this->parts) ? self::CHARACTERS : self::WORDS);
        return $this->targets && $words >= $min && $words <= $max;
    }

    /**
     * Compare a reply with the sentence: which of its words are in the reply, in the same order?
     *
     * @param string $reply
     * @return \stdClass parts (int[], the indexes of the parts that were heard), percent (0 to 100: how much of
     *     the sentence and the reply is the same) and target (bool: whether the target word was heard, in one of its places).
     */
    public function compare(string $reply): \stdClass {
        $heard = array_column(array_slice($this->get_tokens(self::split($reply)), 0, self::MAX_REPLY), 'text');
        $wanted = array_column($this->tokens, 'text');
        $target = array_flip(array_merge([], ...$this->targets));

        // The longest common subsequence. The target word is worth more than all the others, so that it is found if it is there.
        $best = array_fill(0, count($wanted) + 1, array_fill(0, count($heard) + 1, 0));
        for ($i = count($wanted) - 1; $i >= 0; $i--) {
            for ($j = count($heard) - 1; $j >= 0; $j--) {
                $best[$i][$j] = max($best[$i + 1][$j], $best[$i][$j + 1]);
                if (self::is_same($wanted[$i], $heard[$j])) {
                    $best[$i][$j] = max($best[$i][$j], $best[$i + 1][$j + 1] + (isset($target[$i]) ? 1000 : 1));
                }
            }
        }
        $found = [];
        for ($i = 0, $j = 0; $i < count($wanted) && $j < count($heard);) {
            if ($best[$i][$j] === $best[$i + 1][$j]) {
                $i++;
            } else if ($best[$i][$j] === $best[$i][$j + 1]) {
                $j++;
            } else {
                $found[] = $i++;
                $j++;
            }
        }
        $missed = [];
        foreach (array_diff_key($this->tokens, array_flip($found)) as $token) {
            $missed = array_merge($missed, $token['parts']);
        }
        $parts = array_merge([], ...array_column(array_intersect_key($this->tokens, array_flip($found)), 'parts'));
        return (object) [
            'parts' => array_values(array_unique(array_diff($parts, $missed))),
            'percent' => (int) floor(100 * count($found) / max(1, count($wanted), count($heard))),
            'target' => (bool) array_filter($this->targets, fn($place) => !array_diff($place, $found)),
        ];
    }

    /**
     * Get the parts of the sentence.
     *
     * @return array each with text, space (bool: whether there is a space after it), and target (bool: whether it is, or
     *     is in, the target word).
     */
    public function get_parts(): array {
        $tokens = array_intersect_key($this->tokens, array_flip(array_merge([], ...$this->targets)));
        $target = array_merge([], ...array_column($tokens, 'parts'));
        $result = [];
        foreach ($this->parts as $i => $part) {
            $result[] = $part + ['target' => in_array($i, $target, true)];
        }
        return $result;
    }

    /**
     * Is there nothing to compare in a reply, e.g. only punctuation?
     *
     * @param string $reply
     * @return bool
     */
    public function is_empty_reply(string $reply): bool {
        return !$this->get_tokens(self::split($reply));
    }
}
