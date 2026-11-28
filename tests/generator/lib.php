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
 * Test data generator for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_postreactions_generator extends component_generator_base {
    /**
     * Create a Reaction.
     *
     * @param array|stdClass $record Must contain postid, userid and reaction (a Reaction type key).
     * @return stdClass The created Reaction record.
     */
    public function create_reaction($record): stdClass {
        global $DB;

        $record = (object) (array) $record;
        if (\local_postreactions\reaction_type::tryFrom($record->reaction ?? '') === null) {
            throw new coding_exception('Unknown reaction type: ' . ($record->reaction ?? ''));
        }
        $record->timecreated = $record->timecreated ?? time();
        $record->id = $DB->insert_record('local_postreactions', $record);
        return $record;
    }
}
