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
 * The glossary: filters the words, hides either language or some levels of the sample sentences,
 * plays the audio, and saves the student's marks.
 *
 * @module     vocabgame_glossary/glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {init as initSpeaker} from 'mod_vocab/speaker';

const SELECTORS = {
    WORD: '[data-region="word"]',
    SAMPLES: '[data-region="samples"]',
    MARK: 'input[data-action="mark"]',
};

/**
 * Is a toggle button on?
 *
 * @param {HTMLElement} button
 * @returns {Boolean}
 */
const isPressed = (button) => button.getAttribute('aria-pressed') === 'true';

/**
 * Turn a toggle button on or off.
 *
 * @param {HTMLElement} button
 * @param {Boolean} pressed
 */
const setPressed = (button, pressed) => button.setAttribute('aria-pressed', pressed ? 'true' : 'false');

/**
 * Show the words that match the chosen level and mark, and how many there are.
 *
 * @param {HTMLElement} region
 * @returns {Promise}
 */
const filterWords = async(region) => {
    const level = region.querySelector('[data-action="wordlevel"][aria-pressed="true"]').dataset.level;
    const mark = region.querySelector('[data-action="filtermark"]').value;
    const words = [...region.querySelectorAll(SELECTORS.WORD)];
    words.forEach((word) => {
        const marks = [...word.querySelectorAll(`${SELECTORS.MARK}:checked`)].map((input) => input.dataset.mark);
        const hasMark = !mark || (mark === 'unmarked' ? !marks.length : marks.includes(mark));
        word.hidden = !hasMark || (level !== '' && word.dataset.level !== level);
    });
    const shown = words.filter((word) => !word.hidden).length;
    region.querySelector('[data-region="count"]').textContent =
        await getString('wordcount', 'vocabgame_glossary', {shown, total: words.length});
};

/**
 * Hide one language of a word's sample sentences, leaving a hint, or show it again.
 * Both languages are never hidden together.
 *
 * @param {HTMLElement} word
 * @param {HTMLElement} button
 */
const toggleLanguage = (word, button) => {
    setPressed(button, !isPressed(button));
    word.querySelectorAll('[data-action="language"]').forEach((other) => {
        if (other !== button && !isPressed(button)) {
            setPressed(other, true);
        }
        const shown = isPressed(other);
        word.querySelectorAll(`li [data-language="${other.dataset.language}"]`).forEach((text) => {
            text.querySelector('[data-region="text"]').hidden = !shown;
            text.querySelector('[data-region="hint"]').hidden = shown;
        });
    });
};

/**
 * Show only one level of a word's sample sentences or, if it is the only one shown, show them all.
 *
 * @param {HTMLElement} word
 * @param {HTMLElement} button
 */
const toggleSampleLevel = (word, button) => {
    const buttons = [...word.querySelectorAll('[data-action="samplelevel"]')];
    const showAll = isPressed(button) && buttons.filter(isPressed).length === 1;
    buttons.forEach((other) => setPressed(other, showAll || other === button));
    word.querySelectorAll(SELECTORS.SAMPLES).forEach((samples) => {
        samples.hidden = !showAll && samples.dataset.level !== button.dataset.level;
    });
};

/**
 * Save a mark. If it cannot be saved, the checkbox is put back as it was.
 *
 * @param {HTMLElement} region
 * @param {HTMLInputElement} input
 * @returns {Promise}
 */
const saveMark = async(region, input) => {
    const args = {
        instanceid: region.dataset.instanceid,
        wordinstanceid: input.closest(SELECTORS.WORD).dataset.wordinstanceid,
        mark: input.dataset.mark,
        marked: input.checked,
    };
    input.disabled = true;
    try {
        await fetchMany([{methodname: 'vocabgame_glossary_set_mark', args}])[0];
    } catch (error) {
        input.checked = !args.marked;
        Notification.exception(error);
    } finally {
        input.disabled = false;
        input.focus();
    }
};

/**
 * Set up the glossary.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region || !region.querySelector(SELECTORS.WORD)) {
        return;
    }
    initSpeaker(region);
    region.querySelectorAll(SELECTORS.MARK).forEach((input) => {
        // When a page is reloaded, some browsers restore checkboxes as they were before.
        input.checked = input.defaultChecked;
    });
    region.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-action]');
        if (!button) {
            return;
        }
        const word = button.closest(SELECTORS.WORD);
        switch (button.dataset.action) {
            case 'wordlevel':
                region.querySelectorAll('[data-action="wordlevel"]').forEach((other) => setPressed(other, other === button));
                filterWords(region).catch(Notification.exception);
                break;
            case 'language':
                toggleLanguage(word, button);
                break;
            case 'samplelevel':
                toggleSampleLevel(word, button);
                break;
        }
    });
    region.addEventListener('change', (e) => {
        if (e.target.matches(SELECTORS.MARK)) {
            // The word stays where it is, even if it no longer matches the filter, until the filter is changed.
            saveMark(region, e.target);
        } else if (e.target.matches('[data-action="filtermark"]')) {
            filterWords(region).catch(Notification.exception);
        }
    });
    filterWords(region).catch(Notification.exception);
};
