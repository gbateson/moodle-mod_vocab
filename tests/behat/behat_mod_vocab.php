<?php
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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\PyStringNode;
use Behat\Mink\Exception\ExpectationException;

/**
 * Steps for the Vocabulary activity.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_vocab extends behat_base {
    /**
     * Open a game as the Moodle app does: on a page of another site, with the app's own template and JavaScript (see
     * mobile/game.js), and only the app's web service token. The user does not need to log in. Then go into the frame.
     *
     * @Given /^I open the "(?P<game>[^"]+)" game of "(?P<vocab>[^"]+)" in the Moodle app as "(?P<username>[^"]+)"$/
     * @param string $game the name of the game's plugin.
     * @param string $vocab the idnumber of the activity.
     * @param string $username
     */
    public function i_open_the_game_in_the_moodle_app(string $game, string $vocab, string $username): void {
        global $CFG, $DB;
        // Turn on the web services that the app uses.
        set_config('enablewebservices', 1);
        set_config('enablemobilewebservice', 1);
        set_config('webserviceprotocols', 'rest');
        $service = $DB->get_record('external_services', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE], '*', MUST_EXIST);
        $DB->set_field('external_services', 'enabled', 1, ['id' => $service->id]);
        $context = context_system::instance();
        assign_capability('webservice/rest:use', CAP_ALLOW, $CFG->defaultuserroleid, $context->id, true);
        // The test browser is not the app, which can always show the site in frames.
        set_config('allowframembedding', 1);

        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        $token = \core_external\util::generate_token(EXTERNAL_TOKEN_PERMANENT, $service, $user->id, $context);
        $sql = 'SELECT vgi.id
                  FROM {vocab_game_instances} vgi
                  JOIN {vocab_games} vg ON vg.id = vgi.gameid
                  JOIN {course_modules} cm ON cm.instance = vgi.vocabid
                  JOIN {modules} m ON m.id = cm.module AND m.name = ?
                 WHERE vg.name = ? AND cm.idnumber = ?';
        $instanceid = (int) $DB->get_field_sql($sql, ['vocab', $game, $vocab], MUST_EXIST);

        $this->getSession()->visit($this->get_other_site_url('/mod/vocab/tests/fixtures/app.html'));
        $this->execute_script('
            const siteurl = ' . json_encode($CFG->wwwroot) . ';
            const token = ' . json_encode($token) . ';
            const call = async(name, args) => {
                const values = {wstoken: token, moodlewsrestformat: "json", wsfunction: name, ...args};
                const url = siteurl + "/webservice/rest/server.php";
                const reply = await fetch(url, {method: "POST", body: new URLSearchParams(values)});
                const result = await reply.json();
                if (result.exception) {
                    throw new Error(result.message);
                }
                return result;
            };
            // What mobile/game.js uses of the app.
            const site = {getURL: () => siteurl, getToken: () => token, write: call};
            const app = {CoreSitesProvider: {getCurrentSite: () => site}};
            const openGame = async() => {
                const content = await call("tool_mobile_get_content", {
                    component: "mod_vocab", method: "mobile_view_game",
                    "args[0][name]": "instanceid", "args[0][value]": ' . $instanceid . '
                });
                // When a page is refreshed, the app runs the JavaScript before it removes the old page.
                const old = document.getElementById("page");
                const page = document.createElement("div");
                page.innerHTML = content.templates[0].html;
                document.body.append(page);
                new Function(content.javascript).call(app);
                if (old) {
                    old.remove();
                }
                page.id = "page";
            };
            const hasFrame = async() => {
                while (!document.querySelector("#page iframe")) {
                    await new Promise((resolve) => setTimeout(resolve, 50));
                }
            };
            // The student opens the game, then refreshes it.
            openGame().then(hasFrame).then(openGame).then(hasFrame).then(() => {
                document.body.dataset.opened = 1;
            }).catch((error) => {
                document.body.textContent = error.message;
            });
        ');
        $this->spin(function () {
            return $this->evaluate_script('return document.body.dataset.opened ? 1 : 0') > 0;
        }, [], 20, new ExpectationException('The game was not opened.', $this->getSession()));
        $this->getSession()->switchToIFrame($this->evaluate_script('return document.querySelector("iframe").name'));
        // Nothing is pending before the page has loaded, so wait for that first.
        $this->spin(function () {
            return $this->evaluate_script('return document.querySelector("#mod_vocab-frame[data-ready]") ? 1 : 0') > 0;
        }, [], 20, new ExpectationException('The game did not start.', $this->getSession()));
        $this->wait_for_pending_js();
    }

    /**
     * Check that the game's frame in the app is as high as the game, so that nothing is hidden.
     *
     * @Then the whole game should be shown in the Moodle app
     */
    public function the_whole_game_should_be_shown_in_the_moodle_app(): void {
        $script = 'return document.getElementById("mod_vocab-frame").getBoundingClientRect().bottom + window.scrollY
            <= window.innerHeight && document.documentElement.scrollWidth <= window.innerWidth';
        $this->spin(
            fn() => $this->evaluate_script($script),
            [],
            10,
            new ExpectationException('The frame is smaller than the game.', $this->getSession())
        );
    }

    /**
     * Check that the browser can load every recording on the page.
     *
     * @Then /^the browser should load (?P<count>\d+) recordings?$/
     * @param int $count how many there should be.
     */
    public function the_browser_should_load_recordings(int $count): void {
        $script = 'return [...document.querySelectorAll("#mod_vocab-frame audio, #mod_vocab-frame video")]
            .filter((media) => media.readyState >= 1).length';
        $this->spin(
            fn() => (int) $this->evaluate_script($script) === $count,
            [],
            15,
            new ExpectationException('The recordings did not load.', $this->getSession())
        );
    }

    /**
     * Get the address of a page of this site by another name of its server, e.g. its IP address, so that the browser
     * treats it as another site, as the app is. If no other name works, the site's own address is used.
     *
     * @param string $path
     * @return string
     */
    protected function get_other_site_url(string $path): string {
        $url = (new moodle_url($path))->out(false);
        $host = parse_url($url, PHP_URL_HOST);
        foreach (array_unique([gethostbyname($host), '127.0.0.1', 'localhost']) as $name) {
            $other = preg_replace('#^(\w+://)' . preg_quote($host, '#') . '#', '${1}' . $name, $url);
            $content = @file_get_contents($other, false, stream_context_create(['http' => ['timeout' => 3]]));
            if ($name !== $host && $content && strpos($content, '<title>Vocabulary app test</title>')) {
                return $other;
            }
        }
        return $url;
    }

    /**
     * Set what the AI will reply, as tests have no AI (see \mod_vocab\aipartner::send()).
     *
     * @Given /^the AI will reply:$/
     * @param PyStringNode $replies one on each line. An empty line, or the end, means that the AI does not answer.
     */
    public function the_ai_will_reply(PyStringNode $replies): void {
        set_config('testreplies', json_encode(array_map('trim', $replies->getStrings())), 'mod_vocab');
    }
}
