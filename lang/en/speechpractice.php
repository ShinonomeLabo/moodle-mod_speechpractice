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
$string['aiestimate'] = 'Estimated by AI';
$string['allowaudiostorage'] = 'Store generated speech';
$string['allowaudiostorage_desc'] = 'Enable this only if your contract explicitly allows storing generated speech. When disabled, stored speech is deleted.';
$string['allowpagereuse'] = 'Reuse speech within an open page';
$string['allowpagereuse_desc'] = 'Enable this only if your contract allows it. When disabled, every playback generates the speech again.';
$string['answerednote'] = 'Learners have already answered this item, so its type, text and language are fixed. To change them, duplicate the item.';
$string['assessagain'] = 'Score this recording';
$string['assessfailed'] = 'The recording could not be scored. It has been kept, and you can have it scored again.';
$string['assessinvalid'] = 'The AI gave an answer that could not be used. Your recording has been kept, and you can have it scored again.';
$string['assessnotconfigured'] = 'Pronunciation scoring is not set up. Ask your site administrator.';
$string['assesstimeout'] = 'Scoring took too long. Your recording has been kept, and you can have it scored again.';
$string['attemptcount'] = 'Attempts: {$a}';
$string['attemptsleft'] = 'Attempts left:';
$string['backtoresults'] = 'Back to all results';
$string['bestscore'] = 'Best score: {$a}';
$string['busy'] = 'The speech service is busy. Please try again.';
$string['cachedef_voices'] = 'Voices of the speechCloud contract';
$string['comparison'] = 'Differences';
$string['confirmdelete'] = 'Delete "{$a}"?';
$string['confirmdeleteanswered'] = 'Delete "{$a}"? Learners\' answers, recordings and scores for this item are deleted too.';
$string['connectionfailed'] = 'The server could not be reached. Check your connection and try again.';
$string['consentdecline'] = 'If you do not agree, you can still listen and take dictation, and pronunciation items are left out of your grade.';
$string['consentdeclined'] = 'You have not agreed to send recordings, so pronunciation items are left out of your grade.';
$string['consentheading'] = 'Before you record';
$string['consentno'] = 'I do not agree';
$string['consentnoretention'] = 'The recording is stored on this site until the activity is deleted.';
$string['consentretention'] = 'The recording is stored on this site for {$a} days and then deleted.';
$string['consenttext'] = 'Your recording and the model text are sent to an external AI service (Google Gemini through Cloudflare) for scoring. Your name is not sent. By agreeing you also confirm that you are 18 or older.';
$string['consentwithdraw'] = 'Withdraw consent';
$string['consentyes'] = 'I agree and I am 18 or older';
$string['content'] = 'Text';
$string['deleteitem'] = 'Delete item {$a}';
$string['dictationagain'] = 'Answer again';
$string['dictationlabel'] = 'Type what you hear';
$string['dictationsubmit'] = 'Check';
$string['diffextra'] = 'not in the text:';
$string['difflegend'] = 'Crossed out: not in the text. Underlined: missing from your answer.';
$string['diffmissing'] = 'missing:';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'Learners cannot submit after this time.';
$string['duplicateitem'] = 'Duplicate item {$a}';
$string['edititem'] = 'Edit item {$a}';
$string['edititemheading'] = 'Edit item';
$string['edititems'] = 'Edit items';
$string['erroranswered'] = 'This item has answers, so its type, text and language cannot be changed. Duplicate it instead.';
$string['errorconsent'] = 'You have not agreed to send recordings to the AI service.';
$string['errorduedate'] = 'The due date has passed.';
$string['errorempty'] = 'Type what you heard.';
$string['errormaxattempts'] = 'You have used all your attempts for this item.';
$string['errormixedonlylisten'] = 'Several voices can only be used in items of the type "Listen".';
$string['errornowords'] = 'The text has no words to speak.';
$string['errorrecording'] = 'The recording could not be used. Please record again.';
$string['errorsaving'] = 'Another answer for this item is being saved. Please wait a moment and try again.';
$string['errorscale'] = 'Scales are not supported. Choose points or no grade.';
$string['errortoolong'] = 'The text is too long. The limit is {$a} characters.';
$string['errortype'] = 'Choose a type.';
$string['errorunknownvoice'] = 'These voices are not available: {$a}';
$string['eventattemptsubmitted'] = 'Answer submitted';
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
$string['itemorder'] = 'Learners see the items in this order.';
$string['itemposition'] = 'Item';
$string['items'] = 'Items';
$string['learner'] = 'Learner';
$string['maxattempts'] = 'Attempts allowed per item';
$string['maxattempts_help'] = 'Recordings that could not be marked because they were silent or did not match the text are not counted.';
$string['micdenied'] = 'The microphone is blocked. Allow it in your browser settings and try again. You can still listen to the model speech.';
$string['micfailed'] = 'Recording could not start. Close other programs that use the microphone and try again.';
$string['micmissing'] = 'No microphone was found. Connect one and try again. You can still listen to the model speech.';
$string['micunsupported'] = 'This browser cannot record here. Use a current browser and an https address. You can still listen to the model speech.';
$string['mixedinsert'] = 'Insert';
$string['mixedsample'] = 'text';
$string['mixedvoice'] = 'Phrase in another voice';
$string['mixedvoice_help'] = 'Select part of the text, choose a voice and insert. The marked part is spoken by that voice, so an explanation in one language can contain examples in another.';
$string['modelanswer'] = 'Text';
$string['modulename'] = 'Speech practice';
$string['modulename_help'] = 'Learners listen to model speech, take dictation and record their own pronunciation. Recordings are scored word by word by an external AI service, and learners can record again as often as you allow.';
$string['modulenameplural'] = 'Speech practice activities';
$string['moveitemdown'] = 'Move item {$a} down';
$string['moveitemup'] = 'Move item {$a} up';
$string['name'] = 'Activity name';
$string['nextitem'] = 'Next';
$string['noattempts'] = 'No attempts';
$string['noinstances'] = 'There are no speech practice activities in this course.';
$string['noitems'] = 'There are no items yet.';
$string['nolearners'] = 'There are no learners to show.';
$string['notconfigured'] = 'speechCloud is not set up. Ask your site administrator.';
$string['playmodel'] = 'Play';
$string['playrecording'] = 'Your recording';
$string['playslow'] = 'Play slowly';
$string['playword'] = 'Model: {$a}';
$string['pluginadministration'] = 'Speech practice administration';
$string['pluginname'] = 'Speech practice';
$string['points'] = 'points';
$string['preview'] = 'Preview';
$string['previewitem'] = 'Preview item {$a}';
$string['previousitem'] = 'Previous';
$string['privacy:attempts'] = 'Answers';
$string['privacy:metadata:attempts'] = 'Answers to practice items.';
$string['privacy:metadata:attempts:response'] = 'What the learner typed.';
$string['privacy:metadata:attempts:result'] = 'Details and comments of the marking.';
$string['privacy:metadata:attempts:score'] = 'The score.';
$string['privacy:metadata:attempts:state'] = 'Whether the answer has been scored.';
$string['privacy:metadata:attempts:timecreated'] = 'When the answer was submitted.';
$string['privacy:metadata:attempts:userid'] = 'The learner.';
$string['privacy:metadata:consents'] = 'Whether the learner agreed to send recordings to an external AI service.';
$string['privacy:metadata:consents:granted'] = 'The decision.';
$string['privacy:metadata:consents:timemodified'] = 'When the decision was made.';
$string['privacy:metadata:consents:userid'] = 'The learner.';
$string['privacy:metadata:files'] = 'Recordings are stored as files.';
$string['privacy:metadata:gemini'] = 'Recordings are scored by Google Gemini, reached through Cloudflare AI Gateway. Names and ids are not sent.';
$string['privacy:metadata:gemini:lang'] = 'The language of the text and of the comments.';
$string['privacy:metadata:gemini:recording'] = 'The learner\'s voice.';
$string['privacy:metadata:gemini:text'] = 'The model text.';
$string['privacy:metadata:speechcloud'] = 'The model text is sent to ReadSpeaker speechCloud to create speech. Nothing about the learner is sent.';
$string['privacy:metadata:speechcloud:text'] = 'The model text.';
$string['record'] = '● Record';
$string['recordagain'] = '● Record again';
$string['recordcountdown'] = 'Stops automatically in {$a} seconds.';
$string['recordinggone'] = 'The recording has been deleted, so it cannot be scored.';
$string['recordstop'] = '■ Stop';
$string['rejecteddifferent'] = 'The recording does not match the text, so it was not scored. Please record again. This does not count as an attempt.';
$string['rejectedsilent'] = 'No speech could be heard, so this recording was not scored. Check your microphone and record again. This does not count as an attempt.';
$string['reportexcluded'] = 'Items marked "No consent", and items that only have recordings waiting for a score, are left out of the grade.';
$string['reportnote'] = 'The best score of each item is shown. Pronunciation scores are estimates by AI.';
$string['resend'] = 'Send again';
$string['resetanswers'] = 'Delete all answers, recordings and consent decisions';
$string['results'] = 'Results';
$string['retentiondays'] = 'Days to keep recordings';
$string['retentiondays_desc'] = 'Older recordings are deleted every day. Scores and comments are kept. 0 keeps recordings for ever.';
$string['sendfailed'] = 'The recording could not be sent, but it is still on this page. Check your connection and send it again.';
$string['settingsassessment'] = 'Pronunciation scoring (Gemini through Cloudflare AI Gateway)';
$string['settingsassessment_desc'] = 'Recordings and the model text are sent to these services. Names, user ids and course names are not sent. Use a paid Gemini API plan, because content sent on the free plan may be used to improve Google products.';
$string['settingsspeech'] = 'Speech (ReadSpeaker speechCloud)';
$string['settingsspeech_desc'] = 'You need your own speechCloud contract.';
$string['shadowing'] = 'Record while the model speech plays (use earphones)';
$string['shadowstopped'] = 'Recording did not start because the model speech was stopped. Please try again.';
$string['soundheard'] = '/{$a->expected}/ sounded like /{$a->heard}/.';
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
$string['statepending'] = 'This recording is waiting to be scored.';
$string['statusdeclined'] = 'No consent';
$string['statusrecording'] = 'Recording';
$string['statussaved'] = 'Done.';
$string['statusscoring'] = 'Scoring…';
$string['statussending'] = 'Saving the recording…';
$string['statuswaiting'] = 'Waiting for a score';
$string['taskassess'] = 'Score a waiting recording';
$string['taskdelete'] = 'Delete old recordings';
$string['testassessmentok'] = 'Connected. The AI accepted a sound and answered in the expected format.';
$string['testback'] = 'Back to the settings';
$string['testconnection'] = 'Connection test';
$string['testconnection_intro'] = 'This uses the saved settings. It creates one very short piece of speech and sends one second of silence to the AI. Both services may charge for this.';
$string['testopen'] = 'Test the connection to both services';
$string['testrun'] = 'Run the test';
$string['testspeechok'] = 'Connected. Voices available: {$a}';
$string['type'] = 'Type';
$string['type_help'] = 'Listen: learners only play the text. Dictation: learners write what they hear. Pronunciation: learners record themselves and an AI scores the recording.';
$string['typedictation'] = 'Dictation';
$string['typelisten'] = 'Listen only';
$string['typepronunciation'] = 'Pronunciation';
$string['unlimited'] = 'Unlimited';
$string['viewonly'] = 'You can look at this item, but only learners can submit answers.';
$string['voice'] = 'Language and voice';
$string['voicelabel'] = '{$a->name} ({$a->gender})';
$string['voicemissing'] = '{$a} (no longer available)';
$string['voicesfailed'] = 'The list of voices could not be loaded. {$a}';
$string['voiceunavailable'] = 'This voice is no longer available. Ask your teacher to choose another voice.';
$string['wordmissing'] = '(not said)';
$string['youranswer'] = 'Your answer';
