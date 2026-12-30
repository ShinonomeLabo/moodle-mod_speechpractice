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

namespace mod_speechpractice\local\assessment;

/**
 * A checked scoring answer.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /** @var string The recording was scored. */
    public const OK = 'ok';

    /** @var string Nothing was said. */
    public const SILENT = 'silent';

    /** @var string Something other than the text was said. */
    public const DIFFERENT = 'different';

    /** @var string[] What can happen to a word. */
    private const WORD_STATES = ['correct', 'wrong', 'missing'];

    /**
     * Creates the result.
     *
     * @param string $status One of the constants.
     * @param float|null $score 0 to 100, or null when there is no score.
     * @param string $comment Short comment.
     * @param array[] $words Words with index, score, state and sounds.
     * @param string $model Model that answered.
     * @param int $promptversion Version of the instructions.
     */
    public function __construct(
        /** @var string One of the constants. */
        public readonly string $status,
        /** @var float|null 0 to 100, or null when there is no score. */
        public readonly ?float $score,
        /** @var string Short comment. */
        public readonly string $comment,
        /** @var array[] Words with index, score, state and sounds. */
        public readonly array $words,
        /** @var string Model that answered. */
        public readonly string $model,
        /** @var int Version of the instructions. */
        public readonly int $promptversion,
    ) {
    }

    /**
     * Checks an answer from a model and turns it into a result.
     *
     * @param mixed $data Decoded answer.
     * @param int $wordcount Number of words in the text.
     * @param string $model Model that answered.
     * @param int $promptversion Version of the instructions.
     * @return self
     */
    public static function from_model(mixed $data, int $wordcount, string $model, int $promptversion): self {
        $status = is_array($data) ? ($data['status'] ?? null) : null;
        if (in_array($status, [self::SILENT, self::DIFFERENT], true)) {
            return new self($status, null, self::text($data['comment'] ?? '', 1000), [], $model, $promptversion);
        }
        if ($status !== self::OK || !is_array($data['words'] ?? null)) {
            throw new exception('assessinvalid');
        }

        $words = [];
        foreach ($data['words'] as $word) {
            $index = $word['index'] ?? null;
            if (
                !is_int($index) || $index < 0 || $index >= $wordcount || isset($words[$index])
                || !in_array($word['state'] ?? null, self::WORD_STATES, true)
            ) {
                throw new exception('assessinvalid');
            }
            $words[$index] = [
                'index' => $index,
                'score' => self::score($word['score'] ?? null),
                'state' => $word['state'],
                'sounds' => self::sounds($word['sounds'] ?? []),
            ];
        }
        if (count($words) !== $wordcount) {
            throw new exception('assessinvalid');
        }
        ksort($words);
        return new self(
            self::OK,
            self::score($data['score'] ?? null),
            self::text($data['comment'] ?? '', 1000),
            array_values($words),
            $model,
            $promptversion
        );
    }

    /**
     * Checks the comments on single sounds.
     *
     * @param mixed $sounds List from the model.
     * @return array[]
     */
    private static function sounds(mixed $sounds): array {
        if (!is_array($sounds)) {
            throw new exception('assessinvalid');
        }
        return array_map(fn($sound): array => [
            'expected' => self::text($sound['expected'] ?? '', 20),
            'heard' => self::text($sound['heard'] ?? '', 20),
            'score' => self::score($sound['score'] ?? null),
            'tip' => self::text($sound['tip'] ?? '', 300),
        ], array_slice(array_values($sounds), 0, 10));
    }

    /**
     * Checks a score.
     *
     * @param mixed $score Number from the model.
     * @return float
     */
    private static function score(mixed $score): float {
        if ((!is_int($score) && !is_float($score)) || $score < 0 || $score > 100) {
            throw new exception('assessinvalid');
        }
        return round((float) $score, 2);
    }

    /**
     * Cleans a text and limits its length.
     *
     * @param mixed $text Text from the model.
     * @param int $length Longest text in characters.
     * @return string
     */
    private static function text(mixed $text, int $length): string {
        return is_string($text) ? \core_text::substr(trim(fix_utf8($text)), 0, $length) : '';
    }
}
