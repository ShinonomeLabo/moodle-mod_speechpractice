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

namespace mod_speechpractice\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_speechpractice\local\consent;
use mod_speechpractice\local\learner_data;

/**
 * Describes, exports and deletes personal data.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $prefix = 'privacy:metadata:';
        $fields = fn(string $table, array $names): array => array_combine(
            $names,
            array_map(fn(string $name): string => $prefix . $table . ':' . $name, $names)
        );
        $collection->add_database_table(
            'speechpractice_attempts',
            $fields('attempts', ['userid', 'state', 'response', 'score', 'result', 'timecreated']),
            $prefix . 'attempts'
        );
        $collection->add_database_table(
            'speechpractice_consents',
            $fields('consents', ['userid', 'granted', 'timemodified']),
            $prefix . 'consents'
        );
        $collection->add_subsystem_link('core_files', [], $prefix . 'files');
        $collection->add_external_location_link(
            'gemini',
            $fields('gemini', ['recording', 'text', 'lang']),
            $prefix . 'gemini'
        );
        $collection->add_external_location_link('speechcloud', $fields('speechcloud', ['text']), $prefix . 'speechcloud');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $from = "SELECT ctx.id
                   FROM {context} ctx
                   JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'speechpractice'";
        $params = ['level' => CONTEXT_MODULE, 'userid' => $userid];
        $list->add_from_sql(
            "$from JOIN {speechpractice_items} i ON i.speechpracticeid = cm.instance
                   JOIN {speechpractice_attempts} a ON a.itemid = i.id
                  WHERE a.userid = :userid",
            $params
        );
        $list->add_from_sql(
            "$from JOIN {speechpractice_consents} c ON c.speechpracticeid = cm.instance WHERE c.userid = :userid",
            $params
        );
        return $list;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $from = "FROM {course_modules} cm
                 JOIN {modules} m ON m.id = cm.module AND m.name = 'speechpractice'";
        $params = ['cmid' => $context->instanceid];
        $userlist->add_from_sql(
            'userid',
            "SELECT a.userid $from
               JOIN {speechpractice_items} i ON i.speechpracticeid = cm.instance
               JOIN {speechpractice_attempts} a ON a.itemid = i.id
              WHERE cm.id = :cmid",
            $params
        );
        $userlist->add_from_sql(
            'userid',
            "SELECT c.userid $from JOIN {speechpractice_consents} c ON c.speechpracticeid = cm.instance WHERE cm.id = :cmid",
            $params
        );
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            $cm = $context instanceof \context_module ? get_coursemodule_from_id('speechpractice', $context->instanceid) : null;
            if (!$cm) {
                continue;
            }
            $writer = writer::with_context($context);
            $writer->export_data([], helper::get_context_data($context, $user));
            helper::export_context_files($context, $user);

            $subcontext = [get_string('privacy:attempts', 'mod_speechpractice')];
            $records = $DB->get_records_sql(
                'SELECT a.*, i.content
                   FROM {speechpractice_attempts} a
                   JOIN {speechpractice_items} i ON i.id = a.itemid
                  WHERE i.speechpracticeid = ? AND a.userid = ?
               ORDER BY a.id',
                [$cm->instance, $user->id]
            );
            $attempts = [];
            foreach (array_values($records) as $index => $record) {
                $attempts[] = (object) [
                    'number' => $index + 1,
                    'item' => $record->content,
                    'state' => $record->state,
                    'response' => $record->response,
                    'score' => $record->score,
                    'result' => json_decode($record->result ?? ''),
                    'timecreated' => transform::datetime($record->timecreated),
                ];
                $writer->export_area_files(
                    [...$subcontext, $index + 1],
                    'mod_speechpractice',
                    'recording',
                    $record->id
                );
            }
            $granted = consent::get($cm->instance, $user->id);
            $writer->export_data($subcontext, (object) [
                'consent' => $granted === null ? null : transform::yesno($granted),
                'attempts' => $attempts,
            ]);
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_module) {
            learner_data::delete($context);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                learner_data::delete($context, [$contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_module) {
            learner_data::delete($context, $userlist->get_userids());
        }
    }
}
