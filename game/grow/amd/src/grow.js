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
 * Play a round of "Grow a Word" (see templates/grow.mustache). Students guess each word one letter at a time,
 * on the screen or with the keyboard. Each right letter makes the seedling grow. Each wrong letter, and each
 * clue, uses a drop of water. The letters that were guessed, and the number of clues, are sent to the server
 * each time, so a round can be continued later, even in the middle of a word.
 *
 * @module     vocabgame_grow/grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';
import Answers from 'mod_vocab/answers';
import {goTo} from 'mod_vocab/server';
import {init as initSpeaker, canSpeak, speak, stop} from 'mod_vocab/speaker';

/**
 * What the student did for each word: the letters that they guessed, and how many clues they used.
 */
class Guesses extends Answers {
    /**
     * Get what the student did for a word as the web service function wants it.
     *
     * @param {Number} wordinstanceid
     * @param {Object} answer guesses and clues.
     * @returns {Object}
     */
    exportAnswer(wordinstanceid, answer) {
        return {wordinstanceid, ...answer};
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
        this.keys = [...region.querySelectorAll('[data-action="guess"]')];
        this.drops = [...region.querySelectorAll('.vocabgame-grow-drop')];
        this.answers = new Guesses('vocabgame_grow_save_answers', region.dataset.attemptid);
        // The word that is being guessed, or whose meaning is shown.
        this.word = null;
        this.guesses = [];
        this.used = 0;
        this.cluecount = 0;
        this.playing = false;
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
     * Get the places of the letters in the word that have not been guessed yet.
     *
     * @returns {HTMLElement[]}
     */
    getMissing() {
        return [...this.word.querySelectorAll('[data-key]')].filter(
            (letter) => letter.dataset.key !== '' && !this.guesses.includes(letter.dataset.key)
        );
    }

    /**
     * Show the next word that has not been guessed, or the summary if there are no more.
     *
     * @param {Boolean} focus whether to move the focus to the letters.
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
        this.guesses = [];
        this.used = 0;
        this.cluecount = 0;
        this.playing = true;
        this.keys.forEach((key) => {
            key.classList.remove('btn-success', 'btn-secondary', 'vocabgame-grow-wrong');
            key.classList.add('btn-outline-primary');
            key.removeAttribute('aria-disabled');
        });
        this.get('keys').hidden = false;
        this.word.querySelectorAll('[data-key=""]').forEach((letter) => {
            letter.textContent = letter.dataset.character;
            letter.classList.add('vocabgame-grow-shown');
        });
        // A clue that is audio is left out if the browser cannot play it. There is always another one.
        this.clues = [...this.word.querySelectorAll('[data-region="clue"]')].filter((clue) => {
            const button = clue.querySelector('[data-action="speak"]');
            return !button || canSpeak(button);
        });
        // Continue a word that was started before the page was loaded again.
        JSON.parse(this.word.dataset.guesses).forEach((key) => this.showGuess(key));
        for (let i = Number(this.word.dataset.cluesused); i > 0 && this.clues.length; i--) {
            this.clues.shift().hidden = false;
            this.cluecount++;
            this.used++;
        }
        this.setText('count', 'wordsleft', this.words.filter((word) => word.dataset.answer === '').length);
        this.showScene('playing');
        if (focus) {
            this.keys[0].focus();
        }
    }

    /**
     * How many drops of water are left?
     *
     * @returns {Number}
     */
    getDropsLeft() {
        return this.drops.length - this.used;
    }

    /**
     * Show the next clue to the word. It uses a drop of water, but never the last one.
     */
    showClue() {
        if (!this.playing || !this.clues.length || this.getDropsLeft() <= 1) {
            return;
        }
        const clue = this.clues.shift();
        clue.hidden = false;
        this.cluecount++;
        this.used++;
        this.save();
        this.showScene('playing');
        this.showStatus();
        const button = clue.querySelector('[data-action="speak"]');
        if (button) {
            speak(button);
        }
    }

    /**
     * Show how much the seedling has grown, how many drops of water are left, and whether there are more clues.
     *
     * @param {String} state playing, grown (the word was found) or waiting (there is no water left)
     */
    showScene(state) {
        const left = this.getDropsLeft();
        const letters = new Set([...this.word.querySelectorAll('[data-key]')].map((letter) => letter.dataset.key));
        letters.delete('');
        const found = [...letters].filter((letter) => this.guesses.includes(letter));
        const scene = this.get('scene');
        scene.style.setProperty('--growth', found.length / letters.size);
        scene.dataset.state = state;
        this.drops.forEach((drop, i) => {
            drop.classList.toggle('vocabgame-grow-used', i >= left);
        });
        this.setText('dropsleft', 'dropsleft', left);

        const button = this.word.querySelector('[data-action="clue"]');
        const hasfocus = (document.activeElement === button);
        button.hidden = !this.clues.length;
        button.disabled = left <= 1;
        if (hasfocus && (button.hidden || button.disabled)) {
            this.keys[0].focus();
        }
    }

    /**
     * Tell screen readers what the word looks like now.
     */
    showStatus() {
        const missing = this.getMissing();
        const letters = [...this.word.querySelectorAll('[data-key]')].map(
            (letter) => missing.includes(letter) ? '_' : letter.dataset.character
        );
        this.setText('status', 'wordstatus', {word: letters.join(' '), drops: this.getDropsLeft()});
    }

    /**
     * Send what the student has done so far with this word to the server.
     */
    save() {
        this.answers.add(this.word.dataset.wordinstanceid, {guesses: [...this.guesses], clues: this.cluecount});
        this.answers.save();
    }

    /**
     * Show whether a guess is right: its places in the word, and the color of its key.
     *
     * @param {String} key
     */
    showGuess(key) {
        const button = this.keys.find((item) => item.dataset.key === key);
        const places = this.getMissing().filter((letter) => letter.dataset.key === key);
        this.guesses.push(key);
        // The button keeps the focus, so it is not really disabled.
        button.setAttribute('aria-disabled', 'true');
        button.classList.remove('btn-outline-primary');
        if (places.length) {
            button.classList.add('btn-success');
            places.forEach((letter) => {
                letter.textContent = letter.dataset.character;
                letter.classList.add('vocabgame-grow-found');
            });
        } else {
            button.classList.add('btn-secondary', 'vocabgame-grow-wrong');
            this.used++;
        }
    }

    /**
     * Guess a letter. A letter that was guessed before is ignored.
     *
     * @param {String} key
     */
    guess(key) {
        if (!this.playing || this.guesses.includes(key) || !this.keys.some((item) => item.dataset.key === key)) {
            return;
        }
        this.showGuess(key);
        this.save();
        if (!this.getMissing().length) {
            this.finishWord(true);
        } else if (!this.getDropsLeft()) {
            this.finishWord(false);
        } else {
            this.showScene('playing');
            this.showStatus();
        }
    }

    /**
     * Show whether the word was found, with its meaning.
     *
     * @param {Boolean} found
     */
    finishWord(found) {
        const word = this.word;
        this.playing = false;
        this.getMissing().forEach((letter) => {
            letter.textContent = letter.dataset.character;
            letter.classList.add('vocabgame-grow-missed');
        });
        word.dataset.answer = found ? '1' : '0';
        this.showScene(found ? 'grown' : 'waiting');
        this.get('status').textContent = '';
        this.get('keys').hidden = true;
        word.querySelector('[data-region="clues"]').hidden = true;
        const meaning = word.querySelector('[data-region="meaning"]');
        meaning.hidden = false;
        const speaker = meaning.querySelector('[data-action="speak"]');
        if (speaker && canSpeak(speaker)) {
            speak(speaker);
        }
        // The focus goes to the meaning when it is complete, so that screen readers read all of it.
        getString(found ? 'seedlinggrown' : 'seedlingwaiting', 'vocabgame_grow').then((text) => {
            meaning.querySelector('[data-region="result"]').textContent = text;
            meaning.focus();
            return text;
        }).catch(Notification.exception);
    }

    /**
     * Show how many words were found, and the words that were not.
     */
    showSummary() {
        const missed = this.words.filter((word) => word.dataset.answer === '0');
        this.get('game').hidden = true;
        this.setText('score', 'roundscore', {found: this.words.length - missed.length, total: this.words.length});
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
     * Start another round, when the last guesses have been saved.
     *
     * @param {HTMLAnchorElement} link
     */
    async startNewRound(link) {
        if (await this.answers.save()) {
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
        getString(key, 'vocabgame_grow', a).then((text) => {
            this.get(name).textContent = text;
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
            case 'guess':
                round.guess(element.dataset.key);
                break;
            case 'clue':
                round.showClue();
                break;
            case 'next':
                round.showNextWord(true);
                break;
            case 'newround':
                e.preventDefault();
                round.startNewRound(element);
                break;
        }
    });
    // Letters can be typed anywhere on the page, except in a form, e.g. a search box.
    document.addEventListener('keydown', (e) => {
        if (!e.ctrlKey && !e.altKey && !e.metaKey && !e.target.closest('input, select, textarea, [contenteditable="true"]')) {
            round.guess(e.key.toLowerCase());
        }
    });
    round.showNextWord(false);
};
