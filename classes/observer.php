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
 * Keeps Reactions consistent as forum content, courses and users are deleted.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * A post was deleted, including each post of a deleted discussion.
     *
     * @param \mod_forum\event\post_deleted $event
     */
    public static function post_deleted(\mod_forum\event\post_deleted $event): void {
        reactions::delete_for_post((int) $event->objectid);
    }

    /**
     * A forum was deleted; core removes its posts in bulk without per-post events.
     *
     * @param \core\event\course_module_deleted $event
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        if (($event->other['modulename'] ?? '') !== 'forum') {
            return;
        }
        reactions::delete_orphans();
        forum_settings::forget((int) $event->objectid);
    }

    /**
     * A course's contents were deleted, or a course reset removed posts in bulk.
     *
     * @param \core\event\base $event A course_content_deleted or course_reset_ended event.
     */
    public static function course_content_removed(\core\event\base $event): void {
        reactions::delete_orphans();
        forum_settings::forget_orphans();
    }

    /**
     * A user was deleted.
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        reactions::delete_for_user((int) $event->objectid);
    }
}
