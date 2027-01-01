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

use mod_vocab\task\make_audio;

/**
 * The base class for games that show the dictionary entries of the words, e.g. the glossary and
 * the flashcards: their definitions, glosses and sample sentences, with translations and audio.
 *
 * Missing text is made with the dictionary tool, and missing audio with an AI speech provider.
 * The labels of the settings are strings of the game's own plugin.
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class dictionarygame extends gamebase {
    /** Audio setting: words are spoken by the student's browser. No files are made. */
    const AUDIO_BROWSER = -2;

    /** The default level of the definitions. */
    const DEFAULT_LEVEL = 'A2';

    /** The default levels of the sample sentences. */
    const DEFAULT_SAMPLE_LEVELS = glossary::DEFAULT_LEVELS;

    /** @var glossary|null see get_glossary(). */
    protected $glossary = null;

    /*////////////////////////////////////////
    // Settings.
    ////////////////////////////////////////*/

    /**
     * Add the setting for the levels of the sample sentences.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     */
    protected static function add_level_settings(\MoodleQuickForm $mform, string $prefix): void {
        $plugin = static::get_component();
        $levels = dictionary::get_level_menu();
        $name = $prefix . 'levels';
        $mform->addElement('autocomplete', $name, get_string('levels', $plugin), $levels, ['multiple' => true]);
        $mform->addHelpButton($name, 'levels', $plugin);
        $mform->setDefault($name, static::DEFAULT_SAMPLE_LEVELS);
    }

    /**
     * Add the setting for the audio.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    protected static function add_audio_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        global $USER;
        $plugin = static::get_component();
        $userid = (int) $USER->id;
        $name = $prefix . 'audio';
        $mform->addElement('select', $name, get_string('audio', $plugin), self::get_audio_menu($context, $userid));
        $mform->addHelpButton($name, 'audio', $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, self::get_default_audio($context, $userid));
    }

    /**
     * Add the settings for making missing text with AI, if the dictionary tool is installed.
     *
     * @param \MoodleQuickForm $mform
     * @param string $prefix
     * @param \context $context
     */
    protected static function add_material_settings(\MoodleQuickForm $mform, string $prefix, \context $context): void {
        global $USER;
        $plugin = static::get_component();
        $userid = (int) $USER->id;
        $levels = dictionary::get_level_menu();
        if (self::has_dictionary_tool()) {
            $name = $prefix . 'materialprompt';
            $prompts = aibridge::get_dictionary_prompt_menu($context, $userid, 'glossary');
            $mform->addElement('select', $name, get_string('materialprompt', $plugin), $prompts);
            $mform->addHelpButton($name, 'materialprompt', $plugin);
            $mform->setType($name, PARAM_INT);
            $mform->setDefault($name, self::get_default_promptid());

            $name = $prefix . 'materialprovider';
            $providers = aibridge::get_text_menu($context, $userid);
            $mform->addElement('select', $name, get_string('materialprovider', $plugin), $providers);
            $mform->setType($name, PARAM_INT);
            $mform->setDefault($name, aibridge::AUTOMATIC);

            $name = $prefix . 'materiallevel';
            $mform->addElement('select', $name, get_string('materiallevel', $plugin), $levels);
            $mform->setType($name, PARAM_ALPHANUMEXT);
            $mform->setDefault($name, self::DEFAULT_LEVEL);
        }
    }

    /**
     * Get the ways to speak the words, for a menu.
     *
     * @param \context $context
     * @param int $userid
     * @return string[]
     */
    protected static function get_audio_menu(\context $context, int $userid): array {
        $plugin = static::get_component();
        $menu = [
            aibridge::NONE => get_string('audionone', $plugin),
            self::AUDIO_BROWSER => get_string('audiobrowser', $plugin),
        ];
        foreach (aibridge::get_media_menu('audio', $context, $userid) as $id => $name) {
            if ($id != aibridge::NONE) {
                $menu[$id] = get_string('audioai', $plugin, $name);
            }
        }
        return $menu;
    }

    /**
     * Get the default audio setting: AI voices if there is a speech provider, else the browser's voice.
     *
     * @param \context $context
     * @param int $userid
     * @return int
     */
    protected static function get_default_audio(\context $context, int $userid): int {
        return aibridge::get_media_menu('audio', $context, $userid) ? aibridge::AUTOMATIC : self::AUDIO_BROWSER;
    }

    /**
     * Get the default prompt for making glossary entries.
     *
     * @return int the template id, or 0.
     */
    protected static function get_default_promptid(): int {
        $template = \tool_aibridge\library\template::find(dictionary_ai::PROMPT_GLOSSARY);
        return $template ? $template->get_id() : 0;
    }

    /**
     * Is the dictionary tool, which makes the entries with AI, installed?
     *
     * @return bool
     */
    protected static function has_dictionary_tool(): bool {
        return class_exists('\\vocabtool_dictionary\\tool');
    }

    /**
     * Get the settings that these games share from the game's settings form.
     *
     * @param \stdClass $data
     * @param string $prefix
     * @return array
     */
    public static function get_settings(\stdClass $data, string $prefix): array {
        $levels = array_keys(dictionary::get_level_menu());
        return [
            'levels' => array_values(array_intersect($levels, (array) ($data->{$prefix . 'levels'} ?? []))),
            'audio' => (int) ($data->{$prefix . 'audio'} ?? self::AUDIO_BROWSER),
            'materialprompt' => (int) ($data->{$prefix . 'materialprompt'} ?? 0),
            'materialprovider' => (int) ($data->{$prefix . 'materialprovider'} ?? aibridge::AUTOMATIC),
            'materiallevel' => (string) ($data->{$prefix . 'materiallevel'} ?? self::DEFAULT_LEVEL),
        ];
    }

    /**
     * The sample sentences need at least one level.
     *
     * @param \stdClass $data
     * @return array field name => error.
     */
    public static function validate_settings(\stdClass $data): array {
        return empty(static::get_settings($data, '')['levels']) ? ['levels' => get_string('required')] : [];
    }

    /**
     * Get the levels of the sample sentences.
     *
     * @return string[]
     */
    public function get_levels(): array {
        return (array) $this->get_config('levels', static::DEFAULT_SAMPLE_LEVELS);
    }

    /**
     * Get the audio setting: none, the browser's voice, or an AI speech provider.
     *
     * @return int
     */
    public function get_audio(): int {
        return (int) $this->get_config('audio', self::AUDIO_BROWSER);
    }

    /**
     * Are audio files made by AI?
     *
     * @return bool
     */
    protected function has_audio_files(): bool {
        return !in_array($this->get_audio(), [aibridge::NONE, self::AUDIO_BROWSER]);
    }

    /**
     * Get the glossary of the activity's words.
     *
     * @return glossary
     */
    protected function get_glossary(): glossary {
        if ($this->glossary === null) {
            [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
            $this->glossary = new glossary($wordlang, $glosslang, $this->get_levels(), (bool) $this->get_config('allsenses', 0));
        }
        return $this->glossary;
    }

    /**
     * Get the ids of the words of some word instances.
     *
     * @param int[] $wordinstanceids
     * @return int[] word instance id => word id.
     */
    protected function get_wordids(array $wordinstanceids): array {
        $words = array_intersect_key($this->get_progress()->get_words(), array_flip($wordinstanceids));
        return array_map(fn($word) => (int) $word->wordid, $words);
    }

    /*////////////////////////////////////////
    // Materials.
    ////////////////////////////////////////*/

    /**
     * Words are ready when the dictionary has an approved sense, with a definition or gloss.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_ready_words(array $wordinstanceids): array {
        $wordids = $this->get_wordids($wordinstanceids);
        $entries = $this->get_glossary()->get_entries(array_values($wordids));
        return array_keys(array_filter($wordids, fn($wordid) => isset($entries[$wordid])));
    }

    /**
     * Entries are made with the dictionary tool, if the AI bridge is turned on.
     *
     * @return bool
     */
    public function can_make_materials(): bool {
        return self::has_dictionary_tool() && aibridge::is_enabled();
    }

    /**
     * Get the words whose entries or audio are being made.
     *
     * @param int[] $wordinstanceids
     * @return int[]
     */
    public function get_pending_words(array $wordinstanceids): array {
        $pending = make_audio::get_pending_wordids();
        if (self::has_dictionary_tool()) {
            $pending = array_merge($pending, \vocabtool_dictionary\tool::get_pending_wordids((int) $this->vocab->id));
        }
        return array_keys(array_intersect($this->get_wordids($wordinstanceids), $pending));
    }

    /**
     * Does this game use related words, e.g. synonyms? If so, they are made too.
     *
     * @return bool
     */
    protected function uses_related_words(): bool {
        return false;
    }

    /**
     * Get the words whose entries need more text, the words whose approved text needs audio, and
     * the words that need related words.
     *
     * @param int[] $wordinstanceids
     * @return array [int[], int[], int[]] each word instance id => word id.
     */
    protected function get_incomplete_words(array $wordinstanceids): array {
        $wordids = $this->get_wordids($wordinstanceids);
        $missing = $this->get_glossary()->get_missing_items(array_values($wordids));
        $text = array_filter($wordids, fn($wordid) => glossary::is_incomplete($missing[$wordid]));
        $audio = [];
        if ($this->has_audio_files()) {
            $words = [];
            foreach ($this->get_progress()->get_words() as $id => $word) {
                if (isset($wordids[$id])) {
                    $words[$word->wordid] = $word->word;
                }
            }
            $audio = array_intersect($wordids, array_keys($this->get_glossary()->get_missing_audio($words)));
        }
        $related = [];
        if ($this->uses_related_words()) {
            $related = array_intersect($wordids, glossary::get_words_without_related(array_values($wordids)));
        }
        return [$text, $audio, $related];
    }

    /**
     * Get the state of the game's materials. "Ready" words can be seen by students. "Missing" words
     * need text, audio or related words; they may be ready too, e.g. if only their audio is missing.
     *
     * @return array total (count), ready (count), pending (count) and missing (word instance ids).
     */
    public function get_materials_summary(): array {
        $words = array_keys($this->get_progress()->get_words());
        [$text, $audio, $related] = $this->get_incomplete_words($words);
        $incomplete = array_keys($text + $audio + $related);
        $pending = $incomplete ? $this->get_pending_words($incomplete) : [];
        return [
            'total' => count($words),
            'ready' => count($this->get_ready_words($words)),
            'pending' => count($pending),
            'missing' => array_values(array_diff($incomplete, $pending)),
        ];
    }

    /**
     * Make the missing text, as drafts, and the missing audio of approved text, in the background.
     *
     * @param int[] $wordinstanceids
     * @param int $userid
     * @return int how many words' materials are being made.
     */
    public function make_materials(array $wordinstanceids, int $userid): int {
        if (!$this->can_make_materials()) {
            return 0;
        }
        $wordinstanceids = array_diff($wordinstanceids, $this->get_pending_words($wordinstanceids));
        [$text, $audio, $related] = $this->get_incomplete_words($wordinstanceids);
        [$wordlang, $glosslang] = glossary::get_languages($this->vocab);
        $promptid = (int) $this->get_config('materialprompt', 0);
        if (!aibridge::get_template($promptid)) {
            $promptid = self::get_default_promptid();
        }
        $level = (string) $this->get_config('materiallevel', self::DEFAULT_LEVEL);
        $params = [
            'userid' => $userid,
            'vocabid' => (int) $this->vocab->id,
            'providerid' => (int) $this->get_config('materialprovider', aibridge::AUTOMATIC),
            'wordlang' => $wordlang,
            'glosslang' => $glosslang,
            'level' => $level,
            'samplelevels' => implode(',', $this->get_levels() ?: [$level]),
            'sensecount' => 1,
            'samplecount' => glossary::SAMPLES_PER_LEVEL,
        ];
        foreach ($text as $wordid) {
            \vocabtool_dictionary\tool::queue_task(['wordid' => $wordid, 'promptid' => $promptid] + $params);
        }
        // Related words belong to a sense. If it is being made by one of the tasks above, these tasks wait for it.
        $template = $related ? \tool_aibridge\library\template::find(dictionary_ai::PROMPT_RELATED) : null;
        foreach ($template ? $related : [] as $wordid) {
            \vocabtool_dictionary\tool::queue_task(['wordid' => $wordid, 'promptid' => $template->get_id()] + $params);
        }
        if ($audio) {
            make_audio::queue(
                (int) $this->vocab->id,
                array_values($audio),
                $userid,
                $this->get_audio(),
                $this->get_levels(),
                (bool) $this->get_config('allsenses', 0)
            );
        }
        return count($text + $audio + ($template ? $related : []));
    }

    /**
     * Tell teachers if the words have draft items, which students cannot see.
     *
     * @return string[]
     */
    public function get_problems(): array {
        $drafts = array_sum(dictionary::count_drafts(array_values(array_unique(
            array_map(fn($word) => (int) $word->wordid, $this->get_progress()->get_words())
        ))));
        if (!$drafts || !self::has_dictionary_tool()) {
            return [];
        }
        $url = new \moodle_url('/mod/vocab/tool/dictionary/index.php', ['id' => $this->cm->id]);
        return [get_string('problemdrafts', static::get_component(), (object) ['count' => $drafts, 'url' => $url->out()])];
    }

    /*////////////////////////////////////////
    // Playing.
    ////////////////////////////////////////*/

    /**
     * Get the texts that can be clues to a word, with the word hidden in them.
     *
     * @param string $word
     * @param array $sense from glossary::get_entries().
     * @return string[] definition, sentence and gloss => text, only for those that the word has.
     */
    protected function get_clue_texts(string $word, array $sense): array {
        $samples = array_merge([], ...array_values($sense['samples']));
        $texts = [
            'definition' => letters::hide_word($sense['definition'], array_merge([$word], array_column($samples, 'form'))),
            'sentence' => '',
            'gloss' => $sense['gloss'],
        ];
        foreach ($samples as $sample) {
            $text = letters::hide_word($sample['text'], [$word, $sample['form']]);
            if ($text !== $sample['text']) {
                $texts['sentence'] = $text;
                break;
            }
        }
        return array_filter($texts, 'strlen');
    }

    /**
     * Check that a user can use this game: students cannot use hidden games,
     * or games at stages that the activity does not use.
     */
    public function require_access(): void {
        require_capability('mod/vocab:attempt', $this->context);
        if (has_capability('mod/vocab:manage', $this->context)) {
            return;
        }
        if (empty($this->instance->enabled) || !isset($this->get_progress()->get_stages()[$this->instance->stage])) {
            $url = new \moodle_url('/mod/vocab/view.php', ['id' => $this->cm->id]);
            throw new \moodle_exception('errorgamenotavailable', 'mod_vocab', $url);
        }
    }

    /**
     * Get a function that gives the audio of a word or sample sentence, for the templates: the URL of its
     * file, if there is one, or else its text, for the browser to speak.
     *
     * @param \stdClass[] $words from progress::get_words().
     * @param array $entries from glossary::get_entries().
     * @param string $lang the language of the words.
     * @return \Closure (string $text, string $filearea, int $id): array, or null if the game has no audio.
     */
    protected function get_speaker(array $words, array $entries, string $lang): \Closure {
        if ($this->get_audio() == aibridge::NONE) {
            return fn() => null;
        }
        $files = [pronunciation::AREA_WORD => [], pronunciation::AREA_SAMPLE => []];
        if ($this->has_audio_files()) {
            $texts = [];
            foreach ($words as $word) {
                $texts[$word->wordid] = $word->word;
            }
            $samples = [];
            foreach ($entries as $senses) {
                foreach ($senses as $sense) {
                    foreach ($sense['samples'] as $list) {
                        $samples += array_column($list, 'text', 'id');
                    }
                }
            }
            $files[pronunciation::AREA_WORD] = pronunciation::get_word_files($texts);
            $files[pronunciation::AREA_SAMPLE] = pronunciation::get_sample_files($samples);
        }
        $lang = str_replace('_', '-', $lang);
        return function (string $text, string $filearea, int $id) use ($files, $lang): array {
            $file = $files[$filearea][$id] ?? null;
            return [
                'text' => $text,
                'lang' => $lang,
                'url' => $file ? pronunciation::get_url($this->context, $filearea, $file) : '',
            ];
        };
    }

    /**
     * Get a level for the templates.
     *
     * @param string $level e.g. "A1", or "".
     * @return array
     */
    protected function export_level(string $level): array {
        return ['level' => $level, 'levelclass' => 'vocab-level-' . strtolower($level ?: 'none')];
    }

    /**
     * Get some levels for the templates, from lowest to highest.
     *
     * @param bool[] $levels level => true.
     * @return array
     */
    protected function export_levels(array $levels): array {
        ksort($levels);
        return array_map(fn($level) => $this->export_level((string) $level), array_keys($levels));
    }
}
