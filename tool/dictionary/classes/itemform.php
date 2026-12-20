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

namespace vocabtool_dictionary;

use mod_vocab\dictionary;

/**
 * Add an item to the dictionary entry of a word, or edit one: a sense, a definition, a gloss,
 * a sample sentence or a translation of a sample. The same form is shown in a popup on the
 * "Edit dictionary" page (core_form/modalform) and, without JavaScript, on edit.php.
 *
 * The form is given "id" (the activity's course module), "kind" (sense, definition, gloss,
 * sample, translation or related) and "wordid" (the word whose entry is shown), and either "itemid",
 * to edit an item, or "parentid", to add one: the word (for a sense), the sense (for a
 * definition, gloss, sample or related word), or the sample (for a translation).
 *
 * @package    vocabtool_dictionary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class itemform extends \core_form\dynamic_form {
    /** @var \stdClass|null the activity, its context, and the item (null when adding one) */
    protected $target = null;

    /**
     * Get the activity, its context, and the item that is edited, from the form's parameters.
     *
     * @return \stdClass cm, vocab, context, kind, itemid, parentid, wordid and item (null when adding).
     */
    protected function get_target(): \stdClass {
        global $DB;
        if ($this->target === null) {
            $cm = get_coursemodule_from_id('vocab', $this->optional_param('id', 0, PARAM_INT), 0, false, MUST_EXIST);
            $vocab = $DB->get_record('vocab', ['id' => $cm->instance], '*', MUST_EXIST);
            $kind = $this->optional_param('kind', '', PARAM_ALPHA);
            $itemid = $this->optional_param('itemid', 0, PARAM_INT);
            $parentid = ($itemid ? 0 : $this->optional_param('parentid', 0, PARAM_INT));
            $this->target = (object) [
                'cm' => $cm,
                'vocab' => $vocab,
                'context' => \context_module::instance($cm->id),
                'kind' => $kind,
                'itemid' => $itemid,
                'parentid' => $parentid,
                'wordid' => $this->optional_param('wordid', 0, PARAM_INT),
                'item' => tool::get_form_item($vocab->id, $kind, $itemid, $parentid),
            ];
        }
        return $this->target;
    }

    /**
     * Get the title of the form, e.g. "Add a definition" or "Edit sense".
     *
     * @param string $kind
     * @param bool $edit
     * @return string
     */
    public static function get_title(string $kind, bool $edit): string {
        return get_string(($edit ? 'edit' : 'add') . $kind, 'vocabtool_dictionary');
    }

    /**
     * Get the languages for glosses and translations, with the item's language, even if it is not known.
     *
     * @param string $langcode
     * @return string[] language code => name.
     */
    protected function get_language_menu(string $langcode): array {
        $menu = get_string_manager()->get_list_of_languages();
        if ($langcode !== '' && !isset($menu[$langcode])) {
            $menu[$langcode] = $langcode;
        }
        \core_collator::asort($menu);
        return $menu;
    }

    /**
     * Define the fields of the form, for the kind of item.
     */
    protected function definition() {
        $mform = $this->_form;
        $target = $this->get_target();
        $kind = $target->kind;

        foreach (['id', 'itemid', 'parentid', 'wordid'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
        }
        $mform->addElement('hidden', 'kind');
        $mform->setType('kind', PARAM_ALPHA);

        $strman = get_string_manager();
        $levels = ['' => get_string('none')] + dictionary::get_level_menu();
        $textarea = ['rows' => 3, 'cols' => 60];
        $text = ['size' => 60, 'maxlength' => 255];

        if ($kind === 'sense') {
            $menu = ['' => get_string('none')];
            foreach (dictionary::POS_TAGS as $tag) {
                $name = 'pos_' . strtolower($tag);
                $menu[$tag] = ($strman->string_exists($name, 'mod_vocab') ? get_string($name, 'mod_vocab') : $tag);
            }
            if ($target->item && !isset($menu[$target->item->pos])) {
                $menu[$target->item->pos] = $target->item->pos;
            }
            $mform->addElement('select', 'pos', get_string('partofspeech', 'vocabtool_dictionary'), $menu);
            $mform->addElement('text', 'text', get_string('meaning', 'vocabtool_dictionary'), $text);
            $mform->addHelpButton('text', 'meaning', 'vocabtool_dictionary');
        } else if ($kind === 'related') {
            $mform->addElement('select', 'relation', get_string('relation', 'vocabtool_dictionary'), tool::get_relation_menu());
            $mform->addElement('text', 'text', get_string('itemrelated', 'vocabtool_dictionary'), $text);
        } else if ($kind === 'gloss' || $kind === 'translation') {
            $langcode = ($target->item ? $target->item->lang : '');
            $menu = $this->get_language_menu($langcode);
            $mform->addElement('select', 'lang', get_string('language'), $menu);
            $label = get_string('item' . $kind, 'vocabtool_dictionary');
            if ($kind === 'gloss') {
                $mform->addElement('text', 'text', $label, $text);
            } else {
                $mform->addElement('textarea', 'text', $label, $textarea);
            }
        } else {
            $label = get_string('item' . $kind, 'vocabtool_dictionary');
            if ($kind === 'definition') {
                $mform->addElement('text', 'text', $label, $text);
            } else {
                $mform->addElement('textarea', 'text', $label, $textarea);
                $mform->addElement('text', 'form', get_string('wordform', 'vocabtool_dictionary'), ['size' => 30]);
                $mform->setType('form', PARAM_TEXT);
                $mform->addHelpButton('form', 'wordform', 'vocabtool_dictionary');
            }
        }
        $mform->setType('text', PARAM_TEXT);
        $mform->addRule('text', null, 'required', null, 'client');

        if ($kind === 'sense' || $kind === 'definition' || $kind === 'sample') {
            $mform->addElement('select', 'level', get_string('level', 'vocabtool_dictionary'), $levels);
        }

        $status = ($target->item ? $target->item->status : dictionary::STATUS_DRAFT);
        $menu = tool::get_status_menu($target->context, $status);
        $mform->addElement('select', 'status', get_string('status', 'vocabtool_dictionary'), $menu);

        // On edit.php, the form has its own buttons. In a popup, the popup has them.
        if ($this->_ajaxformdata === null) {
            $this->add_action_buttons();
        }
    }

    /**
     * Check the text, and that the same sense or related word is not there already.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        $target = $this->get_target();
        $text = trim($data['text'] ?? '');
        if ($text === '') {
            $errors['text'] = get_string('required');
        } else if ($target->kind !== 'sample' && $target->kind !== 'translation' && \core_text::strlen($text) > 255) {
            $errors['text'] = get_string('maximumchars', '', 255);
        } else if ($target->kind === 'sense') {
            if ($target->item) {
                $lemmaid = $target->item->lemmaid;
            } else {
                $lemmaid = (int) $DB->get_field('vocab_words', 'lemmaid', ['id' => $target->parentid]);
            }
            if ($lemmaid && dictionary::sense_exists($lemmaid, $data['pos'] ?? '', $text, (int) $target->itemid)) {
                $errors['text'] = get_string('error_senseexists', 'vocabtool_dictionary');
            }
        } else if ($target->kind === 'related') {
            $senseid = ($target->item ? $target->item->senseid : $target->parentid);
            if (!in_array($data['relation'] ?? '', dictionary::RELATIONS, true)) {
                $errors['relation'] = get_string('invaliddata', 'error');
            } else if (dictionary::related_exists($senseid, $data['relation'], $text, (int) $target->itemid)) {
                $errors['text'] = get_string('error_relatedexists', 'vocabtool_dictionary');
            }
        }
        // A status that is not in the menu is left out of the data.
        $oldstatus = ($target->item ? $target->item->status : dictionary::STATUS_DRAFT);
        $menu = tool::get_status_menu($target->context, $oldstatus);
        if (!isset($data['status']) || !array_key_exists((int) $data['status'], $menu)) {
            $errors['status'] = get_string('invaliddata', 'error');
        }
        return $errors;
    }

    /**
     * Get the context of the activity.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return $this->get_target()->context;
    }

    /**
     * Check that the user can manage the activity and edit its dictionary entries.
     * Whether they can change an approved item, or approve one, is checked when it is saved.
     */
    protected function check_access_for_dynamic_submission(): void {
        $context = $this->get_context_for_dynamic_submission();
        require_capability('mod/vocab:manage', $context);
        require_capability('vocabtool/dictionary:edit', $context);
    }

    /**
     * Fill in the form with the item, or with the defaults for a new item:
     * a draft, and for a gloss or translation, the students' language.
     */
    public function set_data_for_dynamic_submission(): void {
        $target = $this->get_target();
        $data = [
            'id' => $target->cm->id,
            'kind' => $target->kind,
            'itemid' => $target->itemid,
            'parentid' => $target->parentid,
            'wordid' => $target->wordid,
        ];
        if ($item = $target->item) {
            $data += ['text' => $item->text, 'pos' => $item->pos, 'level' => $item->level,
                'lang' => $item->lang, 'form' => $item->form, 'relation' => $item->relation ?? '', 'status' => $item->status];
        } else {
            $data += ['lang' => ($target->vocab->glosslang ?: current_language()), 'status' => dictionary::STATUS_DRAFT];
        }
        $this->set_data($data);
    }

    /**
     * Save the item.
     *
     * @return array lemmaid (the lemma whose entry changed) and wordid.
     */
    public function process_dynamic_submission() {
        $target = $this->get_target();
        $data = (array) $this->get_data();
        $fields = array_intersect_key($data, array_flip(dictionary::ITEM_FIELDS[$target->kind]));
        $fields = ['status' => (int) $data['status']] + $fields;
        $item = tool::save_item($target->vocab, $target->context, $target->kind, $target->itemid, $target->parentid, $fields);
        return ['lemmaid' => $item->lemmaid, 'wordid' => $target->wordid];
    }

    /**
     * Get the page that shows this form without JavaScript.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        $target = $this->get_target();
        $params = ['id' => $target->cm->id, 'kind' => $target->kind, 'wordid' => $target->wordid];
        $params += ($target->itemid ? ['itemid' => $target->itemid] : ['parentid' => $target->parentid]);
        return new \moodle_url('/mod/vocab/tool/dictionary/edit.php', $params);
    }
}
