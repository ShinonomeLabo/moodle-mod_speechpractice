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

use mod_speechpractice\local\text\segment_parser;
use mod_speechpractice\local\text\word_splitter;

/**
 * Decides which text and voice play.php speaks, so that callers can only pick numbers.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class speech_source {
    /**
     * Number of parts to play one after another.
     *
     * @param \stdClass $item Item record.
     * @return int
     */
    public static function count(\stdClass $item): int {
        return count(self::segments($item));
    }

    /**
     * Returns one part of an item.
     *
     * @param \stdClass $item Item record.
     * @param int $segment Number of the part, from 0.
     * @param int|null $word Number of the word, from 0, for a pronunciation item.
     * @return array Text, lang and voice.
     */
    public static function part(\stdClass $item, int $segment, ?int $word): array {
        if ($word === null) {
            $parts = self::segments($item);
            return $parts[$segment] ?? throw new \invalid_parameter_exception('No such segment');
        }
        $words = $item->type === 'pronunciation' ? word_splitter::split($item->content, $item->lang) : [];
        return [
            'text' => $words[$word] ?? throw new \invalid_parameter_exception('No such word'),
            'lang' => $item->lang,
            'voice' => $item->voice,
        ];
    }

    /**
     * Splits an item into parts with one voice each.
     *
     * @param \stdClass $item Item record.
     * @return array[]
     */
    private static function segments(\stdClass $item): array {
        if ($item->type === 'listen') {
            return segment_parser::parse($item->content, $item->lang, $item->voice);
        }
        return [['text' => $item->content, 'lang' => $item->lang, 'voice' => $item->voice]];
    }
}
