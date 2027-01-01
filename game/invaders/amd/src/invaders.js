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
 * fall. Students shoot the word that matches the clue: they move the ship with the left and right arrow keys, and fire with
 * the space bar, or they click or tap the word. With the Tab key, they can also go to a word, and shoot it with Enter.
 *
 * There are four levels, and the first words of a round are at the first one: see LEVELS.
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

/**
 * The levels: the last word of the round that is at the level, how the words move while they fall, which part of the usual
 * time they take, and how many words fall, on a wide screen and on a narrow one.
 */
const LEVELS = [
    {last: 2, path: 'straight', time: 1, invaders: [4, 4]},
    {last: 4, path: 'curvy', time: 1, invaders: [4, 4]},
    {last: 6, path: 'curvy', time: 0.65, invaders: [4, 4]},
    {last: Infinity, path: 'free', time: 0.65, invaders: [6, 5]},
];

/** A scene that is narrower than this, in pixels, is a narrow screen. */
const NARROW = 480;

/** How long a new level is announced, in milliseconds. */
const LEVEL_TIME = 1800;

/** On curvy paths: how far the words swing to each side, as a part of the scene's width, and how often. */
const SWING = 0.1;
const SWINGS = 2.5;

/** On free paths: how fast the words move at the normal speed, in pixels per second, and how long they take to fly in. */
const FREE_SPEED = 70;
const FLY_IN_SECONDS = 0.7;

/** The space that words on free paths keep between them, in pixels. */
const SPACE = 4;

/** How fast the arrow keys move the ship: parts of the scene's width, for each second, and for a short press. */
const SHIP_SPEED = 0.75;
const SHIP_STEP = 0.02;

/** How near to the sides of the scene the ship can go, as a part of its width. */
const SHIP_MARGIN = 0.06;

