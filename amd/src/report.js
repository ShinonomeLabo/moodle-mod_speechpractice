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
 * The teacher's view of one learner: playback and scoring again.
 *
 * @module     mod_speechpractice/report
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {prefetchStrings} from 'core/prefetch';
import {getString} from 'core/str';
import * as Player from 'mod_speechpractice/player';

/**
 * Connects the buttons.
 *
 * @param {String} selector The page.
 */
export const init = (selector) => {
    Player.init(selector);
    prefetchStrings('mod_speechpractice', ['connectionfailed', 'speechfailed']);
    const root = document.querySelector(selector);
    const status = root.querySelector('[data-region="status"]');
    root.addEventListener('click', async(event) => {
        const button = event.target.closest('[data-action]');
        if (button?.dataset.action === 'play-recording') {
            Player.playUrl(button.dataset.url).catch(async() => {
                status.textContent = await getString('speechfailed', 'mod_speechpractice');
            });
        } else if (button?.dataset.action === 'assess') {
            button.disabled = true;
            status.textContent = await getString('statusscoring', 'mod_speechpractice');
            try {
                const attemptid = button.closest('[data-attempt]').dataset.attempt;
                await fetchMany([{methodname: 'mod_speechpractice_assess_attempt', args: {attemptid}}])[0];
                window.location.reload();
            } catch (error) {
                status.textContent = error?.errorcode
                    ? error.message : await getString('connectionfailed', 'mod_speechpractice');
                button.disabled = false;
            }
        }
    });
};
