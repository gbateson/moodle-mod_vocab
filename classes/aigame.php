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

use tool_aibridge\core_bridge;
use tool_aibridge\manager;
use tool_aibridge\provider;

/**
 * A game in which students have a conversation with an AI, and use the words in it. At the end, an AI says how they used
 * each word (see aipartner).
 *
 * @package    mod_vocab
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class aigame extends roundgame {
    /** The comments are in the students' language. */
    const FEEDBACK_GLOSSLANG = 'glosslang';

    /** The comments are in the language that the students are learning. */
    const FEEDBACK_WORDLANG = 'wordlang';

    /** The default number of words in a conversation. */
    const DEFAULT_WORD_COUNT = 3;

    /** The choices for the number of words in a conversation. */
    const WORD_COUNTS = [1, 2, 3, 4, 5];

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
     * Add the setting for the number of words in a conversation.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     */
    protected static function add_word_count_setting(\MoodleQuickForm $mform, string $prefix): void {
        $name = $prefix . 'wordcount';
        $counts = array_combine(self::WORD_COUNTS, self::WORD_COUNTS);
        $mform->addElement('select', $name, get_string('wordcount', static::get_component()), $counts);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::DEFAULT_WORD_COUNT);
    }

    /**
     * Add the settings for the situations, the languages, and the AI.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    protected static function add_conversation_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        $plugin = static::get_component();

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
    }

    /**
     * Get the settings from the game's settings form. Each game adds its own.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        $feedbacklang = (string) ($data->{$prefix . 'feedbacklang'} ?? '');
        $settings = [
            'wordcount' => max(1, (int) ($data->{$prefix . 'wordcount'} ?? self::DEFAULT_WORD_COUNT)),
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
        return $problems;
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get the words of a conversation.
     *
     * @param \stdClass $attempt
     * @return array word => [id (the word instance id), gloss, definition, forms (string[])].
     */
    protected function get_conversation_words(\stdClass $attempt): array {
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
     * Get the meanings of the words, for the AI.
     *
     * @param array $words see get_conversation_words().
     * @return string[] word => meaning.
     */
    protected static function get_meanings(array $words): array {
        return array_map(fn($word) => $word['definition'] !== '' ? $word['definition'] : $word['gloss'], $words);
    }

    /**
     * Get the languages and the level of a conversation, for the AI.
     *
     * @return string[] wordlang, feedbacklang and level.
     */
    protected function get_language_settings(): array {
        [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
        $feedbacklang = $this->get_config('feedbacklang', self::FEEDBACK_GLOSSLANG);
        return [
            'wordlang' => $wordlang,
            'feedbacklang' => $feedbacklang === self::FEEDBACK_WORDLANG ? $wordlang : $glosslang,
            'level' => (string) $this->get_config('level', self::DEFAULT_LEVEL),
        ];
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
}
