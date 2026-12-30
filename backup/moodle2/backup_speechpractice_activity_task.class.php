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
 * Backup task.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/backup_speechpractice_stepslib.php');

/**
 * Backs up one activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_speechpractice_activity_task extends backup_activity_task {
    #[\Override]
    protected function define_my_settings() {
    }

    #[\Override]
    protected function define_my_steps() {
        $this->add_step(new backup_speechpractice_activity_structure_step('speechpractice_structure', 'speechpractice.xml'));
    }

    /**
     * Encodes links to the activity so that restore can rewrite them.
     *
     * @param string $content HTML.
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot . '/mod/speechpractice', '/');
        $content = preg_replace('/(' . $base . '\/index\.php\?id=)([0-9]+)/', '$@SPEECHPRACTICEINDEX*$2@$', $content);
        return preg_replace('/(' . $base . '\/view\.php\?id=)([0-9]+)/', '$@SPEECHPRACTICEVIEWBYID*$2@$', $content);
    }
}
