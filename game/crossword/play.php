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
 * Students choose a crossword, do it, and see their result.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

$id = required_param('id', PARAM_INT); // The course module id.
$instanceid = required_param('instanceid', PARAM_INT);
$crosswordid = optional_param('crosswordid', 0, PARAM_INT); // Start this crossword, or continue it.
$attemptid = optional_param('attemptid', 0, PARAM_INT); // Continue this attempt, or show its result.

$cm = get_coursemodule_from_id('vocab', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$vocab = $DB->get_record('vocab', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);

$instance = $DB->get_record('vocab_game_instances', ['id' => $instanceid, 'vocabid' => $vocab->id], '*', MUST_EXIST);
$game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
if (!$game instanceof \vocabgame_crossword\game) {
    throw new moodle_exception('invalidrecord', 'error', '', 'vocab_game_instances');
}
$game->require_access();

$url = $game->get_url();
if ($crosswordid) {
    if (!$attempt = $game->start_crossword($crosswordid, (int) $USER->id)) {
        $message = get_string('notavailable', 'vocabgame_crossword');
        redirect($url, $message, null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect(new moodle_url($url, ['attemptid' => $attempt->id]));
}

$content = '';
$buttonurl = $url;
$buttontext = get_string('chooseanother', 'vocabgame_crossword');
$PAGE->set_url(new moodle_url($url, $attemptid ? ['attemptid' => $attemptid] : []));
$PAGE->set_title(format_string($vocab->name) . ': ' . $game->get_label());
$PAGE->set_heading(format_string($course->fullname));
if (class_exists('\\core\\output\\activity_header')) {
    // Leave out the activity's description, so that there is room for the crossword on the screen (Moodle >= 4.0).
    $PAGE->activityheader->set_description('');
}

if ($attemptid) {
    $params = ['id' => $attemptid, 'gameinstanceid' => $instance->id, 'userid' => $USER->id];
    $attempt = $DB->get_record('vocab_game_attempts', $params, '*', MUST_EXIST);
    if ($attempt->status == \mod_vocab\progress::ATTEMPT_FINISHED) {
        $content = $game->render_attempt($attempt);
    } else {
        $data = $game->export_play($attempt);
        $data['regionid'] = html_writer::random_id('vocabgame-crossword-');
        $PAGE->requires->js_call_amd('vocabgame_crossword/play', 'init', [$data['regionid']]);
        $content = $OUTPUT->render_from_template('vocabgame_crossword/play', $data);
    }
} else {
    $data = $game->export_list((int) $USER->id);
    if (has_capability('mod/vocab:manage', $game->get_context())) {
        $data['manageurl'] = $game->get_prepare_link()[0]->out(false);
    }
    $content = $OUTPUT->render_from_template('vocabgame_crossword/list', $data);
    $buttonurl = new moodle_url('/mod/vocab/view.php', ['id' => $cm->id]);
    $buttontext = get_string('returntoactivity', 'vocabgame_crossword');
}

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($game->get_label()), 3);
echo $content;
echo $OUTPUT->single_button($buttonurl, $buttontext, 'get');
echo $OUTPUT->footer();
