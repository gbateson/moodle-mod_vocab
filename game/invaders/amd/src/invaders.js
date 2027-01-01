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
 * Play a round of "Word Invaders" (see templates/invaders.mustache). Each word has a wave: its clue, and a few words that
 * fall. Students shoot the word that matches the clue, by clicking it, or with the arrow keys and Enter.
 *
 * The first shot is sent to the server straight away, and is the only one that is scored. A wrong word is not hurt, and
 * the student can shoot again. A word that was missed comes back at the end of the round, until it is shot first.
 *
 * @module     vocabgame_invaders/invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';
import Answers from 'mod_vocab/answers';
import {goTo} from 'mod_vocab/server';
import {init as initSpeaker, canSpeak, speak, stop} from 'mod_vocab/speaker';

const COMPONENT = 'vocabgame_invaders';

/** How long the words take to fall, in seconds, for each speed. With "still", they do not fall. */
const SECONDS = {still: 0, slow: 24, normal: 15, fast: 9};

/** More time for each character of the clue, in seconds, so that there is time to read it. */
const SECONDS_PER_CHARACTER = 0.05;

/** After each right shot in a row, the next words fall faster: this part of the time is taken off, up to a limit. */
const STREAK_FASTER = 0.05;
const MAX_STREAK = 6;

/** After a wrong shot, the words drop by this part of the way. */
const DROP = 0.12;

/** The points for a word, for shooting it at the top, and for each right shot before it. */
const POINTS = 10;
const HEIGHT_POINTS = 10;
const STREAK_POINTS = 2;

/** How long a shot takes, in milliseconds. */
const SHOT_TIME = 220;

/** How long the meaning of a word is shown after a right shot, in milliseconds. Otherwise, students press "Continue". */
const MEANING_TIME = 2000;

/** Where the speed that the student chose is kept. */
const SPEED_KEY = 'vocabgame_invaders_speed';

const sleep = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

/**
 * The first shot for each word.
 */
