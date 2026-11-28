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
use core_external\external_single_structure;
use core_external\external_value;
use local_postreactions\event\reaction_added;
use local_postreactions\event\reaction_removed;
use local_postreactions\reaction_type;
use local_postreactions\reactions;

/**
 * Add or remove the current user's Reaction of one type on a forum post.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class toggle_reaction extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'postid' => new external_value(PARAM_INT, 'Forum post id'),
            'reaction' => new external_value(PARAM_ALPHA, 'Reaction type key'),
        ]);
    }

    /**
     * Toggle the current user's Reaction and return the post's updated Reactions.
     *
     * @param int $postid The forum post id.
     * @param string $reaction The Reaction type key.
     * @return array
     */
    public static function execute(int $postid, string $reaction): array {
        global $USER;

        ['postid' => $postid, 'reaction' => $reaction] = self::validate_parameters(
            self::execute_parameters(),
            ['postid' => $postid, 'reaction' => $reaction]
        );

        $type = reaction_type::tryFrom($reaction);
        if ($type === null) {
            throw new \invalid_parameter_exception('Unknown reaction type: ' . $reaction);
        }

        $visible = post_access::visible_posts([$postid], $USER, true);
        if (!isset($visible[$postid])) {
            throw new \moodle_exception('cannotviewpost', 'local_postreactions');
        }
        $post = $visible[$postid];
        if (!$post->enabled) {
            throw new \moodle_exception('reactionsdisabled', 'local_postreactions');
        }
        if (!$post->hasreactcapability) {
            throw new \required_capability_exception($post->context, 'local/postreactions:react', 'nopermissions', '');
        }
        if (!$post->canreact) {
            throw new \moodle_exception('cannotreact', 'local_postreactions');
        }

        $outcome = reactions::toggle($postid, $USER->id, $type);
        $eventclass = $outcome['added'] ? reaction_added::class : reaction_removed::class;
        $eventclass::create([
            'objectid' => $outcome['id'],
            'context' => $post->context,
            'other' => ['postid' => $postid, 'discussionid' => $post->discussionid, 'reaction' => $type->value],
        ])->trigger();

        return post_access::export_posts($visible, $USER)[0];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return post_access::post_structure();
    }
}
