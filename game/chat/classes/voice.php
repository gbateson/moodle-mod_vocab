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
use tool_aibridge\action\generate_speech;
use tool_aibridge\manager;
use tool_aibridge\provider;

/**
 * The voice of the AI in spoken conversations, made by a speech provider of the AI bridge (tool_aibridge).
 *
 * Audio is kept for an hour, so that hearing a message again does not need another request.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class voice {
    /** @var \context_module where the requests are made. */
    protected $context;

    /** @var int the student, whose limits count. */
    protected $userid;

    /** @var provider|null */
    protected $provider;

    /**
     * Constructor.
     *
     * @param \context_module $context
     * @param int $userid
     * @param int $providerid aibridge::AUTOMATIC for the first one that students can use, so that the voice stays the same.
     */
    public function __construct(\context_module $context, int $userid, int $providerid) {
        $this->context = $context;
        $this->userid = $userid;
        $providers = self::get_providers($context);
        $this->provider = ($providerid == aibridge::AUTOMATIC ? reset($providers) : ($providers[$providerid] ?? null)) ?: null;
    }

    /**
     * Get the speech providers that are shared with students.
     *
     * @param \context $context
     * @return provider[] provider id => provider.
     */
    public static function get_providers(\context $context): array {
        if (!aibridge::is_enabled() || !manager::is_external_allowed()) {
            return [];
        }
        return provider::get_shared($context, [provider::CAPABILITY_SPEECH]);
    }

    /**
     * Is there a provider?
     *
     * @return bool
     */
    public function is_available(): bool {
        return $this->provider !== null;
    }

    /**
     * Choose one of the provider's voices.
     *
     * @param string $gender "female", "male", or "" for any.
     * @param int $number the same number always gives the same voice, e.g. during a conversation.
     * @return string "" for the provider's default voice.
     */
    public function choose(string $gender, int $number): string {
        $voices = $this->provider ? $this->provider->get_voices() : [];
        $suitable = array_filter($voices, fn($voice) => $gender === '' || $voice['gender'] === $gender);
        $names = array_keys($suitable);
        return $names ? (string) $names[$number % count($names)] : '';
    }

    /**
     * Speak a text.
     *
     * @param string $text
     * @param string $name see choose().
     * @param string $lang e.g. "en".
     * @return array mimetype, and audio (base64). Both are "" if there is no audio: the browser can speak the text instead.
     */
    public function speak(string $text, string $name, string $lang): array {
        $none = ['mimetype' => '', 'audio' => ''];
        if (!$this->provider || trim($text) === '' || defined('BEHAT_SITE_RUNNING')) {
            return $none;
        }
        $cache = \cache::make('vocabgame_chat', 'voice');
        $key = sha1(json_encode([$this->provider->get_id(), $name, $lang, $text]));
        if ($result = $cache->get($key)) {
            return $result;
        }
        \core_php_time_limit::raise(300);
        $action = new generate_speech($this->context->id, $this->userid, $text, $name, str_replace('_', '-', $lang));
        $action->set_purpose('vocabgame_chat', 'voice');
        $response = manager::process($action, $this->provider->get_id());
        if (!$response->get_success()) {
            return $none;
        }
        $response->convert_media();
        $result = ['mimetype' => $response->get_mimetype(), 'audio' => base64_encode($response->get_audio())];
        $cache->set($key, $result);
        return $result;
    }
}
