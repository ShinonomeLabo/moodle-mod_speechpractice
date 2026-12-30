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

use mod_speechpractice\fixtures\busy_lock_factory;
use mod_speechpractice\fixtures\fake_assessor;
use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\exception;
use mod_speechpractice\task\assess_attempt_task;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/busy_lock_factory.php');
require_once(__DIR__ . '/../fixtures/fake_assessor.php');

/**
 * Tests for saving and scoring answers.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(attempt_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(assess_attempt_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(consent::class)]
final class attempt_manager_test extends \advanced_testcase {
    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var \stdClass The learner. */
    private \stdClass $user;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->enable_scoring();
        $course = $this->getDataGenerator()->create_course();
        $this->user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->instance = $generator->create_instance(['course' => $course->id]);
        consent::set($this->instance->id, $this->user->id, true);
        $this->setUser($this->user);
    }

    /**
     * Creates an item.
     *
     * @param string $type Item type.
     * @return \stdClass
     */
    private function item(string $type = 'pronunciation'): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')->create_item([
            'speechpracticeid' => $this->instance->id, 'type' => $type, 'content' => 'Window seat.',
        ]);
    }

    /**
     * Creates the class under test.
     *
     * @param array $answers Prepared answers.
     * @return attempt_manager
     */
    private function manager(array $answers = []): attempt_manager {
        \core\di::set(assessor::class, new fake_assessor($answers));
        return \core\di::get(attempt_manager::class);
    }

    /**
     * Changes a setting of the activity.
     *
     * @param string $field Field.
     * @param int $value Value.
     */
    private function set_instance(string $field, int $value): void {
        global $DB;
        $DB->set_field('speechpractice', $field, $value, ['id' => $this->instance->id]);
    }

    /**
     * The learner's grade in the gradebook.
     *
     * @return float|null
     */
    private function gradebook(): ?float {
        $grades = grade_get_grades($this->instance->course, 'mod', 'speechpractice', $this->instance->id, $this->user->id);
        $grade = $grades->items[0]->grades[$this->user->id]->grade;
        return $grade === null ? null : (float) $grade;
    }

    public function test_recording_is_kept_before_scoring(): void {
        $attempt = $this->manager()->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm;codecs=opus');
        $this->assertSame('pending', $attempt->state);
        $file = attempt_manager::recording($attempt);
        $this->assertSame('VOICE', $file->get_content());
        $this->assertSame('audio/webm', $file->get_mimetype());
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(assess_attempt_task::class));
    }

    public function test_scoring(): void {
        $manager = $this->manager([78]);
        $attempt = $manager->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $attempt = $manager->assess($attempt->id);
        $this->assertSame('scored', $attempt->state);
        $this->assertEquals(78, $attempt->score);
        $this->assertSame('fake', $attempt->model);
        $result = json_decode($attempt->result, true);
        $this->assertSame(['Window', 'seat'], array_column($result['words'], 'text'));
        $this->assertSame(78.0, $this->gradebook());
    }

    public function test_failed_scoring_keeps_the_recording_and_gives_no_score(): void {
        $manager = $this->manager([new exception('assessfailed'), 85]);
        $attempt = $manager->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $attempt = $manager->assess($attempt->id);
        $this->assertSame('failed', $attempt->state);
        $this->assertSame('assessfailed', $attempt->errorcode);
        $this->assertNull($attempt->score);
        $this->assertNotNull(attempt_manager::recording($attempt));
        $this->assertNull($this->gradebook());
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(assess_attempt_task::class));

        $attempt = $manager->assess($attempt->id);
        $this->assertSame('scored', $attempt->state);
        $this->assertNull($attempt->errorcode);
    }

    public function test_scored_attempt_is_not_sent_again(): void {
        $manager = $this->manager([78, 10]);
        $attempt = $manager->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $manager->assess($attempt->id);
        $this->assertEquals(78, $manager->assess($attempt->id)->score);
        $this->assertCount(1, \core\di::get(assessor::class)->requests);
    }

    public function test_task_scores_what_the_browser_left(): void {
        global $DB;
        $attempt = $this->manager([70])->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $task = \core\task\manager::get_adhoc_tasks(assess_attempt_task::class);
        reset($task)->execute();
        $this->assertEquals(70, $DB->get_field('speechpractice_attempts', 'score', ['id' => $attempt->id]));
    }

    public function test_task_stops_after_three_tries(): void {
        $this->manager()->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $tasks = \core\task\manager::get_adhoc_tasks(assess_attempt_task::class);
        $this->assertSame(3, reset($tasks)->get_attempts_available());
    }

    public function test_task_reports_failure_so_that_it_is_retried(): void {
        $this->manager([new exception('assesstimeout')])
            ->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $tasks = \core\task\manager::get_adhoc_tasks(assess_attempt_task::class);
        $this->expectException(\moodle_exception::class);
        reset($tasks)->execute();
    }

    public function test_task_ignores_a_deleted_attempt(): void {
        global $DB;
        $this->manager()->save_recording($this->item(), $this->user->id, 'VOICE', 'audio/webm');
        $DB->delete_records('speechpractice_attempts');
        $tasks = \core\task\manager::get_adhoc_tasks(assess_attempt_task::class);
        reset($tasks)->execute();
        $this->assertSame([], \core\di::get(assessor::class)->requests);
    }

    public function test_silent_recording_is_not_counted(): void {
        $this->set_instance('maxattempts', 1);
        $item = $this->item();
        $manager = $this->manager(['silent', 90]);
        $attempt = $manager->assess($manager->save_recording($item, $this->user->id, 'V', 'audio/webm')->id);
        $this->assertSame('rejected', $attempt->state);
        $this->assertNull($attempt->score);
        $this->assertSame(1, attempt_manager::attempts_left($item, $this->user->id));

        $manager->assess($manager->save_recording($item, $this->user->id, 'V', 'audio/webm')->id);
        $this->assertSame(0, attempt_manager::attempts_left($item, $this->user->id));
        $this->expectExceptionMessage(get_string('errormaxattempts', 'mod_speechpractice'));
        $manager->save_recording($item, $this->user->id, 'V', 'audio/webm');
    }

    public function test_second_click_while_saving_is_refused(): void {
        global $CFG, $DB;
        $item = $this->item('dictation');
        $manager = $this->manager();
        $CFG->lock_factory = busy_lock_factory::class;
        try {
            $manager->save_dictation($item, $this->user->id, 'Window seat');
            $this->fail('An exception was expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('errorsaving', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records('speechpractice_attempts'));
    }

    public function test_after_the_due_date(): void {
        $this->set_instance('duedate', time() - 1);
        $this->expectExceptionMessage(get_string('errorduedate', 'mod_speechpractice'));
        $this->manager()->save_dictation($this->item('dictation'), $this->user->id, 'Window');
    }

    public function test_recording_needs_consent(): void {
        consent::set($this->instance->id, $this->user->id, false);
        $this->expectExceptionMessage(get_string('errorconsent', 'mod_speechpractice'));
        $this->manager()->save_recording($this->item(), $this->user->id, 'V', 'audio/webm');
    }

    public function test_withdrawn_consent_stops_scoring(): void {
        $manager = $this->manager([80]);
        $attempt = $manager->save_recording($this->item(), $this->user->id, 'V', 'audio/webm');
        consent::set($this->instance->id, $this->user->id, false);
        try {
            $manager->assess($attempt->id);
            $this->fail('An exception was expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('errorconsent', $e->errorcode);
        }
        $this->assertSame([], \core\di::get(assessor::class)->requests);
    }

    public function test_recording_needs_the_age_setting(): void {
        set_config('adultsonly', 0, 'mod_speechpractice');
        $this->expectExceptionMessage(get_string('assessnotconfigured', 'mod_speechpractice'));
        $this->manager()->save_recording($this->item(), $this->user->id, 'V', 'audio/webm');
    }

    /**
     * Recordings that are refused.
     *
     * @return array
     */
    public static function bad_recording_provider(): array {
        return [
            'too large' => [str_repeat('a', 10 * 1024 * 1024 + 1), 'audio/webm'],
            'empty' => ['', 'audio/webm'],
            'not audio' => ['<html>', 'text/html'],
        ];
    }

    /**
     * Checks that a recording is refused.
     *
     * @param string $audio Data.
     * @param string $mimetype Type.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('bad_recording_provider')]
    public function test_bad_recording(string $audio, string $mimetype): void {
        $this->expectExceptionMessage(get_string('errorrecording', 'mod_speechpractice'));
        $this->manager()->save_recording($this->item(), $this->user->id, $audio, $mimetype);
    }

    public function test_dictation(): void {
        $attempt = $this->manager()->save_dictation($this->item('dictation'), $this->user->id, 'window seat');
        $this->assertSame('scored', $attempt->state);
        $this->assertEquals(100, $attempt->score);
        $this->assertSame('window seat', $attempt->response);
        $this->assertSame(100.0, $this->gradebook());
    }

    public function test_empty_dictation(): void {
        $this->expectExceptionMessage(get_string('errorempty', 'mod_speechpractice'));
        $this->manager()->save_dictation($this->item('dictation'), $this->user->id, "  \n");
    }

    public function test_comments_use_the_language_of_the_learner(): void {
        global $DB;
        $manager = $this->manager([80]);
        $attempt = $manager->save_recording($this->item(), $this->user->id, 'V', 'audio/webm');
        $DB->set_field('user', 'lang', 'ja', ['id' => $this->user->id]);
        $this->setAdminUser();
        $manager->assess($attempt->id);
        $this->assertSame('ja', \core\di::get(assessor::class)->requests[0]->feedbacklang);
    }

    public function test_a_recording_that_cannot_be_stored_uses_no_attempt(): void {
        global $DB;
        $manager = $this->manager();
        $item = $this->item();
        $first = $manager->save_recording($item, $this->user->id, 'VOICE', 'audio/webm');
        // Files that already sit where the next recording would go make storing it fail.
        $record = ['contextid' => \context_module::instance($this->instance->cmid)->id, 'component' => 'mod_speechpractice',
            'filearea' => 'recording', 'filepath' => '/', 'filename' => 'recording.webm'];
        foreach (range(1, 5) as $step) {
            get_file_storage()->create_file_from_string($record + ['itemid' => $first->id + $step], 'X');
        }
        try {
            $manager->save_recording($item, $this->user->id, 'VOICE', 'audio/webm');
            $this->fail('Storing must fail.');
        } catch (\stored_file_creation_exception) {
            $this->assertSame(1, $DB->count_records('speechpractice_attempts', ['itemid' => $item->id]));
        }
    }
}
