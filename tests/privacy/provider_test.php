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

namespace mod_speechpractice\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_speechpractice\local\consent;

/**
 * Tests for the privacy provider.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \context_module The activity. */
    private \context_module $context;

    /** @var \stdClass[] Two learners with the same data. */
    private array $users;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $course = $this->getDataGenerator()->create_course();
        $instance = $generator->create_instance(['course' => $course->id]);
        $this->context = \context_module::instance($instance->cmid);
        $item = $generator->create_item(['speechpracticeid' => $instance->id]);
        foreach ([0, 1] as $i) {
            $this->users[$i] = $this->getDataGenerator()->create_and_enrol($course, 'student');
            $attempt = $generator->create_attempt([
                'itemid' => $item->id, 'userid' => $this->users[$i]->id, 'score' => 70 + $i,
            ]);
            get_file_storage()->create_file_from_string([
                'contextid' => $this->context->id, 'component' => 'mod_speechpractice', 'filearea' => 'recording',
                'itemid' => $attempt->id, 'filepath' => '/', 'filename' => 'recording.webm',
            ], 'VOICE' . $i);
            consent::set($instance->id, $this->users[$i]->id, true);
        }
    }

    /**
     * Counts what is left of both learners.
     *
     * @return int[] Attempts, consents and recordings.
     */
    private function left(): array {
        global $DB;
        return [
            $DB->count_records('speechpractice_attempts'),
            $DB->count_records('speechpractice_consents'),
            count(get_file_storage()->get_area_files($this->context->id, 'mod_speechpractice', 'recording', false, 'id', false)),
        ];
    }

    public function test_both_external_services_are_declared(): void {
        $types = provider::get_metadata(new collection('mod_speechpractice'))->get_collection();
        $names = array_map(fn($type): string => $type->get_name(), $types);
        $this->assertContains('gemini', $names);
        $this->assertContains('speechcloud', $names);
        $this->assertContains('speechpractice_attempts', $names);
        $this->assertContains('speechpractice_consents', $names);
    }

    public function test_contexts_and_users(): void {
        $contexts = provider::get_contexts_for_userid($this->users[0]->id);
        $this->assertEquals([$this->context->id], $contexts->get_contextids());
        $list = new userlist($this->context, 'mod_speechpractice');
        provider::get_users_in_context($list);
        $this->assertEqualsCanonicalizing(array_column($this->users, 'id'), $list->get_userids());
    }

    public function test_export(): void {
        $this->export_context_data_for_user($this->users[0]->id, $this->context, 'mod_speechpractice');
        $writer = writer::with_context($this->context);
        $data = $writer->get_data([get_string('privacy:attempts', 'mod_speechpractice')]);
        $this->assertCount(1, $data->attempts);
        $this->assertEquals(70, $data->attempts[0]->score);
        $this->assertSame(get_string('yes'), $data->consent);
        $path = [get_string('privacy:attempts', 'mod_speechpractice'), $data->attempts[0]->number];
        $this->assertCount(1, $writer->get_files($path));
    }

    public function test_delete_for_one_user(): void {
        provider::delete_data_for_user(
            new approved_contextlist($this->users[0], 'mod_speechpractice', [$this->context->id])
        );
        $this->assertSame([1, 1, 1], $this->left());
        $this->assertCount(0, provider::get_contexts_for_userid($this->users[0]->id)->get_contextids());
    }

    public function test_delete_for_listed_users(): void {
        provider::delete_data_for_users(
            new approved_userlist($this->context, 'mod_speechpractice', [$this->users[1]->id])
        );
        $this->assertSame([1, 1, 1], $this->left());
    }

    public function test_delete_for_everybody(): void {
        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertSame([0, 0, 0], $this->left());
    }
}
