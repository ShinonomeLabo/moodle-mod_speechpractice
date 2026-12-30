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
 * Data generator.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Data generator for mod_speechpractice.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_speechpractice_generator extends testing_module_generator {
    /**
     * Creates an activity.
     *
     * @param array|stdClass|null $record Activity settings.
     * @param array|null $options Course module options.
     * @return stdClass The activity with its cmid.
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        $record->grade ??= 100;
        $record->maxattempts ??= 0;
        $record->duedate ??= 0;
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Fills in the site settings that pronunciation scoring needs.
     */
    public function enable_scoring(): void {
        set_config('adultsonly', 1, 'mod_speechpractice');
        set_config('gatewayurl', 'https://gateway.example.com/v1/a/b', 'mod_speechpractice');
        foreach (['gatewaytoken', 'geminikey', 'geminimodel'] as $name) {
            set_config($name, 'test', 'mod_speechpractice');
        }
    }

    /**
     * Creates an item.
     *
     * @param array $data Needs speechpracticeid.
     * @return stdClass The item.
     */
    public function create_item(array $data): stdClass {
        global $DB;
        $item = (object) ($data + [
            'type' => 'pronunciation',
            'content' => "I'd like a window seat, please.",
            'lang' => 'en_us',
            'voice' => 'Testvoice',
            'hint' => '',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $item->sortorder ??= 1 + (int) $DB->get_field(
            'speechpractice_items',
            'MAX(sortorder)',
            ['speechpracticeid' => $item->speechpracticeid]
        );
        $item->id = $DB->insert_record('speechpractice_items', $item);
        return $DB->get_record('speechpractice_items', ['id' => $item->id], '*', MUST_EXIST);
    }

    /**
     * Creates an attempt without a recording.
     *
     * @param array $data Needs itemid and userid.
     * @return stdClass The attempt.
     */
    public function create_attempt(array $data): stdClass {
        global $DB;
        $attempt = (object) ($data + ['state' => 'scored', 'timecreated' => time(), 'timemodified' => time()]);
        $attempt->id = $DB->insert_record('speechpractice_attempts', $attempt);
        return $DB->get_record('speechpractice_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
    }
}
