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
 * Play a round of "How do you say that?" (see templates/say.mustache). Students say, or type, each sentence. The server
 * compares it with the sentence, and says which of its words were heard (see classes/external/reply.php).
 *
 * @module     vocabgame_say/say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';
import {canListen, isFatal, isPrivate, listen, stopListening} from 'mod_vocab/listener';
import {call, goTo} from 'mod_vocab/server';
import {init as initSpeaker, canSpeak, speak, stop} from 'mod_vocab/speaker';

/** Where the browser remembers that the student knows where the recordings go. */
const STORAGE_KEY = 'vocabgame_say_privacy';

/**
 * Has the student said OK to the note about the recordings?
 *
 * @returns {Boolean}
 */
const hasAgreed = () => {
    try {
        return localStorage.getItem(STORAGE_KEY) === '1';
    } catch (error) {
        return false; // Some browsers store nothing in frames.
    }
};

/**
 * A round of the game.
 */
class Round {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.words = [...region.querySelectorAll('[data-region="word"]')];
        this.lang = region.dataset.wordlang;
        this.attemptid = Number(region.dataset.attemptid);
        this.quicktime = 1000 * Number(region.dataset.quicktime);
        this.speaking = region.dataset.speaking === '1'; // Whether the student speaks or types.
        this.agreed = hasAgreed();
        this.word = null;
        this.state = null;
        this.busy = false;
        this.listening = false;
        this.quickcount = 0;
        this.quick = false; // Whether the student started quickly with this sentence.
        this.starttime = 0; // When the sentence was shown, or 0 after the student has started.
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
     * Show the next sentence, or the summary if there are no more.
     *
     * @param {Boolean} focus whether to move the focus to the sentence.
     */
    showNextWord(focus) {
        stop();
        this.word = this.words.find((word) => word.dataset.answer === '');
        this.words.forEach((word) => {
            word.hidden = word !== this.word;
        });
        if (!this.word) {
            this.showSummary();
            return;
        }
        this.state = JSON.parse(this.word.dataset.state);
        this.quick = false;
        this.get('input').value = '';
        this.setText('count', 'sentencesleft', this.words.filter((word) => word.dataset.answer === '').length);
        this.showMessage('');
        this.showState();
        this.startTimer();
        if (focus) {
            this.word.focus();
        }
        const speaker = this.word.querySelector('[data-region="prompt"] [data-action="speak"]');
        if (speaker && !canSpeak(speaker)) {
            this.showPrompt();
        } else if (speaker && focus) {
            // Browsers only speak after the student has clicked on the page.
            speak(speaker);
        }
    }

    /**
     * Show the text of a prompt that is spoken.
     */
    showPrompt() {
        this.word.querySelector('[data-region="prompttext"]').hidden = false;
        this.word.querySelector('[data-action="showprompt"]').hidden = true;
    }

    /**
     * Show how much time there is for a quick start. It is only for fun: there is no limit.
     */
    startTimer() {
        const bar = this.get('timer');
        bar.hidden = !this.quicktime || this.state.step > 0;
        this.starttime = bar.hidden ? 0 : Date.now();
        // The animation starts again if the element is replaced.
        bar.replaceChildren(bar.firstElementChild.cloneNode());
        bar.firstElementChild.style.animationDuration = `${this.quicktime}ms`;
    }

    /**
     * The student has started to speak or type.
     */
    stopTimer() {
        if (this.starttime) {
            this.quick = Date.now() - this.starttime <= this.quicktime;
            this.starttime = 0;
            this.get('timer').hidden = true;
        }
    }

    /**
     * Show a message under the sentence.
     *
     * @param {String} key a string of this game, or "" for no message.
     * @param {String|Number|Object} a
     */
    showMessage(key, a) {
        if (key) {
            this.setText('message', key, a);
        } else {
            this.showText('');
        }
    }

    /**
     * Show a text under the sentence, instead of any message.
     *
     * @param {String} text
     */
    showText(text) {
        const element = this.get('message');
        element.dataset.key = ''; // A message that is still being loaded is not shown.
        element.textContent = text;
    }

