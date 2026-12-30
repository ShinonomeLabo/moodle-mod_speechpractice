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
    // Answers given while the activity was not graded need their grades now.
    speechpractice_update_grades($instance);
    return true;
}

/**
 * Tells the course page about an activity.
 *
 * @param stdClass $cm Course module record.
 * @return cached_cm_info|false
 */
function speechpractice_get_coursemodule_info($cm) {
    global $DB;
    $instance = $DB->get_record('speechpractice', ['id' => $cm->instance], 'id, name, intro, introformat, duedate');
    if (!$instance) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $instance->name;
    if ($cm->showdescription) {
        $info->content = format_module_intro('speechpractice', $instance, $cm->id, false);
    }
    if ($instance->duedate) {
        $info->customdata = ['duedate' => (int) $instance->duedate];
    }
    return $info;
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

/**
 * Updates grades in the gradebook.
 *
 * @param stdClass $instance The activity.
 * @param int $userid One learner, or 0 for everybody who has answered.
 * @param bool $nullifnone Not used, because a learner without a grade always gets an empty one.
 */
function speechpractice_update_grades(stdClass $instance, $userid = 0, $nullifnone = true): void {
    global $DB;
    if ($instance->grade <= 0) {
        speechpractice_grade_item_update($instance);
        return;
    }
    $userids = $userid ? [$userid] : $DB->get_fieldset_sql(
        'SELECT DISTINCT a.userid
           FROM {speechpractice_attempts} a
           JOIN {speechpractice_items} i ON i.id = a.itemid
          WHERE i.speechpracticeid = ?',
        [$instance->id]
    );
    $grades = [];
    foreach ($userids as $id) {
        $grades[$id] = (object) [
            'userid' => $id,
            'rawgrade' => \mod_speechpractice\local\grading::calculate($instance, $id),
        ];
    }
    speechpractice_grade_item_update($instance, $grades ?: null);
}

/**
 * Serves recordings to the learner who made them and to teachers who may see results.
 *
 * @param stdClass $course Course.
 * @param stdClass $cm Course module.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Attempt id and file name.
 * @param bool $forcedownload Whether to download.
 * @param array $options More options.
 * @return bool False when there is no such file.
 */
function speechpractice_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): bool {
    global $DB, $USER;
    if ($context->contextlevel != CONTEXT_MODULE || $filearea !== 'recording') {
        return false;
    }
    require_login($course, false, $cm);
    $attempt = $DB->get_record('speechpractice_attempts', ['id' => (int) array_shift($args)]);
    if (!$attempt || !\mod_speechpractice\local\access::can_see_attempt($attempt, $cm, $context, $USER->id)) {
        return false;
    }
    $file = get_file_storage()->get_file(
        $context->id,
        'mod_speechpractice',
        'recording',
        $attempt->id,
        '/',
        (string) array_shift($args)
    );
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options + ['cacheability' => 'private']);
}

/**
 * Adds the activity to the course reset form.
 *
 * @param MoodleQuickForm $mform The form.
 */
function speechpractice_reset_course_form_definition($mform): void {
    $mform->addElement('header', 'speechpracticeheader', get_string('modulenameplural', 'mod_speechpractice'));
    $mform->addElement('advcheckbox', 'reset_speechpractice', get_string('resetanswers', 'mod_speechpractice'));
}

/**
 * Default values for the course reset form.
 *
 * @param stdClass $course The course.
 * @return array
 */
function speechpractice_reset_course_form_defaults($course): array {
    return ['reset_speechpractice' => 1];
}

/**
 * Deletes learners' answers and moves due dates when a course is reset.
 *
 * @param stdClass $data Reset settings.
 * @return array What was done.
 */
function speechpractice_reset_userdata($data): array {
    global $DB;
    $status = [];
    $component = get_string('modulenameplural', 'mod_speechpractice');
    if (!empty($data->reset_speechpractice)) {
        foreach ($DB->get_records('speechpractice', ['course' => $data->courseid]) as $instance) {
            $cm = get_coursemodule_from_instance('speechpractice', $instance->id, $data->courseid, false, MUST_EXIST);
            \mod_speechpractice\local\learner_data::delete(context_module::instance($cm->id));
            speechpractice_grade_item_update($instance, 'reset');
        }
        $status[] = [
            'component' => $component,
            'item' => get_string('resetanswers', 'mod_speechpractice'),
            'error' => false,
        ];
    }
    if ($data->timeshift) {
        shift_course_mod_dates('speechpractice', ['duedate'], $data->timeshift, $data->courseid);
        $status[] = ['component' => $component, 'item' => get_string('date'), 'error' => false];
    }
    return $status;
}
