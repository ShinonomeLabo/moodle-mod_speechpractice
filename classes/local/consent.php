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
 * Remembers whether a learner agreed to send recordings to the external AI.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class consent {
    /**
     * The learner's decision.
     *
     * @param int $instanceid Activity id.
     * @param int $userid Learner.
     * @return bool|null Null when the learner has not decided.
     */
    public static function get(int $instanceid, int $userid): ?bool {
        global $DB;
        $granted = $DB->get_field(
            'speechpractice_consents',
            'granted',
            ['speechpracticeid' => $instanceid, 'userid' => $userid]
        );
        return $granted === false ? null : (bool) $granted;
    }

    /**
     * Saves a decision and updates the grade that depends on it.
     *
     * @param int $instanceid Activity id.
     * @param int $userid Learner.
     * @param bool $granted Whether the learner agreed.
     */
    public static function set(int $instanceid, int $userid, bool $granted): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/speechpractice/lib.php');
        $key = ['speechpracticeid' => $instanceid, 'userid' => $userid];
        $values = ['granted' => (int) $granted, 'timemodified' => time()];
        if ($id = $DB->get_field('speechpractice_consents', 'id', $key)) {
            $DB->update_record('speechpractice_consents', ['id' => $id] + $values);
        } else {
            $DB->insert_record('speechpractice_consents', $key + $values);
        }
        speechpractice_update_grades($DB->get_record('speechpractice', ['id' => $instanceid], '*', MUST_EXIST), $userid);
    }
}
