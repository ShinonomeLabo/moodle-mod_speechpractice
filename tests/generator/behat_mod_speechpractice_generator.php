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
 * Creates items for browser tests.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_speechpractice_generator extends behat_generator_base {
    #[\Override]
    protected function get_creatable_entities(): array {
        return [
            'items' => [
                'singular' => 'item',
                'datagenerator' => 'item',
                'required' => ['speechpractice', 'type', 'content'],
                'switchids' => ['speechpractice' => 'speechpracticeid'],
            ],
        ];
    }

    /**
     * Finds an activity.
     *
     * @param string $name Name or id number.
     * @return int
     */
    protected function get_speechpractice_id(string $name): int {
        return $this->get_cm_by_activity_name('speechpractice', $name)->instance;
    }
}
