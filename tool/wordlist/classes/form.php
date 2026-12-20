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

/**
 * tool/wordlist/classes/form.php
 *
 * @package    vocabtool_wordlist
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

namespace vocabtool_wordlist;

/**
 * form
 *
 * @package    vocabtool_wordlist
 * @copyright  2023 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon Bateson gordonbateson@gmail.com
 * @since      Moodle 3.11
 */
class form extends \mod_vocab\toolform {
    /** @var string the name of this plugin */
    public $subpluginname = 'vocabtool_wordlist';

    /**
     * Define the word list form: the current list of words, with actions for selected words,
     * and fields to add words, select random words, and import or export a list. Actions that
     * were submitted are carried out first, and their messages are added to the form.
     */
    public function definition() {
        global $OUTPUT, $PAGE;

        $mform = $this->_form;
        $this->set_form_id($mform);

        // Get form data, if any.
        if (($data = data_submitted()) && confirm_sesskey()) {
            // Map element name => type of associated value.
            $names = [
                // Each of these buttons has a corresponding method
                // to take the required action.
                'wordlist' => PARAM_INT,
                'addwords' => PARAM_TEXT,
                'selectwords' => PARAM_INT,
                'importfile' => PARAM_INT,
                'exportfile' => PARAM_FILE,
            ];

            foreach ($names as $name => $type) {
                if ($name == 'wordlist') {
                    // We expect an "action" and a list of selected word ids.
                    $groupname = $name;
                    $actionname = $name . 'action';
                    $buttonname = $name . 'button';
                } else {
                    // We expect a button and a single parameter.
                    $groupname = $name . 'elements';
                    $actionname = '';
                    $buttonname = $name . 'button';
                }

                if ($groupname && empty($data->$groupname)) {
                    continue; // Form element was expected but missing.
                }
                if ($actionname && empty($data->{$groupname}[$actionname])) {
                    continue; // Action was expected but not selected.
                }
                if ($buttonname && empty($data->{$groupname}[$buttonname])) {
                    continue; // Button was not pressed.
                }

                if ($actionname && $this->get_vocab()->is_demo()) {
                    // The words shown in demonstration mode are made up, but their ids
                    // may match those of real words, which must not be changed.
                    $msg = $OUTPUT->notification($this->get_string('noactionsindemo'), 'warning');
                    $mform->addElement('html', $msg);
                } else if ($actionname) {
                    // Process the "Go" button with an action and selected words.
                    $action = $data->{$groupname}[$actionname];
                    unset($data->{$groupname}[$actionname]);
                    unset($data->{$groupname}[$buttonname]);

                    // Clean the incoming ids of selected words.
                    $wordids = [];
                    foreach ($data->$groupname as $wordid => $value) {
                        if ($wordid = clean_param($wordid, $type)) {
                            $wordids[] = $wordid;
                        }
                    }

                    // Taken action if everything seems OK.
                    if (count($wordids)) {
                        $this->$name($mform, $action, $wordids);
                    }
                } else {
                    // Process the "Add", "Select", and "Export" buttons.
                    $value = $data->{$groupname}[$name];
                    if ($value = clean_param($value, $type)) {
                        $this->$name($mform, $value);
                    }
                }
            }
        }

        $name = 'currentlist';
        $this->add_heading($mform, $name, true);

        $this->add_wordlist($mform);

        $name = 'addwords';
        $groupname = $name . 'elements';
        $label = $this->get_string($name);
        $elements = [
            $mform->createElement('textarea', $name, '', ['rows' => 2, 'cols' => 20]),
            $mform->createElement('submit', $name . 'button', get_string('add'), ['class' => 'align-self-end']),
        ];
        $mform->addGroup($elements, $groupname, $label);
        $mform->addHelpButton($groupname, $name, $this->subpluginname);

        // Random words can be selected only if the dictionary has words that are
        // not already used in this course.
        if ($this->has_random_words()) {
            $name = 'selectwords';
            $groupname = $name . 'elements';
            $label = $this->get_string($name);
            $elements = [
                $mform->createElement('text', $name, $label, ['size' => 2]),
                $mform->createElement('submit', $name . 'button', get_string('select')),
            ];
            $mform->addGroup($elements, $groupname, $label);
            $mform->addHelpButton($groupname, $name, $this->subpluginname);
            $mform->setDefault($groupname . '[' . $name . ']', 10);
            $mform->setType($groupname . '[' . $name . ']', PARAM_INT);
        }

        $this->add_importfile($mform);
        $this->add_exportfile($mform);

        $PAGE->requires->js_call_amd('vocabtool_wordlist/form', 'init');
    }

