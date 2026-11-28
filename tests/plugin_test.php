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

namespace local_postreactions;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Installation smoke tests for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
#[CoversNothing]
final class plugin_test extends \advanced_testcase {
    /**
     * The plugin is installed and reports its component and supported range.
     */
    public function test_plugin_is_installed(): void {
        $info = \core_plugin_manager::instance()->get_plugin_info('local_postreactions');

        $this->assertNotNull($info);
        $this->assertSame('local_postreactions', $info->component);
        $this->assertSame([405, 503], $info->supported);
        $this->assertSame((string) $info->versiondisk, (string) $info->versiondb);
    }
}
