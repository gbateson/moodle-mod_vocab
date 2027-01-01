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
 * English strings for the crossword game.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['across'] = 'Across';
$string['audio'] = 'Crossword: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['bestscore'] = 'Best score: {$a}%';
$string['cannotmake'] = 'No crossword with at least {$a} words could be made. The words may not have enough letters in common.';
$string['choose'] = 'Choose a crossword.';
$string['chooseanother'] = 'Choose another crossword';
$string['clue'] = 'Crossword: clues';
$string['clue_help'] = 'The clue that each word has. If a word does not have this type of clue, it gets one of the others. With "Random mixture", the type is chosen for each word when a crossword is made. The word itself is hidden in definitions and sentences.';
$string['cluedefinition'] = 'Definition';
$string['cluegloss'] = 'Translation';
$string['cluerandom'] = 'Random mixture';
$string['cluesentence'] = 'Sentence with a gap';
$string['confirmdelete'] = 'Delete this crossword? Students will not be able to choose it.';
$string['confirmfinish'] = 'Finish this crossword now? Words that are not finished score 0. You can see the answers, and try again after a day.';
$string['continue'] = 'Continue';
$string['corrected'] = 'Some letters were not right, so they have been removed. This counts as one hint for each of those words. You are nearly there. Keep going!';
$string['crosswordcount'] = 'Crosswords';
$string['deletecrossword'] = 'Delete crossword';
$string['discard'] = 'Discard';
$string['down'] = 'Down';
$string['erase'] = 'Erase a letter';
$string['finish'] = 'Finish now';
$string['finishyes'] = 'Finish';
$string['hint'] = 'Show a letter (this word will then score {$a}%)';
$string['hintpractice'] = 'Show a letter (this word is for practice, so it is not scored)';
$string['hintsused'] = 'Hints: {$a}';
$string['keep'] = 'Keep';
$string['keepall'] = 'Keep all';
$string['letters'] = 'Letters';
$string['letterssofar'] = 'Letters so far: {$a}';
$string['levels'] = 'Crossword: levels of sample sentences';
$string['levels_help'] = 'The levels of the sample sentences that are used as clues.';
$string['made'] = 'New crosswords: {$a}';
$string['make'] = 'Make crosswords';
$string['makecrosswords'] = 'Make crosswords';
$string['making'] = 'Making crossword {$a->number} of {$a->total}...';
$string['materiallevel'] = 'Crossword: level of definitions to make';
$string['materialprompt'] = 'Crossword: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Crossword: AI for making entries';
$string['newcrosswords'] = 'New crosswords';
$string['newcrosswordshelp'] = 'These are not saved yet. Keep the ones that you like.';
$string['nocrosswords'] = 'There are no crosswords yet.';
$string['notavailable'] = 'You cannot do this crossword now.';
$string['opensagain'] = 'You can try this again after {$a}.';
$string['pluginname'] = 'Crossword';
$string['pluginname_help'] = 'Students do a crossword made from the words of the activity. Teachers make the crosswords first, and can look at each one before students use it.';
$string['practice'] = 'For practice: not scored';
$string['privacy:metadata'] = 'The crossword game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['problemnoclues'] = 'Crosswords with words that no longer have an approved definition or translation: {$a->count}. Students cannot start them. <a href="{$a->url}">Look at the crosswords</a>.';
$string['problemnocrosswords'] = 'There are no crosswords yet. <a href="{$a}">Make some crosswords</a>.';
$string['problemremovedwords'] = 'Crosswords with words that have been removed from the activity: {$a->count}. <a href="{$a->url}">Look at the crosswords</a>.';
$string['remake'] = 'Remake';
$string['removed'] = 'Removed from the activity';
$string['returntoactivity'] = 'Return to the activity';
$string['savedcrosswords'] = 'Crosswords for students';
$string['score'] = 'Score: {$a}%';
$string['seeresult'] = 'See the answers';
$string['start'] = 'Start';
$string['toofewwords'] = 'A crossword needs at least {$a} words.';
$string['tryagain'] = 'Try again';
$string['unusablelong'] = 'Too long';
$string['unusablenoclue'] = 'No approved definition or translation';
$string['unusableshort'] = 'Too short';
$string['unusablespelling'] = 'Not spelled with letters, e.g. written with Chinese characters (kanji)';
$string['unusablewords'] = 'Words that cannot be used';
$string['unusedwords'] = 'Words that are not in a crossword yet: {$a}';
$string['usablewords'] = 'Words that can be used in crosswords: {$a}';
$string['wordcount'] = 'Words in each';
$string['wordscore'] = '{$a}%';
$string['wordsincrossword'] = '{$a} words';
