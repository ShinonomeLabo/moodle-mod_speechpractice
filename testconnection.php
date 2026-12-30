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
 * Lets administrators check the connection to the external services.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login(null, false);
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$url = new moodle_url('/mod/speechpractice/testconnection.php');
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'modsettingspeechpractice']);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('testconnection', 'mod_speechpractice'));
$PAGE->set_heading(get_string('pluginname', 'mod_speechpractice'));

$results = [];
if (data_submitted() && confirm_sesskey()) {
    \core\session\manager::write_close();
    $results = \core\di::get(\mod_speechpractice\local\connection_check::class)->run();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('testconnection', 'mod_speechpractice'));
echo html_writer::tag('p', get_string('testconnection_intro', 'mod_speechpractice'));
foreach ($results as $result) {
    echo $OUTPUT->notification(
        s($result['name'] . ': ' . $result['message']),
        $result['success'] ? 'success' : 'error',
        false
    );
}
echo $OUTPUT->single_button($url, get_string('testrun', 'mod_speechpractice'));
echo html_writer::tag('p', html_writer::link($settingsurl, get_string('testback', 'mod_speechpractice')));
echo $OUTPUT->footer();