    /**
     * Check the submitted data. There are no checks of its own yet.
     *
     * @param array $data submitted from the form
     * @param array $files uploaded files
     * @return array errors: form field name => message
     */
    public function validation($data, $files) {
        global $USER;

        if ($errors = parent::validation($data, $files)) {
            return $errors;
        }

        return $errors;
    }

    /**
     * Add the current list of words to the form, each with a checkbox, action icons and statistics.
     *
     * @param MoodleQuickForm $mform the form
     */
    public function add_wordlist($mform) {
        global $OUTPUT, $PAGE;

        $actions = [
            'view' => $OUTPUT->pix_icon('t/preview', get_string('view')),
            'edit' => $OUTPUT->pix_icon('t/edit', get_string('edit')),
            'tags' => $OUTPUT->pix_icon('t/tags', get_string('tags')),
            'remove' => $OUTPUT->pix_icon('t/delete', get_string('delete')),
        ];
        $stats = [
            'usagecount' => 'success',
            'successrate' => 'warning',
            'masteryrate' => 'primary',
        ];

        $cssclass = (object)[
            'item' => 'd-inline-flex flex-wrap align-items-start py-1 worditem',

            'index' => 'd-inline-block wordindex',
            'text' => 'd-inline-block wordtext',

            'actionsheadings' => 'd-inline-block rounded mx-1 my-0 p-1 text-center wordactionsheadings',
            'actions' => 'd-inline-block border rounded mx-1 my-0 p-1 bg-light wordactions',
            'action' => 'd-inline-block border-light mx-0 my-0 pl-1 py-0 text-center wordaction',

            'statsheadings' => 'd-inline-block rounded mx-1 my-0 p-1 wordstatsheadings',
            'stats' => 'd-inline-block border rounded mx-1 my-0 p-1 bg-light wordstats',

            'statheading' => 'd-inline-block rounded mx-1 my-0 px-0 pb-1 text-center wordstatheading',
            'stat' => 'd-inline-block rounded mx-1 my-0 p-0 text-center wordstat',
        ];

        $name = 'wordlist';
        $elements = [];
        $wordindex = 0;

        $words = $this->get_vocab()->get_wordlist_words();
        if (empty($words)) {
            $vocab = $this->get_vocab();
            $msg = $this->get_string('nowordsfound');
            $msg = $OUTPUT->notification($msg, 'warning');
            $mform->addElement('html', $msg);
            return;
        }

        $statistics = $this->get_statistics(array_keys($words));

        $words = [0 => 'selectall'] + $words;
        foreach ($words as $wordid => $word) {
            $isheading = ($wordid == 0);

            $worditem = '';

            // Start the "worditem".
            $params = ['class' => $cssclass->item];
            $worditem .= \html_writer::start_tag('div', $params);

            // Add the word index.
            $text = ($wordindex == 0 ? '' : "$wordindex.");
            $params = ['class' => $cssclass->index];
            $worditem .= \html_writer::tag('div', $text, $params);

            // Add the "wordtext".
            if ($isheading) {
                $text = '';
                $params = ['class' => $cssclass->text . ' font-weight-bold'];
            } else {
                $text = s($word);
                $params = ['class' => $cssclass->text];
            }
            $worditem .= \html_writer::tag('div', $text, $params);

            // Start "wordactions".
            if ($isheading) {
                $params = ['class' => $cssclass->actionsheadings];
            } else {
                $params = ['class' => $cssclass->actions];
            }
            $worditem .= \html_writer::start_tag('div', $params);

            if ($wordindex == 0) {
                $worditem .= \html_writer::tag('b', get_string('actions'));
            } else {
                foreach ($actions as $action => $icon) {
                    $url = $PAGE->url;
                    $url->params([
                        'wordid' => $wordid,
                        'action' => $action,
                        'sesskey' => sesskey(),
                    ]);
                    $link = \html_writer::link($url, $icon);
                    $worditem .= \html_writer::tag('div', $link, ['class' => $cssclass->action]);
                }
            }

            // End "wordactions".
            $worditem .= \html_writer::end_tag('div');

            // Start "wordstats".
            if ($isheading) {
                $params = ['class' => $cssclass->statsheadings];
            } else {
                $params = ['class' => $cssclass->stats];
            }
            $worditem .= \html_writer::start_tag('div', $params);

            foreach ($stats as $stat => $bg) {
                $israte = (substr($stat, -4) == 'rate');

                // Start "wordstat".
                $class = ($isheading ? $cssclass->statheading : $cssclass->stat);
                $width = ($israte ? '3.0em;' : '2.6em;');
                $params = ['class' => "$class bg-$bg text-light", 'style' => "width: $width"];
                $worditem .= \html_writer::start_tag('div', $params);

                // Add stat text.
                if ($isheading) {
                    $worditem .= \html_writer::tag('small', $this->get_string($stat));
                } else {
                    $value = ($statistics[$wordid]->$stat ?? null);
                    if ($value === null) {
                        $worditem .= '-'; // There is nothing to measure yet.
                    } else {
                        $worditem .= $value . ($israte ? '%' : '');
                    }
                }
                // End "wordstat".
                $worditem .= \html_writer::end_tag('div');
            }

            // End "wordstats".
            $worditem .= \html_writer::end_tag('div');

            // End "worditem".
            $worditem .= \html_writer::end_tag('div');

            if ($isheading) {
                $params = [
                    'data-selectall' => get_string('selectall'),
                    'data-deselectall' => get_string('deselectall'),
                    'class' => '', // Will be made visible later by Javascript.
                ];
            } else {
                $params = [];
            }

            $elements[] = $mform->createElement('checkbox', $wordid, $worditem, '', $params);
            $wordindex++;
        }

        // Add "with selected" menu and "Go" button.
        $options = [
            '' => $this->get_string('withselected'),
            'remove' => $this->get_vocab()->get_string('remove'),
            'export' => $this->get_vocab()->get_string('export'),
            'getquestions' => $this->get_string('getquestions'),
            'getsamplesentences' => $this->get_string('getsamplesentences'),
        ];
        $elements[] = $mform->createElement('select', $name . 'action', '', $options);
        $elements[] = $mform->createElement('submit', $name . 'button', get_string('go'));

        $mform->addGroup($elements, $name, '', '');
    }

