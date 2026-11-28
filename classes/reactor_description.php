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
 * Describes who reacted with one Reaction type on one post, for a Chip's tooltip.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reactor_description {
    /** @var int The most Reactors named before the rest are summarised as "and N others". */
    public const MAX_NAMED = 3;

    /**
     * Build the tooltip text for one Chip.
     *
     * With permission to see Reactors this reads e.g. "Heart (5): You, Alice Smith and 3 others", the viewer always
     * first and the rest in the order they reacted. Without it, only the Reaction type and exact count are given.
     *
     * @param reaction_type $type The Reaction type.
     * @param int[] $reactorids The Reactors' user ids, earliest first.
     * @param int $viewerid The viewing user's id.
     * @param bool $canviewreactors Whether the viewer may see who reacted.
     * @param array<int, string> $names Display names keyed by user id, for at least the first MAX_NAMED Reactors.
     * @return string
     */
    public static function describe(
        reaction_type $type,
        array $reactorids,
        int $viewerid,
        bool $canviewreactors,
        array $names
    ): string {
        $a = (object) ['reaction' => get_string('reaction:' . $type->value, 'local_postreactions'), 'count' => count($reactorids)];
        if (!$canviewreactors || !$reactorids) {
            return get_string('tooltipcount', 'local_postreactions', $a);
        }
        $a->names = self::names_list(self::named($reactorids, $viewerid, $names), count($reactorids));
        return get_string('tooltipnames', 'local_postreactions', $a);
    }

    /**
     * The user ids whose names are shown, viewer first, before any "and N others".
     *
     * @param int[] $reactorids The Reactors' user ids, earliest first.
     * @param int $viewerid The viewing user's id.
     * @return int[]
     */
    public static function shown_ids(array $reactorids, int $viewerid): array {
        if (in_array($viewerid, $reactorids, true)) {
            $reactorids = array_merge([$viewerid], array_values(array_diff($reactorids, [$viewerid])));
        }
        $limit = count($reactorids) > self::MAX_NAMED ? self::MAX_NAMED - 1 : self::MAX_NAMED;
        return array_slice($reactorids, 0, $limit);
    }

    /**
     * Display names of the Reactors shown, with the viewer as "You".
     *
     * @param int[] $reactorids The Reactors' user ids, earliest first.
     * @param int $viewerid The viewing user's id.
     * @param array<int, string> $names Display names keyed by user id.
     * @return string[]
     */
    private static function named(array $reactorids, int $viewerid, array $names): array {
        return array_map(
            fn(int $id): string => $id === $viewerid ? get_string('you', 'local_postreactions') : ($names[$id] ?? ''),
            self::shown_ids($reactorids, $viewerid)
        );
    }

    /**
     * Join names into a list, ending with "and N others" when not everyone is named.
     *
     * @param string[] $named The names shown.
     * @param int $total The total number of Reactors.
     * @return string
     */
    private static function names_list(array $named, int $total): string {
        // Whenever anyone is left unnamed, at least two are: one name gives way to "and N others".
        $others = $total - count($named);
        $separator = get_string('listsep', 'langconfig') . ' ';
        if ($others > 0) {
            $a = (object) ['list' => implode($separator, $named), 'count' => $others];
            return get_string('namesandothers', 'local_postreactions', $a);
        }
        if (count($named) === 1) {
            return reset($named);
        }
        $last = array_pop($named);
        return get_string('namesand', 'local_postreactions', (object) ['list' => implode($separator, $named), 'last' => $last]);
    }
}
