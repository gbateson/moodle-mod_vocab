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
 * A live spoken conversation with an AI (see templates/talk.mustache). The server plans it, opens it and assesses it. The
 * sound goes directly between this page and the AI (see vocabgame_talk/services).
 *
 * @module     vocabgame_talk/talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString, getStrings} from 'core/str';
import {call, callOnExit, goTo} from 'mod_vocab/server';
import {getService} from 'vocabgame_talk/services';
import Volume from 'vocabgame_talk/volume';

/** When so many seconds are left, the AI is told to say goodbye. */
const WRAP_UP = 25;

/** For the last seconds, the bar is red. */
const LAST = 10;

/** The seconds after the time limit in which the last sentence can be finished. The AI bridge allows 15. */
const EXTRA = 8;

/** A pause of so many milliseconds is the end of a sentence. */
const PAUSE = 1200;

/** When it has been quiet for so many milliseconds after the goodbye, the conversation is over. */
const QUIET = 6000;

/** How long to wait for the AI to end the conversation, in milliseconds. */
const CLOSE_TIMEOUT = 5000;

/** How long to wait for the connection, in milliseconds. */
const START_TIMEOUT = 30000;

/** Where the browser keeps what was said, while the page is loaded again. */
const STORAGE_KEY = 'vocabgame_talk/report';

/**
 * Show a time.
 *
 * @param {Number} seconds
 * @returns {String} e.g. 2:05
 */
const formatTime = (seconds) => `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`;

/**
 * The page of a conversation.
 */
