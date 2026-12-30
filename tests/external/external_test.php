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

namespace mod_speechpractice\external;

use core_external\external_api;
use mod_speechpractice\fixtures\fake_assessor;
use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\exception;
use mod_speechpractice\local\consent;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fake_assessor.php');

/**
 * Tests for the functions the learner's page calls.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(submit_recording::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(assess_attempt::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(submit_dictation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_consent::class)]
final class external_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var \stdClass The learner. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->enable_scoring();
        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $generator->create_instance(['course' => $this->course->id, 'maxattempts' => 2]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        consent::set($this->instance->id, $this->student->id, true);
        $this->setUser($this->student);
    }

    /**
     * Creates an item.
     *
     * @param string $type Item type.
     * @return \stdClass
     */
    private function item(string $type): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_item(['speechpracticeid' => $this->instance->id, 'type' => $type, 'content' => 'Window seat.']);
    }

    /**
     * Saves a recording as the current user.
     *
     * @param array $answers Prepared answers of the scoring service.
     * @return int Attempt id.
     */
    private function record(array $answers): int {
        \core\di::set(assessor::class, new fake_assessor($answers));
        $result = submit_recording::execute($this->item('pronunciation')->id, base64_encode('VOICE'), 'audio/webm');
        return external_api::clean_returnvalue(submit_recording::execute_returns(), $result)['attemptid'];
    }

    public function test_recording_is_scored(): void {
        $id = $this->record([62]);
        $result = external_api::clean_returnvalue(assess_attempt::execute_returns(), assess_attempt::execute($id));
        $this->assertSame('scored', $result['state']);
        $this->assertSame(1, $result['attemptsleft']);
        $this->assertStringContainsString('62', $result['html']);
        $this->assertStringContainsString('Window', $result['model']);
        $this->assertStringContainsString(get_string('aiestimate', 'mod_speechpractice'), $result['html']);
    }

    public function test_failure_offers_another_try_instead_of_a_score(): void {
        $id = $this->record([new exception('assesstimeout')]);
        $result = external_api::clean_returnvalue(assess_attempt::execute_returns(), assess_attempt::execute($id));
        $this->assertSame('failed', $result['state']);
        $this->assertStringContainsString('data-action="assess"', $result['html']);
        $this->assertStringNotContainsString(get_string('aiestimate', 'mod_speechpractice'), $result['html']);
    }

    public function test_recording_must_be_base64(): void {
        \core\di::set(assessor::class, new fake_assessor([]));
        $this->expectException(\invalid_parameter_exception::class);
        submit_recording::execute($this->item('pronunciation')->id, '***', 'audio/webm');
    }

    public function test_another_learner_cannot_use_the_attempt(): void {
        $id = $this->record([62]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->expectException(\moodle_exception::class);
        assess_attempt::execute($id);
    }

    public function test_teacher_can_have_it_scored_again(): void {
        $id = $this->record([62]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'teacher'));
        $this->assertSame('scored', assess_attempt::execute($id)['state']);
    }

    public function test_dictation(): void {
        $result = external_api::clean_returnvalue(
            submit_dictation::execute_returns(),
            submit_dictation::execute($this->item('dictation')->id, 'window seat')
        );
        $this->assertSame('scored', $result['state']);
        $this->assertStringContainsString('100', $result['html']);
        $this->assertStringNotContainsString(get_string('aiestimate', 'mod_speechpractice'), $result['html']);
    }

    public function test_submitting_needs_the_capability(): void {
        $item = $this->item('dictation');
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'teacher'));
        $this->expectException(\required_capability_exception::class);
        submit_dictation::execute($item->id, 'window seat');
    }

    public function test_consent(): void {
        set_consent::execute($this->instance->id, false);
        $this->assertFalse(consent::get($this->instance->id, $this->student->id));
    }
}
