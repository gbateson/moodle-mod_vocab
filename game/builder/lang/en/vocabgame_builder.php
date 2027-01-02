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
 * English strings for the "Word Builder" game.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'Word Builder: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['check'] = 'Check';
$string['clear'] = 'Start again';
$string['clue'] = 'Word Builder: clue';
$string['clue_help'] = 'What tells students what to build:

* Meaning: for a word, its meaning in the students\' language and its definition. For a sentence, its translation.
* Audio: students hear the word or sentence, and build what they hear. They can also show the meaning.
* Meaning and audio: both of these.';
$string['clueaudio'] = 'Audio';
$string['clueboth'] = 'Meaning and audio';
$string['cluetext'] = 'Meaning';
$string['levels'] = 'Word Builder: levels of sample sentences';
$string['levels_help'] = 'The levels of the sentences that students build at the produce stage. Students need to know what a sentence means, so sentences without a translation are only used if the clue has audio.';
$string['materiallevel'] = 'Word Builder: level of definitions to make';
$string['materialprompt'] = 'Word Builder: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Word Builder: AI for making entries';
$string['newround'] = 'Start another round';
$string['noneright'] = 'Not yet. None of these are in the right place. Try again!';
$string['pluginname'] = 'Word Builder';
$string['pluginname_help'] = 'Students put jumbled tiles in order. At the recall stage, they build a word from its letters. At the produce stage, they build a sentence from its words. They see the meaning, or hear the word or sentence. After the first try, the tiles that are in the right place stay there, and they can try once more.

Students can click the tiles, or use the keyboard: the first letter of a tile puts it in the next empty place, and the Backspace key takes the last one out. If this was the wrong word, the same letter then gives the next word that starts with it.

Words need 3 to 20 letters, and sentences need 4 to 10 words. Words with Chinese characters, and sentences that are written without spaces, cannot be used.';
$string['privacy:metadata'] = 'The "Word Builder" game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['problemsentences'] = 'These words have no approved sample sentence of {$a->min} to {$a->max} words that contains the word, at the chosen levels, so students cannot practise them: {$a->words}';
$string['problemtranslations'] = 'These words have no approved sample sentence of {$a->min} to {$a->max} words that contains the word, with a translation, at the chosen levels, so students cannot practise them: {$a->words}';
$string['problemwords'] = 'These words do not have {$a->min} to {$a->max} letters, or have characters that are not letters of an alphabet, so students cannot build them: {$a->words}';
$string['returntoactivity'] = 'Return to the activity';
$string['right'] = 'Well done!';
$string['roundfinished'] = 'You have finished this round.';
$string['sentencescore'] = 'You built {$a->right} of {$a->total} sentences.';
$string['sentencesleft'] = 'Sentences left: {$a}';
$string['showanswer'] = 'Show the answer';
$string['showmeaning'] = 'Show the meaning';
$string['someright'] = 'Nearly! The green ones are in the right place. Try again!';
$string['tiles'] = 'Tiles';
$string['wordcount'] = 'Word Builder: words in a round';
$string['wordscore'] = 'You built {$a->right} of {$a->total} words.';
$string['wordsleft'] = 'Words left: {$a}';
$string['wordstorevise'] = 'Words to revise again';
$string['wrong'] = 'This is the answer:';
$string['youranswer'] = 'Your answer';
