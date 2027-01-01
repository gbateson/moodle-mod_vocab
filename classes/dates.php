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

namespace mod_vocab;

/**
 * The dates that Moodle shows below the name of an activity, on its page and on the course page.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dates extends \core\activity_dates {
    /**
     * Get the dates on which the activity and its games open and close.
     *
     * @return array
     */
    protected function get_dates(): array {
        $now = time();
        $labels = [
            'activityopen' => ['activitydate:opens', 'activitydate:opened', 'core_course'],
            'activityclose' => ['activitydate:closes', 'activitydate:closed', 'core_course'],
            'gamesopen' => ['dategamesopen', 'dategamesopened', 'mod_vocab'],
            'gamesclose' => ['dategamesclose', 'dategamesclosed', 'mod_vocab'],
        ];
        $dates = [];
        foreach ($labels as $name => [$future, $past, $component]) {
            if ($time = (int) ($this->cm->customdata[$name] ?? 0)) {
                $dates[] = [
                    'dataid' => $name,
                    'label' => get_string($time > $now ? $future : $past, $component),
                    'timestamp' => $time,
                ];
            }
        }
        return $dates;
    }
}
