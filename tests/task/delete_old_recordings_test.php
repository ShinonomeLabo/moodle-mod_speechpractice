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
 * Tests for deleting recordings after the retention period.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(delete_old_recordings::class)]
final class delete_old_recordings_test extends \advanced_testcase {
    /** @var int Activity context id. */
    private int $contextid;

    /**
     * Creates an attempt with a recording.
     *
     * @param int $days Age in days.
     * @return \stdClass
     */
    private function attempt(int $days): \stdClass {
        global $DB;
        $time = time() - $days * DAYSECS - 60;
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $instance = $generator->create_instance(['course' => $this->getDataGenerator()->create_course()->id]);
        $item = $generator->create_item(['speechpracticeid' => $instance->id]);
        $user = $this->getDataGenerator()->create_user();
        $attempt = $generator->create_attempt([
            'itemid' => $item->id, 'userid' => $user->id, 'score' => 78, 'timecreated' => $time,
        ]);
        $this->contextid = \context_module::instance($instance->cmid)->id;
        get_file_storage()->create_file_from_string([
            'contextid' => $this->contextid, 'component' => 'mod_speechpractice', 'filearea' => 'recording',
            'itemid' => $attempt->id, 'filepath' => '/', 'filename' => 'recording.webm', 'timecreated' => $time,
        ], 'VOICE');
        return $DB->get_record('speechpractice_attempts', ['id' => $attempt->id]);
    }

    /**
     * Runs the task.
     */
    private function run_task(): void {
        ob_start();
        (new delete_old_recordings())->execute();
        ob_end_clean();
    }

    public function test_only_old_recordings_go_and_scores_stay(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('retentiondays', 180, 'mod_speechpractice');
        $old = $this->attempt(180);
        $new = $this->attempt(179);
        $this->run_task();
        $this->assertNull(\mod_speechpractice\local\attempt_manager::recording($old));
        $this->assertNotNull(\mod_speechpractice\local\attempt_manager::recording($new));
        $this->assertEquals(78, $DB->get_field('speechpractice_attempts', 'score', ['id' => $old->id]));
    }

    public function test_zero_keeps_everything(): void {
        $this->resetAfterTest();
        set_config('retentiondays', 0, 'mod_speechpractice');
        $old = $this->attempt(2000);
        $this->run_task();
        $this->assertNotNull(\mod_speechpractice\local\attempt_manager::recording($old));
    }

    /**
     * Whether stored speech survives.
     *
     * @return array
     */
    public static function storage_provider(): array {
        return ['allowed' => [1, false], 'not allowed' => [0, true]];
    }

    /**
     * Checks stored model speech.
     *
     * @param int $allowed Site setting.
     * @param bool $empty Whether the storage should be empty afterwards.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('storage_provider')]
    public function test_stored_speech_follows_the_setting(int $allowed, bool $empty): void {
        $this->resetAfterTest();
        set_config('allowaudiostorage', $allowed, 'mod_speechpractice');
        get_file_storage()->create_file_from_string([
            'contextid' => SYSCONTEXTID, 'component' => 'mod_speechpractice', 'filearea' => 'speech',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'a.mp3',
        ], 'MP3');
        $this->run_task();
        $this->assertSame($empty, get_file_storage()->is_area_empty(SYSCONTEXTID, 'mod_speechpractice', 'speech'));
    }
}
