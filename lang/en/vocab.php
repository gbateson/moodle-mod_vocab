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
 * lang/en/vocab.php: English strings for mod_vocab.
 *
 * @package    mod_vocab
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

$string['activityclose'] = 'Activity closes';
$string['activityclose_help'] = 'Students can to access this activity up until the date and time specified here. After this date and time, the activity will be closed.';
$string['activityclosedon'] = 'This activity closed on {$a}.';
$string['activityname'] = 'Activity Name';
$string['activityname_help'] = 'This is the name of the Vocabulary activity. The name is displayed on the course page, and within the activity itself.';
$string['activityopen'] = 'Activity opens';
$string['activityopen_help'] = 'Students can access this activity starting from this date and time. Before this date and time, the activity will be closed.';
$string['activityopenon'] = 'This activity opens on {$a}.';
$string['addgame'] = 'Add a game';
$string['addgameatstage'] = 'Add a game: {$a}';
$string['addinggame'] = 'Adding a {$a} game';
$string['addnewkey'] = 'Add a new key';
$string['ai_generated'] = 'AI';
$string['aibridgeautomatic'] = 'Automatic';
$string['aibridgepromptformat'] = 'The prompt\'s own format';
$string['aibridgetuningnotstarted'] = 'This training file was moved here from the Vocabulary activity. It had not been used to tune a model, so no fine-tuning job was started. To start one, download the file and add it again on this page.';
$string['ais'] = 'AI assistants';
$string['anyattempts'] = 'Any attempts';
$string['anywordscores'] = 'Any word scores';
$string['attemptcount'] = 'Minimum attempt count';
$string['attemptcount_help'] = 'The number of successful attempts required to demonstrate mastery of a word.';
$string['attemptdelay'] = 'Minimum delay between attempts';
$string['attemptdelay_help'] = 'The minimum delay between attempts. This setting can be used to prevent students from cramming their vocabulary study into a short period of time.';
$string['attemptdeleted'] = 'The attempt was deleted.';
$string['attemptduration'] = 'Maximum total duration of attempts';
$string['attemptduration_help'] = 'The maximum total duration for attempts which satisfy the score and count conditions.';
$string['attemptscore'] = 'Minimum attempt score';
$string['attemptscore_help'] = 'The minimum score required for an attempt to qualify as a successful attempt at a word.';
$string['attemptsdeleted'] = 'Attempts deleted: {$a}';
$string['attempttype'] = 'Attempt type';
$string['attempttype_help'] = 'The type of attempts to be considered by the attempt count condition.

**Any attempts**
Any attempts will be considered.

**Most recent attempts**
Only the most recent attempts will be considered.

