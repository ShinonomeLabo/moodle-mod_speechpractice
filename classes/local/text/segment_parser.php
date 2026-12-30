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
 * Reads the notation [[lang/voice|text]] that switches the voice inside a text.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class segment_parser {
    /** @var string Matches one marked part. */
    private const PATTERN = '/\[\[([A-Za-z_-]+)\/([^|\[\]]+)\|([^\[\]]+)\]\]/u';

    /**
     * Splits a text into parts that are each spoken by one voice.
     *
     * @param string $content The text.
     * @param string $lang Language of the unmarked parts.
     * @param string $voice Voice of the unmarked parts.
     * @return array[] Parts with text, lang and voice.
     */
    public static function parse(string $content, string $lang, string $voice): array {
        $segments = [];
        $pieces = preg_split(self::PATTERN, $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        // Every fourth piece is unmarked text; the three after it are language, voice and marked text.
        for ($i = 0; $i < count($pieces); $i += 4) {
            $segments[] = ['text' => trim($pieces[$i]), 'lang' => $lang, 'voice' => $voice];
            if (isset($pieces[$i + 3])) {
                $segments[] = [
                    'text' => trim($pieces[$i + 3]),
                    'lang' => $pieces[$i + 1],
                    'voice' => trim($pieces[$i + 2]),
                ];
            }
        }
        return array_values(array_filter($segments, fn(array $segment): bool => $segment['text'] !== ''));
    }

    /**
     * Returns the text without the notation.
     *
     * @param string $content The text.
     * @return string
     */
    public static function plain(string $content): string {
        return preg_replace(self::PATTERN, '$3', $content);
    }

    /**
     * Whether the text has at least one marked part.
     *
     * @param string $content The text.
     * @return bool
     */
    public static function has_notation(string $content): bool {
        return (bool) preg_match(self::PATTERN, $content);
    }
}
