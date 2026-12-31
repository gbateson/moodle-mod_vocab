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
 * Japanese strings for the "Grow a Word" game.
 *
 * @package    vocabgame_grow
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = '単語を育てよう：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['clueaudio'] = '音声';
$string['cluedefinition'] = '定義';
$string['cluegloss'] = '訳';
$string['clues'] = '単語を育てよう：ヒント';
$string['clues_help'] = '学生が各単語について見ることのできるヒントです。次の順に見ることができます：定義、空所のある例文、学生の言語での単語、音声。最初は何も表示されません。ヒントを1つ見るたびに、6滴の水のうち1滴を使います。定義の中の単語は隠されます。

音声を使うと、学生は単語のつづりだけを考えることになります。これらのヒントがない単語や、音声しかない単語には、定義または訳も使われます。';
$string['cluesentence'] = '例文';
$string['dropsleft'] = '残りの水：{$a}滴';
$string['errorclueaudio'] = 'このゲームには音声がありません。別のヒントを選ぶか、音声を有効にしてください。';
$string['getclue'] = 'ヒントを見る（水を1滴使います）';
$string['letters'] = '文字';
$string['levels'] = '単語を育てよう：例文のレベル';
$string['levels_help'] = 'ヒントとして使われ、単語の意味と一緒に表示される例文のレベルです。';
$string['materiallevel'] = '単語を育てよう：作成する定義のレベル';
$string['materialprompt'] = '単語を育てよう：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = '単語を育てよう：項目を作成するAI';
$string['newround'] = 'もう一度始める';
$string['pluginname'] = '単語を育てよう';
$string['pluginname_help'] = '学生は単語を1文字ずつ推測して、苗木を木に育てます。正しい文字を選ぶと苗木が育ちます。間違えたり、ヒントを見たりすると、6滴の水のうち1滴を使います。水がなくなると、その単語は後でまた出てきます。漢字を含む単語は使えません。';
$string['privacy:metadata'] = '「単語を育てよう」ゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['returntoactivity'] = '活動に戻る';
$string['roundfinished'] = 'この回は終わりです。';
$string['roundscore'] = '{$a->total}語中{$a->found}語を見つけました。';
$string['seedlinggrown'] = '苗木が立派な木に育ちました！';
$string['seedlingwaiting'] = '水がなくなりましたが、もうすぐ雨が降ります。この単語は後でもう一度挑戦できます。';
$string['wordcount'] = '単語を育てよう：1回の単語数';
$string['wordsleft'] = '残りの単語：{$a}語';
$string['wordstatus'] = '{$a->word}。残りの水：{$a->drops}滴';
$string['wordstorevise'] = 'もう一度復習する単語';
