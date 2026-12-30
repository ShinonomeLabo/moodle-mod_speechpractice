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

namespace mod_speechpractice\local;

use mod_speechpractice\local\text\segment_parser;
use mod_speechpractice\local\text\word_splitter;

/**
 * Creates, changes and orders the items of one activity.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_manager {
    /** @var string Item to listen to. */
    public const TYPE_LISTEN = 'listen';

    /** @var string Item to write down. */
    public const TYPE_DICTATION = 'dictation';

    /** @var string Item to say aloud. */
    public const TYPE_PRONUNCIATION = 'pronunciation';

    /** @var int[] Longest text of each type, in characters. */
    public const MAX_LENGTH = [
        self::TYPE_LISTEN => 500,
        self::TYPE_DICTATION => 500,
        self::TYPE_PRONUNCIATION => 300,
    ];

    /**
     * Creates the manager.
     *
     * @param \stdClass $instance Activity record.
     * @param \context_module $context Activity context.
     */
    public function __construct(
        /** @var \stdClass Activity record. */
        private readonly \stdClass $instance,
        /** @var \context_module Activity context. */
        private readonly \context_module $context,
    ) {
    }

    /**
     * Creates the manager from an activity id.
     *
     * @param int $id Activity id.
     * @return self
     */
    public static function for_instance(int $id): self {
        global $DB;
        $instance = $DB->get_record('speechpractice', ['id' => $id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('speechpractice', $id, $instance->course, false, MUST_EXIST);
        return new self($instance, \context_module::instance($cm->id));
    }

    /**
     * Checks an item before it is saved.
     *
     * @param \stdClass $data Item fields.
     * @return string[] Field name to string key.
     */
    public static function validate(\stdClass $data): array {
        $content = trim($data->content);
        if (!isset(self::MAX_LENGTH[$data->type])) {
            return ['type' => 'errortype'];
        }
        if ($data->type !== self::TYPE_LISTEN && segment_parser::has_notation($content)) {
            return ['content' => 'errormixedonlylisten'];
        }
        $plain = segment_parser::plain($content);
        if (\core_text::strlen($plain) > self::MAX_LENGTH[$data->type]) {
            return ['content' => 'errortoolong'];
        }
        if (!word_splitter::split($plain, $data->lang)) {
            return ['content' => 'errornowords'];
        }
        return [];
    }

    /**
     * All items in order.
     *
     * @return \stdClass[]
     */
    public function all(): array {
        global $DB;
        return array_values($DB->get_records(
            'speechpractice_items',
            ['speechpracticeid' => $this->instance->id],
            'sortorder, id'
        ));
    }

    /**
     * One item of this activity.
     *
     * @param int $id Item id.
     * @return \stdClass
     */
    public function get(int $id): \stdClass {
        global $DB;
        return $DB->get_record(
            'speechpractice_items',
            ['id' => $id, 'speechpracticeid' => $this->instance->id],
            '*',
            MUST_EXIST
        );
    }

    /**
     * Whether any learner has answered an item.
     *
     * @param int $id Item id.
     * @return bool
     */
    public function is_answered(int $id): bool {
        global $DB;
        return $DB->record_exists('speechpractice_attempts', ['itemid' => $id]);
    }

    /**
     * Adds an item at the end.
     *
     * @param \stdClass $data Item fields.
     * @return \stdClass
     */
    public function create(\stdClass $data): \stdClass {
        return $this->insert($data, count($this->all()) + 1);
    }

    /**
     * Changes an item. Text, type and language are fixed once somebody has answered.
     *
     * @param int $id Item id.
     * @param \stdClass $data Item fields.
     */
    public function update(int $id, \stdClass $data): void {
        global $DB;
        $item = $this->get($id);
        $fields = $this->clean($data);
        if (
            $this->is_answered($id)
            && [$item->type, $item->content, $item->lang] !== [$fields->type, $fields->content, $fields->lang]
        ) {
            throw new \moodle_exception('erroranswered', 'mod_speechpractice');
        }
        $fields->id = $id;
        $DB->update_record('speechpractice_items', $fields);
    }

    /**
     * Copies an item to the place after it, without answers.
     *
     * @param int $id Item id.
     * @return \stdClass
     */
    public function duplicate(int $id): \stdClass {
        $item = $this->get($id);
        return $this->insert($item, $item->sortorder + 1);
    }

    /**
     * Deletes an item with its answers and recordings.
     *
     * @param int $id Item id.
     */
    public function delete(int $id): void {
        global $DB;
        $this->get($id);
        $transaction = $DB->start_delegated_transaction();
        foreach ($DB->get_fieldset_select('speechpractice_attempts', 'id', 'itemid = ?', [$id]) as $attemptid) {
            get_file_storage()->delete_area_files($this->context->id, 'mod_speechpractice', 'recording', $attemptid);
        }
        $DB->delete_records('speechpractice_attempts', ['itemid' => $id]);
        $DB->delete_records('speechpractice_items', ['id' => $id]);
        $this->renumber(array_column($this->all(), 'id'));
        $transaction->allow_commit();
        $this->update_grades();
    }

    /**
     * Moves an item one place. The first item cannot go up and the last cannot go down.
     *
     * @param int $id Item id.
     * @param int $direction -1 for up, 1 for down.
     */
    public function move(int $id, int $direction): void {
        $this->get($id);
        $ids = array_column($this->all(), 'id');
        $from = array_search($id, $ids);
        $to = $from + ($direction <=> 0);
        if (isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            $this->renumber($ids);
        }
    }

    /**
     * Inserts an item at a place and shifts the ones after it.
     *
     * @param \stdClass $data Item fields.
     * @param int $place Number from 1.
     * @return \stdClass
     */
    private function insert(\stdClass $data, int $place): \stdClass {
        global $DB;
        $fields = $this->clean($data);
        $fields->speechpracticeid = $this->instance->id;
        $fields->sortorder = $place;
        $fields->timecreated = $fields->timemodified;
        $ids = array_column($this->all(), 'id');
        $transaction = $DB->start_delegated_transaction();
        $id = $DB->insert_record('speechpractice_items', $fields);
        array_splice($ids, $place - 1, 0, [$id]);
        $this->renumber($ids);
        $transaction->allow_commit();
        $this->update_grades();
        return $this->get($id);
    }

    /**
     * Recalculates grades, because the number of items has changed.
     */
    private function update_grades(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/speechpractice/lib.php');
        speechpractice_update_grades($this->instance);
    }

    /**
     * Validates the input and keeps only the fields a teacher can set.
     *
     * @param \stdClass $data Item fields.
     * @return \stdClass
     */
    private function clean(\stdClass $data): \stdClass {
        $errors = self::validate($data);
        if ($errors) {
            throw new \moodle_exception(reset($errors), 'mod_speechpractice', '', self::MAX_LENGTH[$data->type] ?? null);
        }
        return (object) [
            'type' => $data->type,
            'content' => trim(str_replace("\r\n", "\n", $data->content)),
            'lang' => $data->lang,
            'voice' => $data->voice,
            'hint' => trim($data->hint ?? ''),
            'timemodified' => time(),
        ];
    }

    /**
     * Numbers the items from 1.
     *
     * @param int[] $ids Item ids in order.
     */
    private function renumber(array $ids): void {
        global $DB;
        foreach ($ids as $index => $id) {
            $DB->set_field('speechpractice_items', 'sortorder', $index + 1, ['id' => $id]);
        }
    }
}
