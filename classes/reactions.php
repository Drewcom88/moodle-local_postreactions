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
 * Stores and summarises Reactions on forum posts.
 *
 * This class knows nothing about permissions; callers must check those first.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reactions {
    /** @var string The table holding one row per Reaction. */
    private const TABLE = 'local_postreactions';

    /**
     * Add the user's Reaction of the given type to a post, or remove it if they already hold it.
     *
     * @param int $postid The forum post id.
     * @param int $userid The reacting user's id.
     * @param reaction_type $type The Reaction type.
     * @return array{added: bool, id: int} Whether the Reaction was added (else removed) and its record id.
     */
    public static function toggle(int $postid, int $userid, reaction_type $type): array {
        global $DB;

        $conditions = ['postid' => $postid, 'userid' => $userid, 'reaction' => $type->value];
        if ($id = $DB->get_field(self::TABLE, 'id', $conditions)) {
            $DB->delete_records(self::TABLE, ['id' => $id]);
            return ['added' => false, 'id' => (int) $id];
        }

        try {
            $id = $DB->insert_record(self::TABLE, (object) ($conditions + ['timecreated' => time()]));
        } catch (\dml_write_exception $e) {
            // A concurrent request added the same Reaction first; the outcome is the same.
            if (!$id = $DB->get_field(self::TABLE, 'id', $conditions)) {
                throw $e;
            }
        }
        return ['added' => true, 'id' => (int) $id];
    }

    /**
     * Summarise the Reactions on each of the given posts from one viewer's point of view.
     *
     * Each post maps to its Chips: one entry per Reaction type with at least one Reaction,
     * in the fixed display order. Posts without Reactions map to an empty list.
     *
     * @param int[] $postids The forum post ids.
     * @param int $viewerid The id of the user viewing the posts.
     * @return array<int, array<int, array{type: reaction_type, count: int, reacted: bool}>> Keyed by post id.
     */
    public static function summaries(array $postids, int $viewerid): array {
        global $DB;

        $postids = array_values(array_unique(array_map('intval', $postids)));
        $summaries = array_fill_keys($postids, []);
        if (!$postids) {
            return $summaries;
        }

        [$insql, $params] = $DB->get_in_or_equal($postids, SQL_PARAMS_NAMED);
        $params['viewerid'] = $viewerid;
        $sql = "SELECT postid, reaction, COUNT(1) AS reactioncount,
                       SUM(CASE WHEN userid = :viewerid THEN 1 ELSE 0 END) AS viewercount
                  FROM {" . self::TABLE . "}
                 WHERE postid $insql
              GROUP BY postid, reaction";
        $rows = $DB->get_recordset_sql($sql, $params);
        foreach ($rows as $row) {
            $type = reaction_type::tryFrom($row->reaction);
            if ($type === null) {
                continue;
            }
            $summaries[(int) $row->postid][] = [
                'type' => $type,
                'count' => (int) $row->reactioncount,
                'reacted' => $row->viewercount > 0,
            ];
        }
        $rows->close();

        foreach ($summaries as &$chips) {
            usort($chips, fn(array $a, array $b): int => $a['type']->position() <=> $b['type']->position());
        }
        return $summaries;
    }

    /**
     * List who holds each Reaction type on each of the given posts, earliest first.
     *
     * @param int[] $postids The forum post ids.
     * @return array<int, array<string, int[]>> Post id => Reaction type key => user ids.
     */
    public static function reactors(array $postids): array {
        global $DB;

        $postids = array_values(array_unique(array_map('intval', $postids)));
        if (!$postids) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($postids, SQL_PARAMS_NAMED);
        $rows = $DB->get_recordset_select(self::TABLE, "postid $insql", $params, 'timecreated, id', 'id, postid, reaction, userid');
        $reactors = [];
        foreach ($rows as $row) {
            $reactors[(int) $row->postid][$row->reaction][] = (int) $row->userid;
        }
        $rows->close();
        return $reactors;
    }

    /**
     * Delete every Reaction on a post.
     *
     * @param int $postid The forum post id.
     */
    public static function delete_for_post(int $postid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['postid' => $postid]);
    }

    /**
     * Delete every Reaction a user holds.
     *
     * @param int $userid The user id.
     */
    public static function delete_for_user(int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Delete Reactions on posts that no longer exist, after core removed posts in bulk.
     */
    public static function delete_orphans(): void {
        global $DB;
        $DB->delete_records_select(self::TABLE, 'postid NOT IN (SELECT id FROM {forum_posts})');
    }
}
