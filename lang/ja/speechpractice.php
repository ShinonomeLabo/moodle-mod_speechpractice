<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Japanese strings.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = '問題を追加';
$string['adultsonly'] = '利用者は全員18歳以上である';
$string['adultsonly_desc'] = 'Gemini API の規約では、18歳未満の利用が認められていません。この項目を確認するまで、発音の採点は動作しません。';
$string['aiestimate'] = 'AI による目安';
$string['allowaudiostorage'] = '合成音声を保存する';
$string['allowaudiostorage_desc'] = '合成音声の保存が契約で明示的に認められている場合のみ有効にしてください。無効にすると、保存済みの音声は削除されます。';
$string['allowpagereuse'] = '開いているページ内で音声を再利用する';
$string['allowpagereuse_desc'] = '契約で認められている場合のみ有効にしてください。無効の場合は、再生のたびに音声を合成します。';
$string['answerednote'] = '解答済みの学習者がいるため、種類、テキスト、言語は変更できません。変更する場合は、この問題を複製してください。';
$string['assessagain'] = 'この録音を採点する';
$string['assessfailed'] = '録音を採点できませんでした。録音は保存されており、再採点できます。';
$string['assessinvalid'] = 'AI の回答を利用できませんでした。録音は保存されており、再採点できます。';
$string['assessnotconfigured'] = '発音の採点が設定されていません。サイト管理者にお問い合わせください。';
$string['assesstimeout'] = '採点に時間がかかりすぎたため中断しました。録音は保存されており、再採点できます。';
$string['attemptcount'] = '{$a} 回';
$string['attemptsleft'] = '残りの受験回数:';
$string['backtoresults'] = '結果一覧に戻る';
$string['bestscore'] = '最高点 {$a} 点';
$string['busy'] = '音声サービスが混み合っています。もう一度お試しください。';
$string['cachedef_voices'] = 'speechCloud の契約で利用できる話者';
$string['comparison'] = '正解との違い';
$string['confirmdelete'] = '「{$a}」を削除しますか?';
$string['confirmdeleteanswered'] = '「{$a}」を削除しますか? この問題に対する学習者の解答、録音、点数も削除されます。';
$string['connectionfailed'] = 'サーバに接続できませんでした。通信状態を確認し、もう一度実行してください。';
$string['consentdecline'] = '同意しない場合も、再生とディクテーションは利用できます。発音の問題は成績の計算から除外します。';
$string['consentdeclined'] = '録音の送信に同意していないため、発音の問題は成績の計算から除外しています。';
$string['consentheading'] = '録音の前に';
$string['consentno'] = '同意しません';
$string['consentnoretention'] = '録音は、この活動が削除されるまでこのサイトに保存します。';
$string['consentretention'] = '録音はこのサイトに {$a} 日間保存し、その後削除します。';
$string['consenttext'] = '録音とお手本のテキストを、採点のため外部の AI サービス(Cloudflare 経由の Google Gemini)に送信します。氏名は送信しません。同意すると、18歳以上であることも確認したものとします。';
$string['consentwithdraw'] = '同意を取り消す';
$string['consentyes'] = '18歳以上であり、同意します';
$string['content'] = 'テキスト';
$string['deleteitem'] = '問題 {$a} を削除';
$string['dictationagain'] = 'もう一度解答する';
$string['dictationlabel'] = '聞き取った内容を入力してください';
$string['dictationsubmit'] = '解答する';
$string['diffextra'] = '余分:';
$string['difflegend'] = '取り消し線は余分な語、下線は不足している語です。';
$string['diffmissing'] = '不足:';
$string['duedate'] = '締切日時';
$string['duedate_help'] = 'この日時を過ぎると、学習者は提出できません。';
$string['duplicateitem'] = '問題 {$a} を複製';
$string['edititem'] = '問題 {$a} を編集';
$string['edititemheading'] = '問題の編集';
$string['edititems'] = '問題の編集';
$string['erroranswered'] = '解答があるため、種類、テキスト、言語は変更できません。複製して作成してください。';
$string['errorconsent'] = '録音を AI サービスに送信することに同意していません。';
$string['errorduedate'] = '締切日時を過ぎています。';
$string['errorempty'] = '聞き取った内容を入力してください。';
$string['errormaxattempts'] = 'この問題の受験回数の上限に達しました。';
$string['errormixedonlylisten'] = '複数の話者を使用できるのは「聞くだけ」の問題のみです。';
$string['errornowords'] = '読み上げる単語がありません。';
$string['errorrecording'] = '録音を利用できません。もう一度録音してください。';
$string['errorsaving'] = 'この問題の別の解答を保存しています。しばらく待ってからもう一度お試しください。';
$string['errorscale'] = '評価尺度には対応していません。評点または「なし」を選択してください。';
$string['errortoolong'] = 'テキストが長すぎます。{$a} 文字以内で入力してください。';
$string['errortype'] = '種類を選択してください。';
$string['errorunknownvoice'] = '次の話者は利用できません: {$a}';
$string['eventattemptsubmitted'] = '解答の提出';
$string['gatewaytoken'] = 'AI Gateway のトークン';
$string['gatewaytoken_desc'] = '認証付きのゲートウェイを使用してください。';
$string['gatewayurl'] = 'AI Gateway の URL';
$string['gatewayurl_desc'] = '例: https://gateway.ai.cloudflare.com/v1/アカウントID/ゲートウェイ名';
$string['geminikey'] = 'Gemini API のキー';
$string['geminikey_desc'] = 'サーバ内だけで使用し、ブラウザには送信しません。';
$string['geminimodel'] = 'Gemini のモデル';
$string['geminimodel_desc'] = '音声入力に対応したモデルを指定してください。';
$string['genderf'] = '女性';
$string['genderm'] = '男性';
$string['hint'] = 'ヒント';
$string['hint_help'] = '任意です。日本語訳など、問題と一緒に表示する文を入力します。';
$string['itemorder'] = '学習者には、この順番で表示します。';
$string['itemposition'] = '問題';
$string['items'] = '問題';
$string['learner'] = '学習者';
$string['maxattempts'] = '1問あたりの受験回数';
$string['maxattempts_help'] = '無音や別の文のため採点できなかった録音は、回数に数えません。';
$string['micdenied'] = 'マイクの使用が許可されていません。ブラウザの設定で許可してから、もう一度お試しください。お手本の再生は利用できます。';
$string['micfailed'] = '録音を開始できませんでした。マイクを使用中の他のアプリを終了してから、もう一度お試しください。';
$string['micmissing'] = 'マイクが見つかりません。接続してから、もう一度お試しください。お手本の再生は利用できます。';
$string['micunsupported'] = 'このブラウザでは録音できません。最新のブラウザで、https のアドレスから開いてください。お手本の再生は利用できます。';
$string['mixedinsert'] = '挿入';
$string['mixedsample'] = 'テキスト';
$string['mixedvoice'] = '別の話者で読むフレーズ';
$string['mixedvoice_help'] = 'テキストの一部を選択し、話者を選んで挿入します。囲んだ部分だけを別の話者が読むため、解説文の中に他の言語の例文を入れられます。';
$string['modelanswer'] = '正解';
$string['modulename'] = '発音練習';
$string['modulename_help'] = 'お手本の音声を聞き、書き取りや発音の録音を行う活動です。録音は外部の AI サービスが単語ごとに採点し、教員が許可した回数まで録り直せます。';
$string['modulenameplural'] = '発音練習';
$string['moveitemdown'] = '問題 {$a} を下へ移動';
$string['moveitemup'] = '問題 {$a} を上へ移動';
$string['name'] = '活動名';
$string['nextitem'] = '次の問題';
$string['noattempts'] = '未実施';
$string['noinstances'] = 'このコースには発音練習がありません。';
$string['noitems'] = '問題はまだありません。';
$string['nolearners'] = '表示する学習者がいません。';
$string['notconfigured'] = 'speechCloud が設定されていません。サイト管理者にお問い合わせください。';
$string['playmodel'] = 'お手本を再生';
$string['playrecording'] = '自分の録音';
$string['playslow'] = 'ゆっくり再生';
$string['playword'] = 'お手本の {$a}';
$string['pluginadministration'] = '発音練習の管理';
$string['pluginname'] = '発音練習';
$string['points'] = '点';
$string['preview'] = '試聴';
$string['previewitem'] = '問題 {$a} を試聴';
$string['previousitem'] = '前の問題';
$string['privacy:attempts'] = '解答';
$string['privacy:metadata:attempts'] = '問題に対する解答。';
$string['privacy:metadata:attempts:response'] = '学習者が入力した内容。';
$string['privacy:metadata:attempts:result'] = '採点の詳細と講評。';
$string['privacy:metadata:attempts:score'] = '点数。';
$string['privacy:metadata:attempts:state'] = '採点の状態。';
$string['privacy:metadata:attempts:timecreated'] = '提出日時。';
$string['privacy:metadata:attempts:userid'] = '学習者。';
$string['privacy:metadata:consents'] = '録音を外部の AI サービスに送信することへの同意の記録。';
$string['privacy:metadata:consents:granted'] = '同意の有無。';
$string['privacy:metadata:consents:timemodified'] = '決定した日時。';
$string['privacy:metadata:consents:userid'] = '学習者。';
$string['privacy:metadata:files'] = '録音はファイルとして保存します。';
$string['privacy:metadata:gemini'] = '録音は Cloudflare AI Gateway を経由して Google Gemini が採点します。氏名と ID は送信しません。';
$string['privacy:metadata:gemini:lang'] = 'テキストの言語と講評の言語。';
$string['privacy:metadata:gemini:recording'] = '学習者の音声。';
$string['privacy:metadata:gemini:text'] = 'お手本のテキスト。';
$string['privacy:metadata:speechcloud'] = 'お手本のテキストを音声合成のため ReadSpeaker speechCloud に送信します。学習者の情報は送信しません。';
$string['privacy:metadata:speechcloud:text'] = 'お手本のテキスト。';
$string['record'] = '● 録音する';
$string['recordagain'] = '● 録り直す';
$string['recordcountdown'] = '残り {$a} 秒で自動停止します。';
$string['recordinggone'] = '録音が削除されているため、採点できません。';
$string['recordstop'] = '■ 停止する';
$string['rejecteddifferent'] = 'お手本と異なる内容のため、採点していません。録り直してください。受験回数には数えません。';
$string['rejectedsilent'] = '音声を確認できなかったため、採点していません。マイクを確認して録り直してください。受験回数には数えません。';
$string['reportexcluded'] = '「同意なし」の問題と、採点待ちの録音しかない問題は、成績の計算に含めていません。';
$string['reportnote'] = '各問題の最高点を表示します。発音の点数は AI による目安です。';
$string['resend'] = 'もう一度送信する';
$string['resetanswers'] = 'すべての解答、録音、同意の記録を削除する';
$string['results'] = '結果';
$string['retentiondays'] = '録音の保存日数';
$string['retentiondays_desc'] = '保存日数を過ぎた録音は毎日削除します。点数と講評は残ります。0 の場合は削除しません。';
$string['sendfailed'] = '録音を送信できませんでした。録音はこの画面に残っています。接続を確認して、もう一度送信してください。';
$string['settingsassessment'] = '発音の採点(Cloudflare AI Gateway 経由の Gemini)';
$string['settingsassessment_desc'] = '録音とお手本のテキストをこれらのサービスに送信します。氏名、ユーザ ID、コース名は送信しません。無料枠では送信内容が Google の製品改善に使用されることがあるため、Gemini API の有料枠を使用してください。';
$string['settingsspeech'] = '音声合成(ReadSpeaker speechCloud)';
$string['settingsspeech_desc'] = 'speechCloud の契約が別途必要です。';
$string['shadowing'] = 'お手本と同時に録音する(イヤホンを使用)';
$string['shadowstopped'] = 'お手本の再生が中断されたため、録音を開始しませんでした。もう一度実行してください。';
$string['soundheard'] = '/{$a->expected}/ が /{$a->heard}/ に聞こえます。';
$string['speechcloudkey'] = 'speechCloud のキー';
$string['speechcloudkey_desc'] = 'サーバ内だけで使用し、ブラウザには送信しません。';
$string['speechcloudslots'] = '同時接続数';
$string['speechcloudslots_desc'] = '契約で認められている接続数です。サイト全体で共有します。';
$string['speechcloudurl'] = 'speechCloud の URL';
$string['speechcloudurl_desc'] = '契約時に案内された API の URL です。末尾は /a/speak です。';
$string['speechfailed'] = '音声を再生できませんでした。もう一度お試しください。';
$string['speechpractice:addinstance'] = '発音練習を追加する';
$string['speechpractice:manageitems'] = '教材を編集する';
$string['speechpractice:submit'] = '解答と録音を提出する';
$string['speechpractice:view'] = '発音練習を閲覧する';
$string['speechpractice:viewreports'] = '学習者の結果と録音を閲覧する';
$string['statepending'] = 'この録音は採点待ちです。';
$string['statusdeclined'] = '同意なし';
$string['statusrecording'] = '録音中です';
$string['statussaved'] = '完了しました。';
$string['statusscoring'] = '採点しています…';
$string['statussending'] = '録音を保存しています…';
$string['statuswaiting'] = '採点待ち';
$string['taskassess'] = '採点待ちの録音の採点';
$string['taskdelete'] = '古い録音の削除';
$string['testassessmentok'] = '接続できました。AI が音声を受け付け、想定した形式で応答しました。';
$string['testback'] = '設定に戻る';
$string['testconnection'] = '接続テスト';
$string['testconnection_intro'] = '保存済みの設定を使用します。ごく短い音声を1回合成し、1秒間の無音を AI に送信します。各サービスの利用料金が発生する場合があります。';
$string['testopen'] = '両サービスへの接続を確認する';
$string['testrun'] = 'テストを実行';
$string['testspeechok'] = '接続できました。利用できる話者の数: {$a}';
$string['type'] = '種類';
$string['type_help'] = '「聞くだけ」は再生のみを行います。「ディクテーション」は聞いた文を入力します。「発音」は録音を AI が採点します。';
$string['typedictation'] = 'ディクテーション';
$string['typelisten'] = '再生のみ';
$string['typepronunciation'] = '発音';
$string['unlimited'] = '無制限';
$string['viewonly'] = 'この問題の閲覧はできますが、解答できるのは学習者のみです。';
$string['voice'] = '言語・話者';
$string['voicelabel'] = '{$a->name}({$a->gender})';
$string['voicemissing'] = '{$a}(利用できません)';
$string['voicesfailed'] = '話者の一覧を取得できませんでした。{$a}';
$string['voiceunavailable'] = 'この話者は利用できなくなりました。別の話者を選択するよう教員に依頼してください。';
$string['wordmissing'] = '(発音なし)';
$string['youranswer'] = 'あなたの解答';