    /**
     * Show what the student can do now, and the words that were heard.
     */
    showState() {
        const {done, triesleft, canbemisheard, step, parts} = this.state;
        const canspeak = this.region.dataset.speaking === '1' && canListen();
        const speaking = this.speaking && canspeak;
        const canreply = !done && triesleft > 0;
        const asking = this.get('privacy').dataset.asking === '1';

        this.get('privacy').hidden = !canreply || !speaking || !asking;
        this.get('microphone').hidden = !canreply || !speaking || asking;
        this.get('form').hidden = !canreply || speaking;
        this.region.querySelector('[data-action="type"]').hidden = !canreply || !speaking || this.listening;
        this.region.querySelector('[data-action="talk"]').hidden = !canreply || speaking || !canspeak;
        this.region.querySelector('[data-action="misheard"]').hidden = !canbemisheard || this.listening;
        this.region.querySelector('[data-action="giveup"]').hidden = done || this.listening;
        this.get('answer').hidden = !done;
        this.get('microphone').classList.toggle('vocabgame-say-listening', this.listening);

        // The sentence, with a gap for each word that was not heard.
        const sentence = this.get('sentence');
        sentence.hidden = !step;
        sentence.replaceChildren(...parts.flatMap(({text, space, heard, target}) => {
            const element = document.createElement(target ? 'strong' : 'span');
            element.textContent = text || '___';
            element.className = heard ? 'vocabgame-say-heard' : (text ? 'vocabgame-say-missed' : 'vocabgame-say-gap');
            return [element, space ? ' ' : ''];
        }));
    }

    /**
     * Tell the server what the student did, and show the result.
     *
     * @param {String} action reply, misheard or giveup.
     * @param {String[]} texts
     * @param {Boolean} spoken
     */
    async send(action, texts = [], spoken = false) {
        if (this.busy || !this.word) {
            return;
        }
        this.busy = true;
        try {
            this.state = await call('vocabgame_say_reply', {
                attemptid: this.attemptid,
                wordinstanceid: Number(this.word.dataset.wordinstanceid),
                step: this.state.step,
                action,
                texts,
                spoken,
            });
            if (this.state.done) {
                this.finishWord();
            } else {
                this.showResult(action);
            }
        } catch (error) {
            Notification.exception(error);
        }
        this.busy = false;
    }

    /**
     * Show the result of something that did not finish the sentence.
     *
     * @param {String} action
     */
    showResult(action) {
        const {reply, triesleft} = this.state;
        this.showState();
        if (action === 'misheard') {
            this.showMessage('misheardagain');
        } else {
            this.showMessage(triesleft ? 'notquite' : 'notquitelast', reply);
        }
        this.focusReply();
    }

    /**
     * Move the focus to what the student uses next.
     */
    focusReply() {
        if (!this.get('form').hidden) {
            this.get('input').focus();
            this.get('input').select();
        } else {
            const button = [...this.region.querySelectorAll('[data-region="controls"] button')].find((item) => item.offsetParent);
            if (button) {
                button.focus();
            }
        }
    }

    /**
     * Show the whole sentence, with its meaning, and say it.
     */
    finishWord() {
        const {passed, answer, reply} = this.state;
        this.word.dataset.answer = passed ? '1' : '0';
        this.word.dataset.word = answer.word;
        const quick = passed && this.quick;
        this.quickcount += quick ? 1 : 0;
        this.showState();
        this.get('answerword').textContent = answer.word;
        this.get('gloss').textContent = answer.gloss;
        this.get('definition').textContent = answer.definition;
        this.get('translation').textContent = answer.translation;
        this.get('reply').hidden = !reply;
        this.setText('reply', 'youranswer', reply);
        const speaker = this.get('answer').querySelector('[data-action="speak"]');
        speaker.hidden = true;
        if (answer.audio) {
            Object.assign(speaker.dataset, answer.audio);
            speaker.hidden = !canSpeak(speaker);
        }
        if (!speaker.hidden) {
            speak(speaker);
        }
        getString(passed ? (quick ? 'rightquick' : 'right') : 'wrong', 'vocabgame_say').then((text) => {
            // The focus goes there when the text is complete, so that screen readers read all of it.
            this.showText(text);
            this.get('result').focus();
            return text;
        }).catch(Notification.exception);
    }

