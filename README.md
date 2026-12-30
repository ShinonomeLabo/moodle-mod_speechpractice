# Speech practice (mod_speechpractice)

A Moodle activity for listening, dictation and pronunciation practice. Teachers type text and learners hear it at
once: there are no audio files to prepare. [日本語の説明](README.ja.md)

This is a beta release. See [What has been tested](#what-has-been-tested) before you use it with real learners.

## What it does

- **Listen only:** plays the text. One item can mix languages and voices, for example an explanation in Japanese with
  an example sentence in English.
- **Dictation:** learners type what they hear. Moodle marks the answer by itself, without AI, and shows the differences.
- **Pronunciation:** learners record themselves in the browser. AI gives a score for the whole text and for each word,
  with advice on individual sounds. Learners compare the model with their own recording and record again. They can also
  record while the model speech plays (shadowing).
- **Grades:** the best score of each item counts towards the grade. Teachers see all results and can play recordings.

Pronunciation scores are estimates by AI, and the pages say so. Do not use them alone for high-stakes decisions.

## What you need

| | |
|---|---|
| Moodle | 5.0 to 5.3 |
| PHP | 8.3 or later, in a version that your Moodle version supports, with the `intl` extension |
| Speech | Your own ReadSpeaker speechCloud contract |
| Pronunciation scoring (optional) | A Cloudflare AI Gateway with authentication, and a Gemini API key on a paid plan |
| Recording | HTTPS, and a browser that can record audio |

The languages and voices on offer are those of your speechCloud contract. ReadSpeaker, Cloudflare and Google charge for
their services separately. Listening and dictation work without the AI services.

This plugin is not an official product of ReadSpeaker, Cloudflare or Google.

## Installation

1. Put the plugin in `mod/speechpractice` (`public/mod/speechpractice` from Moodle 5.1).
2. Open **Site administration > Notifications** and follow the steps.
3. Open **Site administration > Plugins > Activity modules > Speech practice** and enter the settings below.
4. Use **Test the connection to both services** on the same page.

| Setting | Notes |
|---|---|
| speechCloud address and key | From your contract |
| Simultaneous connections | The number your contract allows. The whole site shares it |
| Store generated speech, Reuse speech within an open page | Off by default. Turn them on only if your contract allows it |
| All users are 18 or older | Pronunciation scoring stays off until you confirm this |
| AI Gateway address and token, Gemini API key and model | Needed for pronunciation scoring |
| Days to keep recordings | 180 by default. 0 keeps them for ever |

Cron must run, because scheduled tasks retry failed scoring and delete old recordings.

## Privacy

- **To speechCloud:** the text to be spoken, with its language and voice.
- **To Google Gemini, through Cloudflare AI Gateway:** the recording, the model text, its language and the language for
  the advice. Names, user ids and course names are not sent.
- The plugin asks the gateway not to log the content of requests.
- Learners must agree before they record. Without consent they can still listen and do dictation, and pronunciation
  items are left out of their grade. They can withdraw consent at any time.
- Recordings are stored in Moodle and deleted after the period you set. Scores and comments stay.
- The plugin supports Moodle's privacy tools for exporting and deleting personal data.

**Age limit:** the Gemini API terms do not allow use in services for people under 18. Do not enable pronunciation
scoring on a site that such people use.

## If scoring fails

The recording is kept and never counts as zero. Moodle tries again up to three times, and the learner can also ask for
scoring again.

## What has been tested

- Automated tests pass on Moodle 5.0 to 5.3 with MariaDB and PostgreSQL on PHP 8.3, 8.4 and 8.5.
- On PHP 8.5, Moodle 5.0 to 5.2 raise deprecation notices in Moodle's own code, and Moodle 5.2 needs Composer to ignore
  its PHP version limit. The tests allow for this. Check the Moodle documentation for the PHP versions that Moodle
  supports before you use such a combination.
- Automated tests use simulated services and never contact speechCloud, Cloudflare or Google.
- Voice listing and speech generation have been checked against the real speechCloud service.
- **Pronunciation scoring has not yet been checked with the real AI services or with human recordings.** Its accuracy
  is unknown.

## Support

Please report problems at https://github.com/ShinonomeLabo/moodle-mod_speechpractice/issues. Do not include keys or
recordings.

## Licence

GNU GPL v3 or later. See [LICENSE](LICENSE).
