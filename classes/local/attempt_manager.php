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

use mod_speechpractice\event\attempt_submitted;
use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\exception as assessment_exception;
use mod_speechpractice\local\assessment\request;
use mod_speechpractice\local\assessment\result;
use mod_speechpractice\local\dictation\marker;
use mod_speechpractice\local\text\word_splitter;
use mod_speechpractice\task\assess_attempt_task;

/**
 * Saves answers, has them scored and keeps the gradebook up to date.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_manager {
    /** @var string Saved but not scored yet. */
    public const PENDING = 'pending';

    /** @var string Has a score. */
    public const SCORED = 'scored';

    /** @var string Scoring failed. The recording is kept. */
    public const FAILED = 'failed';

    /** @var string Silent or another sentence. Not counted as an attempt. */
    public const REJECTED = 'rejected';

    /** @var int Largest recording in bytes. */
    public const MAX_BYTES = 10485760;

    /** @var int Longest recording in seconds. */
    public const MAX_SECONDS = 60;

    /** @var int Longest dictation answer in characters. */
    public const MAX_ANSWER = 1000;

    /** @var string[] File extension for each accepted type of recording. */
    private const TYPES = ['audio/webm' => 'webm', 'audio/mp4' => 'm4a', 'audio/ogg' => 'ogg'];

    /** @var int Seconds to leave the scoring to the browser before the task takes over. */
    private const TASK_DELAY = 120;

    /**
     * Creates the manager.
     *
     * @param assessor $assessor Scoring service.
     */
    public function __construct(
        /** @var assessor Scoring service. */
        private readonly assessor $assessor,
    ) {
    }

    /**
     * Whether recordings can be scored on this site.
     *
     * @return bool
     */
    public static function scoring_available(): bool {
        return get_config('mod_speechpractice', 'adultsonly') && \core\di::get(assessor::class)->is_configured();
    }

    /**
     * How many more times a learner may answer.
     *
     * @param \stdClass $item Item record.
     * @param int $userid Learner.
     * @return int|null Null when there is no limit.
     */
    public static function attempts_left(\stdClass $item, int $userid): ?int {
        global $DB;
        $max = (int) $DB->get_field('speechpractice', 'maxattempts', ['id' => $item->speechpracticeid], MUST_EXIST);
        if ($max === 0) {
            return null;
        }
        $used = $DB->count_records_select(
            'speechpractice_attempts',
            'itemid = ? AND userid = ? AND state <> ?',
            [$item->id, $userid, self::REJECTED]
        );
        return max(0, $max - $used);
    }

    /**
     * The stored recording of an attempt.
     *
     * @param \stdClass $attempt Attempt record.
     * @return \stored_file|null Null when it was deleted.
     */
    public static function recording(\stdClass $attempt): ?\stored_file {
        $context = self::context_of_item($attempt->itemid);
        $files = get_file_storage()->get_area_files(
            $context->id,
            'mod_speechpractice',
            'recording',
            $attempt->id,
            'id',
            false
        );
        return reset($files) ?: null;
    }

    /**
     * Keeps a recording. Scoring is a separate step, so that a failure never loses the recording.
     *
     * @param \stdClass $item Item record.
     * @param int $userid Learner.
     * @param string $audio The recording.
     * @param string $mimetype Type reported by the browser.
     * @return \stdClass The attempt.
     */
    public function save_recording(\stdClass $item, int $userid, string $audio, string $mimetype): \stdClass {
        global $DB;
        if (!self::scoring_available()) {
            throw new assessment_exception('assessnotconfigured');
        }
        if (!consent::get($item->speechpracticeid, $userid)) {
            throw new \moodle_exception('errorconsent', 'mod_speechpractice');
        }
        $mimetype = strtolower(trim(explode(';', $mimetype)[0]));
        if ($audio === '' || strlen($audio) > self::MAX_BYTES || !isset(self::TYPES[$mimetype])) {
            throw new \moodle_exception('errorrecording', 'mod_speechpractice');
        }

        $attempt = $this->save($item, $userid, item_manager::TYPE_PRONUNCIATION, ['state' => self::PENDING]);
        try {
            get_file_storage()->create_file_from_string([
                'contextid' => self::context_of_item($item->id)->id,
                'component' => 'mod_speechpractice',
                'filearea' => 'recording',
                'itemid' => $attempt->id,
                'filepath' => '/',
                'filename' => 'recording.' . self::TYPES[$mimetype],
                'mimetype' => $mimetype,
                'userid' => $userid,
            ], $audio);
        } catch (\Throwable $e) {
            // Without its recording the attempt could never be scored, and would only use up the limit.
            $DB->delete_records('speechpractice_attempts', ['id' => $attempt->id]);
            throw $e;
        }

        // The browser asks for the score right away. The task covers closed browsers and failures.
        $task = new assess_attempt_task();
        $task->set_custom_data(['attemptid' => $attempt->id]);
        $task->set_attempts_available(3);
        $task->set_next_run_time(time() + self::TASK_DELAY);
        \core\task\manager::queue_adhoc_task($task);
        return $attempt;
    }

    /**
     * Marks and saves a dictation answer.
     *
     * @param \stdClass $item Item record.
     * @param int $userid Learner.
     * @param string $answer The answer.
     * @return \stdClass The attempt.
     */
    public function save_dictation(\stdClass $item, int $userid, string $answer): \stdClass {
        $answer = trim($answer);
        if ($answer === '') {
            throw new \moodle_exception('errorempty', 'mod_speechpractice');
        }
        if (\core_text::strlen($answer) > self::MAX_ANSWER) {
            throw new \moodle_exception('errortoolong', 'mod_speechpractice', '', self::MAX_ANSWER);
        }
        $mark = marker::mark($item->content, $answer);
        $attempt = $this->save($item, $userid, item_manager::TYPE_DICTATION, [
            'state' => self::SCORED,
            'response' => $answer,
            'score' => $mark['score'],
            'result' => json_encode(['diff' => $mark['diff']]),
        ]);
        $this->update_grade($attempt);
        return $attempt;
    }

    /**
     * Has a recording scored, unless that has been done already.
     *
     * @param int $attemptid Attempt id.
     * @return \stdClass The attempt. State failed means that no score could be obtained.
     */
    public function assess(int $attemptid): \stdClass {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('mod_speechpractice_assess')->get_lock("attempt$attemptid", 40);
        if (!$lock) {
            throw new assessment_exception('assesstimeout');
        }
        try {
            $attempt = $DB->get_record('speechpractice_attempts', ['id' => $attemptid], '*', MUST_EXIST);
            if (in_array($attempt->state, [self::SCORED, self::REJECTED])) {
                return $attempt;
            }
            $item = $DB->get_record('speechpractice_items', ['id' => $attempt->itemid], '*', MUST_EXIST);
            if (!self::scoring_available()) {
                throw new assessment_exception('assessnotconfigured');
            }
            if (!consent::get($item->speechpracticeid, $attempt->userid)) {
                throw new \moodle_exception('errorconsent', 'mod_speechpractice');
            }
            $this->score($attempt, $item);
        } finally {
            $lock->release();
        }
        $this->update_grade($attempt);
        return $DB->get_record('speechpractice_attempts', ['id' => $attemptid], '*', MUST_EXIST);
    }

    /**
     * Sends the recording to the service and stores the outcome.
     *
     * @param \stdClass $attempt Attempt record.
     * @param \stdClass $item Item record.
     */
    private function score(\stdClass $attempt, \stdClass $item): void {
        global $DB;
        $update = ['id' => $attempt->id, 'timemodified' => time()];
        $file = self::recording($attempt);
        if (!$file) {
            $DB->update_record('speechpractice_attempts', $update + ['state' => self::FAILED, 'errorcode' => 'recordinggone']);
            return;
        }
        $words = word_splitter::split($item->content, $item->lang);
        try {
            $result = $this->assessor->assess(new request(
                $file->get_content(),
                $file->get_mimetype(),
                $item->content,
                $words,
                $item->lang,
                $this->feedback_language($attempt->userid)
            ));
        } catch (assessment_exception $e) {
            $DB->update_record('speechpractice_attempts', $update + ['state' => self::FAILED, 'errorcode' => $e->errorcode]);
            return;
        }
        $details = [
            'status' => $result->status,
            'comment' => $result->comment,
            'words' => array_map(fn(array $word): array => ['text' => $words[$word['index']]] + $word, $result->words),
        ];
        $DB->update_record('speechpractice_attempts', $update + [
            'state' => $result->status === result::OK ? self::SCORED : self::REJECTED,
            'score' => $result->score,
            'result' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'model' => $result->model,
            'promptversion' => $result->promptversion,
            'errorcode' => null,
        ]);
    }

    /**
     * Saves an answer after checking the due date and the number of attempts.
     *
     * @param \stdClass $item Item record.
     * @param int $userid Learner.
     * @param string $type Type the item must have.
     * @param array $fields Attempt fields.
     * @return \stdClass
     */
    private function save(\stdClass $item, int $userid, string $type, array $fields): \stdClass {
        global $DB;
        if ($item->type !== $type) {
            throw new \invalid_parameter_exception('Wrong item type');
        }
        $duedate = $DB->get_field('speechpractice', 'duedate', ['id' => $item->speechpracticeid], MUST_EXIST);
        if ($duedate && time() > $duedate) {
            throw new \moodle_exception('errorduedate', 'mod_speechpractice');
        }
        // Checking the limit and saving must not be interrupted by a second click or another tab.
        $lock = \core\lock\lock_config::get_lock_factory('mod_speechpractice_save')->get_lock("item{$item->id}user$userid", 5);
        if (!$lock) {
            throw new \moodle_exception('errorsaving', 'mod_speechpractice');
        }
        try {
            if (self::attempts_left($item, $userid) === 0) {
                throw new \moodle_exception('errormaxattempts', 'mod_speechpractice');
            }
            $id = $DB->insert_record('speechpractice_attempts', $fields + [
                'itemid' => $item->id, 'userid' => $userid, 'timecreated' => time(), 'timemodified' => time(),
            ]);
        } finally {
            $lock->release();
        }
        attempt_submitted::create([
            'objectid' => $id,
            'context' => self::context_of_item($item->id),
            'relateduserid' => $userid,
            'other' => ['itemid' => $item->id],
        ])->trigger();
        return $DB->get_record('speechpractice_attempts', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Language for the comments: what the learner sees now, or the learner's profile when somebody else asks.
     *
     * @param int $userid Learner.
     * @return string
     */
    private function feedback_language(int $userid): string {
        global $DB, $USER;
        if ($USER->id == $userid && !CLI_SCRIPT) {
            return current_language();
        }
        return $DB->get_field('user', 'lang', ['id' => $userid], MUST_EXIST);
    }

    /**
     * Updates the gradebook after an attempt.
     *
     * @param \stdClass $attempt Attempt record.
     */
    private function update_grade(\stdClass $attempt): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/speechpractice/lib.php');
        $instance = $DB->get_record_sql(
            'SELECT s.* FROM {speechpractice} s JOIN {speechpractice_items} i ON i.speechpracticeid = s.id WHERE i.id = ?',
            [$attempt->itemid],
            MUST_EXIST
        );
        speechpractice_update_grades($instance, $attempt->userid);
    }

    /**
     * The activity context of an item.
     *
     * @param int $itemid Item id.
     * @return \context_module
     */
    private static function context_of_item(int $itemid): \context_module {
        global $DB;
        $instanceid = $DB->get_field('speechpractice_items', 'speechpracticeid', ['id' => $itemid], MUST_EXIST);
        return \context_module::instance(get_coursemodule_from_instance('speechpractice', $instanceid, 0, false, MUST_EXIST)->id);
    }
}
