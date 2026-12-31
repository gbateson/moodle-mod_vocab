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
 * Play "Grow a Word": guess the words, one letter at a time.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

$id = required_param('id', PARAM_INT); // The course module id.
$instanceid = required_param('instanceid', PARAM_INT);

$cm = get_coursemodule_from_id('vocab', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$vocab = $DB->get_record('vocab', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);

$instance = $DB->get_record('vocab_game_instances', ['id' => $instanceid, 'vocabid' => $vocab->id], '*', MUST_EXIST);
$game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
if (!$game instanceof \vocabgame_grow\game) {
    throw new moodle_exception('invalidrecord', 'error', '', 'vocab_game_instances');
}
$game->require_access();

$PAGE->set_url($game->get_url());
$PAGE->set_title(format_string($vocab->name) . ': ' . $game->get_label());
$PAGE->set_heading(format_string($course->fullname));
if (class_exists('\\core\\output\\activity_header')) {
    // Leave out the activity's description, so that there is room for the whole game on the screen (Moodle >= 4.0).
    $PAGE->activityheader->set_description('');
}

// Continue the student's round, or start a new one.
$viewurl = new moodle_url('/mod/vocab/view.php', ['id' => $cm->id]);
if (!$attempt = $game->get_round((int) $USER->id)) {
    [$playable, $reason] = $game->get_progress()->get_game_state($game, (int) $USER->id);
    $message = get_string('game' . ($reason ?: 'notready'), 'mod_vocab');
    redirect($viewurl, $message, null, \core\output\notification::NOTIFY_WARNING);
}

$data = $game->export_round($attempt);
$data['regionid'] = html_writer::random_id('vocabgame-grow-');
$PAGE->requires->js_call_amd('vocabgame_grow/grow', 'init', [$data['regionid']]);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($game->get_label()), 3);
echo $OUTPUT->render_from_template('vocabgame_grow/grow', $data);
echo $OUTPUT->single_button($viewurl, get_string('returntoactivity', 'vocabgame_grow'), 'get');
echo $OUTPUT->footer();
