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
 * English strings for the flashcards game.
 *
 * @package    vocabgame_flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['again'] = 'Not yet';
$string['audio'] = 'Flashcards: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['cardcount'] = 'Flashcards: cards in a round';
$string['cardsleft'] = 'Cards left: {$a}';
$string['errorfrontaudio'] = 'The cards have no audio. Please choose something else for the front, or turn on the audio.';
$string['front'] = 'Front of the cards';
$string['frontaudio'] = 'Audio of the word';
$string['frontdefinition'] = 'Definition';
$string['frontgloss'] = 'Word in the students\' language';
$string['frontsetting'] = 'Flashcards: front of the cards';
$string['frontsetting_help'] = 'What students see, or hear, before they turn a card over. Students can choose something else while they play. If a word has no definition, or no word in the students\' language, its card shows the other one.';
$string['frontword'] = 'Word';
$string['known'] = 'I knew it';
$string['levels'] = 'Flashcards: levels of sample sentences';
$string['levels_help'] = 'The back of each card has one sample sentence at each of these levels, with its translation.';
$string['listenprompt'] = 'Listen. What does it mean?';
$string['materiallevel'] = 'Flashcards: level of definitions to make';
$string['materialprompt'] = 'Flashcards: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Flashcards: AI for making entries';
$string['newround'] = 'Start another round';
$string['pluginname'] = 'Flashcards';
$string['pluginname_help'] = 'Flashcards, to revise the words. Students think of the meaning of a word, turn the card over, and say whether they knew it. Cards that they did not know come back until they do. The first answer for each word is its score.';
$string['privacy:metadata'] = 'The flashcards game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['returntoactivity'] = 'Return to the activity';
$string['roundfinished'] = 'Well done! You have finished this round.';
$string['roundscore'] = 'You knew {$a->known} of {$a->total} words the first time.';
$string['turnover'] = 'Turn over';
$string['wordstorevise'] = 'Words to revise again';
