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
 * Japanese strings for the "Talk" game.
 *
 * @package    vocabgame_talk
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ai'] = 'AI';
$string['aimistakes'] = 'AIは間違えることがあります。おかしいと思ったら、先生に聞いてください。';
$string['allowmicrophone'] = 'ブラウザに聞かれたら、マイクを許可してください。';
$string['bestcounts'] = '同じ会話にもう一度挑戦しました。各単語は一番良い結果が使われます。';
$string['better'] = 'あなたの文と、もっと良い言い方';
$string['connecting'] = 'AIに接続しています…';
$string['conversation'] = '会話';
$string['ending'] = '会話を終了しています…';
$string['errorbrowser'] = 'このブラウザではライブ会話ができないか、ページが安全（https）ではありません。別のブラウザを使ってください。';
$string['errorconnection'] = 'AIに接続できないか、接続が切れました。ライブ会話をブロックしているネットワークもあります。もう一度試すか、別のネットワークを使ってください。';
$string['errormicrophone'] = 'マイクを使えません。マイクがあること、このサイトに許可されていることを確認して、もう一度試してください。';
$string['errornoanswer'] = 'AIから返事がありませんでした。何も失われていません。今すぐ、または後でもう一度試してください。';
$string['errornothingsaid'] = 'あなたの声が聞こえませんでした。マイクを確認して、もう一度試してください。';
$string['errorsound'] = 'AIの音声を再生できません。スピーカーやヘッドホンを確認してください。';
$string['feedbackglosslang'] = '学生の言語';
$string['feedbacklang'] = 'トーク：コメントの言語';
$string['feedbackwordlang'] = '学習中の言語';
$string['getresults'] = '結果を見る';
$string['hidetext'] = 'トーク：最初はテキストを隠す';
$string['hidetext_help'] = '学生は会話中に、話された内容のテキストを表示したり隠したりできます。最初に隠しておくと、実際の会話のようによく聞くようになります。最後にすべて読むことができます。';
$string['hidetextnow'] = 'テキストを隠す';
$string['intro'] = 'AIと電話のように、最大{$a}話しましょう。すべての単語を使ってみてください。単語を習得したかどうかは、これらの単語だけで決まります。その他の間違いは気にしなくて大丈夫ですが、最後にアドバイスがもらえます。';
$string['lasttime'] = '前回';
$string['level'] = 'トーク：AIが使う言葉のレベル';
$string['liveprovider'] = 'トーク：会話をするAI';
$string['liveprovider_help'] = '学生が会話するAIです。AIブリッジのライブ会話プロバイダのうち、学生と共有されているものだけが表示されます。ライブ会話の料金は分単位です。学生が1日に話せる時間は、AIブリッジの設定で制限されます。';
$string['materiallevel'] = 'トーク：作成する定義のレベル';
$string['materialprompt'] = 'トーク：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'トーク：項目を作成するAI';
$string['missed'] = '次回使いたい単語';
$string['nearlyover'] = 'もうすぐ会話が終わります。言いたいことを最後まで話してください。';
$string['newtalk'] = '別の会話を始める';
$string['notimelefttoday'] = '今日のライブ会話の時間を使い切りました。明日また来てください。';
$string['pluginname'] = 'トーク';
$string['pluginname_help'] = '学生は電話のように、AIとリアルタイムで話します。AIは友達や店員などの役を演じ、学生が単語を使うように会話を導きます。残り時間はバーで表示されます。最後に、語彙・文法・会話・流れの点数とアドバイスがもらえます。同じ会話にもう一度挑戦でき、一番良い結果が使われます。単語を習得したかどうかは、単語の使い方だけで決まります。

