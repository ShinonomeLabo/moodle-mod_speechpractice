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
 * Restore task.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/restore_speechpractice_stepslib.php');

/**
 * Restores one activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_speechpractice_activity_task extends restore_activity_task {
    #[\Override]
    protected function define_my_settings() {
    }

    #[\Override]
    protected function define_my_steps() {
        $this->add_step(new restore_speechpractice_activity_structure_step('speechpractice_structure', 'speechpractice.xml'));
    }

    /**
     * Fields that may hold links to rewrite.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('speechpractice', ['intro'], 'speechpractice')];
    }

    /**
     * Rules that rewrite encoded links.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('SPEECHPRACTICEVIEWBYID', '/mod/speechpractice/view.php?id=$1', 'course_module'),
            new restore_decode_rule('SPEECHPRACTICEINDEX', '/mod/speechpractice/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Rules for restoring old log entries. The activity has none.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [];
    }
}
