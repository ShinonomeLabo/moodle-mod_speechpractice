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
 * Tests for choosing what play.php may speak.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(speech_source::class)]
final class speech_source_test extends \basic_testcase {
    /**
     * An item.
     *
     * @param string $type Item type.
     * @param string $content Text.
     * @return \stdClass
     */
    private function item(string $type, string $content): \stdClass {
        return (object) ['type' => $type, 'content' => $content, 'lang' => 'en_us', 'voice' => 'Tom'];
    }

    public function test_whole_text(): void {
        $this->assertSame(
            ['text' => 'A seat.', 'lang' => 'en_us', 'voice' => 'Tom'],
            speech_source::part($this->item('dictation', 'A seat.'), 0, null)
        );
    }

    public function test_segment_of_mixed_text(): void {
        $item = $this->item('listen', 'One [[ja_jp/Hana|二]]');
        $this->assertSame(['text' => '二', 'lang' => 'ja_jp', 'voice' => 'Hana'], speech_source::part($item, 1, null));
        $this->assertSame(2, speech_source::count($item));
    }

    public function test_word(): void {
        $this->assertSame('seat', speech_source::part($this->item('pronunciation', 'A seat.'), 0, 1)['text']);
    }

    public function test_number_out_of_range(): void {
        $this->expectException(\invalid_parameter_exception::class);
        speech_source::part($this->item('pronunciation', 'A seat.'), 0, 2);
    }

    public function test_words_only_for_pronunciation(): void {
        $this->expectException(\invalid_parameter_exception::class);
        speech_source::part($this->item('dictation', 'A seat.'), 0, 0);
    }
}