    /**
     * Get the usage count, success rate and mastery rate of each word.
     * In demonstration mode, they are random.
     *
     * @param int[] $wordids
     * @return \stdClass[] word id => object with usagecount, successrate and masteryrate
     */
    protected function get_statistics(array $wordids): array {
        $vocab = $this->get_vocab();
        if (!$vocab->is_demo()) {
            return \mod_vocab\progress::create($vocab->id)->get_word_statistics($vocab->context);
        }
        $statistics = [];
        foreach ($wordids as $wordid) {
            $statistics[$wordid] = (object) [
                'usagecount' => rand(0, 100),
                'successrate' => rand(0, 100),
                'masteryrate' => rand(0, 100),
            ];
        }
        return $statistics;
    }

    /**
     * Take an action on the selected words. "remove" removes words from the list (words that
     * have been used in games are disabled instead, to keep their scores); "export" sends them
     * to the browser as a file; the other actions are not done yet.
     *
     * @param MoodleQuickForm $mform the form, to which messages are added
     * @param string $action remove, export, getquestions or getsamplesentences
     * @param int[] $wordids ids from the vocab_words table
     */
    public function wordlist($mform, $action, $wordids) {
        global $DB, $OUTPUT;

        switch ($action) {
            case 'remove':
                // Build SQL to select word instances with usage count.
                $select = 'vwi.*, vw.word, COUNT(vwu.id) AS usagecount';
                $from = '{vocab_word_instances} vwi ' .
                        'JOIN {vocab_words} vw ON vwi.wordid = vw.id ' .
                        'LEFT JOIN {vocab_word_usages} vwu ON vwi.id = vwu.wordinstanceid';

                [$where, $params] = $DB->get_in_or_equal($wordids);
                $where = "vwi.vocabid = ? AND vwi.wordid $where";
                $params = array_merge([$this->get_vocab()->id], $params);

                $sql = "SELECT $select FROM $from WHERE $where GROUP BY vwi.id";

                // Initialize the array of messages to report back to user.
                $msg = '';

                // Fetch records from "vocab_word_instances" table.
                if ($records = $DB->get_records_sql($sql, $params)) {
                    $msg = [];
                    foreach ($records as $id => $wordinstance) {
                        if (empty($wordinstance->usagecount)) {
                            // This word instance has not been used, so we can delete it.
                            $DB->delete_records('vocab_word_instances', ['id' => $id]);
                        } else {
                            // This word instance has already been used by some games in
                            // this vocabulary activity, so we cannot simply remove it.
                            // Therefore, in order to keep its scores but at the same
                            // time prevent its use in the future, we disable it.
                            $DB->set_field('vocab_word_instances', 'enabled', 0, ['id' => $id]);
                        }
                        $msg[] = $wordinstance->word;
                    }
                    if (empty($msg)) {
                        $msg = ''; // Shouldn't happen !!
                    } else {
                        $msg = \html_writer::alist($msg);
                        $msg = $this->get_string('wordsremovedfromlist', $msg);
                        $msg = $OUTPUT->notification($msg, 'info');
                    }
                } else {
                    // The selected words were not found in this wordlist.
                    // This is unusual, but may happen during development.
                    $msg = $this->get_string('selectedwordsnotfound');
                    $msg = $OUTPUT->notification($msg, 'warning');
                }

                // Report any messages to the user.
                if ($msg) {
                    $mform->addElement('html', $msg);
                }
                break;

            case 'export':
                $elements = optional_param_array('exportfileelements', [], PARAM_FILE);
                $this->exportfile($mform, ($elements['exportfile'] ?? '') ?: 'wordlist.xml', $wordids);
                break;

            case 'getquestions':
                break;

            case 'getsamplesentences':
                break;
        }
    }