**Consecutive attempts**
Any block of consecutive attempts will be considered.';
$string['audioassistant'] = 'AI audio assistant';
$string['audioassistant_help'] = 'Select an AI audio assistant to generate audio embedded in questions.';
$string['changegrade'] = 'Change in the gradebook';
$string['changescores'] = 'Change scores';
$string['changescoresnote'] = 'Give each word a score from 0 to 100. The student\'s progress and grade are worked out again. The original scores are kept, with your name and the time.';
$string['choosegame'] = 'Choose a game to add';
$string['clicktoaddaudio'] = 'Click here to add an AI audio assistant.';
$string['clicktoaddimage'] = 'Click here to add an AI image assistant.';
$string['clicktocontinue'] = 'Click here to continue';
$string['completed'] = 'Completed';
$string['confirmdeletegame'] = 'Delete the game "{$a}" from this activity?';
$string['confirmhidegame'] = 'The game "{$a->title}" has been played {$a->count} times, so it will be hidden, not deleted. Students\' scores are kept, and you can show the game again later.';
$string['consecutiveattempts'] = 'Consecutive attempts';
$string['convertto'] = 'Convert to';
$string['coursename'] = 'Course name';
$string['customname'] = 'Custom name';
$string['customtags'] = 'Custom tags';
$string['dategamesclose'] = 'Games close:';
$string['dategamesclosed'] = 'Games closed:';
$string['dategamesopen'] = 'Games open:';
$string['dategamesopened'] = 'Games opened:';
$string['defaultregion'] = 'Default page region';
$string['deleteallpreviews'] = 'Delete all previews';
$string['deleteattempt'] = 'Delete attempt';
$string['deleteattemptconfirm'] = 'Delete this attempt by {$a}, with its scores and answers? The student\'s progress and grade will be worked out again. This cannot be undone.';
$string['deleteattemptsconfirm'] = 'Delete these attempts by {$a->name}, with their scores and answers? Number of attempts: {$a->count}. The student\'s progress and grade will be worked out again. This cannot be undone.';
$string['deletegame'] = 'Delete game';
$string['deletemypreviews'] = 'Delete my previews';
$string['deletepreviewsconfirm'] = 'Delete all the game attempts of these teachers, and their progress with the words? They will start again from the beginning. Students\' results are not changed. This cannot be undone.';
$string['deleteselectedattempts'] = 'Delete selected attempts';
$string['demonstrationmode'] = 'Demonstration mode';
$string['dictionaryreplybadlevel'] = 'The level "{$a}" is not known, so it was left out.';
$string['dictionaryreplybadpos'] = 'The part of speech "{$a}" is not known, so it was left out.';
$string['dictionaryreplybadrelation'] = 'A related word was left out, as its relation or word is missing or not known: {$a}';
$string['dictionaryreplyempty'] = 'The AI\'s reply was empty.';
$string['dictionaryreplyemptysense'] = 'Sense {$a} had no meaning, definition or gloss, so it was left out.';
$string['dictionaryreplyformnotfound'] = 'The word "{$a->form}" is not in the sample sentence "{$a->sentence}", so the word was left out.';
$string['dictionaryreplynodefinition'] = 'The AI\'s reply had no definition or gloss.';
$string['dictionaryreplynorelated'] = 'The AI\'s reply had no related words.';
$string['dictionaryreplynosamples'] = 'The AI\'s reply had no sample sentences.';
$string['dictionaryreplynosenses'] = 'The AI\'s reply had no senses.';
$string['dictionaryreplynotjson'] = 'The AI\'s reply was not in JSON format: {$a}';
$string['dictionaryreplysamesense'] = 'Sense {$a} was the same as an earlier sense, so it was left out.';
$string['dictionaryreplyshortened'] = 'A "{$a}" value was shortened to fit in 255 characters.';
$string['dictionarysource_ai'] = 'AI';
$string['dictionarysource_import'] = 'Imported';
$string['dictionarysource_other'] = 'Other';
$string['dictionarysource_teacher'] = 'Teacher';
$string['dictionarystatus_approved'] = 'Approved';
$string['dictionarystatus_draft'] = 'Draft';
$string['dictionarystatus_rejected'] = 'Rejected';
$string['dragtodeletegame'] = 'Drag a game here to remove it from this activity';
$string['editgame'] = 'Edit game';
$string['editinggame'] = 'Editing a {$a} game';
$string['errorclosebeforeopen'] = 'This must be later than the date and time of opening.';
$string['errorcompletecount'] = 'The number of successes to complete a word cannot be less than the number to pass it.';
$string['errorgamenotavailable'] = 'This game is not available.';
$string['errorgamesneveropen'] = 'With these dates, students could never play the games, because the games are only open while the activity is open too.';
$string['errornoscores'] = 'This attempt has no scores to change.';
$string['errornostages'] = 'Choose at least one stage.';
$string['errornostagesforgame'] = 'The {$a} game cannot be used at any of the stages that are enabled in this activity. Enable more stages in the activity\'s settings.';
$string['errorunknowngame'] = 'Unknown game: {$a}';
$string['eventattempt_deleted'] = 'Attempt deleted';
$string['eventreportviewed'] = 'Report viewed';
$string['eventscores_changed'] = 'Scores changed';
$string['eventword_completion_changed'] = 'Word completion changed by a teacher';
$string['expandforeveryone'] = 'Always expand (default)';
$string['expandfornoone'] = 'Always collapse';
$string['expandforstudents'] = 'Expand for students';
$string['expandforteachers'] = 'Expand for teachers';
$string['expandingdelay'] = 'Expanding delay (i.e. spaced repetition)';
$string['expandnavigation'] = 'Expand navigation';
$string['expandnavigation_help'] = 'You can use this setting to specify for whom the global navigation menu should be expanded.';
$string['export'] = 'Export';
$string['exportcompleted'] = 'Export is complete';
$string['exportfile'] = 'Export file name';
$string['exportfile_help'] = 'Here you can export this word list to a file. You can define a file name yourself, or use the default name. The exported file can be kept as a backup, or imported into another Vocabulary activity.';
$string['filename'] = 'File name';
$string['findmissingfiles'] = 'Find missing files';
$string['fixeddelay'] = 'Fixed delay';
$string['gameclosed'] = 'Closed';
$string['gamecompleted'] = 'All words completed';
$string['gamedeleted'] = 'The game was deleted.';
$string['gamehidden'] = 'The game is now hidden from students.';
$string['gamehiddennotdeleted'] = 'The game has been played, so it was hidden, not deleted. Students\' scores are kept.';
$string['gamelocked'] = 'Pass words at the earlier stages first';
$string['gamenotopen'] = 'Not open yet';
$string['gamenotready'] = 'Not ready yet';
$string['gamenowords'] = 'No words yet';
$string['gameproblem'] = 'Needs attention';
$string['gameproblemsubject'] = '{$a->activity}: the game "{$a->game}" needs attention';
$string['gameresume'] = 'Continue';
$string['games'] = 'Games';
$string['games_help'] = 'The games that students can play in this activity, and the stages at which they are offered. Students choose which game to play at each stage.';
$string['gamesaddaftersaving'] = 'After you save this activity, you can add games to it on the activity page.';
$string['gamesaved'] = 'The game was saved.';
$string['gamesclose'] = 'Games playable until';
$string['gamesclose_help'] = 'Students can play the games until this date and time. After that, they cannot play them, but they can still see their results. A game that is already on the screen can be finished in the next 10 minutes. Teachers can always play the games.';
$string['gamesclosedon'] = 'The games closed on {$a}.';
$string['gameshown'] = 'The game is now shown to students.';
$string['gamesmanagedonpage'] = 'Games are added and arranged on the activity page.';
$string['gamesopen'] = 'Games playable from';
$string['gamesopen_help'] = 'Students can play the games from this date and time. Before that, they see the activity and its word list, and when the games will open. Teachers can always play the games.';
$string['gamesopenforteachers'] = 'Only teachers can play them now.';
$string['gamesopenon'] = 'The games open on {$a}.';
$string['gamesopenuntil'] = 'You can play the games until {$a}.';
$string['gamestage'] = 'Stage';
$string['gamestage_help'] = 'The stage of learning at which students play this game. Only the stages that are enabled in this activity, and that this game supports, can be chosen.';
$string['gametitle'] = 'Title';
$string['gametitle_help'] = 'The title of the game on the activity page. Leave it empty to use the suggested title, which is the name of the game and its stage, e.g. "Quiz (Recognize)".';
$string['gamewaiting'] = 'Your answers are waiting to be marked';
$string['generateas'] = 'Generate as';
$string['glosslang'] = 'Students\' language';
$string['glosslang_help'] = 'The students\' own language. The AI writes glosses (short translations) of the words, and translations of the sample sentences, in this language.';
$string['gradecount'] = 'Minimum word count';
$string['gradecount_help'] = 'The number of words that students are required to master in order to complete this activity. If empty, or "0", or greater than the number of items in the word list, then *all* words must be mastered.';
$string['gradedesc'] = 'The grade is set as the percentage of words that have been mastered, according to the "Mastery conditions" defined below.';
$string['grademax'] = 'Maximum grade';
$string['grademax_help'] = 'This setting specifies the maximum grade for this activity. If set to 0, this activity does not appear in the grades pages.';
$string['gradepartial'] = 'Include partially completed words';
$string['gradepartial_help'] = 'Choose whether or not the activity grade should include scores for partially completed words. A partially completed word is one that has been studied but not yet fully mastered according to the "Mastery conditions" defined below.';
$string['gradetype'] = 'Word score type';
$string['gradetype_help'] = 'The type of word scores to be considered when calculating the activity grade.

