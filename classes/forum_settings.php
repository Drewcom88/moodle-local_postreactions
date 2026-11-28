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
 * Whether Reactions are switched on, site-wide and for each forum.
 *
 * Reactions are available on a forum only when enabled both site-wide and for that forum. Both default to on; only
 * forums that have been switched off are stored.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class forum_settings {
    /** @var string The table holding forums whose Reactions are switched off. */
    private const TABLE = 'local_postreactions_forum';

    /**
     * Whether Reactions are switched on site-wide.
     *
     * @return bool
     */
    public static function site_enabled(): bool {
        return (bool) get_config('local_postreactions', 'enabled');
    }

    /**
     * Whether Reactions are switched on for a forum, ignoring the site-wide switch.
     *
     * @param int $cmid The forum's course module id.
     * @return bool
     */
    public static function forum_enabled(int $cmid): bool {
        global $DB;
        return !$DB->record_exists(self::TABLE, ['cmid' => $cmid, 'enabled' => 0]);
    }

    /**
     * Whether Reactions are available on a forum: switched on both site-wide and for that forum.
     *
     * @param int $cmid The forum's course module id.
     * @return bool
     */
    public static function available(int $cmid): bool {
        return self::site_enabled() && self::forum_enabled($cmid);
    }

    /**
     * Switch Reactions on or off for a forum.
     *
     * @param int $cmid The forum's course module id.
     * @param bool $enabled Whether Reactions should be on.
     */
    public static function set_forum_enabled(int $cmid, bool $enabled): void {
        global $DB;
        if ($enabled) {
            $DB->delete_records(self::TABLE, ['cmid' => $cmid]);
        } else if (!$DB->record_exists(self::TABLE, ['cmid' => $cmid])) {
            $DB->insert_record(self::TABLE, (object) ['cmid' => $cmid, 'enabled' => 0]);
        }
    }

    /**
     * Forget a forum's setting, for when the forum is deleted.
     *
     * @param int $cmid The forum's course module id.
     */
    public static function forget(int $cmid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['cmid' => $cmid]);
    }

    /**
     * Forget the settings of forums that no longer exist, after core removed course modules in bulk.
     */
    public static function forget_orphans(): void {
        global $DB;
        $DB->delete_records_select(self::TABLE, 'cmid NOT IN (SELECT id FROM {course_modules})');
    }
}
