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
 * Call the site's web service functions, load its files and go to its pages, from a game.
 *
 * In a browser, these use the student's session. In the Moodle app, a game is shown in a frame (game/frame.php) that has
 * no session: there, they use the app's web service token, which the app sends to the frame (see mod_vocab/frame).
 *
 * @module     mod_vocab/server
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Pending from 'core/pending';

/** Resolves the promise of the token. */
let resolveToken = null;

/** The app's token, once the app has sent it. It is only kept in this page. */
let token = '';

/** A promise of the app's token. */
const tokenPromise = new Promise((resolve) => {
    resolveToken = resolve;
});

/**
 * Get the element that game/frame.php puts around a game in the app's frame.
 *
 * @returns {HTMLElement|null} null in a browser.
 */
export const getFrame = () => document.getElementById('mod_vocab-frame');

/**
 * Store the app's token.
 *
 * @param {String} value
 */
export const setToken = (value) => {
    token = value;
    resolveToken(value);
};

/**
 * Wait for the app's token, e.g. to give it to another plugin. In a browser, there is none.
 *
 * @returns {Promise<String>}
 */
export const getToken = () => tokenPromise;

/**
 * Get the request that calls a web service function with the app's token.
 *
 * @param {String} wstoken
 * @param {String} methodname
 * @param {Object} args
 * @returns {URLSearchParams}
 */
const getTokenRequest = (wstoken, methodname, args) => new URLSearchParams({
    // This function of the app's service takes the arguments as JSON, so lists and objects can be empty, or in others.
    wstoken,
    'wsfunction': 'tool_mobile_call_external_functions',
    'moodlewsrestformat': 'json',
    'requests[0][function]': methodname,
    'requests[0][arguments]': JSON.stringify(args),
});

/**
 * Call a web service function with the app's token.
 *
 * @param {String} methodname
 * @param {Object} args
 * @returns {Promise<*>}
 */
const callWithToken = async(methodname, args) => {
    const body = getTokenRequest(await tokenPromise, methodname, args);
    // As with core/ajax, tests wait for the reply.
    const pending = new Pending(`mod_vocab/server:${methodname}`);
    let result;
    try {
        const reply = await fetch(`${M.cfg.wwwroot}/webservice/rest/server.php`, {method: 'POST', body, credentials: 'omit'});
        result = await reply.json();
    } finally {
        pending.resolve();
    }
    const response = result.responses ? result.responses[0] : {error: true, exception: JSON.stringify(result)};
    if (response.error) {
        const exception = JSON.parse(response.exception);
        throw Object.assign(new Error(exception.message || exception.errorcode), exception);
    }
    return JSON.parse(response.data);
};

/**
 * Call a web service function.
 *
 * @param {String} methodname
 * @param {Object} args
 * @returns {Promise<*>}
 */
export const call = (methodname, args) => (
    getFrame() ? callWithToken(methodname, args) : fetchMany([{methodname, args}])[0]
);

/**
 * Call a web service function while the page is being closed, when nothing can wait for its result.
 *
 * @param {String} methodname
 * @param {Object} args
 */
export const callOnExit = (methodname, args) => {
    if (getFrame()) {
        navigator.sendBeacon(`${M.cfg.wwwroot}/webservice/rest/server.php`, getTokenRequest(token, methodname, args));
        return;
    }
    const url = `${M.cfg.wwwroot}/lib/ajax/service.php?sesskey=${M.cfg.sesskey}&info=${methodname}`;
    const body = JSON.stringify([{index: 0, methodname, args}]);
    navigator.sendBeacon(url, new Blob([body], {type: 'application/json'}));
};

/**
 * Get the address from which a file of the site, e.g. audio, can be loaded.
 *
 * @param {String} url
 * @returns {String} the same address, except in the app.
 */
export const getFileUrl = (url) => {
    const start = `${M.cfg.wwwroot}/pluginfile.php/`;
    if (!token || !url.startsWith(start)) {
        return url;
    }
    const result = new URL(`${M.cfg.wwwroot}/webservice/pluginfile.php/${url.substring(start.length)}`);
    result.searchParams.set('token', token);
    return result.href;
};

/**
 * Open a game in a frame of the app. Its values are posted, so that the key is not in the address.
 *
 * @param {Object} values instanceid, key, and any others that the game needs.
 */
const openFrame = (values) => {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = `${M.cfg.wwwroot}/mod/vocab/game/frame.php`;
    form.hidden = true;
    Object.entries(values).forEach(([name, value]) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.append(input);
    });
    document.body.append(form);
    form.submit();
};

/**
 * Go to another page of the same game, e.g. to start another round.
 *
 * @param {String} url the address of the game's play.php, with any parameters.
 */
export const goTo = async(url) => {
    const frame = getFrame();
    if (!frame) {
        window.location.assign(url);
        return;
    }
    // If all goes well, this is pending until the next page replaces this one, so that tests do not go on with this one.
    const pending = new Pending('mod_vocab/server:goTo');
    try {
        const instanceid = Number(frame.dataset.instanceid);
        const {key} = await call('mod_vocab_get_game_key', {instanceid});
        const params = Object.fromEntries(new URL(url, window.location.href).searchParams);
        openFrame({...params, instanceid, key});
    } catch (error) {
        pending.resolve();
        throw error;
    }
};
