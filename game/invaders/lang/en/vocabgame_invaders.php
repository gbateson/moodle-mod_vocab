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
 * English strings for the "Word Invaders" game.
 *
 * @package    vocabgame_invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'Word Invaders: audio';
$string['audio_help'] = 'How the words and sample sentences are spoken.

* AI: audio files are made in the background by an AI speech provider, after the text has been approved. Until a file is ready, the student\'s browser speaks the text.
* Browser: the student\'s browser speaks the text. This is free, but the voice depends on the student\'s device.';
$string['audioai'] = 'AI: {$a}';
$string['audiobrowser'] = 'The student\'s browser';
$string['audionone'] = 'No audio';
$string['choosespeed'] = 'Speed';
$string['clueaudio'] = 'Audio';
$string['cluedefinition'] = 'Definition';
$string['cluegloss'] = 'Translation';
$string['clues'] = 'Word Invaders: clues';
$string['clues_help'] = 'What the clues about the words are. Each word gets one of them, and may get another one in the next round. The word itself is hidden in the definition.

* Sample sentence with a gap: more than one of the falling words may fit the gap.
* Audio: students hear the word, and only have to read it.

If a word has none of these clues, its definition or its translation is used.';
$string['cluesentence'] = 'Sentence';
$string['controlclick'] = 'Or click or tap a word';
$string['controlfire'] = 'Fire';
$string['controlmove'] = 'Move left and right';
$string['controltab'] = 'You can also go to a word with the Tab key, and shoot it with the Enter key.';
$string['controltap'] = 'Tap a word to shoot it';
$string['errorclueaudio'] = 'The game has no audio. Please choose another clue, or turn on the audio.';
$string['fallingwords'] = 'Falling words';
$string['instructions'] = 'Read the clue, then shoot the word that matches it, before the words land.';
$string['landed'] = 'The words have landed. The answer was:';
$string['level'] = 'Level {$a}';
$string['level2hint'] = 'The words swing from side to side.';
$string['level3hint'] = 'The words fall faster.';
$string['level4hint'] = 'More words, and they fly in all directions.';
$string['levels'] = 'Word Invaders: levels of sample sentences';
$string['levels_help'] = 'The levels of the sample sentences that are used as clues.';
$string['levelstillhint'] = 'Keep going!';
$string['materiallevel'] = 'Word Invaders: level of definitions to make';
$string['materialprompt'] = 'Word Invaders: prompt for making entries';
$string['materialprompt_help'] = 'When words have no definitions or sample sentences, teachers can have them made in the background, with AI. This is the prompt in the AI prompt library that is used. New entries are drafts: students see them after they have been approved in the dictionary tool.';
$string['materialprovider'] = 'Word Invaders: AI for making entries';
$string['newround'] = 'Start another round';
$string['pause'] = 'Pause';
$string['paused'] = 'Paused';
$string['pluginname'] = 'Word Invaders';
$string['pluginname_help'] = 'Words fall from the sky, and students shoot the one that matches the clue. Only the first shot for each word is scored. A word that was missed comes back at the end of the round. There are four levels: from the third word, the words swing from side to side; from the fifth, they also fall faster; and from the seventh, there are more of them, and they fly in all directions. Students get more points for quick shots, and for several right shots in a row, but the points are only for fun. Students can pause the game, and choose how fast the words fall.';
$string['points'] = 'Points: {$a}';
$string['privacy:metadata'] = 'The "Word Invaders" game stores no personal data itself. Attempts and progress are stored by the Vocabulary activity.';
$string['problemdrafts'] = '{$a->count} items in the dictionary entries of these words are drafts, so students cannot see them. <a href="{$a->url}">Review and approve them</a>.';
$string['resume'] = 'Resume';
$string['returntoactivity'] = 'Return to the activity';
$string['right'] = 'Well done!';
$string['righttryagain'] = 'Right this time:';
$string['roundfinished'] = 'You have finished this round.';
$string['roundscore'] = 'You shot {$a->known} of {$a->total} words with your first shot.';
$string['spacebar'] = 'Space';
$string['speed'] = 'Word Invaders: speed';
$string['speed_help'] = 'How fast the words fall. Students can choose another speed. With "Not falling", they have as much time as they need. There is more time for long clues, and the words fall a little faster after several right shots in a row.';
$string['speedfast'] = 'Fast';
$string['speednormal'] = 'Normal';
$string['speedslow'] = 'Slow';
$string['speedstill'] = 'Not falling';
$string['start'] = 'Start';
$string['streak'] = 'In a row: {$a}';
$string['wordcount'] = 'Word Invaders: words in a round';
$string['wordsleft'] = 'Words left: {$a}';
$string['wordstorevise'] = 'Words to revise again';
$string['wrong'] = 'Not "{$a}". Try again.';
