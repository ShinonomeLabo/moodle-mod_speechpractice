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
     * Keeps the model speech on the current page from arriving.
     *
     * @Given the model speech never arrives
     */
    public function the_model_speech_never_arrives(): void {
        $this->execute_script(
            "const original = window.fetch;
            window.fetch = (url, options) => {
                if (!String(url).includes('/play.php')) {
                    return original(url, options);
                }
                window.speechRequested = true;
                return new Promise((resolve, reject) => {
                    options.signal.addEventListener('abort', () => reject(options.signal.reason));
                });
            };"
        );
    }

    /**
     * Waits until the page has asked for the model speech.
     *
     * @Given the page has requested the model speech
     */
    public function the_page_has_requested_the_model_speech(): void {
        if (!$this->getSession()->wait(self::get_extended_timeout() * 1000, 'window.speechRequested === true')) {
            throw new \Behat\Mink\Exception\ExpectationException('The speech was not requested', $this->getSession());
        }
    }

    /**
     * Makes one request of the current page fail as if the network were down.
     *
     * @Given the next :name request loses its connection
     * @param string $name Name of the server function without the plugin prefix.
     */
    public function the_next_request_loses_its_connection(string $name): void {
        $name = json_encode('mod_speechpractice_' . $name);
        $this->execute_script(
            "let lost = false;
            const lose = (url) => !lost && String(url?.url ?? url).includes($name) && (lost = true);
            const {open, send} = XMLHttpRequest.prototype;
            XMLHttpRequest.prototype.open = function(method, url, ...rest) {
                this.requested = url;
                return open.call(this, method, url, ...rest);
            };
            XMLHttpRequest.prototype.send = function(...args) {
                if (lose(this.requested)) {
                    setTimeout(() => this.dispatchEvent(new ProgressEvent('error')));
                    return;
                }
                send.apply(this, args);
            };
            const original = window.fetch;
            window.fetch = (url, ...rest) => lose(url)
                ? Promise.reject(new TypeError('Failed to fetch')) : original(url, ...rest);"
        );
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
