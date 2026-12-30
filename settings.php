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

/**
 * Site settings.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $text = fn(string $key): lang_string => new lang_string($key, 'mod_speechpractice');
    $heading = fn(string $key) => new admin_setting_heading("mod_speechpractice/$key", $text($key), $text($key . '_desc'));
    $checkbox = fn(string $key) => new admin_setting_configcheckbox(
        "mod_speechpractice/$key",
        $text($key),
        $text($key . '_desc'),
        0
    );
    $secret = fn(string $key) => new admin_setting_configpasswordunmask(
        "mod_speechpractice/$key",
        $text($key),
        $text($key . '_desc'),
        ''
    );
    $number = fn(string $key, int $default) => new admin_setting_configtext(
        "mod_speechpractice/$key",
        $text($key),
        $text($key . '_desc'),
        $default,
        PARAM_INT
    );
    $string = fn(string $key, string $default, string $type) => new admin_setting_configtext(
        "mod_speechpractice/$key",
        $text($key),
        $text($key . '_desc'),
        $default,
        $type
    );

    $settings->add($heading('settingsspeech'));
    $settings->add($string('speechcloudurl', '', PARAM_URL));
    $settings->add($secret('speechcloudkey'));
    $settings->add($number('speechcloudslots', 5));
    $settings->add($checkbox('allowaudiostorage'));
    $settings->add($checkbox('allowpagereuse'));

    $settings->add($heading('settingsassessment'));
    $settings->add($checkbox('adultsonly'));
    $settings->add($string('gatewayurl', '', PARAM_URL));
    $settings->add($secret('gatewaytoken'));
    $settings->add($secret('geminikey'));
    $settings->add($string('geminimodel', 'gemini-helium', PARAM_TEXT));
    $settings->add($number('retentiondays', 180));

    $settings->add(new admin_setting_heading(
        'mod_speechpractice/testconnection',
        $text('testconnection'),
        html_writer::link(
            new moodle_url('/mod/speechpractice/testconnection.php'),
            get_string('testopen', 'mod_speechpractice')
        )
    ));
}
