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

namespace mod_speechpractice\external;

use core_external\external_single_structure;
use core_external\external_value;
use mod_speechpractice\local\attempt_manager;
use mod_speechpractice\output\attempt_result;

/**
 * What the page needs after an answer was saved or scored.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_response {
    /**
     * Finds an item and checks that the current user may enter the activity.
     *
     * @param int $itemid Item id.
     * @return array Item, course module and context.
     */
    public static function item(int $itemid): array {
        global $DB;
        $item = $DB->get_record('speechpractice_items', ['id' => $itemid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('speechpractice', $item->speechpracticeid, 0, false, MUST_EXIST);
        return [$item, $cm, \context_module::instance($cm->id)];
    }

    /**
     * Builds the answer.
     *
     * @param \stdClass $item Item record.
     * @param \stdClass $attempt Attempt record.
     * @param \context_module $context Activity context.
     * @return array
     */
    public static function build(\stdClass $item, \stdClass $attempt, \context_module $context): array {
        global $DB, $PAGE;
        $output = $PAGE->get_renderer('core');
        $best = $DB->get_field(
            'speechpractice_attempts',
            'MAX(score)',
            ['itemid' => $item->id, 'userid' => $attempt->userid]
        );
        $result = new attempt_result($item, $attempt, $context, $best === null ? null : (float) $best);
        $data = $result->export_for_template($output);
        return [
            'state' => $attempt->state,
            'html' => $output->render_from_template('mod_speechpractice/result', $data),
            'model' => $data['model'] ? $output->render_from_template('mod_speechpractice/model', $data['model']) : '',
            'attemptsleft' => attempt_manager::attempts_left($item, $attempt->userid) ?? -1,
        ];
    }

    /**
     * Describes the answer.
     *
     * @return external_single_structure
     */
    public static function structure(): external_single_structure {
        return new external_single_structure([
            'state' => new external_value(PARAM_ALPHA, 'pending, scored, failed or rejected'),
            'html' => new external_value(PARAM_RAW, 'The result to show'),
            'model' => new external_value(PARAM_RAW, 'The model text with marked words, empty for dictation'),
            'attemptsleft' => new external_value(PARAM_INT, 'Attempts left, -1 for unlimited'),
        ]);
    }
}
