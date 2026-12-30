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

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request as HttpRequest;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for scoring through the gateway. Nothing leaves the test.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(gemini_gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(result::class)]
final class gemini_gateway_test extends \advanced_testcase {
    /** @var MockHandler Queued responses. */
    private MockHandler $mock;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('curlsecurityblockedhosts', '');
        set_config('gatewayurl', 'https://gateway.example.com/v1/acc/gw/', 'mod_speechpractice');
        set_config('gatewaytoken', 'GWTOKEN', 'mod_speechpractice');
        set_config('geminikey', 'GEMKEY', 'mod_speechpractice');
        set_config('geminimodel', 'model-x', 'mod_speechpractice');
        $this->mock = new MockHandler();
    }

    /**
     * Scores a recording of "window seat" with a prepared answer.
     *
     * @param mixed $answer Response or exception.
     * @param string $mimetype Type of the recording.
     * @return result
     */
    private function assess(mixed $answer, string $mimetype = 'audio/webm;codecs=opus'): result {
        $this->mock->append($answer);
        $gateway = new gemini_gateway(new \core\http_client(['mock' => $this->mock]));
        return $gateway->assess(new request('VOICE', $mimetype, 'Window seat!', ['Window', 'seat'], 'en_us', 'ja'));
    }

    /**
     * Wraps a model answer the way the service does.
     *
     * @param array $changes Fields to change in a correct answer.
     * @return Response
     */
    private function answer(array $changes = []): Response {
        $content = $changes + [
            'status' => 'ok',
            'score' => 78,
            'comment' => 'よくできました。',
            'words' => [
                ['index' => 0, 'score' => 62, 'state' => 'wrong', 'sounds' => [
                    ['expected' => 'w', 'heard' => 'v', 'score' => 40, 'tip' => '唇を丸めます。'],
                ]],
                ['index' => 1, 'score' => 95, 'state' => 'correct', 'sounds' => []],
            ],
        ];
        return $this->raw(json_encode($content));
    }

    /**
     * Wraps any text as a model answer.
     *
     * @param string $text The text.
     * @return Response
     */
    private function raw(string $text): Response {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
        ]));
    }

    public function test_request_carries_only_what_is_needed(): void {
        global $USER;
        $this->setUser($this->getDataGenerator()->create_user(['firstname' => 'Taro', 'lastname' => 'Private']));
        $this->assess($this->answer());

        $request = $this->mock->getLastRequest();
        $this->assertSame(
            'https://gateway.example.com/v1/acc/gw/google-ai-studio/v1beta/models/model-x:generateContent',
            (string) $request->getUri()
        );
        $this->assertSame('Bearer GWTOKEN', $request->getHeaderLine('cf-aig-authorization'));
        $this->assertSame('GEMKEY', $request->getHeaderLine('x-goog-api-key'));
        $this->assertSame('false', $request->getHeaderLine('cf-aig-collect-log-payload'));
        $this->assertSame('true', $request->getHeaderLine('cf-aig-skip-cache'));
        $this->assertSame(30, $this->mock->getLastOptions()['timeout']);

        $raw = (string) $request->getBody();
        $this->assertStringNotContainsString('Private', $raw);
        $this->assertStringNotContainsString($USER->email, $raw);
        $body = json_decode($raw, true);
        $parts = $body['contents'][0]['parts'];
        $this->assertSame(['mimeType' => 'audio/webm', 'data' => base64_encode('VOICE')], $parts[1]['inlineData']);
        $this->assertStringContainsString('Window seat!', $parts[0]['text']);
        $this->assertStringContainsString('"0":"Window"', $parts[0]['text']);
        $this->assertSame('application/json', $body['generationConfig']['responseMimeType']);
    }

    public function test_safari_recording_type(): void {
        $this->assess($this->answer(), 'audio/mp4');
        $body = json_decode((string) $this->mock->getLastRequest()->getBody(), true);
        $this->assertSame('audio/m4a', $body['contents'][0]['parts'][1]['inlineData']['mimeType']);
    }

    public function test_good_answer(): void {
        $result = $this->assess($this->answer());
        $this->assertSame('ok', $result->status);
        $this->assertSame(78.0, $result->score);
        $this->assertSame('よくできました。', $result->comment);
        $this->assertSame('w', $result->words[0]['sounds'][0]['expected']);
        $this->assertSame('model-x', $result->model);
        $this->assertSame(gemini_gateway::PROMPT_VERSION, $result->promptversion);
    }

    public function test_words_are_put_in_order(): void {
        $result = $this->assess($this->answer(['words' => [
            ['index' => 1, 'score' => 90, 'state' => 'correct', 'sounds' => []],
            ['index' => 0, 'score' => 80, 'state' => 'correct', 'sounds' => []],
        ]]));
        $this->assertSame([0, 1], array_column($result->words, 'index'));
    }

    /**
     * Recordings that cannot be scored.
     *
     * @return array
     */
    public static function unscored_provider(): array {
        return ['silent' => ['silent'], 'another sentence' => ['different']];
    }

    /**
     * Checks that no score is given.
     *
     * @param string $status Status from the model.
     */
    #[DataProvider('unscored_provider')]
    public function test_unscored(string $status): void {
        $result = $this->assess($this->answer(['status' => $status, 'score' => 0, 'words' => []]));
        $this->assertSame($status, $result->status);
        $this->assertNull($result->score);
        $this->assertSame([], $result->words);
    }

    /**
     * Answers that must not become a score.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        $word = fn(int $index, mixed $score = 90, string $state = 'correct'): array => [
            'index' => $index, 'score' => $score, 'state' => $state, 'sounds' => [],
        ];
        return [
            'word missing' => [['words' => [$word(0)]]],
            'word twice' => [['words' => [$word(0), $word(0)]]],
            'unknown word' => [['words' => [$word(0), $word(2)]]],
            'too many words' => [['words' => [$word(0), $word(1), $word(2)]]],
            'score over 100' => [['score' => 101]],
            'negative score' => [['score' => -1]],
            'score is text' => [['score' => 'high']],
            'word score over 100' => [['words' => [$word(0, 101), $word(1)]]],
            'unknown state' => [['words' => [$word(0, 90, 'great'), $word(1)]]],
            'unknown status' => [['status' => 'maybe']],
            'words not a list' => [['words' => 'none']],
        ];
    }

    /**
     * Checks that a wrong answer is refused.
     *
     * @param array $changes Fields to change.
     */
    #[DataProvider('invalid_provider')]
    public function test_invalid_answer(array $changes): void {
        $this->expectExceptionObject(new exception('assessinvalid'));
        $this->assess($this->answer($changes));
    }

    public function test_answer_that_is_not_json(): void {
        $this->expectExceptionObject(new exception('assessinvalid'));
        $this->assess($this->raw('I cannot do that.'));
    }

    public function test_empty_answer(): void {
        $this->expectExceptionObject(new exception('assessinvalid'));
        $this->assess(new Response(200, [], '{"candidates":[]}'));
    }

    public function test_server_error_hides_details(): void {
        try {
            $this->assess(new Response(500, [], 'GEMKEY GWTOKEN VOICE'));
            $this->fail('An exception was expected.');
        } catch (exception $e) {
            $this->assertSame('assessfailed', $e->errorcode);
            $this->assertDoesNotMatchRegularExpression('/GEMKEY|GWTOKEN|VOICE/', $e->getMessage() . $e->debuginfo);
            $this->assertSame('HTTP 500', $e->debuginfo);
            $this->assertNull($e->getPrevious());
        }
    }

    public function test_timeout(): void {
        $this->expectExceptionObject(new exception('assesstimeout'));
        $this->assess(new ConnectException('cURL error 28', new HttpRequest('POST', 'x'), null, ['errno' => 28]));
    }

    public function test_not_configured(): void {
        set_config('geminikey', '', 'mod_speechpractice');
        $this->expectExceptionObject(new exception('assessnotconfigured'));
        $this->assess($this->answer());
    }

    public function test_long_text_from_the_model_is_cut(): void {
        $result = $this->assess($this->answer(['comment' => str_repeat('あ', 5000)]));
        $this->assertSame(1000, \core_text::strlen($result->comment));
    }

    public function test_container_gives_the_gateway(): void {
        $this->assertInstanceOf(gemini_gateway::class, \core\di::get(assessor::class));
    }

    public function test_a_redirect_is_not_followed_with_the_keys(): void {
        $this->mock->append(new Response(307, ['Location' => 'https://other.example.com/']));
        try {
            $this->assess($this->answer());
            $this->fail('A redirect must be an error.');
        } catch (exception $e) {
            $this->assertSame('assessfailed', $e->errorcode);
        }
        $this->assertSame('gateway.example.com', $this->mock->getLastRequest()->getUri()->getHost());
    }
}
