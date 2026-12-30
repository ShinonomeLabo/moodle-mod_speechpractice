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

namespace mod_speechpractice\local\assessment;

/**
 * Everything a scoring service may know. There is no place for a name or an id.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request {
    /**
     * Creates the request.
     *
     * @param string $audio The recording.
     * @param string $mimetype Type reported by the browser.
     * @param string $text The model text.
     * @param string[] $words Words of the text, numbered from 0.
     * @param string $lang Language of the text, such as en_us.
     * @param string $feedbacklang Moodle language code for the comments.
     */
    public function __construct(
        /** @var string The recording. */
        public readonly string $audio,
        /** @var string Type reported by the browser. */
        public readonly string $mimetype,
        /** @var string The model text. */
        public readonly string $text,
        /** @var string[] Words of the text, numbered from 0. */
        public readonly array $words,
        /** @var string Language of the text, such as en_us. */
        public readonly string $lang,
        /** @var string Moodle language code for the comments. */
        public readonly string $feedbacklang,
    ) {
    }
}
