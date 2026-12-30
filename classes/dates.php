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

namespace mod_speechpractice;

/**
 * Shows the due date on the course page and in the activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dates extends \core\activity_dates {
    #[\Override]
    protected function get_dates(): array {
        $duedate = $this->cm->customdata['duedate'] ?? null;
        if (!$duedate) {
            return [];
        }
        return [[
            'dataid' => 'duedate',
            'label' => get_string($duedate > time() ? 'activitydate:closes' : 'activitydate:closed', 'course'),
            'timestamp' => (int) $duedate,
        ]];
    }
}
