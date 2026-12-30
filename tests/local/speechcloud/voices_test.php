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
 * Tests for the voice menu.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(voices::class)]
final class voices_test extends \basic_testcase {
    /** @var array[] Voices of a contract. */
    private const LIST = [
        ['lang' => 'en_uk', 'name' => 'Ann', 'gender' => 'f'],
        ['lang' => 'ja_jp', 'name' => 'Ken', 'gender' => 'm'],
    ];

    public function test_options_are_grouped_by_language(): void {
        $options = voices::options(self::LIST);
        $this->assertSame([['en_uk/Ann'], ['ja_jp/Ken']], array_values(array_map('array_keys', $options)));
        $this->assertStringContainsString('English', array_key_first($options));
        $this->assertStringContainsString('United Kingdom', array_key_first($options));
    }

    public function test_missing_voice_of_an_item_stays_selectable(): void {
        $options = voices::options(self::LIST, 'en_us/Gone');
        $all = array_merge(...array_values($options));
        $this->assertSame(get_string('voicemissing', 'mod_speechpractice', 'Gone'), $all['en_us/Gone']);
        $this->assertCount(3, $all);
    }

    public function test_unknown_voices_in_mixed_text(): void {
        $this->assertSame([], voices::unknown('a [[ja_jp/Ken|b]]', self::LIST));
        $this->assertSame(['ja_jp/Tom'], voices::unknown('a [[ja_jp/Tom|b]]', self::LIST));
    }
}
