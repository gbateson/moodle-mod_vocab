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
 * English strings for the "Chat" game.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ai'] = 'AI';
$string['aimistakes'] = 'The AI can make mistakes. If you think that it is wrong, ask your teacher.';
$string['cachedef_voice'] = 'The audio of the AI\'s messages in spoken conversations';
$string['cannotlisten'] = 'Speaking does not work here, e.g. because the browser cannot turn speech into text, or the microphone is not allowed. You can listen, and type your answers.';
$string['checkhint'] = 'Is this what you said? You can correct it, or speak again. Then send it.';
$string['conversation'] = 'Conversation';
$string['errornoanswer'] = 'The AI did not answer. Your conversation is saved. Please try again now, or later.';
$string['feedbackglosslang'] = 'The students\' language';
$string['feedbacklang'] = 'Chat: language of the comments';
$string['feedbackwordlang'] = 'The language that they are learning';
$string['finish'] = 'Finish and see the results';
$string['hidetext'] = 'Chat: hide the text of the AI at first';
$string['hidetext_help'] = 'In spoken conversations, students only hear the AI at first, as in a real conversation. They can show the text of each message when they need it. At the end, all of it is shown.';
$string['intro'] = 'Talk with an AI, which plays a role. Try to use all the words in your messages. Your other mistakes do not matter. At the end, the AI tells you how you used each word.';
$string['level'] = 'Chat: level of the AI\'s language';
$string['listening'] = 'Listening... (stop)';
$string['materiallevel'] = 'Chat: level of definitions to make';
$string['materialprompt'] = 'Chat: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Chat: AI for making entries';
$string['mode'] = 'Chat: speaking or typing';
$string['mode_help'] = 'In spoken conversations, students hear the AI, and speak their answers. They can check and correct the text before they send it, and can type if they cannot speak. Only the text is sent to the AI and kept, so pronunciation is not assessed.

The browser turns speech into text. To do this, some browsers send the recording to the company that made them, e.g. Google or Apple. Students are told before the first recording.';
$string['modechoice'] = 'Students choose';
$string['modespoken'] = 'Speaking';
$string['modetyped'] = 'Typing';
$string['newchat'] = 'Start another conversation';
$string['nothingheard'] = 'Nothing was heard. Please try again, or type.';
$string['pluginname'] = 'Chat';
$string['pluginname_help'] = 'Students have a short conversation with an AI, which plays a role, e.g. a waiter in a cafe. They try to use the words in their messages. At the end, the AI says how they used each word, and gives them some tips.

The AI needs a provider of the AI bridge that is shared with the students. A conversation with six messages needs about seven AI requests, or twice as many if the AI speaks with a natural voice. Teachers can read the conversations in the reports.';
$string['policystart'] = 'If you start the conversation, you accept this policy.';
$string['privacy:metadata'] = 'The "Chat" game stores no personal data itself. Attempts, with the conversations, and progress are stored by the Vocabulary activity. Messages are sent to AI providers by the AI bridge.';
$string['privacynote'] = 'Your messages are sent to an AI service, without your name. Your teachers can read them too. Please do not write personal information, e.g. your full name or address.';
$string['problemdisabled'] = 'The AI bridge is turned off, so students cannot play this game.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['problemnoproviders'] = 'There is no AI provider for text that is shared with students here, so they cannot play this game.';
$string['problemprovider'] = 'The AI provider of this game is turned off, or is no longer shared with students here. Please choose another one.';
$string['problemvoice'] = 'The AI that speaks in this game is turned off, or is no longer shared with students here. The browser speaks instead.';
$string['provider'] = 'Chat: AI provider';
$string['provider_help'] = 'The AI that students talk to. Only providers that are shared with the students, and that do not need a file, are in this list. The requests are sent for each student, so the limits for users in the AI bridge apply to them.';
$string['reportspoken'] = 'This was a spoken conversation. The browser turned the speech into text, and may have misheard the student.';
$string['results'] = 'How you used the words';
$string['returntoactivity'] = 'Return to the activity';
$string['send'] = 'Send';
$string['showtext'] = 'Show the text';
$string['situations'] = 'Chat: situations';
$string['situations_help'] = 'Situations for the conversations, one on each line, e.g. "The student orders lunch in a busy cafe. You are the waiter." One of them is used for each conversation. If this is empty, the AI chooses a situation that suits the words.';
$string['speak'] = 'Speak';
$string['speakhint'] = 'Press the button and speak, or type your message.';
$string['speakok'] = 'OK, I understand';
$string['speechnote'] = 'To turn your speech into text, your browser may send the recording to the company that made it, e.g. Google or Apple. This site only gets the text. If you do not want this, you can type.';
$string['start'] = 'Start';
$string['startspeaking'] = 'Start speaking';
$string['starttyping'] = 'Start typing';
$string['tips'] = 'Tips';
$string['tryagain'] = 'Try again';
$string['turns'] = 'Chat: messages from the student';
$string['turns_help'] = 'How many messages the student can send in one conversation. Students can finish earlier. Each message needs one AI request.';
$string['turnsleft'] = 'Messages left: {$a}';
$string['usewords'] = 'Use these words in the conversation:';
$string['verdictnearly'] = 'Nearly';
$string['verdictright'] = 'Right';
$string['verdictunused'] = 'Not used';
$string['verdictwrong'] = 'Not right yet';
$string['voice'] = 'Chat: voice of the AI';
$string['voice_help'] = 'The voice in spoken conversations. An AI speech provider sounds natural, but each message of the AI needs another AI request. Only providers that are shared with the students are in this list. The voice of the browser is free, but sounds less natural. It is also used if the provider does not answer.';
$string['voicebrowser'] = 'The browser\'s voice (free)';
$string['waiting'] = 'Please wait a moment...';
$string['wordcount'] = 'Chat: words in a conversation';
$string['wordused'] = '(used)';
$string['you'] = 'You';
$string['yourmessage'] = 'Your message';
