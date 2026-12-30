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

/**
 * Stands in for speechCloud and for Gemini behind the gateway in browser tests.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.RequireLogin.Missing -- The plugin calls this from the server, without a session.
define('NO_MOODLE_COOKIES', true);
require(__DIR__ . '/../../../../../config.php');

if (!defined('BEHAT_SITE_RUNNING')) {
    http_response_code(404);
    die;
}

if (optional_param('command', '', PARAM_ALPHA) === 'voiceinfo') {
    header('Content-Type: application/json');
    echo json_encode(['speakers' => [
        ['language' => 'en_us', 'voice' => 'Testvoice', 'gender' => 'f'],
        ['language' => 'ja_jp', 'voice' => 'Hanako', 'gender' => 'f'],
    ]]);
    die;
}

if (optional_param('command', '', PARAM_ALPHA) === 'produce') {
    // Half a second of a quiet tone.
    $data = '';
    for ($i = 0; $i < 4000; $i++) {
        $data .= pack('v', (int) (3000 * sin($i * 0.35)) & 0xFFFF);
    }
    header('Content-Type: audio/mpeg');
    echo 'RIFF' . pack('V', 36 + strlen($data)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16)
        . 'data' . pack('V', strlen($data)) . $data;
    die;
}

$request = json_decode(file_get_contents('php://input'), true);
[$instructions, $recording] = $request['contents'][0]['parts'];
preg_match('/^Numbered words: (.*)$/m', $instructions['text'], $matches);
$words = json_decode($matches[1], true);
$answer = ['status' => 'silent', 'score' => 0, 'comment' => '', 'words' => []];
if (strlen(base64_decode($recording['inlineData']['data'])) > 200 && $recording['inlineData']['mimeType'] === 'audio/webm') {
    $first = !get_config('mod_speechpractice', 'fakescored');
    set_config('fakescored', 1, 'mod_speechpractice');
    $answer = ['status' => 'ok', 'score' => $first ? 78 : 91, 'comment' => 'Easy to understand.', 'words' => []];
    foreach ($words as $index => $word) {
        $weak = $first && $word === 'window';
        $answer['words'][] = [
            'index' => $index,
            'score' => $weak ? 62 : 95,
            'state' => $weak ? 'wrong' : 'correct',
            'sounds' => $weak ? [['expected' => 'w', 'heard' => 'v', 'score' => 40, 'tip' => 'Round your lips.']] : [],
        ];
    }
}
header('Content-Type: application/json');
echo json_encode(['candidates' => [['content' => ['parts' => [['text' => json_encode($answer)]]]]]]);