**Highest word scores**
The scores of all attempted words will be examined and the highest will be used to calculate the activity grade.

**Lowest word scores**
The scores of all attempted words will be examined and the lowest will be used to calculate the activity grade.

**Latest word scores**
Only scores for the most recently completed words will be considered.

**Earliest word scores**
Only scores for the earliest completed words will be considered.';
$string['guestsnotallowed'] = 'Guests are not allowed to access this Vocabulary activity. Please login and try again.';
$string['hidegame'] = 'Hide game';
$string['highestwordscores'] = 'Highest word scores';
$string['imageassistant'] = 'AI image assistant';
$string['imageassistant_help'] = 'Select an AI image assistant to generate images embedded in questions.';
$string['import'] = 'Import';
$string['importcompleted'] = 'Import is complete';
$string['importfile'] = 'Import file';
$string['importfile_help'] = 'Here you can import a word list from a file. You can create your own text file with one word or phrase per line, or you can use a file that has been exported from another Vocabulary activity.';
$string['inprogress'] = 'In progress';
$string['invalidscore'] = 'Enter a number from 0 to 100.';
$string['key'] = 'Key';
$string['keysownedbyme'] = 'Keys owned by me';
$string['keysownedbyothers'] = 'Keys owned by other users';
$string['keysownedbyotherusers'] = 'Keys owned by other users';
$string['langmenu'] = 'Language menu';
$string['layoutbase'] = 'Base layout';
$string['layoutembedded'] = 'Embedded layout';
$string['layoutlogin'] = 'Login layout';
$string['layoutmaintenance'] = 'Maintenance layout';
$string['layoutpopup'] = 'Popup layout';
$string['layoutsecure'] = 'Secure layout';
$string['layoutstandard'] = 'Standard layout';
$string['listen'] = 'Listen';
$string['livemode'] = 'Live mode';
$string['lowestwordscores'] = 'Lowest word scores';
$string['makeaudiotask'] = 'Make the audio of words and sample sentences';
$string['makematerials'] = 'Make the missing materials';
$string['managequestioncategories'] = 'Click here to manage question categories';
$string['markcompleted'] = 'Mark as completed';
$string['markcompletedword'] = 'Mark "{$a}" as completed';
$string['masteryconditions'] = 'Mastery conditions';
$string['materials'] = 'Study materials';
$string['materials_help'] = 'The materials that each game needs for the words, e.g. questions for the quiz. Games are only given words that have the materials they need. Missing materials can be made in the background, with AI; the background tasks run when Moodle\'s cron runs.';
$string['materialscannotmake'] = 'This game cannot make its own materials.';
$string['materialsmissing'] = '{$a} missing';
$string['materialsnotqueued'] = 'The materials could not be made. Please check the AI bridge, and the AI policy.';
$string['materialspending'] = '{$a} being made';
$string['materialsqueued'] = 'Materials for {$a} words are being made in the background. They will be ready after Moodle\'s cron has run.';
$string['materialsqueuedone'] = 'Materials for 1 word are being made in the background. They will be ready after Moodle\'s cron has run.';
$string['materialsready'] = '{$a->ready} of {$a->total} words have materials';
$string['medianotcreated'] = 'Oops, media could not be created by {$a->subplugin}. [filearea={$a->filearea}, itemid={$a->itemid}]';
$string['mediatype'] = 'Media type';
$string['messageprovider:gameproblem'] = 'Problems with games in Vocabulary activities, e.g. a deleted question category';
$string['missingfilescourseid'] = 'Please give the id of a course, e.g. missingfiles.php?courseid=4';
$string['mobilebadkey'] = 'This page can only be opened from the Moodle app. Please go back, and open the game again.';
$string['mobilefailed'] = 'The game could not be opened. Please check your connection to the internet, and try again.';
$string['mobileheading'] = 'The Moodle app';
$string['mobileloading'] = 'Loading...';
$string['mobilenotavailable'] = 'This activity is not available now.';
$string['mobilenotsupported'] = 'The Vocabulary activity does not work in the Moodle app on this site, because "Enable web services" and "Enable web services for mobile devices" are not both on. The app offers to open it in the browser instead.';
$string['mobileopenactivity'] = 'Open this activity in the browser';
$string['mobileopensinbrowser'] = 'Opens in the browser';
$string['mobilesupported'] = 'The Vocabulary activity works in the Moodle app on this site. Games that do not work in the app yet open in the browser.';
$string['modulename'] = 'Vocabulary activity';
$string['modulename_help'] = 'The Vocab module assists students in learning vocabulary through spaced repetition.

