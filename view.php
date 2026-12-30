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
 * Learner's page.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$number = optional_param('n', 1, PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'speechpractice');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/speechpractice:view', $context);
$instance = $DB->get_record('speechpractice', ['id' => $cm->instance], '*', MUST_EXIST);

$event = \mod_speechpractice\event\course_module_viewed::create([
    'objectid' => $instance->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('speechpractice', $instance);
$event->trigger();
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_url('/mod/speechpractice/view.php', ['id' => $cm->id, 'n' => $number]);
$PAGE->set_title($course->shortname . ': ' . format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));

$page = new \mod_speechpractice\output\view_page($instance, $cm, $context, $USER->id, $number);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_speechpractice/view', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