    /**
     * Add words to the word list, adding them to the dictionary first if necessary.
     *
     * @param MoodleQuickForm $mform the form, to which messages are added
     * @param string $newwords the words, separated by new lines or the language's list separator
     */
    public function addwords($mform, $newwords) {

        // Get list seperator for the current language,
        // e.g. "," (comma) for the "en" language pack.
        $listsep = get_string('listsep', 'langconfig');
        $newline = "\n";

        $newwords = str_replace($listsep, $newline, $newwords);
        $this->add_new_words($mform, explode($newline, $newwords));
    }

    /**
     * Add an array of words to the word list, adding them to the dictionary first if necessary.
     *
     * @param MoodleQuickForm $mform the form, to which messages are added
     * @param string[] $newwords
     */
    protected function add_new_words($mform, array $newwords): void {
        global $DB, $OUTPUT;

        $newwords = array_map('trim', $newwords);
        $newwords = array_filter($newwords);

        // Cache the current list of words.
        $words = $this->get_vocab()->get_wordlist_words();

        // Cache the vocabid.
        $vocabid = $this->get_vocab()->id;

        // Get the words that were removed from the list, but kept for their scores.
        $sql = 'SELECT vwi.id, vw.word
                  FROM {vocab_word_instances} vwi
                  JOIN {vocab_words} vw ON vw.id = vwi.wordid
                 WHERE vwi.vocabid = ? AND vwi.enabled = 0';
        $removed = $DB->get_records_sql_menu($sql, [$vocabid]);

        // New words are in the activity's word language.
        $langcode = ($this->get_vocab()->wordlang ?: 'en');

        // Initialize array to store lists of added/found words.
        $msg = (object)[
            'added' => [],
            'found' => [],
        ];

        // Main loop to add new words.
        foreach ($newwords as $newword) {
            if (in_array($newword, $words)) {
                $msg->found[] = $newword;
            } else if ($id = array_search($newword, $removed)) {
                // The word was removed earlier, but kept for its scores, so put it back in the list.
                $DB->set_field('vocab_word_instances', 'enabled', 1, ['id' => $id]);
                unset($removed[$id]);
                $words[] = $newword;
                $msg->added[] = $newword;
            } else {
                $lemma = $this->get_lemma($newword, $langcode);
                $langid = $this->get_record_id('vocab_langs', ['langcode' => $langcode]);
                $lemmaid = $this->get_record_id('vocab_lemmas', ['langid' => $langid, 'lemma' => $lemma]);
                $wordid = $this->get_record_id('vocab_words', ['lemmaid' => $lemmaid, 'word' => $newword]);
                $id = $this->get_record_id('vocab_word_instances', ['vocabid' => $vocabid, 'wordid' => $wordid]);
                $words[$wordid] = $newword;
                $msg->added[] = $newword;
            }
        }
        if (empty($msg->added)) {
            $msg->added = ''; // Unexpected - shouldn't happen !!
        } else {
            $msg->added = \html_writer::alist($msg->added);
            $msg->added = $this->get_string('wordsaddedtolist', $msg->added);
            $msg->added = $OUTPUT->notification($msg->added, 'info');
        }
        if (empty($msg->found)) {
            $msg->found = '';
        } else {
            // We don't expect someone to add words that are already in the list but
            // it could happen and is allowed because it doesn't cause any problems.
            $msg->found = \html_writer::alist($msg->found);
            $msg->found = $this->get_string('wordsfoundinlist', $msg->found);
            $msg->found = $OUTPUT->notification($msg->found, 'warning');
        }
        if ($msg = implode('', (array)$msg)) {
            $mform->addElement('html', $msg);
        }
    }

