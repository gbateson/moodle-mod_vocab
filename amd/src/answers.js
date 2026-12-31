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
 * Send a student's answers in a round of a game to the server (see classes/roundgame.php). Answers are sent
 * one request after another. If they cannot be saved, they are sent again with the next answer.
 *
 * @module     mod_vocab/answers
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';

/**
 * The answers of a round that are not saved yet.
 */
export default class Answers {
    /**
     * Constructor.
     *
     * @param {String} methodname the game's web service function.
     * @param {Number} attemptid
     */
    constructor(methodname, attemptid) {
        this.methodname = methodname;
        this.attemptid = attemptid;
        this.unsaved = new Map();
        this.saving = Promise.resolve();
    }

    /**
     * Add an answer. It is sent by save().
     *
     * @param {Number} wordinstanceid
     * @param {*} answer usually whether the student knew the word (see exportAnswer()).
     */
    add(wordinstanceid, answer) {
        this.unsaved.set(wordinstanceid, answer);
    }

    /**
     * Get an answer as the web service function wants it. Games with other answers can override this.
     *
     * @param {Number} wordinstanceid
     * @param {*} answer
     * @returns {Object}
     */
    exportAnswer(wordinstanceid, answer) {
        return {wordinstanceid, known: answer};
    }

    /**
     * Send the answers that are not saved yet, after any that are being sent now.
     *
     * @returns {Promise<Boolean>} whether all the answers are saved.
     */
    save() {
        this.saving = this.saving.then(async() => {
            const sent = [...this.unsaved];
            if (sent.length) {
                const args = {
                    attemptid: this.attemptid,
                    answers: sent.map(([wordinstanceid, answer]) => this.exportAnswer(wordinstanceid, answer)),
                };
                await fetchMany([{methodname: this.methodname, args}])[0];
                sent.forEach(([wordinstanceid, answer]) => {
                    // The student may have changed this answer while it was being sent.
                    if (this.unsaved.get(wordinstanceid) === answer) {
                        this.unsaved.delete(wordinstanceid);
                    }
                });
            }
            return true;
        }).catch(Notification.exception).then(() => !this.unsaved.size);
        return this.saving;
    }
}
