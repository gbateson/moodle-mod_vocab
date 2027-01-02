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
 * Word Builder (see templates/builder.mustache). Students choose tiles, which go into the first empty slot of the word or
 * sentence. The server checks their order, and the tiles that are in the right place stay there.
 *
 * @module     vocabgame_builder/builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';
import {call, goTo} from 'mod_vocab/server';
import {init as initSpeaker, canSpeak, speak, stop} from 'mod_vocab/speaker';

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
        this.sentences = region.dataset.sentences === '1';
        this.word = null;
        this.state = null;
        this.busy = false;
        this.tiles = []; // Each has text, and slot: the number of the slot that it is in, or -1.
        this.takenout = -1; // The tile that the Backspace key has just taken out.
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
     * Get a button.
     *
     * @param {String} action
     * @returns {HTMLElement}
     */
    getButton(action) {
        return this.region.querySelector(`[data-action="${action}"]`);
    }

    /**
     * Show the next word, or the summary if there are no more.
     *
     * @param {Boolean} focus whether to move the focus to the word.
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
        this.setText('count', this.sentences ? 'sentencesleft' : 'wordsleft',
            this.words.filter((word) => word.dataset.answer === '').length);
        this.setText('message', '');
        this.get('announcement').textContent = '';
        this.setState(JSON.parse(this.word.dataset.state));
        if (focus) {
            this.word.focus();
        }
        const speaker = this.word.querySelector('[data-region="clueaudio"] [data-action="speak"]');
        if (speaker && !canSpeak(speaker)) {
            this.word.querySelector('[data-region="clueaudio"]').hidden = true;
            this.showClue();
        } else if (speaker && focus) {
            // Browsers only speak after the student has clicked on the page.
            speak(speaker);
        }
    }

    /**
     * Show the meaning, if the clue is the audio.
     */
    showClue() {
        this.word.querySelector('[data-region="cluetext"]').hidden = false;
        const button = this.word.querySelector('[data-action="showclue"]');
        if (button) {
            button.hidden = true;
        }
    }

    /**
     * Show a new state of the word, from the server.
     *
     * @param {Object} state see classes/external/check.php.
     */
    setState(state) {
        this.state = state;
        this.tiles = state.tiles.map((text) => ({text, slot: -1}));
        this.takenout = -1;
        // The tiles that are in the right place stay there.
        state.slots.forEach(({text, right}, slot) => {
            if (right) {
                this.tiles.find((tile) => tile.slot === -1 && tile.text === text).slot = slot;
            }
        });
        this.show();
    }

    /**
     * Get the slots that have no tile.
     *
     * @returns {Number[]}
     */
    getEmptySlots() {
        const used = this.tiles.map((tile) => tile.slot);
        return this.state.slots.map(({fixed}, slot) => (fixed || used.includes(slot) ? -1 : slot)).filter((slot) => slot !== -1);
    }

    /**
     * Show the tiles, in the slots and under them.
     */
    show() {
        const {slots, done} = this.state;
        this.get('slots').replaceChildren(...slots.map((slot, number) => this.createSlot(slot, number)));
        this.get('tiles').replaceChildren(...this.tiles.map((tile, number) => this.createTile(tile, number)).filter(Boolean));
        this.get('controls').hidden = done;
        this.get('answer').hidden = !done;
        this.getButton('check').disabled = this.getEmptySlots().length > 0;
        this.getButton('clear').hidden = !this.tiles.some(({slot}) => slot !== -1 && !slots[slot].right);
    }

    /**
     * Create the element of a slot.
     *
     * @param {Object} slot see classes/external/check.php.
     * @param {String} slot.text
     * @param {Boolean} slot.fixed
     * @param {Boolean} slot.space
     * @param {Boolean} slot.right
     * @param {Number} number
     * @returns {HTMLElement}
     */
    createSlot({text, fixed, space, right}, number) {
        const index = this.tiles.findIndex((tile) => tile.slot === number);
        const isbutton = index !== -1 && !right && !this.state.done;
        const element = document.createElement(isbutton ? 'button' : 'span');
        element.textContent = isbutton ? this.tiles[index].text : text;
        element.className = 'vocabgame-builder-' + (fixed ? 'fixed' : 'tile');
        if (isbutton) {
            element.type = 'button';
            element.dataset.action = 'remove';
            element.dataset.tile = index;
        } else if (!fixed) {
            element.classList.add('vocabgame-builder-' + (right ? 'right' : (this.state.done ? 'missed' : 'empty')));
        }
        element.classList.toggle('vocabgame-builder-space', space);
        return element;
    }

    /**
     * Create the button of a tile under the slots. If the tile is in a slot, its place stays empty, so that the others do not
     * move.
     *
     * @param {Object} tile
     * @param {String} tile.text
     * @param {Number} tile.slot
     * @param {Number} number
     * @returns {HTMLElement|null} null if the tile is in the right place.
     */
    createTile({text, slot}, number) {
        if (slot !== -1 && this.state.slots[slot].right) {
            return null;
        }
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'vocabgame-builder-tile' + (slot === -1 ? '' : ' vocabgame-builder-used');
        button.textContent = text;
        button.dataset.action = 'place';
        button.dataset.tile = number;
        return button;
    }

    /**
     * Put a tile in the first empty slot.
     *
     * @param {Number} number
     */
    place(number) {
        const [slot] = this.getEmptySlots();
        if (this.busy || this.state.done || slot === undefined || this.tiles[number].slot !== -1) {
            return;
        }
        this.tiles[number].slot = slot;
        this.takenout = -1;
        this.change();
        // The focus goes to the next tile, or to "Check" when there are no more.
        const buttons = [...this.get('tiles').children].filter((button) => !button.classList.contains('vocabgame-builder-used'));
        (buttons.find((button) => Number(button.dataset.tile) > number) || buttons[0] || this.getButton('check')).focus();
    }

    /**
     * Take a tile out of its slot.
     *
     * @param {Number} number
     */
    remove(number) {
        if (this.busy || this.state.done) {
            return;
        }
        this.tiles[number].slot = -1;
        this.change();
        this.get('tiles').querySelector(`[data-tile="${number}"]`).focus();
    }

    /**
     * Get the tiles that the student can still move and that are in a slot, last one first.
     *
     * @returns {Number[]} the numbers of the tiles.
     */
    getPlaced() {
        return [...this.tiles.keys()].filter((number) => {
            const {slot} = this.tiles[number];
            return slot !== -1 && !this.state.slots[slot].right;
        }).sort((a, b) => this.tiles[b].slot - this.tiles[a].slot);
    }

    /**
     * Take all the tiles out, except those that are in the right place.
     */
    clear() {
        this.getPlaced().forEach((number) => {
            this.tiles[number].slot = -1;
        });
        this.change();
        this.get('tiles').firstElementChild.focus();
    }

    /**
     * Show the tiles after the student moved one, and tell screen readers what the answer is now.
     */
    change() {
        this.setText('message', '');
        this.show();
        this.get('announcement').textContent = [...this.get('slots').children].map((element) => element.textContent || '_')
            .join(this.sentences ? ' ' : '');
    }

    /**
     * Find the tile that a key places: the first one that is not in a slot, and starts with that letter. If Backspace has
     * just taken such a tile out, it is the next one, so that students can reach every word that starts with the letter.
     *
     * @param {String} key
     * @returns {Number|undefined} the number of the tile.
     */
    findTile(key) {
        const letter = key.normalize('NFC').toLowerCase();
        const numbers = [...this.tiles.keys()].filter((number) => {
            const {text, slot} = this.tiles[number];
            // Words may have a quotation mark at the start.
            return slot === -1 && text.normalize('NFC').toLowerCase().replace(/^[^\p{L}\p{N}]+/u, '').startsWith(letter);
        });
        return numbers.includes(this.takenout) ? (numbers.find((number) => number > this.takenout) ?? numbers[0]) : numbers[0];
    }

    /**
     * Use the student's keyboard: the first letter of a tile places it, and Backspace takes the last one out.
     *
     * @param {KeyboardEvent} e
     */
    handleKey(e) {
        const isoutside = e.target !== document.body && !this.region.contains(e.target);
        if (isoutside || e.ctrlKey || e.altKey || e.metaKey || e.isComposing || !this.word || this.state.done) {
            return;
        }
        if (e.key === 'Backspace') {
            const [number] = this.getPlaced();
            if (number !== undefined) {
                e.preventDefault();
                this.remove(number);
                this.takenout = number;
            }
        } else if ([...e.key].length === 1 && e.key !== ' ') { // Not "Enter", "Tab", etc.
            const number = this.findTile(e.key);
            if (number !== undefined) {
                e.preventDefault();
                this.place(number);
            }
        }
    }

    /**
     * Tell the server what the student did, and show the result.
     *
     * @param {String} action check or giveup.
     */
    async send(action) {
        if (this.busy || !this.word || (action === 'check' && this.getEmptySlots().length)) {
            return;
        }
        this.busy = true;
        const tiles = this.tiles.slice().sort((a, b) => a.slot - b.slot).map(({text}) => text);
        try {
            const state = await call('vocabgame_builder_check', {
                attemptid: Number(this.region.dataset.attemptid),
                wordinstanceid: Number(this.word.dataset.wordinstanceid),
                step: this.state.step,
                action,
                tiles: action === 'check' ? tiles : [],
            });
            this.setState(state);
            if (state.done) {
                this.finishWord();
            } else {
                this.setText('message', state.slots.some(({right}) => right) ? 'someright' : 'noneright');
                this.get('tiles').firstElementChild.focus();
            }
        } catch (error) {
            Notification.exception(error);
        }
        this.busy = false;
    }

    /**
     * Show the meaning of the word or sentence, and say it.
     */
    finishWord() {
        const {passed, answer} = this.state;
        this.word.dataset.answer = passed ? '1' : '0';
        this.word.dataset.word = answer.word;
        this.word.hidden = true;
        this.get('announcement').textContent = '';
        this.get('answerword').textContent = answer.word;
        this.get('gloss').textContent = answer.gloss;
        this.get('definition').textContent = answer.definition;
        this.get('translation').textContent = answer.translation;
        const speaker = this.get('answer').querySelector('[data-action="speak"]');
        speaker.hidden = true;
        if (answer.audio) {
            Object.assign(speaker.dataset, answer.audio);
            speaker.hidden = !canSpeak(speaker);
        }
        if (!speaker.hidden) {
            speak(speaker);
        }
        // The focus goes there when the text is complete, so that screen readers read all of it.
        this.setText('message', passed ? 'right' : 'wrong').then(() => this.get('result').focus());
    }

    /**
     * Show how many words were right, and those that were not.
     */
    showSummary() {
        const missed = this.words.filter((word) => word.dataset.answer === '0');
        this.get('game').hidden = true;
        this.setText('score', this.sentences ? 'sentencescore' : 'wordscore', {
            right: this.words.length - missed.length,
            total: this.words.length,
        });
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
     * @param {String} key a string of this game, or "" for no text.
     * @param {String|Number|Object} a
     */
    async setText(name, key, a) {
        const element = this.get(name);
        element.dataset.key = key;
        if (!key) {
            element.textContent = '';
            return;
        }
        try {
            const text = await getString(key, 'vocabgame_builder', a);
            if (element.dataset.key === key) { // Not if it has changed since.
                element.textContent = text;
            }
        } catch (error) {
            Notification.exception(error);
        }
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
        place: (element) => round.place(Number(element.dataset.tile)),
        remove: (element) => round.remove(Number(element.dataset.tile)),
        clear: () => round.clear(),
        check: () => round.send('check'),
        giveup: () => round.send('giveup'),
        showclue: () => round.showClue(),
        next: () => round.showNextWord(true),
    };
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        const action = element ? element.dataset.action : '';
        if (action === 'newround') {
            e.preventDefault();
            goTo(element.href).catch(Notification.exception);
        } else if (actions[action]) {
            actions[action](element);
        }
    });
    document.addEventListener('keydown', (e) => round.handleKey(e));
    round.showNextWord(false);
};
