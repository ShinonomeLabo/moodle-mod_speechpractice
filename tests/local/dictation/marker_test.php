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

namespace mod_speechpractice\local\dictation;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for marking dictation.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(marker::class)]
final class marker_test extends \basic_testcase {
    /**
     * Expected scores.
     *
     * @return array
     */
    public static function score_provider(): array {
        return [
            'case and punctuation' => ['Hello, World!', 'hello world', 100.0],
            'full width' => ['ABC１２３', 'abc123', 100.0],
            'repeated spaces' => ['a  b', ' a b ', 100.0],
            'one letter wrong' => ['cat', 'cut', 66.67],
            'empty answer' => ['cat', '', 0.0],
            'never negative' => ['ab', 'xyzxyz', 0.0],
            'Japanese' => ['東京へ行きます。', '東京に行きます', 85.71],
            'spaces do not matter in Japanese' => ['東京へ 行く', '東京へ行く', 100.0],
        ];
    }

    /**
     * Checks a score.
     *
     * @param string $expected Model text.
     * @param string $answer Learner's text.
     * @param float $score Score.
     */
    #[DataProvider('score_provider')]
    public function test_score(string $expected, string $answer, float $score): void {
        $this->assertSame($score, marker::mark($expected, $answer)['score']);
    }

    public function test_diff_shows_missing_and_extra(): void {
        $this->assertSame([
            ['op' => 'equal', 'text' => 'c'],
            ['op' => 'missing', 'text' => 'a'],
            ['op' => 'extra', 'text' => 'u'],
            ['op' => 'equal', 'text' => 't'],
        ], marker::mark('cat', 'cut')['diff']);
    }
}
