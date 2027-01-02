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
 * A conversation with an AI (see templates/chat.mustache). The server keeps the conversation, and asks the AI. This shows
 * the messages, and which words the student has used.
 *
 * @module     vocabgame_chat/chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString, getStrings} from 'core/str';
import {call, goTo} from 'mod_vocab/server';
import {init as initSpeaker, canSpeak, stop} from 'mod_vocab/speaker';

/**
 * A conversation.
 */
class Chat {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.state = JSON.parse(region.dataset.state);
        this.busy = false;
        this.names = {ai: '', you: ''};
    }

    /**
     * Get a part of the page.
     *
     * @param {String} name its data-region.
     * @returns {HTMLElement}
     */
    get(name) {
        return this.region.querySelector(`[data-region="${name}"]`);
    }

    /**
     * Show the conversation as it was when the page was loaded.
     */
    async start() {
        const [ai, you] = await getStrings([
            {key: 'ai', component: 'vocabgame_chat'},
            {key: 'you', component: 'vocabgame_chat'},
        ]);
        this.names = {ai, you};
        this.show();
    }

    /**
     * Show the conversation.
     *
     * @param {String} unsent a message that is being sent.
     */
    show(unsent = '') {
        const {phase, situation, messages, used, turnsleft, canfinish, waiting, needspolicy, error, results} = this.state;
        const isnew = phase === 'new';
        const failed = !this.busy && !needspolicy && (waiting || error !== '');
        const ready = !isnew && !needspolicy;
        this.get('start').hidden = ready || this.busy || failed;
        this.get('talk').hidden = isnew;
        this.get('typing').hidden = !this.busy;
        this.get('error').hidden = !failed;
        this.get('form').hidden = phase !== 'open' || !ready || waiting || this.busy;
        this.region.querySelector('[data-action="finish"]').hidden = !canfinish;
        this.get('situation').textContent = situation;
        this.setText('turns', 'turnsleft', turnsleft);
        if (failed) {
            if (error) {
                this.get('errortext').textContent = error;
            } else {
                this.setText('errortext', 'errornoanswer');
            }
        }

        this.region.querySelectorAll('[data-word]').forEach((item) => {
            const isused = used.includes(item.dataset.word);
            item.classList.toggle('vocabgame-chat-used', isused);
            item.querySelector('[data-region="used"]').hidden = !isused;
        });

        // Only new messages are added, so that screen readers read only those.
        const log = this.get('log');
        const all = unsent === '' ? messages : [...messages, {from: 'student', text: unsent}];
        while (log.children.length > all.length) {
            log.lastElementChild.remove();
        }
        all.slice(log.children.length).forEach((message) => log.append(this.createMessage(message)));
        log.scrollTop = log.scrollHeight;

        if (results && this.get('summary').hidden) {
            this.get('results').innerHTML = results; // This is a template of the server.
            this.get('summary').hidden = false;
            this.get('summary').focus({preventScroll: true});
            this.get('summary').scrollIntoView({block: 'nearest'});
        }
    }

    /**
     * Create the element of a message.
     *
     * @param {Object} message
     * @param {String} message.from ai or student
     * @param {String} message.text
     * @returns {HTMLElement}
     */
    createMessage({from, text}) {
        const isstudent = from === 'student';
        const element = document.createElement('div');
        element.className = 'vocabgame-chat-message' + (isstudent ? ' vocabgame-chat-student' : '');
        const name = document.createElement('span');
        name.className = 'vocabgame-chat-name';
        name.textContent = isstudent ? this.names.you : `${this.state.character} (${this.names.ai})`;
        element.append(name, ' ', text);
        if (!isstudent) {
            const speaker = this.get('speaker').querySelector('[data-action="speak"]').cloneNode(true);
            Object.assign(speaker.dataset, {text, lang: this.region.dataset.wordlang, url: ''});
            speaker.hidden = !canSpeak(speaker);
            element.append(speaker);
        }
        return element;
    }

    /**
     * Tell the server what the student wants to do, and show the result.
     *
     * @param {String} action start, accept, say, retry or finish.
     * @param {String} text the message.
     */
    async send(action, text = '') {
        if (this.busy) {
            return;
        }
        this.busy = true;
        this.show(text);
        try {
            this.state = await call('vocabgame_chat_talk', {
                attemptid: Number(this.region.dataset.attemptid),
                step: this.state.step,
                action,
                text,
            });
            if (this.state.messages.some((message) => message.from === 'student' && message.text === text)) {
                this.get('input').value = '';
            }
        } catch (error) {
            // The student's message is still in the form, if the server did not get it.
            Notification.exception(error);
        }
        this.busy = false;
        if (this.state.needspolicy && !this.region.querySelector('[data-action="accept"]')) {
            // The policy must be accepted again. It is on a new page.
            goTo(this.region.querySelector('[data-action="newround"]').href).catch(Notification.exception);
            return;
        }
        this.show();
        if (!this.get('form').hidden) {
            this.get('input').focus();
        } else if (!this.get('error').hidden) {
            this.get('error').querySelector('button').focus();
        }
    }

    /**
     * Send the message that the student wrote.
     */
    submit() {
        const text = this.get('input').value.trim();
        if (text) {
            stop();
            this.send('say', text);
        } else {
            this.get('input').focus();
        }
    }

    /**
     * Put a string in an element.
     *
     * @param {String} name the element's data-region.
     * @param {String} key
     * @param {String|Number} a
     */
    setText(name, key, a) {
        getString(key, 'vocabgame_chat', a).then((text) => {
            this.get(name).textContent = text;
            return text;
        }).catch(Notification.exception);
    }
}

/**
 * Set up a conversation.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region) {
        return;
    }
    initSpeaker(region);
    const chat = new Chat(region);
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        const action = element ? element.dataset.action : '';
        if (['start', 'accept', 'finish', 'retry'].includes(action)) {
            chat.send(action);
        } else if (action === 'newround') {
            e.preventDefault();
            goTo(element.href).catch(Notification.exception);
        }
    });
    chat.get('form').addEventListener('submit', (e) => {
        e.preventDefault();
        chat.submit();
    });
    chat.get('input').addEventListener('keydown', (e) => {
        // Enter sends the message, but not while it chooses characters, e.g. of Japanese.
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            chat.submit();
        }
    });
    chat.start().catch(Notification.exception);
};