/** A shot hits a word if it passes this near to it, in pixels. */
const NEAR = 4;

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
        // "ready" (before the start), "level" (a new level is announced), "falling", "shooting" or "meaning".
        this.state = 'ready';
        this.paused = true;
        this.points = 0;
        this.streak = 0;
        this.fallen = 0;
        this.level = 0;
        this.shipx = 0.5;
        // Which way the ship is moving: -1 (left), 0 or 1 (right).
        this.steering = 0;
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
            this.focusScene();
        }
    }

    /**
     * Is the student in the middle of a round? If so, the arrow keys and the space bar are for the game.
     *
     * @returns {Boolean}
     */
    isPlaying() {
        return !this.paused && this.state !== 'finished';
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
        this.steering = 0;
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
     * Get the level of the next word. A word that comes back is at the level that the student has reached.
     *
     * @returns {Number} 1 or more.
     */
    getLevel() {
        const answered = this.words.filter((word) => word.dataset.answer !== '').length;
        const number = Math.min(this.words.length, answered + 1);
        return LEVELS.findIndex((level) => number <= level.last) + 1;
    }

    /**
     * Show the number of a new level, and what is new.
     */
    async announceLevel() {
        this.state = 'level';
        this.region.querySelector('[data-action="pause"]').disabled = true;
        this.get('group').hidden = true;
        this.words.forEach((word) => {
            word.hidden = true;
        });
        this.showBar();
        this.setText('levelname', 'level', this.level);
        this.setText('levelhint', Number(SECONDS[this.speed.value]) ? `level${this.level}hint` : 'levelstillhint');
        this.get('level').hidden = false;
        await sleep(LEVEL_TIME);
        this.get('level').hidden = true;
        this.region.querySelector('[data-action="pause"]').disabled = false;
    }

    /**
     * Show the next word's clue, and let the words fall.
     */
    async startWave() {
        this.word = this.queue.shift();
        if (!this.word) {
            this.showSummary();
            return;
        }
        const level = this.getLevel();
        if (level !== this.level) {
            this.level = level;
            if (level > 1) {
                await this.announceLevel();
            }
        }
        const {path, invaders} = LEVELS[level - 1];
        this.words.forEach((word) => {
            word.hidden = word !== this.word;
        });
        this.missed = false;
        this.word.querySelector('[data-region="meaning"]').hidden = true;
        this.showClue();

        // Students who use the Tab key have the focus on a word.
        const tabbing = this.invaders.includes(document.activeElement);
        const narrow = this.get('scene').clientWidth < NARROW;
        const choices = JSON.parse(this.word.dataset.choices).slice(0, invaders[narrow ? 1 : 0]);
        this.targetid = choices[0].id;
        this.shuffle(choices);
        this.invaders.forEach((invader, i) => {
            const choice = choices[i];
            invader.className = 'vocabgame-invaders-invader';
            invader.removeAttribute('aria-disabled');
            invader.hidden = !choice;
            invader.style.transform = '';
            invader.dataset.id = choice ? choice.id : '';
            invader.querySelector('[data-region="label"]').textContent = choice ? choice.word : '';
        });
        const group = this.get('group');
        group.className = `vocabgame-invaders-group vocabgame-invaders-${path}`;
        group.style.minHeight = '';
        group.hidden = false;
        this.elapsed = 0;
        if (path === 'free') {
            this.startFreePaths();
        }
        this.get('ship').classList.remove('vocabgame-invaders-hurt');
        this.fallen = 0;
        this.state = 'falling';
        this.showBar();
        this.startFalling();
        if (tabbing) {
            this.getTargets()[0].focus({preventScroll: true});
        } else {
            this.focusScene();
        }
    }

    /**
     * Words on free paths move in the space that the group has, which is a little more than they need. Choose where each
     * one comes from, and where it goes.
     */
    startFreePaths() {
        const group = this.get('group');
        group.style.minHeight = `${Math.min(220, Math.round(group.offsetHeight * 1.4))}px`;
        this.free = this.getTargets().map((invader, i) => {
            // The directions are random, but not straight up or down, and as many words go left as right.
            const angle = (Math.random() - 0.5) * Math.PI * 0.7;
            const from = [[-1, 0], [1, 0], [0, -1]][Math.floor(Math.random() * 3)];
            return {
                invader, from,
                x: invader.offsetLeft, y: invader.offsetTop,
                vx: Math.cos(angle) * (i % 2 ? -1 : 1), vy: Math.sin(angle),
            };
        });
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
     * Move the focus to the scene, for the arrow keys and the space bar. The Tab key then goes to the first word.
     */
    focusScene() {
        this.get('scene').focus({preventScroll: true});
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
        const leveltime = LEVELS[this.level - 1].time;
        this.duration = seconds && (seconds + this.cluelength * SECONDS_PER_CHARACTER) * speedup * leveltime * 1000;
        this.time = null;
        window.cancelAnimationFrame(this.frame);
        this.frame = window.requestAnimationFrame(this.fall);
    }

    /**
     * Move the words and the ship a little. This is called for each frame while the words fall.
     *
     * @param {Number} time
     */
    fall(time) {
        if (this.state !== 'falling' || this.paused) {
            return;
        }
        // If the browser was busy, the words do not jump.
        const step = this.time === null ? 0 : Math.min(100, time - this.time);
        this.time = time;
        if (this.steering) {
            this.moveShip(this.shipx + this.steering * SHIP_SPEED * step / 1000);
        }
        if (this.duration) {
            this.fallen = Math.min(1, this.fallen + step / this.duration);
            this.elapsed += step;
        }
        this.showFallen();
        this.movePaths(step / 1000);
        if (this.fallen >= 1) {
            this.land();
            return;
        }
        this.frame = window.requestAnimationFrame(this.fall);
    }

    /**
     * Show how far the words have fallen. On straight paths, they also move a little from side to side, as in the old game.
     */
    showFallen() {
        const group = this.get('group');
        const height = this.get('ship').offsetTop - group.offsetHeight - group.offsetTop;
        const straight = this.duration && LEVELS[this.level - 1].path === 'straight';
        const side = straight ? Math.sin(this.fallen * 20) * 8 : 0;
        group.style.transform = `translate(${side}px, ${Math.max(0, height) * this.fallen}px)`;
    }

    /**
     * Move each word along its own path, in the group that falls.
     *
     * @param {Number} seconds since the last time.
     */
    movePaths(seconds) {
        const {path} = LEVELS[this.level - 1];
        if (!this.duration || path === 'straight') {
            return;
        }
        if (path === 'free') {
            this.moveFreePaths(seconds);
            return;
        }
        // All the words swing together, so that they do not cover each other.
        const turn = this.elapsed / this.duration * SWINGS * 2 * Math.PI;
        const x = Math.sin(turn) * SWING * this.get('scene').clientWidth;
        this.invaders.forEach((invader, i) => {
            invader.style.transform = `translate(${x}px, ${Math.sin(turn * 1.5 + i * 2) * 6}px)`;
        });
    }

    /**
     * Move the words that go in all directions. They turn round when they meet a side, or another word.
     *
     * @param {Number} seconds since the last time.
     */
    moveFreePaths(seconds) {
        const group = this.get('group');
        const speed = FREE_SPEED * SECONDS.normal / SECONDS[this.speed.value] * seconds;
        const words = this.free.map((word) => Object.assign(word, {
            x: word.x + word.vx * speed,
            y: word.y + word.vy * speed,
            width: word.invader.offsetWidth,
            height: word.invader.offsetHeight,
        }));
        words.forEach((word, i) => words.slice(i + 1).forEach((other) => this.keepApart(word, other)));
        const flyin = Math.max(0, 1 - this.elapsed / 1000 / FLY_IN_SECONDS) ** 2;
        words.forEach((word) => {
            const right = group.clientWidth - word.width;
            const bottom = group.clientHeight - word.height;
            if (word.x <= 0 || word.x >= right) {
                word.vx = Math.abs(word.vx) * (word.x <= 0 ? 1 : -1);
                word.x = Math.max(0, Math.min(right, word.x));
            }
            if (word.y <= 0 || word.y >= bottom) {
                word.vy = Math.abs(word.vy) * (word.y <= 0 ? 1 : -1);
                word.y = Math.max(0, Math.min(bottom, word.y));
            }
            const {invader, from} = word;
            const x = word.x - invader.offsetLeft + from[0] * flyin * group.clientWidth;
            const y = word.y - invader.offsetTop + from[1] * flyin * group.clientHeight;
            invader.style.transform = `translate(${x}px, ${y}px)`;
        });
    }

    /**
     * If two words on free paths meet, move them apart, and turn them round.
     *
     * @param {Object} a
     * @param {Object} b
     */
    keepApart(a, b) {
        const [dx, dy] = [b.x + b.width / 2 - a.x - a.width / 2, b.y + b.height / 2 - a.y - a.height / 2];
        const x = (a.width + b.width) / 2 + SPACE - Math.abs(dx);
        const y = (a.height + b.height) / 2 + SPACE - Math.abs(dy);
        if (x <= 0 || y <= 0) {
            return;
        }
        const [axis, distance, overlap] = x < y ? ['x', dx, x] : ['y', dy, y];
        const side = distance < 0 ? -1 : 1;
        a[axis] -= side * overlap / 2;
        b[axis] += side * overlap / 2;
        a[`v${axis}`] = -side * Math.abs(a[`v${axis}`]);
        b[`v${axis}`] = side * Math.abs(b[`v${axis}`]);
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
     * Move the ship.
     *
     * @param {Number} x where to, as a part of the scene's width.
     */
    moveShip(x) {
        this.shipx = Math.max(SHIP_MARGIN, Math.min(1 - SHIP_MARGIN, x));
        this.get('ship').style.left = `${this.shipx * 100}%`;
    }

    /**
     * Move the ship under a word.
     *
     * @param {HTMLElement} invader
     */
    aim(invader) {
        this.moveShip(this.getMiddle(invader)[0] / this.get('scene').clientWidth);
    }

    /**
     * Start or stop moving the ship, with the keyboard.
     *
     * @param {Number} direction -1 (left), 0 (stop) or 1 (right).
     */
    steer(direction) {
        if (direction && direction !== this.steering) {
            // A short press moves the ship a little.
            this.moveShip(this.shipx + direction * SHIP_STEP);
        }
        this.steering = direction;
        this.get('ship').classList.toggle('vocabgame-invaders-steering', direction !== 0);
    }

    /**
     * Fire from where the ship is. The shot goes straight up, and hits the first word on its way, if any.
     */
    fire() {
        if (this.state !== 'falling' || this.paused || this.flying) {
            return;
        }
        const x = this.shipx * this.get('scene').clientWidth;
        const left = this.get('scene').getBoundingClientRect().left;
        const [target] = this.getTargets()
            .map((invader) => ({invader, box: invader.getBoundingClientRect()}))
            .filter(({box}) => x >= box.left - left - NEAR && x <= box.right - left + NEAR)
            .sort((a, b) => b.box.bottom - a.box.bottom);
        if (target) {
            this.shoot(target.invader, x);
            return;
        }
        // No word was shot, so this is not scored, and the words go on falling.
        this.flying = true;
        this.showShot(x, 0).then(() => {
            this.flying = false;
            return;
        }).catch(Notification.exception);
    }

    /**
     * Show a shot, from the ship to where it ends.
     *
     * @param {Number} x
     * @param {Number} y
     */
    async showShot(x, y) {
        const shot = this.get('shot');
        const start = this.get('ship').offsetTop;
        const number = this.shotnumber = (this.shotnumber || 0) + 1;
        shot.style.left = `${x}px`;
        shot.style.top = `${y}px`;
        shot.hidden = false;
        shot.animate([{transform: `translateY(${start - y}px)`}, {transform: 'none'}], SHOT_TIME);
        await sleep(SHOT_TIME);
        // The student may have shot again, by clicking a word.
        if (number === this.shotnumber) {
            shot.hidden = true;
        }
    }

    /**
     * Shoot a word.
     *
     * @param {HTMLElement} invader
     * @param {Number|null} from where the shot comes from, or null to move the ship under the word.
     */
    async shoot(invader, from = null) {
        if (this.state !== 'falling' || this.paused || invader.hasAttribute('aria-disabled')) {
            return;
        }
        this.state = 'shooting';
        if (from === null) {
            this.aim(invader);
        }
        this.saveShot(Number(invader.dataset.id));
        const [x, y] = this.getMiddle(invader);
        await this.showShot(from === null ? x : from, y);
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
        if (document.activeElement === invader) {
            this.getTargets()[0]?.focus({preventScroll: true});
        } else {
            this.focusScene();
        }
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
        const left = this.queue.length + (['falling', 'level'].includes(this.state) ? 1 : 0);
        this.setText('levelnumber', 'level', this.level || this.getLevel());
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
     * @param {String|Number|Object} [a]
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
    // With a mouse, a word is shot when the button goes down: it may have moved away when the button comes up.
    round.get('group').addEventListener('pointerdown', (e) => {
        const invader = e.target.closest('[data-action="shoot"]');
        if (invader && e.pointerType === 'mouse' && e.button === 0) {
            // The focus stays on the scene, for the keyboard.
            e.preventDefault();
            round.shoot(invader);
        }
    });
    document.addEventListener('keydown', (e) => {
        const direction = {ArrowLeft: -1, ArrowRight: 1}[e.key];
        if ((!direction && e.key !== ' ') || e.altKey || e.ctrlKey || e.metaKey || !round.isPlaying()
                || e.target.closest('input, select, textarea, [contenteditable]')) {
            return;
        }
        if (direction) {
            e.preventDefault();
            round.steer(direction);
            if (round.invaders.includes(document.activeElement)) {
                // The space bar now fires from the ship, not at the word that the Tab key went to.
                round.focusScene();
            }
        } else if (!e.target.closest('a, button')) {
            // The page does not scroll, even if the ship cannot fire now.
            e.preventDefault();
            if (!e.repeat) {
                round.fire();
            }
        }
    });
    document.addEventListener('keyup', (e) => {
        if ({ArrowLeft: -1, ArrowRight: 1}[e.key] === round.steering) {
            round.steer(0);
        }
    });
    window.addEventListener('blur', () => round.steer(0));
    // The words wait while the student looks at another page.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            round.pause();
        }
    });
};
