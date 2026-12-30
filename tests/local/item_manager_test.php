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
 * Tests for editing items.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(item_manager::class)]
final class item_manager_test extends \advanced_testcase {
    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var item_manager The class under test. */
    private item_manager $manager;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->instance = $this->getDataGenerator()->create_module('speechpractice', ['course' => $course->id]);
        $this->manager = item_manager::for_instance($this->instance->id);
    }

    /**
     * Form data for an item.
     *
     * @param array $changes Fields to change.
     * @return \stdClass
     */
    private function data(array $changes = []): \stdClass {
        return (object) ($changes + [
            'type' => 'pronunciation', 'content' => 'A window seat.', 'lang' => 'en_us', 'voice' => 'Tom', 'hint' => '',
        ]);
    }

    /**
     * Texts and the error each should give.
     *
     * @return array
     */
    public static function validation_provider(): array {
        return [
            'listen at the limit' => ['listen', str_repeat('あ', 500), null],
            'listen over the limit' => ['listen', str_repeat('あ', 501), 'errortoolong'],
            'pronunciation at the limit' => ['pronunciation', str_repeat('a', 300), null],
            'pronunciation over the limit' => ['pronunciation', str_repeat('a', 301), 'errortoolong'],
            'pronunciation without words' => ['pronunciation', '?! 😀', 'errornowords'],
            'dictation without words' => ['dictation', '...', 'errornowords'],
            'blank' => ['listen', "  \n", 'errornowords'],
            'mixed voices in listen' => ['listen', 'は [[en_us/Tom|Hi.]]', null],
            'mixed voices in dictation' => ['dictation', 'は [[en_us/Tom|Hi.]]', 'errormixedonlylisten'],
            'mixed voices in pronunciation' => ['pronunciation', 'は [[en_us/Tom|Hi.]]', 'errormixedonlylisten'],
        ];
    }

    /**
     * Checks a text.
     *
     * @param string $type Item type.
     * @param string $content Text.
     * @param string|null $error Expected string key.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('validation_provider')]
    public function test_validate(string $type, string $content, ?string $error): void {
        $errors = item_manager::validate($this->data(['type' => $type, 'content' => $content]));
        $this->assertSame($error === null ? [] : ['content' => $error], $errors);
    }

    public function test_create_refuses_invalid_data(): void {
        $this->expectException(\moodle_exception::class);
        $this->manager->create($this->data(['content' => '?!']));
    }

    public function test_items_are_numbered_and_moved(): void {
        $first = $this->manager->create($this->data(['content' => 'One']));
        $this->manager->create($this->data(['content' => 'Two']));
        $third = $this->manager->create($this->data(['content' => 'Three']));

        $this->manager->move($third->id, -1);
        $this->manager->move($first->id, -1);
        $this->assertSame(['One', 'Three', 'Two'], array_column($this->manager->all(), 'content'));

        $this->manager->delete($first->id);
        $this->assertEquals([1, 2], array_column($this->manager->all(), 'sortorder'));
    }

    public function test_duplicate_is_placed_after_the_original(): void {
        $first = $this->manager->create($this->data(['content' => 'One', 'hint' => 'H']));
        $this->manager->create($this->data(['content' => 'Two']));
        $copy = $this->manager->duplicate($first->id);
        $this->assertSame(['One', 'One', 'Two'], array_column($this->manager->all(), 'content'));
        $this->assertSame('H', $copy->hint);
        $this->assertEquals(2, $copy->sortorder);
    }

    public function test_answered_item_keeps_its_text(): void {
        $item = $this->manager->create($this->data());
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_attempt(['itemid' => $item->id, 'userid' => $user->id, 'score' => 60]);

        $this->manager->update($item->id, $this->data(['voice' => 'Beth', 'hint' => 'New']));
        $this->assertSame('Beth', $this->manager->get($item->id)->voice);
        $this->assertSame('New', $this->manager->get($item->id)->hint);

        $this->expectExceptionMessage(get_string('erroranswered', 'mod_speechpractice'));
        $this->manager->update($item->id, $this->data(['content' => 'Another']));
    }

    public function test_delete_removes_attempts_and_recordings(): void {
        global $DB;
        $item = $this->manager->create($this->data());
        $user = $this->getDataGenerator()->create_user();
        $attempt = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_attempt(['itemid' => $item->id, 'userid' => $user->id, 'score' => 60]);
        $contextid = \context_module::instance($this->instance->cmid)->id;
        get_file_storage()->create_file_from_string([
            'contextid' => $contextid, 'component' => 'mod_speechpractice', 'filearea' => 'recording',
            'itemid' => $attempt->id, 'filepath' => '/', 'filename' => 'recording.webm',
        ], 'voice');

        $this->manager->delete($item->id);

        $this->assertSame(0, $DB->count_records('speechpractice_attempts'));
        $this->assertTrue(get_file_storage()->is_area_empty($contextid, 'mod_speechpractice', 'recording'));
    }

    public function test_item_of_another_activity_is_refused(): void {
        $other = $this->getDataGenerator()->create_module('speechpractice', ['course' => $this->instance->course]);
        $item = item_manager::for_instance($other->id)->create($this->data());
        $this->expectException(\dml_missing_record_exception::class);
        $this->manager->delete($item->id);
    }
}