A single Vocabulary activity contains a list of vocabulary for student to focus on. The teacher can supply a list of target words, or can allow the software choose words for each student depending on their level.

Students familiarize themselves with the target vocabulary through a variety of game-like activities. Unknown vocabulary is recycled frequently, while known vocabulary is recycled at greater and greater intervals.';
$string['modulename_link'] = 'mod/vocab/view';
$string['modulenameplural'] = 'Vocabulary activities';
$string['newestwordscores'] = 'Latest word scores';
$string['noactivityheader'] = 'No activity header ';
$string['noattemptsselected'] = 'No attempts were selected.';
$string['nocompletion'] = 'No completion information';
$string['nocoursefooter'] = 'No course footer';
$string['nodescription'] = 'No description';
$string['nofooter'] = 'No footer';
$string['nogamesatstage'] = 'No games yet';
$string['nogamesforyou'] = 'There are no games to play yet.';
$string['nogamesinstalled'] = 'No games are installed.';
$string['nogamesyet'] = 'This activity has no games yet. Use the + button of a stage to add one.';
$string['nomissingfiles'] = 'No missing files were found.';
$string['nonavbar'] = 'No navigation bar';
$string['nostagesyet'] = 'This activity has no stages of learning yet. Choose them in the activity\'s settings, then add games here.';
$string['notasks'] = 'There are currently no adhoc tasks awaiting execution.';
$string['notitle'] = 'No title';
$string['notstarted'] = 'Not started';
$string['nowordsforyou'] = 'Sorry, this vocabulary activity does not yet contain any words for you to study. Please try again later.';
$string['nowordsfound'] = 'This vocabulary activity does not yet contain any words. Please use the tools menu to import or define a word list.';
$string['oldestwordscores'] = 'Earliest word scores';
$string['operationmode'] = 'Operation mode';
$string['operationmode_help'] = 'In "Live mode", this activity displays real word lists and student data. In "demonstration mode", it displays sample wordlists and student results, in order to give an impression of how real data would be represented.';
$string['otherkeysownedbyme'] = 'Other keys owned by me';
$string['pagelayout'] = 'Page layout';
$string['pagelayout_help'] = 'You can use this setting to specify the layout used in the main view page for this Vocabulary activity.';
$string['pagelayouts'] = 'Page layouts';
$string['parentcategory'] = 'Parent category';
$string['parentcategory_help'] = 'Select the question category in which you wish to add the new questions.';
$string['pluginadministration'] = 'Vocab administration';
$string['pluginname'] = 'Vocab';
$string['pos_adj'] = 'adjective';
$string['pos_adp'] = 'adposition';
$string['pos_adv'] = 'adverb';
$string['pos_aux'] = 'auxiliary verb';
$string['pos_cconj'] = 'coordinating conjunction';
$string['pos_det'] = 'determiner';
$string['pos_intj'] = 'interjection';
$string['pos_noun'] = 'noun';
$string['pos_num'] = 'numeral';
$string['pos_part'] = 'particle';
$string['pos_phrase'] = 'phrase';
$string['pos_pron'] = 'pronoun';
$string['pos_propn'] = 'proper noun';
$string['pos_sconj'] = 'subordinating conjunction';
$string['pos_verb'] = 'verb';
$string['previewsdeleted'] = 'The previews were deleted.';
$string['privacy:attempt'] = 'Attempt {$a}';
$string['privacy:metadata:core_question'] = 'Games that use questions, e.g. the quiz, store the students\' answers with the question engine.';
$string['privacy:metadata:core_userkey'] = 'When a student opens a game in the Moodle app, a key that can be used once, within a few minutes, identifies the student.';
$string['privacy:metadata:vocab_game_attempts'] = 'Students\' attempts at the games in Vocabulary activities.';
$string['privacy:metadata:vocab_game_attempts:data'] = 'What the student did in the game, e.g. their answers, or the messages that they wrote in a conversation with an AI.';
$string['privacy:metadata:vocab_game_attempts:score'] = 'The score for the attempt, from 0 to 100.';
$string['privacy:metadata:vocab_game_attempts:stage'] = 'The stage of learning at which the game was played.';
$string['privacy:metadata:vocab_game_attempts:status'] = 'Whether the attempt is finished.';
$string['privacy:metadata:vocab_game_attempts:timecompleted'] = 'When the attempt was finished.';
$string['privacy:metadata:vocab_game_attempts:timestarted'] = 'When the attempt was started.';
$string['privacy:metadata:vocab_game_attempts:userid'] = 'The student who made the attempt.';
$string['privacy:metadata:vocab_score_changes'] = 'The changes that teachers made to the scores of words.';
$string['privacy:metadata:vocab_score_changes:newscore'] = 'The score after the change.';
$string['privacy:metadata:vocab_score_changes:oldscore'] = 'The score before the change.';
$string['privacy:metadata:vocab_score_changes:timecreated'] = 'When the score was changed.';
$string['privacy:metadata:vocab_score_changes:userid'] = 'The teacher who changed the score.';
$string['privacy:metadata:vocab_word_attempts'] = 'The score for each word in a student\'s attempt at a game.';
$string['privacy:metadata:vocab_word_attempts:score'] = 'The score for the word, from 0 to 100.';
$string['privacy:metadata:vocab_word_attempts:timecreated'] = 'When the word was scored.';
$string['privacy:metadata:vocab_word_marks'] = 'The marks that students give their words.';
$string['privacy:metadata:vocab_word_marks:mark'] = 'The mark: the student knows the word, has studied it, or has written it in their notebook.';
$string['privacy:metadata:vocab_word_marks:marked'] = 'Whether the word has the mark, or the mark was removed.';
$string['privacy:metadata:vocab_word_marks:timemodified'] = 'When the mark was last changed.';
$string['privacy:metadata:vocab_word_marks:userid'] = 'The student.';
$string['privacy:metadata:vocab_word_stages'] = 'Each student\'s progress with each word at each stage of learning.';
$string['privacy:metadata:vocab_word_stages:interactions'] = 'How many times the word has been scored at this stage.';
$string['privacy:metadata:vocab_word_stages:overriderid'] = 'The teacher who marked the word as completed, if any.';
$string['privacy:metadata:vocab_word_stages:stage'] = 'The stage of learning.';
$string['privacy:metadata:vocab_word_stages:successes'] = 'How many successes count towards passing and completing the word at this stage.';
$string['privacy:metadata:vocab_word_stages:timecompleted'] = 'When the word was completed at this stage.';
$string['privacy:metadata:vocab_word_stages:timeoverridden'] = 'When a teacher marked the word as completed, if they did.';
$string['privacy:metadata:vocab_word_stages:timepassed'] = 'When the word was passed at this stage.';
$string['privacy:metadata:vocab_word_stages:userid'] = 'The student.';
$string['privacy:metadata:vocab_word_states'] = 'Each student\'s overall state with each word.';
$string['privacy:metadata:vocab_word_states:state'] = 'Whether the word is not started, in progress or completed.';
$string['privacy:metadata:vocab_word_states:userid'] = 'The student.';
$string['prompthead'] = 'Prompt name (head)';
$string['prompttail'] = 'Prompt name (tail)';
$string['qformat'] = 'AI output format';
$string['qformat_help'] = 'Choose a format for the AI output that will it to be imported into the question bank.';
$string['questioncount'] = 'Question count';
$string['questioncount_help'] = 'The number of new questions to generate at each level.';
$string['questionreview'] = 'Question review';
$string['questionreview_help'] = 'If this setting is enabled, the AI results will not be imported into the question bank until they have been reviewed by the teacher.';
$string['questiontags'] = 'Question tags';
$string['questiontags_help'] = 'If required, you can specify one or more custom tags. When adding more than one tag, use a comma to separate tags.';
$string['questiontype'] = 'Question type';
$string['questiontype_help'] = 'The type of questions that are to be generated by the AI.';
$string['recentattempts'] = 'Most recent attempts';
$string['regions'] = 'Page regions';
$string['reportallgames'] = 'All games';
$string['reportattempt'] = '{$a->game}, {$a->time}';
$string['reportattempts'] = 'Game attempts';
$string['reportchangedby'] = '{$a->old} to {$a->new} by {$a->name}, {$a->time}';
$string['reportchangedfrom'] = 'Was {$a->old}. Changed by a teacher, {$a->time}';
$string['reportchanges'] = 'Changes';
$string['reportcompletedby'] = 'Marked as completed by {$a->name}, {$a->time}';
$string['reportcompletedbyteacher'] = 'Marked as completed by a teacher, {$a->time}';
$string['reportduration'] = 'Time taken';
$string['reportfinished'] = 'Finished';
$string['reportgame'] = 'Game';
$string['reportgrade'] = 'Grade';
$string['reportgradeoverridden'] = 'Changed in the gradebook to {$a}';
$string['reportlastactivity'] = 'Last activity';
$string['reportlegend'] = 'The marks show each word\'s progress at each stage: empty (not passed yet), half (passed) or full (completed). The numbers are the successes so far, and the successes needed to complete the word.';
$string['reportmark_known'] = 'known';
$string['reportmark_notebook'] = 'in notebook';
$string['reportmark_studied'] = 'studied';
$string['reportmarks'] = 'Marked as';
$string['reportmine'] = 'My report';
$string['reportnever'] = 'Never';
$string['reportnoattempts'] = 'No games have been played yet.';
$string['reportnopreviews'] = 'No teachers have previewed the games yet.';
$string['reportnostudents'] = 'There are no students to show here.';
$string['reportnotfinished'] = 'Not finished';
$string['reportpreviewer'] = 'Teacher';
$string['reportpreviews'] = 'Teachers\' previews';
$string['reportpreviewsnote'] = 'These attempts are not counted in the results and statistics of the class.';
$string['reportquestions'] = 'Questions and answers';
$string['reports'] = 'Reports';
$string['reportscore'] = 'Score';
$string['reportscorefor'] = 'Score for {$a}';
$string['reportscores'] = 'Times scored';
$string['reportstarted'] = 'Started';
$string['reportstudent'] = 'Student';
$string['reportstudents'] = 'Students';
$string['reportsuccess'] = 'Success';
$string['reportsuccessnote'] = 'A score of {$a}% or more is a success.';
$string['reportsuccessrate'] = 'Success rate';
$string['reportteacher'] = 'Completed by teacher';
$string['reportwaiting'] = 'Waiting to be marked';
$string['reportwords'] = 'Words';
$string['resultdesc'] = '{$a->label}{$a->delimiter} {$a->number}/{$a->total} ({$a->percent}%)';
$string['resultdescpercent'] = '{$a->label}{$a->delimiter} {$a->percent}%';
$string['resultsdesc'] = '{$a->completed}, {$a->inprogress}, {$a->notstarted}';
$string['resultsforclass'] = 'Results for {$a} students';
$string['resultsforstudent'] = 'Results for 1 student';
$string['resultsstarted'] = 'Students who have started: {$a}';
$string['resultstitle'] = 'Vocabulary results for {$a}';
$string['returntoactivity'] = 'Return to the activity';
$string['scoreschanged'] = 'Scores changed: {$a}';
$string['scoresnotchanged'] = 'No scores were changed.';
$string['search:activity'] = 'Vocabulary activity - information';
$string['sectionname'] = 'Section name';
$string['selectattempt'] = 'Select the attempt: {$a->game}, {$a->time}';
$string['selectprompt'] = 'Select prompt ...';
$string['sharedanydate'] = 'Shared forever';
$string['sharedfrom'] = 'Shared from';
$string['sharedfrom_help'] = 'This item is shared starting from, and including, this date and time.';
$string['sharedfromdate'] = 'Shared from {$a}';
$string['sharedfromuntildate'] = 'Shared from {$a->from} until {$a->until}';
$string['shareduntil'] = 'Shared until';
$string['shareduntil_help'] = 'This item is shared up to, and including, this date and time.';
$string['shareduntildate'] = 'Shared until {$a}';
$string['sharingperiod'] = 'Sharing period';
$string['showgame'] = 'Show game';
$string['sortstrings'] = 'Sort strings for selected plugins';
$string['speeditemcount'] = 'Item count';
$string['speeditemcount_help'] = 'The maximum number of items that can be generated within the specified time period.';
$string['speeditemtype'] = 'Item type';
$string['speeditemtype_help'] = 'The type of items which are counted within the specified time period.';
$string['speedtimecount'] = 'Time count';
$string['speedtimecount_help'] = 'The number of time units that make up a single time period.';
$string['speedtimeunit'] = 'Time unit';
$string['speedtimeunit_help'] = 'The type of time units used to measure a single time period.';
$string['stagecompletecount'] = 'Completed after';
$string['stagecompleted'] = 'completed';
$string['stagekey'] = 'Full: completed. Half: passed. Empty: not yet.';
$string['stagekeyclass'] = 'Each circle is the whole class. Dark: completed. Pale: passed. White: not yet.';
$string['stagelearn'] = 'Learn';
$string['stagelearn_desc'] = 'Meet the words';
$string['stagelearn_help'] = 'Students meet each word: its meaning, sound, picture and use, e.g. with flashcards.

