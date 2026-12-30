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

namespace mod_speechpractice\fixtures;

use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\request;
use mod_speechpractice\local\assessment\result;

/**
 * Assessor for tests with prepared answers.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_assessor implements assessor {
    /** @var request[] Requests received. */
    public array $requests = [];

    /**
     * Creates the assessor.
     *
     * @param array $answers Scores, statuses and exceptions, in order.
     */
    public function __construct(
        /** @var array Scores, statuses and exceptions, in order. */
        private array $answers,
    ) {
    }

    #[\Override]
    public function is_configured(): bool {
        return true;
    }

    #[\Override]
    public function assess(request $request): result {
        $this->requests[] = $request;
        $answer = array_shift($this->answers);
        if ($answer instanceof \Exception) {
            throw $answer;
        }
        if (is_string($answer)) {
            return new result($answer, null, 'No speech', [], 'fake', 1);
        }
        $words = array_map(fn(int $index): array => [
            'index' => $index, 'score' => (float) $answer, 'state' => $answer < 80 ? 'wrong' : 'correct', 'sounds' => [],
        ], array_keys($request->words));
        return new result(result::OK, (float) $answer, 'Comment', $words, 'fake', 1);
    }
}
