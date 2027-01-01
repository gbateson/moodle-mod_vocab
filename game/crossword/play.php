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
$attemptid = optional_param('attemptid', 0, PARAM_INT); // Continue this attempt, or show its result (see render_game()).

$cm = get_coursemodule_from_id('vocab', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$vocab = $DB->get_record('vocab', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);

$instance = $DB->get_record('vocab_game_instances', ['id' => $instanceid, 'vocabid' => $vocab->id], '*', MUST_EXIST);
$game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
if (!$game instanceof \vocabgame_crossword\game) {
    throw new moodle_exception('invalidrecord', 'error', '', 'vocab_game_instances');
}
$game->require_access($game->get_page_action((int) $USER->id));

$url = $game->get_url();
if ($crosswordid) {
    if (!$attempt = $game->start_crossword($crosswordid, (int) $USER->id)) {
        $message = get_string('notavailable', 'vocabgame_crossword');
        redirect($url, $message, null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect(new moodle_url($url, ['attemptid' => $attempt->id]));
}

$PAGE->set_url(new moodle_url($url, $attemptid ? ['attemptid' => $attemptid] : []));
$PAGE->set_title(format_string($vocab->name) . ': ' . $game->get_label());
$PAGE->set_heading(format_string($course->fullname));
if (class_exists('\\core\\output\\activity_header')) {
    // Leave out the activity's description and dates, so that there is room for the crossword on the screen (Moodle >= 4.0).
    $PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
}
[$html] = $game->render_game((int) $USER->id);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($game->get_label()), 3);
if (!$attemptid && has_capability('mod/vocab:manage', $game->get_context())) {
    [$manageurl, $managetext] = $game->get_prepare_link();
    echo html_writer::tag('p', html_writer::link($manageurl, $managetext));
}
echo $html;
if (!$attemptid) {
    $viewurl = new moodle_url('/mod/vocab/view.php', ['id' => $cm->id]);
    echo $OUTPUT->single_button($viewurl, get_string('returntoactivity', 'vocabgame_crossword'), 'get');
}
echo $OUTPUT->footer();
