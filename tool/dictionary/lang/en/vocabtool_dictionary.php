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
 * tool/dictionary/lang/en/vocabtool_dictionary.php
 *
 * @package    vocabtool_dictionary
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

$string['adddefinition'] = 'Add a definition';
$string['added'] = 'Added';
$string['addedcounts'] = '{$a->senses} senses, {$a->definitions} definitions, {$a->glosses} glosses, {$a->samples} samples';
$string['addedrelated'] = '{$a} related words';
$string['addgloss'] = 'Add a gloss';
$string['addrelated'] = 'Add a related word';
$string['addsample'] = 'Add a sample sentence';
$string['addsense'] = 'Add a sense';
$string['addtranslation'] = 'Add a translation';
$string['aibridgedisabled'] = 'The AI bridge (tool_aibridge) is turned off, so the dictionary cannot be filled in with AI.';
$string['aipolicylink'] = 'the AI policy';
$string['aipolicynotice'] = 'Before you can fill in the dictionary with AI, please read and accept {$a}.';
$string['aisettings'] = 'AI settings';
$string['approve'] = 'Approve';
$string['approveall'] = 'Approve all drafts';
$string['approveallconfirm'] = 'Approve every draft item in the entries of this activity\'s words? Students will see them. Please check them first. Rejected items stay rejected.';
$string['approvedcount'] = '{$a} items were approved.';
$string['definitions'] = 'Definitions';
$string['dictionary'] = 'Edit dictionary';
$string['dictionary:approve'] = 'Approve items in the site-wide dictionary, and change approved items';
$string['dictionary:edit'] = 'Add items to the site-wide dictionary, and change draft and rejected items';
$string['draftcountn'] = 'Drafts: {$a}';
$string['editdefinition'] = 'Edit definition';
$string['editgloss'] = 'Edit gloss';
$string['editrelated'] = 'Edit related word';
$string['editsample'] = 'Edit sample sentence';
$string['editsense'] = 'Edit sense';
$string['edittranslation'] = 'Edit translation';
$string['entries'] = 'Dictionary entries';
$string['entrysettings'] = 'Dictionary entries';
$string['error_activitynotfound'] = 'The Vocabulary activity (id={$a}) was not found.';
$string['error_itemnotfound'] = 'The dictionary item ({$a}) was not found in the word list of this activity.';
$string['error_nosense'] = 'The word has no senses yet, so it cannot have related words.';
$string['error_promptnotfound'] = 'The dictionary prompt (id={$a}) was not found, or cannot be used.';
$string['error_relatedexists'] = 'This sense already has this related word.';
$string['error_senseexists'] = 'This word already has a sense with this part of speech and meaning.';
$string['error_tryagain'] = 'The AI could not reply now, so the task will try again later: {$a}';
$string['error_wordnotfound'] = 'The word (id={$a}) was not found.';
$string['fillin'] = 'Fill in the dictionary';
$string['fillingin'] = 'Filling in the dictionary for "{$a}"';
$string['filltask'] = 'Fill in the dictionary with AI';
$string['glosses'] = 'Glosses';
$string['hideall'] = 'Hide all';
$string['inprogress'] = 'In progress';
$string['itemdefinition'] = 'Definition';
$string['itemgloss'] = 'Gloss';
$string['itemrelated'] = 'Related word';
$string['itemsample'] = 'Sample sentence';
$string['itemsaved'] = 'The dictionary entry has been saved.';
$string['itemtranslation'] = 'Translation';
$string['lemmais'] = 'Dictionary form: {$a}';
$string['level'] = 'Level';
$string['level_help'] = 'The level of the definitions and sample sentences. The AI uses only words and grammar of this level, and estimates the level of each sense.';
$string['meaning'] = 'Meaning';
$string['meaning_help'] = 'A short label that tells this sense apart from the other senses of the word, e.g. "a round fruit". It is in the language of the word.';
$string['messages'] = 'Messages';
$string['noentry'] = 'This word has no dictionary entry yet.';
$string['nopromptsfound'] = 'No dictionary prompts were found. Please check the <a href="{$a}">AI bridge\'s library</a>.';
$string['nowordsfound'] = 'There are no words in this activity\'s word list yet.';
$string['nowordsselected'] = 'Please choose at least one word.';
$string['partofspeech'] = 'Part of speech';
$string['pluginname'] = 'Edit dictionary data used by Vocabulary activities';
$string['privacy:metadata:log'] = 'The tasks that teachers set up to fill in the dictionary with AI.';
$string['privacy:metadata:log:error'] = 'Any error in the task.';
$string['privacy:metadata:log:prompt'] = 'The prompt that was sent to the AI.';
$string['privacy:metadata:log:results'] = 'The reply from the AI.';
$string['privacy:metadata:log:timecreated'] = 'When the task was set up.';
$string['privacy:metadata:log:userid'] = 'The teacher who set up the task, as whom the AI is used.';
$string['privacy:metadata:log:wordid'] = 'The word whose dictionary entry is filled in.';
$string['prompt'] = 'Prompt';
$string['prompt_help'] = 'The prompt in the AI prompt library that is used. Prompts for entries make senses, with their definitions, glosses and sample sentences. Prompts for related words add synonyms, antonyms, collocations and the word family to the main sense of words that already have an entry.';
$string['reject'] = 'Reject';
$string['relatedwords'] = 'Related words';
$string['relation'] = 'Relation';
$string['relationantonym'] = 'Antonym';
$string['relationcollocation'] = 'Collocation';
$string['relationfamily'] = 'Word family';
$string['relationsynonym'] = 'Synonym';
$string['restore'] = 'Restore as draft';
$string['samplecount'] = 'Sample sentences for each sense';
$string['samples'] = 'Sample sentences';
$string['selectedwords'] = 'Words';
$string['selectedwords_help'] = 'The words to fill in. Words that have no senses in the dictionary yet are ticked. The dictionary is shared by the whole site, so a word may already have senses from another activity.';
$string['sensecount'] = 'Most senses';
$string['sensecount_help'] = 'The most senses (meanings) to ask for. The AI gives only the common senses, so many words get fewer.';
$string['sensecountn'] = 'Senses: {$a}';
$string['showall'] = 'Show all';
$string['skipexisting'] = 'Skip words that were filled in before';
$string['skipexisting_help'] = 'If this is ticked, a word that already has senses in the dictionary (or, with a prompt for related words, whose main sense already has related words) is not sent to the AI again. Untick it to add more items, e.g. at another level.';
$string['status'] = 'Status';
$string['statuscompleted'] = 'Completed';
$string['statusdelayed'] = 'Will try again';
$string['statusfailed'] = 'Failed';
$string['statusfetching'] = 'Waiting for the AI';
$string['statusnotset'] = 'Not set';
$string['statusqueued'] = 'Queued';
$string['statussaving'] = 'Saving';
$string['statusskipped'] = 'Skipped (already filled in)';
$string['tasks'] = 'Tasks';
$string['tasksqueued'] = '{$a} task(s) were queued. They run in the background, and their progress is shown below.';
$string['textassistant'] = 'AI provider';
$string['word'] = 'Word';
$string['wordform'] = 'Word form';
$string['wordform_help'] = 'The form of the word that is used in the sentence, e.g. "apples" or "ran", exactly as it is written there.';
$string['wordlist'] = 'Word list';
$string['wordpending'] = '{$a} (in progress)';
$string['wordsenses'] = '{$a->word} ({$a->count} senses)';
