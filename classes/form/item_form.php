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

namespace mod_speechpractice\form;

use mod_speechpractice\local\item_manager;
use mod_speechpractice\local\speechcloud\voices;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for one item.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $options = $this->_customdata['options'];
        $answered = $this->_customdata['answered'];

        $mform->addElement('hidden', 'cmid');
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('hidden', 'itemid');
        $mform->setType('itemid', PARAM_INT);
        $mform->addElement('hidden', 'action', 'edit');
        $mform->setType('action', PARAM_ALPHA);

        if ($answered) {
            $mform->addElement('static', 'answered', '', get_string('answerednote', 'mod_speechpractice'));
        }
        $types = [];
        foreach (array_keys(item_manager::MAX_LENGTH) as $type) {
            $types[$type] = get_string('type' . $type, 'mod_speechpractice');
        }
        $mform->addElement('select', 'type', get_string('type', 'mod_speechpractice'), $types);
        $mform->addHelpButton('type', 'type', 'mod_speechpractice');

        $mform->addElement('selectgroups', 'voicevalue', get_string('voice', 'mod_speechpractice'), $options);

        $mform->addElement(
            'textarea',
            'content',
            get_string('content', 'mod_speechpractice'),
            ['rows' => 4, 'cols' => 70] + ($answered ? ['readonly' => 'readonly'] : [])
        );
        $mform->setType('content', PARAM_RAW);
        $mform->addRule('content', null, 'required', null, 'client');

        $group = [
            $mform->createElement('selectgroups', 'insertvoice', get_string('mixedvoice', 'mod_speechpractice'), $options),
            $mform->createElement('button', 'insertbutton', get_string('mixedinsert', 'mod_speechpractice')),
        ];
        $mform->addGroup($group, 'mixed', get_string('mixedvoice', 'mod_speechpractice'), ' ', false);
        $mform->addHelpButton('mixed', 'mixedvoice', 'mod_speechpractice');
        $mform->hideIf('mixed', 'type', 'neq', item_manager::TYPE_LISTEN);

        $mform->addElement('textarea', 'hint', get_string('hint', 'mod_speechpractice'), ['rows' => 2, 'cols' => 70]);
        $mform->setType('hint', PARAM_TEXT);
        $mform->addHelpButton('hint', 'hint', 'mod_speechpractice');

        if ($answered) {
            $mform->hardFreeze(['type']);
        }
        $this->add_action_buttons();
    }

    /**
     * Fills the form from an item.
     *
     * @param \stdClass $item Item record.
     */
    public function set_item(\stdClass $item): void {
        $this->set_data([
            'type' => $item->type,
            'content' => $item->content,
            'hint' => $item->hint,
            'voicevalue' => $item->lang . '/' . $item->voice,
        ]);
    }

    /**
     * Turns form data into item fields.
     *
     * @param array $data Submitted data.
     * @return \stdClass
     */
    public static function to_item(array $data): \stdClass {
        [$lang, $voice] = explode('/', $data['voicevalue'], 2);
        return (object) [
            'type' => $data['type'],
            'content' => $data['content'],
            'lang' => $lang,
            'voice' => $voice,
            'hint' => $data['hint'] ?? '',
        ];
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['voicevalue'])) {
            return $errors + ['voicevalue' => get_string('required')];
        }
        $data['type'] ??= $this->_customdata['type'];
        $item = self::to_item($data);
        if ($this->_customdata['answered'] && $item->lang !== $this->_customdata['lang']) {
            $errors['voicevalue'] = get_string('erroranswered', 'mod_speechpractice');
        }
        foreach (item_manager::validate($item) as $field => $key) {
            $errors[$field] = get_string($key, 'mod_speechpractice', item_manager::MAX_LENGTH[$item->type] ?? null);
        }
        if (!$errors && $unknown = voices::unknown($item->content, $this->_customdata['voices'])) {
            $errors['content'] = get_string('errorunknownvoice', 'mod_speechpractice', s(implode(', ', $unknown)));
        }
        return $errors;
    }
}
