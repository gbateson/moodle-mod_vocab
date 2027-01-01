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

/**
 * tests/generator/lib.php
 *
 * @package    mod_vocab
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

/**
 * Data generator for the Vocabulary activity.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_vocab_generator extends testing_module_generator {
    /**
     * Add a Vocabulary activity.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass the activity record, with "cmid".
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        if (!isset($record->name)) {
            $record->name = 'Vocabulary ' . ($this->instancecount + 1);
        }
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Add words to an activity's word list.
     *
     * @param int $vocabid
     * @param string[] $words
     * @return int[] word id => word.
     */
    public function add_words(int $vocabid, array $words): array {
        global $DB;
        $result = [];
        foreach (array_values($words) as $i => $word) {
            $wordid = $DB->get_field('vocab_words', 'id', ['word' => $word]);
            if (!$wordid) {
                $wordid = $DB->insert_record('vocab_words', (object) ['lemmaid' => 0, 'word' => $word]);
            }
            $DB->insert_record('vocab_word_instances', (object) [
                'vocabid' => $vocabid,
                'wordid' => $wordid,
                'enabled' => 1,
                'sortorder' => $i,
            ]);
            $result[$wordid] = $word;
        }
        return $result;
    }

    /**
     * Add a game to an activity.
     *
     * @param array|stdClass $record with vocabid, stage, and optionally game (default "quiz"),
     *     title, enabled (default 1), configdata (an array), and wordcount (one of its settings).
     * @return int the id of the game instance.
     */
    public function create_game_instance($record): int {
        $record = (array) $record;
        $id = \mod_vocab\progress::add_game_instance(
            (int) $record['vocabid'],
            $record['game'] ?? 'quiz',
            $record['stage'],
            ($record['configdata'] ?? []) + array_intersect_key($record, ['wordcount' => 0]),
            $record['title'] ?? ''
        );
        if (isset($record['enabled']) && !$record['enabled']) {
            \mod_vocab\progress::set_game_instance_enabled($id, false);
        }
        return $id;
    }

    /**
     * Add a crossword to the first crossword game of an activity. It is not checked.
     *
     * @param array|stdClass $record with vocabid, and words of the activity, each with its column, row (from 0) and
     *     direction, e.g. "tiger 0 0 across, tea 0 0 down".
     * @return int the id of the crossword.
     */
    public function create_crossword($record): int {
        global $DB;
        $record = (array) $record;
        $progress = \mod_vocab\progress::create((int) $record['vocabid']);
        $instances = array_column($progress->get_game_instances(false), 'id', 'name');
        $ids = array_column($progress->get_words(), 'id', 'word');
        $layout = [];
        foreach (explode(',', $record['words']) as $text) {
            [$word, $x, $y, $direction] = explode(' ', trim($text));
            $layout[] = [
                'wordinstanceid' => (int) $ids[$word], 'word' => $word, 'x' => (int) $x, 'y' => (int) $y,
                'down' => (int) ($direction === 'down'), 'clue' => 'definition',
            ];
        }
        return $DB->insert_record('vocab_crosswords', (object) [
            'gameinstanceid' => $instances['crossword'],
            'wordcount' => count($layout),
            'layout' => json_encode($layout),
            'timecreated' => time(),
        ]);
    }

    /**
     * Add an attempt at a game, which is finished unless it has no scores.
     *
     * @param array|stdClass $record with vocabid, userid, game (the title of a game in the activity, or
     *     the name of its plugin), words (e.g. "apple, banana") and optionally scores, as percentages
     *     (e.g. "100, 50").
     * @return stdClass the attempt.
     */
    public function create_game_attempt($record): stdClass {
        $record = (array) $record;
        $progress = \mod_vocab\progress::create((int) $record['vocabid']);
        $instances = array_filter($progress->get_game_instances(false), function ($instance) use ($record) {
            return in_array($record['game'], [$instance->title, $instance->name]);
        });
        if (!$instances) {
            throw new coding_exception("The activity has no game called '{$record['game']}'.");
        }
        $ids = array_flip(array_map(fn($word) => $word->word, $progress->get_words()));
        $split = fn($list) => array_map('trim', explode(',', (string) $list));
        $words = array_map(fn($word) => $ids[$word], $split($record['words']));
        $attempt = $progress->start_attempt(reset($instances), (int) $record['userid'], $words);
        if (($record['scores'] ?? '') !== '') {
            $scores = array_map(fn($score) => $score / 100, $split($record['scores']));
            $progress->finish_attempt($attempt, array_combine($words, $scores));
        }
        return $attempt;
    }

    /**
     * Add a word to an activity's word list.
     *
     * @param array|stdClass $record with vocabid and word.
     * @return int the id of the word.
     */
    public function create_word($record): int {
        $record = (array) $record;
        return (int) key($this->add_words((int) $record['vocabid'], [$record['word']]));
    }

    /**
     * Link a question to the word that it is about, for the quiz game.
     *
     * @param array|stdClass $record with word, and question, which is its name.
     */
    public function create_word_question($record): void {
        global $DB;
        $record = (array) $record;
        $wordid = (int) $DB->get_field('vocab_words', 'id', ['word' => $record['word']], MUST_EXIST);
        $questionid = (int) $DB->get_field('question', 'id', ['name' => $record['question'], 'parent' => 0], MUST_EXIST);
        \mod_vocab\progress::link_questions($wordid, [$questionid]);
    }

    /**
     * Add a sense to the dictionary entry of a word, as a draft, with a definition, a gloss, and a sample
     * with its translation, as dictionary::save_entry() saves an AI's reply. It can have related words too.
     *
     * @param array|stdClass $record with word and meaning, and optionally lemma, pos (default NOUN),
     *     level (default A1), definition, gloss, sample, form, translation, wordlang (default en),
     *     glosslang (default ja), synonym, antonym and ai (default 1: the items come from an AI source).
     * @return array the numbers of items that were added.
     */
    public function create_dictionary_sense($record): array {
        global $DB;
        $record = (array) $record;
        $wordid = $DB->get_field('vocab_words', 'MIN(id)', ['word' => $record['word']], MUST_EXIST);
        $sample = ($record['sample'] ?? '');
        $sense = [
            'pos' => $record['pos'] ?? 'NOUN',
            'meaning' => $record['meaning'],
            'level' => $record['level'] ?? 'A1',
            'definition' => $record['definition'] ?? '',
            'gloss' => $record['gloss'] ?? '',
            'samples' => [],
        ];
        if ($sample !== '') {
            $sense['samples'][] = [
                'sentence' => $sample,
                'form' => $record['form'] ?? '',
                'translation' => $record['translation'] ?? '',
            ];
        }
        $sourceid = 0;
        if (!isset($record['ai']) || $record['ai']) {
            $sourceid = \mod_vocab\dictionary::get_ai_source_id(0, 0, 'AI: Dictionary entry');
        }
        $counts = \mod_vocab\dictionary::save_entry((int) $wordid, [
            'lemma' => $record['lemma'] ?? '',
            'senses' => [$sense],
        ], [
            'wordlang' => $record['wordlang'] ?? 'en',
            'glosslang' => $record['glosslang'] ?? 'ja',
            'level' => $record['level'] ?? 'A1',
            'sourceid' => $sourceid,
        ]);
        $related = [];
        foreach (['synonym', 'antonym'] as $relation) {
            if (($record[$relation] ?? '') !== '') {
                $related[] = ['relation' => $relation, 'item' => $record[$relation]];
            }
        }
        if ($related) {
            $params = [$wordid, $sense['pos'], $sense['meaning']];
            $sql = 'SELECT MIN(s.id) FROM {vocab_senses} s JOIN {vocab_words} w ON w.lemmaid = s.lemmaid
                     WHERE w.id = ? AND s.pos = ? AND s.meaning = ?';
            $counts['related'] = \mod_vocab\dictionary::save_related((int) $DB->get_field_sql($sql, $params), $related, $sourceid);
        }
        return $counts;
    }

    /**
     * Get the context in which a course's questions are kept: the course (Moodle 4.x),
     * or its default question bank, which is made if needed (Moodle 5.x).
     *
     * @param \stdClass $course
     * @return \context
     */
    public function get_question_context(\stdClass $course): \context {
        return \context::instance_by_id(\mod_vocab\question_banks::get_default_category($course)->contextid);
    }
}
