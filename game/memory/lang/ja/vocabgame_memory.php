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
 * Japanese strings for the memory game.
 *
 * @package    vocabgame_memory
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = '神経衰弱：音声';
$string['audio_help'] = '単語の音声の出し方です。

* AI：AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザが単語を読み上げます。
* ブラウザ：学生のブラウザが単語を読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['blanktile'] = '空白のタイル';
$string['blanktilemessage'] = 'このタイルに合うものはありません。';
$string['cardmatch'] = '黄色のカード{$a}（裏向き）';
$string['cardword'] = '青色のカード{$a}（裏向き）';
$string['errormatchaudio'] = 'このゲームには音声がありません。単語と組み合わせる別のものを選ぶか、音声を有効にしてください。';
$string['findpartner'] = 'ペアになるカードを探してください。';
$string['instructions'] = 'ペアを見つけましょう。青色のカードには単語が、黄色のカードにはいずれかの単語に合うものが書かれています。';
$string['matchantonym'] = '反意語';
$string['matchaudio'] = '音声';
$string['matchdefinition'] = '定義';
$string['matches'] = '神経衰弱：単語と組み合わせるもの';
$string['matches_help'] = '単語とペアになるカードの内容です。2つ以上選ぶと、学生にはそれらが混ざって出ます。学生はプレイ中に1つを選ぶこともできます。

反意語がないなど、単語に必要なものがない場合、そのカードには訳語や定義など別のものが表示されます。カードがゲーム中の2つ以上の単語に合ってしまう場合も同じです。';
$string['matchgloss'] = '訳語';
$string['matchmixed'] = 'いろいろ';
$string['matchsynonym'] = '類義語';
$string['matchwith'] = '単語と組み合わせるもの';
$string['materiallevel'] = '神経衰弱：作成する定義のレベル';
$string['materialprompt'] = '神経衰弱：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や訳語のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。単語を類義語や反意語と組み合わせる場合は、それらも別のプロンプトで作成されます。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = '神経衰弱：項目を作成するAI';
$string['newround'] = 'もう一度始める';
$string['notpair'] = 'ペアではありません。別のカードを選んでください。';
$string['pair'] = 'ペアです！';
$string['paircount'] = '神経衰弱：1回のペア数';
$string['pairsleft'] = '残りのペア：{$a}組';
$string['pluginname'] = '神経衰弱';
$string['pluginname_help'] = '単語とその音声、定義、類義語、反意語、訳語を組み合わせる神経衰弱ゲームです。学生はカードを2枚ずつめくってペアを見つけます。間違い（正しいカードをすでに見た後で、別のカードを選ぶこと）が1回以下でペアを見つけた単語は、知っている単語になります。';
$string['privacy:metadata'] = '神経衰弱ゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['returntoactivity'] = '活動に戻る';
$string['roundfinished'] = 'よくできました！すべてのペアを見つけました。';
$string['roundscore'] = '{$a->total}組のペアを見つけました。そのうち{$a->known}組は、間違いが1回以下でした。';
$string['start'] = 'カードを1枚めくってください。';
$string['wordstorevise'] = 'もう一度復習する単語';
