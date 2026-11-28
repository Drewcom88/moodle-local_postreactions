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
 * Behat data generator for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_postreactions_generator extends behat_generator_base {
    /**
     * Get the entities that Behat can create using this generator.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'reactions' => [
                'singular' => 'reaction',
                'datagenerator' => 'reaction',
                'required' => ['post', 'user', 'reaction'],
                'switchids' => ['post' => 'postid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * Get a forum post id from its subject.
     *
     * @param string $subject The post subject.
     * @return int
     */
    protected function get_post_id(string $subject): int {
        global $DB;

        $ids = $DB->get_fieldset_select('forum_posts', 'id', 'subject = ?', [$subject]);
        if (count($ids) !== 1) {
            throw new Exception('Expected exactly one forum post with subject "' . $subject . '", found ' . count($ids));
        }
        return (int) reset($ids);
    }
}
