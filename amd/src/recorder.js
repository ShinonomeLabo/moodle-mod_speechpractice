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
 * Records the learner's voice in the browser.
 *
 * @module     mod_speechpractice/recorder
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

const TYPES = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/webm'];
const BITS_PER_SECOND = 64000;

/**
 * Explains why recording cannot start.
 *
 * @param {Error} error What the browser reported.
 * @returns {Promise<String>}
 */
const explain = (error) => {
    const keys = {
        NotAllowedError: 'micdenied',
        SecurityError: 'micdenied',
        NotFoundError: 'micmissing',
        OverconstrainedError: 'micmissing',
        NotSupportedError: 'micunsupported',
    };
    return getString(keys[error.name] || 'micfailed', 'mod_speechpractice');
};

/**
 * Whether the browser can record on this page. Browsers only offer the microphone on https and localhost.
 *
 * @returns {Boolean}
 */
const isSupported = () => Boolean(navigator.mediaDevices?.getUserMedia && window.MediaRecorder);

/**
 * Records until the time is up or stop() is called.
 *
 * @param {MediaRecorder} recorder The recorder.
 * @param {String} mimeType Type to use when the browser does not report one.
 * @param {Number} maxSeconds Recording stops by itself after this time.
 * @param {Function} close Turns the microphone off.
 * @returns {{stop: Function, finished: Promise<Blob>}}
 */
const record = (recorder, mimeType, maxSeconds, close) => {
    const chunks = [];
    const stop = () => {
        if (recorder.state !== 'inactive') {
            recorder.stop();
        }
    };
    const timer = setTimeout(stop, maxSeconds * 1000);
    const finished = new Promise((resolve) => {
        recorder.ondataavailable = (event) => chunks.push(event.data);
        recorder.onstop = () => {
            clearTimeout(timer);
            close();
            resolve(new Blob(chunks, {type: recorder.mimeType || mimeType}));
        };
    });
    recorder.start();
    return {stop, finished};
};

/**
 * Opens the microphone, which may first ask the learner. Nothing is recorded yet.
 *
 * @returns {Promise<{record: Function, close: Function}>} Rejects with an Error that can be shown to the learner.
 */
export const open = async() => {
    if (!isSupported()) {
        throw new Error(await getString('micunsupported', 'mod_speechpractice'));
    }
    let stream = null;
    const close = () => stream?.getTracks().forEach((track) => track.stop());
    try {
        stream = await navigator.mediaDevices.getUserMedia({audio: true});
        const mimeType = TYPES.find((type) => MediaRecorder.isTypeSupported(type));
        const recorder = new MediaRecorder(stream, {mimeType, audioBitsPerSecond: BITS_PER_SECOND});
        return {close, record: (maxSeconds) => record(recorder, mimeType, maxSeconds, close)};
    } catch (error) {
        close();
        throw new Error(await explain(error));
    }
};
