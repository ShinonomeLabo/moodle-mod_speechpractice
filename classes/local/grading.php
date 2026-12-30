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
 * Calculates the activity grade from the best score of each item.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grading {
    /**
     * Calculates a learner's grade.
     *
     * Items not done count as zero. Pronunciation items are left out when the learner declined consent, when a score is
     * still missing for a technical reason, or when the site cannot score at all.
     *
     * @param \stdClass $instance Activity record.
     * @param int $userid Learner.
     * @return float|null Null when there is nothing to grade.
     */
    public static function calculate(\stdClass $instance, int $userid): ?float {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT i.id, i.type, MAX(a.score) AS best,
                    SUM(CASE WHEN a.state IN ('pending', 'failed') THEN 1 ELSE 0 END) AS waiting
               FROM {speechpractice_items} i
          LEFT JOIN {speechpractice_attempts} a ON a.itemid = i.id AND a.userid = :userid
              WHERE i.speechpracticeid = :instanceid AND i.type <> :listen
           GROUP BY i.id, i.type",
            ['userid' => $userid, 'instanceid' => $instance->id, 'listen' => item_manager::TYPE_LISTEN]
        );
        $declined = consent::get($instance->id, $userid) === false;
        $available = attempt_manager::scoring_available();
        $started = false;
        $scores = [];
        foreach ($rows as $row) {
            $pronunciation = $row->type === item_manager::TYPE_PRONUNCIATION;
            $started = $started || $row->best !== null || $row->waiting;
            if ($pronunciation && ($declined || ($row->best === null && ($row->waiting || !$available)))) {
                continue;
            }
            $scores[] = (float) $row->best;
        }
        if (!$started || !$scores) {
            return null;
        }
        return round(array_sum($scores) / count($scores) * $instance->grade / 100, 5);
    }
}
