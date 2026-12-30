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

namespace mod_speechpractice\task;

use mod_speechpractice\local\attempt_manager;

/**
 * Scores a recording that the browser left without a score.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assess_attempt_task extends \core\task\adhoc_task {
    #[\Override]
    public function get_name(): string {
        return get_string('taskassess', 'mod_speechpractice');
    }

    #[\Override]
    public function execute(): void {
        global $DB;
        $attemptid = $this->get_custom_data()->attemptid;
        if (!$DB->record_exists('speechpractice_attempts', ['id' => $attemptid])) {
            return;
        }
        try {
            $attempt = \core\di::get(attempt_manager::class)->assess($attemptid);
        } catch (\moodle_exception $e) {
            if ($e->errorcode === 'errorconsent') {
                mtrace('The learner has withdrawn consent.');
                return;
            }
            throw $e;
        }
        if ($attempt->state === attempt_manager::FAILED && $attempt->errorcode !== 'recordinggone') {
            // Moodle runs a task again when it throws.
            throw new \moodle_exception($attempt->errorcode, 'mod_speechpractice');
        }
    }
}
