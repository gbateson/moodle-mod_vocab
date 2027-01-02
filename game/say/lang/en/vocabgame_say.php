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
 * English strings for the "How do you say that?" game.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'How do you say that: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['cannotlisten'] = 'Speaking does not work here, e.g. because the microphone is not allowed, or there is no connection. Please type the sentence.';
$string['check'] = 'Check';
$string['levels'] = 'How do you say that: levels of sample sentences';
$string['levels_help'] = 'The levels of the sentences that students say. Students need a translation of each sentence, so sentences without one are not used, unless the prompt is a sentence with a gap.';
$string['listening'] = 'Listening... (stop)';
$string['match'] = 'How do you say that: how much must be right';
$string['match_help'] = 'How much of the sentence must be right, as a percentage of its words. The word that is being practised must always be right. Capitals, punctuation and short forms, e.g. "I\'m" and "I am", do not matter.

Browsers sometimes mishear words, and there is often more than one good translation, so 100% is very strict.';
$string['materiallevel'] = 'How do you say that: level of definitions to make';
$string['materialprompt'] = 'How do you say that: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'How do you say that: AI for making entries';
$string['misheard'] = 'That is not what I said';
$string['misheardagain'] = 'Sorry! That try does not count. Please say it again.';
$string['newround'] = 'Start another round';
$string['nothingheard'] = 'Nothing was heard. Please try again.';
$string['notquite'] = 'Not quite what we expected: "{$a}". Try again!';
$string['notquitelast'] = 'Not quite what we expected: "{$a}".';
$string['pluginname'] = 'How do you say that?';
$string['pluginname_help'] = 'Students see or hear a sentence in their own language, and say the whole sentence in the language that they are learning. The browser turns their speech into text, and the words that were right are shown. They can try each sentence twice, and then see and hear it. Students who cannot speak, or whose browser cannot listen, type the sentence.

Words need a sample sentence of 3 to 12 words, with a translation.';
$string['privacy:metadata'] = 'The "How do you say that?" game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['privacynote'] = 'To turn your speech into text, your browser may send the recording to the company that made it, e.g. Google or Apple. This site only gets the text. If you do not want this, you can type the sentence.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['problemsentences'] = 'These words have no approved sample sentence of {$a->min} to {$a->max} words that contains the word, at the chosen levels, so students cannot practise them: {$a->words}';
$string['problemtranslations'] = 'These words have no approved sample sentence of {$a->min} to {$a->max} words that contains the word, with a translation, at the chosen levels, so students cannot practise them: {$a->words}';
$string['prompt'] = 'How do you say that: prompt';
$string['prompt_help'] = 'What students see or hear before they speak:

* Translation: the sentence in the students\' language.
* Spoken translation: the browser speaks it. Students can also show the text.
* Sentence with a gap: the sentence itself, without the word, and the meaning of the word. Students say the whole sentence. This is the easiest.';
$string['promptgap'] = 'Sentence with a gap';
$string['promptspoken'] = 'Spoken translation';
$string['prompttranslation'] = 'Translation';
$string['quickscore'] = 'Quick starts: {$a}';
$string['quicktime'] = 'How do you say that: time for a quick start';
$string['quicktime_help'] = 'A bar shows how long students have to start speaking or typing, to get a "quick start". This is only for fun: there is no time limit, and the scores are the same.';
$string['returntoactivity'] = 'Return to the activity';
$string['right'] = 'Well done!';
$string['rightquick'] = 'Well done, and a quick start!';
$string['roundfinished'] = 'You have finished this round.';
$string['roundscore'] = 'You said {$a->right} of {$a->total} sentences.';
$string['sentencesleft'] = 'Sentences left: {$a}';
$string['showanswer'] = 'Show the answer';
$string['showprompt'] = 'Show the text';
$string['speak'] = 'Speak';
$string['speaking'] = 'How do you say that: speaking';
$string['speaking_help'] = 'Students speak if their browser can turn speech into text. To do this, some browsers send the recording to the company that made them, e.g. Google or Apple. Students are told before the first recording, and can always type instead. Moodle only gets the text. If you do not want recordings to be sent, choose "Typing only".';
$string['speakingoff'] = 'Typing only';
$string['speakingon'] = 'Speaking or typing';
$string['speakinstead'] = 'Speak';
$string['speakok'] = 'OK, I understand';
$string['typeinstead'] = 'Type instead';
$string['typesentence'] = 'Type the whole sentence';
$string['wordcount'] = 'How do you say that: sentences in a round';
$string['wordstorevise'] = 'Words to revise again';
$string['wrong'] = 'The sentence is:';
$string['youranswer'] = 'Your answer: {$a}';
