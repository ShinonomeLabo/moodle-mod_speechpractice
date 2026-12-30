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

/**
 * Restore steps.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the structure of the activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_speechpractice_activity_structure_step extends restore_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $paths = [
            new restore_path_element('speechpractice', '/activity/speechpractice'),
            new restore_path_element('speechpractice_item', '/activity/speechpractice/items/item'),
        ];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element(
                'speechpractice_attempt',
                '/activity/speechpractice/items/item/attempts/attempt'
            );
            $paths[] = new restore_path_element('speechpractice_consent', '/activity/speechpractice/consents/consent');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the activity.
     *
     * @param array $data Fields from the backup.
     */
    protected function process_speechpractice($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->duedate = $this->apply_date_offset($data->duedate);
        $this->apply_activity_instance($DB->insert_record('speechpractice', $data));
    }

    /**
     * Restores an item.
     *
     * @param array $data Fields from the backup.
     */
    protected function process_speechpractice_item($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->speechpracticeid = $this->get_new_parentid('speechpractice');
        $this->set_mapping('speechpractice_item', $oldid, $DB->insert_record('speechpractice_items', $data));
    }

    /**
     * Restores an attempt.
     *
     * @param array $data Fields from the backup.
     */
    protected function process_speechpractice_attempt($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->itemid = $this->get_new_parentid('speechpractice_item');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $this->set_mapping('speechpractice_attempt', $oldid, $DB->insert_record('speechpractice_attempts', $data), true);
    }

    /**
     * Restores a consent decision.
     *
     * @param array $data Fields from the backup.
     */
    protected function process_speechpractice_consent($data) {
        global $DB;
        $data = (object) $data;
        $data->speechpracticeid = $this->get_new_parentid('speechpractice');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $DB->insert_record('speechpractice_consents', $data);
    }

    #[\Override]
    protected function after_execute() {
        $this->add_related_files('mod_speechpractice', 'intro', null);
        $this->add_related_files('mod_speechpractice', 'recording', 'speechpractice_attempt');
    }
}
