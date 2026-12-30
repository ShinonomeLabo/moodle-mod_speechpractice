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

namespace mod_speechpractice\local\speechcloud;

/**
 * Tests for the limit on simultaneous connections.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(slots::class)]
final class slots_test extends \advanced_testcase {
    public function test_busy_when_every_slot_is_taken(): void {
        $this->resetAfterTest();
        set_config('speechcloudslots', 1, 'mod_speechpractice');
        $slots = new slots();
        $this->expectExceptionObject(new exception('busy'));
        $slots->run(fn() => $slots->run(fn() => 'inner', 0.3));
    }

    public function test_second_slot_is_used(): void {
        $this->resetAfterTest();
        set_config('speechcloudslots', 2, 'mod_speechpractice');
        $slots = new slots();
        $this->assertSame('inner', $slots->run(fn() => $slots->run(fn() => 'inner', 0.3)));
    }

    public function test_slot_is_released_after_an_exception(): void {
        $this->resetAfterTest();
        set_config('speechcloudslots', 1, 'mod_speechpractice');
        $slots = new slots();
        try {
            $slots->run(fn() => throw new \coding_exception('stop'));
        } catch (\coding_exception) {
            $this->assertSame('ok', $slots->run(fn() => 'ok', 0.0));
        }
    }
}
