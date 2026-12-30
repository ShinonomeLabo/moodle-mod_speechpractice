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

namespace mod_speechpractice\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use mod_speechpractice\local\grading;
use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\text\segment_parser;

/**
 * The teacher's list of learners and their best scores.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_page implements renderable, templatable {
    /** @var int Learners on one page. */
    public const PER_PAGE = 50;

    /**
     * Creates the page.
     *
     * @param \stdClass $instance Activity record.
     * @param \cm_info $cm Course module.
     * @param \context_module $context Activity context.
     * @param int $page Page number, from 0.
     */
    public function __construct(
        /** @var \stdClass Activity record. */
        private readonly \stdClass $instance,
        /** @var \cm_info Course module. */
        private readonly \cm_info $cm,
        /** @var \context_module Activity context. */
        private readonly \context_module $context,
        /** @var int Page number, from 0. */
        private readonly int $page = 0,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        // The keys stay, because the learner's page numbers the listening items too.
        $items = array_filter(
            (new item_manager($this->instance, $this->context))->all(),
            fn(\stdClass $item): bool => $item->type !== item_manager::TYPE_LISTEN
        );
        $group = (int) groups_get_activity_group($this->cm, true);
        $users = [];
        $total = 0;
        // Group 0 means everybody, which a teacher limited to their own groups must not see.
        if ($group || $this->may_see_everybody()) {
            $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $users = get_enrolled_users(
                $this->context,
                'mod/speechpractice:submit',
                $group,
                'u.id, ' . $fields,
                null,
                $this->page * self::PER_PAGE,
                self::PER_PAGE
            );
            $total = count_enrolled_users($this->context, 'mod/speechpractice:submit', $group);
        }
        $summaries = $this->summaries(array_keys($users));
        $declined = $this->declined(array_keys($users));
        return [
            'total' => $total,
            'hasitems' => (bool) $items,
            'haslearners' => (bool) $users,
            'items' => array_map(fn(\stdClass $item, int $index): array => [
                'number' => $index + 1,
                'type' => get_string('type' . $item->type, 'mod_speechpractice'),
                'text' => shorten_text(segment_parser::plain($item->content), 40),
            ], $items, array_keys($items)),
            'learners' => array_values(array_map(function (\stdClass $user) use ($items, $summaries, $declined): array {
                $grade = grading::calculate($this->instance, $user->id);
                return [
                    'name' => fullname($user),
                    'url' => (new \moodle_url(
                        '/mod/speechpractice/report.php',
                        ['cmid' => $this->cm->id, 'userid' => $user->id]
                    ))->out(false),
                    'grade' => $grade === null
                        ? get_string('noattempts', 'mod_speechpractice')
                        : format_float($grade, 1, true, true),
                    'cells' => array_values(array_map(
                        fn(\stdClass $item): array => $this->cell(
                            $item,
                            $summaries[$user->id][$item->id] ?? null,
                            isset($declined[$user->id])
                        ),
                        $items
                    )),
                ];
            }, $users)),
        ];
    }

    /**
     * Whether the current user may see learners of every group.
     *
     * @return bool
     */
    private function may_see_everybody(): bool {
        return groups_get_activity_groupmode($this->cm) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', $this->context);
    }

    /**
     * Describes one learner's work on one item.
     *
     * @param \stdClass $item Item record.
     * @param \stdClass|null $summary Best score, number of attempts and attempts without a score.
     * @param bool $declined Whether the learner declined consent.
     * @return array
     */
    private function cell(\stdClass $item, ?\stdClass $summary, bool $declined): array {
        $status = get_string('noattempts', 'mod_speechpractice');
        $class = 'speechpractice-none';
        if ($declined && $item->type === item_manager::TYPE_PRONUNCIATION) {
            $status = get_string('statusdeclined', 'mod_speechpractice');
            $class = 'speechpractice-chip';
        } else if ($summary && $summary->waiting) {
            $status = get_string('statuswaiting', 'mod_speechpractice');
            $class = 'speechpractice-chip speechpractice-chip-waiting';
        } else if ($summary && $summary->best !== null) {
            $status = '';
        }
        return [
            'hasscore' => $summary && $summary->best !== null,
            'score' => $summary && $summary->best !== null ? format_float($summary->best, 0) : '',
            'count' => $summary->attempts ?? 0,
            'status' => $status,
            'class' => $class,
        ];
    }

    /**
     * Summarises attempts.
     *
     * @param int[] $userids Learners.
     * @return \stdClass[][] Keyed by learner and item.
     */
    private function summaries(array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $rows = $DB->get_recordset_sql(
            "SELECT a.userid, a.itemid, MAX(a.score) AS best, COUNT(a.id) AS attempts,
                    SUM(CASE WHEN a.state IN ('pending', 'failed') THEN 1 ELSE 0 END) AS waiting
               FROM {speechpractice_attempts} a
               JOIN {speechpractice_items} i ON i.id = a.itemid
              WHERE i.speechpracticeid = :instanceid AND a.userid $in
           GROUP BY a.userid, a.itemid",
            $params + ['instanceid' => $this->instance->id]
        );
        $summaries = [];
        foreach ($rows as $row) {
            $summaries[$row->userid][$row->itemid] = $row;
        }
        $rows->close();
        return $summaries;
    }

    /**
     * Finds learners who declined consent.
     *
     * @param int[] $userids Learners.
     * @return array Keyed by learner.
     */
    private function declined(array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        return $DB->get_records_select_menu(
            'speechpractice_consents',
            "speechpracticeid = :instanceid AND granted = 0 AND userid $in",
            $params + ['instanceid' => $this->instance->id],
            '',
            'userid, granted'
        );
    }
}
