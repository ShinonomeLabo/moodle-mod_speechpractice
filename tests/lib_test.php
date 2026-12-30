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

/**
 * Tests for the module callbacks.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class lib_test extends \advanced_testcase {
    public function test_add_instance_creates_grade_item(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('speechpractice', ['course' => $course->id]);

        $grades = grade_get_grades($course->id, 'mod', 'speechpractice', $instance->id);
        $this->assertEquals(100.0, $grades->items[0]->grademax);
    }

    public function test_delete_instance_removes_rows(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $instance = $generator->create_instance(['course' => $course->id]);
        $item = $generator->create_item(['speechpracticeid' => $instance->id]);
        $generator->create_attempt(['itemid' => $item->id, 'userid' => $user->id, 'score' => 50]);
        $DB->insert_record('speechpractice_consents', [
            'speechpracticeid' => $instance->id, 'userid' => $user->id, 'granted' => 1, 'timemodified' => 1,
        ]);

        speechpractice_delete_instance($instance->id);

        foreach (['speechpractice', 'speechpractice_items', 'speechpractice_attempts', 'speechpractice_consents'] as $table) {
            $this->assertSame(0, $DB->count_records($table), $table);
        }
    }

    public function test_supports(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/speechpractice/lib.php');
        $this->assertTrue(plugin_supports('mod', 'speechpractice', FEATURE_BACKUP_MOODLE2));
        $this->assertTrue(plugin_supports('mod', 'speechpractice', FEATURE_GRADE_HAS_GRADE));
        $this->assertTrue(plugin_supports('mod', 'speechpractice', FEATURE_COMPLETION_TRACKS_VIEWS));
        $this->assertSame(MOD_PURPOSE_ASSESSMENT, plugin_supports('mod', 'speechpractice', FEATURE_MOD_PURPOSE));
    }

    public function test_course_reset_removes_answers_and_keeps_items(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $generator->create_instance(['course' => $course->id, 'duedate' => 1000000]);
        $item = $generator->create_item(['speechpracticeid' => $instance->id, 'type' => 'dictation']);
        $generator->create_attempt(['itemid' => $item->id, 'userid' => $user->id, 'score' => 50]);
        speechpractice_update_grades($instance);

        reset_course_userdata((object) [
            'id' => $course->id, 'courseid' => $course->id, 'reset_speechpractice' => 1,
            'timeshift' => DAYSECS, 'reset_start_date' => 1, 'reset_start_date_old' => 1,
        ]);

        $this->assertSame(0, $DB->count_records('speechpractice_attempts'));
        $this->assertSame(1, $DB->count_records('speechpractice_items'));
        $grades = grade_get_grades($course->id, 'mod', 'speechpractice', $instance->id, $user->id);
        $this->assertNull($grades->items[0]->grades[$user->id]->grade);
    }
}
