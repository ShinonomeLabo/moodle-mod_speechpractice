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

use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

/**
 * Talks to speechCloud. The key never leaves the server.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var int Seconds before one request is given up. */
    private const TIMEOUT = 20;

    /** @var int Speed for slow playback, where 100 is normal. */
    public const SPEED_SLOW = 75;

    /**
     * Creates the client.
     *
     * @param \core\http_client $http HTTP client.
     * @param slots $slots Limit on simultaneous connections.
     * @param float $waitseconds How long to wait when the service is busy.
     */
    public function __construct(
        /** @var \core\http_client HTTP client. */
        private readonly \core\http_client $http,
        /** @var slots Limit on simultaneous connections. */
        private readonly slots $slots,
        /** @var float How long to wait when the service is busy. */
        private readonly float $waitseconds = 15.0,
    ) {
    }

    /**
     * Whether the address and the key are set.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        $config = get_config('mod_speechpractice');
        return !empty($config->speechcloudurl) && !empty($config->speechcloudkey);
    }

    /**
     * Turns text into speech.
     *
     * @param string $text The text.
     * @param string $lang Language code.
     * @param string $voice Voice name exactly as the service lists it.
     * @param int $speed Speed, where 100 is normal.
     * @return string MP3 data.
     */
    public function synthesise(string $text, string $lang, string $voice, int $speed = 100): string {
        $fields = [
            'command' => 'produce',
            'lang' => $lang,
            'voice' => $voice,
            'text' => preg_replace('/\R/u', ' ', $text),
            'audioformat' => 'mp3',
            'streaming' => '0',
            'speed' => (string) $speed,
        ];
        // Storing speech is only allowed when the site's contract says so.
        if (!get_config('mod_speechpractice', 'allowaudiostorage')) {
            return $this->fetch_audio($fields);
        }

        $record = [
            'contextid' => SYSCONTEXTID,
            'component' => 'mod_speechpractice',
            'filearea' => 'speech',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => hash('sha256', json_encode($fields)) . '.mp3',
        ];
        $storage = get_file_storage();
        if ($file = $storage->get_file(...array_values($record))) {
            return $file->get_content();
        }
        $audio = $this->fetch_audio($fields);
        try {
            $storage->create_file_from_string($record, $audio);
        } catch (\stored_file_creation_exception) {
            // Another request stored the same speech first.
            return $audio;
        }
        return $audio;
    }

    /**
     * Lists the voices of the site's contract.
     *
     * @param bool $refresh Ask the service even when the list is cached.
     * @return array[] Voices with lang, name and gender, sorted by language and name.
     */
    public function voices(bool $refresh = false): array {
        $cache = \core_cache\cache::make('mod_speechpractice', 'voices');
        $cachekey = sha1(json_encode([
            get_config('mod_speechpractice', 'speechcloudurl'),
            get_config('mod_speechpractice', 'speechcloudkey'),
        ]));
        $voices = $refresh ? false : $cache->get($cachekey);
        if ($voices !== false) {
            return $voices;
        }
        $answer = json_decode((string) $this->request(['command' => 'voiceinfo'])->getBody(), true);
        if (!is_array($answer['speakers'] ?? null)) {
            throw new exception('speechfailed');
        }
        $voices = array_map(fn(array $speaker): array => [
            'lang' => clean_param($speaker['language'] ?? '', PARAM_ALPHANUMEXT),
            'name' => clean_param($speaker['voice'] ?? '', PARAM_TEXT),
            'gender' => clean_param($speaker['gender'] ?? '', PARAM_ALPHA),
        ], $answer['speakers']);
        usort($voices, fn(array $a, array $b): int => [$a['lang'], $a['name']] <=> [$b['lang'], $b['name']]);
        $cache->set($cachekey, $voices);
        return $voices;
    }

    /**
     * Requests speech and checks that the answer is audio.
     *
     * @param array $fields Form fields without the key.
     * @return string MP3 data.
     */
    private function fetch_audio(array $fields): string {
        $response = $this->request($fields);
        $body = (string) $response->getBody();
        if ($body === '' || !str_starts_with($response->getHeaderLine('Content-Type'), 'audio/')) {
            throw new exception('speechfailed');
        }
        return $body;
    }

    /**
     * Sends a request, waiting for a free connection when necessary.
     *
     * @param array $fields Form fields without the key.
     * @return ResponseInterface A successful answer.
     */
    private function request(array $fields): ResponseInterface {
        if (!self::is_configured()) {
            throw new exception('notconfigured');
        }
        $deadline = microtime(true) + $this->waitseconds;
        return $this->slots->run(function () use ($fields, $deadline): ResponseInterface {
            while (true) {
                $response = $this->send($fields);
                if ($response->getStatusCode() !== 503) {
                    break;
                }
                $pause = max(0.2, (float) $response->getHeaderLine('Retry-After'));
                if (microtime(true) + $pause >= $deadline) {
                    throw new exception('busy');
                }
                usleep((int) ($pause * 1000000));
            }
            if ($response->getStatusCode() === 403 && stripos((string) $response->getBody(), 'voice') !== false) {
                throw new exception('voiceunavailable');
            }
            if ($response->getStatusCode() !== 200) {
                throw new exception('speechfailed');
            }
            return $response;
        }, $this->waitseconds);
    }

    /**
     * Sends one request.
     *
     * @param array $fields Form fields without the key.
     * @return ResponseInterface
     */
    private function send(array $fields): ResponseInterface {
        $config = get_config('mod_speechpractice');
        try {
            return $this->http->request('POST', $config->speechcloudurl, [
                'form_params' => ['key' => trim($config->speechcloudkey)] + $fields,
                // A redirect would send the key to another address.
                'allow_redirects' => false,
                'http_errors' => false,
                'timeout' => self::TIMEOUT,
            ]);
        } catch (GuzzleException) {
            // The original exception holds the request, and with it the key.
            throw new exception('speechfailed');
        }
    }
}
