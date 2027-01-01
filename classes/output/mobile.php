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
 * The mobile output class for the Vocab activity module.
 *
 * @package    mod_vocab
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

namespace mod_vocab\output;

use mod_vocab\mobile_support;
use mod_vocab\opening;
use mod_vocab\progress;

/**
 * mobile
 *
 * @package    mod_vocab
 * @copyright  2023 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon Bateson gordonbateson@gmail.com
 * @since      Moodle 4.1
 */
class mobile {
    /**
     * Called when the app starts. If the games do not work in the app, because of the site's settings or because the app
     * is too old, the app offers to open the activity in the browser instead.
     *
     * @param array $args from the app, with appversioncode.
     * @return array
     */
    public static function mobile_init($args) {
        $supported = mobile_support::is_supported((int) ($args['appversioncode'] ?? 0));
        return ['templates' => [], 'javascript' => '', 'disabled' => !$supported];
    }

    /**
     * Get the activity's first page in the app: the student's progress, and the games.
     *
     * @param array $args from the app, with cmid and courseid.
     * @return array the template and JavaScript.
     */
    public static function mobile_view_activity($args) {
        global $CFG, $OUTPUT, $PAGE, $USER;

        $vocab = \mod_vocab\activity::create($args['courseid'], $args['cmid']);

        // Check login and capabilities.
        $vocab->require_login();
        $vocab->require('view');

        // Trigger module viewed event and completion.
        $vocab->trigger_viewed_event_and_completion();

        $data = [
            'cmid' => (int) $vocab->cm->id,
            'viewurl' => $vocab->view_url()->out(false),
            'counts' => [],
            'sections' => [],
            'message' => '',
        ];
        if ($vocab->viewable) {
            $data['message'] = opening::get_notice($vocab);
            $renderer = $PAGE->get_renderer('mod_vocab');
            $renderer->attach_activity($vocab);
            $counts = progress::create((int) $vocab->id)->get_counts((int) $USER->id);
            foreach (['completed', 'inprogress', 'notstarted'] as $i => $name) {
                $data['counts'][] = ['label' => get_string($name, 'mod_vocab'), 'number' => $counts[$i + 1]];
            }
            $games = []; // The games at each stage.
            foreach ($renderer->get_games() as $game) {
                $games[$game->stage][] = [
                    'label' => self::clean($game->label),
                    'title' => self::clean($game->title),
                    'instanceid' => $game->instanceid,
                    'supported' => !$game->disabled && $game->game->can_open_in_app((int) $USER->id),
                    'disabled' => $game->disabled,
                    'reason' => $game->reason,
                    'url' => $game->url->out(false),
                ];
            }
            foreach ($renderer->get_stage_sections() as $stage => $section) {
                if (isset($games[$stage])) {
                    $data['sections'][] = $section + ['games' => $games[$stage]];
                }
            }
        } else {
            $data['message'] = opening::get_message($vocab, opening::VIEW) ?: get_string('mobilenotavailable', 'mod_vocab');
        }
        return [
            'templates' => [
                ['id' => 'main', 'html' => $OUTPUT->render_from_template('mod_vocab/mobile_view', $data)],
            ],
            'javascript' => 'var CMID = ' . $data['cmid'] . ";\n"
                . 'var VIEWID = ' . json_encode(random_string(20)) . ";\n"
                . file_get_contents($CFG->dirroot . '/mod/vocab/mobile/view.js'),
        ];
    }

    /**
     * Get the page that shows a game in a frame.
     *
     * @param array $args from the app, with instanceid.
     * @return array the template and JavaScript.
     */
    public static function mobile_view_game($args) {
        global $CFG, $OUTPUT;
        $instanceid = (int) $args['instanceid'];
        $game = mobile_support::get_game($instanceid, opening::VIEW); // The frame says so if the games are closed.
        $data = ['containerid' => "mod_vocab-game-$instanceid-" . random_string(10)];
        require_login($game->get_cm()->course, false, $game->get_cm(), true, true);
        return [
            'templates' => [
                ['id' => 'main', 'html' => $OUTPUT->render_from_template('mod_vocab/mobile_game', $data)],
            ],
            'javascript' => 'var INSTANCEID = ' . $instanceid . ";\n"
                . 'var CONTAINERID = ' . json_encode($data['containerid']) . ";\n"
                . 'var FAILED = ' . json_encode(get_string('mobilefailed', 'mod_vocab')) . ";\n"
                . file_get_contents($CFG->dirroot . '/mod/vocab/mobile/game.js'),
        ];
    }

    /**
     * Separate any double curly brackets in text that a teacher wrote, as the app would run what is in them.
     *
     * @param string $text
     * @return string
     */
    protected static function clean(string $text): string {
        return str_replace(['{{', '}}'], ['{ {', '} }'], $text);
    }
}
