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

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_speechpractice\local\access;
use mod_speechpractice\local\attempt_manager;

/**
 * Has a kept recording scored.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assess_attempt extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(['attemptid' => new external_value(PARAM_INT, 'Attempt id')]);
    }

    /**
     * Has a recording scored.
     *
     * @param int $attemptid Attempt id.
     * @return array
     */
    public static function execute(int $attemptid): array {
        global $DB, $USER;
        ['attemptid' => $attemptid] = self::validate_parameters(self::execute_parameters(), compact('attemptid'));
        $attempt = $DB->get_record('speechpractice_attempts', ['id' => $attemptid], '*', MUST_EXIST);
        [$item, $cm, $context] = attempt_response::item($attempt->itemid);
        self::validate_context($context);
        if (!access::can_see_attempt($attempt, $cm, $context, $USER->id)) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('results', 'mod_speechpractice'));
        }
        // Scoring takes seconds, so let the user's other requests continue.
        \core\session\manager::write_close();
        $attempt = \core\di::get(attempt_manager::class)->assess($attemptid);
        return attempt_response::build($item, $attempt, $context);
    }

    /**
     * Describes the answer.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return attempt_response::structure();
    }
}
