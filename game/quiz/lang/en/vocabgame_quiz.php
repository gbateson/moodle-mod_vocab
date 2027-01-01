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
 * Strings for the quiz game of the Vocabulary activity.
 *
 * @package    vocabgame_quiz
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anycategory'] = 'Any category in this course';
$string['category'] = 'Quiz: question category';
$string['category_help'] = 'The quiz uses questions about the words from this category and its subcategories. Questions are linked to their words when they are made with the question bank tool.';
$string['finish'] = 'Finish';
$string['materialcount'] = 'Quiz: questions to make for each word';
$string['materiallevel'] = 'Quiz: level of questions to make';
$string['materialprompt'] = 'Quiz: prompt for making questions';
$string['materialprompt_help'] = 'When words have no questions, teachers can have them made in the background, with AI, by the question bank tool. These settings say how: the prompt in the AI prompt library, the question type, the level, and how many questions to make for each word. The questions are put in the quiz\'s question category.';
$string['materialqtype'] = 'Quiz: type of questions to make';
$string['mobileanswerssaved'] = 'Your answers have been saved. You can go back now, and continue later.';
$string['mobilecontinueonsite'] = 'You have started a quiz with a question that does not work in the app yet. To continue it, go back, and open this activity in the browser.';
$string['noquestionsforwords'] = 'There are no questions about your words yet.';
$string['notifycategorydeleted'] = 'The question category "{$a->category}", which the game "{$a->game}" used, has been deleted. The game now uses questions from "{$a->newcategory}".';
$string['notifycategorymissing'] = 'A question bank has been deleted, with the question category that the game "{$a}" used. The game now uses questions from any category in the course.';
$string['notifynoquestions'] = 'Questions have been deleted, and the game "{$a}" has no questions left about the words in this activity, so students cannot play it.';
$string['pluginname'] = 'Quiz';
$string['pluginname_help'] = 'A quiz of questions about the words, from the question bank, e.g. questions made with the question bank tool. Each question is about one word, and the score for the question is the score for its word.';
$string['privacy:metadata'] = 'The quiz game stores no personal data itself. Attempts and scores are stored by the Vocabulary activity.';
$string['problemcategoryempty'] = 'The question category "{$a}" has no questions.';
$string['problemcategorymissing'] = 'The question category of this quiz has been deleted, so the quiz uses questions from any category in the course. Edit the game to choose another category.';
$string['problemcategorynowords'] = 'None of the questions in the question category "{$a}" are about the words in this activity.';
$string['results'] = 'Your results';
$string['resultsscore'] = 'Score';
$string['resultsword'] = 'Word';
$string['returntoactivity'] = 'Return to the activity';
$string['saveandleave'] = 'Save and continue later';
$string['waitingnote'] = 'Some of your answers are waiting to be marked. The scores of their words are added when they have been marked.';
$string['wordcount'] = 'Quiz: questions in each attempt';
$string['wordcount_help'] = 'How many questions, i.e. how many words, each attempt at the quiz has.';
