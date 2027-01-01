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
 * Play the quiz game: start or continue an attempt, answer its questions,
 * and see the results.
 *
 * @package    vocabgame_quiz
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/questionlib.php');

use mod_vocab\opening;
use mod_vocab\progress;

$id = required_param('id', PARAM_INT); // The course module id.
$instanceid = required_param('instanceid', PARAM_INT);
$reviewid = optional_param('review', 0, PARAM_INT); // An attempt to review (see render_game()).

$cm = get_coursemodule_from_id('vocab', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$vocab = $DB->get_record('vocab', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);

$instance = $DB->get_record('vocab_game_instances', ['id' => $instanceid, 'vocabid' => $vocab->id], '*', MUST_EXIST);
$game = \mod_vocab\gamebase::create($vocab, $cm, $instance);
if (!$game instanceof \vocabgame_quiz\game) {
    throw new moodle_exception('invalidrecord', 'error', '', 'vocab_game_instances');
}
$save = !$reviewid && data_submitted();
$game->require_access($save ? opening::SAVE : $game->get_page_action((int) $USER->id));

$viewurl = new moodle_url('/mod/vocab/view.php', ['id' => $cm->id]);
$url = new moodle_url('/mod/vocab/game/quiz/play.php', ['id' => $cm->id, 'instanceid' => $instance->id]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($vocab->name) . ': ' . $game->get_label());
$PAGE->set_heading(format_string($course->fullname));

// Save the answers, and finish the attempt or leave it for later.
if ($save && confirm_sesskey()) {
    if ($attempt = progress::get_unfinished_attempt($instance->id, $USER->id)) {
        $finish = optional_param('finish', '', PARAM_RAW) !== '';
        $game->process_attempt($attempt, $finish);
        if ($finish) {
            redirect(new moodle_url($url, ['review' => $attempt->id]));
        }
    }
    redirect($viewurl);
}

// Show the questions, or the results.
[$html, $reason] = $game->render_game((int) $USER->id);
if ($reason !== '') {
    redirect($viewurl, $reason, null, \core\output\notification::NOTIFY_WARNING);
}
echo $OUTPUT->header();
echo $html;
if ($reviewid) {
    echo $OUTPUT->single_button($viewurl, get_string('returntoactivity', 'vocabgame_quiz'), 'get');
}
echo $OUTPUT->footer();
