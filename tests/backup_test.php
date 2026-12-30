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

namespace mod_speechpractice;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for backup and restore.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class backup_test extends \advanced_testcase {
    /**
     * Backs up a course and restores it as a new course.
     *
     * @param \stdClass $course The course.
     * @param bool $users Whether to include user data.
     * @return int The new course id.
     */
    private function copy_course(\stdClass $course, bool $users): int {
        global $CFG, $USER;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value($users);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newid = \restore_dbops::create_new_course('Copy', 'copy' . (int) $users, $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value($users);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newid;
    }

    /**
     * Creates a course with one attempt, one recording and one consent.
     *
     * @return array Course, learner and activity.
     */
    private function create_course_with_attempt(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $instance = $generator->create_instance(['course' => $course->id, 'maxattempts' => 3]);
        $generator->create_item(['speechpracticeid' => $instance->id, 'content' => 'First']);
        $item = $generator->create_item(['speechpracticeid' => $instance->id, 'content' => 'Second', 'hint' => 'Hint']);
        $attempt = $generator->create_attempt(['itemid' => $item->id, 'userid' => $user->id, 'score' => 78]);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($instance->cmid)->id,
            'component' => 'mod_speechpractice',
            'filearea' => 'recording',
            'itemid' => $attempt->id,
            'filepath' => '/',
            'filename' => 'recording.webm',
        ], 'voice');
        $DB->insert_record('speechpractice_consents', [
            'speechpracticeid' => $instance->id, 'userid' => $user->id, 'granted' => 1, 'timemodified' => 5,
        ]);
        return [$course, $user, $instance];
    }

    public function test_copy_with_user_data(): void {
        global $DB;
        [$course, $user] = $this->create_course_with_attempt();

        $newid = $this->copy_course($course, true);

        $copy = $DB->get_record('speechpractice', ['course' => $newid], '*', MUST_EXIST);
        $this->assertEquals(3, $copy->maxattempts);
        $items = array_values($DB->get_records('speechpractice_items', ['speechpracticeid' => $copy->id], 'sortorder'));
        $this->assertSame(['First', 'Second'], array_column($items, 'content'));
        $this->assertSame('Hint', $items[1]->hint);
        $attempt = $DB->get_record('speechpractice_attempts', ['itemid' => $items[1]->id], '*', MUST_EXIST);
        $this->assertEquals($user->id, $attempt->userid);
        $this->assertEquals(78, $attempt->score);
        $this->assertTrue($DB->record_exists('speechpractice_consents', [
            'speechpracticeid' => $copy->id, 'userid' => $user->id, 'granted' => 1,
        ]));
        $cm = get_coursemodule_from_instance('speechpractice', $copy->id);
        $file = get_file_storage()->get_file(
            \context_module::instance($cm->id)->id,
            'mod_speechpractice',
            'recording',
            $attempt->id,
            '/',
            'recording.webm'
        );
        $this->assertNotFalse($file);
        $this->assertSame('voice', $file->get_content());
    }

    public function test_copy_without_user_data(): void {
        global $DB;
        [$course] = $this->create_course_with_attempt();

        $newid = $this->copy_course($course, false);

        $copy = $DB->get_record('speechpractice', ['course' => $newid], '*', MUST_EXIST);
        $this->assertSame(2, $DB->count_records('speechpractice_items', ['speechpracticeid' => $copy->id]));
        $this->assertSame(1, $DB->count_records('speechpractice_attempts'));
        $this->assertSame(1, $DB->count_records('speechpractice_consents'));
    }
}
