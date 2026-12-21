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
 * English strings for the glossary game.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'Glossary: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['countedmarks'] = 'Glossary: marks that count';
$string['countedmarks_help'] = 'Students can give each word three marks: "I know this word", "I have studied this word" and "I have copied this word to my notebook". A word passes the Learn stage when it gets one of the marks chosen here, and the glossary completes it only when it has all of them. Other games at the Learn stage, e.g. flashcards, can also complete words.';
$string['filterall'] = 'All words';
$string['filterlevel'] = 'Levels of words';
$string['filtermark'] = 'Show';
$string['filterunmarked'] = 'Words without marks';
$string['labellanguages'] = 'Languages:';
$string['labellevels'] = 'Levels:';
$string['levels'] = 'Glossary: levels of sample sentences';
$string['levels_help'] = 'Each word has sample sentences at these levels, with translations.';
$string['materiallevel'] = 'Glossary: level of definitions to make';
$string['materialprompt'] = 'Glossary: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Glossary: AI for making entries';
$string['mymarks'] = 'My marks';
$string['nowords'] = 'There are no words to show yet.';
$string['pluginname'] = 'Glossary';
$string['pluginname_help'] = 'A glossary of the words, to browse. Each word has a definition and sample sentences at several levels, with translations and audio. Students mark the words that they know, have studied, or have written in their notebooks.';
$string['privacy:metadata'] = 'The glossary game stores no personal data itself. Marks and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['returntoactivity'] = 'Return to the activity';
$string['samplelanguages'] = 'Languages of the sample sentences';
$string['samplelevels'] = 'Levels of the sample sentences';
$string['samplesentences'] = 'Sample sentences';
$string['senses'] = 'Glossary: meanings';
$string['senses_help'] = 'Show only the main meaning of each word, or all the approved meanings in the dictionary.';
$string['sensesall'] = 'All meanings';
$string['sensesmain'] = 'Main meaning only';
$string['wordcount'] = '{$a->shown} of {$a->total} words';
