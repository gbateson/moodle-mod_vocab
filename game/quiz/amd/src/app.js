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
 * Send the answers of a quiz in the Moodle app, where it has no session. On the website, its form is sent to play.php.
 *
 * The answers are also saved as the student goes, because it is easy to leave a page of the app.
 *
 * SpeakUp questions save their recordings themselves, with the app's token (see qtype_speakup/appframe). The answers are not
 * sent while one is being recorded or saved.
 *
 * @module     vocabgame_quiz/app
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import {call, getToken, goTo} from 'mod_vocab/server';

const COMPONENT = 'vocabgame_quiz';

/** How long to wait after an answer before saving it, in milliseconds, in case another one follows. */
const SAVE_DELAY = 2000;

/**
 * Get the fields of the questions, as the browser would send them.
 *
 * @param {HTMLFormElement} form
 * @returns {Object[]}
 */
const getAnswers = (form) => [...new FormData(form)].map(([name, value]) => ({name, value}));

/**
 * If there are SpeakUp questions on the page, let them use the app's token.
 *
 * @param {Function} [reload] shows the page again, when an answer has been marked.
 * @returns {Promise<Object|null>} the module qtype_speakup/appframe, or null if it is not needed.
 */
const startSpeakUp = async(reload) => {
    if (!document.getElementById('qtype_speakup-mobile') || !document.querySelector('.que.speakup')) {
        return null;
    }
    // SpeakUp may not be installed, so it is only loaded here.
    const speakup = await import('qtype_speakup/appframe');
    speakup.start(await getToken(), reload);
    return speakup;
};

/**
 * Start the results page, which is shown again when a SpeakUp answer has been marked.
 *
 * @param {String} url the address of the page.
 */
export const initResults = (url) => {
    startSpeakUp(() => goTo(url).catch(Notification.exception)).catch(Notification.exception);
};

/**
 * Start sending the answers.
 *
 * @param {String} formid
 */
export const init = (formid) => {
    const form = document.getElementById(formid);
    const buttons = form.querySelectorAll('[name="finish"], [name="save"]');
    const status = form.querySelector('[data-region="status"]');
    let saved = JSON.stringify(getAnswers(form));
    let sending = Promise.resolve();
    let timer = 0;
    let speakup = null;
    const speakupStarted = startSpeakUp().then((module) => {
        speakup = module;
        return module;
    });
    speakupStarted.catch(Notification.exception);

    // Each request waits for the one before, so that an old answer never replaces a new one.
    const send = (finish) => {
        clearTimeout(timer);
        const request = sending.then(async() => {
            const answers = getAnswers(form);
            const result = await call('vocabgame_quiz_save_answers', {attemptid: form.dataset.attemptid, answers, finish});
            saved = JSON.stringify(answers);
            return result.finished;
        });
        sending = request.catch(() => false);
        return request;
    };

    const sendAndGoOn = async(finish) => {
        const pending = new Pending('vocabgame_quiz/send');
        try {
            if (await send(finish)) {
                await goTo(form.dataset.resulturl);
                return true;
            }
            status.textContent = await getString('mobileanswerssaved', COMPONENT);
            status.className = 'alert alert-success';
            return false;
        } finally {
            pending.resolve();
        }
    };

    const press = async(finish) => {
        buttons.forEach((button) => {
            button.disabled = true;
        });
        try {
            await speakupStarted;
            // If something is being recorded, this asks the student whether to stop, and then waits until it is saved.
            const ready = !speakup || await speakup.prepareToLeave();
            if (ready && await sendAndGoOn(finish)) {
                return;
            }
        } catch (error) {
            Notification.exception(error);
        }
        buttons.forEach((button) => {
            button.disabled = false;
        });
    };
    buttons.forEach((button) => button.addEventListener('click', () => press(button.name === 'finish')));

    // Drag-and-drop questions change hidden fields, without an event, so look for changes after anything that is done.
    const check = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (speakup?.isWorking()) {
                check();
            } else if (!buttons[0].disabled && JSON.stringify(getAnswers(form)) !== saved) {
                status.textContent = '';
                status.className = '';
                // If this fails, e.g. because there is no connection, the answers are sent the next time.
                send(false).catch(() => false);
            }
        }, SAVE_DELAY);
    };
    ['change', 'input', 'click', 'pointerup', 'touchend', 'keyup'].forEach((type) => document.addEventListener(type, check));
    // A recording does not change the fields of its question, which only have the number of its file area.
    document.addEventListener('qtype_speakup/fileschanged', () => {
        saved = '';
        check();
    });
};
