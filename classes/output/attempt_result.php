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
use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\text\segment_parser;

/**
 * The outcome of one attempt.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_result implements renderable, templatable {
    /** @var int Words below this score are marked. */
    private const WEAK = 80;

    /**
     * Creates the result.
     *
     * @param \stdClass $item Item record.
     * @param \stdClass $attempt Attempt record.
     * @param \context_module $context Activity context.
     * @param float|null $best Best score to show, if any.
     */
    public function __construct(
        /** @var \stdClass Item record. */
        private readonly \stdClass $item,
        /** @var \stdClass Attempt record. */
        private readonly \stdClass $attempt,
        /** @var \context_module Activity context. */
        private readonly \context_module $context,
        /** @var float|null Best score to show, if any. */
        private readonly ?float $best = null,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $attempt = $this->attempt;
        $details = json_decode($attempt->result ?? '', true) ?: [];
        $scored = $attempt->state === attempt_manager::SCORED;
        $waiting = in_array($attempt->state, [attempt_manager::PENDING, attempt_manager::FAILED]);
        $pronunciation = $this->item->type === item_manager::TYPE_PRONUNCIATION;
        $words = array_map(fn(array $word): array => $this->word($word), $details['words'] ?? []);
        $recording = $pronunciation ? attempt_manager::recording($attempt) : null;

        $message = '';
        if ($attempt->state === attempt_manager::REJECTED) {
            $message = get_string('rejected' . $details['status'], 'mod_speechpractice');
        } else if ($attempt->state === attempt_manager::PENDING) {
            $message = get_string('statepending', 'mod_speechpractice');
        } else if ($attempt->state === attempt_manager::FAILED) {
            $message = get_string($attempt->errorcode ?: 'assessfailed', 'mod_speechpractice');
        }

        return [
            'attemptid' => $attempt->id,
            'itemid' => $this->item->id,
            'scored' => $scored,
            'score' => $scored ? format_float($attempt->score, 0) : '',
            'estimate' => $scored && $pronunciation,
            'message' => $message,
            'canassess' => $waiting && $recording,
            'comment' => $scored ? ($details['comment'] ?? '') : '',
            'hasbest' => $this->best !== null,
            'best' => format_float($this->best ?? 0, 0),
            'model' => $pronunciation ? self::model($this->item, $words) : null,
            'hasweakwords' => (bool) array_filter(array_column($words, 'weak')),
            'weakwords' => array_values(array_filter($words, fn(array $word): bool => $word['weak'])),
            'dictation' => !$pronunciation,
            'answer' => $attempt->response ?? '',
            'expected' => $pronunciation ? '' : $this->item->content,
            'diff' => array_map(fn(array $part): array => [
                'text' => $part['text'],
                'missing' => $part['op'] === 'missing',
                'extra' => $part['op'] === 'extra',
            ], $details['diff'] ?? []),
            'recordingurl' => $recording ? \moodle_url::make_pluginfile_url(
                $this->context->id,
                'mod_speechpractice',
                'recording',
                $attempt->id,
                '/',
                $recording->get_filename()
            )->out(false) : '',
        ];
    }

    /**
     * Prepares the model text, with the weak words set apart.
     *
     * @param \stdClass $item Item record.
     * @param array[] $words Words prepared by word(), in the order of the text.
     * @return array
     */
    public static function model(\stdClass $item, array $words = []): array {
        $text = segment_parser::plain($item->content);
        $parts = [];
        $written = 0;
        $searched = 0;
        foreach ($words as $word) {
            $position = strpos($text, $word['text'], $searched);
            if ($position === false) {
                continue;
            }
            $searched = $position + strlen($word['text']);
            if ($word['weak']) {
                $parts[] = ['text' => substr($text, $written, $position - $written), 'weak' => false];
                $parts[] = $word;
                $written = $searched;
            }
        }
        $parts[] = ['text' => substr($text, $written), 'weak' => false];
        return [
            'lang' => str_replace('_', '-', $item->lang === 'en_uk' ? 'en_gb' : $item->lang),
            'parts' => $parts,
        ];
    }

    /**
     * Prepares one word.
     *
     * @param array $word Word from the stored result.
     * @return array
     */
    private function word(array $word): array {
        return [
            'text' => $word['text'],
            'index' => $word['index'],
            'score' => format_float($word['score'], 0),
            'missing' => $word['state'] === 'missing',
            'weak' => $word['state'] !== 'correct' || $word['score'] < self::WEAK,
            'sounds' => $word['sounds'],
        ];
    }
}
