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

namespace vocabgame_talk;

use mod_vocab\aibridge;
use mod_vocab\glossary;
use mod_vocab\progress;
use tool_aibridge\action\open_live;
use tool_aibridge\live\conversation as live;
use tool_aibridge\live\service;
use tool_aibridge\manager;
use tool_aibridge\policy;
use tool_aibridge\provider;
use tool_aibridge\response;

/**
 * "Talk": students use the words in a live spoken conversation with an AI, as on the phone.
 *
 * The sound goes directly between the student's browser and the AI. The AI bridge opens the conversation, limits its
 * time, and ends it. Then the browser sends what was said, and another AI, which reads text, assesses it (see partner).
 *
 * There are four scores, but only the verdict on each word decides whether the word is learned. The student can try the
 * same conversation again, and the best result for each word counts.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class game extends \mod_vocab\aigame {
    /** Get a situation. */
    const ACTION_PREPARE = 'prepare';

    /** Accept the AI policy, and get a situation. */
    const ACTION_ACCEPT = 'accept';

    /** Get the results of a conversation that is over. */
    const ACTION_ASSESS = 'assess';

    /** After the results: try the same conversation again. */
    const ACTION_AGAIN = 'again';

    /** Do not try the same conversation again, but get other words. */
    const ACTION_SKIP = 'skip';

    /** What students can do. Talking is not one of these: see open_live(), wrap_up() and finish_live(). */
    const ACTIONS = [
        self::ACTION_PREPARE, self::ACTION_ACCEPT, self::ACTION_ASSESS, self::ACTION_AGAIN, self::ACTION_SKIP,
    ];

    /** The services for live conversations to which amd/src/services.js can connect (see \tool_aibridge\live\service). */
    const SERVICES = ['openai'];

    /** The default length of a conversation, in seconds. */
    const DEFAULT_SECONDS = 180;

    /** The choices for the length of a conversation, in minutes. */
    const MINUTES = [1, 2, 3, 4, 5, 7, 10];

    /** The scores that students see, in this order. */
    const SCORES = ['vocabulary', 'grammar', 'conversation', 'flow'];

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

        $name = $prefix . 'seconds';
        $choices = [];
        foreach (self::MINUTES as $minutes) {
            $choices[$minutes * MINSECS] = format_time($minutes * MINSECS);
        }
        $mform->addElement('select', $name, get_string('seconds', $plugin), $choices);
        $mform->addHelpButton($name, 'seconds', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_SECONDS);

        self::add_word_count_setting($mform, $prefix);

        $name = $prefix . 'liveprovider';
        $providers = [aibridge::AUTOMATIC => get_string('aibridgeautomatic', 'mod_vocab')];
        foreach (self::get_live_providers($context) as $id => $provider) {
            $providers[$id] = $provider->get_name();
        }
        $mform->addElement('select', $name, get_string('liveprovider', $plugin), $providers);
        $mform->addHelpButton($name, 'liveprovider', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, aibridge::AUTOMATIC);

        $name = $prefix . 'hidetext';
        $mform->addElement('selectyesno', $name, get_string('hidetext', $plugin));
        $mform->addHelpButton($name, 'hidetext', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 1);

        self::add_conversation_settings($mform, $prefix, $context);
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
        $seconds = (int) ($data->{$prefix . 'seconds'} ?? self::DEFAULT_SECONDS);
        $settings = [
            'seconds' => min(max(self::MINUTES) * MINSECS, max(min(self::MINUTES) * MINSECS, $seconds)),
            'liveprovider' => (int) ($data->{$prefix . 'liveprovider'} ?? aibridge::AUTOMATIC),
            'hidetext' => (int) ($data->{$prefix . 'hidetext'} ?? 1),
        ];
        return $settings + parent::get_settings($data, $prefix);
    }

    /**
     * Get the providers of live conversations that are shared with students, and to which the browser can connect.
     *
     * @param \context $context
     * @return provider[] provider id => provider.
     */
    protected static function get_live_providers(\context $context): array {
        if (!aibridge::is_enabled() || !manager::is_external_allowed()) {
            return [];
        }
        return array_filter(provider::get_shared($context, [provider::CAPABILITY_LIVE]), function ($provider) {
            $service = service::create($provider);
            return $service && in_array($service->get_name(), self::SERVICES, true);
        });
    }

    /**
     * Get the provider that the students talk with.
     *
     * @return provider|null
     */
    protected function get_live_provider(): ?provider {
        $providers = self::get_live_providers($this->context);
        $id = (int) $this->get_config('liveprovider', aibridge::AUTOMATIC);
        return ($id > 0 ? ($providers[$id] ?? null) : reset($providers)) ?: null;
    }

    /**
     * Tell teachers if the students have no AI to talk with.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $problems = parent::get_problems();
        if (aibridge::is_enabled() && !$this->get_live_provider()) {
            $problems[] = get_string('problemlive', static::get_component());
        }
        return $problems;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get the AI that plans and assesses the conversation.
     *
     * @param \stdClass $attempt
     * @param array $words see get_conversation_words().
     * @return partner
     */
    protected function get_partner(\stdClass $attempt, array $words): partner {
        return new partner(
            $this->context,
            (int) $attempt->userid,
            (int) $this->get_config('provider', aibridge::AUTOMATIC),
            $this->get_language_settings(),
            self::get_meanings($words)
        );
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
     * A student does something before or after a conversation: one of ACTIONS.
     *
     * @param \stdClass $attempt an attempt at this game.
     * @param int $step the step that the student's page shows. If it is not the last one, nothing is done.
     * @param string $action one of ACTIONS.
     * @return array [\stdClass the attempt as it is now, string the code of the error, or "", bool whether the page must be
     *     loaded again, as the student has another attempt].
     */
    public function do_action(\stdClass $attempt, int $step, string $action): array {
        $conversation = new conversation($attempt);
        $phase = $conversation->get('phase');
        if ($conversation->get('step') !== $step) {
            return [$attempt, '', false];
        }
        if ($action === self::ACTION_AGAIN) {
            return [$attempt, '', $this->try_again($attempt, $conversation)];
        }
        if ($attempt->status != progress::ATTEMPT_INPROGRESS) {
            return [$attempt, '', false];
        }
        if ($action === self::ACTION_SKIP) {
            $isskipped = ($phase === conversation::PHASE_READY && $conversation->get('previous'));
            if ($isskipped) {
                $this->get_progress()->delete_attempt($attempt);
            }
            return [$attempt, '', $isskipped];
        }
        if ($action === self::ACTION_ACCEPT) {
            policy::accept((int) $attempt->userid, $this->context->id);
        }
        if (!policy::has_accepted((int) $attempt->userid)) {
            return [$attempt, 'policynotaccepted', false];
        }
        $isassess = ($action === self::ACTION_ASSESS);
        if ($phase !== ($isassess ? conversation::PHASE_FINISHING : conversation::PHASE_NEW)) {
            return [$attempt, '', false];
        }
        [$attempt, $errorcode] = $this->ask_partner($attempt, $conversation);
        return [$attempt, $errorcode, false];
    }

    /**
     * Get what is needed now from the AI: a situation, or the results.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     * @return array [\stdClass the attempt as it is now, string the code of the error, or ""].
     */
    protected function ask_partner(\stdClass $attempt, conversation $conversation): array {
        global $DB;
        $words = $this->get_conversation_words($attempt);
        $partner = $this->get_partner($attempt, $words);
        $isnew = ($conversation->get('phase') === conversation::PHASE_NEW);
        if ($isnew) {
            $wanted = $this->choose_situation();
            $answer = $partner->prepare($wanted);
        } else {
            $answer = $partner->assess($conversation);
        }

        // That may have taken some time. If the conversation has changed, e.g. in another window, this answer is too late.
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
        $conversation = new conversation($attempt);
        if (
            $attempt->status != progress::ATTEMPT_INPROGRESS
            || $conversation->get('phase') !== ($isnew ? conversation::PHASE_NEW : conversation::PHASE_FINISHING)
        ) {
            return [$attempt, ''];
        }
        if ($answer === null) {
            return [$attempt, $partner->get_errorcode() ?: 'badreply'];
        }
        if ($isnew) {
            $conversation->set_wanted_situation($wanted);
            $conversation->prepare($answer, array_column($words, 'id'));
            $this->save_conversation($attempt, $conversation);
        } else {
            $conversation->set_results($answer, flow::get_score(
                $conversation->get_student_texts(),
                $conversation->get('waits'),
                $conversation->get('seconds'),
                $this->get_language_settings()['level']
            ));
            $this->save_conversation($attempt, $conversation);
            $this->finish_talk($attempt, $conversation, $words);
        }
        return [$attempt, ''];
    }

    /**
     * Score the words that were used. The others are taken out of the attempt, so that they come back in another one.
     *
     * If the student tried again, only words that went better than before are scored: the best result counts, and the same
     * success does not count twice.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     * @param array $words see get_conversation_words().
     */
    protected function finish_talk(\stdClass $attempt, conversation $conversation, array $words): void {
        global $DB;
        $before = $conversation->get_best_scores(false);
        $scores = [];
        $used = [];
        foreach ($conversation->get('results') as $result) {
            $word = $result['word'];
            $score = partner::VERDICTS[$result['verdict']];
            if ($score === null || !isset($words[$word])) {
                continue;
            }
            $used[] = $score;
            if (!isset($before[$word]) || $score > $before[$word]) {
                $scores[$words[$word]['id']] = $score;
            }
        }
        $transaction = $DB->start_delegated_transaction();
        $others = array_diff(progress::get_attempt_words((int) $attempt->id), array_keys($scores));
        $DB->delete_records_list('vocab_word_usages', 'id', array_keys($others));
        $this->get_progress()->finish_attempt($attempt, $scores);
        if ($used && count($used) > count($scores)) {
            // The attempt's own score is for all the words that were used in it.
            $attempt->score = round(100 * array_sum($used) / count($used), 2);
            $DB->set_field('vocab_game_attempts', 'score', $attempt->score, ['id' => $attempt->id]);
        }
        $transaction->allow_commit();
    }

    /**
     * Start a new attempt at the same conversation.
     *
     * @param \stdClass $attempt
     * @param conversation $conversation
     * @return bool whether the student has another attempt now.
     */
    protected function try_again(\stdClass $attempt, conversation $conversation): bool {
        if ($conversation->get('phase') !== conversation::PHASE_DONE) {
            return false;
        }
        $userid = (int) $attempt->userid;
        if (progress::get_unfinished_attempt((int) $this->instance->id, $userid)) {
            return true; // E.g. from another window.
        }
        $words = array_intersect($conversation->get('wordids'), array_keys($this->get_progress()->get_words()));
        $words = $this->get_ready_words(array_map('intval', $words));
        if (!$words) {
            return false;
        }
        $this->get_progress()->start_attempt($this->instance, $userid, $words, 0, $conversation->get_next());
        return true;
    }

    /*////////////////////////////////////////
    // Talking.
    ////////////////////////////////////////*/

    /**
     * Connect the student's browser to the AI.
     *
     * @param \stdClass $attempt
     * @param string $offer how the browser can be reached.
     * @return array answer (string, what the browser needs to connect), seconds (int, the time limit) and error (string).
     */
    public function open_live(\stdClass $attempt, string $offer): array {
        global $DB;
        $userid = (int) $attempt->userid;
        $conversation = new conversation($attempt);
        $provider = $this->get_live_provider();
        if ($conversation->get('phase') !== conversation::PHASE_READY || !$provider) {
            return ['answer' => '', 'seconds' => 0, 'error' => $this->get_error_text('noproviders')];
        }
        $partner = $this->get_partner($attempt, $this->get_conversation_words($attempt));
        $action = new open_live(
            $this->context->id,
            $userid,
            $partner->get_instructions($conversation),
            $partner->get_greeting(),
            $offer,
            self::choose_voice($provider, $conversation->get('voice'), (int) $attempt->id)
        );
        $action->set_purpose(static::get_component(), 'talk');
        $response = $this->send_open($action, $provider);
        if (!$response->get_success()) {
            return ['answer' => '', 'seconds' => 0, 'error' => $this->get_error_text($response->get_errorcode())];
        }
        // Connecting takes a moment, so get the latest data.
        $attempt = $DB->get_record('vocab_game_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
        $conversation = new conversation($attempt);
        $conversation->set_live($response->get_conversationid());
        $this->save_conversation($attempt, $conversation);
        return ['answer' => $response->get_content(), 'seconds' => $response->get_seconds(), 'error' => ''];
    }

    /**
     * Ask the AI bridge to open a conversation.
     *
     * @param open_live $action
     * @param provider $provider
     * @return response
     */
    protected function send_open(open_live $action, provider $provider): response {
        $seconds = (int) $this->get_config('seconds', self::DEFAULT_SECONDS);
        if (defined('BEHAT_SITE_RUNNING')) {
            // Browser tests have no AI. They replace the browser's part (see tests/behat/behat_vocabgame_talk.php).
            return response::success(response::ROUTE_EXTERNAL, $provider->get_id(), $provider->get_name())
                ->set_content('test')->set_conversation(0, $seconds);
        }
        return live::open($action, $seconds, $provider->get_id());
    }

    /**
     * Choose a voice.
     *
     * @param provider $provider
     * @param string $gender "female", "male", or "" for any.
     * @param int $number the same number always gives the same voice.
     * @return string "" for the provider's default voice.
     */
    protected static function choose_voice(provider $provider, string $gender, int $number): string {
        $voices = array_filter($provider->get_voices(), fn($voice) => $gender === '' || $voice['gender'] === $gender);
        $names = array_keys($voices);
        return $names ? (string) $names[$number % count($names)] : '';
    }

    /**
     * Get the conversation in the AI bridge.
     *
     * @param conversation $conversation
     * @param int $userid
     * @return live|null null if there is none.
     */
    protected static function get_live(conversation $conversation, int $userid): ?live {
        try {
            return $conversation->get('liveid') ? live::get($conversation->get('liveid'), $userid) : null;
        } catch (\dml_missing_record_exception $e) {
            return null;
        }
    }

    /**
     * The time is nearly up: tell the AI to say goodbye.
     *
     * @param \stdClass $attempt
     * @return bool whether the AI was told.
     */
    public function wrap_up(\stdClass $attempt): bool {
        $live = self::get_live(new conversation($attempt), (int) $attempt->userid);
        return $live && $live->wrap_up();
    }

    /**
     * End the conversation, and save what was said. This is quick, as the page may be closing. The results come later: see
     * ACTION_ASSESS.
     *
     * @param \stdClass $attempt
     * @param array $messages each with from and text.
     * @param float[] $waits how long the student waited before they spoke, in seconds.
     * @return array [\stdClass the attempt as it is now, string the code of the error, or ""].
     */
    public function finish_live(\stdClass $attempt, array $messages, array $waits): array {
        $conversation = new conversation($attempt);
        if ($conversation->get('phase') !== conversation::PHASE_READY) {
            return [$attempt, ''];
        }
        $seconds = 0;
        if ($live = self::get_live($conversation, (int) $attempt->userid)) {
            $live->finish();
            $seconds = $live->get_seconds();
        } else if (!defined('BEHAT_SITE_RUNNING')) {
            return [$attempt, '']; // There was no conversation.
        }
        $forms = array_map(fn($word) => $word['forms'], $this->get_conversation_words($attempt));
        $said = $conversation->finish($messages, $waits, $seconds, $forms);
        $this->save_conversation($attempt, $conversation);
        return [$attempt, $said ? '' : 'nothingsaid'];
    }

    /*////////////////////////////////////////
    // Showing.
    ////////////////////////////////////////*/

    /**
     * Get the text of an error, for students.
     *
     * @param string $errorcode
     * @return string "" if there is nothing to say.
     */
    protected function get_error_text(string $errorcode): string {
        if ($errorcode === '' || $errorcode === 'policynotaccepted') {
            return '';
        }
        $limits = [
            'siteratelimit', 'userratelimit', 'providerratelimit', 'livebusy', 'livesitelimit', 'liveuserlimit',
        ];
        if (in_array($errorcode, $limits, true)) {
            return get_string('error' . $errorcode, 'tool_aibridge');
        }
        return get_string($errorcode === 'nothingsaid' ? 'errornothingsaid' : 'errornoanswer', static::get_component());
    }

    /**
     * Get what the page shows of a conversation.
     *
     * @param \stdClass $attempt
     * @param string $errorcode the code of the last error, or "".
     * @param bool $reload whether the student has another attempt now.
     * @return array see \vocabgame_talk\external\talk_api::get_state_structure().
     */
    public function export_state(\stdClass $attempt, string $errorcode = '', bool $reload = false): array {
        global $OUTPUT;
        $conversation = new conversation($attempt);
        $userid = (int) $attempt->userid;
        $isdone = ($conversation->get('phase') === conversation::PHASE_DONE);
        $provider = $this->get_live_provider();
        $left = $provider ? live::get_seconds_left($userid, $provider)[0] : 0;
        return [
            'step' => $conversation->get('step'),
            'phase' => $conversation->get('phase'),
            'situation' => $conversation->get('situation'),
            'character' => $conversation->get('character'),
            'messages' => $conversation->get('messages'),
            'used' => $conversation->get('used'),
            'secondsleft' => $left === PHP_INT_MAX ? -1 : $left,
            'canstart' => $left >= live::MIN_SECONDS,
            'needspolicy' => !policy::has_accepted($userid),
            'error' => $this->get_error_text($errorcode),
            'reload' => $reload,
            'results' => $isdone
                ? $OUTPUT->render_from_template('vocabgame_talk/results', $this->export_results($conversation))
                : '',
        ];
    }

    /**
     * Get the feedback, for templates/feedback.mustache.
     *
     * @param array $feedback see partner::assess().
     * @return array
     */
    protected function export_feedback(array $feedback): array {
        [$wordlang] = glossary::get_languages($this->vocab);
        return [
            'wordlang' => str_replace('_', '-', $wordlang),
            'good' => $feedback['good'] ?? '',
            'hasbetter' => !empty($feedback['better']),
            'better' => $feedback['better'] ?? [],
            'hasmissed' => !empty($feedback['missed']),
            'missed' => $feedback['missed'] ?? [],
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
        $colors = ['right' => 'success', 'nearly' => 'warning', 'wrong' => 'danger', 'unused' => 'secondary'];
        $scores = [];
        $previous = $conversation->get('previous')['scores'] ?? [];
        foreach ($conversation->get('scores') ? self::SCORES : [] as $name) {
            $score = (int) $conversation->get('scores')[$name];
            $scores[] = [
                'key' => $name,
                'name' => get_string('score' . $name, $plugin),
                'score' => $score,
                'hasold' => isset($previous[$name]),
                'old' => (int) ($previous[$name] ?? 0),
                'isbetter' => isset($previous[$name]) && $score > $previous[$name],
                'comment' => $conversation->get('comments')[$name] ?? get_string('score' . $name . 'info', $plugin),
            ];
        }
        $results = array_map(fn($result) => [
            'word' => $result['word'],
            'verdict' => get_string('verdict' . $result['verdict'], $plugin),
            'color' => $colors[$result['verdict']],
            'isdark' => $result['verdict'] === 'nearly',
            'comment' => $result['comment'],
        ], $conversation->get('results'));
        return [
            'scores' => $scores,
            'isagain' => (bool) $conversation->get('previous'),
            'results' => $results,
        ] + $this->export_feedback($conversation->get('feedback'));
    }

    /**
     * Get the words and the state of a conversation, for templates/talk.mustache.
     *
     * @param \stdClass $attempt
     * @return array
     */
    public function export_round(\stdClass $attempt): array {
        [$wordlang, $glosslang] = array_map(fn($lang) => str_replace('_', '-', $lang), glossary::get_languages($this->vocab));
        $words = [];
        foreach ($this->get_conversation_words($attempt) as $word => $item) {
            $words[] = [
                'word' => (string) $word,
                'gloss' => $item['gloss'],
                'definition' => $item['definition'],
                'forms' => json_encode($item['forms']),
            ];
        }
        $userid = (int) $attempt->userid;
        $needspolicy = !policy::has_accepted($userid);
        $provider = $this->get_live_provider();
        $previous = (new conversation($attempt))->get('previous');
        return [
            'attemptid' => (int) $attempt->id,
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'playurl' => $this->get_url()->out(false),
            'words' => $words,
            'service' => $provider ? service::create($provider)->get_name() : '',
            'hidetext' => (bool) $this->get_config('hidetext', 1),
            'length' => format_time((int) $this->get_config('seconds', self::DEFAULT_SECONDS)),
            'prepareaction' => $needspolicy ? self::ACTION_ACCEPT : self::ACTION_PREPARE,
            'state' => json_encode($this->export_state($attempt)),
            'previous' => $previous ? $this->export_feedback($previous['feedback']) : null,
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
        if (!$conversation->get('messages')) {
            return '';
        }
        $messages = array_map(fn($message) => [
            'isstudent' => $message['from'] === conversation::FROM_STUDENT,
            'text' => $message['text'],
        ], $conversation->get('messages'));
        return $OUTPUT->render_from_template('vocabgame_talk/report', [
            'situation' => $conversation->get('situation'),
            'character' => $conversation->get('character'),
            'time' => format_time($conversation->get('seconds')),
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
        $data = [];
        foreach (['situation', 'messages', 'results', 'scores', 'comments', 'feedback'] as $name) {
            $data[$name] = $conversation->get($name);
        }
        return $data;
    }
}
