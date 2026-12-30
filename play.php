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
 * Speaks one part of an item. Callers choose by number and cannot send their own text.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);

require(__DIR__ . '/../../config.php');

use mod_speechpractice\local\speechcloud\client;
use mod_speechpractice\local\speechcloud\speech_source;

$itemid = required_param('item', PARAM_INT);
$segment = optional_param('segment', 0, PARAM_INT);
$word = optional_param('word', null, PARAM_INT);
$slow = optional_param('slow', false, PARAM_BOOL);

$item = $DB->get_record('speechpractice_items', ['id' => $itemid], '*', MUST_EXIST);
[$course, $cm] = get_course_and_cm_from_instance($item->speechpracticeid, 'speechpractice');
require_login($course, false, $cm, false, true);
require_sesskey();
require_capability('mod/speechpractice:view', context_module::instance($cm->id));

// Speech can take seconds, so let the learner's other requests continue.
\core\session\manager::write_close();

header('Cache-Control: no-store');
try {
    $part = speech_source::part($item, $segment, $word);
    $audio = \core\di::get(client::class)->synthesise(
        $part['text'],
        $part['lang'],
        $part['voice'],
        $slow ? client::SPEED_SLOW : 100
    );
} catch (moodle_exception $e) {
    http_response_code($e->errorcode === 'busy' ? 503 : 502);
    header('Content-Type: application/json; charset=utf-8');
    $known = $e instanceof \mod_speechpractice\local\speechcloud\exception;
    echo json_encode(['error' => $known ? $e->getMessage() : get_string('speechfailed', 'mod_speechpractice')]);
    die;
}
header('Content-Type: audio/mpeg');
header('Content-Length: ' . strlen($audio));
echo $audio;
