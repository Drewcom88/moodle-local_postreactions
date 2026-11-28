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
 * Restores a forum's Reactions and its "Enable reactions" setting.
 *
 * Module plugin data is restored before the forum's own posts, and the restore's id mappings are gone by the time
 * after_restore runs. So users are mapped while parsing, and each Reaction's post is found once the restore has
 * finished, by its natural details within the restored forum: discussion name, author, subject, created and
 * modified times, which forum restore keeps unchanged. A Reaction whose post or user cannot be found exactly once
 * is skipped.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_postreactions_plugin extends restore_local_plugin {
    /** @var stdClass[] Reactions read from the backup, waiting for their posts to be restored. */
    private array $pendingreactions = [];

    /** @var bool|null The forum's "Enable reactions" setting from the backup, if it had one. */
    private ?bool $enabled = null;

    /**
     * Paths handled at the course module connection point.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [
            new restore_path_element('local_postreactions_forumsetting', $this->get_pathfor('/forumsetting')),
            new restore_path_element('local_postreactions_reaction', $this->get_pathfor('/reactions/reaction')),
        ];
    }

    /**
     * Remember the forum's "Enable reactions" setting.
     *
     * @param array|stdClass $data
     */
    public function process_local_postreactions_forumsetting($data): void {
        $this->enabled = (bool) ((object) $data)->enabled;
    }

    /**
     * Map a Reaction's users now, and remember it until its post exists.
     *
     * @param array|stdClass $data
     */
    public function process_local_postreactions_reaction($data): void {
        $data = (object) $data;
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->postuserid = $this->get_mappingid('user', $data->postuserid);
        if ($data->userid && $data->postuserid) {
            $this->pendingreactions[] = $data;
        }
    }

    /**
     * Write the forum's setting and its Reactions onto the restored posts.
     */
    public function after_restore_module(): void {
        global $DB;

        $cmid = (int) $this->task->get_moduleid();
        if ($this->enabled !== null) {
            \local_postreactions\forum_settings::set_forum_enabled($cmid, $this->enabled);
        }
        if (!$this->pendingreactions) {
            return;
        }

        $forumid = $DB->get_field('course_modules', 'instance', ['id' => $cmid], MUST_EXIST);
        foreach ($this->pendingreactions as $data) {
            $postids = $DB->get_fieldset_sql(
                'SELECT p.id
                   FROM {forum_posts} p
                   JOIN {forum_discussions} d ON d.id = p.discussion
                  WHERE d.forum = :forumid AND p.userid = :userid AND p.created = :created AND p.modified = :modified
                        AND p.subject = :subject AND d.name = :discussionname',
                [
                    'forumid' => $forumid, 'userid' => $data->postuserid, 'created' => $data->postcreated,
                    'modified' => $data->postmodified, 'subject' => $data->postsubject,
                    'discussionname' => $data->discussionname,
                ]
            );
            if (count($postids) !== 1) {
                continue;
            }
            $record = ['postid' => reset($postids), 'userid' => $data->userid, 'reaction' => $data->reaction];
            if (!$DB->record_exists('local_postreactions', $record)) {
                $DB->insert_record('local_postreactions', (object) ($record + ['timecreated' => $data->timecreated]));
            }
        }
        $this->pendingreactions = [];
    }
}
