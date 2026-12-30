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

namespace mod_speechpractice\local;

/**
 * Tests for the activity grade.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(grading::class)]
final class grading_test extends \advanced_testcase {
    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var \stdClass The learner. */
    private \stdClass $user;

    /** @var \stdClass Dictation item. */
    private \stdClass $dictation;

    /** @var \stdClass Pronunciation item. */
    private \stdClass $pronunciation;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->enable_scoring();
        $course = $this->getDataGenerator()->create_course();
        $this->user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->instance = $generator->create_instance(['course' => $course->id]);
        $generator->create_item(['speechpracticeid' => $this->instance->id, 'type' => 'listen']);
        $this->dictation = $generator->create_item(['speechpracticeid' => $this->instance->id, 'type' => 'dictation']);
        $this->pronunciation = $generator->create_item(['speechpracticeid' => $this->instance->id]);
    }

    /**
     * Adds an attempt.
     *
     * @param \stdClass $item The item.
     * @param float|null $score Score.
     * @param string $state State.
     */
    private function attempt(\stdClass $item, ?float $score, string $state = 'scored'): void {
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')->create_attempt([
            'itemid' => $item->id, 'userid' => $this->user->id, 'score' => $score, 'state' => $state,
        ]);
    }

    /**
     * Calculates the learner's grade.
     *
     * @return float|null
     */
    private function grade(): ?float {
        return grading::calculate($this->instance, $this->user->id);
    }

    public function test_average_of_both_items(): void {
        $this->attempt($this->dictation, 80);
        $this->attempt($this->pronunciation, 60);
        $this->assertSame(70.0, $this->grade());
    }

    public function test_item_not_done_counts_as_zero(): void {
        $this->attempt($this->dictation, 80);
        $this->assertSame(40.0, $this->grade());
    }

    public function test_best_attempt_counts(): void {
        $this->attempt($this->dictation, 100);
        foreach ([50, 90, 70] as $score) {
            $this->attempt($this->pronunciation, $score);
        }
        $this->assertSame(95.0, $this->grade());
    }

    public function test_attempt_waiting_for_a_score_is_left_out(): void {
        $this->attempt($this->dictation, 80);
        $this->attempt($this->pronunciation, null, 'pending');
        $this->assertSame(80.0, $this->grade());
        $this->attempt($this->pronunciation, null, 'failed');
        $this->assertSame(80.0, $this->grade());
    }

    public function test_silent_recording_is_the_same_as_not_done(): void {
        $this->attempt($this->pronunciation, null, 'rejected');
        $this->assertNull($this->grade());
        $this->attempt($this->dictation, 80);
        $this->assertSame(40.0, $this->grade());
    }

    public function test_declined_consent_leaves_pronunciation_out(): void {
        $this->attempt($this->dictation, 80);
        consent::set($this->instance->id, $this->user->id, false);
        $this->assertSame(80.0, $this->grade());
    }

    public function test_no_grade_when_nothing_is_left(): void {
        global $DB;
        $DB->delete_records('speechpractice_items', ['id' => $this->dictation->id]);
        $this->attempt($this->pronunciation, 60);
        consent::set($this->instance->id, $this->user->id, false);
        $this->assertNull($this->grade());
    }

    public function test_scoring_switched_off_does_not_cost_points(): void {
        $this->attempt($this->dictation, 80);
        set_config('adultsonly', 0, 'mod_speechpractice');
        $this->assertSame(80.0, $this->grade());
        $this->attempt($this->pronunciation, 60);
        $this->assertSame(70.0, $this->grade());
    }

    public function test_no_grade_before_the_first_attempt(): void {
        $this->assertNull($this->grade());
    }

    public function test_grade_follows_the_maximum(): void {
        $this->instance->grade = 50;
        $this->attempt($this->dictation, 80);
        $this->attempt($this->pronunciation, 60);
        $this->assertSame(35.0, $this->grade());
    }

    public function test_gradebook_is_updated_when_items_change(): void {
        $this->attempt($this->dictation, 80);
        $this->attempt($this->pronunciation, 60);
        item_manager::for_instance($this->instance->id)->delete($this->pronunciation->id);

        $grades = grade_get_grades($this->instance->course, 'mod', 'speechpractice', $this->instance->id, $this->user->id);
        $this->assertEquals(80, $grades->items[0]->grades[$this->user->id]->grade);
    }
}
