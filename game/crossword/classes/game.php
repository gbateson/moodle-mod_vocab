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

use mod_vocab\glossary;
use mod_vocab\letters;
use mod_vocab\opening;
use mod_vocab\progress;
use mod_vocab\pronunciation;

/**
 * A crossword game. Teachers make crosswords from the words of the activity, on the page manage.php. They are
 * made in the teacher's browser (amd/src/generator.js), and checked here before they are saved.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\dictionarygame {
    /** A student can do a crossword again when this much time has passed since they finished it. */
    const REPEAT_DELAY = DAYSECS;

    /** The clue is the definition. */
    const CLUE_DEFINITION = 'definition';

    /** The clue is a sample sentence, with a gap for the word. */
    const CLUE_SENTENCE = 'sentence';

    /** The clue is the word in the students' language. */
    const CLUE_GLOSS = 'gloss';

    /** Each word in a crossword has a clue of a random type. */
    const CLUE_RANDOM = 'random';

    /** The types of clue. If a word does not have the type that is wanted, it gets the first of these that it has. */
    const CLUES = [self::CLUE_DEFINITION, self::CLUE_SENTENCE, self::CLUE_GLOSS];

    /** The default number of words in a crossword. */
    const DEFAULT_WORD_COUNT = 8;

    /** The choices for the number of words in a crossword. */
    const WORD_COUNTS = [4, 5, 6, 7, 8, 9, 10, 12];

    /** The most crosswords that can be made at once. */
    const MAX_CROSSWORDS = 20;

    /** The default levels of the sample sentences. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students bring the words to mind, without choices.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECALL];
    }

    /**
     * Students can do a crossword again, or another one, even when they have completed all the words.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return true;
    }

    /*////////////////////////////////////////
    // Settings.
    ////////////////////////////////////////*/

    /**
     * Add the game's settings to its settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $name = $prefix . 'clue';
        $clues = [];
        foreach (array_merge(self::CLUES, [self::CLUE_RANDOM]) as $clue) {
            $clues[$clue] = get_string('clue' . $clue, $plugin);
        }
        $mform->addElement('select', $name, get_string('clue', $plugin), $clues);
        $mform->addHelpButton($name, 'clue', $plugin);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::CLUE_DEFINITION);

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
        $clue = (string) ($data->{$prefix . 'clue'} ?? '');
        $clues = array_merge(self::CLUES, [self::CLUE_RANDOM]);
        return [
            'clue' => in_array($clue, $clues, true) ? $clue : self::CLUE_DEFINITION,
        ] + parent::get_settings($data, $prefix);
    }

    /*////////////////////////////////////////
    // Crosswords.
    ////////////////////////////////////////*/

    /**
     * Get the page where teachers make crosswords.
     *
     * @return array [\moodle_url, the text of the link]
     */
    public function get_prepare_link(): ?array {
        $url = new \moodle_url('/mod/vocab/game/crossword/manage.php', [
            'id' => $this->cm->id,
            'instanceid' => $this->instance->id,
        ]);
        return [$url, get_string('makecrosswords', static::get_component())];
    }

    /**
     * Get the game's crosswords.
     *
     * @return array crossword id => its words, each with wordinstanceid, word, x, y, down and clue (the type of clue
     *     that it has if the clues are random).
     */
    public function get_crosswords(): array {
        global $DB;
        $records = $DB->get_records('vocab_crosswords', ['gameinstanceid' => $this->instance->id], 'wordcount, id');
        return array_map(fn($record) => (array) json_decode((string) $record->layout, true), $records);
    }

    /**
     * Get the clues that words have.
     *
     * @param \stdClass[] $records from progress::get_words().
     * @return array word instance id => clues: type => text. [] if the word has no approved entry.
     */
    protected function get_word_clues(array $records): array {
        $entries = $this->get_glossary()->get_entries(array_map(fn($record) => (int) $record->wordid, array_values($records)));
        return array_map(
            fn($record) => isset($entries[$record->wordid])
                ? $this->get_clue_texts($record->word, $entries[$record->wordid][0]) : [],
            $records
        );
    }

    /**
     * Get the words that can be in crosswords, with their clues, and why the others cannot.
     *
     * @return array [word instance id => [word, letters, lengths, clues: type => text], word instance id => [word, reason:
     *     spelling, short, long or noclue]]
     */
    public function get_usable_words(): array {
        $records = $this->get_progress()->get_words();
        $clues = $this->get_word_clues($records);
        $usable = [];
        $unusable = [];
        foreach ($records as $id => $record) {
            $reason = grid::get_problem($record->word) ?: ($clues[$id] ? '' : 'noclue');
            if ($reason !== '') {
                $unusable[$id] = ['word' => $record->word, 'reason' => $reason];
                continue;
            }
            $usable[$id] = [
                'word' => $record->word,
                'letters' => grid::get_letters($record->word),
                'lengths' => grid::get_lengths($record->word),
                'clues' => $clues[$id],
            ];
        }
        return [$usable, $unusable];
    }

    /**
     * Save a crossword that was made in a teacher's browser.
     *
     * @param array $words each with wordinstanceid, x, y, down and clue.
     * @return int the id of the crossword.
     */
    public function save_crossword(array $words): int {
        global $DB;
        [$usable] = $this->get_usable_words();
        $layout = [];
        foreach ($words as $word) {
            $id = (int) $word['wordinstanceid'];
            if (!isset($usable[$id]) || !in_array($word['clue'], self::CLUES, true)) {
                throw new \invalid_parameter_exception('This word, or its clue, cannot be used: ' . $id);
            }
            // The word is kept too, so that the crossword still works if the word is removed from the activity.
            $layout[] = [
                'wordinstanceid' => $id,
                'word' => $usable[$id]['word'],
                'x' => (int) $word['x'],
                'y' => (int) $word['y'],
                'down' => (int) !empty($word['down']),
                'clue' => $word['clue'],
            ];
        }
        if (!grid::is_valid($layout)) {
            throw new \invalid_parameter_exception('This is not a crossword');
        }
        return $DB->insert_record('vocab_crosswords', (object) [
            'gameinstanceid' => $this->instance->id,
            'wordcount' => count($layout),
            'layout' => json_encode($layout),
            'timecreated' => time(),
        ]);
    }

    /**
     * Delete a crossword.
     *
     * @param int $id
     */
    public function delete_crossword(int $id): void {
        global $DB;
        $DB->delete_records('vocab_crosswords', ['id' => $id, 'gameinstanceid' => $this->instance->id]);
    }

    /**
     * Get what the page that makes crosswords needs, for templates/manage.mustache.
     *
     * @return array
     */
    public function export_manage(): array {
        [$wordlang, $glosslang] = $this->get_html_languages();
        $plugin = static::get_component();
        [$usable, $unusable] = $this->get_usable_words();
        $current = $this->get_progress()->get_words();
        $crosswords = [];
        foreach ($this->get_crosswords() as $id => $words) {
            $crosswords[] = [
                'id' => $id,
                'words' => array_map(fn($word) => $word + [
                    'letters' => grid::get_letters($word['word']),
                    'lengths' => grid::get_lengths($word['word']),
                    'removed' => !isset($current[$word['wordinstanceid']]),
                ], $words),
            ];
        }
        $reasons = [];
        foreach ($unusable as $word) {
            $reasons[$word['reason']][] = $word['word'];
        }
        $words = [];
        foreach ($usable as $id => $word) {
            $words[] = ['id' => $id] + $word;
        }
        $count = min(self::MAX_CROSSWORDS, max(1, (int) ceil(count($usable) / self::DEFAULT_WORD_COUNT)));
        $export = fn($numbers, $default) => array_map(fn($number) => [
            'number' => $number,
            'selected' => ($number === $default),
        ], $numbers);
        return [
            'wordlang' => $wordlang,
            'canmake' => count($usable) >= grid::MIN_WORDS,
            'minwords' => grid::MIN_WORDS,
            'usablecount' => count($usable),
            'crosswordcounts' => $export(range(1, self::MAX_CROSSWORDS), $count),
            'wordcounts' => $export(self::WORD_COUNTS, self::DEFAULT_WORD_COUNT),
            'unusable' => array_map(fn($reason) => [
                'reason' => get_string('unusable' . $reason, $plugin),
                'words' => implode(', ', $reasons[$reason]),
            ], array_keys($reasons)),
            // This is too long to be an argument of js_call_amd().
            'data' => json_encode([
                'instanceid' => (int) $this->instance->id,
                'clue' => (string) $this->get_config('clue', self::CLUE_DEFINITION),
                'cluetypes' => self::CLUES,
                'wordlang' => $wordlang,
                'glosslang' => $glosslang,
                'minwords' => grid::MIN_WORDS,
                'columns' => grid::MAX_COLUMNS,
                'rows' => grid::MAX_ROWS,
                'words' => $words,
                'crosswords' => $crosswords,
            ]),
        ];
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get a student's attempts.
     *
     * @param int $userid
     * @return \stdClass[] attempt id => attempt, with "sheet", newest first.
     */
    protected function get_attempts(int $userid): array {
        global $DB;
        $params = ['gameinstanceid' => $this->instance->id, 'userid' => $userid];
        $attempts = $DB->get_records('vocab_game_attempts', $params, 'id DESC');
        foreach ($attempts as $attempt) {
            $attempt->sheet = sheet::load($attempt);
        }
        return $attempts;
    }

    /**
     * Get the crosswords that a student can choose from, and how they have done them.
     *
     * @param int $userid
     * @return array[] each with crosswordid (0 if a teacher has deleted it), attemptid (the unfinished attempt, or 0),
     *     resultid (the last finished attempt, or 0), wordcount, best (score, or null), and:
     *     timeopen: when it can be done again, or 0 if it can be done now, as teachers who preview it always can;
     *     locked: whether the student has not reached any of its words yet.
     */
    public function get_choices(int $userid): array {
        $attempts = $this->get_attempts($userid);
        $reached = $this->get_progress()->get_reached_words($userid, $this->instance->stage);
        $clues = $this->get_word_clues($this->get_progress()->get_words(true));
        $preview = $this->get_progress()->can_preview($userid);
        $choices = [];
        foreach ($this->get_crosswords() as $id => $words) {
            $ids = array_column($words, 'wordinstanceid');
            $own = array_filter($attempts, fn($attempt) => $attempt->sheet->get_data()['crosswordid'] == $id);
            $finished = array_filter($own, fn($attempt) => $attempt->status == progress::ATTEMPT_FINISHED);
            $unfinished = array_diff_key($own, $finished);
            $last = max(array_merge([0], array_column($finished, 'timecompleted')));
            $timeopen = $last + self::REPEAT_DELAY;
            if (!$own && array_filter($ids, fn($id) => empty($clues[$id]))) {
                continue; // E.g. a definition is no longer approved. Teachers are told (see get_problems()).
            }
            $choices[] = [
                'crosswordid' => $id,
                'attemptid' => (int) array_key_first($unfinished),
                'resultid' => (int) array_key_first($finished),
                'wordcount' => count($words),
                'best' => $finished ? (float) max(array_column($finished, 'score')) : null,
                'timeopen' => ($last && !$preview && $timeopen > time()) ? $timeopen : 0,
                'locked' => !array_intersect($ids, $reached),
            ];
        }
        $ids = array_column($choices, 'crosswordid');
        foreach ($attempts as $id => $attempt) {
            $data = $attempt->sheet->get_data();
            if ($attempt->status != progress::ATTEMPT_FINISHED && !in_array($data['crosswordid'], $ids)) {
                // The teacher has deleted this crossword, but the student can finish it.
                $choices[] = [
                    'crosswordid' => 0, 'attemptid' => $id, 'resultid' => 0, 'wordcount' => count($data['words']),
                    'best' => null, 'timeopen' => 0, 'locked' => false,
                ];
            }
        }
        return $choices;
    }

    /**
     * Start a crossword, or continue it. The words that the student has not reached yet are only for practice: they
     * are in the crossword, but are not scored.
     *
     * @param int $crosswordid
     * @param int $userid
     * @return \stdClass|null the attempt, or null if the student cannot do this crossword now.
     */
    public function start_crossword(int $crosswordid, int $userid): ?\stdClass {
        global $DB;
        $choice = array_column($this->get_choices($userid), null, 'crosswordid')[$crosswordid] ?? null;
        if (!$crosswordid || !$choice) {
            return null;
        }
        if ($choice['attemptid']) {
            return $DB->get_record('vocab_game_attempts', ['id' => $choice['attemptid']], '*', MUST_EXIST);
        }
        if ($choice['timeopen'] || $choice['locked']) {
            return null;
        }
        $words = $this->get_crosswords()[$crosswordid];
        $clues = $this->get_word_clues($this->get_progress()->get_words(true));
        $wanted = $this->get_config('clue', self::CLUE_DEFINITION);
        foreach ($words as $i => $word) {
            $texts = $clues[$word['wordinstanceid']] ?? [];
            if (!$texts) {
                return null;
            }
            $type = ($wanted === self::CLUE_RANDOM) ? $word['clue'] : $wanted;
            $type = isset($texts[$type]) ? $type : array_key_first($texts);
            $words[$i] = ['clue' => $type, 'text' => $texts[$type], 'hints' => 0] + $word;
        }
        $progress = $this->get_progress();
        $reached = $progress->get_reached_words($userid, $this->instance->stage);
        $sheet = new sheet(['crosswordid' => $crosswordid, 'words' => $words]);
        return $progress->start_attempt(
            $this->instance,
            $userid,
            array_intersect(array_column($words, 'wordinstanceid'), $reached),
            0,
            $sheet->get_data()
        );
    }

    /**
     * Save what a student did in a crossword. If that fills the grid, it is checked.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param array $letters the squares that have changed: x, y and letter ("" if it was cleared).
     * @param array $hints the hints that the student wants: word (its index), x and y.
     * @param bool $finish whether the student wants to stop.
     * @return array [sheet, bool: whether wrong letters were removed, bool: whether the crossword is finished]
     */
    public function play(\stdClass $attempt, array $letters, array $hints = [], bool $finish = false): array {
        global $DB;
        $sheet = sheet::load($attempt);
        foreach ($letters as $letter) {
            $sheet->set_letter($letter['x'] . ',' . $letter['y'], $letter['letter']);
        }
        foreach ($hints as $hint) {
            $sheet->give_hint($hint['word'], $hint['x'] . ',' . $hint['y']);
        }
        $corrected = $sheet->correct();
        $finish = $finish || $sheet->is_complete();
        $attempt->data = json_encode($sheet->get_data());
        $attempt->timemodified = time();

        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('vocab_game_attempts', $attempt);
        if ($finish) {
            // A word that was removed from the activity is not scored, so that it does not count as unknown.
            $current = $this->get_progress()->get_words();
            $words = progress::get_attempt_words((int) $attempt->id);
            $scored = array_filter($words, fn($id) => isset($current[$id]));
            $DB->delete_records_list('vocab_word_usages', 'id', array_keys(array_diff_key($words, $scored)));
            $scores = array_intersect_key($sheet->get_scores(), array_flip($scored));
            $this->get_progress()->finish_attempt($attempt, $scores);
        }
        $transaction->allow_commit();
        return [$sheet, $corrected, $finish];
    }

    /**
     * Get the languages of the words and glosses, as in HTML.
     *
     * @return string[] [word language, gloss language]
     */
    protected function get_html_languages(): array {
        return array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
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
     * Students can see a finished crossword after the games close.
     *
     * @param int $userid
     * @return string
     */
    public function get_page_action(int $userid): string {
        global $DB;
        $params = [
            'id' => optional_param('attemptid', 0, PARAM_INT),
            'gameinstanceid' => $this->instance->id,
            'userid' => $userid,
            'status' => progress::ATTEMPT_FINISHED,
        ];
        return $DB->record_exists('vocab_game_attempts', $params) ? opening::VIEW : opening::PLAY;
    }

    /**
     * Get the page that the student wants: the list of crosswords, a crossword to do, or a finished one. The page's
     * parameters are crosswordid, to start a crossword or continue it, and attemptid, to continue it or show its result.
     *
     * @param int $userid
     * @return string[] [HTML, ""], as the list can always be shown.
     */
    public function render_game(int $userid): array {
        global $DB, $OUTPUT, $PAGE;
        $crosswordid = optional_param('crosswordid', 0, PARAM_INT);
        $attemptid = optional_param('attemptid', 0, PARAM_INT);
        $plugin = static::get_component();
        $attempt = null;
        $html = '';
        if ($crosswordid) {
            if (!$attempt = $this->start_crossword($crosswordid, $userid)) {
                $html = $OUTPUT->notification(get_string('notavailable', $plugin), \core\output\notification::NOTIFY_WARNING);
            }
        } else if ($attemptid) {
            $params = ['id' => $attemptid, 'gameinstanceid' => $this->instance->id, 'userid' => $userid];
            $attempt = $DB->get_record('vocab_game_attempts', $params, '*', MUST_EXIST);
        }
        if (!$attempt) {
            return [$html . $OUTPUT->render_from_template("$plugin/list", $this->export_list($userid)), ''];
        }
        if ($attempt->status == progress::ATTEMPT_FINISHED) {
            $html = $this->render_attempt($attempt);
        } else {
            $regionid = \html_writer::random_id('vocabgame-crossword-');
            $PAGE->requires->js_call_amd("$plugin/play", 'init', [$regionid]);
            $html = $OUTPUT->render_from_template("$plugin/play", ['regionid' => $regionid] + $this->export_play($attempt));
        }
        $link = \html_writer::link($this->get_url(), get_string('chooseanother', $plugin), ['class' => 'btn btn-secondary']);
        return [$html . $link, ''];
    }

    /**
     * Get the list of crosswords, for templates/list.mustache.
     *
     * @param int $userid
     * @return array
     */
    public function export_list(int $userid): array {
        $plugin = static::get_component();
        $choices = [];
        foreach ($this->get_choices($userid) as $i => $choice) {
            $url = $this->get_url();
            if ($choice['attemptid']) {
                $url->param('attemptid', $choice['attemptid']);
            } else {
                $url->param('crosswordid', $choice['crosswordid']);
            }
            $resulturl = $this->get_url();
            $resulturl->param('attemptid', $choice['resultid']);
            $closed = '';
            if ($choice['attemptid']) {
                $action = get_string('continue', $plugin);
            } else if ($choice['timeopen']) {
                $closed = get_string('opensagain', $plugin, userdate($choice['timeopen'], get_string('strftimedatetimeshort')));
            } else if ($choice['locked']) {
                $closed = get_string('gamelocked', 'mod_vocab');
            } else {
                $action = get_string($choice['resultid'] ? 'tryagain' : 'start', $plugin);
            }
            $choices[] = [
                'number' => $i + 1,
                'title' => get_string('wordsincrossword', $plugin, $choice['wordcount']),
                'best' => $choice['best'] === null ? '' : get_string('bestscore', $plugin, round($choice['best'])),
                'closed' => $closed,
                'action' => $closed ? '' : $action,
                'url' => $url->out(false),
                'resulturl' => $choice['resultid'] ? $resulturl->out(false) : '',
            ];
        }
        return ['choices' => $choices];
    }

    /**
     * Get the squares of a crossword, in rows, for the templates.
     *
     * @param sheet $sheet
     * @param bool $answers whether to show the answers.
     * @return array
     */
    protected static function export_rows(sheet $sheet, bool $answers): array {
        $squares = $sheet->get_squares();
        $numbers = grid::get_numbers($sheet->get_words());
        $places = array_map(fn($square) => array_map('intval', explode(',', $square)), array_keys($squares));
        $rows = [];
        foreach (range(0, max(array_column($places, 1))) as $y) {
            $row = [];
            foreach (range(0, max(array_column($places, 0))) as $x) {
                $square = "$x,$y";
                $used = isset($squares[$square]);
                $row[] = [
                    'used' => $used,
                    'x' => $x,
                    'y' => $y,
                    'number' => $numbers[$square] ?? '',
                    'letter' => $used ? ($answers ? $squares[$square] : $sheet->get_letter($square)) : '',
                    'fixed' => $used && !$answers && $sheet->is_fixed($square),
                    'missed' => $used && $answers && !$sheet->is_right($square),
                ];
            }
            $rows[] = ['squares' => $row];
        }
        return $rows;
    }

    /**
     * Get the words of a crossword, across and down, for the templates.
     *
     * @param sheet $sheet
     * @param \Closure $export (array $word, int $index): array, what the template needs to know about a word.
     * @return array
     */
    protected function export_directions(sheet $sheet, \Closure $export): array {
        [$wordlang, $glosslang] = $this->get_html_languages();
        $numbers = grid::get_numbers($sheet->get_words());
        $directions = [];
        foreach (['across', 'down'] as $down => $name) {
            $words = [];
            foreach ($sheet->get_words() as $i => $word) {
                if ((int) $word['down'] === $down) {
                    $words[] = [
                        'index' => $i,
                        'number' => $numbers[$word['x'] . ',' . $word['y']],
                        'text' => $word['text'],
                        'lang' => $word['clue'] === self::CLUE_GLOSS ? $glosslang : $wordlang,
                        'lengths' => grid::get_lengths($word['word']),
                    ] + $export($word, $i);
                }
            }
            usort($words, fn($a, $b) => $a['number'] - $b['number']);
            if ($words) {
                $directions[] = ['name' => get_string($name, static::get_component()), 'words' => $words];
            }
        }
        return $directions;
    }

    /**
     * Get an unfinished crossword, for templates/play.mustache. The answers are not in it.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_play(\stdClass $attempt): array {
        $sheet = sheet::load($attempt);
        $scored = progress::get_attempt_words((int) $attempt->id);
        $all = array_map(fn($word) => $word->word, $this->get_progress()->get_words());
        $all = array_merge($all, array_column($sheet->get_words(), 'word'));
        $resulturl = $this->get_url();
        $resulturl->param('attemptid', $attempt->id);
        return [
            'attemptid' => (int) $attempt->id,
            'resulturl' => $resulturl->out(false),
            'wordlang' => $this->get_html_languages()[0],
            'rows' => self::export_rows($sheet, false),
            'directions' => $this->export_directions($sheet, fn($word) => [
                'x' => $word['x'],
                'y' => $word['y'],
                'down' => (int) $word['down'],
                'length' => count(grid::get_letters($word['word'])),
                'hints' => $word['hints'],
                'scored' => (int) in_array($word['wordinstanceid'], $scored),
            ]),
            'keys' => letters::get_keyboard(array_filter($all, [letters::class, 'can_spell'])),
            'scores' => json_encode(array_map(fn($score) => 100 * $score, sheet::SCORES)),
        ];
    }

    /**
     * Get a finished crossword, with its answers, for templates/result.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_result(\stdClass $attempt): array {
        $sheet = sheet::load($attempt);
        $plugin = static::get_component();
        [$wordlang, $glosslang] = $this->get_html_languages();
        $ids = array_column($sheet->get_words(), 'wordinstanceid');
        $records = array_intersect_key($this->get_progress()->get_words(true), array_flip($ids));
        $entries = $this->get_glossary()->get_entries(array_map(fn($word) => (int) $word->wordid, array_values($records)));
        $speaker = $this->get_speaker($records, $entries, $wordlang);
        $scored = progress::get_attempt_words((int) $attempt->id);
        $scores = $sheet->get_scores();
        return [
            'score' => get_string('score', $plugin, round((float) $attempt->score)),
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'rows' => self::export_rows($sheet, true),
            'directions' => $this->export_directions($sheet, function ($word) use (
                $records,
                $entries,
                $speaker,
                $scored,
                $scores,
                $plugin
            ) {
                $id = $word['wordinstanceid'];
                $wordid = (int) ($records[$id]->wordid ?? 0);
                $sense = $entries[$wordid][0] ?? ['gloss' => '', 'definition' => ''];
                return [
                    'word' => $word['word'],
                    'audio' => $wordid ? $speaker($word['word'], pronunciation::AREA_WORD, $wordid) : null,
                    'gloss' => $word['clue'] === self::CLUE_GLOSS ? '' : $sense['gloss'],
                    'definition' => $word['clue'] === self::CLUE_DEFINITION ? '' : $sense['definition'],
                    'score' => in_array($id, $scored)
                        ? get_string('wordscore', $plugin, round(100 * $scores[$id])) : get_string('practice', $plugin),
                    'hints' => $word['hints'] ? get_string('hintsused', $plugin, $word['hints']) : '',
                ];
            }),
        ];
    }

    /**
     * Show a finished crossword, for the student and for the attempt's report.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    public function render_attempt(\stdClass $attempt): string {
        global $OUTPUT, $PAGE;
        if (!sheet::load($attempt)->get_words()) {
            return '';
        }
        $data = $this->export_result($attempt);
        $data['regionid'] = \html_writer::random_id('vocabgame-crossword-');
        $PAGE->requires->js_call_amd('vocabgame_crossword/play', 'initResult', [$data['regionid']]);
        return $OUTPUT->render_from_template('vocabgame_crossword/result', $data);
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * The words that students can play are those in the crosswords.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $used = array_column(array_merge([], ...array_values($this->get_crosswords())), 'wordinstanceid');
        return parent::get_ready_words(array_values(array_intersect($wordinstanceids, $used)));
    }

    /**
     * Tell teachers if there are no crosswords, or if words in them have been removed from the activity, or have no clue.
     *
     * @return string[] messages, which may contain HTML.
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        $crosswords = $this->get_crosswords();
        $url = $this->get_prepare_link()[0]->out();
        if (!$crosswords) {
            $problems[] = get_string('problemnocrosswords', static::get_component(), $url);
        }
        $current = $this->get_progress()->get_words();
        $count = count(array_filter(
            $crosswords,
            fn($words) => array_diff(array_column($words, 'wordinstanceid'), array_keys($current))
        ));
        if ($count) {
            $problems[] = get_string('problemremovedwords', static::get_component(), (object) ['count' => $count, 'url' => $url]);
        }
        $clues = $this->get_word_clues($this->get_progress()->get_words(true));
        $count = count(array_filter(
            $crosswords,
            fn($words) => array_filter($words, fn($word) => empty($clues[$word['wordinstanceid']]))
        ));
        if ($count) {
            $problems[] = get_string('problemnoclues', static::get_component(), (object) ['count' => $count, 'url' => $url]);
        }
        return $problems;
    }
}
