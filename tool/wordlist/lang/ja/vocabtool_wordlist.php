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
 * tool/import/lang/en/vocabtool_import.php
 *
 * @package    vocabtool_wordlist
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

$string['addwords'] = '単語やフレーズを追加する';
$string['addwords_help'] = 'この語彙活動の単語リストに追加したい単語やフレーズを指定できます。単語はカンマまたは改行（1行に1単語）で区切ってください。単語を入力または貼り付けた後、「追加」ボタンを押してください。';
$string['currentlist'] = '現在の単語リスト';
$string['error_newerwordlistfile'] = 'このファイルは新しいバージョンの語彙活動からエクスポートされたため、ここではインポートできません。';
$string['error_nofile'] = 'インポートするファイルを選択してください。';
$string['error_notutf8'] = 'このテキストファイルを読み取れません。文字コードをUTF-8にして保存し直してください。';
$string['error_notwordlistfile'] = 'このファイルは、語彙活動からエクスポートされた単語リストではありません。';
$string['exportaudio'] = '音声';
$string['exportaudio_help'] = 'チェックすると、単語と例文の音声がファイルに含まれます。ファイルはかなり大きくなりますが、インポート先のサイトで音声を作り直す必要がありません。';
$string['exportaudiodesc'] = '音声ファイルを含める';
$string['getquestions'] = '質問を取得する';
$string['getsamplesentences'] = '例文を取得する';
$string['importaudio'] = '音声ファイル：{$a}';
$string['importdefinitions'] = '定義：{$a}';
$string['importdrafts'] = 'ファイルでは承認済みでしたが、承認する権限がないため下書きとして追加された項目：{$a}';
$string['importfound'] = 'すでにこの単語リストにあった単語：{$a}';
$string['importglosses'] = '訳語：{$a}';
$string['importnoitems'] = '辞書に新しく追加するものはありませんでした。';
$string['importnotallowed'] = '辞書に項目を追加する権限がないため、辞書には何も追加されませんでした。';
$string['importpronunciations'] = '発音：{$a}';
$string['importrelated'] = '関連語：{$a}';
$string['importresult'] = 'すでに辞書にあった項目は変更されていません。インポートの結果：{$a}';
$string['importsamples'] = '例文：{$a}';
$string['importsenses'] = '語義：{$a}';
$string['importtranslations'] = '例文の翻訳：{$a}';
$string['masteryrate'] = '習得率';
$string['noactionsindemo'] = 'デモモードで表示される単語は架空のものなので、操作は行われませんでした。実際の単語を操作するには、この活動をライブモードに変更してください。';
$string['nowordsfound'] = 'この単語リストにはまだ単語が含まれていません。下の「追加」「選択」「インポート」ボタンを使って単語を追加してください。';
$string['pluginname'] = '語彙活動の単語リストを編集する';
$string['privacy:metadata'] = 'vocabtool_wordlist プラグインは個人データを保存しません。';
$string['selectedwordsnotfound'] = '選択された単語はこの単語リストに見つかりませんでした。すでに削除されている可能性があります。';
$string['selectwords'] = 'ランダムな単語を選択';
$string['selectwords_help'] = 'データベースからランダムに選択してこの単語リストに追加したい単語数を指定できます。数値を入力して「選択」ボタンを押してください。';
$string['successrate'] = '成功率';
$string['usagecount'] = '使用回数';
$string['withselected'] = '選択済みの項目に対して …';
$string['wordlist'] = '単語リストを編集する';
$string['wordsaddedtolist'] = '次の単語が単語リストに追加されました：{$a}';
$string['wordsfoundinlist'] = '次の単語はすでにこの単語リストに存在していました：{$a}';
$string['wordsremovedfromlist'] = '次の単語が単語リストから削除されました：{$a}';
