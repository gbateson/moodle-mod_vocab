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
 * Reports about what students have done, for teachers, and for students about themselves
 * (see \mod_vocab\report).
 *
 * @package    mod_vocab
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

require(__DIR__ . '/../../config.php');

$cmid = required_param('id', PARAM_INT); // The course module id.
$tab = optional_param('tab', '', PARAM_ALPHA); // The report about the class: students (the default), words or previews.
$wordinstanceid = optional_param('wordinstanceid', 0, PARAM_INT); // The report about a word.
$userid = optional_param('userid', 0, PARAM_INT); // The report about a student.
$instanceid = optional_param('instanceid', 0, PARAM_INT); // Show only the student's attempts at this game.
$attemptid = optional_param('attemptid', 0, PARAM_INT); // The report about an attempt.
$sort = optional_param('sort', '', PARAM_ALPHA);
$desc = optional_param('desc', 0, PARAM_BOOL);
$page = optional_param('page', 0, PARAM_INT);
// What a teacher changes: scores, delete, deleteselected, deletepreviews, complete or undo.
$action = optional_param('action', '', PARAM_ALPHA);

$vocab = \mod_vocab\activity::create();
$vocab->require_login();

$renderer = $PAGE->get_renderer('mod_vocab');
$renderer->attach_activity($vocab);
$report = new \mod_vocab\report($vocab, $renderer, $sort, (bool) $desc, $page);

// Which report is it, and may this user see it?
$attempt = null;
if ($attemptid) {
    $name = 'attempt';
    $params = ['attemptid' => $attemptid];
    $attempt = $report->get_attempt($attemptid);
    $userid = (int) $attempt->userid;
} else if ($userid || !$report->can_view_class()) {
    // Students come to their own report.
    $name = 'student';
    $userid = $userid ?: (int) $USER->id;
    $params = ['userid' => $userid] + ($instanceid ? ['instanceid' => $instanceid] : []);
} else if ($wordinstanceid) {
    $name = 'word';
    $params = ['wordinstanceid' => $wordinstanceid];
} else {
    $name = in_array($tab, ['words', 'previews'], true) ? $tab : 'students';
    $params = ($name === 'students') ? [] : ['tab' => $name];
}
$user = null;
if ($userid) {
    if (!$report->can_view_student($userid)) {
        throw new required_capability_exception($vocab->context, 'mod/vocab:viewreports', 'nopermissions', '');
    }
    $user = core_user::get_user($userid, '*', MUST_EXIST);
}

$url = $report->get_url($params);
if ($sort !== '') {
    $url->params(['sort' => $sort, 'desc' => (int) $desc]);
}
$vocab->setup_page($url, $vocab->name . ': ' . get_string('reports', 'mod_vocab'), $vocab->course->fullname, [
    'hidecompletion' => true,
    'description' => '',
]);

// Changes by teachers. The report checks that this user may make them.
$form = null;
$confirm = '';
if ($action === 'scores' && $attempt) {
    $form = $report->get_scores_form($attempt);
    if ($form->is_cancelled()) {
        redirect($url);
    }
    if (($scores = $form->get_scores()) !== null) {
        $count = $report->change_scores($attempt, $scores);
        redirect($url, get_string($count ? 'scoreschanged' : 'scoresnotchanged', 'mod_vocab', $count));
    }
} else if ($action === 'delete' && $attempt) {
    if (!$report->can_delete_attempts($userid)) {
        throw new required_capability_exception($vocab->context, 'mod/vocab:deleteattempts', 'nopermissions', '');
    }
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $report->delete_attempt($attempt);
        redirect($report->get_url(['userid' => $userid]), get_string('attemptdeleted', 'mod_vocab'));
    }
    $confirm = $OUTPUT->confirm(
        get_string('deleteattemptconfirm', 'mod_vocab', s(fullname($user))),
        new moodle_url($url, ['action' => 'delete', 'confirm' => 1]),
        $url
    );
} else if ($action === 'deleteselected' && $name === 'student') {
    require_sesskey();
    if (!$report->can_delete_attempts($userid)) {
        throw new required_capability_exception($vocab->context, 'mod/vocab:deleteattempts', 'nopermissions', '');
    }
    // The confirmation sends the ids as one value.
    $confirmed = optional_param('confirmids', '', PARAM_SEQUENCE);
    $attemptids = $confirmed ? explode(',', $confirmed) : optional_param_array('attemptids', [], PARAM_INT);
    $attempts = $report->get_selected_attempts($userid, $attemptids);
    if (!$attempts) {
        redirect($url, get_string('noattemptsselected', 'mod_vocab'), null, \core\output\notification::NOTIFY_WARNING);
    }
    if ($confirmed) {
        $report->delete_attempts($attempts);
        redirect($url, get_string('attemptsdeleted', 'mod_vocab', count($attempts)));
    }
    $confirm = $OUTPUT->confirm(
        get_string('deleteattemptsconfirm', 'mod_vocab', ['count' => count($attempts), 'name' => s(fullname($user))]) .
            $report->describe_attempts($attempts),
        new moodle_url($url, ['action' => 'deleteselected', 'confirmids' => implode(',', array_keys($attempts))]),
        $url
    );
} else if ($action === 'deletepreviews' && $name === 'previews') {
    if (!$users = $report->get_deletable_previewers()) {
        redirect($url, get_string('reportnopreviews', 'mod_vocab'));
    }
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $report->delete_previews($users);
        redirect($url, get_string('previewsdeleted', 'mod_vocab'));
    }
    $confirm = $OUTPUT->confirm(
        get_string('deletepreviewsconfirm', 'mod_vocab') . $report->describe_previews($users),
        new moodle_url($url, ['action' => 'deletepreviews', 'confirm' => 1]),
        $url
    );
} else if (($action === 'complete' || $action === 'undo') && $name === 'student') {
    require_sesskey();
    $report->set_word_completed($userid, $wordinstanceid, $action === 'complete');
    $message = ($action === 'complete') ? 'wordmarkedcompleted' : 'wordunmarkedcompleted';
    redirect($url, get_string($message, 'mod_vocab'));
}

switch ($form ? 'form' : $name) {
    case 'form':
        $data = $report->export_scores_form($attempt, $user, $form);
        break;
    case 'attempt':
        $data = $report->export_attempt($attempt, $user);
        break;
    case 'student':
        $data = $report->export_student($user, $instanceid);
        break;
    case 'word':
        $data = $report->export_word($wordinstanceid);
        break;
    case 'words':
        $data = $report->export_words();
        break;
    case 'previews':
        $data = $report->export_previews();
        break;
    default:
        $data = $report->export_students();
}

if (!$form && !$confirm) {
    \mod_vocab\event\report_viewed::create([
        'context' => $vocab->context,
        'relateduserid' => $userid ?: null,
        'other' => ['report' => $name, 'params' => $params],
    ])->trigger();
}

echo $renderer->header();
echo $confirm;
echo $renderer->render_from_template('mod_vocab/report', $data);
echo $renderer->single_button($vocab->view_url(), get_string('returntoactivity', 'mod_vocab'), 'get');
echo $renderer->footer();
