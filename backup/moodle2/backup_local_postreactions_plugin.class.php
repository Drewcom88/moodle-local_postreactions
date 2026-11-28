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
 * Backs up a forum's Reactions and its "Enable reactions" setting.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_postreactions_plugin extends backup_local_plugin {
    /**
     * Attach to each course module; only forums carry anything.
     *
     * Reactions are user data, so they are included only when the backup includes user information. Each Reaction
     * also records its post's natural details, because module data is restored before the forum's posts and the
     * restore can then only find the restored post by those details.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();
        if ($this->task->get_modulename() !== 'forum') {
            return $plugin;
        }

        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $setting = new backup_nested_element('forumsetting', null, ['enabled']);
        $wrapper->add_child($setting);
        $setting->set_source_table('local_postreactions_forum', ['cmid' => backup::VAR_MODID]);

        $reactions = new backup_nested_element('reactions');
        $reaction = new backup_nested_element('reaction', ['id'], [
            'postid', 'userid', 'reaction', 'timecreated',
            'postuserid', 'postcreated', 'postmodified', 'postsubject', 'discussionname',
        ]);
        $wrapper->add_child($reactions);
        $reactions->add_child($reaction);

        if ($this->get_setting_value('userinfo')) {
            $reaction->set_source_sql(
                'SELECT r.id, r.postid, r.userid, r.reaction, r.timecreated, p.userid AS postuserid,
                        p.created AS postcreated, p.modified AS postmodified, p.subject AS postsubject,
                        d.name AS discussionname
                   FROM {local_postreactions} r
                   JOIN {forum_posts} p ON p.id = r.postid
                   JOIN {forum_discussions} d ON d.id = p.discussion
                  WHERE d.forum = ?
               ORDER BY r.id',
                [backup::VAR_ACTIVITYID]
            );
        }
        $reaction->annotate_ids('user', 'userid');
        $reaction->annotate_ids('user', 'postuserid');

        return $plugin;
    }
}