class Talk {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.state = JSON.parse(region.dataset.state);
        this.attemptid = Number(region.dataset.attemptid);
        this.busy = false;
        this.live = null; // The conversation, while there is one.
        this.hidetext = region.dataset.hidetext === '1';
        this.names = {ai: '', student: ''};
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
        const [ai, student] = await getStrings([
            {key: 'ai', component: 'vocabgame_talk'},
            {key: 'you', component: 'vocabgame_talk'},
        ]);
        this.names = {ai, student};
        this.show();
        const report = this.takeKept();
        if (report && this.state.phase === 'ready') {
            await this.update(() => call('vocabgame_talk_finish', report));
        }
        if (this.state.phase === 'finishing' && !this.state.needspolicy) {
            // The page was closed before the results came.
            this.act('assess');
        }
    }

    /**
     * Show the page.
     */
    show() {
        const {phase, situation, character, secondsleft, canstart, needspolicy, error, results, used} = this.state;
        const islive = this.live !== null;
        const isready = phase === 'ready' && !this.busy && !islive;
        this.get('start').hidden = this.busy || (phase !== 'new' && !(needspolicy && phase === 'finishing'));
        this.get('situation').hidden = phase === 'new';
        this.get('situationtext').textContent = situation;
        this.get('character').textContent = character;
        this.get('ready').hidden = !isready;
        this.get('live').hidden = !islive;
        this.get('waiting').hidden = !this.busy || islive;
        this.get('error').hidden = error === '' || this.busy || islive;
        this.get('errortext').textContent = error;
        this.region.querySelector('[data-action="assess"]').hidden = phase !== 'finishing';
        this.region.querySelector('[data-action="talk"]').disabled = !canstart;
        this.get('left').hidden = secondsleft < 0;
        if (secondsleft >= 0) {
            this.setText('left', canstart ? 'timelefttoday' : 'notimelefttoday', formatTime(secondsleft));
        }
        if (!islive) {
            this.showUsed(used);
        }
        if (results && this.get('summary').hidden) {
            this.get('lines').replaceChildren(...this.state.messages.map(({from, text}) => this.createLine(from, text)));
            this.get('transcript').append(this.get('lines'));
            this.get('lines').hidden = false;
            this.get('results').innerHTML = results; // This is a template of the server.
            const again = this.region.querySelector('[data-action="again"]');
            again.disabled = !canstart;
            this.get('summary').hidden = false;
            this.get('summary').focus({preventScroll: true});
            this.get('summary').scrollIntoView({block: 'nearest'});
        }
    }

    /**
     * Show which words have been used.
     *
     * @param {String[]} used
     */
    showUsed(used) {
        this.region.querySelectorAll('[data-word]').forEach((item) => {
            const isused = used.includes(item.dataset.word);
            item.classList.toggle('vocabgame-talk-used', isused);
            item.querySelector('[data-region="used"]').hidden = !isused;
        });
    }

    /**
     * Create the element of what someone said.
     *
     * @param {String} from ai or student
     * @param {String} text
     * @returns {HTMLElement}
     */
    createLine(from, text) {
        const line = document.createElement('div');
        line.className = `vocabgame-talk-line vocabgame-talk-${from}`;
        const name = document.createElement('span');
        name.className = 'vocabgame-talk-name';
        name.textContent = from === 'ai' ? `${this.state.character} (${this.names.ai})` : this.names.student;
        const content = document.createElement('span');
        content.textContent = text;
        line.append(name, ' ', content);
        return line;
    }

    /**
     * Ask the server for something, and show the result.
     *
     * @param {Function} ask returns a promise of the new state.
     */
    async update(ask) {
        if (this.busy) {
            return;
        }
        this.busy = true;
        this.show();
        try {
            this.state = await ask();
        } catch (error) {
            Notification.exception(error);
            if (this.state.phase === 'finishing' && this.state.error === '') {
                this.state.error = await getString('errornoanswer', 'vocabgame_talk');
            }
        }
        if (this.state.reload || (this.state.needspolicy && !this.region.querySelector('[data-action="accept"]'))) {
            // There is another conversation, or the policy must be accepted again. It is on a new page.
            goTo(this.region.dataset.playurl).catch(Notification.exception);
            return;
        }
        this.busy = false;
        this.show();
        if (!this.get('ready').hidden) {
            this.region.querySelector('[data-action="talk"]').focus();
        }
    }

    /**
     * Do something before or after the conversation.
     *
     * @param {String} action see \vocabgame_talk\game::ACTIONS.
     */
    act(action) {
        const {step} = this.state;
        return this.update(() => call('vocabgame_talk_act', {attemptid: this.attemptid, step, action}));
    }

    /**
     * Show an error.
     *
     * @param {String} key
     */
    async showError(key) {
        this.state.error = await getString(key, 'vocabgame_talk');
        this.show();
    }

    /**
     * Start to talk.
     */
    async talk() {
        if (this.live || this.busy) {
            return;
        }
        const Service = getService(this.region.dataset.service);
        if (!Service || !navigator.mediaDevices || !window.AudioContext) {
            this.showError('errorbrowser');
            return;
        }
        const live = {messages: [], open: {}, microphone: null, until: 0, seconds: 0, goodbye: 0, closing: null};
        this.live = live;
        this.state.error = '';
        this.get('bar').hidden = true;
        this.get('time').textContent = '';
        this.get('lines').replaceChildren();
        this.get('lines').hidden = this.hidetext;
        this.region.querySelector('[data-action="stop"]').disabled = false;
        this.setText('status', 'allowmicrophone');
        this.show();
        // What comes late, from a conversation that is over, does not count.
        const ifLive = (callback) => (...args) => this.live === live && callback(...args);
        try {
            live.microphone = await navigator.mediaDevices.getUserMedia({
                audio: {echoCancellation: true, noiseSuppression: true},
            });
        } catch (error) {
            this.end('errormicrophone');
            return;
        }
        if (this.live !== live) { // The student has stopped it.
            live.microphone.getTracks().forEach((track) => track.stop());
            return;
        }
        this.setText('status', 'connecting');
        live.closing = setTimeout(ifLive(() => this.end('errorconnection')), START_TIMEOUT);
        try {
            live.service = new Service({
                onStarted: ifLive(() => this.started()),
                onText: ifLive((who, text) => this.addText(who, text)),
                onSound: ifLive((stream) => this.addSound(stream)),
                onEnded: ifLive((error) => this.end(error || !live.until ? 'errorconnection' : '')),
            });
            await live.service.open(live.microphone, async(offer) => {
                const {answer, seconds, error} = await call('vocabgame_talk_open', {attemptid: this.attemptid, offer});
                if (error) {
                    throw Object.assign(new Error(error), {isknown: true});
                }
                live.seconds = seconds;
                live.isopen = true;
                return answer;
            });
        } catch (error) {
            if (this.live === live) {
                this.end('errorconnection', error.isknown ? error.message : '');
            } else if (live.isopen) {
                this.finish(live); // The student stopped it while it was opened.
            }
        }
    }

    /**
     * The AI is connected.
     */
    started() {
        const live = this.live;
        if (live.until) {
            return;
        }
        clearTimeout(live.closing);
        live.closing = null;
        live.until = performance.now() + live.seconds * 1000;
        this.get('bar').hidden = false;
        this.setText('status', 'talknow');
        live.timer = setInterval(() => this.showTime(), 250);
        this.showTime();
    }

    /**
     * Play the AI's voice, and listen who is speaking.
     *
     * @param {MediaStream} stream
     */
    addSound(stream) {
        const audio = this.get('audio');
        audio.srcObject = stream;
        audio.play().catch(() => this.showError('errorsound'));
        this.live.volume = new Volume(this.live.microphone, stream);
    }

    /**
     * Show what someone says. The text comes in pieces, and the two can speak at the same time.
     *
     * @param {String} who ai or student
     * @param {String} text
     */
    addText(who, text) {
        const {messages, open} = this.live;
        const now = performance.now();
        // "Mm-hm" does not cut what the other one is saying. A pause does, if the other one has spoken since.
        let current = open[who];
        if (!current || (now - current.time > 1500 && current.message !== messages[messages.length - 1])) {
            const message = {from: who, text: ''};
            const line = this.createLine(who, '');
            messages.push(message);
            this.get('lines').append(line);
            current = {message, line};
            open[who] = current;
        }
        // Some services leave out the space between two sentences.
        const isjoined = /[.!?]$/.test(current.message.text) && /^\p{L}/u.test(text);
        current.time = now;
        current.message.text += (isjoined ? ' ' : '') + text;
        current.line.lastElementChild.textContent = current.message.text;
        this.get('lines').scrollTop = this.get('lines').scrollHeight;
        if (who === 'student') {
            this.showUsed(this.findUsed());
        }
    }

    /**
     * Find the words that the student has said.
     *
     * @returns {String[]}
     */
    findUsed() {
        const text = this.live.messages.filter(({from}) => from === 'student').map((message) => message.text).join(' ');
        return [...this.region.querySelectorAll('[data-word]')].filter((item) => JSON.parse(item.dataset.forms).some((form) => {
            const escaped = form.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            // In languages that are written without spaces, a word can be in the middle of a text.
            const isunspaced = /[\u0e00-\u0eff\u3040-\u30ff\u3400-\u9fff]/.test(form);
            return new RegExp(isunspaced ? escaped : `(^|[^\\p{L}])${escaped}($|[^\\p{L}])`, 'iu').test(text);
        })).map((item) => item.dataset.word);
    }

    /**
     * Show the time that is left, and end the conversation when it is over, but not in the middle of a sentence.
     */
    showTime() {
        const live = this.live;
        const now = performance.now();
        const left = (live.until - now) / 1000;
        const quiet = live.volume ? live.volume.getQuietTime() : 0;
        const bar = this.get('bar');
        this.get('time').textContent = formatTime(Math.max(0, Math.ceil(left)));
        bar.firstElementChild.style.width = `${Math.min(100, Math.max(0, 100 * left / live.seconds))}%`;
        bar.classList.toggle('vocabgame-talk-soon', left <= WRAP_UP && left > LAST);
        bar.classList.toggle('vocabgame-talk-last', left <= LAST);
        if (left <= WRAP_UP && !live.goodbye) {
            live.goodbye = now;
            this.setText('status', 'nearlyover');
            // If this fails, the conversation ends without a goodbye.
            call('vocabgame_talk_wrap_up', {attemptid: this.attemptid}).catch(() => false);
        } else if (left <= -EXTRA || (left <= 0 && quiet > PAUSE)) {
            this.stop();
        } else if (live.goodbye && live.volume && live.volume.last.ai > live.goodbye + 2000 && quiet > QUIET) {
            this.stop();
        }
    }

    /**
     * End the conversation. The AI first sends the last words.
     */
    stop() {
        const live = this.live;
        if (!live || live.isstopped) {
            return;
        }
        if (!live.until) {
            this.end(''); // It has not started yet.
            return;
        }
        live.isstopped = true;
        clearInterval(live.timer);
        this.region.querySelector('[data-action="stop"]').disabled = true;
        this.setText('status', 'ending');
        live.closing = setTimeout(() => this.live === live && this.end(''), CLOSE_TIMEOUT);
        live.service.close();
    }

    /**
     * The conversation is over.
     *
     * @param {String} key of an error, or "".
     * @param {String} text of an error, instead of the key.
     */
    async end(key, text = '') {
        const live = this.live;
        this.live = null;
        clearInterval(live.timer);
        clearTimeout(live.closing);
        if (live.volume) {
            live.volume.stop();
        }
        if (live.microphone) {
            live.microphone.getTracks().forEach((track) => track.stop());
        }
        if (live.service) {
            live.service.disconnect();
        }
        this.get('audio').srcObject = null;
        if (live.isopen) {
            await this.finish(live); // Even if nothing was said, so that only the time that was used counts.
            if (this.state.phase === 'finishing') {
                await this.act('assess');
                return;
            }
        }
        if (text) {
            this.state.error = text;
            this.show();
        } else if (key) {
            await this.showError(key);
        } else {
            this.show();
        }
    }

    /**
     * Get what the server needs to know about a conversation.
     *
     * @param {Object} live
     * @returns {Object}
     */
    getReport(live) {
        return {
            attemptid: this.attemptid,
            messages: live.messages.map(({from, text}) => ({from, text})),
            waits: live.volume ? live.volume.waits : [],
        };
    }

    /**
     * Tell the server that a conversation is over, and what was said.
     *
     * @param {Object} live
     */
    async finish(live) {
        const send = () => call('vocabgame_talk_finish', this.getReport(live));
        // What was said is only here, so try twice.
        await this.update(() => send().catch(send));
    }

    /**
     * The page is closed. What was said is kept, and the results come when the student returns.
     */
    exit() {
        if (this.live && this.live.isopen) {
            const report = this.getReport(this.live);
            callOnExit('vocabgame_talk_finish', report);
            try {
                window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({step: this.state.step, report}));
            } catch (error) {
                // There is no storage, e.g. in some frames.
            }
            this.live.service.disconnect();
        }
    }

    /**
     * Get what was said when this page was closed, if the server may not have it yet: a page that is loaded again can be
     * faster than the request of the old one. It does not matter if the server gets it twice.
     *
     * @returns {Object|null}
     */
    takeKept() {
        try {
            const kept = JSON.parse(window.sessionStorage.getItem(STORAGE_KEY));
            window.sessionStorage.removeItem(STORAGE_KEY);
            return kept && kept.report.attemptid === this.attemptid && kept.step === this.state.step ? kept.report : null;
        } catch (error) {
            return null;
        }
    }

    /**
     * Show or hide the text of what is said.
     */
    toggleText() {
        this.hidetext = !this.hidetext;
        this.get('lines').hidden = this.hidetext;
        this.get('lines').scrollTop = this.get('lines').scrollHeight;
        this.setText('textlabel', this.hidetext ? 'showtext' : 'hidetextnow');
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
        getString(key, 'vocabgame_talk', a).then((text) => {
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
    const talk = new Talk(region);
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        const action = element ? element.dataset.action : '';
        if (['prepare', 'accept', 'assess', 'again', 'skip'].includes(action)) {
            talk.act(action);
        } else if (action === 'talk') {
            talk.talk();
        } else if (action === 'stop') {
            talk.stop();
        } else if (action === 'text') {
            talk.toggleText();
        } else if (action === 'newround') {
            e.preventDefault();
            goTo(element.href).catch(Notification.exception);
        }
    });
    window.addEventListener('pagehide', () => talk.exit());
    talk.start().catch(Notification.exception);
};