class Shots extends Answers {
    /**
     * Get a shot as the web service function wants it.
     *
     * @param {Number} wordinstanceid
     * @param {Number} shot the word that was shot, or 0 if the words landed.
     * @returns {Object}
     */
    exportAnswer(wordinstanceid, shot) {
        return {wordinstanceid, shot};
    }
}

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
        this.invaders = [...region.querySelectorAll('[data-action="shoot"]')];
        this.queue = this.words.filter((word) => word.dataset.answer === '');
        this.shots = new Shots('vocabgame_invaders_save_answers', region.dataset.attemptid);
        // "ready" (before the start), "falling", "shooting" or "meaning".
        this.state = 'ready';
        this.paused = true;
        this.points = 0;
        this.streak = 0;
        this.fallen = 0;
        this.speed = region.querySelector('[data-action="speed"]');
        this.loadSpeed();
        this.showBar();
        this.fall = this.fall.bind(this);
    }

    /**
     * Find an element of the round.
     *
     * @param {String} name its data-region.
     * @returns {HTMLElement}
     */
    get(name) {
        return this.region.querySelector(`[data-region="${name}"]`);
    }

    /**
     * Use the speed that the student chose before. Words do not fall if the device is set to show less movement.
     */
    loadSpeed() {
        let speed = null;
        try {
            speed = window.localStorage.getItem(SPEED_KEY);
        } catch (error) {
            // The browser does not allow storage, so nothing is remembered.
        }
        if (!speed && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            speed = 'still';
        }
        if (speed in SECONDS) {
            this.speed.value = speed;
        }
    }

    /**
     * Keep the speed that the student chose.
     */
    saveSpeed() {
        try {
            window.localStorage.setItem(SPEED_KEY, this.speed.value);
        } catch (error) {
            // See loadSpeed().
        }
    }

    /**
     * Start the round, or go on after a pause.
     */
    start() {
        this.get('menu').hidden = true;
        this.get('paused').hidden = false;
        this.region.querySelector('[data-action="pause"]').disabled = false;
        this.paused = false;
        if (this.state === 'ready') {
            this.get('instructions').hidden = true;
            this.startWave();
        } else if (this.state === 'falling') {
            this.startFalling();
            this.focusInvader();
        }
    }

    /**
     * Stop the words until the student goes on. They only fall while the student can shoot.
     */
    pause() {
        if (this.state !== 'falling' || this.paused) {
            return;
        }
        stop();
        this.paused = true;
        this.get('menu').hidden = false;
        this.region.querySelector('[data-action="pause"]').disabled = true;
        const button = this.region.querySelector('[data-action="start"]');
        getString('resume', COMPONENT).then((text) => {
            button.textContent = text;
            return text;
        }).catch(Notification.exception);
        button.focus({preventScroll: true});
    }

    /**
     * Show the next word's clue, and let the words fall.
     */
    startWave() {
        this.word = this.queue.shift();
        if (!this.word) {
            this.showSummary();
            return;
        }
        this.words.forEach((word) => {
            word.hidden = word !== this.word;
        });
        this.missed = false;
        this.word.querySelector('[data-region="meaning"]').hidden = true;
        this.showClue();

        const choices = JSON.parse(this.word.dataset.choices);
        this.targetid = choices[0].id;
        this.shuffle(choices);
        this.invaders.forEach((invader, i) => {
            const choice = choices[i];
            invader.className = 'vocabgame-invaders-invader';
            invader.removeAttribute('aria-disabled');
            invader.hidden = !choice;
            invader.dataset.id = choice ? choice.id : '';
            invader.querySelector('[data-region="label"]').textContent = choice ? choice.word : '';
        });
        this.get('group').hidden = false;
        this.get('ship').classList.remove('vocabgame-invaders-hurt');
        this.fallen = 0;
        this.state = 'falling';
        this.showBar();
        this.startFalling();
        this.focusInvader();
    }

    /**
     * Put a list in a random order.
     *
     * @param {Array} list
     */
    shuffle(list) {
        for (let i = list.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [list[i], list[j]] = [list[j], list[i]];
        }
    }

    /**
     * Show the clue. If it is audio, play it. A browser that cannot play it shows the other clue.
     */
    showClue() {
        const clues = [...this.word.querySelectorAll('[data-region="clue"]')];
        const clue = clues.find((item) => {
            const speaker = item.querySelector('[data-action="speak"]');
            return !speaker || canSpeak(speaker);
        });
        clues.forEach((item) => {
            item.hidden = item !== clue;
        });
        const text = clue.querySelector('[lang]').textContent;
        this.cluelength = text.length;
        // Screen readers read this, and then the words, as they get the focus.
        this.get('status').textContent = text;
        const speaker = clue.querySelector('[data-action="speak"]');
        if (speaker) {
            speak(speaker);
        }
    }

    /**
     * Move the focus to the first word that can be shot, for the keyboard.
     */
    focusInvader() {
        this.getTargets()[0]?.focus({preventScroll: true});
    }

    /**
     * Get the words that can still be shot.
     *
     * @returns {HTMLElement[]}
     */
    getTargets() {
        return this.invaders.filter((invader) => !invader.hidden && !invader.hasAttribute('aria-disabled'));
    }

    /**
     * Let the words fall, from where they are.
     */
    startFalling() {
        const speedup = 1 - STREAK_FASTER * Math.min(this.streak, MAX_STREAK);
        const seconds = SECONDS[this.speed.value];
        this.duration = seconds && (seconds + this.cluelength * SECONDS_PER_CHARACTER) * speedup * 1000;
        this.time = null;
        window.cancelAnimationFrame(this.frame);
        this.frame = window.requestAnimationFrame(this.fall);
    }

    /**
     * Move the words a little. This is called for each frame while they fall.
     *
     * @param {Number} time
     */
    fall(time) {
        if (this.state !== 'falling' || this.paused) {
            return;
        }
        if (this.duration && this.time !== null) {
            // If the browser was busy, the words do not jump.
            this.fallen = Math.min(1, this.fallen + Math.min(100, time - this.time) / this.duration);
        }
        this.time = time;
        this.showFallen();
        if (this.fallen >= 1) {
            this.land();
            return;
        }
        this.frame = window.requestAnimationFrame(this.fall);
    }

    /**
     * Show how far the words have fallen. They also move from side to side, as in the old game.
     */
    showFallen() {
        const group = this.get('group');
        const height = this.get('ship').offsetTop - group.offsetHeight - group.offsetTop;
        const side = this.duration ? Math.sin(this.fallen * 20) * 8 : 0;
        group.style.transform = `translate(${side}px, ${Math.max(0, height) * this.fallen}px)`;
    }

    /**
     * Get the middle of an element, from the top left corner of the scene.
     *
     * @param {HTMLElement} element
     * @returns {Number[]} x, y
     */
    getMiddle(element) {
        const scene = this.get('scene').getBoundingClientRect();
        const {left, top, width, height} = element.getBoundingClientRect();
        return [left + width / 2 - scene.left, top + height / 2 - scene.top];
    }

    /**
     * Move the ship under a word.
     *
     * @param {HTMLElement} invader
     */
    aim(invader) {
        this.get('ship').style.left = `${this.getMiddle(invader)[0]}px`;
    }

    /**
     * Choose the next word to the left or right, with the keyboard.
     *
     * @param {Number} step
     */
    moveAim(step) {
        const targets = this.getTargets();
        const index = targets.indexOf(document.activeElement);
        targets[(index + step + targets.length) % targets.length]?.focus({preventScroll: true});
    }

    /**
     * Shoot a word.
     *
     * @param {HTMLElement} invader
     */
    async shoot(invader) {
        if (this.state !== 'falling' || this.paused || invader.hasAttribute('aria-disabled')) {
            return;
        }
        this.state = 'shooting';
        this.aim(invader);
        this.saveShot(Number(invader.dataset.id));
        const [x, y] = this.getMiddle(invader);
        const shot = this.get('shot');
        const start = this.get('ship').offsetTop;
        shot.style.left = `${x}px`;
        shot.style.top = `${y}px`;
        shot.hidden = false;
        shot.animate([{transform: `translateY(${start - y}px)`}, {transform: 'none'}], SHOT_TIME);
        await sleep(SHOT_TIME);
        shot.hidden = true;
        if (Number(invader.dataset.id) === this.targetid) {
            this.hit(invader);
        } else {
            this.miss(invader);
        }
    }

    /**
     * Send the first shot for a word to the server. Later ones do not count.
     *
     * @param {Number} shot the word that was shot, or 0 if the words landed.
     */
    saveShot(shot) {
        if (this.word.dataset.answer === '') {
            this.word.dataset.answer = (shot === this.targetid) ? '1' : '0';
            this.shots.add(Number(this.word.dataset.wordinstanceid), shot);
            this.shots.save();
        }
    }

    /**
     * The right word was shot.
     *
     * @param {HTMLElement} invader
     */
    hit(invader) {
        if (!this.missed) {
            this.points += POINTS + Math.min(this.streak, MAX_STREAK) * STREAK_POINTS
                + (this.duration ? Math.round(HEIGHT_POINTS * (1 - this.fallen)) : 0);
            this.streak++;
        }
        this.invaders.forEach((other) => {
            other.classList.add(other === invader ? 'vocabgame-invaders-hit' : 'vocabgame-invaders-gone');
        });
        this.showMeaning(this.missed ? 'righttryagain' : 'right');
    }

    /**
     * A wrong word was shot. It is not hurt, and all the words drop a little.
     *
     * @param {HTMLElement} invader
     */
    miss(invader) {
        this.missed = true;
        this.streak = 0;
        invader.classList.add('vocabgame-invaders-wrong');
        invader.setAttribute('aria-disabled', 'true');
        this.setText('status', 'wrong', invader.querySelector('[data-region="label"]').textContent);
        this.state = 'falling';
        this.showBar();
        if (this.duration) {
            this.fallen = Math.min(1, this.fallen + DROP);
        }
        this.startFalling();
        this.focusInvader();
    }

    /**
     * The words have reached the ground.
     */
    land() {
        this.saveShot(0);
        this.missed = true;
        this.streak = 0;
        this.get('ship').classList.add('vocabgame-invaders-hurt');
        this.invaders.forEach((invader) => {
            const right = Number(invader.dataset.id) === this.targetid;
            invader.classList.add(right ? 'vocabgame-invaders-right' : 'vocabgame-invaders-gone');
        });
        this.showMeaning('landed');
    }

    /**
     * Show the meaning of the word, after its wave. A word that was missed comes back later.
     *
     * @param {String} key the message.
     */
    async showMeaning(key) {
        const word = this.word;
        const again = this.missed;
        this.state = 'meaning';
        this.region.querySelector('[data-action="pause"]').disabled = true;
        if (again) {
            this.queue.push(word);
        }
        this.showBar();
        const meaning = word.querySelector('[data-region="meaning"]');
        const button = meaning.querySelector('[data-action="next"]');
        word.querySelectorAll('[data-region="clue"]').forEach((clue) => {
            clue.hidden = true;
        });
        button.hidden = !again;
        meaning.hidden = false;
        const speaker = meaning.querySelector('[data-action="speak"]');
        if (speaker && canSpeak(speaker)) {
            speak(speaker);
        }
        getString(key, COMPONENT).then((text) => {
            meaning.querySelector('[data-region="result"]').textContent = text;
            this.get('status').textContent = `${text} ${word.dataset.word}`;
            return text;
        }).catch(Notification.exception);
        if (again) {
            button.focus({preventScroll: true});
            return;
        }
        await sleep(MEANING_TIME);
        this.startNextWave(word);
    }

    /**
     * Go on to the next word.
     *
     * @param {HTMLElement} word the word whose meaning is shown.
     */
    startNextWave(word) {
        if (this.state === 'meaning' && this.word === word) {
            this.region.querySelector('[data-action="pause"]').disabled = false;
            this.startWave();
        }
    }

    /**
     * Show the words that are left, the right shots in a row, and the points.
     */
    showBar() {
        const left = this.queue.length + (this.state === 'falling' ? 1 : 0);
        this.setText('count', 'wordsleft', left);
        this.setText('streak', 'streak', this.streak);
        this.setText('points', 'points', this.points);
    }

    /**
     * Show how many words were shot first, and the words that were not.
     */
    showSummary() {
        const missed = this.words.filter((word) => word.dataset.answer === '0');
        stop();
        this.state = 'finished';
        this.get('game').hidden = true;
        this.setText('score', 'roundscore', {known: this.words.length - missed.length, total: this.words.length});
        this.setText('finalpoints', 'points', this.points);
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
     * Start another round, when the last shots have been saved.
     *
     * @param {HTMLAnchorElement} link
     */
    async startNewRound(link) {
        if (await this.shots.save()) {
            goTo(link.href).catch(Notification.exception);
        }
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
        const value = `${key} ${JSON.stringify(a)}`;
        element.dataset.value = value;
        getString(key, COMPONENT, a).then((text) => {
            // The string may arrive after the next one.
            if (element.dataset.value === value) {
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
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        switch (element ? element.dataset.action : '') {
            case 'start':
                round.start();
                break;
            case 'pause':
                round.pause();
                break;
            case 'shoot':
                round.shoot(element);
                break;
            case 'next':
                round.startNextWave(element.closest('[data-region="word"]'));
                break;
            case 'newround':
                e.preventDefault();
                round.startNewRound(element);
                break;
        }
    });
    region.querySelector('[data-action="speed"]').addEventListener('change', () => round.saveSpeed());
    round.get('group').addEventListener('focusin', (e) => {
        const invader = e.target.closest('[data-action="shoot"]');
        if (invader) {
            round.aim(invader);
        }
    });
    round.get('scene').addEventListener('keydown', (e) => {
        const step = {ArrowLeft: -1, ArrowRight: 1}[e.key];
        if (step && round.state === 'falling' && !round.paused) {
            e.preventDefault();
            round.moveAim(step);
        }
    });
    // The words wait while the student looks at another page.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            round.pause();
        }
    });
};
