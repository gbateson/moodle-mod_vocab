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
 * tool/import/lang/en/vocabtool_import.php
 *
 * @package    vocabtool_wordlist
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

$string['addwords'] = 'Add more words or phrases';
$string['addwords_help'] = 'Here you can specify words and phrases that you wish to add to the word list for this Vocabulary activity. The words should be separated by commas or line breaks (i.e. one word per line). Type or paste the words into the box and then press the "Add" button.';
$string['currentlist'] = 'Current word list';
$string['error_newerwordlistfile'] = 'This file was exported from a newer version of the Vocabulary activity, so it cannot be imported here.';
$string['error_nofile'] = 'Please choose a file to import.';
$string['error_notutf8'] = 'This text file cannot be read. Please save it again with the UTF-8 encoding.';
$string['error_notwordlistfile'] = 'This file is not a word list that was exported from a Vocabulary activity.';
$string['exportaudio'] = 'Audio';
$string['exportaudio_help'] = 'If this box is checked, the recordings of the words and sample sentences are included in the file. This makes the file much larger, but the recordings do not have to be made again on the site where the file is imported.';
$string['exportaudiodesc'] = 'Include audio files';
$string['getquestions'] = 'Get questions';
$string['getsamplesentences'] = 'Get sample sentences';
$string['importaudio'] = 'Audio files: {$a}';
$string['importdefinitions'] = 'Definitions: {$a}';
$string['importdrafts'] = 'Items that were approved in the file, but were added as drafts because you do not have permission to approve items: {$a}';
$string['importfound'] = 'Words that were already in this word list: {$a}';
$string['importglosses'] = 'Glosses: {$a}';
$string['importnoitems'] = 'There was nothing new to add to the dictionary.';
$string['importnotallowed'] = 'Nothing was added to the dictionary, because you do not have permission to add items to it.';
$string['importpronunciations'] = 'Pronunciations: {$a}';
$string['importrelated'] = 'Related words: {$a}';
$string['importresult'] = 'Items that were already in the dictionary were not changed. The results of the import are: {$a}';
$string['importsamples'] = 'Sample sentences: {$a}';
$string['importsenses'] = 'Senses: {$a}';
$string['importtranslations'] = 'Translations of sample sentences: {$a}';
$string['masteryrate'] = 'Mastery rate';
$string['noactionsindemo'] = 'The words shown in demonstration mode are made up, so no action was taken. To work with the real words, change this activity to live mode.';
$string['nowordsfound'] = 'This word list does not yet contain any words. Please use the add, select and import buttons below to add words.';
$string['pluginname'] = 'Edit a word list for a Vocabulary activity.';
$string['privacy:metadata'] = 'The vocabtool_wordlist plugin does not store any personal data.';
$string['selectedwordsnotfound'] = 'The selected words were not found in this word list. Perhaps they have already been removed.';
$string['selectwords'] = 'Select random words';
$string['selectwords_help'] = 'Here you can specify how many words you would like to be selected randomly from the database and added to this wordlist. Type the number of words into the box and then press the "Select" button.';
$string['successrate'] = 'Success rate';
$string['usagecount'] = 'Usage count';
$string['withselected'] = 'With selected ...';
$string['wordlist'] = 'Edit word list';
$string['wordsaddedtolist'] = 'The following word(s) were added to this word list: {$a}';
$string['wordsfoundinlist'] = 'The following word(s) already existed in this word list {$a}';
$string['wordsremovedfromlist'] = 'The following words were removed from this word list: {$a}';
