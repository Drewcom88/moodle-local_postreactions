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

/**
 * Tests for the Chip tooltip text.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\reactor_description
 */
final class reactor_description_test extends \basic_testcase {
    /** @var array<int, string> Display names of users 1 to 5. */
    private const NAMES = [1 => 'Ann', 2 => 'Ben', 3 => 'Cat', 4 => 'Dev', 5 => 'Eve'];

    /**
     * Tooltip text for various Reactor lists, from the viewer with id 1.
     *
     * @return array
     */
    public static function describe_provider(): array {
        return [
            'viewer alone' => [[1], 'Heart (1): You'],
            'someone else alone' => [[2], 'Heart (1): Ben'],
            'viewer and one other, viewer reacted last' => [[2, 1], 'Heart (2): You and Ben'],
            'three named' => [[2, 3, 4], 'Heart (3): Ben, Cat and Dev'],
            'one beyond the limit' => [[2, 1, 3], 'Heart (3): You, Ben and Cat'],
            'four with the viewer' => [[2, 3, 1, 4], 'Heart (4): You, Ben and 2 others'],
            'four without the viewer' => [[2, 3, 4, 5], 'Heart (4): Ben, Cat and 2 others'],
        ];
    }

    /**
     * The viewer is named first as "You", then the earliest Reactors, then "and N others".
     *
     * @dataProvider describe_provider
     * @param int[] $reactorids
     * @param string $expected
     */
    public function test_describe(array $reactorids, string $expected): void {
        $this->assertSame($expected, reactor_description::describe(reaction_type::HEART, $reactorids, 1, true, self::NAMES));
    }

    public function test_without_permission_only_the_count_is_given(): void {
        $this->assertSame('Heart (2)', reactor_description::describe(reaction_type::HEART, [1, 2], 1, false, self::NAMES));
    }
}
