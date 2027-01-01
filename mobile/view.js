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
 * Keep the list of games up to date in the Moodle app (see classes/output/mobile.php and templates/mobile_view.mustache).
 *
 * The app keeps a copy of each page, and may show it again for some time without asking the site. The list would then
 * say that a game is locked, although the student has just passed the words that open it. So the list is refreshed when:
 * - the app shows its copy
 * - the student comes back from a game in the app
 * - the student comes back to the app from the browser.
 * Without a connection, the app shows its copy.
 *
 * This file is plain JavaScript, run by the app, not an AMD module. "CMID" and "VIEWID" (which is different each time
 * that the site makes the page) are added before it by classes/output/mobile.php.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global CMID, VIEWID */

var page = this;
var storagekey = 'mod_vocab_view_' + this.CoreSitesProvider.getCurrentSite().getId() + '_' + CMID;

/**
 * Get the list from the site again. The app then runs this file again.
 */
function refresh() {
    if (window.modVocabRefreshing) {
        return;
    }
    window.modVocabRefreshing = true;
    var done = function() {
        // The app may take a moment to show the new list. Until then, do not refresh it again.
        setTimeout(function() {
            window.modVocabRefreshing = false;
        }, 1000);
    };
    page.refreshContent(false).then(done, done);
}

/**
 * Refresh the list when the student comes back to the app, if the list is on the screen.
 */
function resume() {
    var list = document.getElementById('mod_vocab-view-' + CMID);
    if (!document.hidden && list && list.offsetParent) {
        refresh();
    }
}

/**
 * Is this page a copy that the app has shown before?
 *
 * @returns {boolean}
 */
function isCopy() {
    try {
        var copy = window.localStorage.getItem(storagekey) === VIEWID;
        window.localStorage.setItem(storagekey, VIEWID);
        return copy;
    } catch (e) {
        return true; // We can't tell, so get the list again.
    }
}

// The app calls this when the student comes back from another page of the app.
var entered = Date.now();
this.ionViewDidEnter = function() {
    if (Date.now() - entered > 2000) { // I.e. not when the page is first opened.
        refresh();
    }
};

// The app runs this file each time that it shows the list, so the last listener is removed.
if (window.modVocabResume) {
    document.removeEventListener('visibilitychange', window.modVocabResume);
    document.removeEventListener('resume', window.modVocabResume);
}
window.modVocabResume = resume;
document.addEventListener('visibilitychange', resume);
document.addEventListener('resume', resume);

if (isCopy()) {
    setTimeout(refresh, 0);
}
