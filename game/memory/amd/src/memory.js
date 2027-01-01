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
 * Play a round of the memory game (see templates/memory.mustache). Students turn over two cards at a
 * time. Cards that are a pair stay face up, and the word is sent to the server straight away, so a round
 * can be continued later. Other cards stay face up until the next card is chosen, so there is time to read them.
 *
 * @module     vocabgame_memory/memory
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getString} from 'core/str';
import Answers from 'mod_vocab/answers';
import {goTo} from 'mod_vocab/server';
import {canSpeak, speak, stop} from 'mod_vocab/speaker';

/** A word is known if its pair was found with at most this many mistakes. */
const MAX_MISTAKES = 1;

/** If the cards would be narrower than this (in pixels), the board's columns and rows are swapped. */
const MIN_CARD_WIDTH = 110;

/**
 * A round of the memory game.
 */
class Round {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.cards = [...region.querySelectorAll('[data-action="turnover"]')];
        this.words = [...region.querySelectorAll('[data-region="word"]')];
        // The cards that are face up, but are not (yet) a pair.
        this.turned = [];
        this.answers = new Answers('vocabgame_memory_save_answers', region.dataset.attemptid);
        this.loadMemory();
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
     * What is the student matching the words with?
     *
     * @returns {String}
     */
    getMatch() {
        return this.region.querySelector('[data-action="match"]').value;
    }

    /**
     * Get the mistakes and the cards that have been seen, if the page has been loaded before.
     */
    loadMemory() {
        this.storagekey = 'vocabgame_memory_' + this.region.dataset.attemptid;
        let memory = null;
        try {
            memory = JSON.parse(window.sessionStorage.getItem(this.storagekey));
        } catch (error) {
            // The browser does not allow storage, so nothing is remembered.
        }
        this.mistakes = memory?.mistakes ?? {};
        // With other matches, the cards are not the same.
        this.seen = new Set(memory?.match === this.getMatch() ? memory.seen : []);
    }

    /**
     * Keep the mistakes and the cards that have been seen, in case the page is loaded again.
     */
    saveMemory() {
        const memory = {mistakes: this.mistakes, seen: [...this.seen], match: this.getMatch()};
        try {
            window.sessionStorage.setItem(this.storagekey, JSON.stringify(memory));
        } catch (error) {
            // See loadMemory().
        }
    }

    /**
     * Show the board, as it is when the page is loaded.
     */
    start() {
        this.cards.forEach((card) => {
            // Without its audio, a card shows its word.
            if (card.dataset.audio && !canSpeak(card)) {
                card.querySelector('[data-region="speaker"]').hidden = true;
                card.querySelector('[data-region="spoken"]').hidden = false;
                card.dataset.audio = '';
            }
            this.showSide(card, card.dataset.found === '1');
        });
        this.get('board').hidden = false;
        this.arrange();
        new ResizeObserver(() => this.arrange()).observe(this.region);
        this.setText('status', 'start');
        this.showProgress();
    }

    /**
     * Arrange the cards in columns and rows. A board that is too wide for the page is turned on its side.
     */
    arrange() {
        const board = this.get('board');
        const columns = Number(board.dataset.columns);
        const rows = Number(board.dataset.rows);
        const narrow = this.region.clientWidth < columns * MIN_CARD_WIDTH;
        board.style.setProperty('--vocabgame-memory-columns', narrow ? Math.min(columns, rows) : columns);
        board.classList.toggle('vocabgame-memory-narrow', narrow);
    }

    /**
     * Say that a blank tile is not part of a pair.
     */
    async showBlank() {
        try {
            const [title, message, ok] = await Promise.all([
                getString('blanktile', 'vocabgame_memory'),
                getString('blanktilemessage', 'vocabgame_memory'),
                getString('ok', 'core'),
            ]);
            await Notification.alert(title, message, ok);
        } catch (error) {
            Notification.exception(error);
        }
    }

    /**
     * Show the face or the back of a card.
     *
     * @param {HTMLElement} card
     * @param {Boolean} faceup
     */
    showSide(card, faceup) {
        card.classList.toggle('vocabgame-memory-faceup', faceup);
        card.classList.toggle('vocabgame-memory-found', card.dataset.found === '1');
        card.querySelector('[data-region="face"]').hidden = !faceup;
        card.querySelector('[data-region="back"]').hidden = faceup;
    }

