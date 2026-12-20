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

namespace mod_vocab\task;

use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\pronunciation;

/**
 * A background task that makes the missing audio of one word and its sample sentences, with a
 * speech provider of the AI bridge, as the teacher who asked for it.
 *
 * Each file is saved as soon as it is made. If the provider cannot be used for a while, e.g.
 * because of a rate limit, the rest is tried again later, a few times.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class make_audio extends \core\task\adhoc_task {
    /** The most times that a word's audio is tried without any progress. */
    const MAX_TRIES = 5;

    /** How long to wait before trying again, for each time that it has been tried. */
    const DELAY = 10 * MINSECS;

    /**
     * Get the name of this task, for the admin pages.
     *
     * @return string
     */
    public function get_name() {
        return get_string('makeaudiotask', 'mod_vocab');
    }

    /**
     * Queue a task for each of some words.
     *
     * @param int $vocabid
     * @param int[] $wordids
     * @param int $userid the teacher who asks for the audio.
     * @param int $providerid the speech provider, or aibridge::AUTOMATIC.
     * @param string[] $levels the levels of the sample sentences.
     * @param bool $allsenses
     * @return int the number of tasks.
     */
    public static function queue(
        int $vocabid,
        array $wordids,
        int $userid,
        int $providerid,
        array $levels,
        bool $allsenses
    ): int {
        $wordids = array_diff($wordids, self::get_pending_wordids());
        foreach ($wordids as $wordid) {
            self::queue_data((object) [
                'vocabid' => $vocabid,
                'wordid' => (int) $wordid,
                'providerid' => $providerid,
                'levels' => array_values($levels),
                'allsenses' => $allsenses,
                'tries' => 0,
            ], $userid);
        }
        return count($wordids);
    }

    /**
     * Queue a task.
     *
     * @param \stdClass $data
     * @param int $userid
     * @param int $delay in seconds.
     */
    protected static function queue_data(\stdClass $data, int $userid, int $delay = 0): void {
        $task = new self();
        $task->set_userid($userid);
        $task->set_custom_data($data);
        if ($delay) {
            $task->set_next_run_time(time() + $delay);
        }
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Get the words whose audio is being made, in any activity, as audio is shared by the whole site.
     *
     * @return int[] word ids.
     */
    public static function get_pending_wordids(): array {
        $wordids = [];
        foreach (\core\task\manager::get_adhoc_tasks('\\' . self::class) as $task) {
            $wordids[] = (int) ($task->get_custom_data()->wordid ?? 0);
        }
        return array_values(array_unique($wordids));
    }

    /**
     * Make the missing audio.
     */
    public function execute() {
        global $DB;
        $data = $this->get_custom_data();
        $vocab = $DB->get_record('vocab', ['id' => $data->vocabid]);
        $word = $DB->get_field('vocab_words', 'word', ['id' => $data->wordid]);
        $cm = ($vocab ? get_coursemodule_from_instance('vocab', $vocab->id) : false);
        if (!$cm || $word === false || !aibridge::is_enabled()) {
            return; // The activity or word has been deleted, or AI has been turned off.
        }
        $context = \context_module::instance($cm->id);
        $userid = (int) $this->get_userid();
        [$wordlang, $glosslang] = glossary::get_languages($vocab);
        $glossary = new glossary($wordlang, $glosslang, (array) $data->levels, !empty($data->allsenses));
        $missing = $glossary->get_missing_audio([$data->wordid => $word])[$data->wordid] ?? null;
        if (!$missing) {
            return;
        }
        $made = 0;
        $speak = function (string $text) use ($context, $userid, $wordlang, $data, &$made): ?\tool_aibridge\response {
            $language = str_replace('_', '-', $wordlang);
            $action = new \tool_aibridge\action\generate_speech($context->id, $userid, $text, '', $language);
            $action->set_purpose('mod_vocab', 'pronunciation');
            $response = \tool_aibridge\manager::process($action, max(0, (int) $data->providerid));
            if (!$response->get_success()) {
                mtrace("$text: " . $response->get_error());
                if ($response->is_temporary()) {
                    $this->try_again($data, $userid, $made);
                }
                // Otherwise it is not worth trying again, e.g. the API key is wrong.
                // Either way, teachers see that the word's audio is missing.
                return null;
            }
            $response->convert_media();
            $made++;
            return $response;
        };
        if ($missing['word']) {
            if (!$response = $speak($word)) {
                return;
            }
            pronunciation::save_word((int) $data->wordid, $word, $wordlang, $response);
        }
        foreach ($missing['samples'] as $sampleid => $sentence) {
            if (!$response = $speak($sentence)) {
                return;
            }
            pronunciation::save_sample($sampleid, $sentence, $response);
        }
        mtrace("$word: $made");
    }

    /**
     * Queue the rest of the audio for later, unless it has been tried too often without any progress.
     *
     * @param \stdClass $data
     * @param int $userid
     * @param int $made how many files were made this time.
     */
    protected function try_again(\stdClass $data, int $userid, int $made): void {
        $data->tries = ($made ? 1 : (int) $data->tries + 1);
        if ($data->tries < self::MAX_TRIES) {
            self::queue_data($data, $userid, self::DELAY * $data->tries);
        }
    }
}
