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
 * Students' progress with the words of a Vocabulary activity, through the
 * stages of learning (see docs/games.md).
 *
 * Games give this class a score from 0 to 1 for each word that they used, and
 * it records the scores, works out each word's progress at each stage, and
 * chooses the words for the next game. Games never write progress themselves.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** The stage at which a word is met: its meaning, sound, picture and use. */
    const STAGE_LEARN = 'learn';

    /** The stage at which a word is picked out from choices. */
    const STAGE_RECOGNIZE = 'recognize';

    /** The stage at which a word is brought to mind without choices. */
    const STAGE_RECALL = 'recall';

    /** The stage at which a word is used to communicate. */
    const STAGE_PRODUCE = 'produce';

    /** The stages, in order. */
    const STAGES = [self::STAGE_LEARN, self::STAGE_RECOGNIZE, self::STAGE_RECALL, self::STAGE_PRODUCE];

    /** A word that has not been played yet. */
    const STATE_NOTSTARTED = 0;

    /** A word that has been played, but not completed at every stage. */
    const STATE_INPROGRESS = 1;

    /** A word that has been completed at every stage, i.e. mastered. */
    const STATE_COMPLETED = 2;

    /** A game attempt that is not finished, and can be resumed. */
    const ATTEMPT_INPROGRESS = 0;

    /** A game attempt that is finished. */
    const ATTEMPT_FINISHED = 1;

    /** A word's score counts towards passing and completing the stage. */
    const OUTCOME_SCORE = 0;

    /**
     * If a word's score is a success, the word passes the stage, however many successes it has had,
     * but the score does not count towards completing the stage.
     */
    const OUTCOME_PASS = 1;

    /** If a word's score is a success, the word completes the stage, however many successes it has had. */
    const OUTCOME_COMPLETE = 2;

    /** The first delay of an expanding delay (spaced repetition). */
    const EXPANDING_DELAY = DAYSECS;

    /** The default minimum score for a success, as a percentage. */
    const DEFAULT_SUCCESS_SCORE = 80;

    /** @var \stdClass the record of the Vocabulary activity. */
    protected $vocab;

    /** @var array|null stage => record of the activity's stages, in order. */
    protected $stages = null;

    /**
     * Constructor.
     *
     * @param \stdClass $vocab the record of the Vocabulary activity.
     */
    public function __construct(\stdClass $vocab) {
        $this->vocab = $vocab;
    }

    /**
     * Create an object for an activity.
     *
     * @param int $vocabid
     * @return progress
     */
    public static function create(int $vocabid): progress {
        global $DB;
        return new progress($DB->get_record('vocab', ['id' => $vocabid], '*', MUST_EXIST));
    }

    /**
     * Get the activity's record.
     *
     * @return \stdClass
     */
    public function get_vocab(): \stdClass {
        return $this->vocab;
    }

    /*////////////////////////////////////////
    // Stages.
    ////////////////////////////////////////*/

    /**
     * Get the stages that the activity uses, in order.
     *
     * @return \stdClass[] stage => record with passcount and completecount.
     */
    public function get_stages(): array {
        global $DB;
        if ($this->stages === null) {
            $records = $DB->get_records('vocab_stages', ['vocabid' => $this->vocab->id], '', 'stage, id, passcount, completecount');
            $this->stages = [];
            foreach (self::STAGES as $stage) {
                if (isset($records[$stage])) {
                    $this->stages[$stage] = $records[$stage];
                }
            }
        }
        return $this->stages;
    }

    /**
     * Save the stages that an activity uses.
     *
     * @param int $vocabid
     * @param array $stages stage => [passcount, completecount], for the chosen stages.
     */
    public static function save_stages(int $vocabid, array $stages): void {
        global $DB;
        $existing = $DB->get_records_menu('vocab_stages', ['vocabid' => $vocabid], '', 'stage, id');
        foreach (self::STAGES as $stage) {
            if (!isset($stages[$stage])) {
                if (isset($existing[$stage])) {
                    $DB->delete_records('vocab_stages', ['id' => $existing[$stage]]);
                }
                continue;
            }
            [$passcount, $completecount] = array_values($stages[$stage]);
            $passcount = max(1, (int) $passcount);
            $record = (object) [
                'vocabid' => $vocabid,
                'stage' => $stage,
                'passcount' => $passcount,
                'completecount' => max($passcount, (int) $completecount),
            ];
            if (isset($existing[$stage])) {
                $record->id = $existing[$stage];
                $DB->update_record('vocab_stages', $record);
            } else {
                $DB->insert_record('vocab_stages', $record);
            }
        }
    }

    /**
     * Get the localised name of a stage.
     *
     * @param string $stage
     * @return string
     */
    public static function get_stage_name(string $stage): string {
        return get_string('stage' . $stage, 'mod_vocab');
    }

    /*////////////////////////////////////////
    // Words and progress.
    ////////////////////////////////////////*/

    /**
     * Get the words in the activity's word list.
     *
     * @param bool $removed whether to include words that were removed from the list after being used in games.
     *      They are disabled, not deleted, in order to keep their scores.
     * @return \stdClass[] word instance id => record with id, wordid, word and sortorder.
     */
    public function get_words(bool $removed = false): array {
        global $DB;
        $enabledsql = ($removed ? '' : 'AND vwi.enabled = 1');
        $sql = "SELECT vwi.id, vwi.wordid, vw.word, vwi.sortorder
                  FROM {vocab_word_instances} vwi
                  JOIN {vocab_words} vw ON vw.id = vwi.wordid
                 WHERE vwi.vocabid = :vocabid $enabledsql
              ORDER BY vwi.sortorder, vw.word, vwi.id";
        return $DB->get_records_sql($sql, ['vocabid' => $this->vocab->id]);
    }

    /**
     * Get a student's progress with each word at each stage.
     *
     * @param int $userid
     * @return array word instance id => stage => record from vocab_word_stages.
     */
    public function get_progress(int $userid): array {
        global $DB;
        $sql = "SELECT vws.*
                  FROM {vocab_word_stages} vws
                  JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                 WHERE vwi.vocabid = :vocabid AND vws.userid = :userid";
        $progress = [];
        foreach ($DB->get_records_sql($sql, ['vocabid' => $this->vocab->id, 'userid' => $userid]) as $record) {
            $progress[$record->wordinstanceid][$record->stage] = $record;
        }
        return $progress;
    }

    /**
     * Is a word passed at a stage?
     *
     * @param array $progress from get_progress().
     * @param int $wordinstanceid
     * @param string $stage
     * @return bool
     */
    protected static function is_passed(array $progress, int $wordinstanceid, string $stage): bool {
        return !empty($progress[$wordinstanceid][$stage]->timepassed);
    }

    /**
     * Is a word completed at a stage?
     *
     * @param array $progress from get_progress().
     * @param int $wordinstanceid
     * @param string $stage
     * @return bool
     */
    protected static function is_completed(array $progress, int $wordinstanceid, string $stage): bool {
        return !empty($progress[$wordinstanceid][$stage]->timecompleted);
    }

    /**
     * Is a user previewing the games, as teachers do? Then nothing stops them from playing: not the order of the stages,
     * words that are completed or wait to be marked, or the time before a game can be repeated. When teachers switch their
     * role to student, they are attempting the games, and everything counts for them too.
     *
     * @param int $userid
     * @return bool
     */
    public function can_preview(int $userid): bool {
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        $capabilities = ['mod/vocab:manage', 'mod/vocab:preview'];
        return $cm && has_any_capability($capabilities, \context_module::instance($cm->id), $userid);
    }

    /**
     * Are a user's attempts previews? They are if the user can preview the games, and is not also enrolled as a student.
     * This is so for all of them, even for those that were made in the role of a student.
     *
     * @param int $userid
     * @return bool
     */
    public function is_previewer(int $userid): bool {
        global $DB;
        if (!$this->can_preview($userid)) {
            return false;
        }
        // Unlike is_enrolled(), this does not say that administrators are students.
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        [$sql, $params] = get_enrolled_sql(\context_module::instance($cm->id), 'mod/vocab:attempt');
        return !$DB->record_exists_select('user', "id = :previewerid AND id IN ($sql)", $params + ['previewerid' => $userid]);
    }

    /**
     * Get the teachers who have previewed the games of this activity, or marked its words (see is_previewer()).
     *
     * @return int[] user ids.
     */
    public function get_previewers(): array {
        global $DB;
        $sql = "SELECT vga.userid
                  FROM {vocab_game_attempts} vga
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                 WHERE vgi.vocabid = ?
                 UNION
                SELECT vws.userid
                  FROM {vocab_word_stages} vws
                  JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                 WHERE vwi.vocabid = ?
                 UNION
                SELECT vwm.userid
                  FROM {vocab_word_marks} vwm
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwm.wordinstanceid
                 WHERE vwi.vocabid = ?";
        $userids = $DB->get_fieldset_sql($sql, array_fill(0, 3, $this->vocab->id));
        // Most of them are students, who are left out by one query.
        $cm = get_coursemodule_from_instance('vocab', $this->vocab->id);
        [$sql, $params] = get_enrolled_sql(\context_module::instance($cm->id), 'mod/vocab:attempt');
        $userids = array_diff($userids, $DB->get_fieldset_sql($sql, $params));
        return array_values(array_filter(array_map('intval', $userids), [$this, 'can_preview']));
    }

    /**
     * Get the words that a user has reached at a stage: those passed at every earlier stage, or all words for teachers
     * (see can_preview()). They may be completed.
     *
     * @param int $userid
     * @param string $stage
     * @return int[] word instance ids.
     */
    public function get_reached_words(int $userid, string $stage): array {
        $stages = array_keys($this->get_stages());
        if (!in_array($stage, $stages, true)) {
            return [];
        }
        if ($this->can_preview($userid)) {
            return array_keys($this->get_words());
        }
        $earlier = array_slice($stages, 0, array_search($stage, $stages));
        $progress = $this->get_progress($userid);
        return array_values(array_filter(
            array_keys($this->get_words()),
            fn($id) => !array_filter($earlier, fn($previous) => !self::is_passed($progress, $id, $previous))
        ));
    }

    /**
     * Get the words that are available to a student at a stage: those passed at
     * every earlier stage, and not completed at this stage, most urgent first:
     * words that are due, words in progress (least recently played first), then
     * words not started (in word list order). Teachers who preview the games
     * get the completed words too, last.
     *
     * @param int $userid
     * @param string $stage
     * @param int|null $time the time now.
     * @return \stdClass[] word instance id => word record, with "due" (bool).
     */
    public function get_available_words(int $userid, string $stage, ?int $time = null): array {
        $stages = $this->get_stages();
        if (!isset($stages[$stage])) {
            return [];
        }
        $time = $time ?? time();
        $reached = array_flip($this->get_reached_words($userid, $stage));
        $progress = $this->get_progress($userid);
        $preview = $this->can_preview($userid);
        $groups = ['due' => [], 'inprogress' => [], 'new' => [], 'notdue' => [], 'completed' => []];
        foreach ($this->get_words() as $id => $word) {
            $completed = self::is_completed($progress, $id, $stage);
            if (!isset($reached[$id]) || ($completed && !$preview)) {
                continue;
            }
            $record = $progress[$id][$stage] ?? null;
            $word->due = (!$record || $record->timedue <= $time);
            $word->timelastplayed = $record ? (int) $record->timelastplayed : 0;
            if ($completed) {
                $groups['completed'][$id] = $word;
            } else if (!$record || !$record->interactions) {
                $groups['new'][$id] = $word;
            } else if (!$word->due) {
                $groups['notdue'][$id] = $word;
            } else if ($record->timedue) {
                $groups['due'][$id] = $word;
            } else {
                $groups['inprogress'][$id] = $word;
            }
        }
        foreach (['due', 'inprogress', 'notdue', 'completed'] as $group) {
            uasort($groups[$group], function ($a, $b) {
                return $a->timelastplayed - $b->timelastplayed;
            });
        }
        return $groups['due'] + $groups['inprogress'] + $groups['new'] + $groups['notdue'] + $groups['completed'];
    }

    /**
     * Choose the words for a game attempt.
     *
     * @param int $userid
     * @param string $stage
     * @param int $count how many words the game wants.
     * @param int[]|null $ready the word instance ids for which the game has materials, or null for all.
     * @return int[] word instance ids.
     */
    public function choose_words(int $userid, string $stage, int $count, ?array $ready = null): array {
        $words = $this->get_available_words($userid, $stage);
        if ($ready !== null) {
            $words = array_intersect_key($words, array_flip($ready));
        }
        return array_slice(array_keys($words), 0, max(1, $count));
    }

    /**
     * Get the overall state of each word for a student.
     *
     * @param int $userid
     * @return int[] word instance id => STATE_xxx.
     */
    public function get_word_states(int $userid): array {
        $stages = array_keys($this->get_stages());
        $progress = $this->get_progress($userid);
        $states = [];
        foreach ($this->get_words() as $id => $word) {
            $states[$id] = self::get_state($progress[$id] ?? [], $stages);
        }
        return $states;
    }

    /**
     * Get the overall state of a word, from its progress at each stage.
     *
     * @param \stdClass[] $records stage => record from vocab_word_stages.
     * @param string[] $stages the activity's stages.
     * @return int STATE_xxx
     */
    protected static function get_state(array $records, array $stages): int {
        if (empty($records)) {
            return self::STATE_NOTSTARTED;
        }
        foreach ($stages as $stage) {
            if (empty($records[$stage]->timecompleted)) {
                return self::STATE_INPROGRESS;
            }
        }
        return $stages ? self::STATE_COMPLETED : self::STATE_INPROGRESS;
    }

    /**
     * Count a student's words in each state, for the results chart.
     *
     * @param int $userid
     * @return int[] [total, completed, inprogress, notstarted]
     */
    public function get_counts(int $userid): array {
        $states = $this->get_word_states($userid);
        $counts = array_count_values($states);
        return [
            count($states),
            $counts[self::STATE_COMPLETED] ?? 0,
            $counts[self::STATE_INPROGRESS] ?? 0,
            $counts[self::STATE_NOTSTARTED] ?? 0,
        ];
    }

    /**
     * Count the words that a student has passed at each stage of the activity.
     *
     * @param int $userid
     * @return int[] stage => number of words, in the order of the stages.
     */
    public function get_passed_counts(int $userid): array {
        $progress = $this->get_progress($userid);
        $ids = array_keys($this->get_words());
        $counts = [];
        foreach (array_keys($this->get_stages()) as $stage) {
            $counts[$stage] = count(array_filter($ids, fn($id) => self::is_passed($progress, $id, $stage)));
        }
        return $counts;
    }

    /**
     * Get statistics about each word in the word list, from the games in this activity. Teachers' previews do not count.
     *
     * @param \context $context the activity's context, in which students are enrolled.
     * @return \stdClass[] word id => object with:
     *      usagecount: how many times the word has been used in a game;
     *      successrate: the percentage of its scores that were successes, or null if it has no scores;
     *      masteryrate: the percentage of enrolled students who have completed it at every stage,
     *          or null if there are no students or no stages.
     */
    public function get_word_statistics(\context $context): array {
        global $DB;

        $previewers = $this->get_previewers() ?: [0];
        [$previewsql, $previewparams] = $DB->get_in_or_equal($previewers, SQL_PARAMS_NAMED, 'previewer', false);
        $sql = "SELECT vwi.id, COUNT(DISTINCT vwu.id) AS usagecount, COUNT(vwa.score) AS scorecount,
                       SUM(CASE WHEN vwa.score >= :minscore THEN 1 ELSE 0 END) AS successcount
                  FROM {vocab_word_instances} vwi
                  JOIN {vocab_word_usages} vwu ON vwu.wordinstanceid = vwi.id
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
             LEFT JOIN {vocab_word_attempts} vwa ON vwa.wordusageid = vwu.id
                 WHERE vwi.vocabid = :vocabid AND vga.userid $previewsql
              GROUP BY vwi.id";
        $params = ['minscore' => $this->get_success_score(), 'vocabid' => $this->vocab->id] + $previewparams;
        $usages = $DB->get_records_sql($sql, $params);

        $mastered = [];
        $studentcount = 0;
        if ($stages = array_keys($this->get_stages())) {
            $studentcount = count_enrolled_users($context, 'mod/vocab:attempt', 0, true);
        }
        if ($studentcount) {
            [$enrolledsql, $params] = get_enrolled_sql($context, 'mod/vocab:attempt', 0, true);
            [$stagesql, $stageparams] = $DB->get_in_or_equal($stages, SQL_PARAMS_NAMED, 'stage');
            $sql = "SELECT done.wordinstanceid, COUNT(done.userid) AS studentcount
                      FROM (SELECT vws.wordinstanceid, vws.userid
                              FROM {vocab_word_stages} vws
                              JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                             WHERE vwi.vocabid = :vocabid AND vws.timecompleted > 0 AND vws.stage $stagesql
                                   AND vws.userid IN ($enrolledsql)
                          GROUP BY vws.wordinstanceid, vws.userid
                            HAVING COUNT(vws.id) = :stagecount) done
                  GROUP BY done.wordinstanceid";
            $params += $stageparams + ['vocabid' => $this->vocab->id, 'stagecount' => count($stages)];
            $mastered = $DB->get_records_sql_menu($sql, $params);
        }

        $statistics = [];
        foreach ($this->get_words() as $id => $word) {
            $scorecount = (int) ($usages[$id]->scorecount ?? 0);
            $statistics[$word->wordid] = (object) [
                'usagecount' => (int) ($usages[$id]->usagecount ?? 0),
                'successrate' => $scorecount ? (int) round(100 * $usages[$id]->successcount / $scorecount) : null,
                'masteryrate' => $studentcount ? (int) round(100 * ($mastered[$id] ?? 0) / $studentcount) : null,
            ];
        }
        return $statistics;
    }

    /**
     * Get the lowest score that counts as a success in this activity.
     *
     * @return float from 0 to 100
     */
    public function get_success_score(): float {
        return isset($this->vocab->attemptscore) && $this->vocab->attemptscore !== ''
            ? (float) $this->vocab->attemptscore : self::DEFAULT_SUCCESS_SCORE;
    }

    /**
     * Get a student's grade: the percentage of words mastered, out of all the words,
     * or out of the "Minimum word count", if it is set. With "Include partially
     * completed words", words in progress count as the fraction of stages completed.
     *
     * @param int $userid
     * @return float|null the grade, from 0 to 100, or null if there are no words or stages.
     */
    public function get_grade(int $userid): ?float {
        $stages = array_keys($this->get_stages());
        $words = $this->get_words();
        if (empty($stages) || empty($words)) {
            return null;
        }
        $progress = $this->get_progress($userid);
        $total = 0.0;
        foreach ($words as $id => $word) {
            $completed = 0;
            foreach ($stages as $stage) {
                if (self::is_completed($progress, $id, $stage)) {
                    $completed++;
                }
            }
            if ($completed == count($stages)) {
                $total += 1;
            } else if (!empty($this->vocab->gradepartial)) {
                $total += $completed / count($stages);
            }
        }
        return $this->calculate_grade($total, count($words));
    }

    /**
     * Calculate a grade from the number of words mastered.
     *
     * @param float $total the words mastered, with fractions for words in progress if they are included.
     * @param int $count the words in the word list.
     * @return float from 0 to 100
     */
    protected function calculate_grade(float $total, int $count): float {
        if (!empty($this->vocab->gradecount) && $this->vocab->gradecount < $count) {
            $count = (int) $this->vocab->gradecount;
        }
        return min(100, round(100 * $total / $count, 2));
    }

    /**
     * Get SQL for how many of the activity's stages each student has completed for each word that they have
     * started, in the word list.
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return array [SQL with the fields userid, wordinstanceid and done, parameters]
     */
    protected function get_started_words_sql(string $usersql, array $params): array {
        global $DB;
        $done = '0';
        if ($stages = array_keys($this->get_stages())) {
            [$stagesql, $stageparams] = $DB->get_in_or_equal($stages, SQL_PARAMS_NAMED, 'stage');
            $done = "SUM(CASE WHEN vws.timecompleted > 0 AND vws.stage $stagesql THEN 1 ELSE 0 END)";
            $params += $stageparams;
        }
        $sql = "SELECT vws.userid, vws.wordinstanceid, $done AS done
                  FROM {vocab_word_stages} vws
                  JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                 WHERE vwi.vocabid = :startedvocabid AND vwi.enabled = 1 AND vws.userid IN ($usersql)
              GROUP BY vws.userid, vws.wordinstanceid";
        return [$sql, $params + ['startedvocabid' => $this->vocab->id]];
    }

    /**
     * Get the counts and grades of many students at once (see get_counts() and get_grade()).
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return \stdClass[] user id => object with completed, inprogress, notstarted and grade,
     *      only for students who have started at least one word.
     */
    public function get_student_summaries(string $usersql, array $params): array {
        global $DB;
        $wordcount = count($this->get_words());
        $stagecount = count($this->get_stages());
        [$startedsql, $params] = $this->get_started_words_sql($usersql, $params);
        $sql = "SELECT started.userid, COUNT(started.wordinstanceid) AS started, SUM(started.done) AS stagesdone,
                       SUM(CASE WHEN started.done = :stagecount THEN 1 ELSE 0 END) AS completed
                  FROM ($startedsql) started
              GROUP BY started.userid";
        $summaries = [];
        foreach ($DB->get_records_sql($sql, $params + ['stagecount' => max(1, $stagecount)]) as $userid => $record) {
            $grade = null;
            if ($stagecount) {
                $total = empty($this->vocab->gradepartial) ? $record->completed : $record->stagesdone / $stagecount;
                $grade = $this->calculate_grade((float) $total, $wordcount);
            }
            $summaries[$userid] = (object) [
                'completed' => (int) $record->completed,
                'inprogress' => $record->started - $record->completed,
                'notstarted' => $wordcount - $record->started,
                'grade' => $grade,
            ];
        }
        return $summaries;
    }

    /**
     * Count the results of many students together: each student's state of each word is one result.
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return \stdClass with students, started (how many of them have started at least one word), and the numbers
     *      of results: total, completed, inprogress and notstarted.
     */
    public function get_class_counts(string $usersql, array $params): \stdClass {
        $summaries = $this->get_student_summaries($usersql, $params);
        $counts = (object) [
            'students' => $this->count_students($usersql, $params),
            'started' => count($summaries),
            'completed' => array_sum(array_column($summaries, 'completed')),
            'inprogress' => array_sum(array_column($summaries, 'inprogress')),
        ];
        $counts->total = $counts->students * count($this->get_words());
        $counts->notstarted = $counts->total - $counts->completed - $counts->inprogress;
        return $counts;
    }

    /**
     * Count the students in a query.
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return int
     */
    public function count_students(string $usersql, array $params): int {
        global $DB;
        return $DB->count_records_select('user', "id IN ($usersql)", $params);
    }

    /**
     * Count the students who have completed, or only passed, each word at each stage.
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return \stdClass[][] word instance id => stage => object with completed and passed (but not completed), only
     *      for words that were started at that stage.
     */
    public function get_stage_summaries(string $usersql, array $params): array {
        global $DB;
        $sql = "SELECT vws.wordinstanceid, vws.stage,
                       SUM(CASE WHEN vws.timecompleted > 0 THEN 1 ELSE 0 END) AS completed,
                       SUM(CASE WHEN vws.timepassed > 0 AND vws.timecompleted = 0 THEN 1 ELSE 0 END) AS passed
                  FROM {vocab_word_stages} vws
                  JOIN {vocab_word_instances} vwi ON vwi.id = vws.wordinstanceid
                 WHERE vwi.vocabid = :summaryvocabid AND vwi.enabled = 1 AND vws.userid IN ($usersql)
              GROUP BY vws.wordinstanceid, vws.stage";
        $summaries = [];
        $records = $DB->get_recordset_sql($sql, $params + ['summaryvocabid' => $this->vocab->id]);
        foreach ($records as $record) {
            $summaries[$record->wordinstanceid][$record->stage] = (object) [
                'completed' => (int) $record->completed,
                'passed' => (int) $record->passed,
            ];
        }
        $records->close();
        return $summaries;
    }

    /**
     * Count the students who have completed, or only started, each word.
     *
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @return \stdClass[] word instance id => object with completed and inprogress, only for words that were started.
     */
    public function get_word_summaries(string $usersql, array $params): array {
        global $DB;
        [$startedsql, $params] = $this->get_started_words_sql($usersql, $params);
        $sql = "SELECT started.wordinstanceid, COUNT(started.userid) AS started,
                       SUM(CASE WHEN started.done = :stagecount THEN 1 ELSE 0 END) AS completed
                  FROM ($startedsql) started
              GROUP BY started.wordinstanceid";
        return array_map(fn($record) => (object) [
            'completed' => (int) $record->completed,
            'inprogress' => $record->started - $record->completed,
        ], $DB->get_records_sql($sql, $params + ['stagecount' => max(1, count($this->get_stages()))]));
    }

    /**
     * Get statistics about the scores of students' words in this activity's games.
     *
     * @param string $key "wordinstanceid" or "userid": what the statistics are for.
     * @param string $usersql a query for the ids of the students.
     * @param array $params its parameters.
     * @param int $wordinstanceid only this word, or 0 for all words.
     * @return \stdClass[] key => object with scores (count), successrate (a percentage) and timelast.
     */
    public function get_score_statistics(string $key, string $usersql, array $params, int $wordinstanceid = 0): array {
        global $DB;
        $field = ($key === 'userid') ? 'vga.userid' : 'vwu.wordinstanceid';
        $wordsql = '';
        if ($wordinstanceid) {
            $wordsql = 'AND vwu.wordinstanceid = :scoredword';
            $params['scoredword'] = $wordinstanceid;
        }
        $sql = "SELECT $field AS scorekey, COUNT(vwa.id) AS scores, MAX(vwa.timecreated) AS timelast,
                       SUM(CASE WHEN vwa.score >= :minscore THEN 1 ELSE 0 END) AS successes
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwu.wordinstanceid
                 WHERE vwi.vocabid = :scoredvocabid $wordsql AND vwa.score IS NOT NULL AND vga.userid IN ($usersql)
              GROUP BY $field";
        $params += ['minscore' => $this->get_success_score(), 'scoredvocabid' => $this->vocab->id];
        return array_map(fn($record) => (object) [
            'scores' => (int) $record->scores,
            'successrate' => (int) round(100 * $record->successes / $record->scores),
            'timelast' => (int) $record->timelast,
        ], $DB->get_records_sql($sql, $params));
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * Are questions kept in versions, as in Moodle 4.0 and later? If so, words are
     * linked to questions' bank entries, so that a link is to every version of a question.
     *
     * @return bool
     */
    public static function has_question_versions(): bool {
        global $DB;
        static $result = false; // Only true is cached, as the field may be added during an upgrade.
        if (!$result) {
            $dbman = $DB->get_manager();
            $result = $dbman->table_exists('question_versions') &&
                $dbman->field_exists('vocab_word_questions', 'questionbankentryid');
        }
        return $result;
    }

    /**
     * Record which questions are about a word, e.g. questions made by the question bank tool.
     * A word is linked to each question once, whichever of its versions is given.
     *
     * @param int $wordid from vocab_words.
     * @param int[] $questionids
     */
    public static function link_questions(int $wordid, array $questionids): void {
        global $DB;
        $questionids = array_unique(array_filter(array_map('intval', $questionids)));
        if (empty($questionids)) {
            return;
        }
        $entryids = [];
        if (self::has_question_versions()) {
            [$select, $params] = $DB->get_in_or_equal($questionids);
            $fields = 'questionid, questionbankentryid';
            $entryids = $DB->get_records_select_menu('question_versions', "questionid $select", $params, '', $fields);
        }
        foreach ($questionids as $questionid) {
            $link = ['wordid' => $wordid, 'questionid' => $questionid];
            if (self::has_question_versions()) {
                if (empty($entryids[$questionid])) {
                    continue; // The question does not exist.
                }
                $link['questionbankentryid'] = (int) $entryids[$questionid];
                $exists = ['wordid' => $wordid, 'questionbankentryid' => $link['questionbankentryid']];
            } else {
                $exists = $link;
            }
            if (!$DB->record_exists('vocab_word_questions', $exists)) {
                $link['timecreated'] = time();
                $DB->insert_record('vocab_word_questions', (object) $link);
            }
        }
    }

    /**
     * After a version of a question has been deleted, move its links to the latest
     * version that is left, or remove its links if no version is left.
     *
     * @param int $questionid the deleted version.
     * @return int[] the ids of the words whose links were removed.
     */
    public static function unlink_deleted_question(int $questionid): array {
        global $DB;
        $links = $DB->get_records('vocab_word_questions', ['questionid' => $questionid]);
        $removed = [];
        foreach ($links as $link) {
            $latest = 0;
            if (self::has_question_versions() && $link->questionbankentryid) {
                $latest = (int) $DB->get_field_sql(
                    'SELECT questionid
                       FROM {question_versions}
                      WHERE questionbankentryid = ?
                   ORDER BY version DESC',
                    [$link->questionbankentryid],
                    IGNORE_MULTIPLE
                );
            }
            if ($latest && !$DB->record_exists('vocab_word_questions', ['wordid' => $link->wordid, 'questionid' => $latest])) {
                $DB->set_field('vocab_word_questions', 'questionid', $latest, ['id' => $link->id]);
            } else {
                $DB->delete_records('vocab_word_questions', ['id' => $link->id]);
                if (!$latest) {
                    $removed[] = (int) $link->wordid;
                }
            }
        }
        return array_values(array_unique($removed));
    }

    /**
     * Link words to questions' bank entries, for links made before Moodle 4.0 or
     * before mod_vocab stored them: links to questions that no longer exist are
     * removed, and links from a word to several versions of one question are merged.
     *
     * @return int how many links are left.
     */
    public static function update_question_links(): int {
        global $DB;
        if (!self::has_question_versions()) {
            return $DB->count_records('vocab_word_questions');
        }
        $sql = 'SELECT vwq.id, vwq.wordid, qv.questionbankentryid
                  FROM {vocab_word_questions} vwq
             LEFT JOIN {question_versions} qv ON qv.questionid = vwq.questionid
              ORDER BY vwq.id';
        $seen = [];
        $rs = $DB->get_recordset_sql($sql);
        foreach ($rs as $link) {
            $key = $link->wordid . '-' . $link->questionbankentryid;
            if (empty($link->questionbankentryid) || isset($seen[$key])) {
                $DB->delete_records('vocab_word_questions', ['id' => $link->id]);
            } else {
                $seen[$key] = true;
                $DB->set_field('vocab_word_questions', 'questionbankentryid', $link->questionbankentryid, ['id' => $link->id]);
            }
        }
        $rs->close();
        return count($seen);
    }

    /**
     * Link the questions that the question bank tool made earlier to their words, from its log.
     *
     * @return int how many log records were read.
     */
    public static function link_logged_questions(): int {
        global $DB;
        $count = 0;
        $rs = $DB->get_recordset_select('vocabtool_questionbank_log', "questionids <> ''", null, 'id', 'id, wordid, questionids');
        foreach ($rs as $log) {
            $ids = array_filter(array_map('trim', explode(',', $log->questionids)));
            if ($log->wordid && $ids) {
                [$select, $params] = $DB->get_in_or_equal($ids);
                self::link_questions((int) $log->wordid, $DB->get_fieldset_select('question', 'id', "id $select", $params));
                $count++;
            }
        }
        $rs->close();
        return $count;
    }

    /*////////////////////////////////////////
    // Attempts.
    ////////////////////////////////////////*/

    /**
     * Start a game attempt, with its words.
     *
     * @param \stdClass $instance the game instance.
     * @param int $userid
     * @param int[] $wordinstanceids
     * @param int $uniqueid the attempt's question usage, if the game uses questions.
     * @param array $data the game's own data for the attempt.
     * @return \stdClass the attempt.
     */
    public function start_attempt(
        \stdClass $instance,
        int $userid,
        array $wordinstanceids,
        int $uniqueid = 0,
        array $data = []
    ): \stdClass {
        global $DB;
        $time = time();
        $attempt = (object) [
            'gameinstanceid' => $instance->id,
            'userid' => $userid,
            'score' => null,
            'status' => self::ATTEMPT_INPROGRESS,
            'timestarted' => $time,
            'timecompleted' => 0,
            'stage' => $instance->stage,
            'uniqueid' => $uniqueid,
            'data' => json_encode($data),
            'timemodified' => $time,
        ];
        $attempt->id = $DB->insert_record('vocab_game_attempts', $attempt);
        foreach (array_values(array_unique($wordinstanceids)) as $wordinstanceid) {
            $DB->insert_record('vocab_word_usages', (object) [
                'gameattemptid' => $attempt->id,
                'wordinstanceid' => $wordinstanceid,
            ]);
        }
        return $attempt;
    }

    /**
     * Get a student's unfinished attempt at a game, if there is one.
     *
     * @param int $instanceid
     * @param int $userid
     * @return \stdClass|null
     */
    public static function get_unfinished_attempt(int $instanceid, int $userid): ?\stdClass {
        global $DB;
        $attempts = $DB->get_records('vocab_game_attempts', [
            'gameinstanceid' => $instanceid,
            'userid' => $userid,
            'status' => self::ATTEMPT_INPROGRESS,
        ], 'id DESC', '*', 0, 1);
        return $attempts ? reset($attempts) : null;
    }

    /**
     * Get the words of an attempt.
     *
     * @param int $attemptid
     * @return int[] word usage id => word instance id.
     */
    public static function get_attempt_words(int $attemptid): array {
        global $DB;
        return $DB->get_records_menu('vocab_word_usages', ['gameattemptid' => $attemptid], 'id', 'id, wordinstanceid');
    }

    /**
     * Finish a game attempt: record the score for each word, and update the
     * student's progress and grade.
     *
     * @param \stdClass $attempt
     * @param array $scores word instance id => score, from 0 to 1, or null if it is not known yet, e.g. because a teacher
     *      or AI must mark the answer (see add_late_scores()). Words of the attempt that are left out get 0.
     * @param int|null $time when the words were scored.
     * @param int $outcome OUTCOME_xxx, what a success does for a word.
     */
    public function finish_attempt(
        \stdClass $attempt,
        array $scores,
        ?int $time = null,
        int $outcome = self::OUTCOME_SCORE
    ): void {
        global $DB;
        $time = $time ?? time();
        $usages = self::get_attempt_words($attempt->id);
        foreach ($scores as $wordinstanceid => $score) {
            if (!in_array($wordinstanceid, $usages)) {
                // A game may score a word that it was not given, e.g. a word in a question about another word.
                $usageid = $DB->insert_record('vocab_word_usages', (object) [
                    'gameattemptid' => $attempt->id,
                    'wordinstanceid' => $wordinstanceid,
                ]);
                $usages[$usageid] = $wordinstanceid;
            }
        }
        $total = 0;
        $count = 0;
        $waiting = [];
        foreach ($usages as $usageid => $wordinstanceid) {
            if (array_key_exists($wordinstanceid, $scores) && $scores[$wordinstanceid] === null) {
                $waiting[] = $wordinstanceid;
                $DB->insert_record('vocab_word_attempts', (object) [
                    'wordusageid' => $usageid,
                    'score' => null,
                    'timecreated' => $time,
                    'outcome' => $outcome,
                ]);
                continue;
            }
            $count++;
            $score = isset($scores[$wordinstanceid]) ? max(0, min(1, (float) $scores[$wordinstanceid])) : 0;
            $total += $score;
            $DB->insert_record('vocab_word_attempts', (object) [
                'wordusageid' => $usageid,
                'score' => round(100 * $score, 2),
                'timecreated' => $time,
                'outcome' => $outcome,
            ]);
        }
        $attempt->status = self::ATTEMPT_FINISHED;
        $attempt->score = $count ? round(100 * $total / $count, 2) : ($waiting ? null : 0);
        $attempt->timecompleted = $time;
        $attempt->timemodified = $time;
        $DB->update_record('vocab_game_attempts', $attempt);

        foreach (array_diff(array_unique($usages), $waiting) as $wordinstanceid) {
            $this->recalculate((int) $attempt->userid, (int) $wordinstanceid, $attempt->stage);
        }
        $this->update_grade((int) $attempt->userid);
    }

    /**
     * Get the words of a finished attempt that are waiting to be marked.
     *
     * @param int $attemptid
     * @return int[] word attempt id => word instance id.
     */
    public static function get_waiting_words(int $attemptid): array {
        global $DB;
        $sql = "SELECT vwa.id, vwu.wordinstanceid
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                 WHERE vwu.gameattemptid = ? AND vwa.score IS NULL";
        return $DB->get_records_sql_menu($sql, [$attemptid]);
    }

    /**
     * Add the scores of words that were waiting to be marked when the attempt was finished, and update the student's
     * progress and grade. Words that have a score, e.g. from a teacher, keep it. A score counts from when the word was
     * played, not from when it was marked.
     *
     * @param \stdClass $attempt
     * @param float[] $scores word instance id => score, from 0 to 1.
     * @return int how many words were given a score.
     */
    public function add_late_scores(\stdClass $attempt, array $scores): int {
        global $DB;
        $added = [];
        $transaction = $DB->start_delegated_transaction();
        foreach (self::get_waiting_words((int) $attempt->id) as $id => $wordinstanceid) {
            if (isset($scores[$wordinstanceid])) {
                $score = round(100 * max(0, min(1, (float) $scores[$wordinstanceid])), 2);
                $DB->set_field('vocab_word_attempts', 'score', $score, ['id' => $id]);
                $added[] = (int) $wordinstanceid;
            }
        }
        if ($added) {
            $sql = "SELECT AVG(vwa.score)
                      FROM {vocab_word_attempts} vwa
                      JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                     WHERE vwu.gameattemptid = ?";
            $attempt->score = round((float) $DB->get_field_sql($sql, [$attempt->id]), 2);
            $attempt->timemodified = time();
            $DB->update_record('vocab_game_attempts', (object) [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'timemodified' => $attempt->timemodified,
            ]);
            foreach (array_unique($added) as $wordinstanceid) {
                $this->recalculate((int) $attempt->userid, $wordinstanceid, $attempt->stage);
            }
            $this->update_grade((int) $attempt->userid);
        }
        $transaction->allow_commit();
        return count($added);
    }

    /**
     * Let a word pass a stage, and maybe complete it, however many successes it has had,
     * e.g. when a student marks it as known in a glossary. Then update the student's grade.
     * This is kept with the word's latest success in the game, so that it is undone if a teacher
     * deletes that attempt, or lowers its score.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param \stdClass $instance the game instance.
     * @param bool $complete whether the word also completes the stage.
     */
    public function pass_word(int $userid, int $wordinstanceid, \stdClass $instance, bool $complete): void {
        global $DB;
        $sql = 'SELECT vwa.id, vwa.outcome
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                 WHERE vga.userid = ? AND vga.gameinstanceid = ? AND vga.stage = ?
                       AND vwu.wordinstanceid = ? AND vwa.score >= ?
              ORDER BY vwa.timecreated DESC, vwa.id DESC';
        $params = [$userid, $instance->id, $instance->stage, $wordinstanceid, $this->get_success_score()];
        if (!$latest = $DB->get_records_sql($sql, $params, 0, 1)) {
            return; // The word has had no success in this game, e.g. because a teacher lowered its scores.
        }
        $latest = reset($latest);
        $outcome = max((int) $latest->outcome, $complete ? self::OUTCOME_COMPLETE : self::OUTCOME_PASS);
        $DB->set_field('vocab_word_attempts', 'outcome', $outcome, ['id' => $latest->id]);
        $this->recalculate($userid, $wordinstanceid, $instance->stage);
        $this->update_grade($userid);
    }

    /**
     * Where pass_word() let a word complete the stage in a game, let it only pass the stage.
     * The student's progress must then be worked out again.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param int $instanceid the game instance.
     */
    public static function uncomplete_word(int $userid, int $wordinstanceid, int $instanceid): void {
        global $DB;
        $sql = 'SELECT vwa.id
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                 WHERE vga.userid = ? AND vga.gameinstanceid = ? AND vwu.wordinstanceid = ? AND vwa.outcome = ?';
        foreach ($DB->get_fieldset_sql($sql, [$userid, $instanceid, $wordinstanceid, self::OUTCOME_COMPLETE]) as $id) {
            $DB->set_field('vocab_word_attempts', 'outcome', self::OUTCOME_PASS, ['id' => $id]);
        }
    }

    /**
     * For the marks that students gave to words in glossaries before the outcome of scores was recorded,
     * keep that the words had passed or completed the stage (see pass_word()).
     */
    public static function set_glossary_outcomes(): void {
        global $DB;
        $sql = "SELECT vwa.id, vws.timecompleted, vga.userid, vwu.wordinstanceid, vga.stage
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                  JOIN {vocab_games} vg ON vg.id = vgi.gameid
                  JOIN {vocab_word_stages} vws ON vws.userid = vga.userid
                       AND vws.wordinstanceid = vwu.wordinstanceid AND vws.stage = vga.stage
                 WHERE vg.name = 'glossary' AND vws.timepassed > 0 AND vwa.outcome = 0
              ORDER BY vwa.timecreated DESC, vwa.id DESC";
        $seen = [];
        foreach ($DB->get_records_sql($sql) as $record) {
            // Every mark passed the stage, and the last one completed it.
            $key = "$record->userid-$record->wordinstanceid-$record->stage";
            $outcome = ($record->timecompleted && !isset($seen[$key])) ? self::OUTCOME_COMPLETE : self::OUTCOME_PASS;
            $seen[$key] = true;
            $DB->set_field('vocab_word_attempts', 'outcome', $outcome, ['id' => $record->id]);
        }
    }

    /**
     * Update a student's grade in the gradebook.
     *
     * @param int $userid
     */
    public function update_grade(int $userid): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/vocab/lib.php');
        if (!empty($this->vocab->grademax) && !empty($this->vocab->course)) {
            vocab_update_grades($this->vocab, $userid);
        }
    }

    /**
     * Work out a student's progress with a word at a stage, from the scores that
     * the word has had at that stage, and save it.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param string $stage
     * @param bool $strict whether a word that was passed or completed may lose that, because a teacher
     *      deleted an attempt or lowered a score.
     * @return \stdClass|null the record from vocab_word_stages, or null if the stage is not used,
     *      or if the word is no longer started.
     */
    public function recalculate(int $userid, int $wordinstanceid, string $stage, bool $strict = false): ?\stdClass {
        global $DB;
        $stages = $this->get_stages();
        if (!isset($stages[$stage])) {
            return null;
        }
        $sql = "SELECT vwa.id, vwa.score, vwa.timecreated, vwa.outcome
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                 WHERE vga.userid = :userid AND vwu.wordinstanceid = :wordinstanceid AND vga.stage = :stage
                       AND vwa.score IS NOT NULL
              ORDER BY vwa.timecreated, vwa.id";
        $history = $DB->get_records_sql($sql, ['userid' => $userid, 'wordinstanceid' => $wordinstanceid, 'stage' => $stage]);
        $result = $this->count_successes(array_values($history), $stages[$stage]);
        foreach ($history as $item) {
            if ($item->outcome && (float) $item->score >= $this->get_success_score()) {
                $time = (int) $item->timecreated;
                $result['timepassed'] = self::earliest($result['timepassed'], $time);
                if ($item->outcome == self::OUTCOME_COMPLETE) {
                    $result['timecompleted'] = self::earliest($result['timecompleted'], $time);
                }
            }
        }

        $record = $DB->get_record('vocab_word_stages', [
            'userid' => $userid,
            'wordinstanceid' => $wordinstanceid,
            'stage' => $stage,
        ]);
        $new = (object) array_merge([
            'userid' => $userid,
            'wordinstanceid' => $wordinstanceid,
            'stage' => $stage,
            'timemodified' => time(),
        ], $result);
        if ($record && $strict) {
            if (!$history && !$record->timeoverridden) {
                $DB->delete_records('vocab_word_stages', ['id' => $record->id]);
                return null;
            }
            $new->timepassed = self::earliest($new->timepassed, (int) $record->timeoverridden);
            $new->timecompleted = self::earliest($new->timecompleted, (int) $record->timeoverridden);
            $new->id = $record->id;
            $DB->update_record('vocab_word_stages', $new);
        } else if ($strict && !$history) {
            return null;
        } else if ($record) {
            // Once passed or completed, a word stays so, e.g. if later scores are lower.
            $new->timepassed = $record->timepassed ?: $new->timepassed;
            $new->timecompleted = $record->timecompleted ?: $new->timecompleted;
            $new->id = $record->id;
            $DB->update_record('vocab_word_stages', $new);
        } else {
            $new->id = $DB->insert_record('vocab_word_stages', $new);
        }
        return $new;
    }

    /**
     * Get the earlier of two times, either of which may be 0 (never).
     *
     * @param int $time1
     * @param int $time2
     * @return int
     */
    protected static function earliest(int $time1, int $time2): int {
        return ($time1 && $time2) ? min($time1, $time2) : max($time1, $time2);
    }

    /**
     * Count the successes in a word's scores at a stage, as the activity's
     * mastery settings say.
     *
     * @param \stdClass[] $history scores (0 to 100) with timecreated and, optionally, outcome, oldest first.
     *      Successes that only pass the stage (OUTCOME_PASS) are interactions, but are not counted as successes.
     * @param \stdClass $stage the stage's record, with passcount and completecount.
     * @return array interactions, successes, timelastplayed, timelastsuccess, timedue, timepassed, timecompleted.
     */
    public function count_successes(array $history, \stdClass $stage): array {
        $minscore = $this->get_success_score();
        $type = (int) ($this->vocab->attempttype ?? activity::ATTEMPTTYPE_ANY);
        $passcount = (int) $stage->passcount;
        $completecount = max($passcount, (int) $stage->completecount);

        $counted = [];  // For each interaction: 1 = counted success, 0 = failure, null = success that does not count.
        $successes = 0;
        $run = 0;
        $lastsuccess = null; // The time of the last success that counted, if any.
        $timepassed = 0;
        $timecompleted = 0;
        foreach ($history as $item) {
            $time = (int) $item->timecreated;
            if ((float) $item->score < $minscore) {
                $counted[] = 0;
                $run = 0;
            } else if (($item->outcome ?? self::OUTCOME_SCORE) == self::OUTCOME_PASS) {
                continue;
            } else if ($lastsuccess !== null && $time < $lastsuccess + $this->get_delay($successes, $completecount, $lastsuccess)) {
                // Too soon after the last success that counted (spaced repetition).
                $counted[] = null;
            } else {
                $counted[] = 1;
                $successes++;
                $run++;
                $lastsuccess = $time;
            }
            switch ($type) {
                case activity::ATTEMPTTYPE_CONSECUTIVE:
                    $count = $run;
                    break;
                case activity::ATTEMPTTYPE_RECENT:
                    $count = count(array_filter(array_slice($counted, -$completecount), function ($value) {
                        return $value === 1;
                    }));
                    break;
                default:
                    $count = $successes;
            }
            if (!$timepassed && $count >= $passcount) {
                $timepassed = $time;
            }
            if (!$timecompleted && $count >= $completecount) {
                $timecompleted = $time;
            }
        }
        $last = $history ? (int) end($history)->timecreated : 0;
        $timedue = 0;
        if ($lastsuccess !== null && !$timecompleted) {
            $timedue = $lastsuccess + $this->get_delay($successes, $completecount, $lastsuccess);
            if ($timedue <= $lastsuccess) {
                $timedue = 0;
            }
        }
        return [
            'interactions' => count($history),
            'successes' => $count ?? 0,
            'timelastplayed' => $last,
            'timelastsuccess' => (int) $lastsuccess,
            'timedue' => $timedue,
            'timepassed' => $timepassed,
            'timecompleted' => $timecompleted,
        ];
    }

    /**
     * Get the delay after a counted success before the next success counts.
     *
     * @param int $successes the counted successes so far.
     * @param int $completecount the successes needed to complete the word.
     * @param int $lastsuccess the time of the last counted success.
     * @return int seconds.
     */
    protected function get_delay(int $successes, int $completecount, int $lastsuccess): int {
        $setting = (int) ($this->vocab->attemptdelay ?? activity::ATTEMPTDELAY_NONE);
        if ($setting > 0) {
            return $setting;
        }
        if ($setting != activity::ATTEMPTDELAY_EXPANDING || $successes < 1) {
            return 0;
        }
        // 1 day, then 2 days, then 4 days ...
        $delay = self::EXPANDING_DELAY * (2 ** ($successes - 1));
        // ... but short enough to complete the word before the games close.
        $close = (int) ($this->vocab->gamesclose ?? 0);
        $remaining = $completecount - $successes;
        if ($close > $lastsuccess && $remaining > 0) {
            $delay = min($delay, (int) floor(($close - $lastsuccess) / ($remaining + 1)));
        }
        return max(0, $delay);
    }

    /*////////////////////////////////////////
    // Changes by teachers.
    ////////////////////////////////////////*/

    /**
     * Change the scores of words in a finished attempt, and update the attempt's score and the
     * student's progress and grade. The old scores are kept in vocab_score_changes.
     *
     * @param \stdClass $attempt
     * @param float[] $scores word attempt id => score, from 0 to 100.
     * @param int $teacherid who changes the scores.
     * @return \stdClass[] the changes that were made, from vocab_score_changes, with their wordinstanceid.
     */
    public function change_scores(\stdClass $attempt, array $scores, int $teacherid): array {
        global $DB;
        if ($attempt->status != self::ATTEMPT_FINISHED) {
            throw new \coding_exception('Only the scores of finished attempts can be changed.');
        }
        $minscore = $this->get_success_score();
        $changes = [];
        $transaction = $DB->start_delegated_transaction();
        $sql = 'SELECT vwa.id, vwa.score, vwu.wordinstanceid
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                 WHERE vwu.gameattemptid = ?';
        $records = $DB->get_records_sql($sql, [$attempt->id]);
        $total = 0;
        $count = 0;
        foreach ($records as $id => $record) {
            // A word that is waiting to be marked has no score yet.
            $old = ($record->score === null) ? null : (float) $record->score;
            $new = isset($scores[$id]) ? round(max(0, min(100, (float) $scores[$id])), 2) : $old;
            if ($new === null) {
                continue;
            }
            $total += $new;
            $count++;
            if ($old !== null && abs($new - $old) < 0.005) {
                continue;
            }
            $DB->set_field('vocab_word_attempts', 'score', $new, ['id' => $id]);
            $change = (object) [
                'wordattemptid' => $id,
                'oldscore' => $old,
                'newscore' => $new,
                'userid' => $teacherid,
                'timecreated' => time(),
            ];
            $change->id = $DB->insert_record('vocab_score_changes', $change);
            $change->wordinstanceid = (int) $record->wordinstanceid;
            $changes[] = $change;
        }
        if ($changes) {
            $attempt->score = round($total / $count, 2);
            $attempt->timemodified = time();
            $DB->update_record('vocab_game_attempts', (object) [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'timemodified' => $attempt->timemodified,
            ]);
            foreach ($changes as $change) {
                // A word can lose its progress only if a success is now a failure.
                $strict = ($change->oldscore >= $minscore && $change->newscore < $minscore);
                $this->recalculate((int) $attempt->userid, $change->wordinstanceid, $attempt->stage, $strict);
            }
            $this->update_grade((int) $attempt->userid);
        }
        $transaction->allow_commit();
        return $changes;
    }

    /**
     * Get the changes that teachers made to the scores in an attempt, oldest first.
     *
     * @param int $attemptid
     * @return array word attempt id => records from vocab_score_changes.
     */
    public static function get_score_changes(int $attemptid): array {
        global $DB;
        $sql = 'SELECT vsc.*
                  FROM {vocab_score_changes} vsc
                  JOIN {vocab_word_attempts} vwa ON vwa.id = vsc.wordattemptid
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                 WHERE vwu.gameattemptid = ?
              ORDER BY vsc.id';
        $changes = [];
        foreach ($DB->get_records_sql($sql, [$attemptid]) as $change) {
            $changes[$change->wordattemptid][] = $change;
        }
        return $changes;
    }

    /**
     * Delete an attempt, with its scores and the question usage, and update the student's progress and grade.
     *
     * @param \stdClass $attempt
     */
    public function delete_attempt(\stdClass $attempt): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $sql = 'SELECT vg.name
                  FROM {vocab_games} vg
                  JOIN {vocab_game_instances} vgi ON vgi.gameid = vg.id
                 WHERE vgi.id = ?';
        $class = gamebase::get_class((string) $DB->get_field_sql($sql, [$attempt->gameinstanceid]));
        $wordinstanceids = array_unique(self::get_attempt_words((int) $attempt->id));
        $transaction = $DB->start_delegated_transaction();
        if ($attempt->uniqueid) {
            \question_engine::delete_questions_usage_by_activity($attempt->uniqueid);
        }
        self::delete_attempt_records([$attempt->id]);
        if ($class) {
            $class::attempt_deleted($attempt, $wordinstanceids);
        }
        if ($attempt->status == self::ATTEMPT_FINISHED) {
            foreach ($wordinstanceids as $wordinstanceid) {
                $this->recalculate((int) $attempt->userid, (int) $wordinstanceid, $attempt->stage, true);
            }
            $this->update_grade((int) $attempt->userid);
        }
        $transaction->allow_commit();
    }

    /**
     * Mark a word as completed for a student, at every stage. It then stays completed, whatever its
     * scores, until this is undone.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param int $teacherid who marks the word.
     * @return bool whether anything was changed, i.e. false if the student has completed the word already.
     */
    public function complete_word(int $userid, int $wordinstanceid, int $teacherid): bool {
        global $DB;
        $time = time();
        $transaction = $DB->start_delegated_transaction();
        $records = [];
        foreach (array_keys($this->get_stages()) as $stage) {
            $records[] = $this->recalculate($userid, $wordinstanceid, $stage);
        }
        $changed = (bool) array_filter($records, fn($record) => !$record->timecompleted);
        if ($changed) {
            foreach ($records as $record) {
                $record->timepassed = $record->timepassed ?: $time;
                $record->timecompleted = $record->timecompleted ?: $time;
                $record->timeoverridden = $time;
                $record->overriderid = $teacherid;
                $DB->update_record('vocab_word_stages', $record);
            }
            $this->update_grade($userid);
        }
        $transaction->allow_commit();
        return $changed;
    }

    /**
     * Undo complete_word(): the word's progress depends on its scores again.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @return bool whether anything was changed.
     */
    public function undo_complete_word(int $userid, int $wordinstanceid): bool {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $select = 'userid = ? AND wordinstanceid = ? AND timeoverridden > 0';
        $records = $DB->get_records_select('vocab_word_stages', $select, [$userid, $wordinstanceid]);
        foreach ($records as $record) {
            $DB->update_record('vocab_word_stages', (object) ['id' => $record->id, 'timeoverridden' => 0, 'overriderid' => 0]);
            if (!isset($this->get_stages()[$record->stage])) {
                // The activity no longer uses this stage.
                if ($record->timecompleted >= $record->timeoverridden) {
                    $DB->set_field('vocab_word_stages', 'timecompleted', 0, ['id' => $record->id]);
                }
                continue;
            }
            $new = $this->recalculate($userid, $wordinstanceid, $record->stage, true);
            foreach (['timepassed', 'timecompleted'] as $field) {
                if ($new && !$new->$field && $record->$field < $record->timeoverridden) {
                    // This was so before the teacher completed it, e.g. when fewer successes were needed.
                    $DB->set_field('vocab_word_stages', $field, $record->$field, ['id' => $record->id]);
                }
            }
        }
        if ($records) {
            $this->update_grade($userid);
        }
        $transaction->allow_commit();
        return (bool) $records;
    }

    /*////////////////////////////////////////
    // Deleting data.
    ////////////////////////////////////////*/

    /**
     * Delete the records of attempts, with their words, scores and the changes to the scores.
     *
     * @param int[] $attemptids
     */
    protected static function delete_attempt_records(array $attemptids): void {
        global $DB;
        foreach (array_chunk($attemptids, 1000) as $chunk) {
            [$insql, $inparams] = $DB->get_in_or_equal($chunk);
            $usageids = $DB->get_fieldset_select('vocab_word_usages', 'id', "gameattemptid $insql", $inparams);
            foreach (array_chunk($usageids, 1000) as $usagechunk) {
                [$usagesql, $usageparams] = $DB->get_in_or_equal($usagechunk);
                $DB->delete_records_select(
                    'vocab_score_changes',
                    "wordattemptid IN (SELECT id FROM {vocab_word_attempts} WHERE wordusageid $usagesql)",
                    $usageparams
                );
                $DB->delete_records_select('vocab_word_attempts', "wordusageid $usagesql", $usageparams);
            }
            $DB->delete_records_select('vocab_word_usages', "gameattemptid $insql", $inparams);
            $DB->delete_records_select('vocab_game_attempts', "id $insql", $inparams);
        }
    }

    /**
     * Delete students' data in an activity: their game attempts (with their
     * question usages and word scores), and their progress with the words.
     *
     * @param int $vocabid
     * @param int[]|null $userids the students, or null for every student.
     */
    public static function delete_user_data(int $vocabid, ?array $userids = null): void {
        global $DB;
        if ($userids !== null && empty($userids)) {
            return;
        }
        self::delete_results($vocabid, $userids);

        // The changes that these users made to other students' scores and progress are kept, without their names.
        if ($userids !== null) {
            [$insql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'user');
            $params = ['vocabid' => $vocabid] + $userparams;
            $DB->set_field_select('vocab_word_stages', 'overriderid', 0, "overriderid $insql AND wordinstanceid IN
                (SELECT id FROM {vocab_word_instances} WHERE vocabid = :vocabid)", $params);
            $DB->set_field_select('vocab_score_changes', 'userid', 0, "userid $insql AND wordattemptid IN
                (SELECT vwa.id
                   FROM {vocab_word_attempts} vwa
                   JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                   JOIN {vocab_word_instances} vwi ON vwi.id = vwu.wordinstanceid
                  WHERE vwi.vocabid = :vocabid)", $params);
        }
    }

    /**
     * Delete users' own results in an activity: their game attempts, and their progress with the words.
     *
     * @param int $vocabid
     * @param int[]|null $userids the users, or null for everyone.
     */
    public static function delete_results(int $vocabid, ?array $userids): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        if ($userids !== null && empty($userids)) {
            return;
        }
        $params = ['vocabid' => $vocabid];
        $usersql = '';
        if ($userids !== null) {
            [$insql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'user');
            $params += $userparams;
            $usersql = " AND vga.userid $insql";
        }

        // Game attempts, with their question usages, words and scores.
        $from = '{vocab_game_attempts} vga JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid';
        $where = 'vgi.vocabid = :vocabid' . $usersql;
        \question_engine::delete_questions_usage_by_activities(
            new \qubaid_join($from, 'vga.uniqueid', $where . ' AND vga.uniqueid > 0', $params)
        );
        $attemptids = $DB->get_fieldset_sql("SELECT vga.id FROM $from WHERE $where", $params);
        self::delete_attempt_records($attemptids);

        // Progress with the words.
        $wordsql = 'wordinstanceid IN (SELECT id FROM {vocab_word_instances} WHERE vocabid = :vocabid)';
        $params = ['vocabid' => $vocabid];
        if ($userids !== null) {
            [$insql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'user');
            $wordsql .= " AND userid $insql";
            $params += $userparams;
        }
        $DB->delete_records_select('vocab_word_stages', $wordsql, $params);
        $DB->delete_records_select('vocab_word_states', $wordsql, $params);
        $DB->delete_records_select('vocab_word_marks', $wordsql, $params);
    }

    /**
     * Delete all the data of an activity, e.g. when it is deleted: students'
     * data, and its stages, games and word list. The words themselves are
     * kept, as other activities may use them.
     *
     * @param int $vocabid
     */
    public static function delete_activity_data(int $vocabid): void {
        global $DB;
        self::delete_user_data($vocabid);
        $select = 'gameinstanceid IN (SELECT id FROM {vocab_game_instances} WHERE vocabid = ?)';
        $DB->delete_records_select('vocab_crosswords', $select, [$vocabid]);
        $DB->delete_records('vocab_game_instances', ['vocabid' => $vocabid]);
        $DB->delete_records('vocab_stages', ['vocabid' => $vocabid]);
        $DB->delete_records('vocab_word_instances', ['vocabid' => $vocabid]);
        if ($DB->get_manager()->table_exists('vocabtool_questionbank_log')) {
            $DB->delete_records('vocabtool_questionbank_log', ['vocabid' => $vocabid]);
        }
    }

    /*////////////////////////////////////////
    // Games.
    ////////////////////////////////////////*/

    /**
     * Get the activity's game instances, in order, with their game names.
     *
     * @param bool $enabledonly
     * @return \stdClass[] id => instance record, with "name" (e.g. "quiz").
     */
    public function get_game_instances(bool $enabledonly = true): array {
        global $DB;
        $sql = "SELECT vgi.*, vg.name
                  FROM {vocab_game_instances} vgi
                  JOIN {vocab_games} vg ON vg.id = vgi.gameid
                 WHERE vgi.vocabid = :vocabid" . ($enabledonly ? ' AND vgi.enabled = 1' : '') . "
              ORDER BY vgi.sortorder, vgi.id";
        $instances = $DB->get_records_sql($sql, ['vocabid' => $this->vocab->id]);
        $installed = \core_component::get_plugin_list('vocabgame');
        return array_filter($instances, function ($instance) use ($installed) {
            return isset($installed[$instance->name]);
        });
    }

    /**
     * Get the id of a game in the vocab_games table, adding it if necessary.
     *
     * @param string $name e.g. "quiz".
     * @return int
     */
    public static function get_gameid(string $name): int {
        global $DB;
        $id = $DB->get_field('vocab_games', 'id', ['name' => $name]);
        if (!$id) {
            $id = $DB->insert_record('vocab_games', (object) ['name' => $name, 'enabled' => 1]);
        }
        return (int) $id;
    }

    /**
     * Add a game to an activity, after its other games.
     *
     * @param int $vocabid
     * @param string $name the game's name, e.g. "quiz".
     * @param string $stage one of self::STAGES.
     * @param array $configdata the game's own settings.
     * @param string $title the title for this activity, or '' for the suggested title.
     * @return int the id of the new game instance.
     */
    public static function add_game_instance(
        int $vocabid,
        string $name,
        string $stage,
        array $configdata = [],
        string $title = ''
    ): int {
        global $DB;
        $sql = 'SELECT MAX(sortorder) FROM {vocab_game_instances} WHERE vocabid = ?';
        $sortorder = (int) $DB->get_field_sql($sql, [$vocabid]);
        return (int) $DB->insert_record('vocab_game_instances', (object) [
            'vocabid' => $vocabid,
            'gameid' => self::get_gameid($name),
            'title' => trim($title),
            'sortorder' => $sortorder + 1,
            'attemptlimit' => 0,
            'configdata' => json_encode($configdata),
            'stage' => $stage,
            'enabled' => 1,
        ]);
    }

    /**
     * Change the stage, settings and title of a game in an activity.
     *
     * @param int $id the id of the game instance.
     * @param string $stage one of self::STAGES.
     * @param array $configdata the game's own settings.
     * @param string $title the title for this activity, or '' for the suggested title.
     */
    public static function update_game_instance(int $id, string $stage, array $configdata, string $title): void {
        global $DB;
        $DB->update_record('vocab_game_instances', (object) [
            'id' => $id,
            'title' => trim($title),
            'configdata' => json_encode($configdata),
            'stage' => $stage,
        ]);
    }

    /**
     * Count the attempts at a game in an activity.
     *
     * @param int $id the id of the game instance.
     * @return int
     */
    public static function count_game_instance_attempts(int $id): int {
        global $DB;
        return $DB->count_records('vocab_game_attempts', ['gameinstanceid' => $id]);
    }

    /**
     * Remove a game from an activity. A game that has been played is hidden,
     * not deleted, so that students' attempts and scores are kept.
     *
     * @param int $id the id of the game instance.
     * @return bool true if the game was deleted, false if it was hidden.
     */
    public static function delete_game_instance(int $id): bool {
        global $DB;
        if (self::count_game_instance_attempts($id)) {
            self::set_game_instance_enabled($id, false);
            return false;
        }
        $DB->delete_records('vocab_crosswords', ['gameinstanceid' => $id]);
        $DB->delete_records('vocab_game_instances', ['id' => $id]);
        return true;
    }

    /**
     * Hide a game in an activity, or show it again.
     *
     * @param int $id the id of the game instance.
     * @param bool $enabled true to show the game to students, false to hide it.
     */
    public static function set_game_instance_enabled(int $id, bool $enabled): void {
        global $DB;
        $DB->set_field('vocab_game_instances', 'enabled', ($enabled ? 1 : 0), ['id' => $id]);
    }

    /**
     * Put the games of an activity in a new order: the given games first, in
     * that order, then any others in their current order.
     *
     * @param int $vocabid
     * @param int[] $ids ids of game instances in this activity. Others are ignored.
     */
    public static function reorder_game_instances(int $vocabid, array $ids): void {
        global $DB;
        $instances = $DB->get_records('vocab_game_instances', ['vocabid' => $vocabid], 'sortorder, id', 'id, sortorder');
        $order = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if (isset($instances[$id]) && !in_array($id, $order)) {
                $order[] = $id;
            }
        }
        foreach ($instances as $id => $instance) {
            if (!in_array($id, $order)) {
                $order[] = $id;
            }
        }
        // Move the sort orders out of the way, so that they can be set again without
        // clashing with the unique index on (vocabid, sortorder).
        $max = 0;
        foreach ($instances as $instance) {
            $max = max($max, (int) $instance->sortorder);
        }
        foreach ($instances as $instance) {
            $DB->set_field('vocab_game_instances', 'sortorder', $instance->sortorder + $max + 1, ['id' => $instance->id]);
        }
        foreach ($order as $i => $id) {
            $DB->set_field('vocab_game_instances', 'sortorder', $i + 1, ['id' => $id]);
        }
    }

    /**
     * Get the state of a game for a student: can it be played, and if not, why not?
     *
     * @param gamebase $game
     * @param int $userid
     * @return array [bool $playable, string $reason ('' if playable): nowords, locked, completed or notready]
     */
    public function get_game_state(gamebase $game, int $userid): array {
        if (empty($this->get_words())) {
            return [false, 'nowords']; // The activity's word list is empty.
        }
        $stage = $game->get_instance()->stage;
        if (self::get_unfinished_attempt($game->get_instance()->id, $userid)) {
            return [true, ''];
        }
        if ($game::is_always_open()) {
            $ready = $game->get_ready_words(array_keys($this->get_words()));
            if (!$ready) {
                return [false, 'notready'];
            }
            // The game stays open when its words are completed, but not before any of them has passed the earlier stages.
            return array_intersect($ready, $this->get_reached_words($userid, $stage)) ? [true, ''] : [false, 'locked'];
        }
        $words = $this->get_available_words($userid, $stage);
        if (empty($words)) {
            // Either no word has passed the earlier stages, or every word is completed at this stage.
            $progress = $this->get_progress($userid);
            foreach ($this->get_words() as $id => $word) {
                if (!self::is_completed($progress, $id, $stage)) {
                    return [false, 'locked'];
                }
            }
            return [false, 'completed'];
        }
        $waiting = $game->get_waiting_words($userid);
        if (!$game->get_ready_words(array_diff(array_keys($words), $waiting))) {
            return [false, $waiting ? 'waiting' : 'notready'];
        }
        return [true, ''];
    }
}
