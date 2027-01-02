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

use core\output\checkbox_toggleall;
use html_writer;
use moodle_url;

/**
 * Reports about what students have done in a Vocabulary activity, from the whole class down to one attempt:
 *
 * - students: one row for each student;
 * - words: one row for each word, for the whole class;
 * - previews: one row for each teacher who has previewed the games;
 * - word: how each student is doing with one word;
 * - student: one student's progress with each word, and their attempts at the games;
 * - attempt: the score of each word in one attempt, and what else the game can show.
 *
 * Each report is exported for templates/report.mustache. Teachers see all of them, for the students in
 * the groups that they can see. Students see only the last two, about themselves. In those two, teachers can
 * also change the scores of words, delete attempts, and mark words as completed.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report {
    /** How many rows are on a page. */
    const PAGE_SIZE = 50;

    /** The group of checkboxes that select attempts. */
    const TOGGLE_GROUP = 'vocab-attempts';

    /** @var activity */
    protected $activity;

    /** @var progress */
    protected $progress;

    /** @var \mod_vocab_renderer */
    protected $renderer;

    /** @var string the column by which rows are sorted, or '' for the usual order. */
    protected $sort;

    /** @var bool whether the rows are sorted in descending order. */
    protected $desc;

    /** @var int the page of rows, from 0. */
    protected $page;

    /**
     * Constructor.
     *
     * @param activity $activity
     * @param \mod_vocab_renderer $renderer with the activity attached.
     * @param string $sort
     * @param bool $desc
     * @param int $page
     */
    public function __construct(
        activity $activity,
        \mod_vocab_renderer $renderer,
        string $sort = '',
        bool $desc = false,
        int $page = 0
    ) {
        $this->activity = $activity;
        $this->progress = progress::create((int) $activity->id);
        $this->renderer = $renderer;
        $this->sort = $sort;
        $this->desc = $desc;
        $this->page = max(0, $page);
    }

    /*////////////////////////////////////////
    // Who can see what.
    ////////////////////////////////////////*/

    /**
     * Can the current user see the reports about the whole class?
     *
     * @return bool
     */
    public function can_view_class(): bool {
        return $this->activity->can_viewreports();
    }

    /**
     * Can the current user see the reports about a student: themselves, or a student of this activity
     * who is in a group that the teacher can see?
     *
     * @param int $userid
     * @return bool
     */
    public function can_view_student(int $userid): bool {
        global $DB, $USER;
        if ($userid == $USER->id && !isguestuser() && $this->activity->can_reviewmyattempts()) {
            return true;
        }
        if ($this->is_own_preview($userid)) {
            return true;
        }
        if (!$this->can_view_class() || !groups_user_groups_visible($this->activity->course, $userid, $this->activity->cm)) {
            return false;
        }
        if (is_enrolled($this->activity->context, $userid, 'mod/vocab:attempt')) {
            return true;
        }
        // Someone who has left the course may still have attempts.
        $sql = 'SELECT 1
                  FROM {vocab_game_attempts} vga
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                 WHERE vgi.vocabid = ? AND vga.userid = ?';
        return $DB->record_exists_sql($sql, [$this->activity->id, $userid]);
    }

    /**
     * Is this the current user, as a teacher who previews the games?
     *
     * @param int $userid
     * @return bool
     */
    protected function is_own_preview(int $userid): bool {
        global $USER;
        return $userid == $USER->id && $this->can_view_class() && $this->progress->is_previewer($userid);
    }

    /**
     * Can the current user change a student's scores, and mark words as completed for them?
     *
     * @param int $userid
     * @return bool
     */
    public function can_change_scores(int $userid): bool {
        return $this->can_view_class() && $this->activity->can_changescores() && $this->can_view_student($userid);
    }

    /**
     * Can the current user delete a student's attempts? Teachers can always delete their own previews.
     *
     * @param int $userid
     * @return bool
     */
    public function can_delete_attempts(int $userid): bool {
        if ($this->is_own_preview($userid)) {
            return true;
        }
        return $this->can_view_class() && $this->activity->can_deleteattempts() && $this->can_view_student($userid);
    }

    /**
     * Get the students in the chosen group, in order of their names.
     *
     * @param string $usersql
     * @param array $params
     * @return \stdClass[] user id => user, with the fields for their name and picture.
     */
    protected function get_students(string $usersql, array $params): array {
        global $DB;
        $fields = \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
        [$order, $orderparams] = users_order_by_sql('u');
        $sql = "SELECT $fields FROM {user} u WHERE u.id IN ($usersql) ORDER BY $order";
        return $DB->get_records_sql($sql, $params + $orderparams);
    }

    /**
     * Get a query for some users.
     *
     * @param int[] $userids
     * @return array [SQL, parameters]
     */
    protected function get_users_sql(array $userids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'previewer');
        return ["SELECT id FROM {user} WHERE id $insql", $params];
    }

    /**
     * Get the teachers who have previewed the games, and whom the current user can see, in order of their names.
     *
     * @return \stdClass[] user id => user
     */
    protected function get_previewers(): array {
        $userids = array_filter($this->progress->get_previewers(), [$this, 'can_view_student']);
        return $userids ? $this->get_students(...$this->get_users_sql($userids)) : [];
    }

    /**
     * Get the teachers whose previews the current user can delete.
     *
     * @return \stdClass[] user id => user
     */
    public function get_deletable_previewers(): array {
        return array_filter($this->get_previewers(), fn($user) => $this->can_delete_attempts((int) $user->id));
    }

    /*////////////////////////////////////////
    // The reports.
    ////////////////////////////////////////*/

    /**
     * Get the report about all the students.
     *
     * @return array for templates/report.mustache.
     */
    public function export_students(): array {
        $rows = [];
        if ($students = $this->activity->get_students_sql()) {
            $summaries = $this->progress->get_student_summaries(...$students);
            $attempts = $this->get_attempt_counts(...$students);
            $active = $this->get_last_activity(...$students);
            $wordcount = count($this->progress->get_words());
            $hasgrade = (bool) ($wordcount && $this->progress->get_stages());
            foreach ($this->get_students(...$students) as $id => $user) {
                $summary = $summaries[$id] ?? null;
                $rows[] = [
                    'student' => $user,
                    'completed' => $summary->completed ?? 0,
                    'inprogress' => $summary->inprogress ?? 0,
                    'notstarted' => $summary->notstarted ?? $wordcount,
                    'attempts' => (int) ($attempts[$id] ?? 0),
                    'grade' => $summary->grade ?? ($hasgrade ? 0.0 : null),
                    'last' => ($active[$id] ?? 0) ?: null,
                ];
            }
        }
        $url = $this->get_url();
        $columns = [
            'student' => $this->str('reportstudent'),
            'completed' => $this->str('completed'),
            'inprogress' => $this->str('inprogress'),
            'notstarted' => $this->str('notstarted'),
            'attempts' => $this->str('reportattempts'),
            'grade' => $this->str('reportgrade'),
            'last' => $this->str('reportlastactivity'),
        ];
        $section = $this->export_table($columns, $rows, $url, function ($row) {
            $row['student'] = $this->student_cell($row['student']);
            $row['grade'] = $this->percent($row['grade']);
            $row['last'] = $this->time($row['last']);
            return $row;
        }, $this->str('reportnostudents'));
        return $this->export_class_report('students', $url) + ['sections' => [$section]];
    }

    /**
     * Get the report about the teachers who have previewed the games.
     *
     * @return array for templates/report.mustache.
     */
    public function export_previews(): array {
        global $OUTPUT;
        $rows = [];
        $deletable = [];
        if ($users = $this->get_previewers()) {
            $usersql = $this->get_users_sql(array_keys($users));
            $summaries = $this->progress->get_student_summaries(...$usersql);
            $attempts = $this->get_attempt_counts(...$usersql);
            $active = $this->get_last_activity(...$usersql);
            foreach ($users as $id => $user) {
                $rows[] = [
                    'student' => $user,
                    'completed' => $summaries[$id]->completed ?? 0,
                    'attempts' => (int) ($attempts[$id] ?? 0),
                    'last' => ($active[$id] ?? 0) ?: null,
                ];
            }
            $deletable = $this->get_deletable_previewers();
        }
        $url = $this->get_url(['tab' => 'previews']);
        $columns = [
            'student' => $this->str('reportpreviewer'),
            'completed' => $this->str('completed'),
            'attempts' => $this->str('reportattempts'),
            'last' => $this->str('reportlastactivity'),
        ];
        $section = $this->export_table($columns, $rows, $url, function ($row) {
            $row['student'] = $this->student_cell($row['student']);
            $row['last'] = $this->time($row['last']);
            return $row;
        }, $this->str('reportnopreviews'));
        $section['note'] = $this->str('reportpreviewsnote');
        if ($deletable) {
            $section['html'] = $OUTPUT->single_button(
                new moodle_url($url, ['action' => 'deletepreviews']),
                $this->str(count($deletable) == count($users) ? 'deleteallpreviews' : 'deletemypreviews'),
                'get'
            );
        }
        // Teachers are not shown by group.
        return ['groupmenu' => '', 'sections' => [$section]] + $this->export_class_report('previews', $url);
    }

    /**
     * Get the report about all the words.
     *
     * @return array for templates/report.mustache.
     */
    public function export_words(): array {
        $students = $this->activity->get_students_sql();
        $summaries = $students ? $this->progress->get_word_summaries(...$students) : [];
        $scores = $students ? $this->progress->get_score_statistics('wordinstanceid', ...$students) : [];
        $studentcount = $students ? count($this->get_students(...$students)) : 0;
        $rows = [];
        foreach ($this->progress->get_words() as $id => $word) {
            $completed = $summaries[$id]->completed ?? 0;
            $inprogress = $summaries[$id]->inprogress ?? 0;
            $rows[] = [
                'word' => $word,
                'completed' => $completed,
                'inprogress' => $inprogress,
                'notstarted' => $studentcount - $completed - $inprogress,
                'scores' => $scores[$id]->scores ?? 0,
                'successrate' => $scores[$id]->successrate ?? null,
            ];
        }
        $url = $this->get_url(['tab' => 'words']);
        $columns = [
            'word' => $this->str('word'),
            'completed' => $this->str('completed'),
            'inprogress' => $this->str('inprogress'),
            'notstarted' => $this->str('notstarted'),
            'scores' => $this->str('reportscores'),
            'successrate' => $this->str('reportsuccessrate'),
        ];
        $section = $this->export_table($columns, $rows, $url, function ($row) {
            $row['word'] = html_writer::link($this->get_url(['wordinstanceid' => $row['word']->id]), s($row['word']->word));
            $row['successrate'] = $this->percent($row['successrate']);
            return $row;
        }, $this->str('nowordsfound'));
        $section['note'] = $this->success_note();
        return $this->export_class_report('words', $url) + ['sections' => [$section]];
    }

    /**
     * Get the report about one word.
     *
     * @param int $wordinstanceid
     * @return array for templates/report.mustache.
     */
    public function export_word(int $wordinstanceid): array {
        global $DB;
        $words = $this->progress->get_words(true);
        if (!isset($words[$wordinstanceid])) {
            throw new \moodle_exception('invalidrecord', 'error', '', 'vocab_word_instances');
        }
        $stages = $this->progress->get_stages();
        $rows = [];
        if ($students = $this->activity->get_students_sql()) {
            [$usersql, $params] = $students;
            $scores = $this->progress->get_score_statistics('userid', $usersql, $params, $wordinstanceid);
            $records = [];
            $select = "wordinstanceid = :thisword AND userid IN ($usersql)";
            foreach ($DB->get_records_select('vocab_word_stages', $select, $params + ['thisword' => $wordinstanceid]) as $record) {
                $records[$record->userid][$record->stage] = $record;
            }
            foreach ($this->get_students($usersql, $params) as $id => $user) {
                $rows[] = ['student' => $user, 'records' => $records[$id] ?? []] + $this->score_cells($scores[$id] ?? null);
            }
        }
        $url = $this->get_url(['wordinstanceid' => $wordinstanceid]);
        $columns = ['student' => $this->str('reportstudent')] + $this->stage_columns() + $this->score_columns();
        $section = $this->export_table($columns, $rows, $url, function ($row) use ($stages) {
            $row['student'] = $this->student_cell($row['student']);
            return $this->format_progress_row($row, $stages);
        }, $this->str('reportnostudents'), array_keys($this->stage_columns()));
        $section['note'] = $this->str('reportlegend') . ' ' . $this->success_note();
        $word = $words[$wordinstanceid]->word;
        return [
            'title' => $word,
            'breadcrumbs' => $this->breadcrumbs([$this->str('reportwords') => $this->get_url(['tab' => 'words'])], $word),
            'groupmenu' => groups_print_activity_menu($this->activity->cm, $url, true),
            'sections' => [$section],
        ];
    }

    /**
     * Get the report about one student.
     *
     * @param \stdClass $user
     * @param int $instanceid show only the attempts at this game, or 0 for all games.
     * @return array for templates/report.mustache.
     */
    public function export_student(\stdClass $user, int $instanceid = 0): array {
        global $OUTPUT;
        $userid = (int) $user->id;
        $url = $this->get_url(['userid' => $userid]);

        // The student's words.
        $stages = $this->progress->get_stages();
        $progress = $this->progress->get_progress($userid);
        $scores = $this->progress->get_score_statistics('wordinstanceid', ':thisuser', ['thisuser' => $userid]);
        $marks = [];
        foreach (word_marks::get_marks((int) $this->activity->id, $userid) as $id => $records) {
            foreach (word_marks::MARKS as $mark) {
                if (!empty($records[$mark]->marked)) {
                    $marks[$id][] = $this->str('reportmark_' . $mark);
                }
            }
        }
        $rows = [];
        foreach ($this->progress->get_words() as $id => $word) {
            $rows[] = [
                'word' => $word,
                'records' => $progress[$id] ?? [],
                'marks' => implode(', ', $marks[$id] ?? []),
            ] + $this->score_cells($scores[$id] ?? null);
        }
        $columns = ['word' => $this->str('word')] + $this->stage_columns() + $this->score_columns();
        if ($marks) {
            $columns['marks'] = $this->str('reportmarks');
        }
        $isteacher = $this->can_view_class();
        $canchange = $stages && $this->can_change_scores($userid);
        $overrides = array_filter(array_map([$this, 'get_override'], $progress));
        if ($canchange || $overrides) {
            $columns['teacher'] = $this->str('reportteacher');
        }
        $teachers = $isteacher ? $this->get_names(array_column($overrides, 'overriderid')) : [];
        $words = $this->export_table($columns, $rows, $url, function ($row) use (
            $stages,
            $isteacher,
            $canchange,
            $userid,
            $overrides,
            $teachers
        ) {
            $word = $row['word'];
            $row['word'] = $isteacher
                ? html_writer::link($this->get_url(['wordinstanceid' => $word->id]), s($word->word)) : s($word->word);
            $row['marks'] = s($row['marks']);
            $override = $overrides[$word->id] ?? null;
            $row['teacher'] = $this->teacher_cell($word, $row['records'], $userid, $canchange, $override, $teachers);
            return $this->format_progress_row($row, $stages);
        }, $this->str('nowordsforyou'), array_merge(array_keys($this->stage_columns()), ['teacher']), count($rows));
        $words['heading'] = $this->str('reportwords');
        $words['note'] = $this->str('reportlegend') . ' ' . $this->success_note();

        // The student's attempts, with a menu of the games that they have played.
        $attempts = $this->get_attempts($userid);
        $games = [];
        foreach ($attempts as $attempt) {
            $games[$attempt->gameinstanceid] = $this->get_game_label($attempt);
        }
        if (isset($games[$instanceid])) {
            $attempts = array_filter($attempts, fn($attempt) => $attempt->gameinstanceid == $instanceid);
        } else {
            $instanceid = 0;
        }
        $attemptsurl = $instanceid ? new moodle_url($url, ['instanceid' => $instanceid]) : $url;
        $section = $this->export_attempts($attempts, $attemptsurl, $this->can_delete_attempts($userid));
        $section['heading'] = $this->str('reportattempts');
        if (count($games) > 1) {
            $section['filter'] = $OUTPUT->single_select(
                $url,
                'instanceid',
                [0 => $this->str('reportallgames')] + $games,
                $instanceid,
                null,
                null,
                ['label' => $this->str('reportgame')]
            );
        }

        [$total, $completed, $inprogress, $notstarted] = $this->progress->get_counts($userid);
        $grade = $this->progress->get_grade($userid);
        return [
            'title' => fullname($user),
            'picture' => $OUTPUT->user_picture($user, ['courseid' => $this->activity->course->id, 'link' => false]),
            'breadcrumbs' => $isteacher
                ? $this->breadcrumbs($this->get_class_link($userid), fullname($user)) : [],
            'summary' => [
                ['label' => $this->str('completed'), 'value' => "$completed / $total"],
                ['label' => $this->str('inprogress'), 'value' => "$inprogress / $total"],
                ['label' => $this->str('notstarted'), 'value' => "$notstarted / $total"],
                ['label' => $this->str('reportgrade'), 'value' => $this->percent($grade)] + $this->get_gradebook_link($userid),
            ],
            'sections' => [$words, $section],
        ];
    }

    /**
     * Get an attempt at a game in this activity.
     *
     * @param int $attemptid
     * @return \stdClass the attempt, with the title and name of its game.
     */
    public function get_attempt(int $attemptid): \stdClass {
        $attempts = $this->get_attempts(0, $attemptid);
        if (!$attempts) {
            throw new \moodle_exception('invalidrecord', 'error', '', 'vocab_game_attempts');
        }
        return reset($attempts);
    }

    /**
     * Get the report about one attempt. This must be called before the page's header is output,
     * because the game may need JavaScript and CSS.
     *
     * @param \stdClass $attempt from get_attempt().
     * @param \stdClass $user the student.
     * @return array for templates/report.mustache.
     */
    public function export_attempt(\stdClass $attempt, \stdClass $user): array {
        global $DB;
        $finished = ($attempt->status == progress::ATTEMPT_FINISHED);
        $minscore = $this->progress->get_success_score();
        $sql = 'SELECT vwu.id, vw.word, vwu.wordinstanceid, MAX(vwa.score) AS score, MAX(vwa.id) AS wordattemptid
                  FROM {vocab_word_usages} vwu
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwu.wordinstanceid
                  JOIN {vocab_words} vw ON vw.id = vwi.wordid
             LEFT JOIN {vocab_word_attempts} vwa ON vwa.wordusageid = vwu.id
                 WHERE vwu.gameattemptid = ?
              GROUP BY vwu.id, vw.word, vwu.wordinstanceid
              ORDER BY vwu.id';
        $changes = progress::get_score_changes((int) $attempt->id);
        $rows = [];
        foreach ($DB->get_records_sql($sql, [$attempt->id]) as $record) {
            $score = ($record->score === null) ? null : (float) $record->score;
            $rows[] = [
                'word' => $record->word,
                'score' => $score,
                'success' => ($score === null) ? null : (int) ($score >= $minscore),
                'waiting' => ($score === null && $record->wordattemptid),
                'changes' => $changes[$record->wordattemptid] ?? [],
            ];
        }
        $url = $this->get_url(['attemptid' => $attempt->id]);
        $columns = [
            'word' => $this->str('word'),
            'score' => $this->str('reportscore'),
            'success' => $this->str('reportsuccess'),
        ];
        $teachers = [];
        if ($changes) {
            $columns['changes'] = $this->str('reportchanges');
            if ($this->can_view_class()) {
                $teachers = $this->get_names(array_column(array_merge(...array_values($changes)), 'userid'));
            }
        }
        $section = $this->export_table($columns, $rows, $url, function ($row) use ($teachers) {
            $row['word'] = s($row['word']);
            $row['score'] = $row['waiting'] ? $this->str('reportwaiting') : $this->percent($row['score']);
            $row['success'] = ($row['success'] === null) ? '-' : get_string($row['success'] ? 'yes' : 'no');
            $row['changes'] = $this->changes_cell($row['changes'], $teachers);
            return $row;
        }, $this->str('nowordsfound'), ['changes'], count($rows));
        $section['heading'] = $this->str('reportwords');
        $section['note'] = $this->success_note();
        $sections = [$section];

        // Show right answers only after the attempt is finished.
        if ($finished && ($html = $this->render_game_details($attempt))) {
            $sections[] = ['heading' => $this->str('reportquestions'), 'html' => $html];
        }

        $time = $this->time((int) $attempt->timestarted);
        $title = $this->str('reportattempt', (object) ['game' => $this->get_game_label($attempt), 'time' => $time]);
        $parents = $this->can_view_class() ? $this->get_class_link((int) $user->id) : [];
        $name = $this->can_view_class() ? fullname($user) : $this->str('reportmine');
        $parents[$name] = $this->get_url(['userid' => $user->id]);
        $finishedtext = $finished ? $this->time((int) $attempt->timecompleted) : $this->str('reportnotfinished');
        $summary = [
            ['label' => $this->str('reportstudent'), 'value' => fullname($user)],
            ['label' => $this->str('gamestage'), 'value' => progress::get_stage_name($attempt->stage)],
            ['label' => $this->str('reportstarted'), 'value' => $time],
            ['label' => $this->str('reportfinished'), 'value' => $finishedtext],
        ];
        if ($finished) {
            $summary[] = ['label' => $this->str('reportduration'), 'value' => $this->duration($attempt)];
            $summary[] = ['label' => $this->str('reportscore'), 'value' => $this->attempt_score($attempt)];
        }
        return [
            'title' => $title,
            'breadcrumbs' => $this->breadcrumbs($parents, $title),
            'summary' => $summary,
            'buttons' => $this->attempt_buttons($attempt),
            'sections' => $sections,
        ];
    }

    /*////////////////////////////////////////
    // Changes by teachers.
    ////////////////////////////////////////*/

    /**
     * Get the form to change the scores of the words in an attempt.
     *
     * @param \stdClass $attempt from get_attempt().
     * @return form\scores
     */
    public function get_scores_form(\stdClass $attempt): form\scores {
        global $DB;
        $this->require_change($this->can_change_scores((int) $attempt->userid), 'changescores');
        $sql = 'SELECT vwa.id, vw.word, vwa.score
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwu.wordinstanceid
                  JOIN {vocab_words} vw ON vw.id = vwi.wordid
                 WHERE vwu.gameattemptid = ?
              ORDER BY vwu.id, vwa.id';
        $words = $DB->get_records_sql($sql, [$attempt->id]);
        if ($attempt->status != progress::ATTEMPT_FINISHED || !$words) {
            throw new \moodle_exception('errornoscores', 'mod_vocab', $this->get_url(['attemptid' => $attempt->id]));
        }
        return new form\scores($this->get_url(['attemptid' => $attempt->id, 'action' => 'scores']), ['words' => $words]);
    }

    /**
     * Get the page on which a teacher changes the scores of an attempt.
     *
     * @param \stdClass $attempt from get_attempt().
     * @param \stdClass $user the student.
     * @param form\scores $form
     * @return array for templates/report.mustache.
     */
    public function export_scores_form(\stdClass $attempt, \stdClass $user, form\scores $form): array {
        $time = $this->time((int) $attempt->timestarted);
        $title = $this->str('reportattempt', (object) ['game' => $this->get_game_label($attempt), 'time' => $time]);
        return [
            'title' => $this->str('changescores'),
            'breadcrumbs' => $this->breadcrumbs($this->get_class_link((int) $user->id) + [
                fullname($user) => $this->get_url(['userid' => $user->id]),
                $title => $this->get_url(['attemptid' => $attempt->id]),
            ], $this->str('changescores')),
            'sections' => [['html' => $form->render()]],
        ];
    }

    /**
     * Change the scores of words in an attempt, if the current user may do that.
     *
     * @param \stdClass $attempt from get_attempt().
     * @param float[] $scores word attempt id => score.
     * @return int how many scores were changed.
     */
    public function change_scores(\stdClass $attempt, array $scores): int {
        global $USER;
        $this->require_change($this->can_change_scores((int) $attempt->userid), 'changescores');
        $count = count($this->progress->change_scores($attempt, $scores, (int) $USER->id));
        if ($count) {
            event\scores_changed::create([
                'context' => $this->activity->context,
                'objectid' => $attempt->id,
                'relateduserid' => $attempt->userid,
                'other' => ['count' => $count],
            ])->trigger();
        }
        return $count;
    }

    /**
     * Delete an attempt, if the current user may do that.
     *
     * @param \stdClass $attempt from get_attempt().
     */
    public function delete_attempt(\stdClass $attempt): void {
        $this->require_change($this->can_delete_attempts((int) $attempt->userid), 'deleteattempts');
        $this->progress->delete_attempt($attempt);
        $this->trigger_attempt_deleted($attempt);
    }

    /**
     * Log that an attempt was deleted.
     *
     * @param \stdClass $attempt
     */
    protected function trigger_attempt_deleted(\stdClass $attempt): void {
        event\attempt_deleted::create([
            'context' => $this->activity->context,
            'objectid' => $attempt->id,
            'relateduserid' => $attempt->userid,
        ])->trigger();
    }

    /**
     * Get the attempts that a teacher selected in the report about a student. Those that are not
     * the student's attempts at games in this activity, or were deleted already, are left out.
     *
     * @param int $userid
     * @param int[] $attemptids
     * @return \stdClass[] attempt id => attempt.
     */
    public function get_selected_attempts(int $userid, array $attemptids): array {
        return array_intersect_key($this->get_attempts($userid), array_flip($attemptids));
    }

    /**
     * Describe the selected attempts, for the teacher to confirm that they will be deleted.
     *
     * @param \stdClass[] $attempts from get_selected_attempts().
     * @return string HTML
     */
    public function describe_attempts(array $attempts): string {
        $counts = array_count_values(array_map([$this, 'get_game_label'], $attempts));
        $items = [];
        foreach ($counts as $label => $count) {
            $items[] = s("$label: $count");
        }
        return html_writer::alist($items);
    }

    /**
     * Delete several attempts, or none if one of them cannot be deleted, if the current user may do that.
     *
     * @param \stdClass[] $attempts from get_selected_attempts().
     */
    public function delete_attempts(array $attempts): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        foreach ($attempts as $attempt) {
            $this->delete_attempt($attempt);
        }
        $transaction->allow_commit();
    }

    /**
     * Describe the previews that will be deleted, for the teacher to confirm.
     *
     * @param \stdClass[] $users from get_deletable_previewers().
     * @return string HTML
     */
    public function describe_previews(array $users): string {
        $counts = $this->get_attempt_counts(...$this->get_users_sql(array_keys($users)));
        return html_writer::alist(array_map(
            fn($user) => s(fullname($user) . ': ' . (int) ($counts[$user->id] ?? 0)),
            array_values($users)
        ));
    }

    /**
     * Delete all the attempts of teachers, and their progress with the words, if the current user may do that. What they
     * changed in the results of students stays.
     *
     * @param \stdClass[] $users from get_deletable_previewers().
     */
    public function delete_previews(array $users): void {
        global $DB;
        $attempts = [];
        foreach ($users as $user) {
            $userid = (int) $user->id;
            $allowed = $this->progress->is_previewer($userid) && $this->can_delete_attempts($userid);
            $this->require_change($allowed, 'deleteattempts');
            $attempts += $this->get_attempts($userid);
        }
        $transaction = $DB->start_delegated_transaction();
        progress::delete_results((int) $this->activity->id, array_keys($users));
        foreach (array_keys($users) as $userid) {
            $this->progress->update_grade($userid);
        }
        foreach ($attempts as $attempt) {
            $this->trigger_attempt_deleted($attempt);
        }
        $transaction->allow_commit();
    }

    /**
     * Mark a word as completed for a student, or undo that, if the current user may do that.
     *
     * @param int $userid
     * @param int $wordinstanceid
     * @param bool $completed
     * @return bool whether anything was changed.
     */
    public function set_word_completed(int $userid, int $wordinstanceid, bool $completed): bool {
        global $USER;
        $this->require_change($this->can_change_scores($userid), 'changescores');
        if (!isset($this->progress->get_words()[$wordinstanceid])) {
            throw new \moodle_exception('invalidrecord', 'error', '', 'vocab_word_instances');
        }
        $changed = $completed
            ? $this->progress->complete_word($userid, $wordinstanceid, (int) $USER->id)
            : $this->progress->undo_complete_word($userid, $wordinstanceid);
        if ($changed) {
            event\word_completion_changed::create([
                'context' => $this->activity->context,
                'relateduserid' => $userid,
                'other' => ['wordinstanceid' => $wordinstanceid, 'completed' => (int) $completed],
            ])->trigger();
        }
        return $changed;
    }

    /**
     * Stop if the current user may not make a change.
     *
     * @param bool $allowed
     * @param string $capability the capability that is needed.
     */
    protected function require_change(bool $allowed, string $capability): void {
        if (!$allowed) {
            throw new \required_capability_exception(
                $this->activity->context,
                "mod/vocab:$capability",
                'nopermissions',
                ''
            );
        }
    }

    /**
     * Get the buttons to change the scores of an attempt, and to delete it, if the current user may do that.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    protected function attempt_buttons(\stdClass $attempt): string {
        global $OUTPUT;
        $buttons = '';
        $url = $this->get_url(['attemptid' => $attempt->id]);
        if ($attempt->status == progress::ATTEMPT_FINISHED && $this->can_change_scores((int) $attempt->userid)) {
            $buttons .= $OUTPUT->single_button(new moodle_url($url, ['action' => 'scores']), $this->str('changescores'), 'get');
        }
        if ($this->can_delete_attempts((int) $attempt->userid)) {
            $buttons .= $OUTPUT->single_button(new moodle_url($url, ['action' => 'delete']), $this->str('deleteattempt'), 'get');
        }
        return $buttons;
    }

    /**
     * Find out whether a teacher marked a word as completed.
     *
     * @param \stdClass[] $records the word's records from vocab_word_stages.
     * @return \stdClass|null the latest record that a teacher completed.
     */
    protected function get_override(array $records): ?\stdClass {
        $latest = null;
        foreach ($records as $record) {
            if ($record->timeoverridden && (!$latest || $record->timeoverridden > $latest->timeoverridden)) {
                $latest = $record;
            }
        }
        return $latest;
    }

    /**
     * Format whether a teacher marked a word as completed, with a button to do that, or to undo it.
     *
     * @param \stdClass $word
     * @param \stdClass[] $records stage => the student's record from vocab_word_stages.
     * @param int $userid the student.
     * @param bool $canchange whether to show the button.
     * @param \stdClass|null $override from get_override().
     * @param string[] $teachers user id => name, or [] if the current user may not see them.
     * @return string HTML
     */
    protected function teacher_cell(
        \stdClass $word,
        array $records,
        int $userid,
        bool $canchange,
        ?\stdClass $override,
        array $teachers
    ): string {
        global $OUTPUT;
        $html = '';
        if ($override) {
            $a = (object) [
                'name' => $teachers[$override->overriderid] ?? get_string('unknownuser'),
                'time' => $this->time((int) $override->timeoverridden),
            ];
            $html .= html_writer::div(s($this->str($teachers ? 'reportcompletedby' : 'reportcompletedbyteacher', $a)), 'small');
        }
        if (!$canchange) {
            return $html;
        }
        $completed = array_filter(
            array_keys($this->progress->get_stages()),
            fn($stage) => !empty($records[$stage]->timecompleted)
        );
        $actions = [];
        if (count($completed) < count($this->progress->get_stages())) {
            $actions['complete'] = 'markcompleted';
        }
        if ($override) {
            $actions['undo'] = 'undomarkcompleted';
        }
        foreach ($actions as $action => $string) {
            $url = $this->get_url(['userid' => $userid, 'wordinstanceid' => $word->id, 'action' => $action]);
            $html .= $OUTPUT->single_button($url, $this->str($string), 'post', [
                'tooltip' => $this->str($string . 'word', s($word->word)),
            ]);
        }
        return $html;
    }

    /**
     * Format the changes to a score. Students see only the original score, and when it was changed.
     *
     * @param \stdClass[] $changes from progress::get_score_changes().
     * @param string[] $teachers user id => name, or [] if the current user may not see them.
     * @return string HTML
     */
    protected function changes_cell(array $changes, array $teachers): string {
        if (!$changes) {
            return '';
        }
        if (!$teachers) {
            $a = (object) [
                'old' => $this->old_score(reset($changes)),
                'time' => $this->time((int) end($changes)->timecreated),
            ];
            return html_writer::div(s($this->str('reportchangedfrom', $a)), 'small');
        }
        $html = '';
        foreach ($changes as $change) {
            $html .= html_writer::div(s($this->str('reportchangedby', (object) [
                'old' => $this->old_score($change),
                'new' => $this->percent((float) $change->newscore),
                'name' => $teachers[$change->userid] ?? get_string('unknownuser'),
                'time' => $this->time((int) $change->timecreated),
            ])), 'small');
        }
        return $html;
    }

    /**
     * Get the names of users.
     *
     * @param int[] $userids in which 0 is a user whose data was deleted.
     * @return string[] user id => full name, always with an item for 0.
     */
    protected function get_names(array $userids): array {
        global $DB;
        $names = [0 => get_string('unknownuser')];
        if ($userids) {
            $fields = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
            foreach ($DB->get_records_list('user', 'id', array_unique($userids), '', "id, $fields") as $id => $user) {
                $names[$id] = fullname($user);
            }
        }
        return $names;
    }

    /**
     * Get a link to change a student's grade in the gradebook, if the current user may do that, and the
     * grade in the gradebook if a teacher has changed it there.
     *
     * @param int $userid
     * @return array url, linktext and note, for the summary in templates/report.mustache.
     */
    protected function get_gradebook_link(int $userid): array {
        global $CFG;
        $courseid = (int) $this->activity->course->id;
        $context = \context_course::instance($courseid);
        if (!$this->can_view_class() || !has_any_capability(['moodle/grade:manage', 'moodle/grade:edit'], $context)) {
            return [];
        }
        require_once($CFG->libdir . '/gradelib.php');
        $item = \grade_item::fetch([
            'itemtype' => 'mod', 'itemmodule' => 'vocab', 'iteminstance' => $this->activity->id,
            'itemnumber' => 0, 'courseid' => $courseid,
        ]);
        if (!$item || $item->gradetype == GRADE_TYPE_NONE) {
            return [];
        }
        $url = new moodle_url('/grade/edit/tree/grade.php', [
            'courseid' => $courseid, 'itemid' => $item->id, 'userid' => $userid,
        ]);
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]);
        $note = ($grade && $grade->is_overridden())
            ? $this->str('reportgradeoverridden', grade_format_gradevalue($grade->finalgrade, $item)) : '';
        return ['url' => $url->out(false), 'linktext' => $this->str('changegrade'), 'note' => $note];
    }

    /*////////////////////////////////////////
    // Attempts.
    ////////////////////////////////////////*/

    /**
     * Get attempts at the games in this activity, newest first.
     *
     * @param int $userid only this student's, or 0.
     * @param int $attemptid only this attempt, or 0.
     * @return \stdClass[] attempt id => attempt, with the title and name of its game.
     */
    protected function get_attempts(int $userid, int $attemptid = 0): array {
        global $DB;
        $where = 'vgi.vocabid = :vocabid';
        $params = ['vocabid' => $this->activity->id];
        if ($userid) {
            $where .= ' AND vga.userid = :userid';
            $params['userid'] = $userid;
        }
        if ($attemptid) {
            $where .= ' AND vga.id = :attemptid';
            $params['attemptid'] = $attemptid;
        }
        $sql = "SELECT vga.*, vgi.title, vg.name
                  FROM {vocab_game_attempts} vga
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                  JOIN {vocab_games} vg ON vg.id = vgi.gameid
                 WHERE $where
              ORDER BY vga.timestarted DESC, vga.id DESC";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Get a table of attempts.
     *
     * @param \stdClass[] $attempts
     * @param moodle_url $url
     * @param bool $candelete whether the current user can select attempts and delete them.
     * @return array a section for templates/report.mustache.
     */
    protected function export_attempts(array $attempts, moodle_url $url, bool $candelete): array {
        global $OUTPUT;
        $columns = [
            'game' => $this->str('reportgame'),
            'stage' => $this->str('gamestage'),
            'started' => $this->str('reportstarted'),
            'duration' => $this->str('reportduration'),
            'score' => $this->str('reportscore'),
        ];
        $candelete = $candelete && $attempts;
        if ($candelete) {
            $columns = ['select' => ''] + $columns;
        }
        // The words are sorted by their columns, so the attempts are always newest first.
        $section = $this->export_table($columns, array_values($attempts), $url, function ($attempt) use ($candelete) {
            $finished = ($attempt->status == progress::ATTEMPT_FINISHED);
            $attempturl = $this->get_url(['attemptid' => $attempt->id]);
            return [
                'select' => $candelete ? $this->attempt_checkbox($attempt) : '',
                'game' => html_writer::link($attempturl, s($this->get_game_label($attempt))),
                'stage' => progress::get_stage_name($attempt->stage),
                'started' => $this->time((int) $attempt->timestarted),
                'duration' => $finished ? $this->duration($attempt) : $this->str('reportnotfinished'),
                'score' => $finished ? $this->attempt_score($attempt) : '-',
            ];
        }, $this->str('reportnoattempts'), array_keys($columns));
        if ($candelete) {
            $section['table']['columns'][0]['html'] = $OUTPUT->render(new checkbox_toggleall(self::TOGGLE_GROUP, true, [
                'id' => 'vocab-select-attempts',
                'label' => get_string('selectall'),
            ]));
            $params = [];
            foreach ((new moodle_url($url, ['action' => 'deleteselected', 'sesskey' => sesskey()]))->params() as $name => $value) {
                $params[] = ['name' => $name, 'value' => $value];
            }
            $section['form'] = [
                'action' => $url->out_omit_querystring(),
                'params' => $params,
                'button' => $this->str('deleteselectedattempts'),
            ];
        }
        return $section;
    }

    /**
     * Get the checkbox that selects an attempt, to delete it.
     *
     * @param \stdClass $attempt from get_attempts().
     * @return string HTML
     */
    protected function attempt_checkbox(\stdClass $attempt): string {
        global $OUTPUT;
        $a = ['game' => $this->get_game_label($attempt), 'time' => $this->time((int) $attempt->timestarted)];
        return $OUTPUT->render(new checkbox_toggleall(self::TOGGLE_GROUP, false, [
            'id' => 'vocab-select-attempt-' . $attempt->id,
            'name' => 'attemptids[]',
            'value' => $attempt->id,
            'label' => s(get_string('selectattempt', 'mod_vocab', $a)),
            'labelclasses' => 'sr-only visually-hidden',
        ]));
    }

    /**
     * Get the title of an attempt's game.
     *
     * @param \stdClass $attempt from get_attempts().
     * @return string
     */
    protected function get_game_label(\stdClass $attempt): string {
        $title = trim((string) $attempt->title);
        if ($title !== '') {
            return $title;
        }
        $class = gamebase::get_class($attempt->name);
        return $class ? $class::get_default_title($attempt->stage) : $attempt->name;
    }

    /**
     * Get what the game can show about a finished attempt.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    protected function render_game_details(\stdClass $attempt): string {
        global $DB;
        $instance = $DB->get_record('vocab_game_instances', ['id' => $attempt->gameinstanceid], '*', MUST_EXIST);
        $game = gamebase::create($this->progress->get_vocab(), $this->activity->cm, $instance);
        return $game ? $game->render_attempt($attempt) : '';
    }

    /**
     * Count each student's attempts.
     *
     * @param string $usersql
     * @param array $params
     * @return int[] user id => count
     */
    protected function get_attempt_counts(string $usersql, array $params): array {
        global $DB;
        $sql = "SELECT vga.userid, COUNT(vga.id)
                  FROM {vocab_game_attempts} vga
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                 WHERE vgi.vocabid = :countvocabid AND vga.userid IN ($usersql)
              GROUP BY vga.userid";
        return $DB->get_records_sql_menu($sql, $params + ['countvocabid' => $this->activity->id]);
    }

    /**
     * Get when each student last played a game, or marked a word.
     *
     * @param string $usersql
     * @param array $params
     * @return int[] user id => time
     */
    protected function get_last_activity(string $usersql, array $params): array {
        global $DB;
        $params['lastvocabid'] = $this->activity->id;
        $sql = "SELECT vga.userid, MAX(vga.timemodified)
                  FROM {vocab_game_attempts} vga
                  JOIN {vocab_game_instances} vgi ON vgi.id = vga.gameinstanceid
                 WHERE vgi.vocabid = :lastvocabid AND vga.userid IN ($usersql)
              GROUP BY vga.userid";
        $times = $DB->get_records_sql_menu($sql, $params);
        $sql = "SELECT vwm.userid, MAX(vwm.timemodified)
                  FROM {vocab_word_marks} vwm
                  JOIN {vocab_word_instances} vwi ON vwi.id = vwm.wordinstanceid
                 WHERE vwi.vocabid = :lastvocabid AND vwm.userid IN ($usersql)
              GROUP BY vwm.userid";
        foreach ($DB->get_records_sql_menu($sql, $params) as $userid => $time) {
            $times[$userid] = max($times[$userid] ?? 0, $time);
        }
        return array_map('intval', $times);
    }

    /*////////////////////////////////////////
    // Tables.
    ////////////////////////////////////////*/

    /**
     * Sort rows, choose a page of them, and format them.
     *
     * @param string[] $columns name => heading. The first column is the row's heading.
     * @param array $rows with the value of each column, to sort by. Null values are always last.
     * @param moodle_url $url
     * @param callable $format gets a row, and returns the HTML of each column.
     * @param string $empty what to show if there are no rows.
     * @param string[] $unsortable the names of columns that rows cannot be sorted by.
     * @param int $pagesize
     * @return array a section for templates/report.mustache.
     */
    protected function export_table(
        array $columns,
        array $rows,
        moodle_url $url,
        callable $format,
        string $empty,
        array $unsortable = [],
        int $pagesize = self::PAGE_SIZE
    ): array {
        global $OUTPUT;
        $names = array_keys($columns);
        $firstname = current(array_diff($names, ['select'])); // The heading of each row.
        $sort = in_array($this->sort, array_diff($names, $unsortable), true) ? $this->sort : '';
        $sortable = (bool) array_diff($names, $unsortable);
        if ($sort !== '') {
            $rows = $this->sort_rows($rows, $sort);
            $url = new moodle_url($url, ['sort' => $sort, 'desc' => (int) $this->desc]);
        }
        $total = count($rows);
        $pagesize = max(1, $pagesize);
        $page = min($this->page, (int) floor(max(0, $total - 1) / $pagesize));
        $headings = [];
        foreach ($columns as $name => $heading) {
            $sorted = ($name === $sort);
            $canbesorted = $sortable && $total > 1 && !in_array($name, $unsortable, true);
            $headings[] = [
                'heading' => $heading,
                'url' => $canbesorted
                    ? (new moodle_url($url, ['sort' => $name, 'desc' => (int) ($sorted && !$this->desc)]))->out(false) : '',
                'sorted' => $sorted,
                'desc' => $sorted && $this->desc,
            ];
        }
        $exported = [];
        foreach (array_slice($rows, $page * $pagesize, $pagesize) as $row) {
            $cells = $format($row);
            $exported[] = [
                'cells' => array_map(fn($name) => ['html' => (string) $cells[$name], 'first' => ($name === $firstname)], $names),
            ];
        }
        return [
            'table' => $total ? ['columns' => $headings, 'rows' => $exported] : null,
            'empty' => $total ? '' : $empty,
            'paging' => ($total > $pagesize) ? $OUTPUT->paging_bar($total, $page, $pagesize, $url) : '',
        ];
    }

    /**
     * Sort rows by a column. Students and words are sorted by name.
     *
     * @param array $rows
     * @param string $sort the column.
     * @return array
     */
    protected function sort_rows(array $rows, string $sort): array {
        $known = array_values(array_filter($rows, fn($row) => $row[$sort] !== null));
        $unknown = array_filter($rows, fn($row) => $row[$sort] === null);
        if ($sort === 'student') {
            // They are in order already (see get_students()).
            return $this->desc ? array_reverse($known) : $known;
        }
        $values = array_map(fn($row) => ($row[$sort] instanceof \stdClass) ? $row[$sort]->word : $row[$sort], $known);
        \core_collator::asort($values, is_string(reset($values)) ? \core_collator::SORT_STRING : \core_collator::SORT_NUMERIC);
        $keys = array_keys($values);
        $sorted = array_map(fn($key) => $known[$key], $this->desc ? array_reverse($keys) : $keys);
        return array_merge($sorted, array_values($unknown));
    }

    /**
     * Get a column for each stage.
     *
     * @return string[] name => heading.
     */
    protected function stage_columns(): array {
        $columns = [];
        foreach (array_keys($this->progress->get_stages()) as $stage) {
            $columns['stage' . $stage] = progress::get_stage_name($stage);
        }
        return $columns;
    }

    /**
     * Get the columns for the statistics about scores.
     *
     * @return string[] name => heading.
     */
    protected function score_columns(): array {
        return [
            'scores' => $this->str('reportscores'),
            'successrate' => $this->str('reportsuccessrate'),
            'last' => $this->str('reportlastactivity'),
        ];
    }

    /**
     * Get the values of the columns for the statistics about scores.
     *
     * @param \stdClass|null $statistics from progress::get_score_statistics(), if there are any scores.
     * @return array
     */
    protected function score_cells(?\stdClass $statistics): array {
        return [
            'scores' => $statistics->scores ?? 0,
            'successrate' => $statistics->successrate ?? null,
            'last' => $statistics->timelast ?? null,
        ];
    }

    /**
     * Format the columns for stages and scores.
     *
     * @param array $row with "records": stage => record from vocab_word_stages.
     * @param \stdClass[] $stages from progress::get_stages().
     * @return array
     */
    protected function format_progress_row(array $row, array $stages): array {
        foreach ($stages as $stage => $settings) {
            $record = $row['records'][$stage] ?? null;
            $needed = max((int) $settings->passcount, (int) $settings->completecount);
            $count = html_writer::span(min($needed, (int) ($record->successes ?? 0)) . " / $needed", 'ms-2 ml-2');
            // Keep the mark and the numbers on one line.
            $row['stage' . $stage] = html_writer::span($this->renderer->stage_mark($stage, $record) . $count, 'text-nowrap');
        }
        $row['successrate'] = $this->percent($row['successrate']);
        $row['last'] = $this->time($row['last']);
        return $row;
    }

    /*////////////////////////////////////////
    // Formatting.
    ////////////////////////////////////////*/

    /**
     * Get what the reports about the class share: the tabs and the menu of groups.
     *
     * @param string $current "students", "words" or "previews".
     * @param moodle_url $url
     * @return array
     */
    protected function export_class_report(string $current, moodle_url $url): array {
        $tabs = [];
        foreach (['students' => [], 'words' => ['tab' => 'words'], 'previews' => ['tab' => 'previews']] as $name => $params) {
            $tabs[] = [
                'name' => $this->str('report' . $name),
                'url' => $this->get_url($params)->out(false),
                'current' => ($name === $current),
            ];
        }
        return [
            'title' => $this->str('reports'),
            'tabs' => $tabs,
            'groupmenu' => groups_print_activity_menu($this->activity->cm, $url, true),
        ];
    }

    /**
     * Get the URL of a report.
     *
     * @param array $params
     * @return moodle_url
     */
    public function get_url(array $params = []): moodle_url {
        return new moodle_url('/mod/vocab/report.php', ['id' => $this->activity->cm->id] + $params);
    }

    /**
     * Get the link to the report that has a user: about the students, or the teachers' previews.
     *
     * @param int $userid
     * @return moodle_url[] name => URL.
     */
    protected function get_class_link(int $userid): array {
        return $this->progress->is_previewer($userid)
            ? [$this->str('reportpreviews') => $this->get_url(['tab' => 'previews'])]
            : [$this->str('reportstudents') => $this->get_url()];
    }

    /**
     * Get the links to the reports above this one.
     *
     * @param moodle_url[] $parents name => URL.
     * @param string $current the name of this report.
     * @return array
     */
    protected function breadcrumbs(array $parents, string $current): array {
        $breadcrumbs = [];
        foreach ($parents as $name => $url) {
            $breadcrumbs[] = ['name' => $name, 'url' => $url->out(false)];
        }
        $breadcrumbs[] = ['name' => $current, 'url' => ''];
        return $breadcrumbs;
    }

    /**
     * Get a student's picture and name, with a link to their report.
     *
     * @param \stdClass $user
     * @return string HTML
     */
    protected function student_cell(\stdClass $user): string {
        global $OUTPUT;
        $options = ['courseid' => $this->activity->course->id, 'link' => false, 'alttext' => false];
        return $OUTPUT->user_picture($user, $options) .
            html_writer::link($this->get_url(['userid' => $user->id]), s(fullname($user)));
    }

    /**
     * Format a percentage.
     *
     * @param float|null $value
     * @return string
     */
    protected function percent(?float $value): string {
        return ($value === null) ? '-' : format_float($value, 0) . '%';
    }

    /**
     * Show the score of a finished attempt.
     *
     * @param \stdClass $attempt
     * @return string
     */
    protected function attempt_score(\stdClass $attempt): string {
        return ($attempt->score === null) ? $this->str('reportwaiting') : $this->percent((float) $attempt->score);
    }

    /**
     * Show the score that a word had before a teacher changed it.
     *
     * @param \stdClass $change from vocab_score_changes.
     * @return string
     */
    protected function old_score(\stdClass $change): string {
        return ($change->oldscore === null) ? $this->str('reportwaiting') : $this->percent((float) $change->oldscore);
    }

    /**
     * Format a time.
     *
     * @param int|null $time
     * @return string
     */
    protected function time(?int $time): string {
        return $time ? userdate($time, get_string('strftimedatetimeshort', 'langconfig')) : $this->str('reportnever');
    }

    /**
     * Format how long a finished attempt took.
     *
     * @param \stdClass $attempt
     * @return string
     */
    protected function duration(\stdClass $attempt): string {
        return format_time(max(1, $attempt->timecompleted - $attempt->timestarted));
    }

    /**
     * Say which scores are successes.
     *
     * @return string
     */
    protected function success_note(): string {
        return $this->str('reportsuccessnote', format_float($this->progress->get_success_score(), 0));
    }

    /**
     * Get one of the activity's strings.
     *
     * @param string $name
     * @param mixed $a
     * @return string
     */
    protected function str(string $name, $a = null): string {
        return get_string($name, 'mod_vocab', $a);
    }
}
