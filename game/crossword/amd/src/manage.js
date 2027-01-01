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
 * The page where teachers make crosswords (see templates/manage.mustache). New crosswords are only on the page
 * until the teacher keeps them.
 *
 * @module     vocabgame_crossword/manage
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';
import Templates from 'core/templates';
import {makeCrossword} from 'vocabgame_crossword/generator';

const COMPONENT = 'vocabgame_crossword';

/** How many times, and for how long (in milliseconds), to try to make each crossword. */
const LIMITS = {tries: 200, time: 2000};

/**
 * The crosswords of a game.
 */
class Manager {
    /**
     * Constructor.
     *
     * @param {HTMLElement} region
     */
    constructor(region) {
        this.region = region;
        this.data = JSON.parse(region.dataset.crosswords);
        this.words = new Map(this.data.words.map((word) => [word.id, word]));
        // The crosswords on the page: key => {id (if it is saved), words}.
        this.crosswords = new Map();
        this.count = 0;
        this.busy = false;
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
     * Do something that takes time. Buttons do nothing until it has finished.
     *
     * @param {Function} callback an async function.
     */
    async run(callback) {
        if (this.busy) {
            return;
        }
        this.busy = true;
        const pending = new Pending('vocabgame_crossword/manage');
        this.region.setAttribute('aria-busy', 'true');
        try {
            await callback();
        } catch (error) {
            Notification.exception(error);
        }
        this.region.removeAttribute('aria-busy');
        this.busy = false;
        pending.resolve();
    }

    /**
     * Show a message, or nothing.
     *
     * @param {String} type e.g. "info", or "" for no message.
     * @param {String} key
     * @param {String|Number|Object} a
     */
    async showStatus(type, key, a) {
        const text = type ? await getString(key, COMPONENT, a) : '';
        this.get('status').className = type ? `alert alert-${type}` : '';
        this.get('status').textContent = text;
    }

    /**
     * Get the type of clue that a word has: the teacher's choice, or a random one, if the word has it.
     *
     * @param {Object} clues type => text.
     * @param {String} randomclue
     * @returns {String}
     */
    getClueType(clues, randomclue) {
        const wanted = this.data.clue === 'random' ? randomclue : this.data.clue;
        return wanted in clues ? wanted : this.data.cluetypes.find((type) => type in clues);
    }

    /**
     * Make a crossword. The words that are in the fewest crosswords are used first.
     *
     * @returns {Promise<Object[]|null>} its words, or null if there is no crossword with enough words.
     */
    async make() {
        const uses = this.countUses();
        const words = this.data.words.map(({id, letters}) => ({id, letters, uses: uses.get(id)}));
        const {minwords, columns, rows} = this.data;
        const wordcount = Number(this.get('wordcount').value);
        const result = await makeCrossword(words, {wordcount, minwords, columns, rows, ...LIMITS});
        return result && result.map((place) => {
            const word = this.words.get(place.wordinstanceid);
            const types = Object.keys(word.clues);
            return {...place, ...word, clue: types[Math.floor(Math.random() * types.length)]};
        });
    }

    /**
     * Count the crosswords that each word is in.
     *
     * @returns {Map} word id => count.
     */
    countUses() {
        const uses = new Map(this.data.words.map(({id}) => [id, 0]));
        this.crosswords.forEach(({words}) => words.forEach(({wordinstanceid}) => {
            if (uses.has(wordinstanceid)) {
                uses.set(wordinstanceid, uses.get(wordinstanceid) + 1);
            }
        }));
        return uses;
    }

    /**
     * Make as many crosswords as the teacher wants.
     */
    async makeAll() {
        const wanted = Number(this.get('crosswordcount').value);
        let made = 0;
        while (made < wanted) {
            await this.showStatus('info', 'making', {number: made + 1, total: wanted});
            const words = await this.make();
            if (!words) {
                break;
            }
            await this.show({words});
            made++;
        }
        if (made) {
            await this.showStatus('success', 'made', made);
        } else {
            await this.showStatus('warning', 'cannotmake', this.data.minwords);
        }
        await this.update();
    }

    /**
     * Get a crossword for templates/crossword.mustache.
     *
     * @param {String} key
     * @param {Object} crossword
     * @returns {Promise<Object>}
     */
    async export(key, crossword) {
        const {id, words} = crossword;
        const squares = new Map();
        words.forEach(({letters, x, y, down}) => letters.forEach((letter, i) => {
            squares.set(down ? `${x},${y + i}` : `${x + i},${y}`, letter);
        }));
        // The squares where words start are numbered from left to right, and from top to bottom.
        const starts = [...new Set([...words].sort((a, b) => a.y - b.y || a.x - b.x).map(({x, y}) => `${x},${y}`))];
        const numbers = new Map(starts.map((place, i) => [place, i + 1]));
        const width = Math.max(...words.map(({letters, x, down}) => x + (down ? 1 : letters.length)));
        const height = Math.max(...words.map(({letters, y, down}) => y + (down ? letters.length : 1)));
        const [across, down, title] = await getStrings([
            {key: 'across', component: COMPONENT},
            {key: 'down', component: COMPONENT},
            {key: 'wordsincrossword', component: COMPONENT, param: words.length},
        ]);
        return {
            key,
            title,
            saved: Boolean(id),
            wordlang: this.data.wordlang,
            rows: Array.from({length: height}, (row, y) => ({
                squares: Array.from({length: width}, (square, x) => ({
                    letter: squares.get(`${x},${y}`) || '',
                    number: numbers.get(`${x},${y}`) || '',
                })),
            })),
            directions: [across, down].map((name, i) => ({
                name,
                words: words.filter((word) => Boolean(word.down) === Boolean(i)).map((word) => {
                    // A word that was removed from the activity, or cannot be used now, has no clues here.
                    const clues = this.words.has(word.wordinstanceid) ? this.words.get(word.wordinstanceid).clues : {};
                    const type = this.getClueType(clues, word.clue);
                    return {
                        number: numbers.get(`${word.x},${word.y}`),
                        word: word.word,
                        lengths: word.lengths,
                        clue: clues[type] || '',
                        lang: type === 'gloss' ? this.data.glosslang : this.data.wordlang,
                        removed: Boolean(word.removed),
                    };
                }).sort((a, b) => a.number - b.number),
            })).filter((direction) => direction.words.length),
        };
    }

    /**
     * Show a crossword: at the end of the saved or new ones, or instead of another one.
     *
     * @param {Object} crossword
     * @param {HTMLElement} replaced
     * @returns {Promise<HTMLElement>}
     */
    async show(crossword, replaced) {
        const key = `crossword-${++this.count}`;
        const {html, js} = await Templates.renderForPromise('vocabgame_crossword/crossword', await this.export(key, crossword));
        this.crosswords.set(key, crossword);
        if (replaced) {
            await Templates.replaceNode(replaced, html, js);
        } else {
            await Templates.appendNodeContents(this.get(crossword.id ? 'saved' : 'new'), html, js);
        }
        if (!crossword.id) {
            this.get('newsection').hidden = false;
        }
        return this.region.querySelector(`[data-crossword="${key}"]`);
    }

    /**
     * Take a crossword off the page.
     *
     * @param {HTMLElement} element
     */
    remove(element) {
        this.crosswords.delete(element.dataset.crossword);
        element.remove();
    }

    /**
     * Show whether there are new and saved crosswords, and which words are not in a saved one.
     */
    async update() {
        const saved = [...this.crosswords.values()].filter(({id}) => id);
        this.get('newsection').hidden = saved.length === this.crosswords.size;
        this.get('none').hidden = Boolean(saved.length);
        const used = new Set(saved.flatMap(({words}) => words.map(({wordinstanceid}) => wordinstanceid)));
        const unused = this.data.words.filter(({id}) => !used.has(id)).map(({word}) => word);
        this.get('unusedwords').hidden = !saved.length || !unused.length;
        this.get('unusedwords').textContent = await getString('unusedwords', COMPONENT, unused.join(', '));
    }

    /**
     * Save a new crossword.
     *
     * @param {HTMLElement} element
     */
    async keep(element) {
        const {words} = this.crosswords.get(element.dataset.crossword);
        const args = {
            instanceid: this.data.instanceid,
            words: words.map(({wordinstanceid, x, y, down, clue}) => ({wordinstanceid, x, y, down, clue})),
        };
        const {id} = await fetchMany([{methodname: 'vocabgame_crossword_save_crossword', args}])[0];
        this.remove(element);
        await this.show({id, words});
    }

    /**
     * Make another crossword instead of a new one.
     *
     * @param {HTMLElement} element
     */
    async remake(element) {
        const key = element.dataset.crossword;
        const old = this.crosswords.get(key);
        // Its words are free for the crossword that replaces it.
        this.crosswords.delete(key);
        const words = await this.make();
        if (words) {
            const shown = await this.show({words}, element);
            shown.querySelector('[data-action="remake"]').focus();
        } else {
            this.crosswords.set(key, old);
            await this.showStatus('warning', 'cannotmake', this.data.minwords);
        }
    }

    /**
     * Delete a saved crossword.
     *
     * @param {HTMLElement} element
     */
    async deleteSaved(element) {
        const {id} = this.crosswords.get(element.dataset.crossword);
        const args = {instanceid: this.data.instanceid, id};
        await fetchMany([{methodname: 'vocabgame_crossword_delete_crossword', args}])[0];
        this.remove(element);
        await this.update();
    }

    /**
     * Ask the teacher whether to delete a saved crossword.
     *
     * @param {HTMLElement} element
     */
    async confirmDelete(element) {
        const [title, question, yes] = await getStrings([
            {key: 'deletecrossword', component: COMPONENT},
            {key: 'confirmdelete', component: COMPONENT},
            {key: 'delete', component: 'core'},
        ]);
        Notification.saveCancel(title, question, yes, () => this.run(() => this.deleteSaved(element)));
    }

    /**
     * Do what a button says.
     *
     * @param {HTMLElement} button
     */
    handle(button) {
        const element = button.closest('[data-crossword]');
        switch (button.dataset.action) {
            case 'make':
                this.run(() => this.makeAll());
                break;
            case 'keepall':
                this.run(async() => {
                    for (const item of [...this.get('new').children]) {
                        await this.keep(item);
                    }
                    await this.showStatus('');
                    await this.update();
                });
                break;
            case 'keep':
                this.run(async() => {
                    await this.keep(element);
                    await this.showStatus('');
                    await this.update();
                });
                break;
            case 'remake':
                this.run(() => this.remake(element));
                break;
            case 'discard':
                this.run(async() => {
                    this.remove(element);
                    await this.showStatus('');
                    await this.update();
                });
                break;
            case 'delete':
                this.run(() => this.confirmDelete(element));
                break;
        }
    }
}

/**
 * Set up the page.
 *
 * @param {String} regionid
 */
export const init = (regionid) => {
    const region = document.getElementById(regionid);
    if (!region) {
        return;
    }
    const manager = new Manager(region);
    region.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action]');
        if (button) {
            manager.handle(button);
        }
    });
    manager.run(async() => {
        for (const crossword of manager.data.crosswords) {
            await manager.show(crossword);
        }
        await manager.update();
    });
};
