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

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

/**
 * Tests for the connection check.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(connection_check::class)]
final class connection_check_test extends \advanced_testcase {
    /** @var MockHandler Queued responses. */
    private MockHandler $mock;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('curlsecurityblockedhosts', '');
        set_config('speechcloudurl', 'https://speech.example.com/', 'mod_speechpractice');
        set_config('speechcloudkey', 'SPEECHKEY', 'mod_speechpractice');
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')->enable_scoring();
        $this->mock = new MockHandler();
        \core\di::set(\core\http_client::class, new \core\http_client(['mock' => $this->mock]));
    }

    /**
     * Wraps an assessment the way the service does.
     *
     * @param string $text Model answer.
     * @return Response
     */
    private function assessment(string $text): Response {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
        ]));
    }

    public function test_both_services_work(): void {
        $this->mock->append(
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'speakers' => [['language' => 'en_us', 'voice' => 'Testvoice', 'gender' => 'female']],
            ])),
            new Response(200, ['Content-Type' => 'audio/mpeg'], 'MP3'),
            $this->assessment('{"status":"silent","score":0,"comment":"","words":[]}')
        );
        $results = \core\di::get(connection_check::class)->run();
        $this->assertSame([true, true], array_column($results, 'success'));
        $body = json_decode((string) $this->mock->getLastRequest()->getBody(), true);
        $audio = base64_decode($body['contents'][0]['parts'][1]['inlineData']['data']);
        $this->assertStringStartsWith('RIFF', $audio);
        $this->assertSame(strlen($audio) - 8, unpack('V', substr($audio, 4, 4))[1]);
    }

    public function test_one_failure_does_not_hide_the_other_result_or_show_keys(): void {
        $this->mock->append(
            new Response(500, [], 'SPEECHKEY'),
            $this->assessment('{"status":"silent","score":0,"comment":"","words":[]}')
        );
        $results = \core\di::get(connection_check::class)->run();
        $this->assertSame([false, true], array_column($results, 'success'));
        $this->assertStringNotContainsString('SPEECHKEY', json_encode($results));
        $this->assertNotSame('', $results[0]['message']);
    }

    public function test_missing_settings_are_reported_without_a_request(): void {
        set_config('speechcloudkey', '', 'mod_speechpractice');
        set_config('geminikey', '', 'mod_speechpractice');
        $results = \core\di::get(connection_check::class)->run();
        $this->assertSame([false, false], array_column($results, 'success'));
        $this->assertNull($this->mock->getLastRequest());
    }
}
