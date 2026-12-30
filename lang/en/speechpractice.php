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
 * English strings.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['adultsonly'] = 'All users are 18 or older';
$string['adultsonly_desc'] = 'The Gemini API terms do not allow use by people under 18. Pronunciation scoring stays off until you confirm this.';
$string['allowaudiostorage'] = 'Store generated speech';
$string['allowaudiostorage_desc'] = 'Enable this only if your contract explicitly allows storing generated speech. When disabled, stored speech is deleted.';
$string['allowpagereuse'] = 'Reuse speech within an open page';
$string['allowpagereuse_desc'] = 'Enable this only if your contract allows it. When disabled, every playback generates the speech again.';
$string['busy'] = 'The speech service is busy. Please try again.';
$string['cachedef_voices'] = 'Voices of the speechCloud contract';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'Learners cannot submit after this time.';
$string['errorscale'] = 'Scales are not supported. Choose points or no grade.';
$string['gatewaytoken'] = 'AI Gateway token';
$string['gatewaytoken_desc'] = 'Use an authenticated gateway.';
$string['gatewayurl'] = 'AI Gateway address';
$string['gatewayurl_desc'] = 'For example https://gateway.ai.cloudflare.com/v1/ACCOUNT/GATEWAY';
$string['geminikey'] = 'Gemini API key';
$string['geminikey_desc'] = 'Used only on the server and never sent to browsers.';
$string['geminimodel'] = 'Gemini model';
$string['geminimodel_desc'] = 'A model that accepts audio input.';
$string['maxattempts'] = 'Attempts allowed per item';
$string['maxattempts_help'] = 'Recordings that could not be marked because they were silent or did not match the text are not counted.';
$string['modulename'] = 'Speech practice';
$string['modulename_help'] = 'Learners listen to model speech, take dictation and record their own pronunciation. Recordings are scored word by word by an external AI service, and learners can record again as often as you allow.';
$string['modulenameplural'] = 'Speech practice activities';
$string['name'] = 'Activity name';
$string['noinstances'] = 'There are no speech practice activities in this course.';
$string['notconfigured'] = 'speechCloud is not set up. Ask your site administrator.';
$string['pluginadministration'] = 'Speech practice administration';
$string['pluginname'] = 'Speech practice';
$string['retentiondays'] = 'Days to keep recordings';
$string['retentiondays_desc'] = 'Older recordings are deleted every day. Scores and comments are kept. 0 keeps recordings for ever.';
$string['settingsassessment'] = 'Pronunciation scoring (Gemini through Cloudflare AI Gateway)';
$string['settingsassessment_desc'] = 'Recordings and the model text are sent to these services. Names, user ids and course names are not sent. Use a paid Gemini API plan, because content sent on the free plan may be used to improve Google products.';
$string['settingsspeech'] = 'Speech (ReadSpeaker speechCloud)';
$string['settingsspeech_desc'] = 'You need your own speechCloud contract.';
$string['speechcloudkey'] = 'speechCloud key';
$string['speechcloudkey_desc'] = 'Used only on the server and never sent to browsers.';
$string['speechcloudslots'] = 'Simultaneous connections';
$string['speechcloudslots_desc'] = 'The number of connections your contract allows, shared by the whole site.';
$string['speechcloudurl'] = 'speechCloud address';
$string['speechcloudurl_desc'] = 'The API address from your contract, ending in /a/speak.';
$string['speechfailed'] = 'The speech could not be played. Please try again.';
$string['speechpractice:addinstance'] = 'Add a speech practice activity';
$string['speechpractice:manageitems'] = 'Edit practice items';
$string['speechpractice:submit'] = 'Submit answers and recordings';
$string['speechpractice:view'] = 'View a speech practice activity';
$string['speechpractice:viewreports'] = 'View learner results and recordings';
$string['unlimited'] = 'Unlimited';
$string['voiceunavailable'] = 'This voice is no longer available. Ask your teacher to choose another voice.';