    /**
     * Turn a card over. If it is face up already, only its audio is played again.
     *
     * @param {HTMLElement} card
     */
    turnOver(card) {
        stop();
        if (card.dataset.audio) {
            speak(card);
        }
        if (card.dataset.found === '1' || (this.turned.length === 1 && this.turned[0] === card)) {
            return;
        }
        // After two cards that are not a pair, the next turn starts, also with one of the same cards.
        if (this.turned.length === 2) {
            this.turned.forEach((other) => this.showSide(other, false));
            this.turned = [];
        }
        this.turned.push(card);
        this.showSide(card, true);
        if (this.turned.length === 1) {
            this.setText('status', 'findpartner');
            return;
        }
        this.checkPair();
    }

    /**
     * Find the other card of a word.
     *
     * @param {HTMLElement} card
     * @returns {HTMLElement}
     */
    getPartner(card) {
        return this.cards.find((other) => other !== card && other.dataset.wordinstanceid === card.dataset.wordinstanceid);
    }

    /**
     * If two cards look the same, e.g. two words have the same translation, either can be used with either word.
     *
     * @param {HTMLElement} first
     * @param {HTMLElement} second
     */
    swapEqualCards(first, second) {
        const word = [first, second].find((card) => card.dataset.side === 'word');
        const match = [first, second].find((card) => card.dataset.side === 'match');
        const partner = word && this.getPartner(word);
        if (match && partner.dataset.text === match.dataset.text && partner.dataset.label === match.dataset.label) {
            partner.dataset.wordinstanceid = match.dataset.wordinstanceid;
            match.dataset.wordinstanceid = word.dataset.wordinstanceid;
        }
    }

    /**
     * Check whether the two cards that are face up are a pair.
     */
    checkPair() {
        const [first, second] = this.turned;
        this.swapEqualCards(first, second);
        const id = first.dataset.wordinstanceid;
        if (second.dataset.wordinstanceid === id) {
            this.turned = [];
            [first, second].forEach((card) => {
                card.dataset.found = '1';
                this.showSide(card, true);
            });
            const known = (this.mistakes[id] ?? 0) <= MAX_MISTAKES;
            this.words.forEach((word) => {
                word.hidden = word.dataset.wordinstanceid !== id;
                if (!word.hidden) {
                    word.dataset.answer = known ? '1' : '0';
                }
            });
            this.answers.add(id, known);
            this.answers.save();
            this.setText('status', 'pair');
        } else {
            // It is only a mistake if the student had seen the right card, which depends on memory, not luck.
            if (this.seen.has(this.getPartner(first).dataset.number)) {
                this.mistakes[id] = (this.mistakes[id] ?? 0) + 1;
            }
            this.setText('status', 'notpair');
        }
        this.seen.add(first.dataset.number);
        this.seen.add(second.dataset.number);
        this.saveMemory();
        this.showProgress();
    }

    /**
     * Show how many pairs are left, or the summary if there are no more.
     */
    showProgress() {
        const left = this.words.filter((word) => word.dataset.answer === '').length;
        this.setText('count', 'pairsleft', left);
        if (left) {
            return;
        }
        const missed = this.words.filter((word) => word.dataset.answer === '0');
        this.get('toolbar').hidden = true;
        this.get('status').hidden = true;
        this.setText('score', 'roundscore', {known: this.words.length - missed.length, total: this.words.length});
        this.get('missed').hidden = !missed.length;
        this.get('missed').querySelector('ul').replaceChildren(...missed.map((word) => {
            const item = document.createElement('li');
            item.textContent = word.dataset.word;
            return item;
        }));
        this.get('summary').hidden = false;
        this.get('summary').focus();
        try {
            window.sessionStorage.removeItem(this.storagekey);
        } catch (error) {
            // See loadMemory().
        }
    }

    /**
     * Load the page again, when the last pairs have been saved, to start another round or to
     * match the words with something else.
     */
    async reload() {
        if (await this.answers.save()) {
            const url = new URL(this.region.dataset.playurl);
            url.searchParams.set('match', this.getMatch());
            goTo(url.href).catch(Notification.exception);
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
        element.dataset.key = key;
        getString(key, 'vocabgame_memory', a).then((text) => {
            // The string may arrive after the next one.
            if (element.dataset.key === key) {
                element.textContent = text;
            }
            return text;
        }).catch(Notification.exception);
    }
}

/**
 * Set up a round of the memory game.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region) {
        return;
    }
    const round = new Round(region);
    region.addEventListener('click', (e) => {
        const element = e.target.closest('[data-action]');
        switch (element ? element.dataset.action : '') {
            case 'turnover':
                round.turnOver(element);
                break;
            case 'blank':
                round.showBlank();
                break;
            case 'newround':
                e.preventDefault();
                round.reload();
                break;
        }
    });
    region.querySelector('[data-action="match"]').addEventListener('change', () => round.reload());
    round.start();
};
