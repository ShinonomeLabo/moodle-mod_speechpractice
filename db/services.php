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
 * External functions for the learner's page.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_speechpractice_submit_recording' => [
        'classname' => \mod_speechpractice\external\submit_recording::class,
        'description' => 'Keeps a recording',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/speechpractice:submit',
    ],
    'mod_speechpractice_assess_attempt' => [
        'classname' => \mod_speechpractice\external\assess_attempt::class,
        'description' => 'Has a kept recording scored',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/speechpractice:view',
    ],
    'mod_speechpractice_submit_dictation' => [
        'classname' => \mod_speechpractice\external\submit_dictation::class,
        'description' => 'Marks and saves a dictation answer',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/speechpractice:submit',
    ],
    'mod_speechpractice_set_consent' => [
        'classname' => \mod_speechpractice\external\set_consent::class,
        'description' => 'Saves whether the learner agrees to external scoring',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/speechpractice:submit',
    ],
];
