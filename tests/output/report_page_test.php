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

namespace mod_speechpractice\output;

use mod_speechpractice\local\consent;

/**
 * Tests for the teacher's list of results.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(report_page::class)]
final class report_page_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var \stdClass Dictation item. */
    private \stdClass $dictation;

    /** @var \stdClass Pronunciation item. */
    private \stdClass $pronunciation;

    /**
     * Creates an activity with two items.
     *
     * @param array $settings Activity settings.
     */
    private function create_activity(array $settings = []): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->enable_scoring();
        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $generator->create_instance($settings + ['course' => $this->course->id]);
        $this->dictation = $generator->create_item(['speechpracticeid' => $this->instance->id, 'type' => 'dictation']);
        $this->pronunciation = $generator->create_item(['speechpracticeid' => $this->instance->id]);
    }

    /**
     * Exports the list as the current user.
     *
     * @return array Rows keyed by learner's first name.
     */
    private function rows(): array {
        global $PAGE;
        $PAGE->set_url('/mod/speechpractice/report.php');
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->instance->cmid);
        $page = new report_page($this->instance, $cm, \context_module::instance($cm->id));
        $data = $page->export_for_template($PAGE->get_renderer('core'));
        return array_column($data['learners'], null, 'name');
    }

    public function test_scores_and_states(): void {
        $this->create_activity();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $create = fn(string $name): \stdClass => $this->getDataGenerator()->create_and_enrol(
            $this->course,
            'student',
            ['firstname' => $name, 'lastname' => 'X']
        );
        [$done, $declined, $waiting, $absent] = array_map($create, ['Done', 'Declined', 'Waiting', 'Absent']);
        $generator->create_attempt(['itemid' => $this->pronunciation->id, 'userid' => $done->id, 'score' => 60]);
        $generator->create_attempt(['itemid' => $this->pronunciation->id, 'userid' => $done->id, 'score' => 90]);
        $generator->create_attempt(['itemid' => $this->dictation->id, 'userid' => $declined->id, 'score' => 80]);
        consent::set($this->instance->id, $declined->id, false);
        $generator->create_attempt([
            'itemid' => $this->pronunciation->id, 'userid' => $waiting->id, 'state' => 'failed',
        ]);

        $rows = $this->rows();
        $this->assertSame('90', $rows['Done X']['cells'][1]['score']);
        $this->assertEquals(2, $rows['Done X']['cells'][1]['count']);
        $this->assertSame('45', $rows['Done X']['grade']);
        $this->assertSame(get_string('statusdeclined', 'mod_speechpractice'), $rows['Declined X']['cells'][1]['status']);
        $this->assertSame(get_string('statuswaiting', 'mod_speechpractice'), $rows['Waiting X']['cells'][1]['status']);
        $this->assertSame('80', $rows['Declined X']['grade']);
        $this->assertSame(get_string('noattempts', 'mod_speechpractice'), $rows['Absent X']['grade']);
        $this->assertSame(get_string('noattempts', 'mod_speechpractice'), $rows['Absent X']['cells'][0]['status']);
    }

    public function test_teacher_only_sees_their_groups(): void {
        $this->create_activity(['groupmode' => SEPARATEGROUPS]);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $mine = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Mine', 'lastname' => 'X']);
        $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Other', 'lastname' => 'X']);
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group->id, $mine->id);

        $this->setUser($teacher);
        $this->assertSame([], $this->rows());
        groups_add_member($group->id, $teacher->id);
        $this->assertSame(['Mine X'], array_keys($this->rows()));
    }

    public function test_a_best_score_of_zero_is_shown(): void {
        global $PAGE;
        $this->create_activity();
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->create_attempt(['itemid' => $this->dictation->id, 'userid' => $user->id, 'score' => 0]);
        $PAGE->set_url('/mod/speechpractice/report.php');
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->instance->cmid);
        $page = new report_page($this->instance, $cm, \context_module::instance($cm->id));
        $output = $PAGE->get_renderer('core');
        $html = $output->render_from_template('mod_speechpractice/report', $page->export_for_template($output));
        $this->assertStringContainsString('speechpractice-best">0<', $html);
    }

    public function test_numbers_match_the_learners_page(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $this->course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->instance = $generator->create_instance(['course' => $this->course->id]);
        foreach (['listen', 'dictation', 'listen', 'pronunciation'] as $type) {
            $generator->create_item(['speechpracticeid' => $this->instance->id, 'type' => $type]);
        }
        $PAGE->set_url('/mod/speechpractice/report.php');
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->instance->cmid);
        $page = new report_page($this->instance, $cm, \context_module::instance($cm->id));
        $data = $page->export_for_template($PAGE->get_renderer('core'));

        $this->assertSame([2, 4], array_column($data['items'], 'number'));
        // The template only repeats lists, so the cells must not keep the keys of the items.
        $this->assertSame([0, 1], array_keys($data['learners'][0]['cells']));
    }
}
