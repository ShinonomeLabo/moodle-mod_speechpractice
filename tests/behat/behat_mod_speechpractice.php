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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps for browser tests.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_speechpractice extends behat_base {
    /**
     * Points the plugin at a local stand-in for both external services.
     *
     * @Given the speech practice services are simulated
     */
    public function the_speech_practice_services_are_simulated(): void {
        global $CFG;
        // The stand-in runs on this server, which Moodle normally refuses to call.
        set_config('curlsecurityblockedhosts', '');
        set_config('curlsecurityallowedport', '');
        $url = $CFG->wwwroot . '/mod/speechpractice/tests/behat/fixtures/fakeservice.php';
        $settings = [
            'speechcloudurl' => $url,
            'speechcloudkey' => 'test',
            'gatewayurl' => $url,
            'gatewaytoken' => 'test',
            'geminikey' => 'test',
            'geminimodel' => 'test',
            'adultsonly' => 1,
        ];
        foreach ($settings as $name => $value) {
            set_config($name, $value, 'mod_speechpractice');
        }
    }

    /**
     * Replaces the microphone of the current page with a tone.
     *
     * @Given the microphone hears a tone
     */
    public function the_microphone_hears_a_tone(): void {
        $this->replace_microphone(<<<JS
            const context = new AudioContext();
            const tone = context.createOscillator();
            const output = context.createMediaStreamDestination();
            tone.connect(output);
            tone.start();
            // Browsers without a sound device take a while before the tone really sounds.
            while (context.currentTime < 0.3) {
                await new Promise((resolve) => setTimeout(resolve, 50));
            }
            return output.stream;
            JS);
    }

    /**
     * Makes the current page behave as if the learner had blocked the microphone.
     *
     * @Given the microphone is blocked
     */
    public function the_microphone_is_blocked(): void {
        $this->replace_microphone("throw new DOMException('Blocked', 'NotAllowedError');");
    }

    /**
     * Replaces the browser function that opens the microphone.
     *
     * @param string $body Body of the new function.
     */
    private function replace_microphone(string $body): void {
        $this->execute_script(
            "Object.defineProperty(navigator, 'mediaDevices', {
                configurable: true,
                value: {getUserMedia: async() => { $body }},
            });"
        );
    }
}
