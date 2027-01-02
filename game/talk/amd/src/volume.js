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
 * Hear who is speaking in a live conversation, to know when it is quiet, and how long the student waits before they answer.
 *
 * @module     vocabgame_talk/volume
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** How often to listen, in milliseconds. */
const INTERVAL = 30;

/** The volume, from 0 to 1, that is speech and not noise... */
const LOUD = 0.02;

/** ... if it lasts for so many checks. */
const LOUD_TIMES = 4;

/** When the AI has been quiet for so long, in milliseconds, it is the student's turn. */
const TURN = 500;

export default class Volume {
    /**
     * Start to listen.
     *
     * @param {MediaStream} student
     * @param {MediaStream} ai
     */
    constructor(student, ai) {
        this.context = new AudioContext();
        this.meters = {student: this.createMeter(student), ai: this.createMeter(ai)};
        this.last = {student: 0, ai: 0}; // When each of them last spoke.
        this.loudtimes = 0;
        this.waits = []; // In seconds.
        this.timer = setInterval(() => this.check(), INTERVAL);
    }

    /**
     * Measure the volume of a stream.
     *
     * @param {MediaStream} stream
     * @returns {AnalyserNode}
     */
    createMeter(stream) {
        const meter = this.context.createAnalyser();
        this.context.createMediaStreamSource(stream).connect(meter);
        return meter;
    }

    /**
     * Is someone speaking now?
     *
     * @param {String} who
     * @returns {Boolean}
     */
    isLoud(who) {
        const samples = new Float32Array(this.meters[who].fftSize);
        this.meters[who].getFloatTimeDomainData(samples);
        return Math.sqrt(samples.reduce((sum, value) => sum + value * value, 0) / samples.length) > LOUD;
    }

    /**
     * Listen. While the AI speaks, the microphone may hear it too, so that is not the student.
     */
    check() {
        const now = performance.now();
        if (this.isLoud('ai')) {
            this.last.ai = now;
            this.loudtimes = 0;
        } else if (this.isLoud('student')) {
            this.loudtimes++;
            if (this.loudtimes >= LOUD_TIMES) {
                const wait = now - this.loudtimes * INTERVAL - this.last.ai;
                if (this.last.ai > this.last.student && wait > TURN) {
                    this.waits.push(Math.round(wait / 100) / 10);
                } else if (this.last.ai > this.last.student) {
                    this.waits.push(0);
                }
                this.last.student = now;
            }
        } else {
            this.loudtimes = 0;
        }
    }

    /**
     * For how long has nobody spoken?
     *
     * @returns {Number} milliseconds.
     */
    getQuietTime() {
        return performance.now() - Math.max(this.last.student, this.last.ai);
    }

    /**
     * Stop listening.
     */
    stop() {
        clearInterval(this.timer);
        this.context.close();
    }
}
