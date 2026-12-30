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
use mod_speechpractice\local\attempt_manager;
use mod_speechpractice\local\consent;
use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\speechcloud\speech_source;

/**
 * The learner's page with one item.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class view_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param \stdClass $instance Activity record.
     * @param \cm_info $cm Course module.
     * @param \context_module $context Activity context.
     * @param int $userid The user who looks at the page.
     * @param int $number Number of the item, from 1.
     */
    public function __construct(
        /** @var \stdClass Activity record. */
        private readonly \stdClass $instance,
        /** @var \cm_info Course module. */
        private readonly \cm_info $cm,
        /** @var \context_module Activity context. */
        private readonly \context_module $context,
        /** @var int The user who looks at the page. */
        private readonly int $userid,
        /** @var int Number of the item, from 1. */
        private readonly int $number,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $items = (new item_manager($this->instance, $this->context))->all();
        $data = [
            'instanceid' => $this->instance->id,
            'reuse' => (bool) get_config('mod_speechpractice', 'allowpagereuse'),
            'maxseconds' => attempt_manager::MAX_SECONDS,
            'hasitem' => (bool) $items,
            'editurl' => has_capability('mod/speechpractice:manageitems', $this->context)
                ? (new \moodle_url('/mod/speechpractice/edit.php', ['cmid' => $this->cm->id]))->out(false) : '',
        ];
        if (!$items) {
            return $data;
        }
        $number = min(max(1, $this->number), count($items));
        $url = fn(int $target): string => $target < 1 || $target > count($items) ? '' : (new \moodle_url(
            '/mod/speechpractice/view.php',
            ['id' => $this->cm->id, 'n' => $target]
        ))->out(false);
        return $data + [
            'position' => $number . ' / ' . count($items),
            'previousurl' => $url($number - 1),
            'nexturl' => $url($number + 1),
            'item' => $this->item($items[$number - 1], $output),
        ];
    }

    /**
     * Prepares the item.
     *
     * @param \stdClass $item Item record.
     * @param renderer_base $output Renderer.
     * @return array
     */
    private function item(\stdClass $item, renderer_base $output): array {
        global $DB;
        $dictation = $item->type === item_manager::TYPE_DICTATION;
        $pronunciation = $item->type === item_manager::TYPE_PRONUNCIATION;
        $attempts = array_values($DB->get_records(
            'speechpractice_attempts',
            ['itemid' => $item->id, 'userid' => $this->userid],
            'id DESC'
        ));
        $scores = array_filter(array_column($attempts, 'score'), fn($score): bool => $score !== null);
        $left = attempt_manager::attempts_left($item, $this->userid);

        $notice = '';
        if (!has_capability('mod/speechpractice:submit', $this->context)) {
            $notice = get_string('viewonly', 'mod_speechpractice');
        } else if ($this->instance->duedate && time() > $this->instance->duedate) {
            $notice = get_string('errorduedate', 'mod_speechpractice');
        } else if ($left === 0) {
            $notice = get_string('errormaxattempts', 'mod_speechpractice');
        } else if ($pronunciation && !attempt_manager::scoring_available()) {
            $notice = get_string('assessnotconfigured', 'mod_speechpractice');
        }
        $open = $notice === '';
        $granted = consent::get($this->instance->id, $this->userid);
        $days = (int) get_config('mod_speechpractice', 'retentiondays');

        $model = attempt_result::model($item);
        $best = $scores ? (float) max($scores) : null;
        $result = $attempts
            ? (new attempt_result($item, $attempts[0], $this->context, $best))->export_for_template($output) : null;

        return [
            'id' => $item->id,
            'type' => get_string('type' . $item->type, 'mod_speechpractice'),
            // The text of a dictation is the answer, so it only appears in the result.
            'model' => $dictation ? null : ($result['model'] ?? $model),
            'lang' => $model['lang'],
            'hint' => $item->hint,
            'count' => speech_source::count($item),
            'notice' => $item->type === item_manager::TYPE_LISTEN ? '' : $notice,
            'candictate' => $dictation && $open,
            'askconsent' => $pronunciation && $open && $granted === null,
            'declined' => $pronunciation && $open && $granted === false,
            'canrecord' => $pronunciation && $open && $granted === true,
            'retention' => $days
                ? get_string('consentretention', 'mod_speechpractice', $days)
                : get_string('consentnoretention', 'mod_speechpractice'),
            'limited' => $left !== null,
            'attemptsleft' => $left,
            'answered' => (bool) $attempts,
            'answer' => $attempts[0]->response ?? '',
            'result' => $result,
        ];
    }
}
