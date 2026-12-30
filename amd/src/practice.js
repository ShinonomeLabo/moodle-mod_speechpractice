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
 * The learner's page: recording, scoring and dictation.
 *
 * @module     mod_speechpractice/practice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {prefetchStrings} from 'core/prefetch';
import {getString} from 'core/str';
import Templates from 'core/templates';
import * as Player from 'mod_speechpractice/player';
import * as Recorder from 'mod_speechpractice/recorder';

/** Milliseconds. The server gives up on scoring after 30 seconds, and may first wait for another request. */
const SCORING_TIMEOUT = 90000;

/**
 * Calls one server function.
 *
 * @param {String} name Name without the plugin prefix.
 * @param {Object} args Arguments.
 * @returns {Promise<Object>}
 */
const send = async(name, args) => {
    try {
        return await fetchMany(
            [{methodname: `mod_speechpractice_${name}`, args}], true, true, false, SCORING_TIMEOUT
        )[0];
    } catch (error) {
        // An error code comes from Moodle and explains itself. Without one, the connection failed.
        throw error?.errorcode ? error : new Error(await getString('connectionfailed', 'mod_speechpractice'));
    }
};

/**
 * Converts a recording for sending.
 *
 * @param {Blob} blob The recording.
 * @returns {Promise<String>}
 */
const toBase64 = (blob) => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result.split(',')[1] || '');
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(blob);
});

/** Controls one item on the page. */
class Practice {
    /**
     * Connects the page.
     *
     * @param {HTMLElement} root The page.
     */
    constructor(root) {
        this.root = root;
        this.item = root.querySelector('[data-region="item"]').dataset.item;
        this.recording = null;
        this.unsent = null;
        this.busy = false;
        root.addEventListener('click', (event) => this.handleClick(event));
        root.addEventListener('submit', (event) => this.handleSubmit(event));
    }

    /**
     * Finds an element of the page.
     *
     * @param {String} selector Selector.
     * @returns {HTMLElement|null}
     */
    find(selector) {
        return this.root.querySelector(selector);
    }

    /**
     * Shows a message. Screen readers announce it.
     *
     * @param {String} text The message.
     * @param {Boolean} quiet Whether only screen readers need it, because the page shows the same.
     */
    say(text, quiet = false) {
        const status = this.find('[data-region="status"]');
        status.classList.toggle('visually-hidden', quiet);
        status.textContent = text;
    }

    /**
     * Counts down until the recording stops by itself. Screen readers do not announce every second.
     *
     * @param {Number} seconds Longest recording.
     * @returns {Promise<Function>} Ends the countdown.
     */
    async countDown(seconds) {
        const region = this.find('[data-region="countdown"]');
        const text = await getString('recordcountdown', 'mod_speechpractice', '#');
        const end = Date.now() + seconds * 1000;
        const update = () => {
            region.textContent = text.replace('#', Math.max(0, Math.ceil((end - Date.now()) / 1000)));
        };
        update();
        const timer = setInterval(update, 1000);
        return () => {
            clearInterval(timer);
            region.textContent = '';
        };
    }

    /**
     * Runs one action at a time, with the buttons that send something disabled.
     *
     * @param {Function} action The action.
     */
    async exclusively(action) {
        if (this.busy) {
            return;
        }
        this.setBusy(true);
        try {
            await action();
        } catch (error) {
            this.say(error.message);
        } finally {
            this.setBusy(false);
        }
    }

    /**
     * Locks or unlocks the buttons that send something.
     *
     * @param {Boolean} busy Whether something is being sent.
     */
    setBusy(busy) {
        this.busy = busy;
        const left = this.find('[data-region="attemptsleft"]');
        const usedUp = left !== null && Number(left.textContent) === 0;
        const selector = '[data-action="record"], [data-action="resend"], [data-action="dictation"] button';
        this.root.querySelectorAll(selector).forEach((button) => {
            button.disabled = busy || usedUp;
        });
        this.root.querySelectorAll('[data-action="assess"]').forEach((button) => {
            button.disabled = busy;
        });
    }

    /**
     * Handles every button except the ones for model speech.
     *
     * @param {Event} event Click.
     */
    handleClick(event) {
        const button = event.target.closest('[data-action]');
        switch (button?.dataset.action) {
            case 'record':
                if (this.recording) {
                    this.recording.stop();
                } else {
                    this.exclusively(() => this.record(button));
                }
                break;
            case 'resend':
                this.exclusively(() => this.submit());
                break;
            case 'assess':
                this.exclusively(() => this.assess(button.closest('[data-attempt]').dataset.attempt));
                break;
            case 'consent':
                this.exclusively(() => this.consent(button.dataset.granted === '1'));
                break;
            case 'play-recording':
                Player.playUrl(button.dataset.url).catch(async() => {
                    this.say(await getString('speechfailed', 'mod_speechpractice'));
                });
                break;
        }
    }

    /**
     * Handles the dictation form.
     *
     * @param {Event} event Submit.
     */
    handleSubmit(event) {
        event.preventDefault();
        this.exclusively(async() => {
            const answer = event.target.querySelector('textarea').value;
            await this.show(await send('submit_dictation', {itemid: this.item, answer}));
        });
    }

