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

use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\request;
use mod_speechpractice\local\speechcloud\client;

/**
 * Checks that the site can reach both external services with its settings.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class connection_check {
    /** @var int Samples per second of the test sound. */
    private const RATE = 16000;

    /**
     * Creates the check.
     *
     * @param client $speech Speech service.
     * @param assessor $assessor Scoring service.
     */
    public function __construct(
        /** @var client Speech service. */
        private readonly client $speech,
        /** @var assessor Scoring service. */
        private readonly assessor $assessor,
    ) {
    }

    /**
     * Calls both services once.
     *
     * @return array[] For each service: name, success and message.
     */
    public function run(): array {
        return [
            $this->check('settingsspeech', function (): string {
                $voices = $this->speech->voices(true);
                if ($voices) {
                    $this->speech->synthesise('1', $voices[0]['lang'], $voices[0]['name']);
                }
                return get_string('testspeechok', 'mod_speechpractice', count($voices));
            }),
            $this->check('settingsassessment', function (): string {
                // A second of silence shows that sound gets through, without using anybody's voice.
                $this->assessor->assess(new request(self::silence(), 'audio/wav', 'Hello', ['Hello'], 'en_us', 'en'));
                return get_string('testassessmentok', 'mod_speechpractice');
            }),
        ];
    }

    /**
     * Runs one check.
     *
     * @param string $name String identifier of the service's name.
     * @param \Closure $check Returns a message, or throws.
     * @return array
     */
    private function check(string $name, \Closure $check): array {
        try {
            $message = $check();
            $success = true;
        } catch (\moodle_exception $e) {
            $message = $e->getMessage();
            $success = false;
        }
        return ['name' => get_string($name, 'mod_speechpractice'), 'success' => $success, 'message' => $message];
    }

    /**
     * Creates one second of silence.
     *
     * @return string WAV data.
     */
    private static function silence(): string {
        $data = str_repeat("\0", self::RATE * 2);
        return 'RIFF' . pack('V', 36 + strlen($data)) . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, 1, self::RATE, self::RATE * 2, 2, 16) . 'data' . pack('V', strlen($data)) . $data;
    }
}
