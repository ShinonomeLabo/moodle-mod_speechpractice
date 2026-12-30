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

/**
 * Deletes recordings after the retention period, and stored speech when it is not allowed.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_old_recordings extends \core\task\scheduled_task {
    #[\Override]
    public function get_name(): string {
        return get_string('taskdelete', 'mod_speechpractice');
    }

    #[\Override]
    public function execute(): void {
        global $DB;
        $config = get_config('mod_speechpractice');
        if (empty($config->allowaudiostorage)) {
            get_file_storage()->delete_area_files(SYSCONTEXTID, 'mod_speechpractice', 'speech');
        }
        $days = (int) ($config->retentiondays ?? 0);
        if ($days <= 0) {
            return;
        }
        $files = $DB->get_recordset_select(
            'files',
            "component = 'mod_speechpractice' AND filearea = 'recording' AND filename <> '.' AND timecreated < ?",
            [time() - $days * DAYSECS],
            '',
            'id, contextid, itemid'
        );
        $count = 0;
        foreach ($files as $file) {
            get_file_storage()->delete_area_files($file->contextid, 'mod_speechpractice', 'recording', $file->itemid);
            $count++;
        }
        $files->close();
        mtrace("Deleted $count recordings.");
    }
}
