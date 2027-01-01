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
 * Make a crossword from a list of words. One word is placed, and the others are added where they cross a letter that
 * is there already. This is tried many times, with the words in different orders, and the best crossword is used.
 *
 * Every loop is limited by the number of words, the size of the grid, or the options "tries" and "time", so this
 * always ends.
 *
 * @module     vocabgame_crossword/generator
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** With a long word list, only this many words are considered in each try. */
const MAX_CANDIDATES = 60;

/** After working for this long (in milliseconds), let the browser do other things, e.g. react to clicks. */
const PAUSE_AFTER = 40;

/**
 * A crossword that is being made. While words are added, their places can be negative; see export().
 */
class Grid {
    /**
     * Constructor.
     *
     * @param {Number} columns the most columns that the crossword may have.
     * @param {Number} rows the most rows.
     */
    constructor(columns, rows) {
        this.columns = columns;
        this.rows = rows;
        this.cells = new Map();
        this.words = [];
        this.crossings = 0;
        this.bounds = {left: 0, top: 0, right: -1, bottom: -1};
    }

    /**
     * Get the square at a place, if a word uses it.
     *
     * @param {Number} x
     * @param {Number} y
     * @returns {Object|undefined} letter, across and down: whether a word uses it in that direction.
     */
    cell(x, y) {
        return this.cells.get(`${x},${y}`);
    }

    /**
     * Get the bounds of the crossword if a word is added.
     *
     * @param {Number} length
     * @param {Number} x
     * @param {Number} y
     * @param {Boolean} down
     * @returns {Object|null} null if the crossword would be too big.
     */
    extend(length, x, y, down) {
        const right = down ? x : x + length - 1;
        const bottom = down ? y + length - 1 : y;
        const empty = !this.words.length;
        const bounds = {
            left: empty ? x : Math.min(this.bounds.left, x),
            top: empty ? y : Math.min(this.bounds.top, y),
            right: empty ? right : Math.max(this.bounds.right, right),
            bottom: empty ? bottom : Math.max(this.bounds.bottom, bottom),
        };
        const fits = bounds.right - bounds.left < this.columns && bounds.bottom - bounds.top < this.rows;
        return fits ? bounds : null;
    }

    /**
     * How many words would a word cross at a place? It may not touch other words in any other way.
     *
     * @param {String[]} letters
     * @param {Number} x
     * @param {Number} y
     * @param {Boolean} down
     * @returns {Number} 0 if the word cannot be there.
     */
    countCrossings(letters, x, y, down) {
        const [dx, dy] = down ? [0, 1] : [1, 0];
        const end = letters.length;
        if (this.cell(x - dx, y - dy) || this.cell(x + dx * end, y + dy * end)) {
            return 0;
        }
        let crossings = 0;
        for (let i = 0; i < end; i++) {
            const [cx, cy] = [x + dx * i, y + dy * i];
            const cell = this.cell(cx, cy);
            if (cell) {
                if (cell.letter !== letters[i] || (down ? cell.down : cell.across)) {
                    return 0;
                }
                crossings++;
            } else if (this.cell(cx + dy, cy + dx) || this.cell(cx - dy, cy - dx)) {
                return 0;
            }
        }
        return crossings;
    }

    /**
     * Find the best place for a word: the one with the most crossings and, of those, the smallest grid.
     *
     * @param {String[]} letters
     * @returns {Object|null} x, y, down and crossings, or null if there is no place.
     */
    findPlace(letters) {
        let best = null;
        this.cells.forEach((cell, key) => {
            if (cell.across && cell.down) {
                return;
            }
            const [cx, cy] = key.split(',').map(Number);
            const down = cell.across;
            letters.forEach((letter, i) => {
                if (letter !== cell.letter) {
                    return;
                }
                const [x, y] = down ? [cx, cy - i] : [cx - i, cy];
                const bounds = this.extend(letters.length, x, y, down);
                const crossings = bounds ? this.countCrossings(letters, x, y, down) : 0;
                if (!crossings) {
                    return;
                }
                const area = (bounds.right - bounds.left + 1) * (bounds.bottom - bounds.top + 1);
                if (!best || crossings > best.crossings || (crossings === best.crossings && area < best.area)) {
                    best = {x, y, down, crossings, area};
                }
            });
        });
        return best;
    }

