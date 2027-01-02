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
 * the messages, and which words the student has used. In spoken conversations, the browser turns the student's speech into
 * text, which the student can correct. The server makes the audio of the AI's messages, or else the browser speaks them.
 *
 * @module     vocabgame_chat/chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString, getStrings} from 'core/str';
import {call, goTo} from 'mod_vocab/server';
import {canListen, hasAgreed, isFatal, isPrivate, listen, setAgreed, stopListening} from 'mod_vocab/listener';
import {init as initSpeaker, canSpeak, speak, stop, unlock} from 'mod_vocab/speaker';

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
        this.lang = region.dataset.wordlang;
        // For spoken conversations.
        this.cannottalk = false; // After an error that will happen again.
        this.listening = false;
        this.agreed = hasAgreed();
        this.audio = {}; // The number of a message => a promise of the URL of its audio, or "" if the browser speaks it.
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
     * Can the student speak, and not only type?
     *
     * @returns {Boolean}
     */
    canTalk() {
        return canListen() && !this.cannottalk;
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
        const {spoken, hastext} = this.state;
        const isnew = phase === 'new';
        const failed = !this.busy && !needspolicy && (waiting || error !== '');
        const ready = !isnew && !needspolicy;
        this.get('start').hidden = ready || this.busy || failed;
        this.get('talk').hidden = isnew;
        this.get('typing').hidden = !this.busy;
        this.get('error').hidden = !failed;
        this.get('form').hidden = phase !== 'open' || !ready || waiting || this.busy;
        this.region.querySelector('[data-action="finish"]').hidden = !canfinish;
        this.get('microphone').hidden = !spoken || !this.canTalk();
        this.get('hint').hidden = !spoken;
        this.setText('hint', this.canTalk() ? 'speakhint' : 'cannotlisten');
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
        all.slice(log.children.length).forEach((message) => log.append(this.createMessage(message, log.children.length)));
        if (hastext) {
            log.querySelectorAll('.vocabgame-chat-message').forEach((element) => this.showText(element));
        }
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
     * @param {Number} number the number of the message in the conversation, from 0.
     * @returns {HTMLElement}
     */
    createMessage({from, text}, number) {
        const isstudent = from === 'student';
        const element = document.createElement('div');
        element.className = 'vocabgame-chat-message' + (isstudent ? ' vocabgame-chat-student' : '');
        const name = document.createElement('span');
        name.className = 'vocabgame-chat-name';
        name.textContent = isstudent ? this.names.you : `${this.state.character} (${this.names.ai})`;
        const content = document.createElement('span');
        content.dataset.region = 'text';
        content.textContent = text;
        element.append(name, ' ', content);
        if (!isstudent && this.state.spoken) {
            content.hidden = true; // See show() and play().
            const buttons = this.get('messagebuttons').cloneNode(true);
            buttons.hidden = false;
            buttons.querySelectorAll('button').forEach((button) => {
                button.dataset.number = number;
            });
            element.append(...buttons.children);
        } else if (!isstudent) {
            const speaker = this.get('speaker').querySelector('[data-action="speak"]').cloneNode(true);
            Object.assign(speaker.dataset, {text, lang: this.region.dataset.wordlang, url: ''});
            speaker.hidden = !canSpeak(speaker);
            element.append(speaker);
        }
        return element;
    }

    /**
     * Show the text of a message, if it is hidden.
     *
     * @param {HTMLElement} element the message.
     */
    showText(element) {
        element.querySelector('[data-region="text"]').hidden = false;
        const button = element.querySelector('[data-action="showtext"]');
        if (button) {
            button.hidden = true;
        }
    }

    /**
     * Get the audio of a message of the AI, once.
     *
     * @param {Number} number
     * @returns {Promise<String>} its URL, or "" if the browser must speak the text.
     */
    getAudio(number) {
        if (!this.state.hasvoice) {
            return Promise.resolve('');
        }
        if (!this.audio[number]) {
            this.audio[number] = call('vocabgame_chat_voice', {
                attemptid: Number(this.region.dataset.attemptid),
                number,
            }).then(({mimetype, audio}) => {
                if (!audio) {
                    return '';
                }
                const bytes = Uint8Array.from(atob(audio), (character) => character.charCodeAt(0));
                return URL.createObjectURL(new Blob([bytes], {type: mimetype}));
            }).catch(() => ''); // The conversation can go on with the browser's voice.
        }
        return this.audio[number];
    }

    /**
     * Play a message of the AI in a spoken conversation.
     *
     * @param {Number} number
     */
    async play(number) {
        this.playing = number;
        const element = this.get('log').children[number];
        const button = element.querySelector('[data-action="play"]');
        const loading = element.querySelector('[data-region="loading"]');
        button.disabled = true;
        loading.hidden = false;
        const url = await this.getAudio(number);
        button.disabled = false;
        loading.hidden = true;
        Object.assign(button.dataset, {url, text: this.state.messages[number].text, lang: this.lang});
        if (!canSpeak(button)) {
            button.hidden = true;
            this.showText(element);
        } else if (this.playing === number && !this.listening) { // Not if the student did something else since.
            speak(button);
        }
    }

    /**
     * Stop the audio, including any that is still being made.
     */
    stopPlaying() {
        this.playing = -1;
        stop();
    }

    /**
     * Listen to the student, or stop listening. The text goes into the form, so that the student can check it. The first
     * time, they are told where the recording goes.
     */
    async talk() {
        if (this.listening) {
            stopListening();
            return;
        }
        if (this.busy) {
            return;
        }
        this.stopPlaying();
        const isprivate = await isPrivate(this.lang);
        if (!isprivate && !this.agreed) {
            this.get('privacy').hidden = false;
            this.get('privacy').querySelector('button').focus();
            return;
        }
        if (this.listening || this.busy) { // They clicked twice.
            return;
        }
        const input = this.get('input');
        const old = input.value;
        this.setListening(true);
        let hint = 'checkhint';
        try {
            const texts = await listen(this.lang, isprivate, (text) => {
                input.value = text;
            });
            input.value = this.chooseText(texts).substring(0, input.maxLength);
        } catch (error) {
            input.value = old;
            this.cannottalk = isFatal(error);
            hint = this.cannottalk ? 'cannotlisten' : 'nothingheard';
        }
        this.setListening(false);
        this.get('microphone').hidden = !this.canTalk();
        this.setText('hint', hint);
        if (hint === 'checkhint') {
            this.get('form').querySelector('[type="submit"]').focus();
        } else {
            this.focusForm();
        }
    }

    /**
     * Show whether the browser is listening.
     *
     * @param {Boolean} listening
     */
    setListening(listening) {
        this.listening = listening;
        this.region.classList.toggle('vocabgame-chat-listening', listening);
        this.get('input').readOnly = listening;
        this.region.querySelectorAll('[data-region="form"] [type="submit"], [data-action="finish"]').forEach((button) => {
            button.disabled = listening;
        });
        this.setText('microphonelabel', listening ? 'listening' : 'speak');
    }

    /**
     * Choose what the student probably said: one of the words that they still have to use is likely.
     *
     * @param {String[]} texts from the browser, most likely first.
     * @returns {String}
     */
    chooseText(texts) {
        const words = [...this.region.querySelectorAll('[data-word]')].map((item) => item.dataset.word)
            .filter((word) => !this.state.used.includes(word)).map((word) => word.toLowerCase());
        return texts.find((text) => words.some((word) => text.toLowerCase().includes(word))) || texts[0];
    }

    /**
     * The student knows where the recording goes, and wants to speak.
     */
    agree() {
        this.agreed = true;
        this.get('privacy').hidden = true;
        setAgreed();
        this.talk();
    }

    /**
     * Put the focus where the student can answer.
     */
    focusForm() {
        if (this.state.spoken && this.canTalk()) {
            this.get('microphone').querySelector('button').focus();
        } else {
            this.get('input').focus();
        }
    }

    /**
     * Tell the server what the student wants to do, and show the result.
     *
     * @param {String} action start, accept, say, retry or finish.
     * @param {String} text the message.
     * @param {Boolean} spoken when a conversation starts: whether the student wants to speak.
     */
    async send(action, text = '', spoken = false) {
        if (this.busy || this.listening) {
            return;
        }
        this.stopPlaying();
        if (spoken || this.state.spoken) {
            unlock();
        }
        this.get('privacy').hidden = true;
        const count = this.state.messages.length;
        this.busy = true;
        this.show(text);
        try {
            this.state = await call('vocabgame_chat_talk', {
                attemptid: Number(this.region.dataset.attemptid),
                step: this.state.step,
                action,
                text,
                spoken,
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
        const {messages} = this.state;
        if (this.state.spoken && messages.length > count && messages[messages.length - 1].from === 'ai') {
            this.play(messages.length - 1);
        }
        if (!this.get('form').hidden) {
            this.focusForm();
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
        const element = this.get(name);
        element.dataset.key = key;
        getString(key, 'vocabgame_chat', a).then((text) => {
            if (element.dataset.key === key) { // Not if it has changed since.
                element.textContent = text;
            }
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
            chat.send(action, '', element.dataset.spoken === '1');
        } else if (action === 'microphone') {
            chat.talk();
        } else if (action === 'agree') {
            chat.agree();
        } else if (action === 'play') {
            unlock();
            chat.play(Number(element.dataset.number));
        } else if (action === 'showtext') {
            chat.showText(element.closest('.vocabgame-chat-message'));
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
