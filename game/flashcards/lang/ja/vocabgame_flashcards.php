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
 * Japanese strings for the flashcards game.
 *
 * @package    vocabgame_flashcards
 * @copyright  2026 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['again'] = 'まだ';
$string['audio'] = 'フラッシュカード：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['cardcount'] = 'フラッシュカード：1回のカード数';
$string['cardsleft'] = '残りのカード：{$a}枚';
$string['errorfrontaudio'] = 'カードに音声がありません。表に表示する別のものを選ぶか、音声を有効にしてください。';
$string['front'] = 'カードの表';
$string['frontaudio'] = '単語の音声';
$string['frontdefinition'] = '定義';
$string['frontgloss'] = '学生の言語での単語';
$string['frontsetting'] = 'フラッシュカード：カードの表';
$string['frontsetting_help'] = '学生がカードを裏返す前に見る、または聞くものです。学生はプレイ中に変更できます。定義または学生の言語での単語がない場合は、もう一方が表示されます。';
$string['frontword'] = '単語';
$string['known'] = '知っていた';
$string['levels'] = 'フラッシュカード：例文のレベル';
$string['levels_help'] = '各カードの裏に、これらのレベルの例文が1つずつ、翻訳付きで表示されます。';
$string['listenprompt'] = '聞いてください。どんな意味ですか。';
$string['materiallevel'] = 'フラッシュカード：作成する定義のレベル';
$string['materialprompt'] = 'フラッシュカード：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'フラッシュカード：項目を作成するAI';
$string['newround'] = 'もう一度始める';
$string['pluginname'] = 'フラッシュカード';
$string['pluginname_help'] = '単語を復習するためのフラッシュカードです。学生は単語の意味を考えてからカードを裏返し、知っていたかどうかを答えます。知らなかったカードは、わかるまで繰り返し出てきます。各単語の最初の答えがスコアになります。';
$string['privacy:metadata'] = 'フラッシュカードゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['returntoactivity'] = '活動に戻る';
$string['roundfinished'] = 'よくできました！この回は終わりです。';
$string['roundscore'] = '{$a->total}語中{$a->known}語を最初から知っていました。';
$string['turnover'] = '裏返す';
$string['wordstorevise'] = 'もう一度復習する単語';
