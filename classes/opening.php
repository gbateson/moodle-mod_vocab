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
 * The dates between which students can use an activity ("Activity opens" and "Activity closes") and play its games ("Games
 * playable from" and "Games playable until"). Games can only be played while the activity is open too.
 *
 * These dates do not apply to teachers, i.e. users who can manage the activity. The callers check this.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class opening {
    /** To see the activity, or the results of a game. Only the dates of the activity matter. */
    const VIEW = 'view';

    /** To start a game, or to go on with one. */
    const PLAY = 'play';

    /** To save what was done in a game. This is possible for a few minutes after the games close. */
    const SAVE = 'save';

    /** How long after the games close students can finish what is on their screen, in seconds. */
    const GRACE = 600;

    /**
     * When can students do something?
     *
     * @param object $vocab the activity, or its record in the "vocab" table.
     * @param string $action one of the constants above.
     * @return int[] [from, until]. 0 means any time.
     */
    public static function get_times(object $vocab, string $action): array {
        $open = (int) ($vocab->activityopen ?? 0);
        $close = (int) ($vocab->activityclose ?? 0);
        if ($action !== self::VIEW) {
            $open = max($open, (int) ($vocab->gamesopen ?? 0));
            $closes = array_filter([$close, (int) ($vocab->gamesclose ?? 0)]);
            $close = $closes ? min($closes) : 0;
        }
        if ($action === self::SAVE && $close) {
            $close += self::GRACE;
        }
        return [$open, $close];
    }

    /**
     * Why can students not do something now?
     *
     * @param object $vocab the activity, or its record in the "vocab" table.
     * @param string $action one of the constants above.
     * @return string[] [the name of a string, e.g. "gamesclosedon", and a date for it], or [] if they can do it.
     */
    public static function get_reason(object $vocab, string $action): array {
        [$open, $close] = self::get_times($vocab, $action);
        $now = time();
        $prefix = ($action === self::VIEW ? 'activity' : 'games');
        if ($open > $now) {
            return [$prefix . 'openon', userdate($open)];
        }
        if ($close && $close < $now) {
            $close = self::get_times($vocab, $action === self::SAVE ? self::PLAY : $action)[1];
            return [$prefix . 'closedon', userdate($close)];
        }
        return [];
    }

    /**
     * Get a message that says why students cannot do something now.
     *
     * @param object $vocab the activity, or its record in the "vocab" table.
     * @param string $action one of the constants above.
     * @return string '' if they can do it.
     */
    public static function get_message(object $vocab, string $action): string {
        $reason = self::get_reason($vocab, $action);
        return $reason ? get_string($reason[0], 'mod_vocab', $reason[1]) : '';
    }

    /**
     * Get a message for the activity's page, about when the games can be played.
     *
     * @param object $vocab the activity, or its record in the "vocab" table.
     * @return string '' if the games are open, and will not close.
     */
    public static function get_notice(object $vocab): string {
        if ($message = self::get_message($vocab, self::PLAY)) {
            return $message;
        }
        $close = self::get_times($vocab, self::PLAY)[1];
        return $close ? get_string('gamesopenuntil', 'mod_vocab', userdate($close)) : '';
    }
}
