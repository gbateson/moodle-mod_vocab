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

namespace vocabtool_wordlist;

#[\PHPUnit\Framework\Attributes\CoversClass(\vocabtool_wordlist\form::class)]
/**
 * Tests of the form for editing a word list.
 *
 * @package    vocabtool_wordlist
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \vocabtool_wordlist\form
 */
final class form_test extends \advanced_testcase {
    /**
     * Get the HTML of the word list form for an activity.
     *
     * @param \stdClass $vocab
     * @return string
     */
    protected function render_form(\stdClass $vocab): string {
        global $PAGE;
        $cm = get_coursemodule_from_instance('vocab', $vocab->id);
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/vocab/tool/wordlist/index.php', ['id' => $cm->id]);
        $PAGE->set_cm($cm);
        return tool::create($vocab->id)->get_mform()->render();
    }

    /**
     * "Select random words" is shown only if the dictionary has words that are not
     * already used in a Vocabulary activity in the course.
     */
    public function test_select_random_words(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $name = get_string('selectwords', 'vocabtool_wordlist');

        // No words in the dictionary.
        $this->assertStringNotContainsString($name, $this->render_form($vocab));

        // A word in the dictionary, which is its own lemma.
        $lemmaid = $DB->insert_record('vocab_lemmas', (object) ['langid' => 0, 'lemma' => 'cat']);
        $DB->insert_record('vocab_words', (object) ['lemmaid' => $lemmaid, 'word' => 'cat']);
        $this->assertStringContainsString($name, $this->render_form($vocab));

        // The word is used by another activity in the course, so it cannot be selected.
        $other = $generator->create_module('vocab', ['course' => $course->id]);
        $generator->get_plugin_generator('mod_vocab')->add_words($other->id, ['cat']);
        $this->assertStringNotContainsString($name, $this->render_form($vocab));
    }

    /**
     * In live mode, the words and statistics are real; in demonstration mode, they are made up.
     */
    public function test_statistics(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['zzapple']);
        $student = $generator->create_and_enrol($course, 'student');

        \mod_vocab\progress::save_stages($vocab->id, ['recall' => [1, 1]]);

        // A word that has not been used yet has no success rate.
        $this->assertSame(['0', '-', '0%'], $this->get_statistics($this->render_form($vocab)));

        $progress = \mod_vocab\progress::create($vocab->id);
        $wordinstanceid = array_key_first($progress->get_words());
        foreach ([1, 0] as $score) {
            $attempt = $progress->start_attempt((object) ['id' => 0, 'stage' => 'recall'], $student->id, [$wordinstanceid]);
            $progress->finish_attempt($attempt, [$wordinstanceid => $score]);
        }
        $html = $this->render_form($vocab);
        $this->assertStringContainsString('zzapple', $html);
        $this->assertSame(['2', '50%', '100%'], $this->get_statistics($html));

        $DB->set_field('vocab', 'operationmode', \mod_vocab\activity::MODE_DEMO, ['id' => $vocab->id]);
        $html = $this->render_form($vocab);
        $this->assertStringNotContainsString('zzapple', $html);
        $this->assertGreaterThanOrEqual(30, count($this->get_statistics($html)));
    }

    /**
     * A removed word leaves the list. If it has scores, they are kept, and come back if the word is added again.
     */
    public function test_remove_words(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $vocab = $generator->create_module('vocab', ['course' => $course->id]);
        $wordids = array_flip($generator->get_plugin_generator('mod_vocab')->add_words($vocab->id, ['zzused', 'zznew', 'zzkept']));
        $student = $generator->create_and_enrol($course, 'student');
        \mod_vocab\progress::save_stages($vocab->id, ['recall' => [1, 1]]);
        $progress = \mod_vocab\progress::create($vocab->id);
        $used = array_search('zzused', array_column($progress->get_words(), 'word', 'id'));
        $attempt = $progress->start_attempt((object) ['id' => 0, 'stage' => 'recall'], $student->id, [$used]);
        $progress->finish_attempt($attempt, [$used => 1]);

        $remove = ['wordlist' => [
            $wordids['zzused'] => 1,
            $wordids['zznew'] => 1,
            'wordlistaction' => 'remove',
            'wordlistbutton' => 'Go',
        ]];

        // In demonstration mode, nothing is removed.
        $DB->set_field('vocab', 'operationmode', \mod_vocab\activity::MODE_DEMO, ['id' => $vocab->id]);
        $html = $this->submit_form($vocab, $remove);
        $this->assertStringContainsString(get_string('noactionsindemo', 'vocabtool_wordlist'), $html);
        $this->assertCount(3, $progress->get_words());

        $DB->set_field('vocab', 'operationmode', \mod_vocab\activity::MODE_LIVE, ['id' => $vocab->id]);
        $html = $this->submit_form($vocab, $remove);
        $this->assertCount(3, $this->get_statistics($html));
        $this->assertSame(['zzkept'], array_values(array_column($progress->get_words(), 'word')));
        $this->assertEqualsCanonicalizing(['zzkept', 'zzused'], array_column($progress->get_words(true), 'word'));
        $this->assertSame([1, 0, 0, 1], $progress->get_counts((int) $student->id));

        $html = $this->submit_form($vocab, ['addwordselements' => ['addwords' => 'zzused', 'addwordsbutton' => 'Add']]);
        $this->assertSame(['0', '-', '0%', '1', '100%', '100%'], $this->get_statistics($html));
        $this->assertSame([2, 1, 0, 1], $progress->get_counts((int) $student->id));
    }

    /**
     * Submit the word list form, and get the HTML of the page that follows.
     *
     * @param \stdClass $vocab
     * @param array $data
     * @return string
     */
    protected function submit_form(\stdClass $vocab, array $data): string {
        $_POST = $data + ['sesskey' => sesskey()];
        try {
            return $this->render_form($vocab);
        } finally {
            $_POST = [];
        }
    }

    /**
     * Get the statistics that are shown in the word list, without the headings.
     *
     * @param string $html
     * @return string[]
     */
    protected function get_statistics(string $html): array {
        preg_match_all('/<div[^>]*\bwordstat\b[^>]*>([^<]*)<\/div>/', $html, $matches);
        return $matches[1];
    }
}
