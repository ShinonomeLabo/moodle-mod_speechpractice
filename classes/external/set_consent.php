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
use mod_speechpractice\local\consent;

/**
 * Saves whether the learner agrees to send recordings to the external AI.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_consent extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'speechpracticeid' => new external_value(PARAM_INT, 'Activity id'),
            'granted' => new external_value(PARAM_BOOL, 'Whether the learner agrees'),
        ]);
    }

    /**
     * Saves the decision of the current user.
     *
     * @param int $speechpracticeid Activity id.
     * @param bool $granted Whether the learner agrees.
     * @return array
     */
    public static function execute(int $speechpracticeid, bool $granted): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), compact('speechpracticeid', 'granted'));
        $cm = get_coursemodule_from_instance('speechpractice', $params['speechpracticeid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/speechpractice:submit', $context);
        consent::set($params['speechpracticeid'], $USER->id, $params['granted']);
        return ['granted' => $params['granted']];
    }

    /**
     * Describes the answer.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['granted' => new external_value(PARAM_BOOL, 'The saved decision')]);
    }
}
