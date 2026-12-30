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
use mod_speechpractice\local\attempt_manager;

/**
 * Keeps a recording. Scoring is a separate call.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_recording extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'itemid' => new external_value(PARAM_INT, 'Item id'),
            'audio' => new external_value(PARAM_RAW, 'Recording in base64'),
            'mimetype' => new external_value(PARAM_RAW, 'Type reported by the browser'),
        ]);
    }

    /**
     * Keeps a recording.
     *
     * @param int $itemid Item id.
     * @param string $audio Recording in base64.
     * @param string $mimetype Type reported by the browser.
     * @return array
     */
    public static function execute(int $itemid, string $audio, string $mimetype): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), compact('itemid', 'audio', 'mimetype'));
        [$item, , $context] = attempt_response::item($params['itemid']);
        self::validate_context($context);
        require_capability('mod/speechpractice:submit', $context);
        $data = base64_decode($params['audio'], true);
        if ($data === false) {
            throw new \invalid_parameter_exception('The recording is not valid base64');
        }
        $attempt = \core\di::get(attempt_manager::class)->save_recording($item, $USER->id, $data, $params['mimetype']);
        return ['attemptid' => (int) $attempt->id];
    }

    /**
     * Describes the answer.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['attemptid' => new external_value(PARAM_INT, 'Attempt id')]);
    }
}
