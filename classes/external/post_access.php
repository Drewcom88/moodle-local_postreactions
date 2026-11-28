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
use local_postreactions\reactions;
use local_postreactions\reactor_description;
use mod_forum\local\container;

/**
 * Resolves forum posts for the external functions and checks the current user may see them.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class post_access {
    /**
     * Find which of the given posts the user can see, validating each forum's context on the way.
     *
     * Posts that do not exist or that the user cannot see are left out.
     *
     * @param int[] $postids The forum post ids.
     * @param \stdClass $user The user viewing the posts.
     * @return array<int, \context_module> The visible post ids mapped to their forum's context.
     */
    public static function visible_posts(array $postids, \stdClass $user): array {
        if (!$postids) {
            return [];
        }

        $vaults = container::get_vault_factory();
        $posts = $vaults->get_post_vault()->get_from_ids($postids);
        if (!$posts) {
            return [];
        }

        $discussions = [];
        $discussionids = array_unique(array_map(fn($post) => $post->get_discussion_id(), $posts));
        foreach ($vaults->get_discussion_vault()->get_from_ids(array_values($discussionids)) as $discussion) {
            $discussions[$discussion->get_id()] = $discussion;
        }

        $forums = [];
        $forumids = array_unique(array_map(fn($discussion) => $discussion->get_forum_id(), $discussions));
        foreach ($vaults->get_forum_vault()->get_from_ids(array_values($forumids)) as $forum) {
            $forums[$forum->get_id()] = $forum;
        }

        $visible = [];
        $capabilitymanagers = [];
        foreach ($posts as $post) {
            $discussion = $discussions[$post->get_discussion_id()] ?? null;
            $forum = $discussion ? ($forums[$discussion->get_forum_id()] ?? null) : null;
            if (!$forum) {
                continue;
            }
            if (!isset($capabilitymanagers[$forum->get_id()])) {
                external_api::validate_context($forum->get_context());
                $capabilitymanagers[$forum->get_id()] = container::get_manager_factory()->get_capability_manager($forum);
            }
            if ($capabilitymanagers[$forum->get_id()]->can_view_post($user, $discussion, $post)) {
                $visible[$post->get_id()] = $forum->get_context();
            }
        }
        return $visible;
    }

    /**
     * Whether the user may react to posts in the given forum context.
     *
     * @param \context_module $context The forum's context.
     * @param \stdClass $user The user.
     * @return bool
     */
    public static function can_react(\context_module $context, \stdClass $user): bool {
        return !isguestuser($user) && has_capability('local/postreactions:react', $context, $user);
    }

    /**
     * Describes one post's Reactions as returned by the external functions.
     *
     * @return \core_external\external_single_structure
     */
    public static function post_structure(): \core_external\external_single_structure {
        return new \core_external\external_single_structure([
            'postid' => new \core_external\external_value(PARAM_INT, 'Forum post id'),
            'canreact' => new \core_external\external_value(PARAM_BOOL, 'Whether the current user may react to this post'),
            'reactions' => new \core_external\external_multiple_structure(
                new \core_external\external_single_structure([
                    'type' => new \core_external\external_value(PARAM_ALPHA, 'Reaction type key'),
                    'count' => new \core_external\external_value(PARAM_INT, 'Number of Reactions of this type'),
                    'reacted' => new \core_external\external_value(PARAM_BOOL, 'Whether the current user holds one'),
                    'description' => new \core_external\external_value(PARAM_TEXT, 'Who reacted, for the Chip tooltip'),
                ]),
                'Reactions on the post, one entry per Reaction type with at least one Reaction, in display order'
            ),
        ]);
    }

    /**
     * Export the Reactions on visible posts in the shape described by {@see post_structure()}.
     *
     * @param array<int, \context_module> $visible Visible post ids mapped to their forum's context.
     * @param \stdClass $user The viewing user.
     * @return array[] One entry per post, in the order given.
     */
    public static function export_posts(array $visible, \stdClass $user): array {
        $postids = array_keys($visible);
        $summaries = reactions::summaries($postids, $user->id);
        $reactors = reactions::reactors($postids);
        $names = self::display_names($visible, $reactors, $user);

        $result = [];
        foreach ($visible as $postid => $context) {
            $canviewreactors = has_capability('local/postreactions:viewreactors', $context, $user);
            $result[] = [
                'postid' => $postid,
                'canreact' => self::can_react($context, $user),
                'reactions' => array_map(fn(array $chip): array => [
                    'type' => $chip['type']->value,
                    'count' => $chip['count'],
                    'reacted' => $chip['reacted'],
                    'description' => reactor_description::describe(
                        $chip['type'],
                        $reactors[$postid][$chip['type']->value] ?? [],
                        (int) $user->id,
                        $canviewreactors,
                        $names
                    ),
                ], $summaries[$postid]),
            ];
        }
        return $result;
    }

    /**
     * Load the display names of every Reactor a tooltip will name.
     *
     * @param array<int, \context_module> $visible Visible post ids mapped to their forum's context.
     * @param array<int, array<string, int[]>> $reactors From {@see reactions::reactors()}.
     * @param \stdClass $user The viewing user.
     * @return array<int, string> Display names keyed by user id.
     */
    private static function display_names(array $visible, array $reactors, \stdClass $user): array {
        global $DB;

        $contexts = [];
        foreach ($reactors as $postid => $bytype) {
            foreach ($bytype as $ids) {
                foreach (reactor_description::shown_ids($ids, (int) $user->id) as $id) {
                    $contexts[$id] = $visible[$postid];
                }
            }
        }
        unset($contexts[$user->id]);
        if (!$contexts) {
            return [];
        }

        $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
        $users = $DB->get_records_list('user', 'id', array_keys($contexts), '', $fields);
        $names = [];
        foreach ($users as $id => $record) {
            $names[$id] = fullname($record, has_capability('moodle/site:viewfullnames', $contexts[$id], $user));
        }
        return $names;
    }
}
