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
 * Scores a recording. Implement this to use another service.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface assessor {
    /**
     * Whether the service can be used on this site.
     *
     * @return bool
     */
    public function is_configured(): bool;

    /**
     * Scores a recording.
     *
     * @param request $request The recording and what should have been said.
     * @return result
     * @throws exception When there is no usable answer. This never means a score of zero.
     */
    public function assess(request $request): result;
}
