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

/**
 * Marks dictation by comparing characters. No AI is involved.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class marker {
    /**
     * Compares an answer with the model text.
     *
     * Case, punctuation, symbols, repeated spaces and full or half width are ignored.
     *
     * @param string $expected The model text.
     * @param string $answer The learner's answer.
     * @return array Score from 0 to 100, and diff as a list of op (equal, missing, extra) and text.
     */
    public static function mark(string $expected, string $answer): array {
        $from = mb_str_split(self::normalise($expected));
        $to = mb_str_split(self::normalise($answer));
        $distances = self::distances($from, $to);
        $score = $from ? max(0, 1 - $distances[0][0] / count($from)) * 100 : 0;
        return ['score' => round((float) $score, 2), 'diff' => self::diff($from, $to, $distances)];
    }

    /**
     * Removes differences that do not matter.
     *
     * @param string $text The text.
     * @return string
     */
    private static function normalise(string $text): string {
        $text = \Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text;
        $text = mb_strtolower($text);
        $text = preg_replace('/[\p{P}\p{S}]+/u', '', $text);
        $text = preg_replace('/\s+/u', ' ', trim($text));
        // Spaces between Chinese or Japanese characters carry no meaning.
        $script = '[\p{Han}\p{Hiragana}\p{Katakana}ー]';
        return preg_replace("/(?<=$script) (?=$script)/u", '', $text);
    }

    /**
     * Fills the edit distance table, from the end of both texts to the start.
     *
     * @param string[] $from Characters of the model text.
     * @param string[] $to Characters of the answer.
     * @return int[][] Distance between the rest of both texts at each position.
     */
    private static function distances(array $from, array $to): array {
        $m = count($from);
        $n = count($to);
        $table = [$m => range($n, 0)];
        for ($i = $m - 1; $i >= 0; $i--) {
            $table[$i][$n] = $m - $i;
            for ($j = $n - 1; $j >= 0; $j--) {
                $table[$i][$j] = $from[$i] === $to[$j]
                    ? $table[$i + 1][$j + 1]
                    : 1 + min($table[$i + 1][$j + 1], $table[$i + 1][$j], $table[$i][$j + 1]);
            }
        }
        return $table;
    }

    /**
     * Walks the table and joins neighbouring characters with the same result.
     *
     * @param string[] $from Characters of the model text.
     * @param string[] $to Characters of the answer.
     * @param int[][] $table Edit distances.
     * @return array[]
     */
    private static function diff(array $from, array $to, array $table): array {
        $diff = [];
        $add = function (string $op, string $text) use (&$diff): void {
            $last = array_key_last($diff);
            if ($last !== null && $diff[$last]['op'] === $op) {
                $diff[$last]['text'] .= $text;
            } else {
                $diff[] = ['op' => $op, 'text' => $text];
            }
        };
        $i = $j = 0;
        while ($i < count($from) || $j < count($to)) {
            $both = $i < count($from) && $j < count($to);
            if ($both && $from[$i] === $to[$j]) {
                $add('equal', $from[$i]);
                $i++;
                $j++;
            } else if ($both && $table[$i][$j] === 1 + $table[$i + 1][$j + 1]) {
                $add('missing', $from[$i++]);
                $add('extra', $to[$j++]);
            } else if ($i < count($from) && $table[$i][$j] === 1 + $table[$i + 1][$j]) {
                $add('missing', $from[$i++]);
            } else {
                $add('extra', $to[$j++]);
            }
        }
        return $diff;
    }
}
