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

/**
 * Limits how many speechCloud connections the whole site opens at once.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slots {
    /** @var \core\lock\lock_factory Locks shared by every web server. */
    private \core\lock\lock_factory $factory;

    /**
     * Prepares the locks.
     */
    public function __construct() {
        $this->factory = \core\lock\lock_config::get_lock_factory('mod_speechpractice_speechcloud');
    }

    /**
     * Runs work while holding one of the connections.
     *
     * @param callable $work The work.
     * @param float $waitseconds How long to wait for a free connection.
     * @return mixed What the work returns.
     */
    public function run(callable $work, float $waitseconds = 15.0): mixed {
        $deadline = microtime(true) + $waitseconds;
        $lock = $this->acquire();
        while (!$lock) {
            if (microtime(true) >= $deadline) {
                throw new exception('busy');
            }
            usleep(random_int(50000, 200000));
            $lock = $this->acquire();
        }
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    /**
     * Takes the first free connection.
     *
     * @return \core\lock\lock|null
     */
    private function acquire(): ?\core\lock\lock {
        $count = max(1, (int) get_config('mod_speechpractice', 'speechcloudslots'));
        for ($i = 0; $i < $count; $i++) {
            if ($lock = $this->factory->get_lock('slot' . $i, 0, 120)) {
                return $lock;
            }
        }
        return null;
    }
}