    /**
     * Get the lemma (headword) of a word, e.g. "run" for "running", from the dictionary.
     *
     * @param string $word
     * @param string $langcode e.g. "en"
     * @return string the lemma, or the word itself if no lemma is known
     */
    public function get_lemma($word, $langcode) {
        global $DB;
        $select = 'lmm.id, lmm.lemma';
        $from = '{vocab_words} wrd, {vocab_lemmas} lmm, {vocab_langs} lng';
        $where = 'wrd.word = ? AND wrd.lemmaid = lmm.id AND lmm.langid = lng.id AND lng.langcode = ?';
        $params = [$word, $langcode];
        if ($lemmas = $DB->get_records_sql("SELECT $select FROM $from WHERE $where", $params)) {
            // Lemma found in $DB.
            return reset($lemmas)->lemma;
        } else {
            // ToDo: look up this word's lemma on the internet.
            return $word;
        }
    }

    /**
     * Get the FROM and WHERE clauses for the words that can be selected at random:
     * lemmas in the dictionary that are not used by any Vocabulary activity in this course.
     *
     * @return array [$from, $where, $params]
     */
    protected function get_random_words_sql(): array {
        global $DB;

        // Get ids of all words in all Vocab activities in this course.
        $select = 'vwi.id, vwi.wordid';
        $from = '{vocab_word_instances} vwi, {vocab} v';
        $where = 'vwi.vocabid = v.id AND v.course = ?';
        $params = [$this->get_vocab()->course->id];
        $words = $DB->get_records_sql_menu("SELECT $select FROM $from WHERE $where", $params);

        $from = '{vocab_words} vw, {vocab_lemmas} vl';
        if (count($words)) {
            // Get SQL for "<>" or "NOT IN (...)".
            [$where, $params] = $DB->get_in_or_equal($words, SQL_PARAMS_QM, 'param', false);
            $where = "vw.id $where";
        } else {
            $where = 'vw.id > 0';
            $params = [];
        }
        $where .= ' AND vw.lemmaid = vl.id AND vw.word = vl.lemma';
        return [$from, $where, $params];
    }

    /**
     * Are there any words that can be selected at random (see get_random_words_sql())?
     *
     * @return bool
     */
    protected function has_random_words(): bool {
        global $DB;
        [$from, $where, $params] = $this->get_random_words_sql();
        return $DB->record_exists_sql("SELECT 1 FROM $from WHERE $where", $params);
    }

    /**
     * Add random words from the dictionary to the word list: lemmas that are not used by
     * any Vocabulary activity in this course.
     *
     * @param MoodleQuickForm $mform the form, to which messages are added
     * @param int $count how many words to add, from 1 to 20
     */
    public function selectwords($mform, $count) {
        global $DB, $OUTPUT;

        // Limit $count to sensible values.
        $count = min(20, max(1, $count));

        // Build SQL to select a random word that is not already used in a Vocab activity in this course.
        $select = 'vw.id, vw.word';
        [$from, $where, $params] = $this->get_random_words_sql();

        // DB-specific SQL for MSSQL and Oracle.
        switch ($DB->get_dbfamily()) {
            case 'mssql':
                $select = "TOP $count $select";
                $order = 'NEWID()';
                break;
            case 'oracle':
                $order = "DBMS_RANDOM.value FETCH NEXT $count ROWS ONLY";
                break;
            case 'postgres':
                $order = 'RANDOM()';
                break;
            default:
                // MySQL ... and anything else.
                $order = 'RAND()';
        }
        $sql = "SELECT $select FROM $from WHERE $where ORDER BY $order";
        $words = $DB->get_records_sql_menu($sql, $params, 0, $count);

        if (empty($words)) {
            // No words could be selected - shouldn't happen !!
            $msg = $this->get_string('nowordsfound');
            $msg = $OUTPUT->notification($msg, 'warning');
            $mform->addElement('html', $msg);
        } else {
            asort($words);
            foreach ($words as $wordid => $word) {
                // Fetch/create a word instance id for this word.
                $params = [
                    'vocabid' => $this->get_vocab()->id,
                    'wordid' => $wordid,
                ];
                $id = $this->get_record_id('vocab_word_instances', $params);
                $DB->set_field('vocab_word_instances', 'enabled', 1, $params);
            }
            $msg = \html_writer::alist($words);
            $msg = $this->get_string('wordsaddedtolist', $msg);
            $msg = $OUTPUT->notification($msg, 'info');
            $mform->addElement('html', $msg);
        }
    }