At each stage, the status of each word is set by the number of successful interactions with it at that stage. After the number of successes in "Passed after", the word is passed, and is then offered at the next stage. After the number in "Completed after", it is completed, and is then no longer offered at this stage. A word is mastered when it is completed at every stage that is enabled.';
$string['stagenotenabled'] = 'Stage not enabled';
$string['stagenotenabled_desc'] = 'These games are at stages that this activity does not use, so students do not see them.';
$string['stagenotstarted'] = 'not started';
$string['stagepasscount'] = 'Passed after';
$string['stagepassed'] = 'passed';
$string['stageproduce'] = 'Produce';
$string['stageproduce_desc'] = 'Use the word yourself';
$string['stageproduce_help'] = 'Students use each word to communicate, e.g. in writing, speaking or a chat with an AI.

At each stage, the status of each word is set by the number of successful interactions with it at that stage. After the number of successes in "Passed after", the word is passed, and is then offered at the next stage. After the number in "Completed after", it is completed, and is then no longer offered at this stage.';
$string['stageprogress'] = '{$a->stage}: {$a->state}';
$string['stageprogressclass'] = '{$a->stage}: {$a->completed} of {$a->students} students completed, {$a->passed} more passed';
$string['stagerecall'] = 'Recall';
$string['stagerecall_desc'] = 'Bring the word to mind';
$string['stagerecall_help'] = 'Students bring each word to mind without choices, e.g. by spelling it or filling a gap.

