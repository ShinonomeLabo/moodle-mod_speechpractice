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
 * A scoring failure that can be shown to a user.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exception extends \moodle_exception {
    /**
     * Creates the exception. Never pass on what the service answered.
     *
     * @param string $reason One of assessnotconfigured, assessfailed, assessinvalid and assesstimeout.
     * @param string|null $debuginfo Short note for administrators, without content.
     */
    public function __construct(string $reason, ?string $debuginfo = null) {
        parent::__construct($reason, 'mod_speechpractice', '', null, $debuginfo);
    }
}