AIブリッジのライブ会話プロバイダ（分単位の料金）と、会話の準備と評価に2回のリクエストを使うテキスト用プロバイダが必要です。どちらも学生と共有されている必要があります。学生にはマイクが必要です。教師はレポートで会話を読むことができます。';
$string['policystart'] = '会話を始めると、このポリシーに同意したことになります。';
$string['privacy:metadata'] = '「トーク」ゲーム自体は個人データを保存しません。会話を含む受験と進捗は単語活動によって保存されます。学生の声はAIブリッジを通してライブ会話プロバイダに、会話のテキストはテキスト用プロバイダに送信されます。';
$string['privacynote'] = 'あなたの声は、名前を付けずにAIサービスに送信されます。このサイトは録音しませんが、会話のテキストを保存し、先生も読むことができます。氏名や住所などの個人情報は話さないでください。';
$string['problemdisabled'] = 'AIブリッジが無効になっているため、学生はこのゲームをプレイできません。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['problemlive'] = 'ここで学生と共有されているライブ会話用のAIプロバイダがないか、このゲームのプロバイダが無効になっているため、学生はこのゲームをプレイできません。AIブリッジで、プリセット「GPT-Live」を使ってプロバイダを追加できます。';
$string['problemnoproviders'] = 'ここで学生と共有されているテキスト用のAIプロバイダがないため、学生はこのゲームをプレイできません。';
$string['problemprovider'] = 'このゲームのAIプロバイダは無効になっているか、ここでは学生と共有されなくなりました。別のプロバイダを選んでください。';
$string['provider'] = 'トーク：評価するAI';
$string['provider_help'] = '会話を準備し、最後に会話のテキストを読んで点数とアドバイスを出すAIです。学生と共有されているテキスト用プロバイダだけが表示されます。';
$string['reportnote'] = 'これはライブ音声会話です（{$a}）。AIサービスが音声をテキストに変換したため、聞き間違いがあるかもしれません。';
$string['results'] = '会話の結果';
$string['returntoactivity'] = '活動に戻る';
$string['scoreconversation'] = '会話';
$string['scoreconversationinfo'] = '答えは合っていましたか？自分から話を広げたり、質問したりしましたか？';
$string['scoreflow'] = '流れ';
$string['scoreflowinfo'] = '話した量、文の長さ、答えるまでの時間。';
$string['scoregrammar'] = '文法';
$string['scoregrammarinfo'] = '文の正しさ。';
$string['scorevocabulary'] = '語彙';
$string['scorevocabularyinfo'] = '単語の使い方。';
$string['seconds'] = 'トーク：会話の長さ';
$string['seconds_help'] = '1回の会話の最大時間です。学生は途中で終了することもできます。終わる少し前に、AIがお別れのあいさつをします。

ライブ会話の料金は分単位です。学生が1日に話せる時間も、AIブリッジで制限されます。';
$string['showtext'] = 'テキストを表示';
$string['situations'] = 'トーク：場面';
$string['situations_help'] = '会話の場面を1行に1つずつ入力します。例：「友達同士が週末について話します。」会話ごとに1つが使われます。空の場合は、単語に合う場面をAIが選びます。';
$string['skip'] = '別の会話を始める';
$string['start'] = '始める';
$string['stop'] = '会話を終える';
$string['talk'] = '話し始める';
$string['talkhint'] = 'AIが先に話します。静かな場所で、ヘッドホンを使うのがおすすめです。わからないときは、もう一度言ってもらいましょう。';
$string['talknow'] = '接続しました。聞いてから、話しましょう。';
$string['then'] = '前回、そして今回';
$string['timeleft'] = '残り時間';
$string['timelefttoday'] = '今日話せる残り時間（分：秒）：{$a}';
$string['tryagain'] = 'もう一度挑戦する';
$string['usewords'] = '会話の中でこれらの単語を使いましょう：';
$string['verdictnearly'] = 'おしい';
$string['verdictright'] = '正しい';
$string['verdictunused'] = '使っていません';
$string['verdictwrong'] = 'まだ正しくありません';
$string['waiting'] = '少しお待ちください…';
$string['wordcount'] = 'トーク：1回の会話の単語数';
$string['wordsdecide'] = '単語を習得したかどうかは、これらの単語の使い方だけで決まります。他の点数は参考です。';
$string['wordused'] = '（使いました）';
$string['you'] = 'あなた';
$string['yourwords'] = '単語の使い方';
$string['youtalkto'] = '話す相手：';
