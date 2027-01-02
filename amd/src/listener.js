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
 * Turn what a student says into text, with the browser's own speech recognition.
 *
 * Some browsers can do this on the device. Others send the recording to a service of their maker, e.g. Google or Apple, so
 * games tell students first (see isPrivate()). Moodle only gets the text. Many browsers, and the Moodle app on some phones,
 * cannot do it at all, so games always need another way to answer.
 *
 * @module     mod_vocab/listener
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';

/** How many of the things that the student may have said are returned. */
const ALTERNATIVES = 5;

/** How long to wait for the text after the student stops (milliseconds). */
const PATIENCE = 4000;

/** The errors after which there is no point in trying again. The others are e.g. "no-speech". */
const FATAL = ['not-allowed', 'service-not-allowed', 'language-not-supported', 'audio-capture', 'network', 'failed'];

/** Where the browser remembers that the student knows where the recording goes. */
const STORAGE_KEY = 'mod_vocab_speech_privacy';

/** What is listening now, or null. */
let current = null;

/**
 * Get the browser's speech recognition.
 *
 * @returns {Function|undefined}
 */
const getRecognition = () => window.SpeechRecognition || window.webkitSpeechRecognition;

/**
 * Does the browser have speech recognition? It may still fail when it is used, e.g. in the Moodle app.
 *
 * @returns {Boolean}
 */
export const canListen = () => Boolean(getRecognition()) && window.isSecureContext;

/**
 * Can the browser do this on the device now, so that no recording is sent anywhere?
 *
 * @param {String} lang e.g. "en".
 * @returns {Promise<Boolean>}
 */
export const isPrivate = async(lang) => {
    const Recognition = getRecognition();
    if (!Recognition || !Recognition.available) {
        return false;
    }
    try {
        return await Recognition.available({langs: [lang], processLocally: true}) === 'available';
    } catch (error) {
        return false;
    }
};

/**
 * Has the student been told where the recording goes?
 *
 * @returns {Boolean}
 */
export const hasAgreed = () => {
    try {
        return localStorage.getItem(STORAGE_KEY) === '1';
    } catch (error) {
        return false;
    }
};

/**
 * Remember that the student has been told where the recording goes.
 */
export const setAgreed = () => {
    try {
        localStorage.setItem(STORAGE_KEY, '1');
    } catch (error) {
        // They are told again on the next page.
    }
};

/**
 * Is an error one that will happen again, e.g. because the student did not allow the microphone?
 *
 * @param {Error} error from listen().
 * @returns {Boolean}
 */
export const isFatal = (error) => FATAL.includes(error.message);

/**
 * Stop listening. What the student has said so far is still turned into text.
 */
export const stopListening = () => {
    if (current) {
        current.stop();
    }
};

/**
 * Listen until the student stops speaking.
 *
 * @param {String} lang e.g. "en".
 * @param {Boolean} isprivate whether to do it on the device (see isPrivate()).
 * @param {Function} showText is given the text so far, while the student speaks.
 * @returns {Promise<String[]>} what the student may have said, most likely first. It is rejected with an Error whose message
 *     is the code of the error, e.g. "no-speech" or "not-allowed".
 */
export const listen = (lang, isprivate, showText) => new Promise((resolve, reject) => {
    if (current) {
        reject(new Error('aborted'));
        return;
    }
    const pending = new Pending('mod_vocab/listener:listen');
    let texts = [];
    let code = 'no-speech';
    let timer = null;
    let recognition = null;
    const finish = () => {
        if (current === listener) {
            current = null;
            clearTimeout(timer);
            if (texts.length) {
                resolve(texts);
            } else {
                reject(new Error(code));
            }
            pending.resolve();
        }
    };
    const stop = () => {
        recognition.stop();
        // Some browsers never say that they have stopped.
        timer = setTimeout(() => {
            finish();
            recognition.abort();
        }, PATIENCE);
    };
    const listener = {stop};
    current = listener;
    try {
        recognition = new (getRecognition())();
        recognition.lang = lang;
        recognition.interimResults = true;
        recognition.maxAlternatives = ALTERNATIVES;
        if (isprivate) {
            recognition.processLocally = true;
        }
        recognition.onresult = (e) => {
            // There is usually one result. If there are more, each is a part of what was said.
            const results = [...e.results];
            texts = results.map((result) => [...result].map((item) => item.transcript.trim())).reduce((all, items) => (
                all.length ? all.map((text, i) => `${text} ${items[i] || items[0]}`) : items
            ), []).filter((text) => text !== '');
            if (texts.length) {
                showText(texts[0]);
            }
        };
        recognition.onerror = (e) => {
            code = e.error;
        };
        recognition.onend = finish;
        recognition.start();
    } catch (error) {
        code = 'failed';
        finish();
    }
});
