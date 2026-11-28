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

namespace local_postreactions\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_postreactions\reaction_type;

/**
 * Privacy provider for local_postreactions.
 *
 * Reactions are stored against forum posts and belong to the forum's module context.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Joins a forum module context to the Reactions on its posts, as alias r. */
    private const FORUM_REACTIONS_JOIN = "
          JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
          JOIN {modules} m ON m.id = cm.module AND m.name = :modulename
          JOIN {forum_discussions} d ON d.forum = cm.instance
          JOIN {forum_posts} p ON p.discussion = d.id
          JOIN {local_postreactions} r ON r.postid = p.id";

    /**
     * Describe the personal data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_postreactions', [
            'postid' => 'privacy:metadata:local_postreactions:postid',
            'userid' => 'privacy:metadata:local_postreactions:userid',
            'reaction' => 'privacy:metadata:local_postreactions:reaction',
            'timecreated' => 'privacy:metadata:local_postreactions:timecreated',
        ], 'privacy:metadata:local_postreactions');
        return $collection;
    }

    /**
     * Parameters shared by queries using FORUM_REACTIONS_JOIN.
     *
     * @return array
     */
    private static function join_params(): array {
        return ['contextlevel' => CONTEXT_MODULE, 'modulename' => 'forum'];
    }

    /**
     * Get the forum contexts in which the user has Reactions.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT ctx.id FROM {context} ctx" . self::FORUM_REACTIONS_JOIN . " WHERE r.userid = :userid",
            self::join_params() + ['userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Get the users who have Reactions in a forum context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            "SELECT r.userid FROM {context} ctx" . self::FORUM_REACTIONS_JOIN . " WHERE ctx.id = :contextid",
            self::join_params() + ['contextid' => $context->id]
        );
    }

    /**
     * Export the user's Reactions, grouped by the post they were placed on.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $rows = $DB->get_records_sql(
                "SELECT r.id, r.reaction, r.timecreated, p.id AS postid, p.subject, d.name AS discussion
                   FROM {context} ctx" . self::FORUM_REACTIONS_JOIN . "
                  WHERE ctx.id = :contextid AND r.userid = :userid
               ORDER BY p.id, r.timecreated, r.id",
                self::join_params() + ['contextid' => $context->id, 'userid' => $userid]
            );
            $posts = [];
            foreach ($rows as $row) {
                $type = reaction_type::tryFrom($row->reaction);
                $posts[$row->postid] ??= (object) [
                    'discussion' => format_string($row->discussion, true, ['context' => $context]),
                    'post' => format_string($row->subject, true, ['context' => $context]),
                    'reactions' => [],
                ];
                $posts[$row->postid]->reactions[] = (object) [
                    'reaction' => $type ? get_string('reaction:' . $type->value, 'local_postreactions') : $row->reaction,
                    'timecreated' => transform::datetime($row->timecreated),
                ];
            }
            if ($posts) {
                writer::with_context($context)->export_data(
                    [get_string('reactions', 'local_postreactions')],
                    (object) ['posts' => array_values($posts)]
                );
            }
        }
    }

    /**
     * Delete all Reactions in a forum context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        self::delete_in_context($context);
    }

    /**
     * Delete the user's Reactions in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_in_context($context, [$contextlist->get_user()->id]);
        }
    }

    /**
     * Delete the approved users' Reactions in a forum context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userids = $userlist->get_userids()) {
            self::delete_in_context($userlist->get_context(), $userids);
        }
    }

    /**
     * Delete Reactions in a forum context, for the given users or for everyone.
     *
     * @param \context $context
     * @param int[]|null $userids Only these users' Reactions, or null for all.
     */
    private static function delete_in_context(\context $context, ?array $userids = null): void {
        global $DB;

        if (!$context instanceof \context_module) {
            return;
        }
        $params = self::join_params() + ['contextid' => $context->id];
        $usersql = '';
        if ($userids !== null) {
            [$insql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $usersql = " AND r.userid $insql";
            $params += $userparams;
        }
        $ids = $DB->get_fieldset_sql(
            "SELECT r.id FROM {context} ctx" . self::FORUM_REACTIONS_JOIN . " WHERE ctx.id = :contextid" . $usersql,
            $params
        );
        if ($ids) {
            $DB->delete_records_list('local_postreactions', 'id', $ids);
        }
    }
}
