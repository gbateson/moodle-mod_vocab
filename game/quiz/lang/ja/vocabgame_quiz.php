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
 * Strings for the quiz game of the Vocabulary activity.
 *
 * @package    vocabgame_quiz
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anycategory'] = 'このコースのすべてのカテゴリ';
$string['category'] = 'クイズ: 問題カテゴリ';
$string['category_help'] = 'クイズは、このカテゴリとそのサブカテゴリにある単語についての問題を使います。問題バンクツールで作った問題は、その単語に関連付けられます。';
$string['finish'] = '終了';
$string['materialcount'] = 'クイズ: 各単語について作る問題数';
$string['materiallevel'] = 'クイズ: 作る問題のレベル';
$string['materialprompt'] = 'クイズ: 問題を作るためのプロンプト';
$string['materialprompt_help'] = '単語に問題がない場合、教師は問題バンクツールを使ってAIでバックグラウンドで問題を作ることができます。これらの設定は、その方法（AIプロンプトライブラリのプロンプト、問題タイプ、レベル、各単語について作る問題数）を指定します。問題はクイズの問題カテゴリに入れられます。';
$string['materialqtype'] = 'クイズ: 作る問題のタイプ';
$string['mobileanswerssaved'] = '解答を保存しました。前の画面に戻って、後で続けることができます。';
$string['mobilecontinueonsite'] = '開始した小テストに、まだアプリで使えない問題があります。続けるには、前の画面に戻って、この活動をブラウザで開いてください。';
$string['noquestionsforwords'] = 'あなたの単語についての問題はまだありません。';
$string['notifycategorydeleted'] = 'ゲーム「{$a->game}」が使っていた問題カテゴリ「{$a->category}」が削除されました。このゲームは今後「{$a->newcategory}」の問題を使います。';
$string['notifycategorymissing'] = '問題バンクが削除され、ゲーム「{$a}」が使っていた問題カテゴリも削除されました。このゲームは今後コース内のすべてのカテゴリの問題を使います。';
$string['notifynoquestions'] = '問題が削除されたため、ゲーム「{$a}」にはこのアクティビティの単語についての問題が残っていません。学生はこのゲームを遊べません。';
$string['pluginname'] = 'クイズ';
$string['pluginname_help'] = '問題バンクにある単語についての問題（例：問題バンクツールで作った問題）のクイズです。各問題は1つの単語についての問題で、その問題の得点が単語の得点になります。';
$string['privacy:metadata'] = 'クイズゲーム自体は個人データを保存しません。受験と得点は語彙アクティビティが保存します。';
$string['problemcategoryempty'] = '問題カテゴリ「{$a}」には問題がありません。';
$string['problemcategorymissing'] = 'このクイズの問題カテゴリは削除されたため、コース内のすべてのカテゴリの問題を使います。ゲームを編集して別のカテゴリを選んでください。';
$string['problemcategorynowords'] = '問題カテゴリ「{$a}」には、このアクティビティの単語についての問題がありません。';
$string['results'] = 'あなたの結果';
$string['resultsscore'] = '得点';
$string['resultsword'] = '単語';
$string['returntoactivity'] = 'アクティビティに戻る';
$string['saveandleave'] = '保存して後で続ける';
$string['waitingnote'] = '採点待ちの解答があります。採点が終わると、その単語の得点が追加されます。';
$string['wordcount'] = 'クイズ: 1回の問題数';
$string['wordcount_help'] = 'クイズの1回の受験での問題数、つまり単語の数です。';
