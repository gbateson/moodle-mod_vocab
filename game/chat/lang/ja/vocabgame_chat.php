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
 * Japanese strings for the "Chat" game.
 *
 * @package    vocabgame_chat
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ai'] = 'AI';
$string['aimistakes'] = 'AIは間違えることがあります。おかしいと思ったら、先生に聞いてください。';
$string['cachedef_voice'] = '音声会話でのAIのメッセージの音声';
$string['cannotlisten'] = 'ブラウザが音声をテキストに変換できない、マイクが許可されていないなどの理由で、ここでは音声入力を使えません。AIの声を聞いて、返事は入力してください。';
$string['checkhint'] = 'これで合っていますか？直すか、もう一度話すことができます。よければ送信してください。';
$string['conversation'] = '会話';
$string['errornoanswer'] = 'AIから返事がありませんでした。会話は保存されています。今すぐ、または後でもう一度試してください。';
$string['feedbackglosslang'] = '学生の言語';
$string['feedbacklang'] = 'チャット：コメントの言語';
$string['feedbackwordlang'] = '学習中の言語';
$string['finish'] = '終了して結果を見る';
$string['hidetext'] = 'チャット：最初はAIのテキストを隠す';
$string['hidetext_help'] = '音声会話では、実際の会話と同じように、最初はAIの声だけが聞こえます。学生は必要なときに各メッセージのテキストを表示できます。最後にすべてのテキストが表示されます。';
$string['intro'] = '役を演じるAIと会話しましょう。メッセージの中ですべての単語を使ってみてください。その他の間違いは気にしなくて大丈夫です。最後に、各単語の使い方についてAIがコメントします。';
$string['level'] = 'チャット：AIが使う言葉のレベル';
$string['listening'] = '聞いています…（停止）';
$string['materiallevel'] = 'チャット：作成する定義のレベル';
$string['materialprompt'] = 'チャット：項目を作成するプロンプト';
$string['materialprompt_help'] = '定義や例文のない単語について、教師はAIを使ってバックグラウンドで作成できます。これは、AIプロンプトライブラリの中で使用されるプロンプトです。新しい項目は下書きで、辞書ツールで承認されると学生に表示されます。';
$string['materialprovider'] = 'チャット：項目を作成するAI';
$string['mode'] = 'チャット：話すか入力するか';
$string['mode_help'] = '音声会話では、学生はAIの声を聞き、話して答えます。送信する前にテキストを確認して直すことができ、話せないときは入力できます。AIに送信され保存されるのはテキストだけなので、発音は評価されません。

音声はブラウザがテキストに変換します。そのため、録音をブラウザの開発元（GoogleやAppleなど）に送信するブラウザもあります。学生には最初の録音の前に知らせます。';
$string['modechoice'] = '学生が選ぶ';
$string['modespoken'] = '話す';
$string['modetyped'] = '入力する';
$string['newchat'] = '別の会話を始める';
$string['nothingheard'] = '何も聞こえませんでした。もう一度試すか、入力してください。';
$string['pluginname'] = 'チャット';
$string['pluginname_help'] = '学生は、カフェの店員などの役を演じるAIと短い会話をし、メッセージの中で単語を使います。最後に、各単語の使い方についてAIがコメントし、アドバイスをします。

学生と共有されているAIブリッジのプロバイダが必要です。メッセージが6つの会話には、AIへのリクエストが約7回（AIが自然な声で話す場合は約14回）必要です。教師はレポートで会話を読むことができます。';
$string['policystart'] = '会話を始めると、このポリシーに同意したことになります。';
$string['privacy:metadata'] = '「チャット」ゲーム自体は個人データを保存しません。会話を含む受験と進捗は単語活動によって保存されます。メッセージはAIブリッジによってAIプロバイダに送信されます。';
$string['privacynote'] = 'あなたのメッセージは、名前を付けずにAIサービスに送信されます。先生も読むことができます。氏名や住所などの個人情報は書かないでください。';
$string['problemdisabled'] = 'AIブリッジが無効になっているため、学生はこのゲームをプレイできません。';
$string['problemdrafts'] = 'これらの単語の辞書項目のうち{$a->count}件は下書きのため、学生には表示されません。<a href="{$a->url}">確認して承認する</a>';
$string['problemnoproviders'] = 'ここで学生と共有されているテキスト用のAIプロバイダがないため、学生はこのゲームをプレイできません。';
$string['problemprovider'] = 'このゲームのAIプロバイダは無効になっているか、ここでは学生と共有されなくなりました。別のプロバイダを選んでください。';
$string['problemvoice'] = 'このゲームで話すAIは無効になっているか、ここでは学生と共有されなくなりました。代わりにブラウザが話します。';
$string['provider'] = 'チャット：AIプロバイダ';
$string['provider_help'] = '学生が会話するAIです。学生と共有されていて、ファイルを必要としないプロバイダだけが表示されます。リクエストは学生ごとに送信されるため、AIブリッジのユーザごとの制限が適用されます。';
$string['reportspoken'] = 'これは音声会話です。ブラウザが音声をテキストに変換したため、聞き間違いがあるかもしれません。';
$string['results'] = '単語の使い方';
$string['returntoactivity'] = '活動に戻る';
$string['send'] = '送信';
$string['showtext'] = 'テキストを表示';
$string['situations'] = 'チャット：場面';
$string['situations_help'] = '会話の場面を1行に1つずつ入力します。例：「学生は混んでいるカフェで昼食を注文します。あなたは店員です。」会話ごとに1つが使われます。空の場合は、単語に合う場面をAIが選びます。';
$string['speak'] = '話す';
$string['speakhint'] = 'ボタンを押して話すか、メッセージを入力してください。';
$string['speakok'] = 'わかりました';
$string['speechnote'] = '音声をテキストに変換するため、ブラウザは録音をその開発元（GoogleやAppleなど）に送信することがあります。このサイトが受け取るのはテキストだけです。送信したくない場合は、入力することもできます。';
$string['start'] = '始める';
$string['startspeaking'] = '話して始める';
$string['starttyping'] = '入力して始める';
$string['tips'] = 'アドバイス';
$string['tryagain'] = 'もう一度試す';
$string['turns'] = 'チャット：学生のメッセージ数';
$string['turns_help'] = '1回の会話で学生が送信できるメッセージの数です。学生は途中で終了することもできます。メッセージごとにAIへのリクエストが1回必要です。';
$string['turnsleft'] = '残りのメッセージ：{$a}';
$string['usewords'] = '会話の中でこれらの単語を使いましょう：';
$string['verdictnearly'] = 'おしい';
$string['verdictright'] = '正しい';
$string['verdictunused'] = '使っていません';
$string['verdictwrong'] = 'まだ正しくありません';
$string['voice'] = 'チャット：AIの声';
$string['voice_help'] = '音声会話での声です。AIの音声プロバイダの声は自然ですが、AIのメッセージごとにAIへのリクエストがもう1回必要です。学生と共有されているプロバイダだけが表示されます。ブラウザの声は無料ですが、自然さでは劣ります。プロバイダから返事がない場合にも使われます。';
$string['voicebrowser'] = 'ブラウザの声（無料）';
$string['waiting'] = '少しお待ちください…';
$string['wordcount'] = 'チャット：1回の会話の単語数';
$string['wordused'] = '（使いました）';
$string['you'] = 'あなた';
$string['yourmessage'] = 'あなたのメッセージ';
