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

$string['additem'] = 'Add an item';
$string['adultsonly'] = 'All users are 18 or older';
$string['adultsonly_desc'] = 'The Gemini API terms do not allow use by people under 18. Pronunciation scoring stays off until you confirm this.';
$string['allowaudiostorage'] = 'Store generated speech';
$string['allowaudiostorage_desc'] = 'Enable this only if your contract explicitly allows storing generated speech. When disabled, stored speech is deleted.';
$string['allowpagereuse'] = 'Reuse speech within an open page';
$string['allowpagereuse_desc'] = 'Enable this only if your contract allows it. When disabled, every playback generates the speech again.';
$string['answerednote'] = 'Learners have already answered this item, so its type, text and language are fixed. To change them, duplicate the item.';
$string['assessfailed'] = 'The recording could not be scored. It has been kept, and you can have it scored again.';
$string['assessinvalid'] = 'The AI gave an answer that could not be used. Your recording has been kept, and you can have it scored again.';
$string['assessnotconfigured'] = 'Pronunciation scoring is not set up. Ask your site administrator.';
$string['assesstimeout'] = 'Scoring took too long. Your recording has been kept, and you can have it scored again.';
$string['busy'] = 'The speech service is busy. Please try again.';
$string['cachedef_voices'] = 'Voices of the speechCloud contract';
$string['confirmdelete'] = 'Delete "{$a}"?';
$string['confirmdeleteanswered'] = 'Delete "{$a}"? Learners\' answers, recordings and scores for this item are deleted too.';
$string['content'] = 'Text';
$string['deleteitem'] = 'Delete item {$a}';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'Learners cannot submit after this time.';
$string['duplicateitem'] = 'Duplicate item {$a}';
$string['edititem'] = 'Edit item {$a}';
$string['edititemheading'] = 'Edit item';
$string['edititems'] = 'Edit items';
$string['erroranswered'] = 'This item has answers, so its type, text and language cannot be changed. Duplicate it instead.';
$string['errormixedonlylisten'] = 'Several voices can only be used in items of the type "Listen".';
$string['errornowords'] = 'The text has no words to speak.';
$string['errorscale'] = 'Scales are not supported. Choose points or no grade.';
$string['errortoolong'] = 'The text is too long. The limit is {$a} characters.';
$string['errortype'] = 'Choose a type.';
$string['errorunknownvoice'] = 'These voices are not available: {$a}';
$string['gatewaytoken'] = 'AI Gateway token';
$string['gatewaytoken_desc'] = 'Use an authenticated gateway.';
$string['gatewayurl'] = 'AI Gateway address';
$string['gatewayurl_desc'] = 'For example https://gateway.ai.cloudflare.com/v1/ACCOUNT/GATEWAY';
$string['geminikey'] = 'Gemini API key';
$string['geminikey_desc'] = 'Used only on the server and never sent to browsers.';
$string['geminimodel'] = 'Gemini model';
$string['geminimodel_desc'] = 'A model that accepts audio input.';
$string['genderf'] = 'female';
$string['genderm'] = 'male';
$string['hint'] = 'Hint';
$string['hint_help'] = 'Optional. Shown with the item, for example a translation.';
$string['items'] = 'Items';
$string['maxattempts'] = 'Attempts allowed per item';
$string['maxattempts_help'] = 'Recordings that could not be marked because they were silent or did not match the text are not counted.';
$string['mixedinsert'] = 'Insert';
$string['mixedsample'] = 'text';
$string['mixedvoice'] = 'Phrase in another voice';
$string['mixedvoice_help'] = 'Select part of the text, choose a voice and insert. The marked part is spoken by that voice, so an explanation in one language can contain examples in another.';
$string['modulename'] = 'Speech practice';
$string['modulename_help'] = 'Learners listen to model speech, take dictation and record their own pronunciation. Recordings are scored word by word by an external AI service, and learners can record again as often as you allow.';
$string['modulenameplural'] = 'Speech practice activities';
$string['moveitemdown'] = 'Move item {$a} down';
$string['moveitemup'] = 'Move item {$a} up';
$string['name'] = 'Activity name';
$string['noinstances'] = 'There are no speech practice activities in this course.';
$string['noitems'] = 'There are no items yet.';
$string['notconfigured'] = 'speechCloud is not set up. Ask your site administrator.';
$string['pluginadministration'] = 'Speech practice administration';
$string['pluginname'] = 'Speech practice';
$string['preview'] = 'Preview';
$string['previewitem'] = 'Preview item {$a}';
$string['results'] = 'Results';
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
$string['type'] = 'Type';
$string['type_help'] = 'Listen: learners only play the text. Dictation: learners write what they hear. Pronunciation: learners record themselves and an AI scores the recording.';
$string['typedictation'] = 'Dictation';
$string['typelisten'] = 'Listen';
$string['typepronunciation'] = 'Pronunciation';
$string['unlimited'] = 'Unlimited';
$string['voice'] = 'Language and voice';
$string['voicelabel'] = '{$a->name} ({$a->gender})';
$string['voicemissing'] = '{$a} (no longer available)';
$string['voicesfailed'] = 'The list of voices could not be loaded. {$a}';
$string['voiceunavailable'] = 'This voice is no longer available. Ask your teacher to choose another voice.';
