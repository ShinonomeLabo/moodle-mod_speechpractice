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
 * Inserts the notation for a phrase in another voice.
 *
 * @module     mod_speechpractice/edititem
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Connects the insert button of the item form.
 */
export const init = () => {
    const content = document.querySelector('#id_content');
    document.querySelector('#id_insertbutton').addEventListener('click', async() => {
        const {selectionStart: start, selectionEnd: end, value} = content;
        const phrase = value.slice(start, end) || await getString('mixedsample', 'mod_speechpractice');
        const before = `[[${document.querySelector('#id_insertvoice').value}|`;
        content.setRangeText(`${before}${phrase}]]`, start, end, 'end');
        content.focus();
        content.setSelectionRange(start + before.length, start + before.length + phrase.length);
    });
};
