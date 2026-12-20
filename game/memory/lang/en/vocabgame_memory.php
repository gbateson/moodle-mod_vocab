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
 * English strings for the memory game.
 *
 * @package    vocabgame_memory
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'Memory game: audio';
$string['audio_help'] = 'How the words are spoken.

* AI: audio files are made in the background by an AI speech provider. Until a file is ready, the student\'s browser speaks the word.
* Browser: the student\'s browser speaks the word. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['blanktile'] = 'Blank tile';
$string['blanktilemessage'] = 'This tile doesn\'t match anything.';
$string['cardmatch'] = 'Yellow card {$a}, face down';
$string['cardword'] = 'Blue card {$a}, face down';
$string['errormatchaudio'] = 'This game has no audio. Please choose something else to match the words with, or turn on the audio.';
$string['findpartner'] = 'Now find the card that goes with it.';
$string['instructions'] = 'Find the pairs. Each blue card has a word, and each yellow card has something that goes with one of the words.';
$string['matchantonym'] = 'Antonym';
$string['matchaudio'] = 'Audio';
$string['matchdefinition'] = 'Definition';
$string['matches'] = 'Memory game: match the words with';
$string['matches_help'] = 'What can be on the cards that go with the words. If you choose more than one, students get a mixture, or they can choose one while they play.

If a word does not have what is wanted, e.g. it has no antonym, its card shows something else, such as its translation or definition. The same happens if a card would go with more than one word in the game.';
$string['matchgloss'] = 'Translation';
$string['matchmixed'] = 'A mixture';
$string['matchsynonym'] = 'Synonym';
$string['matchwith'] = 'Match the words with';
$string['materiallevel'] = 'Memory game: level of definitions to make';
$string['materialprompt'] = 'Memory game: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or translations, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. If words are matched with synonyms or antonyms, those are made too, with another prompt. New items are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Memory game: AI for making entries';
$string['newround'] = 'Start another round';
$string['notpair'] = 'These cards are not a pair. Choose another card.';
$string['pair'] = 'That is a pair!';
$string['paircount'] = 'Memory game: pairs in a round';
$string['pairsleft'] = 'Pairs left: {$a}';
$string['pluginname'] = 'Memory';
$string['pluginname_help'] = 'A memory game, to match words with their audio, definitions, synonyms, antonyms or translations. Students turn over two cards at a time, to find the pairs. A word is known if its pair was found with at most one mistake, i.e. choosing the wrong card after the right one had been seen.';
$string['privacy:metadata'] = 'The memory game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['returntoactivity'] = 'Return to the activity';
$string['roundfinished'] = 'Well done! You have found all the pairs.';
$string['roundscore'] = 'You found {$a->total} pairs, {$a->known} of them with at most one mistake.';
$string['start'] = 'Turn over a card.';
$string['wordstorevise'] = 'Words to revise again';
