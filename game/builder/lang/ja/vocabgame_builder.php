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
 * Japanese strings for the "Word Builder" game.
 *
 * @package    vocabgame_builder
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'ワードビルダー：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['check'] = '確認する';
$string['clear'] = 'やり直す';
$string['clue'] = 'ワードビルダー：ヒント';
$string['clue_help'] = '何を組み立てるかを学生に伝えるヒントです。

* 意味：単語の場合は、学生の言語での意味と定義。文の場合は、その訳。
* 音声：学生は単語や文を聞いて、聞こえたとおりに組み立てます。意味を表示することもできます。
* 意味と音声：両方。';
$string['clueaudio'] = '音声';
$string['clueboth'] = '意味と音声';
$string['cluetext'] = '意味';
$string['levels'] = 'ワードビルダー：例文のレベル';
$string['levels_help'] = '産出の段階で学生が組み立てる文のレベルです。文の意味がわかる必要があるため、訳のない文は、ヒントに音声がある場合だけ使われます。';
$string['materiallevel'] = 'ワードビルダー：作成する定義のレベル';
$string['materialprompt'] = 'ワードビルダー：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'ワードビルダー：項目を作成するAI';
$string['newround'] = 'もう一度始める';
$string['noneright'] = 'まだです。正しい位置にあるものはありません。もう一度挑戦しましょう！';
$string['pluginname'] = 'ワードビルダー';
$string['pluginname_help'] = '学生はばらばらのタイルを正しい順に並べます。想起の段階では文字から単語を、産出の段階では単語から文を組み立てます。ヒントは意味、または単語や文の音声です。1回目の後、正しい位置にあるタイルはそのまま残り、もう1回挑戦できます。

タイルはクリックするか、キーボードで選べます。タイルの最初の文字を入力すると、次の空いている場所に入り、Backspaceキーで最後のタイルが戻ります。違う単語だった場合は、戻してから同じ文字を入力すると、その文字で始まる次の単語が入ります。

単語は3～20文字、文は4～10語である必要があります。漢字を含む単語や、スペースを使わずに書かれた文は使えません。';
$string['privacy:metadata'] = '「ワードビルダー」ゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['problemsentences'] = '次の単語には、選択したレベルに、その単語を含む{$a->min}～{$a->max}語の承認済みの例文がないため、学生は練習できません：{$a->words}';
$string['problemtranslations'] = '次の単語には、選択したレベルに、その単語を含み、訳のある{$a->min}～{$a->max}語の承認済みの例文がないため、学生は練習できません：{$a->words}';
$string['problemwords'] = '次の単語は、文字数が{$a->min}～{$a->max}でないか、アルファベットやかな以外の文字を含むため、学生は組み立てられません：{$a->words}';
$string['returntoactivity'] = '活動に戻る';
$string['right'] = 'よくできました！';
$string['roundfinished'] = 'この回は終わりです。';
$string['sentencescore'] = '{$a->total}文中{$a->right}文を組み立てました。';
$string['sentencesleft'] = '残りの文：{$a}';
$string['showanswer'] = '答えを見る';
$string['showmeaning'] = '意味を表示';
$string['someright'] = 'おしい！緑のものは正しい位置にあります。もう一度挑戦しましょう！';
$string['tiles'] = 'タイル';
$string['wordcount'] = 'ワードビルダー：1回の単語数';
$string['wordscore'] = '{$a->total}語中{$a->right}語を組み立てました。';
$string['wordsleft'] = '残りの単語：{$a}';
$string['wordstorevise'] = 'もう一度復習する単語';
$string['wrong'] = '正解：';
$string['youranswer'] = 'あなたの答え';
