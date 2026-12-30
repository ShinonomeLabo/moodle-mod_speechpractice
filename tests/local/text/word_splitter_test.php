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
 * Tests for splitting text into words.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(word_splitter::class)]
final class word_splitter_test extends \basic_testcase {
    public function test_english(): void {
        $this->assertSame(
            ["I'd", 'like', 'a', 'window', 'seat', 'please'],
            word_splitter::split("I'd like a window seat, please.", 'en_us')
        );
    }

    public function test_japanese_keeps_every_character(): void {
        $words = word_splitter::split('東京へ行きます。', 'ja_jp');
        $this->assertSame('東京へ行きます', implode('', $words));
        $this->assertGreaterThan(1, count($words));
    }

    public function test_numbers_are_words(): void {
        $this->assertSame(['Gate', '12'], word_splitter::split('Gate 12!', 'en_us'));
    }

    public function test_symbols_only_gives_nothing(): void {
        $this->assertSame([], word_splitter::split('?! 😀', 'en_us'));
    }
}
