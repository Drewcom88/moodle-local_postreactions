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

namespace local_postreactions\event;

/**
 * Event fired when a user removed a Reaction on a forum post.
 *
 * @property-read array $other {
 *      - int postid: The forum post reacted to.
 *      - int discussionid: The post's discussion.
 *      - string reaction: The Reaction type key.
 * }
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reaction_removed extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'local_postreactions';
    }

    /**
     * Returns localised general event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventreactionremoved', 'local_postreactions');
    }

    /**
     * Returns non-localised description of what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' removed the '{$this->other['reaction']}' reaction " .
            "on the forum post with id '{$this->other['postid']}' in the forum with course module id '$this->contextinstanceid'.";
    }

    /**
     * Get the URL of the post reacted to.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/forum/discuss.php', ['d' => $this->other['discussionid']], 'p' . $this->other['postid']);
    }

    /**
     * Custom validation.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['postid', 'discussionid', 'reaction'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('Context level must be CONTEXT_MODULE.');
        }
    }

    /**
     * Reactions are not mapped on restore; their logs refer to the restored post instead.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return self::NOT_MAPPED;
    }

    /**
     * Map the post and discussion on restore.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return [
            'postid' => ['db' => 'forum_posts', 'restore' => 'forum_post'],
            'discussionid' => ['db' => 'forum_discussions', 'restore' => 'forum_discussion'],
        ];
    }
}
