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
 * Japanese strings for the "How do you say that?" game.
 *
 * @package    vocabgame_say
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['audio'] = 'これ、何て言う：音声';
$string['audio_help'] = '単語と例文の音声の出し方です。

* AI：テキストが承認された後、AIの音声プロバイダがバックグラウンドで音声ファイルを作成します。ファイルができるまでは、学生のブラウザがテキストを読み上げます。
* ブラウザ：学生のブラウザがテキストを読み上げます。無料ですが、声は学生の端末によって異なります。';
$string['audioai'] = 'AI：{$a}';
$string['audiobrowser'] = '学生のブラウザ';
$string['audionone'] = '音声なし';
$string['cannotlisten'] = 'マイクが許可されていない、接続がないなどの理由で、ここでは音声入力を使えません。文を入力してください。';
$string['check'] = '確認する';
$string['levels'] = 'これ、何て言う：例文のレベル';
$string['levels_help'] = '学生が言う文のレベルです。文には訳が必要なため、出題が「空所のある文」の場合を除き、訳のない文は使われません。';
$string['listening'] = '聞いています…（停止）';
$string['match'] = 'これ、何て言う：正解に必要な割合';
$string['match_help'] = '文の単語のうち、正しく言う必要がある割合（％）です。練習中の単語は必ず正しく言う必要があります。大文字と小文字、句読点、短縮形（"I\'m"と"I am"など）の違いは問いません。

ブラウザは単語を聞き間違えることがあり、正しい訳も1つとは限らないため、100%は非常に厳しい設定です。';
$string['materiallevel'] = 'これ、何て言う：作成する定義のレベル';
$string['materialprompt'] = 'これ、何て言う：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'これ、何て言う：項目を作成するAI';
$string['misheard'] = 'そうは言っていません';
$string['misheardagain'] = '失礼しました。今の回は数えません。もう一度言ってください。';
$string['newround'] = 'もう一度始める';
$string['nothingheard'] = '何も聞こえませんでした。もう一度試してください。';
$string['notquite'] = '予想していた文と少し違います：「{$a}」。もう一度挑戦しましょう！';
$string['notquitelast'] = '予想していた文と少し違います：「{$a}」';
$string['pluginname'] = 'これ、何て言う？';
$string['pluginname_help'] = '学生は自分の言語の文を見たり聞いたりして、その文全体を学習中の言語で言います。ブラウザが音声をテキストに変換し、正しかった単語が表示されます。1つの文に2回挑戦でき、その後、正しい文を見て聞くことができます。話せない場合や、ブラウザが音声入力に対応していない場合は、文を入力します。

単語には、訳のある3～12語の例文が必要です。';
$string['privacy:metadata'] = '「これ、何て言う」ゲーム自体は個人データを保存しません。受験と進捗は単語活動によって保存されます。';
$string['privacynote'] = '音声をテキストに変換するため、ブラウザは録音をその開発元（GoogleやAppleなど）に送信することがあります。このサイトが受け取るのはテキストだけです。送信したくない場合は、文を入力することもできます。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['problemsentences'] = '次の単語には、選択したレベルに、その単語を含む{$a->min}～{$a->max}語の承認済みの例文がないため、学生は練習できません：{$a->words}';
$string['problemtranslations'] = '次の単語には、選択したレベルに、その単語を含み、訳のある{$a->min}～{$a->max}語の承認済みの例文がないため、学生は練習できません：{$a->words}';
$string['prompt'] = 'これ、何て言う：出題';
$string['prompt_help'] = '学生が話す前に見たり聞いたりするものです。

* 訳：学生の言語での文。
* 訳の音声：ブラウザが読み上げます。テキストを表示することもできます。
* 空所のある文：単語を除いた文と、その単語の意味。学生は文全体を言います。これが最も簡単です。';
$string['promptgap'] = '空所のある文';
$string['promptspoken'] = '訳の音声';
$string['prompttranslation'] = '訳';
$string['quickscore'] = 'すばやいスタート：{$a}回';
$string['quicktime'] = 'これ、何て言う：すばやいスタートの時間';
$string['quicktime_help'] = '「すばやいスタート」になるまでに、話し始めるか入力し始める時間をバーで表示します。楽しみのためだけのもので、制限時間はなく、得点も変わりません。';
$string['returntoactivity'] = '活動に戻る';
$string['right'] = 'よくできました！';
$string['rightquick'] = 'よくできました！スタートもすばやかったです！';
$string['roundfinished'] = 'この回は終わりです。';
$string['roundscore'] = '{$a->total}文中{$a->right}文を言えました。';
$string['sentencesleft'] = '残りの文：{$a}';
$string['showanswer'] = '答えを見る';
$string['showprompt'] = 'テキストを表示';
$string['speak'] = '話す';
$string['speaking'] = 'これ、何て言う：話す';
$string['speaking_help'] = 'ブラウザが音声をテキストに変換できる場合、学生は話して答えます。そのために、録音を開発元（GoogleやAppleなど）に送信するブラウザもあります。学生には最初の録音の前に知らされ、いつでも代わりに入力できます。Moodleが受け取るのはテキストだけです。録音を送信させたくない場合は、「入力のみ」を選んでください。';
$string['speakingoff'] = '入力のみ';
$string['speakingon'] = '話すか入力する';
$string['speakinstead'] = '話す';
$string['speakok'] = 'わかりました';
$string['typeinstead'] = '代わりに入力する';
$string['typesentence'] = '文全体を入力してください';
$string['wordcount'] = 'これ、何て言う：1回の文の数';
$string['wordstorevise'] = 'もう一度復習する単語';
$string['wrong'] = '正しい文：';
$string['youranswer'] = 'あなたの答え：{$a}';
