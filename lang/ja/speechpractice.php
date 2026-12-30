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

$string['adultsonly'] = '利用者は全員18歳以上である';
$string['adultsonly_desc'] = 'Gemini API の規約では、18歳未満の利用が認められていません。この項目を確認するまで、発音の採点は動作しません。';
$string['allowaudiostorage'] = '合成音声を保存する';
$string['allowaudiostorage_desc'] = '合成音声の保存が契約で明示的に認められている場合のみ有効にしてください。無効にすると、保存済みの音声は削除されます。';
$string['allowpagereuse'] = '開いているページ内で音声を再利用する';
$string['allowpagereuse_desc'] = '契約で認められている場合のみ有効にしてください。無効の場合は、再生のたびに音声を合成します。';
$string['busy'] = '音声サービスが混み合っています。もう一度お試しください。';
$string['cachedef_voices'] = 'speechCloud の契約で利用できる話者';
$string['duedate'] = '締切日時';
$string['duedate_help'] = 'この日時を過ぎると、学習者は提出できません。';
$string['errorscale'] = '評価尺度には対応していません。評点または「なし」を選択してください。';
$string['gatewaytoken'] = 'AI Gateway のトークン';
$string['gatewaytoken_desc'] = '認証付きのゲートウェイを使用してください。';
$string['gatewayurl'] = 'AI Gateway の URL';
$string['gatewayurl_desc'] = '例: https://gateway.ai.cloudflare.com/v1/アカウントID/ゲートウェイ名';
$string['geminikey'] = 'Gemini API のキー';
$string['geminikey_desc'] = 'サーバ内だけで使用し、ブラウザには送信しません。';
$string['geminimodel'] = 'Gemini のモデル';
$string['geminimodel_desc'] = '音声入力に対応したモデルを指定してください。';
$string['maxattempts'] = '1問あたりの受験回数';
$string['maxattempts_help'] = '無音や別の文のため採点できなかった録音は、回数に数えません。';
$string['modulename'] = '発音練習';
$string['modulename_help'] = 'お手本の音声を聞き、書き取りや発音の録音を行う活動です。録音は外部の AI サービスが単語ごとに採点し、教員が許可した回数まで録り直せます。';
$string['modulenameplural'] = '発音練習';
$string['name'] = '活動名';
$string['noinstances'] = 'このコースには発音練習がありません。';
$string['notconfigured'] = 'speechCloud が設定されていません。サイト管理者にお問い合わせください。';
$string['pluginadministration'] = '発音練習の管理';
$string['pluginname'] = '発音練習';
$string['retentiondays'] = '録音の保存日数';
$string['retentiondays_desc'] = '保存日数を過ぎた録音は毎日削除します。点数と講評は残ります。0 の場合は削除しません。';
$string['settingsassessment'] = '発音の採点(Cloudflare AI Gateway 経由の Gemini)';
$string['settingsassessment_desc'] = '録音とお手本のテキストをこれらのサービスに送信します。氏名、ユーザ ID、コース名は送信しません。無料枠では送信内容が Google の製品改善に使用されることがあるため、Gemini API の有料枠を使用してください。';
$string['settingsspeech'] = '音声合成(ReadSpeaker speechCloud)';
$string['settingsspeech_desc'] = 'speechCloud の契約が別途必要です。';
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
$string['unlimited'] = '無制限';
$string['voiceunavailable'] = 'この話者は利用できなくなりました。別の話者を選択するよう教員に依頼してください。';
