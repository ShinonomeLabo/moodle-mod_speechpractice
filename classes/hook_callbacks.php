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

namespace mod_speechpractice;

use mod_speechpractice\local\assessment\assessor;
use mod_speechpractice\local\assessment\gemini_gateway;

/**
 * Hook callbacks.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Chooses the service that scores recordings.
     *
     * @param \core\hook\di_configuration $hook The hook.
     */
    public static function di_configuration(\core\hook\di_configuration $hook): void {
        $hook->add_definition(
            assessor::class,
            fn(\core\http_client $http): assessor => new gemini_gateway($http)
        );
    }
}
