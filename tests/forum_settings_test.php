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
 * Tests for the site-wide and per-forum Reaction switches.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\forum_settings
 */
final class forum_settings_test extends \advanced_testcase {
    public function test_reactions_are_on_by_default(): void {
        $this->resetAfterTest();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->getDataGenerator()->create_course()->id]);

        $this->assertTrue(forum_settings::site_enabled());
        $this->assertTrue(forum_settings::available($forum->cmid));
    }

    public function test_a_forum_can_be_switched_off_and_on_again(): void {
        $this->resetAfterTest();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->getDataGenerator()->create_course()->id]);

        forum_settings::set_forum_enabled($forum->cmid, false);
        forum_settings::set_forum_enabled($forum->cmid, false);
        $this->assertFalse(forum_settings::available($forum->cmid));

        forum_settings::set_forum_enabled($forum->cmid, true);
        $this->assertTrue(forum_settings::available($forum->cmid));
    }

    public function test_the_site_switch_overrides_every_forum(): void {
        $this->resetAfterTest();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->getDataGenerator()->create_course()->id]);
        set_config('enabled', 0, 'local_postreactions');

        $this->assertTrue(forum_settings::forum_enabled($forum->cmid));
        $this->assertFalse(forum_settings::available($forum->cmid));
    }

    /**
     * Saving a forum's settings form stores its "Enable reactions" choice.
     *
     * @covers ::local_postreactions_coursemodule_edit_post_actions
     */
    public function test_saving_the_forum_form_stores_the_choice(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/postreactions/lib.php');
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);

        $data = (object) ['modulename' => 'forum', 'coursemodule' => $forum->cmid, 'local_postreactions_enabled' => 0];
        local_postreactions_coursemodule_edit_post_actions($data, $course);
        $this->assertFalse(forum_settings::forum_enabled($forum->cmid));

        $data->local_postreactions_enabled = 1;
        local_postreactions_coursemodule_edit_post_actions($data, $course);
        $this->assertTrue(forum_settings::forum_enabled($forum->cmid));
    }
}
