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
 * Play the audio of words and sentences in games: the buttons of templates/speak_button.mustache.
 * If a button has no audio file, the browser speaks its text.
 *
 * @module     mod_vocab/speaker
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getFileUrl} from 'mod_vocab/server';

/** A very short, silent sound. */
const SILENCE = 'data:audio/wav;base64,UklGRkQAAABXQVZFZm10IBAAAAABAAEAQB8AAIA+AAACABAAZGF0YSAAAAAAAAAAAAAA'
    + 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA==';

/** The audio that is playing, so that only one plays at a time. */
const player = new Audio();

/**
 * Stop any audio that is playing.
 */
export const stop = () => {
    player.pause();
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
    }
};

/**
 * Call this when the student clicks something, if audio will play later, e.g. when it has been made. Some browsers,
 * especially on phones, only play audio after the student has started some.
 */
export const unlock = () => {
    stop();
    player.src = SILENCE;
    player.play().catch(() => {
        // The audio will need a click.
    });
    if ('speechSynthesis' in window) {
        window.speechSynthesis.speak(new SpeechSynthesisUtterance(''));
    }
};

/**
 * Can a button's audio be played, with its file or by the browser?
 *
 * @param {HTMLElement} button
 * @returns {Boolean}
 */
export const canSpeak = (button) => button.dataset.url !== '' || 'speechSynthesis' in window;

/**
 * Let the browser speak a text, if it can.
 *
 * @param {String} text
 * @param {String} lang
 */
const speakText = (text, lang) => {
    if ('speechSynthesis' in window) {
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = lang;
        window.speechSynthesis.speak(utterance);
    }
};

/**
 * Play the audio of a button. If it has no file, or the file cannot be played, the browser speaks the text.
 *
 * @param {HTMLElement} button
 */
export const speak = (button) => {
    const {url, text, lang} = button.dataset;
    stop();
    if (!url) {
        speakText(text, lang);
        return;
    }
    player.src = getFileUrl(url);
    player.play().catch((error) => {
        // The audio is stopped (AbortError) when another button is clicked: that is not a problem.
        if (error.name !== 'AbortError') {
            speakText(text, lang);
        }
    });
};

/**
 * Show the audio buttons that can be used, and play their audio when they are clicked.
 *
 * @param {HTMLElement} region
 */
export const init = (region) => {
    region.querySelectorAll('[data-action="speak"]').forEach((button) => {
        button.hidden = !canSpeak(button);
    });
    region.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="speak"]');
        if (button) {
            speak(button);
        }
    });
};