At each stage, the status of each word is set by the number of successful interactions with it at that stage. After the number of successes in "Passed after", the word is passed, and is then offered at the next stage. After the number in "Completed after", it is completed, and is then no longer offered at this stage.';
$string['stagerecognize'] = 'Recognize';
$string['stagerecognize_desc'] = 'Pick out the right word';
$string['stagerecognize_help'] = 'Students pick out each word from choices, e.g. in multiple-choice questions or by matching.

At each stage, the status of each word is set by the number of successful interactions with it at that stage. After the number of successes in "Passed after", the word is passed, and is then offered at the next stage. After the number in "Completed after", it is completed, and is then no longer offered at this stage.';
$string['stages'] = 'Stages of learning';
$string['stagesuccess'] = '1 success';
$string['stagesuccesses'] = '{$a} successes';
$string['stageuse'] = 'Enable';
$string['stagewordspassed'] = '{$a->passed} of {$a->total} words passed';
$string['subcategories'] = 'Subcategories';
$string['subcategories_help'] = 'Use these checkboxes to specify a hierarchy of subcategories within the parent category into which you wish to put the AI-generated questions.

**None:** No subcategories will be created. All new questions will be put directly into the "Parent category".

**Custom name:** If this checkbox is selected, enter the custom name of the question subcategory in the box provided.

