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
 * A game in a frame in the Moodle app (see game/frame.php). This talks to the app's page, which is around the frame (see
 * mobile/game.js): it asks for the app's web service token, and says how high the game is, so that all of it is shown.
 *
 * @module     mod_vocab/frame
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import ModalEvents from 'core/modal_events';
import Notification from 'core/notification';
import {getFrame, goTo, setToken} from 'mod_vocab/server';

/** How often to check the height, in milliseconds. */
const INTERVAL = 300;

/**
 * Put a popup in the part of the frame that is on the screen. The frame is as high as the game, and the app scrolls it, so
 * a popup at the top of the frame, or in the middle, may be off the screen.
 *
 * @param {HTMLElement} popup
 */
const showOnScreen = (popup) => {
    // Only the browser knows which part of a frame from another site is on the screen. This tells us once.
    const observer = new IntersectionObserver(([entry]) => {
        observer.disconnect();
        const {top, height} = entry.intersectionRect;
        if (height) {
            popup.style.top = `${Math.max(0, top)}px`;
            popup.style.height = `${height}px`;
        }
    });
    observer.observe(document.documentElement);
};

/**
 * Links to other pages of the same game, e.g. to another crossword, need a new key, because the frame has no session. The
 * app opens links to the site's other pages in the browser, where the student is logged in.
 *
 * @param {MouseEvent} e
 * @param {Function} send sends a message to the app.
 */
const followLink = (e, send) => {
    const link = e.target.closest('a[href]');
    if (!link || e.defaultPrevented || link.getAttribute('href').startsWith('#')) {
        return;
    }
    const url = new URL(link.href);
    const isgame = link.href.startsWith(`${M.cfg.wwwroot}/mod/vocab/game/`) && url.pathname.endsWith('/play.php');
    if (isgame && url.searchParams.get('instanceid') === getFrame().dataset.instanceid) {
        e.preventDefault();
        goTo(link.href).catch(Notification.exception);
    } else if (link.href.startsWith(`${M.cfg.wwwroot}/`)) {
        e.preventDefault();
        send({open: link.href});
    }
};

/**
 * Start talking to the app.
 *
 * @param {Number} instanceid the game instance.
 */
export const init = (instanceid) => {
    const frame = getFrame();
    let height = 0;
    // The app's address is different on Android and iOS. Nothing secret is sent to it.
    const send = (message) => window.parent.postMessage({type: 'mod_vocab', instanceid, ...message}, '*');

    // Only the page around this one can send the token.
    window.addEventListener('message', (e) => {
        if (e.source === window.parent && e.data && e.data.type === 'mod_vocab_token' && e.data.token) {
            setToken(String(e.data.token));
        }
    });
    send({ready: true});

    // This measures the game, not the page: a page is never lower than its frame, so the frame would keep growing.
    const checkHeight = () => {
        const newheight = Math.ceil(frame.getBoundingClientRect().bottom + window.scrollY);
        if (Math.abs(newheight - height) > 1) {
            height = newheight;
            send({height});
        }
    };
    document.addEventListener('click', (e) => followLink(e, send));
    // Follow the link that was clicked before this was ready, if any (see game/frame.php).
    frame.dataset.ready = 1;
    frame.querySelector('a[data-clicked]')?.click();
    $(document).on(ModalEvents.shown, (e) => showOnScreen(e.target));
    checkHeight();
    setInterval(checkHeight, INTERVAL);
};
