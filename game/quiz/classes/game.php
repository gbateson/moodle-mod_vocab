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

namespace vocabgame_quiz;

use mod_vocab\mobile_support;
use mod_vocab\opening;
use mod_vocab\progress;
use mod_vocab\question_banks;

/**
 * A quiz of questions about the words, from the question bank.
 *
 * Each word gets one question, chosen at random from the questions about it
 * (see progress::link_questions()), in the chosen category. The score for the
 * question is the score for its word.
 *
 * @package    vocabgame_quiz
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\gamebase {
    /** How long an answer that is waiting to be marked stops its word from being chosen again, in seconds. */
    const WAITING_TIME = DAYSECS;

    /** The most questions in an attempt. */
    const MAX_WORD_COUNT = 20;

    /**
     * The types of question that work in the Moodle app's frame, which has no session. Other types may need one, e.g. to
     * upload files, so they must be tried in the app before they are added here. See also get_app_qtypes().
     */
    const APP_QTYPES = [
        'ddwtos', 'gapselect', 'match', 'multianswer', 'multichoice', 'numerical', 'shortanswer', 'truefalse',
    ];

    /** @var array question categories that have been fetched: id => record, or null if missing. */
    protected $categories = [];

    /** @var \context[]|null the contexts of the course's questions, see get_question_contexts(). */
    protected $questioncontexts = null;

    /**
     * Get the types of question that work in the Moodle app on this site: also SpeakUp, if it is installed and can be used.
     *
     * @return string[]
     */
    public static function get_app_qtypes(): array {
        return array_merge(self::APP_QTYPES, self::has_speakup_in_app() ? ['speakup'] : []);
    }

    /**
     * Do SpeakUp questions work in the app's frame? They use the app's token to save recordings.
     *
     * @return bool
     */
    protected static function has_speakup_in_app(): bool {
        return method_exists('\\qtype_speakup\\mobile_support', 'works_in_frames')
            && \qtype_speakup\mobile_support::works_in_frames();
    }

    /**
     * Questions can recognize, recall or produce words.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_RECOGNIZE, progress::STAGE_RECALL, progress::STAGE_PRODUCE];
    }

    /**
     * Add the question category and the number of questions to the activity's settings.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();
        $name = $prefix . 'categoryid';
        $mform->addElement('select', $name, get_string('category', $plugin), self::get_category_menu($context));
        $mform->addHelpButton($name, 'category', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 0);

        self::add_material_settings($mform, $prefix, $context);

        $name = $prefix . 'wordcount';
        $counts = array_combine(range(1, self::MAX_WORD_COUNT), range(1, self::MAX_WORD_COUNT));
        $mform->addElement('select', $name, get_string('wordcount', $plugin), $counts);
        $mform->addHelpButton($name, 'wordcount', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);
    }

    /**
     * Add the settings for making missing questions: the prompt, question type,
     * level and number of questions for each word.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    protected static function add_material_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        global $USER;
        if (!self::has_question_bank_tool()) {
            return;
        }
        $plugin = static::get_component();
        $prompts = \mod_vocab\aibridge::get_prompt_menu($context, (int) $USER->id);
        $name = $prefix . 'materialprompt';
        $mform->addElement('select', $name, get_string('materialprompt', $plugin), $prompts);
        $mform->addHelpButton($name, 'materialprompt', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::get_default_promptid());

        $name = $prefix . 'materialqtype';
        $qtypes = \vocabtool_questionbank\form::get_question_types();
        $mform->addElement('select', $name, get_string('materialqtype', $plugin), $qtypes);
        $mform->setType($name, PARAM_ALPHANUMEXT);
        $mform->setDefault($name, 'multichoice');

        $name = $prefix . 'materiallevel';
        $levels = \vocabtool_questionbank\form::get_question_levels();
        $mform->addElement('select', $name, get_string('materiallevel', $plugin), $levels);
        $mform->setType($name, PARAM_ALPHANUMEXT);
        $mform->setDefault($name, 'A2');

        $name = $prefix . 'materialcount';
        $counts = array_combine(range(1, 5), range(1, 5));
        $mform->addElement('select', $name, get_string('materialcount', $plugin), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 2);
    }

    /**
     * Is the question bank tool, which makes questions with AI, installed?
     *
     * @return bool
     */
    public static function has_question_bank_tool(): bool {
        return class_exists('\\vocabtool_questionbank\\tool') && class_exists('\\tool_aibridge\\library\\template');
    }

    /**
     * Get the default prompt for making questions: the AI bridge's own prompt.
     *
     * @return int the template id, or 0.
     */
    public static function get_default_promptid(): int {
        $template = \tool_aibridge\library\template::find('tool_aibridge:generate-questions');
        return $template ? $template->get_id() : 0;
    }

    /**
     * Get the settings from the activity's settings form.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        return [
            'materialprompt' => (int) ($data->{$prefix . 'materialprompt'} ?? 0),
            'materialqtype' => (string) ($data->{$prefix . 'materialqtype'} ?? 'multichoice'),
            'materiallevel' => (string) ($data->{$prefix . 'materiallevel'} ?? 'A2'),
            'materialcount' => max(1, min(5, (int) ($data->{$prefix . 'materialcount'} ?? 2))),
            'categoryid' => (int) ($data->{$prefix . 'categoryid'} ?? 0),
            'wordcount' => max(1, min(self::MAX_WORD_COUNT, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT))),
        ];
    }

    /**
     * Get the question categories of the course, for a menu, indented by depth:
     * the course's categories (Moodle 4.x), or its question banks' categories (Moodle 5.x).
     *
     * @param \context $context the course or activity.
     * @return string[] category id => name, with 0 for any category in the course.
     */
    public static function get_category_menu(\context $context): array {
        $menu = [0 => get_string('anycategory', static::get_component())];
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext) {
            return $menu;
        }
        return $menu + question_banks::get_category_menu((int) $coursecontext->instanceid);
    }

    /**
     * Get the contexts of the questions that "any category" means: the course
     * (Moodle 4.x), or its question banks (Moodle 5.x).
     *
     * @return \context[] context id => context.
     */
    protected function get_question_contexts(): array {
        if ($this->questioncontexts === null) {
            $this->questioncontexts = question_banks::get_contexts((int) $this->cm->course);
        }
        return $this->questioncontexts;
    }

    /**
     * Get the question category that the teacher chose.
     *
     * @return \stdClass|null the category (id, name, parent, contextid), or null for any
     *     category in the course, or if the chosen category no longer exists.
     */
    public function get_category(): ?\stdClass {
        global $DB;
        $categoryid = (int) $this->get_config('categoryid', 0);
        if (!$categoryid) {
            return null;
        }
        if (!array_key_exists($categoryid, $this->categories)) {
            $this->categories[$categoryid] = $DB->get_record(
                'question_categories',
                ['id' => $categoryid],
                'id, name, parent, contextid'
            ) ?: null;
        }
        return $this->categories[$categoryid];
    }

    /**
     * Has the question category that the teacher chose been deleted?
     *
     * @return bool
     */
    public function is_category_missing(): bool {
        return $this->get_config('categoryid', 0) && !$this->get_category();
    }

    /**
     * Get the ids of the question categories from which questions are used.
     * If the chosen category no longer exists, questions from any category
     * in the course are used, so that students can still play.
     *
     * @return int[]|null category ids, or null for any category in the course.
     */
    protected function get_category_ids(): ?array {
        global $CFG;
        if (!$category = $this->get_category()) {
            return null;
        }
        $categoryid = (int) $category->id;
        require_once($CFG->libdir . '/questionlib.php');
        // Moodle 4.x returns an array; earlier versions return a list separated by commas.
        $list = question_categorylist($categoryid);
        return array_map('intval', is_array($list) ? $list : explode(',', $list));
    }

    /**
     * Get the questions about some words that can be used, i.e. questions that
     * exist, are ready (not hidden), and are in the right category.
     *
     * @param int[] $wordinstanceids
     * @param bool $apponly only the questions that work in the Moodle app. This is always so when the quiz is in the app.
     * @return array word instance id => question ids.
     */
    public function get_questions(array $wordinstanceids, bool $apponly = false): array {
        global $DB;
        if (empty($wordinstanceids)) {
            return [];
        }
        [$wordsql, $params] = $DB->get_in_or_equal($wordinstanceids, SQL_PARAMS_NAMED, 'wi');
        if (progress::has_question_versions()) {
            // Moodle 4.0 and later: words are linked to questions' bank entries, and the
            // latest version that is ready is used, as for Moodle's random questions.
            $from = "JOIN {question_bank_entries} qbe ON qbe.id = vwq.questionbankentryid
                     JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                     JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                     JOIN {question} q ON q.id = qv.questionid";
            $where = "qv.status = :ready
                      AND qv.version = (SELECT MAX(v.version)
                                          FROM {question_versions} v
                                         WHERE v.questionbankentryid = qbe.id AND v.status = :readyv)";
            $params['ready'] = 'ready';
            $params['readyv'] = 'ready';
        } else {
            $from = "JOIN {question} q ON q.id = vwq.questionid
                     JOIN {question_categories} qc ON qc.id = q.category";
            $where = 'q.hidden = 0';
        }
        if (($categoryids = $this->get_category_ids()) !== null) {
            [$catsql, $catparams] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED, 'cat');
            $where .= " AND qc.id $catsql";
        } else {
            // Any category: the course's (Moodle 4.x), or its question banks' (Moodle 5.x).
            if (!$contextids = array_keys($this->get_question_contexts())) {
                return [];
            }
            [$catsql, $catparams] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'ctx');
            $where .= " AND qc.contextid $catsql";
        }
        $params += $catparams;
        if ($apponly || $this->inapp) {
            [$typesql, $typeparams] = $DB->get_in_or_equal(self::get_app_qtypes(), SQL_PARAMS_NAMED, 'qtype');
            $where .= " AND q.qtype $typesql";
            $params += $typeparams;
        }
        $sql = "SELECT vwq.id, vwi.id AS wordinstanceid, q.id AS questionid
                  FROM {vocab_word_instances} vwi
                  JOIN {vocab_word_questions} vwq ON vwq.wordid = vwi.wordid
                  $from
                 WHERE vwi.id $wordsql AND $where";
        $questions = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $questions[$record->wordinstanceid][] = (int) $record->questionid;
        }
        return $questions;
    }

    /**
     * How many questions that are ready (not hidden) are in some question categories?
     *
     * @param int[] $categoryids
     * @return int
     */
    protected static function count_questions(array $categoryids): int {
        global $DB;
        if (empty($categoryids)) {
            return 0;
        }
        [$catsql, $params] = $DB->get_in_or_equal($categoryids);
        if ($DB->get_manager()->table_exists('question_versions')) {
            $sql = "SELECT COUNT(DISTINCT qbe.id)
                      FROM {question_bank_entries} qbe
                      JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                     WHERE qbe.questioncategoryid $catsql AND qv.status = ?";
            $params[] = 'ready';
        } else {
            $sql = "SELECT COUNT(1) FROM {question} WHERE category $catsql AND hidden = 0 AND parent = 0";
        }
        return (int) $DB->count_records_sql($sql, $params);
    }

    /**
     * Get the problems with the quiz's question category, for teachers:
     * the category has been deleted, it has no questions, or none of its
     * questions are about the words in the activity.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $plugin = static::get_component();
        if ($this->is_category_missing()) {
            return [get_string('problemcategorymissing', $plugin)];
        }
        if (!$category = $this->get_category()) {
            return []; // Any category: words without questions are shown as "missing".
        }
        $name = format_string($category->name, true, ['context' => $this->context]);
        if (!self::count_questions($this->get_category_ids())) {
            return [get_string('problemcategoryempty', $plugin, $name)];
        }
        $words = array_keys($this->get_progress()->get_words());
        if ($words && !$this->get_questions($words)) {
            return [get_string('problemcategorynowords', $plugin, $name)];
        }
        return [];
    }

    /**
     * The quiz uses questions from the question bank.
     *
     * @return bool
     */
    public static function uses_questions(): bool {
        return true;
    }

    /**
     * If the quiz's category has been deleted, use its parent instead, which now
     * contains its subcategories, or any category if the parent is a top category.
     *
     * @param \stdClass $category the deleted category: id, name, parent.
     * @return string|null a message for teachers, or null if the quiz is not affected.
     */
    public function question_category_deleted(\stdClass $category): ?string {
        global $DB;
        if ((int) $this->get_config('categoryid', 0) !== (int) $category->id) {
            return null;
        }
        $parent = false;
        if (!empty($category->parent)) {
            $parent = $DB->get_record('question_categories', ['id' => $category->parent], 'id, name, parent');
        }
        if ($parent && empty($parent->parent)) {
            $parent = false; // A top category: use any category instead.
        }
        $this->save_config(['categoryid' => ($parent ? (int) $parent->id : 0)]);
        $this->categories = [];
        $plugin = static::get_component();
        $options = ['context' => $this->context];
        return get_string('notifycategorydeleted', $plugin, (object) [
            'game' => $this->get_label(),
            'category' => format_string($category->name ?? '', true, $options),
            'newcategory' => ($parent ? format_string($parent->name, true, $options) : get_string('anycategory', $plugin)),
        ]);
    }

    /**
     * If a question that the quiz used has been deleted, tell teachers when
     * the quiz has no questions left.
     *
     * @param \stdClass $question the deleted question: id, category, contextid.
     * @return string|null a message for teachers, or null if the quiz is not affected.
     */
    public function question_deleted(\stdClass $question): ?string {
        $categoryids = $this->get_category_ids();
        if ($categoryids === null) {
            if (!array_key_exists((int) $question->contextid, $this->get_question_contexts())) {
                return null;
            }
        } else if (!in_array((int) $question->category, $categoryids)) {
            return null;
        }
        $words = array_keys($this->get_progress()->get_words());
        if (empty($words) || $this->get_ready_words($words)) {
            return null;
        }
        return get_string('notifynoquestions', static::get_component(), $this->get_label());
    }

    /**
     * After a question bank (Moodle 5.x) has been deleted, if the quiz's category
     * no longer exists, use any category instead.
     *
     * @return string|null a message for teachers, or null if the quiz is not affected.
     */
    public function question_bank_deleted(): ?string {
        if (!$this->is_category_missing()) {
            return null;
        }
        $this->save_config(['categoryid' => 0]);
        $this->categories = [];
        return get_string('notifycategorymissing', static::get_component(), $this->get_label());
    }

    /**
     * Words are ready if they have at least one question.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        return array_keys($this->get_questions($wordinstanceids));
    }

    /**
     * Questions can be made with the question bank tool, if the AI bridge is turned on.
     *
     * @return bool
     */
    public function can_make_materials(): bool {
        return self::has_question_bank_tool() && \mod_vocab\aibridge::is_enabled();
    }

    /**
     * Get the words for which the question bank tool is making questions.
     *
     * @param int[] $wordinstanceids
     * @return int[] word instance ids.
     */
    public function get_pending_words(array $wordinstanceids): array {
        if (!self::has_question_bank_tool()) {
            return [];
        }
        $pending = array_flip(\vocabtool_questionbank\tool::get_pending_wordids((int) $this->vocab->id));
        $words = $this->get_progress()->get_words();
        return array_values(array_filter($wordinstanceids, function ($id) use ($pending, $words) {
            return isset($words[$id]) && isset($pending[$words[$id]->wordid]);
        }));
    }

    /**
     * Make questions about some words, in the background, with the question bank
     * tool, as the quiz's settings say. The questions are put in the quiz's
     * category, or the course's default category, in subcategories for the
     * activity and word, as the question bank tool does by default.
     *
     * @param int[] $wordinstanceids
     * @param int $userid
     * @return int how many words' questions are being made.
     */
    public function make_materials(array $wordinstanceids, int $userid): int {
        global $CFG;
        if (!$this->can_make_materials()) {
            return 0;
        }
        require_once($CFG->libdir . '/questionlib.php');
        $form = '\\vocabtool_questionbank\\form';
        $category = $this->get_category();
        if ($category) {
            $categoryid = (int) $category->id;
        } else {
            // Any category, or the chosen category has been deleted.
            $categoryid = (int) question_banks::get_default_category(get_course($this->cm->course))->id;
        }
        $promptid = (int) $this->get_config('materialprompt', 0) ?: self::get_default_promptid();
        $words = $this->get_progress()->get_words();
        $count = 0;
        foreach ($wordinstanceids as $id) {
            if (!isset($words[$id])) {
                continue;
            }
            $taskid = \vocabtool_questionbank\tool::queue_task([
                'userid' => $userid,
                'vocabid' => $this->vocab->id,
                'wordid' => $words[$id]->wordid,
                'qtype' => (string) $this->get_config('materialqtype', 'multichoice'),
                'qlevel' => (string) $this->get_config('materiallevel', 'A2'),
                'qcount' => (int) $this->get_config('materialcount', 2),
                'qformat' => '',
                'maxtries' => 3,
                'parentcatid' => $categoryid,
                'subcattype' => $form::SUBCAT_ACTIVITYNAME | $form::SUBCAT_WORD | $form::SUBCAT_QUESTIONTYPE
                    | $form::SUBCAT_VOCABLEVEL,
                'subcatname' => '',
                'tagtypes' => $form::QTAG_AI | $form::QTAG_WORD | $form::QTAG_QUESTIONTYPE | $form::QTAG_VOCABLEVEL
                    | $form::QTAG_MEDIATYPE,
                'tagnames' => '',
                'textid' => \mod_vocab\aibridge::AUTOMATIC,
                'promptid' => $promptid,
                'formatid' => 0,
                'imageid' => \mod_vocab\aibridge::AUTOMATIC,
                'audioid' => \mod_vocab\aibridge::AUTOMATIC,
                'videoid' => 0,
                'review' => 0,
                'aireview' => 1,
            ]);
            if ($taskid) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * The quiz can be played in the Moodle app, with the types of question that work there.
     *
     * @return bool
     */
    public static function supports_app(): bool {
        return true;
    }

    /**
     * The quiz opens in the app if it can continue the student's unfinished attempt, which may have been started on the
     * website, or if it has questions that work there about the student's words.
     *
     * @param int $userid
     * @return bool
     */
    public function can_open_in_app(int $userid): bool {
        if ($attempt = progress::get_unfinished_attempt((int) $this->instance->id, $userid)) {
            return self::works_in_app($attempt);
        }
        $words = array_keys($this->get_progress()->get_available_words($userid, $this->instance->stage));
        return (bool) $this->get_questions(array_diff($words, $this->get_waiting_words($userid)), true);
    }

    /**
     * Do all the questions of an attempt work in the Moodle app?
     *
     * @param \stdClass $attempt
     * @return bool
     */
    protected static function works_in_app(\stdClass $attempt): bool {
        global $DB;
        [$typesql, $params] = $DB->get_in_or_equal(self::get_app_qtypes(), SQL_PARAMS_QM, '', false);
        $sql = "SELECT 1
                  FROM {question_attempts} qa
                  JOIN {question} q ON q.id = qa.questionid
                 WHERE q.qtype $typesql AND qa.questionusageid = ?";
        return !$DB->record_exists_sql($sql, array_merge($params, [$attempt->uniqueid]));
    }

    /**
     * Students can see their results after the games close.
     *
     * @param int $userid
     * @return string
     */
    public function get_page_action(int $userid): string {
        return optional_param('review', 0, PARAM_INT) ? opening::VIEW : opening::PLAY;
    }

    /**
     * Get the page that the student wants: the questions of their unfinished attempt, or of a new one, or the results of a
     * finished one, if the page has the parameter "review", with its id.
     *
     * @param int $userid
     * @return string[] [HTML, the reason why the quiz cannot be played now, or ""]
     */
    public function render_game(int $userid): array {
        global $DB;
        $plugin = static::get_component();
        if ($reviewid = optional_param('review', 0, PARAM_INT)) {
            $params = ['id' => $reviewid, 'gameinstanceid' => $this->instance->id, 'userid' => $userid];
            $attempt = $DB->get_record('vocab_game_attempts', $params + ['status' => progress::ATTEMPT_FINISHED], '*', MUST_EXIST);
            return [$this->prepare_for_app($this->render_results($attempt), $userid), ''];
        }
        $attempt = progress::get_unfinished_attempt((int) $this->instance->id, $userid);
        if (!$attempt) {
            [$playable, $reason] = $this->get_progress()->get_game_state($this, $userid);
            $attempt = $playable ? $this->start_attempt($userid) : null;
            if (!$attempt) {
                return ['', $reason ? get_string('game' . $reason, 'mod_vocab') : get_string('noquestionsforwords', $plugin)];
            }
        } else if ($this->inapp && !self::works_in_app($attempt)) {
            return ['', get_string('mobilecontinueonsite', $plugin)];
        }
        return [$this->prepare_for_app($this->render_questions($attempt), $userid), ''];
    }

    /**
     * In the app, let the files of the questions load, and tell SpeakUp to use the app's token.
     *
     * @param string $html
     * @param int $userid
     * @return string
     */
    protected function prepare_for_app(string $html, int $userid): string {
        if (!$this->inapp) {
            return $html;
        }
        $html = mobile_support::add_file_keys($html, $userid);
        return self::has_speakup_in_app() ? \qtype_speakup\mobile_support::get_frame_html($userid) . $html : $html;
    }

    /**
     * Show the questions of an unfinished attempt, in a form. On the website, the form is sent to play.php. In the app, its
     * answers are sent by vocabgame_quiz/app.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    protected function render_questions(\stdClass $attempt): string {
        global $CFG, $PAGE;
        require_once($CFG->libdir . '/questionlib.php');
        $plugin = static::get_component();
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $options = new \question_display_options();
        $options->marks = \question_display_options::HIDDEN;
        $options->feedback = \question_display_options::HIDDEN;
        $options->generalfeedback = \question_display_options::HIDDEN;
        $options->rightanswer = \question_display_options::HIDDEN;
        $options->correctness = \question_display_options::HIDDEN;
        $options->flags = \question_display_options::HIDDEN;

        \question_engine::initialise_js();
        $head = '';
        $html = '';
        $number = 1;
        foreach ($quba->get_slots() as $slot) {
            $head .= $quba->render_question_head_html($slot);
            $html .= $quba->render_question($slot, $options, $number++);
        }

        // In the app, these are not submit buttons: the Enter key of a phone's keyboard would press the first one.
        $type = $this->inapp ? 'button' : 'submit';
        $finish = ['type' => $type, 'name' => 'finish', 'value' => get_string('finish', $plugin)];
        $save = ['type' => $type, 'name' => 'save', 'value' => get_string('saveandleave', $plugin)];
        $html .= \html_writer::div(
            \html_writer::empty_tag('input', $finish + ['class' => 'btn btn-primary me-2 mr-2'])
                . \html_writer::empty_tag('input', $save + ['class' => 'btn btn-secondary']),
            'd-flex flex-wrap gap-2 my-3'
        );
        $form = ['id' => 'responseform', 'class' => 'vocabgame-quiz'];
        if ($this->inapp) {
            $html .= \html_writer::div('', '', ['data-region' => 'status', 'role' => 'status']);
            $form += ['onsubmit' => 'return false;', 'data-attemptid' => $attempt->id];
            $form['data-resulturl'] = $this->get_results_url($attempt)->out(false);
            $PAGE->requires->js_call_amd("$plugin/app", 'init', [$form['id']]);
        } else {
            $form += ['method' => 'post', 'action' => $this->get_url()->out(false), 'enctype' => 'multipart/form-data'];
            $html .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            $slots = implode(',', $quba->get_slots());
            $html .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'slots', 'value' => $slots]);
        }
        return $head . \html_writer::tag('form', $html, $form);
    }

    /**
     * Get the address of the results of an attempt.
     *
     * @param \stdClass $attempt
     * @return \moodle_url
     */
    protected function get_results_url(\stdClass $attempt): \moodle_url {
        return new \moodle_url($this->get_url(), ['review' => $attempt->id]);
    }

    /**
     * Show the results of a finished attempt: the score of each word, and the questions.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    protected function render_results(\stdClass $attempt): string {
        global $DB, $OUTPUT, $PAGE;
        $plugin = static::get_component();
        if ($this->inapp) {
            $PAGE->requires->js_call_amd("$plugin/app", 'initResults', [$this->get_results_url($attempt)->out(false)]);
        }
        $words = $this->get_progress()->get_words(true);
        $table = new \html_table();
        $table->head = [get_string('resultsword', $plugin), get_string('resultsscore', $plugin)];
        $table->attributes['class'] = 'generaltable w-auto';
        $sql = "SELECT vwu.wordinstanceid, vwa.score
                  FROM {vocab_word_usages} vwu
                  JOIN {vocab_word_attempts} vwa ON vwa.wordusageid = vwu.id
                 WHERE vwu.gameattemptid = ?";
        $waiting = false;
        foreach ($DB->get_records_sql_menu($sql, [$attempt->id]) as $wordinstanceid => $score) {
            $waiting = $waiting || ($score === null);
            $score = ($score === null) ? get_string('reportwaiting', 'mod_vocab') : format_float($score, 0) . '%';
            $table->data[] = [s($words[$wordinstanceid]->word ?? ''), $score];
        }
        $note = $waiting ? \html_writer::tag('p', get_string('waitingnote', $plugin)) : '';
        return $OUTPUT->heading(get_string('results', $plugin), 3)
            . \html_writer::table($table)
            . $note
            . $this->render_attempt($attempt);
    }

    /**
     * Save the answers that the app sent, and optionally finish the attempt.
     *
     * The app saves the same page more than once, and a reply may be lost when the phone has no connection. So the questions'
     * sequence checks, which stop an old page from being sent again, are not used: the latest answers are saved.
     *
     * @param \stdClass $attempt
     * @param array $answers field name => value.
     * @param bool $finish
     */
    public function save_app_answers(\stdClass $attempt, array $answers, bool $finish): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        unset($answers['slots']);
        foreach ($quba->get_slots() as $slot) {
            $qa = $quba->get_question_attempt($slot);
            $answers[$qa->get_control_field_name('sequencecheck')] = $qa->get_sequence_check_count();
        }
        $this->process_attempt($attempt, $finish, $answers);
    }

    /**
     * Start an attempt: choose the words, and a question about each one.
     *
     * @param int $userid
     * @return \stdClass|null the attempt, or null if there are no words with questions.
     */
    public function start_attempt(int $userid): ?\stdClass {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $progress = $this->get_progress();
        $available = array_keys($progress->get_available_words($userid, $this->instance->stage));
        $questions = $this->get_questions(array_diff($available, $this->get_waiting_words($userid)));
        $words = $progress->choose_words($userid, $this->instance->stage, $this->get_word_count(), array_keys($questions));
        if (empty($words)) {
            return null;
        }
        $quba = \question_engine::make_questions_usage_by_activity('mod_vocab', $this->context);
        $quba->set_preferred_behaviour('deferredfeedback');
        $slots = [];
        foreach ($words as $wordinstanceid) {
            $ids = $questions[$wordinstanceid];
            $question = \question_bank::load_question($ids[array_rand($ids)]);
            $slots[$quba->add_question($question, 1)] = $wordinstanceid;
        }
        $quba->start_all_questions();
        \question_engine::save_questions_usage_by_activity($quba);
        return $progress->start_attempt($this->instance, $userid, $words, $quba->get_id(), ['slots' => $slots]);
    }

    /**
     * Get the word of each question (slot) in an attempt.
     *
     * @param \stdClass $attempt
     * @return int[] slot => word instance id.
     */
    public static function get_slots(\stdClass $attempt): array {
        $data = json_decode((string) $attempt->data, true);
        return is_array($data) && isset($data['slots']) ? array_map('intval', $data['slots']) : [];
    }

    /**
     * Show the questions of a finished attempt, with the student's answers, marks and feedback.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    public function render_attempt(\stdClass $attempt): string {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        if (empty($attempt->uniqueid)) {
            return '';
        }
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $options = new \question_display_options();
        $options->readonly = true;
        $options->marks = \question_display_options::MARK_AND_MAX;
        $options->correctness = \question_display_options::VISIBLE;
        $options->feedback = \question_display_options::VISIBLE;
        $options->numpartscorrect = \question_display_options::VISIBLE;
        $options->generalfeedback = \question_display_options::VISIBLE;
        $options->rightanswer = \question_display_options::VISIBLE;
        $options->flags = \question_display_options::HIDDEN;

        \question_engine::initialise_js();
        $head = '';
        $questions = '';
        $number = 1;
        foreach ($quba->get_slots() as $slot) {
            $head .= $quba->render_question_head_html($slot);
            $questions .= $quba->render_question($slot, $options, $number++);
        }
        return $head . $questions;
    }

    /**
     * Save the student's answers, and optionally finish the attempt: mark the
     * questions, and give each word the score of its question.
     *
     * @param \stdClass $attempt
     * @param bool $finish
     * @param array|null $postdata the answers, or null to read them from the request.
     * @return array word instance id => score from 0 to 1, or null if it is waiting to be marked, if the attempt was finished.
     */
    public function process_attempt(\stdClass $attempt, bool $finish, ?array $postdata = null): array {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $time = time();
        $quba->process_all_actions($time, $postdata);
        if (!$finish) {
            \question_engine::save_questions_usage_by_activity($quba);
            return [];
        }
        $quba->finish_all_questions($time);
        \question_engine::save_questions_usage_by_activity($quba);

        $scores = self::get_word_scores($quba, $attempt);
        $this->get_progress()->finish_attempt($attempt, $scores, $time);
        if (method_exists('\\qtype_speakup\\ai_queue', 'queue_attempt')) {
            // Ask for the SpeakUp answers to be assessed in the background. Then question_marked() is called.
            \qtype_speakup\ai_queue::queue_attempt((int) $attempt->uniqueid, (int) $attempt->userid, (int) $this->context->id);
        }
        return $scores;
    }

    /**
     * Get the score of each word in a finished attempt: the score of its question, or the average, if it has more than one.
     *
     * @param \question_usage_by_activity $quba
     * @param \stdClass $attempt
     * @return array word instance id => score from 0 to 1, or null if a question is waiting to be marked.
     */
    protected static function get_word_scores(\question_usage_by_activity $quba, \stdClass $attempt): array {
        $totals = [];
        $waiting = [];
        foreach (self::get_slots($attempt) as $slot => $wordinstanceid) {
            $fraction = $quba->get_question_fraction($slot);
            // The second state means that there is a comment, but no mark yet. Questions without an answer get 0.
            $states = [\question_state::$needsgrading, \question_state::$manfinished];
            if ($fraction === null && in_array($quba->get_question_state($slot), $states, true)) {
                $waiting[$wordinstanceid] = null;
            }
            $totals[$wordinstanceid][] = (float) $fraction;
        }
        return $waiting + array_map(fn($fractions) => array_sum($fractions) / count($fractions), $totals);
    }

    /**
     * Get the words whose answers in this quiz are waiting to be marked. They are not chosen again for a day, so that
     * students do not answer the same question again before they know how they did. Teachers who preview the quiz can.
     *
     * @param int $userid
     * @return int[] word instance ids.
     */
    public function get_waiting_words(int $userid): array {
        global $DB;
        if ($this->get_progress()->can_preview($userid)) {
            return [];
        }
        $sql = "SELECT DISTINCT vwu.wordinstanceid
                  FROM {vocab_word_attempts} vwa
                  JOIN {vocab_word_usages} vwu ON vwu.id = vwa.wordusageid
                  JOIN {vocab_game_attempts} vga ON vga.id = vwu.gameattemptid
                 WHERE vga.gameinstanceid = ? AND vga.userid = ? AND vwa.score IS NULL AND vwa.timecreated > ?";
        return $DB->get_fieldset_sql($sql, [$this->instance->id, $userid, time() - self::WAITING_TIME]);
    }

    /**
     * A question has been marked later, so give its word a score.
     *
     * @param \stdClass $attempt
     */
    public function question_marked(\stdClass $attempt): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
        $this->get_progress()->add_late_scores($attempt, self::get_word_scores($quba, $attempt));
    }
}
