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

namespace mod_speechpractice\event;

/**
 * A learner submitted an answer.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_submitted extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['objecttable'] = 'speechpractice_attempts';
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventattemptsubmitted', 'mod_speechpractice');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->relateduserid}' answered the item with id '{$this->other['itemid']}' "
            . "in the speech practice activity with course module id '{$this->contextinstanceid}'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/mod/speechpractice/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Maps the object for restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'speechpractice_attempts', 'restore' => 'speechpractice_attempt'];
    }

    /**
     * Maps other values for restore.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['itemid' => ['db' => 'speechpractice_items', 'restore' => 'speechpractice_item']];
    }
}