    /**
     * Listen to the student, or stop listening. The first time, they are told where the recording goes.
     */
    async talk() {
        if (this.listening) {
            stopListening();
            return;
        }
        if (this.busy) {
            return;
        }
        this.busy = true;
        this.stopTimer();
        stop();
        const isprivate = await isPrivate(this.lang);
        if (!isprivate && !this.agreed) {
            this.busy = false;
            this.get('privacy').dataset.asking = '1';
            this.showState();
            this.focusReply();
            return;
        }
        this.listening = true;
        this.showState();
        this.setText('microphonelabel', 'listening');
        this.showMessage('');
        let texts = [];
        try {
            texts = await listen(this.lang, isprivate, (text) => this.showText(text));
        } catch (error) {
            if (isFatal(error)) {
                this.speaking = false;
            }
            this.showMessage(isFatal(error) ? 'cannotlisten' : 'nothingheard');
        }
        this.listening = false;
        this.busy = false;
        this.setText('microphonelabel', 'speak');
        this.showState();
        if (texts.length) {
            await this.send('reply', texts, true);
        } else {
            this.focusReply();
        }
    }

    /**
     * The student knows where the recording goes, and wants to speak.
     */
    agree() {
        this.agreed = true;
        this.get('privacy').dataset.asking = '';
        try {
            localStorage.setItem(STORAGE_KEY, '1');
        } catch (error) {
            // They are told again on the next page.
        }
        this.talk();
    }

    /**
     * Change between speaking and typing.
     *
     * @param {Boolean} speaking
     */
    setSpeaking(speaking) {
        if (this.listening || this.busy) {
            return;
        }
        this.speaking = speaking;
        this.get('privacy').dataset.asking = '';
        this.showState();
        this.focusReply();
    }

    /**
     * Send what the student typed.
     */
    submit() {
        const text = this.get('input').value.trim();
        if (text) {
            this.send('reply', [text]);
        } else {
            this.get('input').focus();
        }
    }

    /**
     * Show how many sentences were right, and the words that were not.
     */
    showSummary() {
        const missed = this.words.filter((word) => word.dataset.answer === '0');
        this.get('game').hidden = true;
        this.setText('score', 'roundscore', {right: this.words.length - missed.length, total: this.words.length});
        this.get('quickscore').hidden = !this.quickcount;
        this.setText('quickscore', 'quickscore', this.quickcount);
        this.get('missed').hidden = !missed.length;
        this.get('missed').querySelector('ul').replaceChildren(...missed.map((word) => {
            const item = document.createElement('li');
            item.textContent = word.dataset.word;
            return item;
        }));
        this.get('summary').hidden = false;
        this.get('summary').focus();
    }

    /**
     * Put a string in an element.
     *
     * @param {String} name the element's data-region.
     * @param {String} key
     * @param {String|Number|Object} a
     */
    setText(name, key, a) {
        const element = this.get(name);
        element.dataset.key = key;
        getString(key, 'vocabgame_say', a).then((text) => {
            if (element.dataset.key === key) { // Not if it has changed since.
                element.textContent = text;
            }
            return text;
        }).catch(Notification.exception);
    }
}

/**
 * Set up a round of the game.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region) {
        return;
    }
    initSpeaker(region);
    const round = new Round(region);
    const actions = {
        talk: () => (round.speaking ? round.talk() : round.setSpeaking(true)),
        microphone: () => round.talk(),
        agree: () => round.agree(),
        type: () => round.setSpeaking(false),
        showprompt: () => round.showPrompt(),
        misheard: () => round.send('misheard'),
        giveup: () => round.send('giveup'),
        next: () => round.showNextWord(true),
    };
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        const action = element ? element.dataset.action : '';
        if (action === 'newround') {
            e.preventDefault();
            goTo(element.href).catch(Notification.exception);
        } else if (actions[action]) {
            actions[action]();
        }
    });
    round.get('form').addEventListener('submit', (e) => {
        e.preventDefault();
        round.submit();
    });
    // This is not in the template, because HTML validators do not know it.
    round.get('input').setAttribute('autocorrect', 'off');
    round.get('input').addEventListener('input', () => round.stopTimer());
    round.showNextWord(false);
};
