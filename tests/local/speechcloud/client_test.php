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

namespace mod_speechpractice\local\speechcloud;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

/**
 * Tests for the speechCloud client. Nothing leaves the test.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(client::class)]
final class client_test extends \advanced_testcase {
    /** @var MockHandler Queued responses. */
    private MockHandler $mock;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('curlsecurityblockedhosts', '');
        set_config('speechcloudurl', 'https://speech.example.com/a/speak', 'mod_speechpractice');
        set_config('speechcloudkey', 'SECRETKEY', 'mod_speechpractice');
        $this->mock = new MockHandler();
    }

    /**
     * Creates a client that answers from the queue.
     *
     * @param Response[] $responses The answers in order.
     * @param float $wait Seconds to wait for a free connection.
     * @return client
     */
    private function client(array $responses, float $wait = 2.0): client {
        $this->mock->append(...$responses);
        return new client(new \core\http_client(['mock' => $this->mock]), new slots(), $wait);
    }

    /**
     * An audio answer.
     *
     * @return Response
     */
    private function audio(): Response {
        return new Response(200, ['Content-Type' => 'audio/mpeg'], 'MP3');
    }

    public function test_synthesise_sends_expected_form(): void {
        $this->assertSame('MP3', $this->client([$this->audio()])->synthesise('Hi & bye', 'en_us', 'Kayla', 75));

        $request = $this->mock->getLastRequest();
        parse_str((string) $request->getBody(), $form);
        $this->assertSame('POST', $request->getMethod());
        $this->assertStringNotContainsString('SECRETKEY', (string) $request->getUri());
        $this->assertSame([
            'key' => 'SECRETKEY', 'command' => 'produce', 'lang' => 'en_us', 'voice' => 'Kayla',
            'text' => 'Hi & bye', 'audioformat' => 'mp3', 'streaming' => '0', 'speed' => '75',
        ], $form);
    }

    public function test_line_breaks_are_sent_as_spaces(): void {
        $this->client([$this->audio()])->synthesise("One\r\ntwo\nthree", 'en_us', 'Kayla');
        parse_str((string) $this->mock->getLastRequest()->getBody(), $form);
        $this->assertSame('One two three', $form['text']);
    }

    public function test_503_is_retried_after_header(): void {
        $client = $this->client([new Response(503, ['Retry-After' => '1']), $this->audio()], 5.0);
        $start = microtime(true);
        $this->assertSame('MP3', $client->synthesise('Hi', 'en_us', 'Kayla'));
        $this->assertGreaterThanOrEqual(1.0, microtime(true) - $start);
    }

    public function test_503_until_deadline_throws_busy(): void {
        $client = $this->client(array_fill(0, 5, new Response(503, ['Retry-After' => '1'])), 1.5);
        $this->expectExceptionObject(new exception('busy'));
        $client->synthesise('Hi', 'en_us', 'Kayla');
    }

    public function test_unknown_voice(): void {
        $client = $this->client([new Response(403, [], 'No voice, or incorrect voice specified.')]);
        $this->expectExceptionObject(new exception('voiceunavailable'));
        $client->synthesise('Hi', 'en_us', 'Gone');
    }

    public function test_exception_never_contains_key_or_answer(): void {
        $client = $this->client([new Response(500, [], 'Failure for SECRETKEY')]);
        try {
            $client->synthesise('Hi', 'en_us', 'Kayla');
            $this->fail('An exception was expected.');
        } catch (exception $e) {
            $this->assertSame('speechfailed', $e->errorcode);
            $this->assertStringNotContainsString('SECRETKEY', $e->getMessage() . $e->debuginfo . $e->getPrevious());
        }
    }

    public function test_success_without_audio_is_a_failure(): void {
        $client = $this->client([new Response(200, ['Content-Type' => 'application/json'], '{}')]);
        $this->expectExceptionObject(new exception('speechfailed'));
        $client->synthesise('Hi', 'en_us', 'Kayla');
    }

    public function test_missing_key(): void {
        set_config('speechcloudkey', '', 'mod_speechpractice');
        $this->expectExceptionObject(new exception('notconfigured'));
        $this->client([])->synthesise('Hi', 'en_us', 'Kayla');
    }

    public function test_voices_are_parsed_and_cached(): void {
        $client = $this->client([new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'speakers' => [
                ['language' => 'ja_jp', 'voice' => 'Hana', 'gender' => 'f'],
                ['language' => 'en_us', 'voice' => 'Tom', 'gender' => 'm'],
            ],
        ]))]);
        $expected = [
            ['lang' => 'en_us', 'name' => 'Tom', 'gender' => 'm'],
            ['lang' => 'ja_jp', 'name' => 'Hana', 'gender' => 'f'],
        ];
        $this->assertSame($expected, $client->voices());
        $this->assertSame($expected, $client->voices());
        $this->assertSame(0, $this->mock->count());
    }

    public function test_storage_off_calls_service_every_time(): void {
        $client = $this->client([$this->audio(), $this->audio()]);
        $client->synthesise('Hi', 'en_us', 'Kayla');
        $client->synthesise('Hi', 'en_us', 'Kayla');
        $this->assertSame(0, $this->mock->count());
        $this->assertTrue(get_file_storage()->is_area_empty(SYSCONTEXTID, 'mod_speechpractice', 'speech'));
    }

    public function test_storage_on_calls_service_once_per_speed(): void {
        set_config('allowaudiostorage', 1, 'mod_speechpractice');
        $client = $this->client([$this->audio(), $this->audio()]);
        $client->synthesise('Hi', 'en_us', 'Kayla');
        $this->assertSame('MP3', $client->synthesise('Hi', 'en_us', 'Kayla'));
        $this->assertSame(1, $this->mock->count());
        $client->synthesise('Hi', 'en_us', 'Kayla', 75);
        $this->assertSame(0, $this->mock->count());
    }

    public function test_a_redirect_is_not_followed_with_the_key(): void {
        $client = $this->client([new Response(307, ['Location' => 'https://other.example.com/']), $this->audio()]);
        try {
            $client->synthesise('Hi', 'en_us', 'Kayla');
            $this->fail('A redirect must be an error.');
        } catch (exception $e) {
            $this->assertSame('speechfailed', $e->errorcode);
        }
        $this->assertSame('speech.example.com', $this->mock->getLastRequest()->getUri()->getHost());
    }
}
