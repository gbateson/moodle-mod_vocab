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
 * Japanese strings for the crossword game.
 *
 * @package    vocabgame_crossword
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['across'] = 'ヨコのカギ';
$string['audio'] = 'クロスワード：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['cannotmake'] = '{$a}語以上のクロスワードを作成できませんでした。単語に共通の文字が足りない可能性があります。';
$string['clue'] = 'クロスワード：ヒント';
$string['clue_help'] = '各単語のヒントです。この種類のヒントがない単語には、別の種類のヒントが使われます。「ランダム」では、クロスワードの作成時に単語ごとに種類が選ばれます。定義と例文の中の単語は隠されます。';
$string['cluedefinition'] = '定義';
$string['cluegloss'] = '訳';
$string['cluerandom'] = 'ランダム';
$string['cluesentence'] = '空所のある例文';
$string['confirmdelete'] = 'このクロスワードを削除しますか。学生は選べなくなります。';
$string['crosswordcount'] = 'クロスワードの数';
$string['deletecrossword'] = 'クロスワードを削除';
$string['discard'] = '破棄';
$string['down'] = 'タテのカギ';
$string['keep'] = '保存';
$string['keepall'] = 'すべて保存';
$string['levels'] = 'クロスワード：例文のレベル';
$string['levels_help'] = 'ヒントとして使われる例文のレベルです。';
$string['made'] = '新しいクロスワード：{$a}件';
$string['make'] = 'クロスワードを作成';
$string['makecrosswords'] = 'クロスワードを作成';
$string['making'] = 'クロスワードを作成しています（{$a->number}/{$a->total}）...';
$string['materiallevel'] = 'クロスワード：作成する定義のレベル';
$string['materialprompt'] = 'クロスワード：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'クロスワード：項目を作成するAI';
$string['newcrosswords'] = '新しいクロスワード';
$string['newcrosswordshelp'] = 'まだ保存されていません。使いたいものを保存してください。';
$string['nocrosswords'] = 'クロスワードはまだありません。';
$string['pluginname'] = 'クロスワード';
$string['pluginname_help'] = '学生は、活動の単語から作られたクロスワードを解きます。教師は先にクロスワードを作成し、学生が使う前に1つずつ確認できます。';
$string['privacy:metadata'] = 'クロスワードゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['problemnocrosswords'] = 'クロスワードはまだありません。<a href="{$a}">クロスワードを作成する</a>';
$string['problemremovedwords'] = '活動から削除された単語を含むクロスワード：{$a->count}件。<a href="{$a->url}">クロスワードを確認する</a>';
$string['remake'] = '作り直す';
$string['removed'] = '活動から削除済み';
$string['returntoactivity'] = '活動に戻る';
$string['savedcrosswords'] = '学生用のクロスワード';
$string['toofewwords'] = 'クロスワードには{$a}語以上が必要です。';
$string['unusablelong'] = '長すぎる';
$string['unusablenoclue'] = '承認済みの定義または訳がない';
$string['unusableshort'] = '短すぎる';
$string['unusablespelling'] = '漢字を含むなど、文字単位でつづれない';
$string['unusablewords'] = '使えない単語';
$string['unusedwords'] = 'まだクロスワードに入っていない単語：{$a}';
$string['usablewords'] = 'クロスワードに使える単語：{$a}語';
$string['wordcount'] = '1つあたりの単語数';
$string['wordsincrossword'] = '{$a}語';