    /**
     * Records until the learner stops or the time is up, and sends the recording.
     *
     * @param {HTMLElement} button The record button, which becomes the stop button.
     */
    async record(button) {
        const seconds = Number(this.root.dataset.maxseconds);
        const shadowing = this.find('[data-region="shadow"]').checked;
        this.say('');
        Player.unlock();
        this.find('[data-region="retry"]').hidden = true;
        const microphone = await Recorder.open();
        try {
            this.recording = shadowing ? await this.startWithSpeech(microphone, seconds) : microphone.record(seconds);
        } catch (error) {
            microphone.close();
            throw error;
        }
        let endCountdown = () => null;
        try {
            button.textContent = await getString('recordstop', 'mod_speechpractice');
            button.disabled = false;
            this.say(await getString('statusrecording', 'mod_speechpractice'));
            this.root.classList.add('speechpractice-recording');
            endCountdown = await this.countDown(seconds);
            this.unsent = await this.recording.finished;
        } finally {
            this.recording = null;
            Player.stop();
            endCountdown();
            this.root.classList.remove('speechpractice-recording');
            button.disabled = true;
            button.textContent = await getString('recordagain', 'mod_speechpractice');
        }
        await this.submit();
    }

    /**
     * Starts the model speech and the recording at the same moment.
     *
     * @param {Object} microphone The open microphone.
     * @param {Number} seconds Longest recording.
     * @returns {Promise<Object>} The recording.
     */
    async startWithSpeech(microphone, seconds) {
        const speech = Player.fromButton(this.find('[data-action="play-speech"]'));
        const stopped = await getString('shadowstopped', 'mod_speechpractice');
        return new Promise((resolve, reject) => {
            Player.play(speech, {
                reuse: this.root.dataset.reuse === '1',
                onStart: () => resolve(microphone.record(seconds)),
            // Once the recording has started, this rejection has no effect.
            }).then(() => reject(new Error(stopped))).catch(reject);
        });
    }

    /**
     * Sends the recording, and keeps it on the page when that fails.
     */
    async submit() {
        const resend = this.find('[data-action="resend"]');
        this.say(await getString('statussending', 'mod_speechpractice'));
        let attemptid = null;
        try {
            const audio = await toBase64(this.unsent);
            ({attemptid} = await send('submit_recording', {itemid: this.item, audio, mimetype: this.unsent.type}));
        } catch (error) {
            // Sending again helps when the connection failed or another answer was being saved.
            resend.hidden = Boolean(error.errorcode) && error.errorcode !== 'errorsaving';
            throw error.errorcode ? error : new Error(await getString('sendfailed', 'mod_speechpractice'));
        }
        this.unsent = null;
        resend.hidden = true;
        try {
            await this.assess(attemptid);
        } catch (error) {
            const retry = this.find('[data-region="retry"]');
            retry.dataset.attempt = attemptid;
            retry.hidden = false;
            throw error;
        }
    }

    /**
     * Has a saved recording scored.
     *
     * @param {Number} attemptid Attempt id.
     */
    async assess(attemptid) {
        this.say(await getString('statusscoring', 'mod_speechpractice'));
        let response = null;
        try {
            response = await send('assess_attempt', {attemptid});
        } catch (error) {
            // The recording is safe on the server.
            throw error.errorcode ? error : new Error(await getString('assessfailed', 'mod_speechpractice'));
        }
        await this.show(response);
    }

    /**
     * Shows a result.
     *
     * @param {Object} response Answer of the server.
     */
    async show(response) {
        Templates.replaceNodeContents(this.find('[data-region="result"]'), response.html, '');
        const retry = this.find('[data-region="retry"]');
        if (retry) {
            retry.hidden = true;
        }
        if (response.model) {
            Templates.replaceNodeContents(this.find('[data-region="model"]'), response.model, '');
        }
        const dictation = this.find('[data-action="dictation"] button');
        if (dictation) {
            dictation.textContent = await getString('dictationagain', 'mod_speechpractice');
        }
        const left = this.find('[data-region="attemptsleft"]');
        if (left && response.attemptsleft >= 0) {
            left.textContent = response.attemptsleft;
        }
        this.say(await getString('statussaved', 'mod_speechpractice'), true);
    }

    /**
     * Saves the decision about external scoring.
     *
     * @param {Boolean} granted Whether the learner agrees.
     */
    async consent(granted) {
        await send('set_consent', {speechpracticeid: this.root.dataset.instance, granted});
        window.location.reload();
    }
}

/**
 * Starts the page.
 *
 * @param {String} selector The page.
 */
export const init = (selector) => {
    Player.init(selector);
    // These must be on the page before the connection fails.
    prefetchStrings('mod_speechpractice', [
        'assessfailed', 'connectionfailed', 'recordagain', 'sendfailed', 'speechfailed', 'statusscoring', 'statussending',
    ]);
    return new Practice(document.querySelector(selector));
};
