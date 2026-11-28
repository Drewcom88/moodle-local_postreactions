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

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string[] Forum page types that display posts. */
    private const FORUM_POST_PAGES = ['mod-forum-discuss', 'mod-forum-view'];

    /**
     * Load the Reaction bar on forum pages that display posts.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE;

        if (!in_array($PAGE->pagetype, self::FORUM_POST_PAGES, true) || !forum_settings::site_enabled()) {
            return;
        }
        if ($PAGE->cm && !forum_settings::forum_enabled((int) $PAGE->cm->id)) {
            return;
        }

        $types = array_map(fn(reaction_type $type): string => $type->value, reaction_type::cases());

        $PAGE->requires->js_call_amd('local_postreactions/reactions', 'init', [$types]);
    }
}
