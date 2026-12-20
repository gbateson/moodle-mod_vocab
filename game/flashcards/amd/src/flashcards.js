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
 * Play a round of flashcards (see templates/flashcards.mustache). Cards that the student does not
 * know go to the end of the pile, and come back until they are known. The first answer for each
 * word is sent to the server straight away, so a round can be continued later.
 *
 * @module     vocabgame_flashcards/flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {init as initSpeaker, canSpeak, speak, stop} from 'mod_vocab/speaker';

/** If a card does not have what the student chose for the front, it shows the first of these that it has. */
const FRONTS = ['gloss', 'definition', 'word'];

/**
 * A round of flashcards.
 */
class Round {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.cards = [...region.querySelectorAll('[data-region="card"]')];
        // The cards that are not known yet. The first one is shown.
        this.pile = this.cards.filter((card) => card.dataset.answer !== '1');
        // Cards that had no answer before the page was loaded again come first.
        this.pile.sort((a, b) => a.dataset.answer.length - b.dataset.answer.length);
        this.turned = false;
        this.unsaved = new Map();
        this.saving = Promise.resolve();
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
     * Show the front of the first card in the pile, or the summary if there are no more cards.
     *
     * @param {Boolean} focus whether to move the focus to the card.
     */
    showCard(focus) {
        stop();
        this.turned = false;
        this.cards.forEach((card) => {
            card.hidden = card !== this.pile[0];
        });
        if (!this.pile.length) {
            this.showSummary();
            return;
        }
        this.showSides();
        this.showFront();
        this.setText('count', 'cardsleft', this.pile.length);
        if (focus) {
            this.region.querySelector('[data-action="turnover"]').focus();
        }
    }

    /**
     * Show the front or the back of the card, and its buttons.
     */
    showSides() {
        const card = this.pile[0];
        card.querySelector('[data-region="frontside"]').hidden = this.turned;
        card.querySelector('[data-region="backside"]').hidden = !this.turned;
        this.region.querySelector('[data-action="turnover"]').hidden = this.turned;
        this.region.querySelectorAll('[data-action="answer"]').forEach((button) => {
            button.hidden = !this.turned;
        });
    }

    /**
     * Show what the student chose for the front of the card. Audio is played straight away.
     */
    showFront() {
        const card = this.pile[0];
        const items = [...card.querySelectorAll('[data-front]')];
        const usable = (name) => items.find((item) => item.dataset.front === name
            && (name !== 'audio' || canSpeak(item.querySelector('[data-action="speak"]'))));
        const chosen = this.region.querySelector('[data-action="front"]').value;
        // Without its audio, a card shows its word.
        const shown = usable(chosen) || (chosen === 'audio' ? usable('word') : FRONTS.map(usable).find(Boolean));
        items.forEach((item) => {
            item.hidden = item !== shown;
        });
        if (shown.dataset.front === 'audio' && !this.turned) {
            speak(shown.querySelector('[data-action="speak"]'));
        }
    }

    /**
     * Turn the card over.
     */
    turnOver() {
        this.turned = true;
        this.showSides();
        // The focus goes to the card, so that its back is read by screen readers.
        this.pile[0].focus();
    }

    /**
     * Take the student's answer, and show the next card.
     *
     * @param {Boolean} known
     */
    answer(known) {
        const card = this.pile.shift();
        if (!known) {
            this.pile.push(card);
        }
        if (card.dataset.answer === '') {
            card.dataset.answer = known ? '1' : '0';
            this.unsaved.set(card.dataset.wordinstanceid, known);
        }
        this.save();
        this.showCard(true);
    }

    /**
     * Send the answers that are not saved yet, after any that are being sent now.
     * If they cannot be saved, they are sent again with the next answer.
     *
     * @returns {Promise}
     */
    save() {
        this.saving = this.saving.then(async() => {
            const sent = [...this.unsaved];
            if (!sent.length) {
                return;
            }
            const args = {
                attemptid: this.region.dataset.attemptid,
                answers: sent.map(([wordinstanceid, known]) => ({wordinstanceid, known})),
            };
            await fetchMany([{methodname: 'vocabgame_flashcards_save_answers', args}])[0];
            sent.forEach(([wordinstanceid]) => this.unsaved.delete(wordinstanceid));
        }).catch(Notification.exception);
        return this.saving;
    }

    /**
     * Show how many words the student knew the first time, and the words that they did not know.
     */
    showSummary() {
        const missed = this.cards.filter((card) => card.dataset.answer === '0');
        this.get('toolbar').hidden = true;
        this.get('controls').hidden = true;
        this.setText('score', 'roundscore', {known: this.cards.length - missed.length, total: this.cards.length});
        this.get('missed').hidden = !missed.length;
        this.get('missed').querySelector('ul').replaceChildren(...missed.map((card) => {
            const item = document.createElement('li');
            item.textContent = card.dataset.word;
            return item;
        }));
        this.get('summary').hidden = false;
        this.get('summary').focus();
    }

    /**
     * Start another round, with the same front, when the last answers have been saved.
     *
     * @param {HTMLAnchorElement} link
     */
    async startNewRound(link) {
        await this.save();
        if (!this.unsaved.size) {
            const url = new URL(link.href);
            url.searchParams.set('front', this.region.querySelector('[data-action="front"]').value);
            window.location.assign(url);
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
        getString(key, 'vocabgame_flashcards', a).then((text) => {
            this.get(name).textContent = text;
            return text;
        }).catch(Notification.exception);
    }
}

/**
 * Set up a round of flashcards.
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
            case 'turnover':
                round.turnOver();
                break;
            case 'answer':
                round.answer(element.dataset.known === '1');
                break;
            case 'newround':
                e.preventDefault();
                round.startNewRound(element);
                break;
        }
    });
    region.querySelector('[data-action="front"]').addEventListener('change', () => {
        if (!round.turned && round.pile.length) {
            stop();
            round.showFront();
        }
    });
    // The arrow keys answer, as the buttons show.
    region.addEventListener('keydown', (e) => {
        if (round.turned && ['ArrowLeft', 'ArrowRight'].includes(e.key) && !e.target.matches('select')) {
            e.preventDefault();
            round.answer(e.key === 'ArrowRight');
        }
    });
    round.showCard(false);
};
