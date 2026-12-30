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
 * Splits a text into words, including languages written without spaces.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class word_splitter {
    /**
     * Returns the words in order, without punctuation or symbols.
     *
     * @param string $text The text.
     * @param string $lang Language code such as en_us.
     * @return string[]
     */
    public static function split(string $text, string $lang): array {
        $iterator = \IntlBreakIterator::createWordInstance($lang);
        $iterator->setText($text);
        $words = [];
        foreach ($iterator->getPartsIterator() as $part) {
            if (preg_match('/[\p{L}\p{N}]/u', $part)) {
                $words[] = $part;
            }
        }
        return $words;
    }
}
