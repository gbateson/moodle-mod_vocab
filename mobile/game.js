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
 * Show a game in a frame in the Moodle app (see classes/output/mobile.php and templates/mobile_game.mustache).
 *
 * The frame has no session, as phones may not keep cookies in frames. It is opened with a single-use key from the site
 * and, when it is ready, it is sent the app's web service token. The token is only sent to the site's own address.
 *
 * This file is plain JavaScript, run by the app, not an AMD module. "INSTANCEID", "CONTAINERID" and "FAILED" (a message)
 * are added before it by classes/output/mobile.php. CONTAINERID is different each time that the game is opened: when a
 * student refreshes the page, the app runs this file while the old page is still there, and the frame must go in the new one.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global INSTANCEID, CONTAINERID, FAILED */

/** How long to wait for a game to start, in milliseconds, before saying that it failed. */
var READY_TIMEOUT = 30000;

var site = this.CoreSitesProvider.getCurrentSite();
var siteurl = site.getURL().replace(/\/+$/, '');
var origin = new URL(siteurl).origin;
var ready = false;

/**
 * Show a message instead of "Loading...".
 *
 * @param {HTMLElement} container
 * @param {string} text or '' for no message.
 */
function showMessage(container, text) {
    var message = container.querySelector('p');
    message.textContent = text;
    message.style.display = text ? '' : 'none';
}

/**
 * Receive messages from the frame: it is ready, its height has changed, or a link to another page was clicked.
 *
 * @param {MessageEvent} e
 */
function receive(e) {
    var data = e.data;
    var container = document.getElementById(CONTAINERID);
    var iframe = container ? container.querySelector('iframe') : null;
    if (!iframe || e.source !== iframe.contentWindow || e.origin !== origin || !data || data.type !== 'mod_vocab') {
        return;
    }
    if (data.ready) {
        if (ready) {
            // The game has gone to another page, e.g. the results, which the student should see from the top.
            container.scrollIntoView();
        }
        ready = true;
        showMessage(container, '');
        iframe.contentWindow.postMessage({type: 'mod_vocab_token', token: site.getToken()}, origin);
    }
    if (data.height) {
        iframe.style.height = (Math.ceil(data.height) + 16) + 'px';
    }
    if (data.open && String(data.open).indexOf(siteurl + '/') === 0) {
        site.openInBrowserWithAutoLogin(String(data.open));
    }
}

/**
 * Open the game in a frame.
 *
 * @param {HTMLElement} container
 * @param {string} key
 */
function openGame(container, key) {
    var iframe = document.createElement('iframe');
    iframe.name = CONTAINERID + '-iframe';
    // On iOS, a frame with "width: 100%" stretches to fit its content. With these, it is as wide as the screen.
    iframe.style.width = '1px';
    iframe.style.minWidth = '100%';
    iframe.style.border = '0';
    iframe.setAttribute('scrolling', 'no');
    // SpeakUp questions record audio and video. Not all browsers allow it when the site is named, so allow it for any address:
    // the frame only shows the site.
    iframe.setAttribute('allow', 'microphone *; camera *; autoplay *; fullscreen *');
    if (!window.cordova) {
        // This is the version of the app for browsers, not the one for phones. It only allows frames from other sites if they
        // say that they need no cookies. This must be set before the frame is added to the page.
        iframe.setAttribute('credentialless', '');
    }
    container.appendChild(iframe);

    // The values are posted, so that the key is not in the address.
    var form = document.createElement('form');
    form.method = 'post';
    form.action = siteurl + '/mod/vocab/game/frame.php';
    form.target = iframe.name;
    form.style.display = 'none';
    var values = {instanceid: INSTANCEID, key: key};
    Object.keys(values).forEach(function(name) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = values[name];
        form.appendChild(input);
    });
    container.appendChild(form);
    form.submit();
    form.remove();

    // The page may arrive without its JavaScript, e.g. if something between the phone and the site blocks it.
    setTimeout(function() {
        if (!ready) {
            showMessage(container, FAILED);
        }
    }, READY_TIMEOUT);
}

/**
 * Wait until the app shows the template, then get a key, and open the game.
 *
 * @param {number} tries
 */
function start(tries) {
    var container = document.getElementById(CONTAINERID);
    if (!container) {
        if (tries < 100) {
            setTimeout(function() {
                start(tries + 1);
            }, 100);
        }
        return;
    }
    if (container.querySelector('iframe')) {
        return;
    }
    site.write('mod_vocab_get_game_key', {instanceid: INSTANCEID}).then(function(result) {
        openGame(container, result.key);
        return result;
    }).catch(function(error) {
        // E.g. there is no connection.
        showMessage(container, (error && error.message) || FAILED);
    });
}

// The app runs this file each time that a game is opened, so the last listener is removed.
if (window.modVocabReceive) {
    window.removeEventListener('message', window.modVocabReceive);
}
window.modVocabReceive = receive;
window.addEventListener('message', receive);
start(0);
