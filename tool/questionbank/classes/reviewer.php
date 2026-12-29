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

namespace vocabtool_questionbank;

/**
 * Reviews questions that were made by AI, by asking an AI to try them.
 *
 * - Answers: the AI sees the question without knowing which answer is correct, and judges
 *   each answer. The correct answer should be the only plausible one.
 * - Feedback: the AI sees each answer with its feedback, and checks that they match.
 *
 * It works for any question whose parts have a definite answer: multiple choice, true/false,
 * matching, short answer and numerical questions, and Cloze questions (and question types that
 * extend them) made of these. Other questions, e.g. essays, cannot be reviewed.
 *
 * The reviewer only reports what it finds. It does not change or delete questions.
 * It must see the questions before their media is made, while the text still has
 * the descriptions, e.g. [[IMAGE ...]] and [[AUDIO ...]].
 *
 * @package    vocabtool_questionbank
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reviewer {
    /** The prompt that asks which answers are plausible. */
    const PROMPT_ANSWERS = 'mod_vocab:review-answers';

    /** The prompt that asks whether the feedback matches the answers. */
    const PROMPT_FEEDBACK = 'mod_vocab:review-feedback';

    /** No problems were found. */
    const STATUS_OK = 'ok';

    /** At least one problem was found. */
    const STATUS_PROBLEMS = 'problems';

    /** The question has no definite answer to review. */
    const STATUS_NONE = 'none';

    /** The question could not be reviewed, e.g. because the AI was not available. */
    const STATUS_ERROR = 'error';

    /** Another answer is plausible too. */
    const PROBLEM_OTHER = 'other';

    /** The correct answer is not plausible. */
    const PROBLEM_KEY = 'key';

    /** The feedback does not match its answer. */
    const PROBLEM_FEEDBACK = 'feedback';

    /** @var callable sends a prompt: function(string $text, template $prompt): \tool_aibridge\response. */
    protected $sender;

    /** @var \context where the prompts are used. */
    protected $context;

    /** @var int the user who asked for the questions. */
    protected $userid;

    /**
     * Create a reviewer.
     *
     * @param callable $sender sends a prompt: function(string $text, template $prompt): \tool_aibridge\response.
     * @param \context $context where the prompts are used.
     * @param int $userid the user who asked for the questions.
     */
    public function __construct(callable $sender, \context $context, int $userid) {
        $this->sender = $sender;
        $this->context = $context;
        $this->userid = $userid;
    }

    /**
     * Review a question in the question bank.
     *
     * @param int $questionid
     * @return array see review_data().
     */
    public function review(int $questionid): array {
        $question = \question_bank::load_question_data($questionid);
        // The question's text will change when its media is made, so do not leave it in the cache.
        \question_bank::notify_question_edited($questionid);
        return $this->review_data($question);
    }

    /**
     * Review the data of a question.
     *
     * @param \stdClass $question from question_bank::load_question_data().
     * @return array ['status' => STATUS_xxx, 'problems' => [['type' => PROBLEM_xxx, 'part' => string,
     *               'answer' => string, 'reason' => string], ...], 'error' => string].
     */
    public function review_data(\stdClass $question): array {
        $result = ['status' => self::STATUS_NONE, 'problems' => [], 'error' => ''];
        try {
            $parts = self::get_parts($question);
            if (empty($parts)) {
                return $result;
            }
            $text = self::clean_text($question->questiontext);
            $result['problems'] = array_merge(
                $this->review_answers($text, $parts),
                $this->review_feedback($text, $parts)
            );
            $result['status'] = ($result['problems'] ? self::STATUS_PROBLEMS : self::STATUS_OK);
        } catch (\Throwable $e) {
            // The questions can still be used, so a problem here must not stop the task.
            $result['status'] = self::STATUS_ERROR;
            $result['error'] = $e->getMessage();
        }
        return $result;
    }

    /**
     * Get the parts of a question that have a definite answer.
     *
     * Each part has an id, a label (which may be empty), and either:
     * - options: the answers to choose from, or
     * - accepted: the answers that are accepted, if students type their own.
     * The options are in alphabetical order, so that their order does not give away the correct answer.
     *
     * @param \stdClass $question from question_bank::load_question_data().
     * @return array[] part id => part.
     */
    public static function get_parts(\stdClass $question): array {
        $parts = [];
        if (!empty($question->options->questions)) {
            // Cloze, or a question type that extends it.
            foreach ($question->options->questions as $i => $subquestion) {
                if (is_object($subquestion) && ($part = self::get_part($subquestion))) {
                    $parts[$i] = ['id' => (string) $i, 'label' => "gap $i"] + $part;
                }
            }
        } else if ($question->qtype === 'match') {
            $answers = [];
            foreach ($question->options->subquestions as $subquestion) {
                $answers[] = self::clean_text($subquestion->answertext);
            }
            $answers = array_unique($answers);
            $i = 0;
            foreach ($question->options->subquestions as $subquestion) {
                $stem = self::clean_text($subquestion->questiontext);
                if ($stem === '') {
                    continue; // An extra wrong answer.
                }
                $options = [];
                foreach ($answers as $answer) {
                    $correct = ($answer === self::clean_text($subquestion->answertext));
                    $options[] = ['text' => $answer, 'fraction' => ($correct ? 1.0 : 0.0), 'feedback' => ''];
                }
                $i++;
                $parts[$i] = ['id' => (string) $i, 'label' => '"' . $stem . '"', 'options' => $options, 'single' => true];
            }
        } else if ($part = self::get_part($question)) {
            $parts[1] = ['id' => '1', 'label' => ''] + $part;
        }

        // Give each option an id, e.g. "1a".
        foreach ($parts as $i => $part) {
            if (isset($part['options'])) {
                usort($part['options'], function ($a, $b) {
                    return strcmp($a['text'], $b['text']);
                });
                $options = [];
                $letter = 'a';
                foreach ($part['options'] as $option) {
                    $options[$part['id'] . $letter++] = $option;
                }
                $parts[$i]['options'] = $options;
            }
        }
        return $parts;
    }

    /**
     * Get the answers of a question, or of one embedded question.
     *
     * @param \stdClass $question
     * @return array|null null if the question has no definite answer.
     */
    protected static function get_part(\stdClass $question): ?array {
        if (empty($question->options->answers)) {
            return null;
        }
        $answers = [];
        foreach ($question->options->answers as $answer) {
            $answers[] = [
                'text' => self::clean_text($answer->answer),
                'fraction' => (float) $answer->fraction,
                'feedback' => self::clean_text($answer->feedback),
                'tolerance' => (float) ($answer->tolerance ?? 0),
            ];
        }
        switch ($question->qtype) {
            case 'multichoice':
                return ['options' => $answers, 'single' => !empty($question->options->single)];
            case 'truefalse':
                return ['options' => $answers, 'single' => true];
            case 'shortanswer':
            case 'numerical':
                return [
                    'accepted' => $answers,
                    'numerical' => ($question->qtype === 'numerical'),
                    'usecase' => !empty($question->options->usecase),
                ];
        }
        return null;
    }

    /**
     * Ask the AI which answers are plausible, and compare them with the correct answers.
     *
     * @param string $text the question's text.
     * @param array[] $parts
     * @return array[] problems.
     */
    protected function review_answers(string $text, array $parts): array {
        $list = [];
        foreach ($parts as $part) {
            $label = ($part['label'] === '' ? '' : ' for ' . $part['label']);
            if (isset($part['options'])) {
                $list[] = "Options$label:";
                foreach ($part['options'] as $id => $option) {
                    $list[] = "[$id] " . $option['text'];
                }
            } else {
                $list[] = "Open question [{$part['id']}]$label: students type their own answer" .
                    ($part['numerical'] ? ', which is a number.' : '.');
            }
            $list[] = '';
        }
        $reply = $this->ask(self::PROMPT_ANSWERS, ['question-text' => $text, 'answers' => trim(implode("\n", $list))]);
        $judgements = self::index_items($reply, 'options');
        $openanswers = self::index_items($reply, 'open');

        $problems = [];
        foreach ($parts as $part) {
            if (isset($part['options'])) {
                foreach ($part['options'] as $id => $option) {
                    $plausible = self::get_boolean($judgements, $id, 'plausible');
                    $reason = self::get_reason($judgements[$id]);
                    // Answers that get part of the marks may be plausible or not.
                    $correct = ($option['fraction'] > ($part['single'] ? 0.99 : 0));
                    if ($correct && !$plausible) {
                        $problems[] = self::problem(self::PROBLEM_KEY, $part, $option['text'], $reason);
                    } else if ($plausible && $option['fraction'] <= 0) {
                        $problems[] = self::problem(self::PROBLEM_OTHER, $part, $option['text'], $reason);
                    }
                }
                continue;
            }
            $answers = $openanswers[$part['id']]['answers'] ?? null;
            if (!is_array($answers)) {
                throw new \moodle_exception('aireviewbadreply', 'vocabtool_questionbank');
            }
            $answers = array_map([self::class, 'clean_text'], array_filter($answers, 'is_scalar'));
            $answers = array_unique(array_filter($answers, 'strlen'));
            $rejected = array_filter($answers, function ($answer) use ($part) {
                return !self::is_accepted($answer, $part);
            });
            $reason = self::get_reason($openanswers[$part['id']]);
            if (count($rejected) === count($answers)) {
                $keys = array_filter($part['accepted'], function ($answer) {
                    return $answer['fraction'] > 0;
                });
                $problems[] = self::problem(self::PROBLEM_KEY, $part, implode(', ', array_column($keys, 'text')), $reason);
            }
            foreach ($rejected as $answer) {
                $problems[] = self::problem(self::PROBLEM_OTHER, $part, $answer, $reason);
            }
        }
        return $problems;
    }

    /**
     * Ask the AI whether the feedback of each answer matches the answer.
     *
     * @param string $text the question's text.
     * @param array[] $parts
     * @return array[] problems.
     */
    protected function review_feedback(string $text, array $parts): array {
        $list = [];
        $items = [];
        foreach ($parts as $part) {
            $answers = $part['options'] ?? [];
            foreach ($part['accepted'] ?? [] as $i => $answer) {
                $answers[$part['id'] . '.' . ($i + 1)] = $answer;
            }
            foreach ($answers as $id => $answer) {
                if ($answer['feedback'] === '' || $answer['text'] === '*') {
                    continue; // No feedback, or feedback for "any other answer".
                }
                if ($answer['fraction'] > 0.99) {
                    $mark = 'correct';
                } else {
                    $mark = ($answer['fraction'] > 0 ? 'partly correct' : 'wrong');
                }
                $label = ($part['label'] === '' ? '' : ' for ' . $part['label']);
                $list[] = "[$id] Answer$label: {$answer['text']}\nMarked as: $mark\nFeedback: {$answer['feedback']}";
                $items[$id] = [$part, $answer];
            }
        }
        if (empty($list)) {
            return [];
        }
        $reply = $this->ask(self::PROMPT_FEEDBACK, ['question-text' => $text, 'answers' => implode("\n\n", $list)]);
        $judgements = self::index_items($reply, 'feedback');
        $problems = [];
        foreach ($items as $id => [$part, $answer]) {
            if (!self::get_boolean($judgements, $id, 'matches')) {
                $reason = self::get_reason($judgements[$id]);
                $problems[] = self::problem(self::PROBLEM_FEEDBACK, $part, $answer['text'], $reason);
            }
        }
        return $problems;
    }

    /**
     * Send a prompt to the AI, and decode its reply.
     *
     * @param string $shortname the prompt's short name.
     * @param array $values the values of the prompt's parameters.
     * @return array the JSON in the reply.
     */
    protected function ask(string $shortname, array $values): array {
        $rendering = \tool_aibridge\library::render($shortname, $this->context, $this->userid, $values);
        if (!$rendering->is_valid()) {
            throw new \moodle_exception('aireviewfailed', 'vocabtool_questionbank', '', implode(' ', $rendering->get_errors()));
        }
        $response = call_user_func($this->sender, $rendering->get_text(), $rendering->get_prompt());
        if (!$response->get_success()) {
            throw new \moodle_exception('aireviewfailed', 'vocabtool_questionbank', '', $response->get_error());
        }
        $reply = json_decode(\tool_aibridge\library\parser::clean($response->get_content(), 'json'), true);
        if (!is_array($reply)) {
            throw new \moodle_exception('aireviewbadreply', 'vocabtool_questionbank');
        }
        return $reply;
    }

    /**
     * Get the items of a list in a reply, by their ids.
     *
     * @param array $reply
     * @param string $name the name of the list.
     * @return array[] id => item.
     */
    protected static function index_items(array $reply, string $name): array {
        $items = [];
        foreach (is_array($reply[$name] ?? null) ? $reply[$name] : [] as $item) {
            if (is_array($item) && isset($item['id']) && is_scalar($item['id'])) {
                $items[trim((string) $item['id'], '[] ')] = $item;
            }
        }
        return $items;
    }

    /**
     * Get a true/false value from an item in a reply. If it is missing, the reply cannot be trusted.
     *
     * @param array[] $items
     * @param string|int $id
     * @param string $name
     * @return bool
     */
    protected static function get_boolean(array $items, $id, string $name): bool {
        if (!isset($items[$id][$name]) || !is_bool($items[$id][$name])) {
            throw new \moodle_exception('aireviewbadreply', 'vocabtool_questionbank');
        }
        return $items[$id][$name];
    }

    /**
     * Get the reason that the AI gives for an item in a reply.
     *
     * @param array $item
     * @return string
     */
    protected static function get_reason(array $item): string {
        $reason = $item['reason'] ?? '';
        return is_scalar($reason) ? shorten_text(self::clean_text((string) $reason), 300) : '';
    }

    /**
     * Describe a problem.
     *
     * @param string $type PROBLEM_xxx.
     * @param array $part
     * @param string $answer
     * @param string $reason
     * @return array
     */
    protected static function problem(string $type, array $part, string $answer, string $reason): array {
        return ['type' => $type, 'part' => $part['label'], 'answer' => shorten_text($answer, 200), 'reason' => $reason];
    }

    /**
     * Would the question accept an answer that a student types?
     *
     * @param string $answer
     * @param array $part
     * @return bool
     */
    protected static function is_accepted(string $answer, array $part): bool {
        \question_bank::load_question_definition_classes('shortanswer');
        foreach ($part['accepted'] as $accepted) {
            if ($accepted['fraction'] <= 0) {
                continue;
            }
            if ($part['numerical'] && is_numeric($answer) && is_numeric($accepted['text'])) {
                if (abs((float) $answer - (float) $accepted['text']) <= $accepted['tolerance'] + 1e-9) {
                    return true;
                }
            } else if (
                \qtype_shortanswer_question::compare_string_with_wildcard($answer, $accepted['text'], !$part['usecase'])
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Convert HTML to plain text for the AI, and show where the gaps of a Cloze question are.
     *
     * @param string|null $text
     * @return string
     */
    public static function clean_text(?string $text): string {
        $text = preg_replace('/<br\b[^>]*>|<\/(?:p|div|li|tr|h\d)>/iu', "\n", (string) $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\{#(\d+)\}/', '[gap $1]', $text);
        $text = preg_replace('/[ \t\x{A0}]+/u', ' ', $text);
        return trim(preg_replace('/ ?\n\s*/u', "\n", $text));
    }

    /**
     * Format the results of a review for teachers.
     *
     * @param string|null $json question id => result, as JSON.
     * @return string HTML.
     */
    public static function format_results(?string $json): string {
        $results = json_decode((string) $json, true);
        if (!is_array($results)) {
            return '';
        }
        $classes = [
            self::STATUS_OK => 'text-success',
            self::STATUS_PROBLEMS => 'text-danger',
            self::STATUS_NONE => 'text-muted',
            self::STATUS_ERROR => 'text-muted',
        ];
        $output = '';
        foreach ($results as $questionid => $result) {
            $status = $result['status'];
            $text = get_string('aireviewstatus_' . $status, 'vocabtool_questionbank');
            $text = \html_writer::tag('b', $questionid . ': ' . $text, ['class' => $classes[$status]]);
            if ($result['error'] !== '') {
                $text .= \html_writer::tag('div', s($result['error']));
            }
            $items = [];
            foreach ($result['problems'] as $problem) {
                $item = s(get_string('aireviewproblem_' . $problem['type'], 'vocabtool_questionbank', $problem['answer']));
                if ($problem['part'] !== '') {
                    $item = s($problem['part']) . ': ' . $item;
                }
                if ($problem['reason'] !== '') {
                    $item .= ' ' . \html_writer::tag('small', s($problem['reason']), ['class' => 'text-muted']);
                }
                $items[] = $item;
            }
            if ($items) {
                $text .= \html_writer::alist($items, ['class' => 'mb-0 pl-3 ps-3']);
            }
            $output .= \html_writer::tag('div', $text, ['class' => 'aireviewresult mb-1']);
        }
        return $output;
    }
}
