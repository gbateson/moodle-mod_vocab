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

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Behat steps for the word list tool.
 *
 * @package    vocabtool_wordlist
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_vocabtool_wordlist extends behat_base {
    /**
     * Get the URL of a page of this tool, for "I am on the "vocab1" "vocabtool_wordlist > Word list" page".
     *
     * @param string $type the page: "Word list".
     * @param string $identifier the idnumber or name of a Vocabulary activity.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        if (strtolower($type) !== 'word list') {
            throw new Exception("Unrecognised vocabtool_wordlist page type \"$type\".");
        }
        $cm = $this->get_cm_by_activity_name('vocab', $identifier);
        return new moodle_url('/mod/vocab/tool/wordlist/index.php', ['id' => $cm->id]);
    }

    /**
     * Put one of this tool's fixtures in the file picker of the import form. (Moodle's own steps
     * for uploading files cannot find a file picker that is in a group of form elements.)
     *
     * @When I choose the word list file :filename to import
     * @param string $filename
     */
    public function i_choose_the_word_list_file_to_import(string $filename): void {
        $input = $this->find('css', 'input[name="importfileelements[importfile]"]');
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($this->get_session_user()->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => (int) $input->getAttribute('value'),
            'filepath' => '/',
            'filename' => $filename,
        ], __DIR__ . '/../fixtures/' . $filename);
    }
}
