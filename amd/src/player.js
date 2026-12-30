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
 * Plays model speech, one part after another.
 *
 * @module     mod_speechpractice/player
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Config from 'core/config';
import {getString} from 'core/str';

/** A very short silent sound. Playing it during the click lets Safari play the speech that arrives later. */
const SILENCE = 'data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQAAAAA=';

const audio = new Audio();
const reused = new Map();
let current = 0;
let finishCurrent = null;
let loading = null;

/**
 * Fetches one part of the speech.
 *
 * @param {Object} speech What to play.
 * @param {Number} segment Number of the part.
 * @param {Boolean} reuse Whether the page may keep the sound for the next playback.
 * @param {AbortSignal} signal Gives up when the speech is no longer wanted.
 * @returns {Promise<Blob>}
 */
const fetchSpeech = async(speech, segment, reuse, signal) => {
    const params = new URLSearchParams({item: speech.item, segment, slow: speech.slow ? 1 : 0});
    if (speech.word !== undefined) {
        params.set('word', speech.word);
    }
    const key = params.toString();
    if (reuse && reused.has(key)) {
        return reused.get(key);
    }
    params.set('sesskey', Config.sesskey);
    const response = await fetch(`${Config.wwwroot}/mod/speechpractice/play.php?${params}`, {signal});
    if (!response.ok || !(response.headers.get('Content-Type') || '').startsWith('audio/')) {
        const answer = await response.json().catch(() => ({}));
        throw new Error(answer.error || await getString('speechfailed', 'mod_speechpractice'));
    }
    const blob = await response.blob();
    if (reuse) {
        reused.set(key, blob);
    }
    return blob;
};

/**
 * Plays a sound to its end, or until stop() is called.
 *
 * @param {String} url Address of the sound.
 * @returns {Promise<void>}
 */
const playToEnd = (url) => new Promise((resolve, reject) => {
    finishCurrent = resolve;
    audio.onended = resolve;
    audio.onerror = () => reject(new Error('Playback failed'));
    audio.src = url;
    audio.play().catch(reject);
});

/**
 * Stops the current playback.
 */
export const stop = () => {
    current++;
    loading?.abort();
    audio.onerror = null;
    audio.pause();
    if (finishCurrent) {
        finishCurrent();
        finishCurrent = null;
    }
};

/**
 * Prepares the audio element. Call this directly in a click handler.
 */
export const unlock = () => {
    stop();
    audio.onended = null;
    audio.src = SILENCE;
    audio.play().catch(() => null);
};

/**
 * Plays a recording or another sound that the page already has.
 *
 * @param {String} url Address of the sound.
 * @returns {Promise<void>}
 */
export const playUrl = (url) => {
    stop();
    return playToEnd(url);
};

/**
 * Plays model speech.
 *
 * @param {Object} speech What to play.
 * @param {Number} speech.item Item id.
 * @param {Number} speech.count Number of parts.
 * @param {Boolean} speech.slow Whether to speak slowly.
 * @param {Number} [speech.word] Number of a single word.
 * @param {Object} options Options.
 * @param {Boolean} options.reuse Whether the page may keep the sound.
 * @param {Function} [options.onStart] Called when the first sound is about to start.
 * @returns {Promise<void>} Resolves when the speech has ended or was stopped.
 */
export const play = async(speech, {reuse, onStart = () => null}) => {
    unlock();
    const run = current;
    loading = new AbortController();
    const {signal} = loading;
    const count = speech.word === undefined ? speech.count : 1;
    for (let segment = 0; segment < count; segment++) {
        let blob = null;
        try {
            blob = await fetchSpeech(speech, segment, reuse, signal);
        } catch (error) {
            if (!signal.aborted) {
                throw error;
            }
        }
        if (run !== current) {
            return;
        }
        if (segment === 0) {
            onStart();
        }
        const url = URL.createObjectURL(blob);
        try {
            await playToEnd(url);
        } finally {
            URL.revokeObjectURL(url);
        }
        if (run !== current) {
            return;
        }
    }
};

/**
 * Reads what to play from a button.
 *
 * @param {HTMLElement} button The button.
 * @returns {Object}
 */
export const fromButton = (button) => ({
    item: button.dataset.item,
    count: Number(button.dataset.count || 1),
    slow: button.dataset.slow === '1',
    word: button.dataset.word,
});

/**
 * Makes every play button inside an element work, including buttons added later.
 *
 * @param {String} selector The element. data-reuse allows keeping sounds in the page.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    root.addEventListener('click', async(event) => {
        const button = event.target.closest('[data-action="play-speech"]');
        if (!button) {
            return;
        }
        if (button.getAttribute('aria-pressed') === 'true') {
            stop();
            return;
        }
        const message = root.querySelector('[data-region="speech-message"]');
        message.textContent = '';
        button.setAttribute('aria-pressed', 'true');
        try {
            await play(fromButton(button), {reuse: root.dataset.reuse === '1'});
        } catch (error) {
            message.textContent = error.message;
        }
        button.setAttribute('aria-pressed', 'false');
    });
};
