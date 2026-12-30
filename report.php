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
 * Teacher's page with results.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\text\segment_parser;
use mod_speechpractice\output\attempt_result;
use mod_speechpractice\output\report_page;

$cmid = required_param('cmid', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
$pagenumber = optional_param('page', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'speechpractice');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/speechpractice:viewreports', $context);
$instance = $DB->get_record('speechpractice', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/speechpractice/report.php', ['cmid' => $cm->id]);
$PAGE->set_url($url, array_filter(['userid' => $userid, 'page' => $pagenumber]));
$PAGE->set_title(get_string('results', 'mod_speechpractice'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

if ($userid) {
    if (!is_enrolled($context, $userid) || !groups_user_groups_visible($course, $userid, $cm)) {
        throw new moodle_exception('nopermissions', 'error', $url, get_string('results', 'mod_speechpractice'));
    }
    $user = core_user::get_user($userid, '*', MUST_EXIST);
    echo $OUTPUT->header();
    $items = [];
    foreach ((new item_manager($instance, $context))->all() as $index => $item) {
        if ($item->type === item_manager::TYPE_LISTEN) {
            continue;
        }
        $attempts = $DB->get_records('speechpractice_attempts', ['itemid' => $item->id, 'userid' => $userid], 'id DESC');
        $items[] = [
            'number' => $index + 1,
            'text' => segment_parser::plain($item->content),
            'attempts' => array_values(array_map(fn(stdClass $attempt): array => [
                'time' => userdate($attempt->timecreated),
                'result' => ['showanswer' => true]
                    + (new attempt_result($item, $attempt, $context))->export_for_template($OUTPUT),
            ], $attempts)),
        ];
    }
    echo $OUTPUT->render_from_template('mod_speechpractice/report_learner', [
        'name' => fullname($user),
        'backurl' => $url->out(false),
        'reuse' => (bool) get_config('mod_speechpractice', 'allowpagereuse'),
        'items' => $items,
    ]);
    echo $OUTPUT->footer();
    die;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('results', 'mod_speechpractice'));
groups_print_activity_menu($cm, $url);
$data = (new report_page($instance, $cm, $context, $pagenumber))->export_for_template($OUTPUT);
echo $OUTPUT->render_from_template('mod_speechpractice/report', $data);
echo $OUTPUT->paging_bar($data['total'], $pagenumber, report_page::PER_PAGE, $url);
echo $OUTPUT->footer();
