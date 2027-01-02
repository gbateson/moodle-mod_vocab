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

namespace vocabgame_chat;

use mod_vocab\aibridge;
use mod_vocab\dictionary;
use mod_vocab\glossary;
use mod_vocab\progress;
use tool_aibridge\core_bridge;
use tool_aibridge\manager;
use tool_aibridge\policy;
use tool_aibridge\provider;

/**
 * "Chat": students use the words in a short conversation with an AI, which plays a role, e.g. a waiter in a cafe.
 * At the end, the AI says how they used each word (see partner).
 *
 * The conversation is kept in the attempt (see conversation), so it can be continued later, e.g. if the AI does not
 * answer. Teachers can read it in the attempt's report.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\roundgame {
    /** Start the conversation. */
    const ACTION_START = 'start';

    /** Accept the AI policy, and start the conversation. */
    const ACTION_ACCEPT = 'accept';

    /** Send a message. */
    const ACTION_SAY = 'say';

    /** Ask the AI again, after an error. */
    const ACTION_RETRY = 'retry';

    /** Finish the conversation, and get the results. */
    const ACTION_FINISH = 'finish';

    /** What students can do. */
    const ACTIONS = [self::ACTION_START, self::ACTION_ACCEPT, self::ACTION_SAY, self::ACTION_RETRY, self::ACTION_FINISH];

    /** The comments are in the students' language. */
    const FEEDBACK_GLOSSLANG = 'glosslang';

    /** The comments are in the language that the students are learning. */
    const FEEDBACK_WORDLANG = 'wordlang';

    /** Students type and read. */
    const MODE_TYPED = 'typed';

    /** Students speak and listen. */
    const MODE_SPOKEN = 'spoken';

    /** Students choose how to have each conversation. */
    const MODE_CHOICE = 'choice';

    /** The default number of words in a conversation. */
    const DEFAULT_WORD_COUNT = 3;

    /** The choices for the number of words in a conversation. */
    const WORD_COUNTS = [1, 2, 3, 4, 5];

    /** The default number of messages that the student can send. */
    const DEFAULT_TURNS = 6;

    /** The choices for the number of messages. */
    const TURNS = [3, 4, 5, 6, 8, 10];

    /** The levels of the sample sentences, which have the forms of the words. */
    const DEFAULT_SAMPLE_LEVELS = ['A1', 'A2'];

    /**
     * Students use the words to communicate.
     *
     * @return string[]
     */
    public static function get_supported_stages(): array {
        return [progress::STAGE_PRODUCE];
    }

    /**
     * As with the quiz, the game is closed when all the words are completed.
     *
     * @return bool
     */
    public static function is_always_open(): bool {
        return false;
    }

    /**
     * The game can be played in the Moodle app.
     *
     * @return bool
     */
    public static function supports_app(): bool {
        return true;
    }

    /*////////////////////////////////////////
    // Settings.
    ////////////////////////////////////////*/

    /**
     * Add the game's settings to its settings form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    public static function add_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

        $modename = $prefix . 'mode';
        $modes = [self::MODE_CHOICE, self::MODE_SPOKEN, self::MODE_TYPED];
        $modes = array_combine($modes, array_map(fn($mode) => get_string('mode' . $mode, $plugin), $modes));
        $mform->addElement('select', $modename, get_string('mode', $plugin), $modes);
        $mform->addHelpButton($modename, 'mode', $plugin);
        $mform->setType($modename, PARAM_ALPHA);
        $mform->setDefault($modename, self::MODE_CHOICE);

        $name = $prefix . 'voice';
        $voices = [];
        foreach (voice::get_providers($context) as $id => $provider) {
            $voices[$id] = $provider->get_name();
        }
        if ($voices) {
            $voices = [aibridge::AUTOMATIC => get_string('aibridgeautomatic', 'mod_vocab')] + $voices;
        }
        $voices[self::AUDIO_BROWSER] = get_string('voicebrowser', $plugin);
        $mform->addElement('select', $name, get_string('voice', $plugin), $voices);
        $mform->addHelpButton($name, 'voice', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, array_key_first($voices));
        $mform->hideIf($name, $modename, 'eq', self::MODE_TYPED);

        $name = $prefix . 'hidetext';
        $mform->addElement('selectyesno', $name, get_string('hidetext', $plugin));
        $mform->addHelpButton($name, 'hidetext', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 1);
        $mform->hideIf($name, $modename, 'eq', self::MODE_TYPED);

        $name = $prefix . 'wordcount';
        $counts = array_combine(self::WORD_COUNTS, self::WORD_COUNTS);
        $mform->addElement('select', $name, get_string('wordcount', $plugin), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);

        $name = $prefix . 'turns';
        $mform->addElement('select', $name, get_string('turns', $plugin), array_combine(self::TURNS, self::TURNS));
        $mform->addHelpButton($name, 'turns', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_TURNS);

        $name = $prefix . 'situations';
        $mform->addElement('textarea', $name, get_string('situations', $plugin), ['rows' => 3, 'cols' => 50]);
        $mform->addHelpButton($name, 'situations', $plugin);
        $mform->setType($name, PARAM_TEXT);

        $name = $prefix . 'level';
        $mform->addElement('select', $name, get_string('level', $plugin), dictionary::get_level_menu());
        $mform->setType($name, PARAM_ALPHANUMEXT);
        $mform->setDefault($name, self::DEFAULT_LEVEL);

        $name = $prefix . 'feedbacklang';
        $mform->addElement('select', $name, get_string('feedbacklang', $plugin), [
            self::FEEDBACK_GLOSSLANG => get_string('feedbackglosslang', $plugin),
            self::FEEDBACK_WORDLANG => get_string('feedbackwordlang', $plugin),
        ]);
        $mform->setType($name, PARAM_ALPHA);
        $mform->setDefault($name, self::FEEDBACK_GLOSSLANG);

        $name = $prefix . 'provider';
        $providers = [aibridge::AUTOMATIC => get_string('aibridgeautomatic', 'mod_vocab')];
        foreach (self::get_providers($context) as $id => $provider) {
            $providers[$id] = $provider->get_name();
        }
        $mform->addElement('select', $name, get_string('provider', $plugin), $providers);
        $mform->addHelpButton($name, 'provider', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, aibridge::AUTOMATIC);

        self::add_material_settings($mform, $prefix, $context);
    }

    /**
     * Get the settings from the game's settings form.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        $feedbacklang = (string) ($data->{$prefix . 'feedbacklang'} ?? '');
        $mode = (string) ($data->{$prefix . 'mode'} ?? '');
        $settings = [
            'mode' => in_array($mode, [self::MODE_TYPED, self::MODE_SPOKEN], true) ? $mode : self::MODE_CHOICE,
            'voice' => (int) ($data->{$prefix . 'voice'} ?? aibridge::AUTOMATIC),
            'hidetext' => (int) ($data->{$prefix . 'hidetext'} ?? 1),
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
            'turns' => min(max(self::TURNS), max(1, (int) ($data->{$prefix . 'turns'} ?? self::DEFAULT_TURNS))),
            'situations' => trim((string) ($data->{$prefix . 'situations'} ?? '')),
            'level' => (string) ($data->{$prefix . 'level'} ?? self::DEFAULT_LEVEL),
            'feedbacklang' => $feedbacklang === self::FEEDBACK_WORDLANG ? $feedbacklang : self::FEEDBACK_GLOSSLANG,
            'provider' => (int) ($data->{$prefix . 'provider'} ?? aibridge::AUTOMATIC),
        ];
        // There are no settings for the sample sentences and the audio.
        return $settings + array_diff_key(parent::get_settings($data, $prefix), ['levels' => '', 'audio' => '']);
    }

    /**
     * There is nothing to check.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        return [];
    }

    /**
     * Get the providers that students can use: those that are shared with them. Teachers' own ones are not.
     * Some were made to assess files, e.g. recordings, and do not work without one, so they are not included.
     *
     * @param \context $context
     * @return provider[] provider id => provider.
     */
    protected static function get_providers(\context $context): array {
        if (!manager::is_external_allowed()) {
            return [];
        }
        $providers = provider::get_shared($context, [provider::CAPABILITY_TEXT, provider::CAPABILITY_MULTIMODAL]);
        return array_filter($providers, fn($provider) => !preg_match(
            '/\{\{FILE_(BASE64|URI)\}\}/',
            (string) $provider->get_record()->requesttemplate
        ));
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * Words are ready when they have a meaning, if the AI bridge is turned on.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        return aibridge::is_enabled() ? parent::get_ready_words($wordinstanceids) : [];
    }

    /**
     * Tell teachers if there is no AI for the students.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        $plugin = static::get_component();
        $providers = self::get_providers($this->context);
        $providerid = (int) $this->get_config('provider', aibridge::AUTOMATIC);
        if (!aibridge::is_enabled()) {
            $problems[] = get_string('problemdisabled', $plugin);
        } else if ($providerid > 0) {
            if (!isset($providers[$providerid])) {
                $problems[] = get_string('problemprovider', $plugin);
            }
        } else if (!$providers) {
            $iscore = get_config('tool_aibridge', 'coreroute') !== core_bridge::ROUTE_NEVER
                && core_bridge::is_action_available('\\core_ai\\aiactions\\generate_text');
            if (!$iscore) {
                $problems[] = get_string('problemnoproviders', $plugin);
            }
        }
        $voiceid = (int) $this->get_config('voice', aibridge::AUTOMATIC);
        if ($voiceid > 0 && $this->get_mode() !== self::MODE_TYPED && !isset(voice::get_providers($this->context)[$voiceid])) {
            $problems[] = get_string('problemvoice', $plugin);
        }
        return $problems;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Do students speak or type?
     *
     * @return string MODE_xxx
     */
    protected function get_mode(): string {
        return (string) $this->get_config('mode', self::MODE_CHOICE);
    }

    /**
     * Get the voice of the AI. If it is not available, the browser speaks.
     *
     * @param int $userid
     * @return voice
     */
    protected function get_voice(int $userid): voice {
        return new voice($this->context, $userid, (int) $this->get_config('voice', aibridge::AUTOMATIC));
    }

    /**
     * Get the audio of one of the AI's messages.
     *
     * @param \stdClass $attempt
     * @param int $number the number of the message in the conversation, from 0.
     * @return array see voice::speak().
     */
    public function speak_message(\stdClass $attempt, int $number): array {
        $conversation = new conversation($attempt);
        $message = $conversation->get_messages()[$number] ?? null;
        if (!$conversation->is_spoken() || !$message || $message['from'] !== conversation::FROM_AI) {
            return ['mimetype' => '', 'audio' => ''];
        }
        [$wordlang] = glossary::get_languages($this->vocab);
        $voice = $this->get_voice((int) $attempt->userid);
        return $voice->speak($message['text'], $voice->choose($conversation->get_voice(), (int) $attempt->id), $wordlang);
    }

    /**
     * Get the words of a conversation.
     *
     * @param \stdClass $attempt
     * @return array word => [id (the word instance id), gloss, definition, forms (string[])].
     */
    protected function get_chat_words(\stdClass $attempt): array {
        [$records, $entries] = $this->get_round_words($attempt);
        $words = [];
        foreach ($records as $id => $record) {
            $sense = $entries[$record->wordid][0];
            $samples = array_merge([], ...array_values($sense['samples']));
            $words[$record->word] = [
                'id' => (int) $id,
                'gloss' => $sense['gloss'],
                'definition' => $sense['definition'],
                'forms' => array_values(array_unique(array_merge([$record->word], array_column($samples, 'form')))),
            ];
        }
        return $words;
    }

    /**
     * Get the AI for a conversation.
     *
     * @param \stdClass $attempt
     * @param array $words see get_chat_words().
     * @param bool $spoken
     * @return partner
     */
    protected function get_partner(\stdClass $attempt, array $words, bool $spoken): partner {
        [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
        $feedbacklang = $this->get_config('feedbacklang', self::FEEDBACK_GLOSSLANG);
        $settings = [
            'wordlang' => $wordlang,
            'feedbacklang' => $feedbacklang === self::FEEDBACK_WORDLANG ? $wordlang : $glosslang,
            'level' => (string) $this->get_config('level', self::DEFAULT_LEVEL),
            'spoken' => $spoken,
        ];
        return new partner(
            $this->context,
            (int) $attempt->userid,
            (int) $this->get_config('provider', aibridge::AUTOMATIC),
            $settings,
            array_map(fn($word) => $word['definition'] !== '' ? $word['definition'] : $word['gloss'], $words)
        );
    }

    /**
     * How many messages can the student send?
     *
     * @return int
     */
    protected function get_turns(): int {
        return max(1, (int) $this->get_config('turns', self::DEFAULT_TURNS));
    }

    /**
     * Choose one of the situations of the teacher.
     *
     * @return string "" if the AI chooses a situation.
     */
    protected function choose_situation(): string {
        $lines = preg_split('/\R/u', (string) $this->get_config('situations', ''));
        $lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
        return $lines ? $lines[array_rand($lines)] : '';
    }

    /**
     * Save a conversation.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     */
    protected function save_conversation(\stdClass $attempt, conversation $conversation): void {
        global $DB;
        $attempt->data = $conversation->get_data();
        $attempt->timemodified = time();
        $DB->update_record('vocab_game_attempts', $attempt);
    }

    /**
     * A student does something in a conversation: one of ACTIONS. What the student wrote is saved before the AI is asked, so
     * it is not lost if the AI does not answer.
     *
     * @param \stdClass $attempt an unfinished attempt at this game.
     * @param int $step the step that the student's page shows. If it is not the last one, nothing is done.
     * @param string $action one of ACTIONS.
     * @param string $text for ACTION_SAY.
     * @param bool $spoken for ACTION_START and ACTION_ACCEPT: whether the student wants to speak, if they can choose.
     * @return array [\stdClass the attempt as it is now, string the code of the error, or ""].
     */
    public function do_action(\stdClass $attempt, int $step, string $action, string $text = '', bool $spoken = false): array {
        $conversation = new conversation($attempt);
        if ($conversation->get_step() !== $step) {
            return [$attempt, ''];
        }
        if ($action === self::ACTION_ACCEPT) {
            policy::accept((int) $attempt->userid, $this->context->id);
        }
        if (!policy::has_accepted((int) $attempt->userid)) {
            return [$attempt, 'policynotaccepted'];
        }
        $isstart = in_array($action, [self::ACTION_START, self::ACTION_ACCEPT], true);
        if ($isstart && $conversation->get_phase() === conversation::PHASE_NEW) {
            $mode = $this->get_mode();
            $conversation->set_spoken($mode === self::MODE_SPOKEN || ($mode === self::MODE_CHOICE && $spoken));
            $this->save_conversation($attempt, $conversation);
        }
        $words = $this->get_chat_words($attempt);
        $isopen = ($conversation->get_phase() === conversation::PHASE_OPEN);
        if ($action === self::ACTION_SAY) {
            if (!$isopen || $conversation->is_waiting() || trim($text) === '') {
                return [$attempt, ''];
            }
            $forms = array_map(fn($word) => $word['forms'], $words);
            $conversation->add_message(trim($text), $forms, $this->get_turns());
            $this->save_conversation($attempt, $conversation);
        } else if ($action === self::ACTION_FINISH) {
            if (!$isopen || !$conversation->count_turns()) {
                return [$attempt, ''];
            }
            $conversation->finish();
            $this->save_conversation($attempt, $conversation);
        }
        return $this->ask_partner($attempt, $conversation, $words);
    }

    /**
     * Get what is needed now from the AI: its first message, its next message, or the results.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     * @param array $words see get_chat_words().
     * @return array [\stdClass the attempt as it is now, string the code of the error, or ""].
     */
    protected function ask_partner(\stdClass $attempt, conversation $conversation, array $words): array {
        global $DB;
        $partner = $this->get_partner($attempt, $words, $conversation->is_spoken());
        $isnew = ($conversation->get_phase() === conversation::PHASE_NEW);
        if ($isnew) {
            if ($conversation->get_wanted_situation() === '') {
                $conversation->set_wanted_situation($this->choose_situation());
            }
            $answer = $partner->open($conversation->get_wanted_situation());
        } else if (!$conversation->is_waiting()) {
            return [$attempt, ''];
        } else if ($conversation->get_phase() === conversation::PHASE_FINISHING) {
            $answer = $partner->assess($conversation);
        } else {
            $answer = $partner->reply($conversation);
        }

        // That may have taken some time. If the conversation has changed, e.g. in another window, this answer is too late.
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
        $latest = new conversation($attempt);
        if ($attempt->status != progress::ATTEMPT_INPROGRESS || $latest->get_step() !== $conversation->get_step()) {
            return [$attempt, ''];
        }
        if ($answer === null) {
            return [$attempt, $partner->get_errorcode() ?: 'badreply'];
        }
        if ($isnew) {
            $conversation->open($answer);
        } else if (isset($answer['results'])) {
            $conversation->add_reply($answer['message']);
            $conversation->set_results($answer['results'], $answer['tips']);
        } else {
            $conversation->add_reply($answer['message']);
            array_map([$conversation, 'add_used_word'], $answer['used']);
        }
        $this->save_conversation($attempt, $conversation);
        if ($conversation->get_phase() === conversation::PHASE_DONE) {
            $this->finish_chat($attempt, $conversation, $words);
        }
        return [$attempt, ''];
    }

    /**
     * Score the words that were used. The others are taken out of the attempt, so that they come back in another one.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     * @param array $words see get_chat_words().
     */
    protected function finish_chat(\stdClass $attempt, conversation $conversation, array $words): void {
        global $DB;
        $scores = [];
        foreach ($conversation->get_results() as $result) {
            $score = partner::VERDICTS[$result['verdict']];
            if ($score !== null && isset($words[$result['word']])) {
                $scores[$words[$result['word']]['id']] = $score;
            }
        }
        $transaction = $DB->start_delegated_transaction();
        $unused = array_diff(progress::get_attempt_words((int) $attempt->id), array_keys($scores));
        $DB->delete_records_list('vocab_word_usages', 'id', array_keys($unused));
        $this->get_progress()->finish_attempt($attempt, $scores);
        $transaction->allow_commit();
    }

    /**
     * Get what the page shows of a conversation.
     *
     * @param \stdClass $attempt
     * @param string $errorcode the code of the last error, or "".
     * @return array see \vocabgame_chat\external\talk::execute_returns().
     */
    public function export_state(\stdClass $attempt, string $errorcode = ''): array {
        global $OUTPUT;
        $conversation = new conversation($attempt);
        $plugin = static::get_component();
        $done = ($conversation->get_phase() === conversation::PHASE_DONE);
        $error = '';
        if ($errorcode !== '' && $errorcode !== 'policynotaccepted') {
            $islimit = in_array($errorcode, ['siteratelimit', 'userratelimit', 'providerratelimit'], true);
            $error = $islimit ? get_string('error' . $errorcode, 'tool_aibridge') : get_string('errornoanswer', $plugin);
        }
        return [
            'step' => $conversation->get_step(),
            'phase' => $conversation->get_phase(),
            'situation' => $conversation->get_situation(),
            'character' => $conversation->get_character(),
            'spoken' => $conversation->is_spoken(),
            'hastext' => !$conversation->is_spoken() || $done || !$this->get_config('hidetext', 1),
            'hasvoice' => $conversation->is_spoken() && $this->get_voice((int) $attempt->userid)->is_available(),
            'messages' => $conversation->get_messages(),
            'used' => $conversation->get_used_words(),
            'turnsleft' => max(0, $this->get_turns() - $conversation->count_turns()),
            'canfinish' => $conversation->get_phase() === conversation::PHASE_OPEN && $conversation->count_turns() > 0,
            'waiting' => $conversation->is_waiting(),
            'needspolicy' => !policy::has_accepted((int) $attempt->userid),
            'error' => $error,
            'results' => $done
                ? $OUTPUT->render_from_template('vocabgame_chat/results', $this->export_results($conversation))
                : '',
        ];
    }

    /**
     * Get the results, for templates/results.mustache.
     *
     * @param conversation $conversation
     * @return array
     */
    protected function export_results(conversation $conversation): array {
        $plugin = static::get_component();
        [$wordlang] = glossary::get_languages($this->vocab);
        $colors = ['right' => 'success', 'nearly' => 'warning', 'wrong' => 'danger', 'unused' => 'secondary'];
        $results = array_map(fn($result) => [
            'word' => $result['word'],
            'form' => $result['form'],
            'verdict' => get_string('verdict' . $result['verdict'], $plugin),
            'color' => $colors[$result['verdict']],
            'isdark' => $result['verdict'] === 'nearly',
            'comment' => $result['comment'],
        ], $conversation->get_results());
        return [
            'wordlang' => str_replace('_', '-', $wordlang),
            'results' => $results,
            'hastips' => (bool) $conversation->get_tips(),
            'tips' => $conversation->get_tips(),
        ];
    }

    /**
     * Get the words and the state of a conversation, for templates/chat.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_round(\stdClass $attempt): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $words = [];
        foreach ($this->get_chat_words($attempt) as $word => $item) {
            $words[] = ['word' => (string) $word, 'gloss' => $item['gloss'], 'definition' => $item['definition']];
        }
        $userid = (int) $attempt->userid;
        $needspolicy = !policy::has_accepted($userid);
        return [
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'words' => $words,
            'maxlength' => conversation::MAX_LENGTH,
            'canchoose' => $this->get_mode() === self::MODE_CHOICE,
            'isspoken' => $this->get_mode() === self::MODE_SPOKEN,
            'startaction' => $needspolicy ? self::ACTION_ACCEPT : self::ACTION_START,
            'state' => json_encode($this->export_state($attempt)),
            'policy' => $needspolicy ? [
                'text' => policy::get_text(),
                'notices' => array_values(policy::get_data_notices($this->context, $userid)),
            ] : null,
        ];
    }

    /**
     * Show the conversation and the results, for the attempt's report.
     *
     * @param \stdClass $attempt
     * @return string HTML
     */
    public function render_attempt(\stdClass $attempt): string {
        global $OUTPUT;
        $conversation = new conversation($attempt);
        if (!$conversation->get_messages()) {
            return '';
        }
        $messages = array_map(fn($message) => [
            'isstudent' => $message['from'] === conversation::FROM_STUDENT,
            'text' => $message['text'],
        ], $conversation->get_messages());
        return $OUTPUT->render_from_template('vocabgame_chat/report', [
            'situation' => $conversation->get_situation(),
            'character' => $conversation->get_character(),
            'spoken' => $conversation->is_spoken(),
            'messages' => $messages,
        ] + $this->export_results($conversation));
    }

    /**
     * Get the conversation, for a privacy request.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public static function export_personal_data(\stdClass $attempt): array {
        $conversation = new conversation($attempt);
        return [
            'situation' => $conversation->get_situation(),
            'messages' => $conversation->get_messages(),
            'results' => $conversation->get_results(),
            'tips' => $conversation->get_tips(),
        ];
    }
}
