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
 * English strings for the "Talk" game.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ai'] = 'AI';
$string['aimistakes'] = 'The AI can make mistakes. If you think that it is wrong, ask your teacher.';
$string['allowmicrophone'] = 'Please allow the microphone, if your browser asks.';
$string['bestcounts'] = 'You tried this conversation again: your best result for each word counts.';
$string['better'] = 'You said... You could say...';
$string['connecting'] = 'Connecting to the AI...';
$string['conversation'] = 'Conversation';
$string['ending'] = 'The conversation is ending...';
$string['errorbrowser'] = 'This browser cannot have live conversations, or this page is not secure (https). Please use another browser.';
$string['errorconnection'] = 'The connection to the AI failed, or was lost. Some networks block live conversations. Please try again, or use another network.';
$string['errormicrophone'] = 'The microphone cannot be used. Please check that there is one, and that this site is allowed to use it. Then try again.';
$string['errornoanswer'] = 'The AI did not answer. Nothing is lost. Please try again now, or later.';
$string['errornothingsaid'] = 'The AI did not hear you say anything. Please check your microphone, and try again.';
$string['errorsound'] = 'The sound of the AI cannot be played. Please check your speakers or headphones.';
$string['feedbackglosslang'] = 'The students\' language';
$string['feedbacklang'] = 'Talk: language of the comments';
$string['feedbackwordlang'] = 'The language that they are learning';
$string['getresults'] = 'Get the results';
$string['hidetext'] = 'Talk: hide the text at first';
$string['hidetext_help'] = 'Students can show or hide the text of what is said while they talk. If it is hidden at first, they listen more, as in a real conversation. At the end, all of it can be read.';
$string['hidetextnow'] = 'Hide the text';
$string['intro'] = 'Talk with an AI, as on the phone, for up to {$a}. Try to use all the words. Only these words decide whether you have learned them. Your other mistakes do not matter, but at the end you get some advice.';
$string['lasttime'] = 'Last time';
$string['level'] = 'Talk: level of the AI\'s language';
$string['liveprovider'] = 'Talk: AI that talks';
$string['liveprovider_help'] = 'The AI that students talk with. Only providers of live conversations in the AI bridge that are shared with the students are in this list. Live conversations are paid by the minute. In its settings, the AI bridge limits how long each student can talk in a day.';
$string['materiallevel'] = 'Talk: level of definitions to make';
$string['materialprompt'] = 'Talk: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Talk: AI for making entries';
$string['missed'] = 'Words for next time';
$string['nearlyover'] = 'The conversation will end soon. Finish what you want to say.';
$string['newtalk'] = 'Talk about something else';
$string['notimelefttoday'] = 'You have used today\'s time for live conversations. Please come back tomorrow.';
$string['pluginname'] = 'Talk';
$string['pluginname_help'] = 'Students talk with an AI, live, as on the phone. The AI plays a role, e.g. a friend or a waiter, and leads the student to the words. A bar shows how much time is left. At the end, students get scores for vocabulary, grammar, conversation and flow, and some advice. They can try the same conversation again, and the best result counts. Only the use of the words decides whether they are learned.

This needs a provider of live conversations in the AI bridge, which is paid by the minute, and a provider for text, which plans and assesses the conversation with two requests. Both must be shared with the students. The students need a microphone. Teachers can read the conversations in the reports.';
$string['policystart'] = 'If you start the conversation, you accept this policy.';
$string['privacy:metadata'] = 'The "Talk" game stores no personal data itself. Attempts, with the conversations, and progress are stored by the Vocabulary activity. The student\'s voice goes to the provider of live conversations, and the text of the conversation to a provider for text, through the AI bridge.';
$string['privacynote'] = 'Your voice is sent to an AI service, without your name. This site does not record it, but keeps the text of the conversation, which your teachers can read. Please do not say personal information, e.g. your full name or address.';
$string['problemdisabled'] = 'The AI bridge is turned off, so students cannot play this game.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['problemlive'] = 'There is no AI provider of live conversations that is shared with students here, or the one of this game is turned off, so they cannot play this game. In the AI bridge, a provider can be added with the preset "GPT-Live".';
$string['problemnoproviders'] = 'There is no AI provider for text that is shared with students here, so they cannot play this game.';
$string['problemprovider'] = 'The AI provider of this game is turned off, or is no longer shared with students here. Please choose another one.';
$string['provider'] = 'Talk: AI that assesses';
$string['provider_help'] = 'The AI that plans the conversation and, at the end, reads the text of it and gives the scores and the advice. Only providers for text that are shared with the students are in this list.';
$string['reportnote'] = 'This was a live spoken conversation ({$a}). The AI service turned the speech into text, and may have misheard the student.';
$string['results'] = 'Your conversation';
$string['returntoactivity'] = 'Return to the activity';
$string['scoreconversation'] = 'Conversation';
$string['scoreconversationinfo'] = 'Did your answers fit, and did you add something or ask questions?';
$string['scoreflow'] = 'Flow';
$string['scoreflowinfo'] = 'How much you said, how long your sentences were, and how soon you answered.';
$string['scoregrammar'] = 'Grammar';
$string['scoregrammarinfo'] = 'How correct your sentences were.';
$string['scorevocabulary'] = 'Vocabulary';
$string['scorevocabularyinfo'] = 'How well you used the words.';
$string['seconds'] = 'Talk: length of a conversation';
$string['seconds_help'] = 'How long a conversation lasts at most. Students can stop earlier. Just before the end, the AI says goodbye.

Live conversations are paid by the minute. The AI bridge also limits how long each student can talk in a day.';
$string['showtext'] = 'Show the text';
$string['situations'] = 'Talk: situations';
$string['situations_help'] = 'Situations for the conversations, one on each line, e.g. "Two friends talk about their weekend." One of them is used for each conversation. If this is empty, the AI chooses a situation that suits the words.';
$string['skip'] = 'Talk about something else';
$string['start'] = 'Start';
$string['stop'] = 'Stop talking';
$string['talk'] = 'Start talking';
$string['talkhint'] = 'The AI speaks first. Headphones are best, in a quiet place. If you do not understand, ask the AI to say it again.';
$string['talknow'] = 'You are connected. Listen, and then talk.';
$string['then'] = 'last time, and now';
$string['timeleft'] = 'Time left';
$string['timelefttoday'] = 'Time left for talking today (minutes:seconds): {$a}';
$string['tryagain'] = 'Try again';
$string['usewords'] = 'Use these words in the conversation:';
$string['verdictnearly'] = 'Nearly';
$string['verdictright'] = 'Right';
$string['verdictunused'] = 'Not used';
$string['verdictwrong'] = 'Not right yet';
$string['waiting'] = 'Please wait a moment...';
$string['wordcount'] = 'Talk: words in a conversation';
$string['wordsdecide'] = 'Only the use of these words decides whether you have learned them. The other scores are for your information.';
$string['wordused'] = '(used)';
$string['you'] = 'You';
$string['yourwords'] = 'Your words';
$string['youtalkto'] = 'You talk with:';
