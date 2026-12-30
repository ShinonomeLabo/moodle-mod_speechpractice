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
 * Deletes what learners did in an activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class learner_data {
    /**
     * Deletes attempts, recordings and consent decisions.
     *
     * @param \context_module $context Activity context.
     * @param int[]|null $userids Learners, or null for everybody.
     */
    public static function delete(\context_module $context, ?array $userids = null): void {
        global $DB;
        $cm = get_coursemodule_from_id('speechpractice', $context->instanceid);
        if (!$cm || $userids === []) {
            return;
        }
        [$usersql, $params] = $userids === null ? ['> 0', []] : $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['instanceid'] = $cm->instance;
        $where = "itemid IN (SELECT id FROM {speechpractice_items} WHERE speechpracticeid = :instanceid) AND userid $usersql";
        foreach ($DB->get_fieldset_select('speechpractice_attempts', 'id', $where, $params) as $attemptid) {
            get_file_storage()->delete_area_files($context->id, 'mod_speechpractice', 'recording', $attemptid);
        }
        $DB->delete_records_select('speechpractice_attempts', $where, $params);
        $DB->delete_records_select('speechpractice_consents', "speechpracticeid = :instanceid AND userid $usersql", $params);
    }
}
