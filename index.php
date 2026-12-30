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
 * All speech practice activities in a course.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_course_login($course);

$PAGE->set_url('/mod/speechpractice/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$plural = get_string('modulenameplural', 'mod_speechpractice');
$PAGE->set_title($course->shortname . ': ' . $plural);
$PAGE->set_heading(format_string($course->fullname));

\mod_speechpractice\event\course_module_instance_list_viewed::create([
    'context' => context_course::instance($course->id),
])->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading($plural);

$instances = get_all_instances_in_course('speechpractice', $course);
if (!$instances) {
    echo $OUTPUT->notification(get_string('noinstances', 'mod_speechpractice'), 'info');
} else {
    $table = new html_table();
    $table->head = [get_string('section'), get_string('name'), get_string('duedate', 'mod_speechpractice')];
    foreach ($instances as $instance) {
        $link = html_writer::link(
            new moodle_url('/mod/speechpractice/view.php', ['id' => $instance->coursemodule]),
            format_string($instance->name),
            $instance->visible ? [] : ['class' => 'dimmed']
        );
        $table->data[] = [
            get_section_name($course, $instance->section),
            $link,
            $instance->duedate ? userdate($instance->duedate) : '-',
        ];
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
