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

namespace mod_speechpractice\local;

/**
 * Decides who may see an answer.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /**
     * Whether a user may see an attempt: their own, or any in a group they can see when they may view results.
     *
     * @param \stdClass $attempt Attempt record.
     * @param \stdClass|\cm_info $cm Course module.
     * @param \context_module $context Activity context.
     * @param int $userid The user who asks.
     * @return bool
     */
    public static function can_see_attempt(
        \stdClass $attempt,
        \stdClass|\cm_info $cm,
        \context_module $context,
        int $userid
    ): bool {
        if ($attempt->userid == $userid) {
            return has_capability('mod/speechpractice:view', $context, $userid);
        }
        return has_capability('mod/speechpractice:viewreports', $context, $userid)
            && groups_user_groups_visible(get_course($cm->course), $attempt->userid, $cm);
    }
}