    /**
     * Add the option to include audio to the export settings.
     *
     * @param MoodleQuickForm $mform the form
     */
    public function add_exportfile_settings($mform) {
        $name = 'exportaudio';
        $element = $mform->createElement('checkbox', $name, $this->get_string($name), $this->get_string('exportaudiodesc'));
        $mform->insertElementBefore($element, 'exportfileelements');
        $mform->addHelpButton($name, $name, $this->subpluginname);
        $mform->setDefault($name, 1);
    }

    /**
     * Import a word list from a file: an XML file that was exported from a word list,
     * or a text file with one word or phrase on each line. Only what is missing is added.
     *
     * @param MoodleQuickForm $mform the form, to which messages are added
     * @param int $fileid the draft item id of the uploaded file
     */
    public function importfile($mform, $fileid) {
        global $OUTPUT, $USER;
        $context = \context_user::instance($USER->id);
        $files = get_file_storage()->get_area_files($context->id, 'user', 'draft', $fileid, 'id DESC', false);
        if (!$file = reset($files)) {
            $mform->addElement('html', $OUTPUT->notification($this->get_string('error_nofile'), 'warning'));
            return;
        }
        $content = $file->get_content();
        if (strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) === 'txt') {
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // Remove any byte order mark.
            if (!mb_check_encoding($content, 'UTF-8')) {
                $mform->addElement('html', $OUTPUT->notification($this->get_string('error_notutf8'), 'error'));
                return;
            }
            $this->add_new_words($mform, preg_split('/\R/u', clean_param($content, PARAM_TEXT)));
            return;
        }

        \core_php_time_limit::raise(300);
        raise_memory_limit(MEMORY_EXTRA);
        $vocab = $this->get_vocab();
        $importer = new importer((int) $vocab->id, $vocab->context, $file->get_filename());
        try {
            $result = $importer->import($content);
        } catch (\moodle_exception $e) {
            if ($e->module !== $this->subpluginname) {
                throw $e;
            }
            $mform->addElement('html', $OUTPUT->notification($e->getMessage(), 'error'));
            return;
        }

        if ($result->words) {
            $msg = $this->get_string('wordsaddedtolist', \html_writer::alist(array_map('s', $result->words)));
            $mform->addElement('html', $OUTPUT->notification($msg, 'success'));
        }
        $items = [];
        if ($result->found) {
            $items[] = $this->get_string('importfound', $result->found);
        }
        foreach (array_filter($result->counts) as $name => $count) {
            $items[] = $this->get_string('import' . $name, $count);
        }
        if (!array_filter($result->counts)) {
            $items[] = $this->get_string($result->canedit ? 'importnoitems' : 'importnotallowed');
        }
        if ($result->drafts) {
            $items[] = $this->get_string('importdrafts', $result->drafts);
        }
        $msg = $this->get_string('importresult', \html_writer::alist($items));
        $mform->addElement('html', $OUTPUT->notification($msg, 'info'));
    }

    /**
     * Export the word list, or some of its words, with their dictionary entries. The file is
     * sent to the browser, and the page ends, so this has to be done before any output.
     *
     * @param MoodleQuickForm $mform the form
     * @param string $filename
     * @param int[]|null $wordids the words to export, or null for the whole word list.
     */
    public function exportfile($mform, $filename, $wordids = null) {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        \core_php_time_limit::raise(300);
        raise_memory_limit(MEMORY_EXTRA);
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'xml') {
            $filename .= '.xml';
        }
        $exporter = new exporter((int) $this->get_vocab()->id, optional_param('exportaudio', 0, PARAM_BOOL));
        $path = make_request_directory() . '/wordlist.xml';
        $exporter->export($path, $wordids);
        send_temp_file($path, $filename);
    }
}
