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
 * Backup steps.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Defines the structure of the activity in the backup.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_speechpractice_activity_structure_step extends backup_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $activity = new backup_nested_element('speechpractice', ['id'], [
            'name', 'intro', 'introformat', 'grade', 'maxattempts', 'duedate', 'timecreated', 'timemodified',
        ]);
        $items = new backup_nested_element('items');
        $item = new backup_nested_element('item', ['id'], [
            'sortorder', 'type', 'content', 'lang', 'voice', 'hint', 'timecreated', 'timemodified',
        ]);
        $attempts = new backup_nested_element('attempts');
        $attempt = new backup_nested_element('attempt', ['id'], [
            'userid', 'state', 'response', 'score', 'result', 'model', 'promptversion', 'errorcode',
            'timecreated', 'timemodified',
        ]);
        $consents = new backup_nested_element('consents');
        $consent = new backup_nested_element('consent', ['id'], ['userid', 'granted', 'timemodified']);

        $activity->add_child($items);
        $items->add_child($item);
        $item->add_child($attempts);
        $attempts->add_child($attempt);
        $activity->add_child($consents);
        $consents->add_child($consent);

        $activity->set_source_table('speechpractice', ['id' => backup::VAR_ACTIVITYID]);
        $item->set_source_table('speechpractice_items', ['speechpracticeid' => backup::VAR_PARENTID], 'sortorder, id');
        if ($this->get_setting_value('userinfo')) {
            $attempt->set_source_table('speechpractice_attempts', ['itemid' => backup::VAR_PARENTID], 'id');
            $consent->set_source_table('speechpractice_consents', ['speechpracticeid' => backup::VAR_PARENTID]);
        }

        $attempt->annotate_ids('user', 'userid');
        $consent->annotate_ids('user', 'userid');
        $activity->annotate_files('mod_speechpractice', 'intro', null);
        $attempt->annotate_files('mod_speechpractice', 'recording', 'id');

        return $this->prepare_activity_structure($activity);
    }
}
