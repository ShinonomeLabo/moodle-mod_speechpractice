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
 * Teacher's page for editing items.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use mod_speechpractice\form\item_form;
use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\speechcloud\client;
use mod_speechpractice\local\speechcloud\speech_source;
use mod_speechpractice\local\speechcloud\voices;

$cmid = required_param('cmid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'speechpractice');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/speechpractice:manageitems', $context);
$manager = item_manager::for_instance($cm->instance);

$listurl = new moodle_url('/mod/speechpractice/edit.php', ['cmid' => $cm->id]);
$PAGE->set_url($listurl);
$PAGE->set_title(get_string('edititems', 'mod_speechpractice'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

if (in_array($action, ['up', 'down', 'duplicate'])) {
    require_sesskey();
    match ($action) {
        'up' => $manager->move($itemid, -1),
        'down' => $manager->move($itemid, 1),
        'duplicate' => $manager->duplicate($itemid),
    };
    redirect($listurl);
}

if ($action === 'delete') {
    $item = $manager->get($itemid);
    if (optional_param('confirm', false, PARAM_BOOL)) {
        require_sesskey();
        $manager->delete($itemid);
        redirect($listurl);
    }
    $question = $manager->is_answered($itemid) ? 'confirmdeleteanswered' : 'confirmdelete';
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string($question, 'mod_speechpractice', s(shorten_text($item->content, 80))),
        new moodle_url($listurl, ['action' => 'delete', 'itemid' => $itemid, 'confirm' => 1]),
        $listurl
    );
    echo $OUTPUT->footer();
    die;
}

if ($action === 'edit') {
    $item = $itemid ? $manager->get($itemid) : null;
    $available = [];
    $problem = null;
    try {
        $available = \core\di::get(client::class)->voices();
    } catch (\mod_speechpractice\local\speechcloud\exception $e) {
        $problem = $e->getMessage();
    }
    $form = new item_form($listurl, [
        'options' => voices::options($available, $item ? $item->lang . '/' . $item->voice : null),
        'voices' => $available,
        'answered' => $item && $manager->is_answered($itemid),
        'type' => $item->type ?? null,
        'lang' => $item->lang ?? null,
    ]);
    if ($form->is_cancelled()) {
        redirect($listurl);
    }
    $form->set_data(['cmid' => $cm->id, 'itemid' => $itemid]);
    if ($item) {
        $form->set_item($item);
    }
    if ($data = $form->get_data()) {
        $data->type ??= $item->type;
        $fields = item_form::to_item((array) $data);
        $item ? $manager->update($itemid, $fields) : $manager->create($fields);
        redirect($listurl);
    }
    $PAGE->requires->js_call_amd('mod_speechpractice/edititem', 'init');
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string($item ? 'edititemheading' : 'additem', 'mod_speechpractice'));
    if ($problem !== null) {
        echo $OUTPUT->notification(get_string('voicesfailed', 'mod_speechpractice', $problem), 'warning');
    }
    $form->display();
    echo $OUTPUT->footer();
    die;
}

$items = $manager->all();
$rows = [];
foreach ($items as $index => $item) {
    $url = fn(string $action, array $more = []): string => (new moodle_url(
        $listurl,
        ['action' => $action, 'itemid' => $item->id] + $more
    ))->out(false);
    $key = ['sesskey' => sesskey()];
    $rows[] = [
        'id' => $item->id,
        'number' => $index + 1,
        'type' => get_string('type' . $item->type, 'mod_speechpractice'),
        'text' => $item->content,
        'hint' => $item->hint,
        'voice' => $item->voice,
        'language' => voices::language_name($item->lang),
        'count' => speech_source::count($item),
        'editurl' => $url('edit'),
        'duplicateurl' => $url('duplicate', $key),
        'deleteurl' => $url('delete'),
        'upurl' => $index > 0 ? $url('up', $key) : '',
        'downurl' => $index < count($items) - 1 ? $url('down', $key) : '',
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('edititems', 'mod_speechpractice'));
echo $OUTPUT->render_from_template('mod_speechpractice/edit', [
    'reuse' => (bool) get_config('mod_speechpractice', 'allowpagereuse'),
    'addurl' => (new moodle_url($listurl, ['action' => 'edit']))->out(false),
    'hasitems' => (bool) $rows,
    'items' => $rows,
]);
echo $OUTPUT->footer();
