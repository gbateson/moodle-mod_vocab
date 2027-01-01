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
 * A game, shown in a frame in the Moodle app (see mobile/game.js and \mod_vocab\mobile_support).
 *
 * Phones may not keep cookies in frames, so this page has no session. It is opened with a single-use key, and its
 * JavaScript then uses the app's web service token, which the app sends to it (see amd/src/server.js).
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// No session: the key identifies the student.
define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../../config.php');

use mod_vocab\mobile_support;

$key = required_param('key', PARAM_ALPHANUM);
$instanceid = required_param('instanceid', PARAM_INT);

$PAGE->set_url('/mod/vocab/game/frame.php', ['instanceid' => $instanceid]);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('pluginname', 'mod_vocab'));
$PAGE->add_body_class('mod_vocab-app');

// This does not use require_login(), which needs a session. The access to the activity is checked by get_game().
$reason = '';
try {
    \core\session\manager::set_user(mobile_support::use_key($key, $instanceid));
    $game = mobile_support::get_game($instanceid);
    $PAGE->set_context($game->get_context());
    $PAGE->set_title($game->get_label());
    [$html, $reason] = $game->render_game((int) $USER->id);
} catch (moodle_exception $e) {
    // A message is clearer than an error page in the app's frame.
    $reason = $e->getMessage();
}
if ($reason !== '') {
    $html = $OUTPUT->notification($reason, \core\output\notification::NOTIFY_WARNING);
}
$PAGE->requires->js_call_amd('mod_vocab/frame', 'init', [$instanceid]);

// A link may be clicked before the JavaScript is ready. It would then open the login page, as there is no session, so
// mod_vocab/frame follows it when it is ready.
$keeplinks = "document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href]');
    if (link && !document.getElementById('mod_vocab-frame').dataset.ready) {
        e.preventDefault();
        link.dataset.clicked = 1;
    }
});";

echo $OUTPUT->header();
echo html_writer::script($keeplinks);
echo html_writer::div($html, 'p-2', ['id' => 'mod_vocab-frame', 'data-instanceid' => $instanceid]);
echo $OUTPUT->footer();
