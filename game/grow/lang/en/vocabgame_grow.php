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
 * English strings for the "Grow a Word" game.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'Grow a Word: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['clueaudio'] = 'Audio';
$string['cluedefinition'] = 'Definition';
$string['cluegloss'] = 'Translation';
$string['clues'] = 'Grow a Word: clues';
$string['clues_help'] = 'The clues that students can get for each word, in this order: definition, sample sentence with a gap, word in the students\' language, audio. No clues are shown at first. Each clue uses one of the six drops of water. The word itself is hidden in the definition.

With the audio, students only have to spell the word. If a word has none of these clues, or only audio, its definition or its translation is used too.';
$string['cluesentence'] = 'Sentence';
$string['dropsleft'] = 'Drops of water left: {$a}';
$string['errorclueaudio'] = 'The game has no audio. Please choose another clue, or turn on the audio.';
$string['getclue'] = 'Get a clue (uses 1 drop of water)';
$string['letters'] = 'Letters';
$string['levels'] = 'Grow a Word: levels of sample sentences';
$string['levels_help'] = 'The levels of the sample sentences that are used as clues, and shown with the meaning of each word.';
$string['materiallevel'] = 'Grow a Word: level of definitions to make';
$string['materialprompt'] = 'Grow a Word: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Grow a Word: AI for making entries';
$string['newround'] = 'Start another round';
$string['pluginname'] = 'Grow a Word';
$string['pluginname_help'] = 'Students guess the words, one letter at a time, to help a seedling grow into a tree. Each right letter makes it grow. Each wrong letter, and each clue, uses one of six drops of water. If the water runs out, the word comes back later. Words written with Chinese characters (kanji) cannot be used.';
$string['privacy:metadata'] = 'The "Grow a Word" game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['returntoactivity'] = 'Return to the activity';
$string['roundfinished'] = 'You have finished this round.';
$string['roundscore'] = 'You found {$a->found} of {$a->total} words.';
$string['seedlinggrown'] = 'The seedling has grown into a tree!';
$string['seedlingwaiting'] = 'The water has run out, but rain is on the way. You can try this word again later.';
$string['wordcount'] = 'Grow a Word: words in a round';
$string['wordsleft'] = 'Words left: {$a}';
$string['wordstatus'] = '{$a->word}. Drops of water left: {$a->drops}';
$string['wordstorevise'] = 'Words to revise again';
