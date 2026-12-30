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
 * Module callbacks.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Tells Moodle which features the module supports.
 *
 * @param string $feature A FEATURE_xx constant.
 * @return mixed True, false, a value, or null when unknown.
 */
function speechpractice_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_INTRO,
        FEATURE_SHOW_DESCRIPTION,
        FEATURE_BACKUP_MOODLE2,
        FEATURE_GRADE_HAS_GRADE,
        FEATURE_COMPLETION_TRACKS_VIEWS,
        FEATURE_GROUPS => true,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT,
        default => null,
    };
}

/**
 * Adds an activity.
 *
 * @param stdClass $data Form data.
 * @param mod_speechpractice_mod_form|null $mform The form.
 * @return int The new activity id.
 */
function speechpractice_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    $data->timecreated = $data->timemodified = time();
    $data->id = $DB->insert_record('speechpractice', $data);
    speechpractice_grade_item_update($data);
    return $data->id;
}

/**
 * Updates an activity.
 *
 * @param stdClass $data Form data.
 * @param mod_speechpractice_mod_form|null $mform The form.
 * @return bool
 */
function speechpractice_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    $DB->update_record('speechpractice', $data);
    $instance = $DB->get_record('speechpractice', ['id' => $data->id], '*', MUST_EXIST);
    $instance->cmidnumber = $data->cmidnumber ?? '';
    speechpractice_grade_item_update($instance);
    return true;
}

/**
 * Deletes an activity and everything learners did in it.
 *
 * @param int $id Activity id.
 * @return bool
 */
function speechpractice_delete_instance($id): bool {
    global $DB;
    $instance = $DB->get_record('speechpractice', ['id' => $id]);
    if (!$instance) {
        return false;
    }
    $DB->delete_records_select(
        'speechpractice_attempts',
        'itemid IN (SELECT id FROM {speechpractice_items} WHERE speechpracticeid = ?)',
        [$id]
    );
    $DB->delete_records('speechpractice_items', ['speechpracticeid' => $id]);
    $DB->delete_records('speechpractice_consents', ['speechpracticeid' => $id]);
    grade_update('mod/speechpractice', $instance->course, 'mod', 'speechpractice', $id, 0, null, ['deleted' => 1]);
    $DB->delete_records('speechpractice', ['id' => $id]);
    return true;
}

/**
 * Creates or updates the grade item, and optionally learners' grades.
 *
 * @param stdClass $instance The activity.
 * @param mixed $grades Grades keyed by user id, 'reset', or null.
 * @return int A GRADE_UPDATE_xx value.
 */
function speechpractice_grade_item_update(stdClass $instance, $grades = null): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $item = ['itemname' => clean_param($instance->name, PARAM_NOTAGS)];
    if (isset($instance->cmidnumber)) {
        $item['idnumber'] = $instance->cmidnumber;
    }
    if ($instance->grade > 0) {
        $item['gradetype'] = GRADE_TYPE_VALUE;
        $item['grademax'] = $instance->grade;
        $item['grademin'] = 0;
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
    }
    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/speechpractice', $instance->course, 'mod', 'speechpractice', $instance->id, 0, $grades, $item);
}

/**
 * Adds the teacher's pages to the activity menu.
 *
 * @param settings_navigation $settings Settings navigation.
 * @param navigation_node $node The activity's node.
 */
function speechpractice_extend_settings_navigation(settings_navigation $settings, navigation_node $node): void {
    $cm = $settings->get_page()->cm;
    $pages = [
        'edititems' => ['/mod/speechpractice/edit.php', 'mod/speechpractice:manageitems'],
        'results' => ['/mod/speechpractice/report.php', 'mod/speechpractice:viewreports'],
    ];
    foreach ($pages as $key => [$path, $capability]) {
        if (has_capability($capability, $cm->context)) {
            $node->add(
                get_string($key, 'mod_speechpractice'),
                new moodle_url($path, ['cmid' => $cm->id]),
                navigation_node::TYPE_SETTING,
                null,
                'speechpractice' . $key
            );
        }
    }
}
