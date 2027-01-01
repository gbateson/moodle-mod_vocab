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
 * Japanese strings for the "Word Invaders" game.
 *
 * @package    vocabgame_invaders
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'ワード・インベーダー：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['choosespeed'] = '速さ';
$string['clueaudio'] = '音声';
$string['cluedefinition'] = '定義';
$string['cluegloss'] = '訳';
$string['clues'] = 'ワード・インベーダー：ヒント';
$string['clues_help'] = '単語についてのヒントの種類です。各単語にはこのうちの1つが使われ、次の回には別のヒントになることがあります。定義の中の単語は隠されます。

* 空所のある例文：落ちてくる単語のうち、2つ以上が空所に合うことがあります。
* 音声：学生は単語を聞いて、つづりを読むだけです。

これらのヒントがない単語には、定義または訳が使われます。';
$string['cluesentence'] = '例文';
$string['controlclick'] = 'または単語をクリックかタップ';
$string['controlfire'] = '撃つ';
$string['controlmove'] = '左右に動く';
$string['controltab'] = 'Tabキーで単語に移動し、Enterキーで撃つこともできます。';
$string['controltap'] = '単語をタップして撃つ';
$string['errorclueaudio'] = 'このゲームには音声がありません。別のヒントを選ぶか、音声を有効にしてください。';
$string['fallingwords'] = '落ちてくる単語';
$string['instructions'] = 'ヒントを読んで、単語が地面に着く前に、合う単語を撃ってください。';
$string['landed'] = '単語が地面に着きました。正解：';
$string['level'] = 'レベル {$a}';
$string['level2hint'] = '単語が左右に揺れます。';
$string['level3hint'] = '単語が速く落ちます。';
$string['level4hint'] = '単語が増えて、いろいろな方向に飛びます。';
$string['levels'] = 'ワード・インベーダー：例文のレベル';
$string['levels_help'] = 'ヒントとして使われる例文のレベルです。';
$string['levelstillhint'] = 'その調子！';
$string['materiallevel'] = 'ワード・インベーダー：作成する定義のレベル';
$string['materialprompt'] = 'ワード・インベーダー：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'ワード・インベーダー：項目を作成するAI';
$string['newround'] = 'もう一度始める';
$string['pause'] = '一時停止';
$string['paused'] = '一時停止中';
$string['pluginname'] = 'ワード・インベーダー';
$string['pluginname_help'] = '空から落ちてくる単語の中から、ヒントに合う単語を撃つゲームです。各単語の最初の一発だけが採点されます。外した単語は、その回の最後にもう一度出てきます。レベルは4つあります。3語目からは単語が左右に揺れ、5語目からはさらに速く落ち、7語目からは単語が増えて、いろいろな方向に飛びます。速く撃ったり、続けて当てたりするとポイントが増えますが、ポイントは楽しみのためだけのものです。学生はゲームを一時停止したり、単語の落ちる速さを選んだりできます。';
$string['points'] = 'ポイント：{$a}';
$string['privacy:metadata'] = '「ワード・インベーダー」ゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['resume'] = '再開';
$string['returntoactivity'] = '活動に戻る';
$string['right'] = 'お見事！';
$string['righttryagain'] = '今度は正解です：';
$string['roundfinished'] = 'この回は終わりです。';
$string['roundscore'] = '{$a->total}語中{$a->known}語を最初の一発で当てました。';
$string['spacebar'] = 'スペース';
$string['speed'] = 'ワード・インベーダー：速さ';
$string['speed_help'] = '単語の落ちる速さです。学生は別の速さを選ぶことができます。「落ちない」を選ぶと、時間の制限がありません。長いヒントの時は時間が長くなり、続けて当てると少し速くなります。';
$string['speedfast'] = '速い';
$string['speednormal'] = '普通';
$string['speedslow'] = '遅い';
$string['speedstill'] = '落ちない';
$string['start'] = 'スタート';
$string['streak'] = '連続：{$a}';
$string['wordcount'] = 'ワード・インベーダー：1回の単語数';
$string['wordsleft'] = '残りの単語：{$a}語';
$string['wordstorevise'] = 'もう一度復習する単語';
$string['wrong'] = '「{$a}」ではありません。もう一度どうぞ。';
