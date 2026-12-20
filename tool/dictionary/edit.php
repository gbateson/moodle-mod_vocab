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
 * Add an item to a word's dictionary entry, or edit one, without JavaScript.
 * With JavaScript, the same form (\vocabtool_dictionary\itemform) is shown in a popup.
 *
 * @package    vocabtool_dictionary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

$cmid = required_param('id', PARAM_INT);
$kind = required_param('kind', PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);
$parentid = optional_param('parentid', 0, PARAM_INT);
$wordid = optional_param('wordid', 0, PARAM_INT);

$cm = get_coursemodule_from_id('vocab', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/vocab:manage', $context);
require_capability('vocabtool/dictionary:edit', $context);

$params = ['id' => $cm->id, 'kind' => $kind, 'wordid' => $wordid];
$params += ($itemid ? ['itemid' => $itemid] : ['parentid' => $parentid]);
$url = new moodle_url('/mod/vocab/tool/dictionary/edit.php', $params);
$returnurl = new moodle_url('/mod/vocab/tool/dictionary/index.php', ['id' => $cm->id], 'vocab-word-' . $wordid);
if ($wordid) {
    $returnurl->param('wordid', $wordid);
}

$heading = \vocabtool_dictionary\itemform::get_title($kind, (bool) $itemid);
$PAGE->set_url($url);
$PAGE->set_title(format_string($cm->name) . ': ' . $heading);
$PAGE->set_heading(format_string($course->fullname));

$form = new \vocabtool_dictionary\itemform($url);
$form->set_data_for_dynamic_submission();
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($form->get_data()) {
    $form->process_dynamic_submission();
    redirect($returnurl, get_string('itemsaved', 'vocabtool_dictionary'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($heading);
$form->display();
echo $OUTPUT->footer();