    /**
     * Add a word.
     *
     * @param {Object} word id and letters.
     * @param {Object} place x, y, down and crossings.
     */
    add(word, place) {
        const {x, y, down, crossings} = place;
        this.bounds = this.extend(word.letters.length, x, y, down);
        word.letters.forEach((letter, i) => {
            const key = down ? `${x},${y + i}` : `${x + i},${y}`;
            const cell = this.cells.get(key) || {letter, across: false, down: false};
            cell[down ? 'down' : 'across'] = true;
            this.cells.set(key, cell);
        });
        this.words.push({wordinstanceid: word.id, x, y, down});
        this.crossings += crossings;
    }

    /**
     * Get the words, with the top left of the grid at (0, 0).
     *
     * @returns {Object[]} each with wordinstanceid, x, y and down.
     */
    export() {
        return this.words.map((word) => ({...word, x: word.x - this.bounds.left, y: word.y - this.bounds.top}));
    }
}

/**
 * Put a list in a random order.
 *
 * @param {Array} list
 * @returns {Array} a new list.
 */
const shuffle = (list) => {
    const result = [...list];
    for (let i = result.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [result[i], result[j]] = [result[j], result[i]];
    }
    return result;
};

/**
 * Try once to make a crossword.
 *
 * @param {Object[]} words in the order in which they are wanted.
 * @param {Object} options
 * @returns {Grid}
 */
const tryOnce = (words, options) => {
    const {wordcount, columns, rows} = options;
    const grid = new Grid(columns, rows);
    // The first word is the longest of those that are wanted most, as it is the easiest to cross.
    const first = words.slice(0, wordcount).reduce((a, b) => (b.letters.length > a.letters.length ? b : a));
    const down = first.letters.length > columns || (first.letters.length <= rows && Math.random() < 0.5);
    grid.add(first, {x: 0, y: 0, down, crossings: 0});
    let waiting = words.filter((word) => word !== first);
    // A word that has no place now may have one after others have been added. Each pass adds a word, or is the last.
    for (let pass = 0; pass < wordcount && grid.words.length < wordcount; pass++) {
        const before = grid.words.length;
        waiting = waiting.filter((word) => {
            const place = grid.words.length < wordcount ? grid.findPlace(word.letters) : null;
            if (place) {
                grid.add(word, place);
            }
            return !place;
        });
        if (grid.words.length === before) {
            break;
        }
    }
    return grid;
};

/**
 * Make a crossword.
 *
 * @param {Object[]} words each with id, letters (String[]), and uses: how many crosswords have it already. Words with
 *     fewer uses are wanted more.
 * @param {Object} options
 * @param {Number} options.wordcount how many words the crossword should have.
 * @param {Number} options.minwords a crossword with fewer words is ignored.
 * @param {Number} options.columns the most columns.
 * @param {Number} options.rows the most rows.
 * @param {Number} options.tries how many times to try.
 * @param {Number} options.time how long to try, in milliseconds.
 * @returns {Promise<Object[]|null>} the words, each with wordinstanceid, x, y and down, or null if there is no crossword.
 */
export const makeCrossword = async(words, options) => {
    // Two words with the same letters, e.g. "may" and "May", would have the same answer.
    const usable = [...new Map(shuffle(words).map((word) => [word.letters.join(''), word])).values()].filter(
        ({letters}) => letters.length > 1 && letters.length <= Math.max(options.columns, options.rows)
    );
    if (usable.length < options.minwords) {
        return null;
    }
    const least = Math.min(...usable.map((word) => word.uses));
    const uses = new Map(usable.map((word) => [word.id, word.uses]));
    const start = Date.now();
    let paused = start;
    let best = null;
    let bestscore = -Infinity;
    for (let i = 0; i < options.tries && Date.now() - start < options.time; i++) {
        const ordered = shuffle(usable).sort((a, b) => a.uses - b.uses).slice(0, MAX_CANDIDATES);
        const grid = tryOnce(ordered, options);
        const {left, top, right, bottom} = grid.bounds;
        // The most words, then the most words that are not in other crosswords, then crossings, then a small grid.
        const score = 10000 * grid.words.length
            + 500 * grid.words.filter((word) => uses.get(word.wordinstanceid) === least).length
            + 20 * grid.crossings
            - (right - left + 1) * (bottom - top + 1);
        if (score > bestscore) {
            best = grid;
            bestscore = score;
        }
        if (Date.now() - paused > PAUSE_AFTER) {
            await new Promise((resolve) => setTimeout(resolve, 0));
            paused = Date.now();
        }
    }
    return best && best.words.length >= options.minwords ? best.export() : null;
};
