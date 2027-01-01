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
 * Do a crossword (see templates/play.mustache). The letters are sent to the server as they are typed, so a crossword can
 * be continued later. The answers are not in the page: the server gives hints, and checks the grid when it is full.
 *
 * @module     vocabgame_crossword/play
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';
import {init as initSpeaker} from 'mod_vocab/speaker';

const COMPONENT = 'vocabgame_crossword';

/** The direction of each arrow key: across, down. */
const ARROWS = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]};

/**
 * A crossword that a student is doing.
 */
class Crossword {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.scores = JSON.parse(region.dataset.scores);
        this.squares = new Map([...region.querySelectorAll('.vocabgame-crossword-square[data-x]')].map((element) => {
            const [x, y] = [Number(element.dataset.x), Number(element.dataset.y)];
            return [`${x},${y}`, {
                x, y, element,
                text: element.querySelector('[data-region="letter"]'),
                fixed: element.classList.contains('vocabgame-crossword-fixed'),
            }];
        }));
        this.words = [...region.querySelectorAll('[data-action="word"]')].map((element) => {
            const {x, y, down, length, index, hints, scored} = element.dataset;
            const isdown = down === '1';
            return {
                element,
                down: isdown,
                index: Number(index),
                hints: Number(hints),
                scored: scored === '1',
                squares: Array.from({length: Number(length)}, (item, i) => this.squares.get(
                    isdown ? `${x},${Number(y) + i}` : `${Number(x) + i},${y}`
                )),
            };
        });
        // The letters that are not saved yet: "x,y" => letter.
        this.unsaved = new Map();
        this.saving = Promise.resolve();
        // While a hint or check is awaited, nothing can be typed.
        this.waiting = false;
        this.word = null;
        this.square = null;
        this.words.forEach((word) => this.showLetters(word));
        const word = this.words.find(({squares}) => squares.some((square) => this.isEmpty(square))) || this.words[0];
        this.choose(word, this.getFirstEmpty(word));
    }

    /**
     * Find an element of the page.
     *
     * @param {String} name its data-region.
     * @returns {HTMLElement}
     */
    get(name) {
        return this.region.querySelector(`[data-region="${name}"]`);
    }

    /**
     * Has a square no letter?
     *
     * @param {Object} square
     * @returns {Boolean}
     */
    isEmpty(square) {
        return square.text.textContent === '';
    }

    /**
     * Get the first empty square of a word, or its first square.
     *
     * @param {Object} word
     * @returns {Object}
     */
    getFirstEmpty(word) {
        return word.squares.find((square) => this.isEmpty(square)) || word.squares[0];
    }

    /**
     * Choose a word, and the square where the next letter goes.
     *
     * @param {Object} word
     * @param {Object} square
     */
    choose(word, square) {
        const changed = word !== this.word;
        this.word = word;
        this.square = square;
        this.squares.forEach((item) => {
            item.element.classList.toggle('vocabgame-crossword-inword', word.squares.includes(item));
            item.element.classList.toggle('vocabgame-crossword-chosen', item === square);
        });
        if (changed) {
            this.words.forEach(({element}) => element.removeAttribute('aria-current'));
            word.element.setAttribute('aria-current', 'true');
            const title = document.createElement('strong');
            title.textContent = `${word.element.dataset.number} ${word.element.dataset.direction}`;
            this.get('clue').replaceChildren(
                title, ': ', ...word.element.querySelector('[data-region="text"]').cloneNode(true).childNodes
            );
            this.showHintButton();
        }
    }

    /**
     * Choose a square. If two words use it, the word in the same direction as before is chosen, or the other one if the
     * square was chosen already.
     *
     * @param {Object} square
     * @param {Boolean|null} down the direction that is wanted, if any.
     */
    chooseSquare(square, down = null) {
        const words = this.words.filter((word) => word.squares.includes(square));
        const wanted = down === null ? this.word.down !== (square === this.square) : down;
        this.choose(words.find((word) => word.down === wanted) || words[0], square);
    }

    /**
     * Move to the next square in a direction, over any gap.
     *
     * @param {Number} dx
     * @param {Number} dy
     */
    move(dx, dy) {
        for (let i = 1; i <= this.squares.size; i++) {
            const square = this.squares.get(`${this.square.x + dx * i},${this.square.y + dy * i}`);
            if (square) {
                this.chooseSquare(square, dy !== 0);
                return;
            }
        }
    }

    /**
     * Show what the next hint for this word costs.
     */
    async showHintButton() {
        const word = this.word;
        const button = this.region.querySelector('[data-action="hint"]');
        const score = this.scores[word.hints + 1] || 0;
        const text = word.scored ? await getString('hint', COMPONENT, score) : await getString('hintpractice', COMPONENT);
        if (word === this.word) {
            button.textContent = text;
            button.disabled = word.squares.every(({fixed}) => fixed);
        }
    }

    /**
     * Tell screen readers which letters a word has.
     *
     * @param {Object} word
     */
    showLetters(word) {
        const letters = word.squares.map((square) => square.text.textContent || '_').join(' ');
        getString('letterssofar', COMPONENT, letters).then((text) => {
            word.element.querySelector('[data-region="letters"]').textContent = text;
            return text;
        }).catch(Notification.exception);
    }

    /**
     * Show a message, or nothing.
     *
     * @param {String} key
     */
    async showStatus(key) {
        const text = key ? await getString(key, COMPONENT) : '';
        this.get('status').className = key ? 'alert alert-info p-2 mb-2' : '';
        this.get('status').textContent = text;
    }

    /**
     * Put a letter in a square.
     *
     * @param {Object} square
     * @param {String} letter or "" to clear it.
     */
    setLetter(square, letter) {
        square.text.textContent = letter;
        this.words.filter((word) => word.squares.includes(square)).forEach((word) => this.showLetters(word));
    }

    /**
     * The student typed a letter. It goes in the chosen square, or the next one that can be changed.
     *
     * @param {String} letter
     */
    type(letter) {
        if (this.waiting) {
            return;
        }
        const {squares} = this.word;
        const open = squares.slice(squares.indexOf(this.square)).filter(({fixed}) => !fixed);
        if (!open.length) {
            return;
        }
        this.showStatus('');
        this.setLetter(open[0], letter);
        this.unsaved.set(`${open[0].x},${open[0].y}`, letter);
        this.choose(this.word, open[1] || open[0]);
        if ([...this.squares.values()].some((square) => this.isEmpty(square))) {
            this.save();
        } else {
            this.ask({});
        }
    }

    /**
     * Clear the chosen square or, if it is empty, the one before it.
     */
    erase() {
        if (this.waiting) {
            return;
        }
        const {squares} = this.word;
        const i = squares.indexOf(this.square);
        const square = this.isEmpty(this.square) || this.square.fixed
            ? squares.slice(0, i).reverse().find(({fixed}) => !fixed) : this.square;
        if (!square) {
            return;
        }
        this.choose(this.word, square);
        if (!this.isEmpty(square)) {
            this.setLetter(square, '');
            this.unsaved.set(`${square.x},${square.y}`, '');
            this.save();
        }
    }

    /**
     * Send the letters that are not saved yet, after any that are being sent now. If they cannot be saved, they are sent
     * again with the next ones.
     *
     * @param {Object|null} more hints and finish, or null if only letters are sent.
     * @returns {Promise}
     */
    save(more = null) {
        this.saving = this.saving.then(async() => {
            const sent = [...this.unsaved];
            if (!sent.length && !more) {
                return;
            }
            const letters = sent.map(([place, letter]) => {
                const [x, y] = place.split(',').map(Number);
                return {x, y, letter};
            });
            const args = {attemptid: this.region.dataset.attemptid, letters, ...more};
            const result = await fetchMany([{methodname: 'vocabgame_crossword_play', args}])[0];
            sent.forEach(([place, letter]) => {
                // The student may have changed this square while it was being sent.
                if (this.unsaved.get(place) === letter) {
                    this.unsaved.delete(place);
                }
            });
            await this.update(result);
        }).catch(Notification.exception);
        return this.saving;
    }

    /**
     * Ask the server for a hint, to check the full grid, or to finish, and wait for the answer.
     *
     * @param {Object} more hints and finish.
     */
    async ask(more) {
        if (this.waiting) {
            return;
        }
        this.waiting = true;
        const pending = new Pending('vocabgame_crossword/play');
        this.region.setAttribute('aria-busy', 'true');
        await this.save(more);
        this.region.removeAttribute('aria-busy');
        this.waiting = false;
        pending.resolve();
    }

    /**
     * Show what the server says.
     *
     * @param {Object} result from the web service function vocabgame_crossword_play.
     */
    async update(result) {
        if (result.finished) {
            window.location.assign(this.region.dataset.resulturl);
            return;
        }
        result.squares.forEach(({x, y, letter, fixed}) => {
            const square = this.squares.get(`${x},${y}`);
            square.fixed = fixed;
            square.element.classList.toggle('vocabgame-crossword-fixed', fixed);
            if (!this.unsaved.has(`${x},${y}`) && square.text.textContent !== letter) {
                this.setLetter(square, letter);
            }
        });
        this.words.forEach((word) => {
            word.hints = result.hints[word.index];
        });
        if (result.corrected) {
            // Go to a word that is not finished, which may be this one.
            const word = [this.word, ...this.words].find(({squares}) => squares.some((square) => this.isEmpty(square)));
            this.choose(word, this.getFirstEmpty(word));
            await this.showStatus('corrected');
        }
        await this.showHintButton();
    }

    /**
     * Show a letter of the chosen word.
     */
    async askHint() {
        this.showStatus('');
        const {x, y} = this.square;
        await this.ask({hints: [{word: this.word.index, x, y}]});
        this.choose(this.word, this.isEmpty(this.square) ? this.square : this.getFirstEmpty(this.word));
    }

    /**
     * Ask the student whether to finish now.
     */
    async confirmFinish() {
        const [title, question, yes] = await getStrings(
            ['finish', 'confirmfinish', 'finishyes'].map((key) => ({key, component: COMPONENT}))
        );
        Notification.saveCancel(title, question, yes, () => this.ask({finish: true}));
    }

    /**
     * Do what a button says.
     *
     * @param {HTMLElement} button
     */
    handle(button) {
        switch (button.dataset.action) {
            case 'letter':
                this.type(button.dataset.letter);
                break;
            case 'erase':
                this.erase();
                break;
            case 'hint':
                this.askHint();
                break;
            case 'word': {
                const word = this.words.find(({element}) => element === button);
                this.choose(word, this.getFirstEmpty(word));
                break;
            }
            case 'finish':
                this.confirmFinish().catch(Notification.exception);
                break;
        }
    }

    /**
     * Do what a key says.
     *
     * @param {KeyboardEvent} e
     */
    handleKey(e) {
        if (ARROWS[e.key]) {
            e.preventDefault();
            this.move(...ARROWS[e.key]);
        } else if (e.key === 'Backspace' || e.key === 'Delete') {
            e.preventDefault();
            this.erase();
        } else if (/^\p{L}\p{M}*$/u.test(e.key)) {
            this.type(e.key.toLowerCase());
        }
    }
}

/**
 * Set up a crossword that a student is doing.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region) {
        return;
    }
    const crossword = new Crossword(region);
    region.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action]');
        const square = e.target.closest('.vocabgame-crossword-square[data-x]');
        if (button) {
            crossword.handle(button);
        } else if (square) {
            crossword.chooseSquare(crossword.squares.get(`${square.dataset.x},${square.dataset.y}`));
        }
    });
    // Letters can be typed anywhere on the page, except in a form or a dialogue.
    document.addEventListener('keydown', (e) => {
        const elsewhere = 'input, select, textarea, [contenteditable="true"], [role="dialog"], [role="menu"]';
        if (!e.ctrlKey && !e.altKey && !e.metaKey && !e.target.closest(elsewhere)) {
            crossword.handleKey(e);
        }
    });
};

/**
 * Set up the audio of a finished crossword.
 *
 * @param {String} regionid
 */
export const initResult = (regionid) => {
    const region = document.getElementById(regionid);
    if (region) {
        initSpeaker(region);
    }
};
