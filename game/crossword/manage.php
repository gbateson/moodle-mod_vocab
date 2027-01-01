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
 * Teachers make the crosswords of a game, look at them, and delete them.
 *
 * @package    vocabgame_crossword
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
if (!$game instanceof \vocabgame_crossword\game) {
    throw new moodle_exception('invalidrecord', 'error', '', 'vocab_game_instances');
}
require_capability('mod/vocab:manage', $game->get_context());

[$url, $title] = $game->get_prepare_link();
$PAGE->set_url($url);
$PAGE->set_title(format_string($vocab->name) . ': ' . $title);
$PAGE->set_heading(format_string($course->fullname));

$data = $game->export_manage();
$data['regionid'] = html_writer::random_id('vocabgame-crossword-');
$PAGE->requires->js_call_amd('vocabgame_crossword/manage', 'init', [$data['regionid']]);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($game->get_label()) . ': ' . $title, 3);
echo $OUTPUT->render_from_template('vocabgame_crossword/manage', $data);
$viewurl = new moodle_url('/mod/vocab/view.php', ['id' => $cm->id]);
echo $OUTPUT->single_button($viewurl, get_string('returntoactivity', 'vocabgame_crossword'), 'get');
echo $OUTPUT->footer();