**Section name:** A question category for the course section (e.g. "topic" or "week") in which the current Vocabulary activity appears.

**Activity name:** A question category for the current Vocabulary activity.

**Word name:** A question category for each vocabulary item, or "word".

**Question type:** A question category for each type of question (e.g. "MC", "SA" or "Match").

**Vocabulary level:** A question category for each vocabulary level (e.g. "A1", "TOEFL-30", "TOEIC-300" or "300L").

**Prompt name (head):** The "head" of the prompt name, i.e. the part before the first colon in a name such as "TOEIC R&L (Part 1): Describe an image".

**Prompt name (tail):** The "tail" of the prompt name, i.e. the part after the last colon in a name such as "TOEIC R&L (Part 1): Describe an image".

If any of the specified subcategories do not exist, they will be created automatically as the questions are imported into the question bank.';
$string['subplugintype_vocabgame'] = 'Game';
$string['subplugintype_vocabgame_plural'] = 'Games';
$string['subplugintype_vocabreport'] = 'Vocabulary report';
$string['subplugintype_vocabreport_plural'] = 'Vocabulary reports';
$string['subplugintype_vocabtool'] = 'Vocabulary tool';
$string['subplugintype_vocabtool_plural'] = 'Vocabulary tools';
$string['subplugintype_vocabutil'] = 'Vocabulary util';
$string['subplugintype_vocabutil_plural'] = 'Vocabulary utils';
$string['textassistant'] = 'AI text assistant';
$string['textassistant_help'] = 'Select an AI text assistant to generate the questions.';
$string['tools'] = 'Tools';
$string['undomarkcompleted'] = 'Undo';
$string['undomarkcompletedword'] = 'Undo marking "{$a}" as completed';
$string['utils'] = 'Utilities';
$string['vocab:addinstance'] = 'Add a new Vocabulary activity';
$string['vocab:attempt'] = 'Attempt a Vocabulary activity';
$string['vocab:changescores'] = 'Change scores, and mark words as completed, in a Vocabulary activity';
$string['vocab:deleteattempts'] = 'Delete attempts at a Vocabulary activity';
$string['vocab:manage'] = 'Manage a Vocabulary activity';
$string['vocab:preview'] = 'Preview a Vocabulary activity';
$string['vocab:reviewmyattempts'] = 'Review your own attempts at a Vocabulary activity';
$string['vocab:view'] = 'View a Vocabulary activity';
$string['vocab:viewreports'] = 'View reports for a Vocabulary activity';
$string['vocablevel'] = 'Vocabulary level';
$string['word'] = 'Word';
$string['word_help'] = 'The target word or vocabulary item for which the questions were generated.';
$string['wordlang'] = 'Language of the words';
$string['wordlang_help'] = 'The language that students learn in this activity. New words in the word list are added in this language, and the AI writes definitions and sample sentences in it.';
$string['wordlist'] = 'Word list';
$string['wordlistcontainingnwords'] = 'Word list (containing {$a} words)';
$string['wordmark_known'] = 'I know this word';
$string['wordmark_notebook'] = 'I have copied this word to my notebook';
$string['wordmark_studied'] = 'I have studied this word';
$string['wordmarkedcompleted'] = 'The word was marked as completed.';
$string['wordunmarkedcompleted'] = 'The word is no longer marked as completed by a teacher.';
$string['youneedtoenrol'] = 'You need to enrol in this course before you can access this Vocabulary activity.';
