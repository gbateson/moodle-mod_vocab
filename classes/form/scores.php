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

namespace mod_vocab\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The form in which a teacher changes the scores of the words in a student's attempt.
 *
 * Its custom data are "words": word attempt id => object with word and score (0 to 100, or null if it is waiting to be marked).
 *
 * @package    mod_vocab
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scores extends \moodleform {
    /**
     * Define the form: a score for each word.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('html', \html_writer::tag('p', get_string('changescoresnote', 'mod_vocab')));
        foreach ($this->_customdata['words'] as $id => $word) {
            $name = "score[$id]";
            $label = get_string('reportscorefor', 'mod_vocab', s($word->word));
            $group = [
                $mform->createElement('text', $name, $label, ['size' => 5]),
                $mform->createElement('static', "percent$id", '', '%'),
            ];
            $mform->addGroup($group, "group$id", s($word->word), ' ', false);
            $mform->setType($name, PARAM_RAW_TRIMMED);
            $mform->setDefault($name, ($word->score === null) ? '' : format_float((float) $word->score, 2, true, true));
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Each score must be a number from 0 to 100.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach ($this->_customdata['words'] as $id => $word) {
            $value = trim((string) ($data['score'][$id] ?? ''));
            if ($value === '' && $word->score === null) {
                continue; // It is still waiting to be marked.
            }
            $score = self::to_number($value);
            if ($score === null || $score < 0 || $score > 100) {
                $errors["group$id"] = get_string('invalidscore', 'mod_vocab');
            }
        }
        return $errors;
    }

    /**
     * Get the new scores.
     *
     * @return array|null word attempt id => score (null if it is still waiting to be marked),
     *     or null if the form was not submitted, or not valid.
     */
    public function get_scores(): ?array {
        if (!$data = $this->get_data()) {
            return null;
        }
        $scores = [];
        foreach (array_keys($this->_customdata['words']) as $id) {
            $scores[$id] = self::to_number((string) $data->score[$id]);
        }
        return $scores;
    }

    /**
     * Read a number as the user wrote it, e.g. with a decimal comma.
     *
     * @param string $value
     * @return float|null null if it is not a number.
     */
    protected static function to_number(string $value): ?float {
        $value = trim(str_replace('%', '', $value));
        if ($value === '') {
            return null;
        }
        $number = unformat_float($value, true);
        return ($number === false || $number === null) ? null : (float) $number;
    }
}
