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

namespace mod_vocab;

use core_text;
use tool_aibridge\action\generate_text;
use tool_aibridge\library\parser;
use tool_aibridge\manager;

/**
 * An AI for the games in which students have a conversation, through the AI bridge (tool_aibridge), which has the
 * providers, the limits and the log.
 *
 * The rules are sent as instructions. The replies are JSON, and are checked by each game.
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class aipartner {
    /** The most characters in a text of the AI. */
    const MAX_LENGTH = 600;

    /** How many times a request is sent, if the reply cannot be used. */
    const TRIES = 2;

    /** @var \context_module where the requests are made. */
    protected $context;

    /** @var int the student, whose limits count. */
    protected $userid;

    /** @var int the provider, or 0 for any. */
    protected $providerid;

    /** @var array wordlang and feedbacklang (language codes), level, and any others that the game needs. */
    protected $settings;

    /** @var string[] the words: word => its meaning. */
    protected $words;

    /** @var string the code of the last error of the AI bridge, or "badreply". */
    protected $errorcode = '';

    /**
     * Constructor.
     *
     * @param \context_module $context
     * @param int $userid
     * @param int $providerid
     * @param array $settings see $settings.
     * @param string[] $words word => its meaning.
     */
    public function __construct(\context_module $context, int $userid, int $providerid, array $settings, array $words) {
        $this->context = $context;
        $this->userid = $userid;
        $this->providerid = max(0, $providerid);
        $this->settings = $settings;
        $this->words = $words;
    }

    /**
     * Get the code of the error, after a function returned null.
     *
     * @return string
     */
    public function get_errorcode(): string {
        return $this->errorcode;
    }

    /**
     * Get the rules for the AI, which are sent with each prompt.
     *
     * @return string
     */
    abstract protected function get_rules(): string;

    /**
     * Get the words and their meanings, for a prompt.
     *
     * @return string a list, with one word on each line.
     */
    protected function export_words(): string {
        $words = [];
        foreach ($this->words as $word => $meaning) {
            $words[] = '- ' . json_encode((string) $word, JSON_UNESCAPED_UNICODE)
                . ($meaning === '' ? '' : ' (' . json_encode($meaning, JSON_UNESCAPED_UNICODE) . ')');
        }
        return implode("\n", $words);
    }

    /**
     * Send a prompt, and read the reply.
     *
     * @param string $purpose for the log of the AI bridge.
     * @param string $prompt
     * @param \Closure $read (array $json): ?array, which returns null if the reply cannot be used.
     * @return array|null null if there was an error (see get_errorcode()).
     */
    protected function ask(string $purpose, string $prompt, \Closure $read): ?array {
        \core_php_time_limit::raise(300);
        for ($i = 0; $i < self::TRIES; $i++) {
            $text = $this->send($purpose, $prompt);
            if ($text === null) {
                return null;
            }
            $json = json_decode(parser::clean($text, 'json'), true);
            $result = is_array($json) ? $read($json) : null;
            if ($result !== null) {
                $this->errorcode = '';
                return $result;
            }
        }
        $this->errorcode = 'badreply';
        return null;
    }

    /**
     * Send a prompt to the AI bridge.
     *
     * @param string $purpose
     * @param string $prompt
     * @return string|null the reply, or null if there was an error.
     */
    protected function send(string $purpose, string $prompt): ?string {
        if (defined('BEHAT_SITE_RUNNING')) {
            // Browser tests have no AI: they give the replies (see tests/behat/behat_mod_vocab.php).
            $replies = (array) json_decode((string) get_config('mod_vocab', 'testreplies'), true);
            $reply = array_shift($replies);
            set_config('testreplies', json_encode($replies), 'mod_vocab');
            $this->errorcode = $reply ? '' : 'noproviders';
            return $reply ?: null;
        }
        $action = new generate_text($this->context->id, $this->userid, $prompt, $this->get_rules());
        $action->set_purpose(explode('\\', static::class)[0], $purpose);
        // Some providers were set up for SpeakUp, and have these in their request.
        $action->set_token('RUBRIC', $action->get_full_prompt());
        $action->set_token('TRANSCRIPT', '');
        $response = manager::process($action, $this->providerid);
        $this->errorcode = $response->get_errorcode();
        return $response->get_success() ? $response->get_content() : null;
    }

    /**
     * Get the English name of a language.
     *
     * @param string $lang e.g. "en".
     * @return string
     */
    protected static function get_language_name(string $lang): string {
        $names = get_string_manager()->get_list_of_languages('en');
        return $names[strtolower(preg_replace('/[_-].*$/', '', $lang))] ?? $lang;
    }

    /**
     * Get a text of a reply, as plain text on one line.
     *
     * @param array $json
     * @param string $name
     * @return string "" if there is none.
     */
    protected static function get_text(array $json, string $name): string {
        if (!isset($json[$name]) || !is_scalar($json[$name])) {
            return '';
        }
        $text = trim(preg_replace('/\s+/u', ' ', (string) $json[$name]));
        return core_text::substr($text, 0, self::MAX_LENGTH);
    }

    /**
     * Get a list of objects in a reply.
     *
     * @param array $json
     * @param string $name
     * @return array[]
     */
    protected static function get_items(array $json, string $name): array {
        return is_array($json[$name] ?? null) ? array_filter($json[$name], 'is_array') : [];
    }
}
