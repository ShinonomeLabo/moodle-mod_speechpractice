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

namespace mod_speechpractice\local\text;

/**
 * Tests for the mixed-voice notation.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(segment_parser::class)]
final class segment_parser_test extends \basic_testcase {
    public function test_marked_part_uses_its_own_voice(): void {
        $segments = segment_parser::parse('次を聞く。[[en_us/Kayla|Nice to meet you.]]では。', 'ja_jp', 'Voice');
        $this->assertSame([
            ['text' => '次を聞く。', 'lang' => 'ja_jp', 'voice' => 'Voice'],
            ['text' => 'Nice to meet you.', 'lang' => 'en_us', 'voice' => 'Kayla'],
            ['text' => 'では。', 'lang' => 'ja_jp', 'voice' => 'Voice'],
        ], $segments);
    }

    public function test_unfinished_notation_is_plain_text(): void {
        $this->assertSame(
            [['text' => 'a [[broken', 'lang' => 'en_us', 'voice' => 'V']],
            segment_parser::parse('a [[broken', 'en_us', 'V')
        );
    }

    public function test_blank_parts_are_dropped(): void {
        $segments = segment_parser::parse("[[en_us/A|One]] \n [[en_us/B|Two]]", 'ja_jp', 'V');
        $this->assertSame(['One', 'Two'], array_column($segments, 'text'));
    }

    public function test_plain_removes_the_notation(): void {
        $this->assertSame('次。Hello.では', segment_parser::plain('次。[[en_us/Kayla|Hello.]]では'));
    }

    public function test_has_notation(): void {
        $this->assertTrue(segment_parser::has_notation('[[en_us/Kayla|Hello.]]'));
        $this->assertFalse(segment_parser::has_notation('a [[broken'));
    }
}
