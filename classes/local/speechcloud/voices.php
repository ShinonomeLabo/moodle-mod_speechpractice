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

/**
 * Presents the voices of the contract in forms.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class voices {
    /**
     * Builds a grouped menu.
     *
     * @param array[] $voices Voices from the client.
     * @param string|null $current Value such as en_us/Kayla that must stay in the menu.
     * @return array[] Language name to value to label.
     */
    public static function options(array $voices, ?string $current = null): array {
        $options = [];
        foreach ($voices as $voice) {
            $gender = in_array($voice['gender'], ['f', 'm']) ? 'gender' . $voice['gender'] : null;
            $label = $gender === null
                ? $voice['name']
                : get_string('voicelabel', 'mod_speechpractice', [
                    'name' => $voice['name'],
                    'gender' => get_string($gender, 'mod_speechpractice'),
                ]);
            $options[self::language_name($voice['lang'])][$voice['lang'] . '/' . $voice['name']] = $label;
        }
        if ($current !== null && !self::exists($current, $voices)) {
            [$lang, $name] = explode('/', $current, 2);
            $options[self::language_name($lang)][$current] = get_string('voicemissing', 'mod_speechpractice', $name);
        }
        return $options;
    }

    /**
     * Finds voices in the mixed-voice notation that the contract does not have.
     *
     * @param string $content Item text.
     * @param array[] $voices Voices from the client.
     * @return string[] Values such as en_us/Kayla.
     */
    public static function unknown(string $content, array $voices): array {
        $used = array_map(
            fn(array $segment): string => $segment['lang'] . '/' . $segment['voice'],
            segment_parser::parse($content, '', '')
        );
        $used = array_filter($used, fn(string $value): bool => $value !== '/' && !self::exists($value, $voices));
        return array_values(array_unique($used));
    }

    /**
     * Language name in the reader's language.
     *
     * @param string $lang Service language code such as en_uk.
     * @return string
     */
    public static function language_name(string $lang): string {
        $parts = explode('_', $lang);
        $region = ($parts[1] ?? '') === 'uk' ? 'gb' : ($parts[1] ?? '');
        return \Locale::getDisplayName(rtrim($parts[0] . '_' . $region, '_'), current_language()) ?: $lang;
    }

    /**
     * Whether the contract has a voice.
     *
     * @param string $value Value such as en_us/Kayla.
     * @param array[] $voices Voices from the client.
     * @return bool
     */
    private static function exists(string $value, array $voices): bool {
        foreach ($voices as $voice) {
            if ($value === $voice['lang'] . '/' . $voice['name']) {
                return true;
            }
        }
        return false;
    }
}
