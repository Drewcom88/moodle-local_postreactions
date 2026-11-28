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

namespace local_postreactions\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_value;
use local_postreactions\reactions;

/**
 * Get the Reactions on a set of forum posts.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_reactions extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'postids' => new external_multiple_structure(new external_value(PARAM_INT, 'Forum post id')),
        ]);
    }

    /**
     * Get the Reactions on the given posts. Posts the user cannot see are left out.
     *
     * @param int[] $postids The forum post ids.
     * @return array
     */
    public static function execute(array $postids): array {
        global $USER;

        ['postids' => $postids] = self::validate_parameters(self::execute_parameters(), ['postids' => $postids]);

        $visible = post_access::visible_posts($postids, $USER);
        $summaries = reactions::summaries(array_keys($visible), $USER->id);

        $result = [];
        foreach ($visible as $postid => $context) {
            $result[] = post_access::export_post($postid, post_access::can_react($context, $USER), $summaries[$postid]);
        }
        return $result;
    }

    /**
     * Describes the return value.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(post_access::post_structure());
    }
}
