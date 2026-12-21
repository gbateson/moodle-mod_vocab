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
 * Japanese strings for the glossary game.
 *
 * @package    vocabgame_glossary
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = '用語集：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['countedmarks'] = '用語集：進捗に数えるマーク';
$string['countedmarks_help'] = '学生は各単語に「この単語を知っている」「この単語を勉強した」「この単語をノートに書き写した」の3つのマークを付けることができます。ここで選んだマークが1つ付くと、その単語は「学ぶ」ステージに合格し、すべて付いたときにだけ、用語集によって完了になります。フラッシュカードなど「学ぶ」ステージの他のゲームでも、単語が完了になることがあります。';
$string['filterall'] = 'すべての単語';
$string['filterlevel'] = '単語のレベル';
$string['filtermark'] = '表示';
$string['filterunmarked'] = 'マークのない単語';
$string['labellanguages'] = '言語：';
$string['labellevels'] = 'レベル：';
$string['levels'] = '用語集：例文のレベル';
$string['levels_help'] = '各単語に、これらのレベルの例文と翻訳が付きます。';
$string['materiallevel'] = '用語集：作成する定義のレベル';
$string['materialprompt'] = '用語集：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = '用語集：項目を作成するAI';
$string['mymarks'] = '自分のマーク';
$string['nowords'] = '表示できる単語はまだありません。';
$string['pluginname'] = '用語集';
$string['pluginname_help'] = '単語を閲覧するための用語集です。各単語には、定義と複数のレベルの例文があり、翻訳と音声が付いています。学生は、知っている単語、勉強した単語、ノートに書いた単語にマークを付けます。';
$string['privacy:metadata'] = '用語集ゲーム自体は個人データを保存しません。マークと進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['returntoactivity'] = '活動に戻る';
$string['samplelanguages'] = '例文の言語';
$string['samplelevels'] = '例文のレベル';
$string['samplesentences'] = '例文';
$string['senses'] = '用語集：意味';
$string['senses_help'] = '各単語の主な意味だけを表示するか、辞書で承認されたすべての意味を表示するかを選びます。';
$string['sensesall'] = 'すべての意味';
$string['sensesmain'] = '主な意味のみ';
$string['wordcount'] = '{$a->total}語中{$a->shown}語';
