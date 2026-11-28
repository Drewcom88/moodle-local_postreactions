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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/forum/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Tests that Reactions follow forum content through edits, moves and deletions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\observer
 */
final class observer_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var \stdClass */
    private \stdClass $forum;

    /** @var \stdClass */
    private \stdClass $discussion;

    /** @var \stdClass The discussion's first post. */
    private \stdClass $post;

    /** @var \stdClass A reply to the first post. */
    private \stdClass $reply;

    /** @var \stdClass A user who reacts. */
    private \stdClass $user;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        // Delete course modules immediately rather than via the recycle bin.
        set_config('coursebinenable', 0, 'tool_recyclebin');

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->user = $generator->create_and_enrol($this->course, 'student');
        $this->forum = $generator->create_module('forum', ['course' => $this->course->id]);
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $this->discussion = $forumgenerator->create_discussion([
            'course' => $this->course->id, 'forum' => $this->forum->id, 'userid' => $this->user->id,
        ]);
        $this->post = $DB->get_record('forum_posts', ['id' => $this->discussion->firstpost]);
        $this->reply = $forumgenerator->create_post([
            'discussion' => $this->discussion->id, 'userid' => $this->user->id, 'parent' => $this->post->id,
        ]);
        foreach ([$this->post, $this->reply] as $post) {
            reactions::toggle($post->id, $this->user->id, reaction_type::HEART);
        }
    }

    /**
     * Count Reactions on a post.
     *
     * @param int $postid
     * @return int
     */
    private function reactions_on(int $postid): int {
        global $DB;
        return $DB->count_records('local_postreactions', ['postid' => $postid]);
    }

    public function test_deleting_a_post_deletes_its_reactions_only(): void {
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        forum_delete_post($this->reply, true, $this->course, $cm, $this->forum);

        $this->assertSame(0, $this->reactions_on($this->reply->id));
        $this->assertSame(1, $this->reactions_on($this->post->id));
    }

    public function test_deleting_a_discussion_deletes_all_its_reactions(): void {
        global $DB;
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $discussion = $DB->get_record('forum_discussions', ['id' => $this->discussion->id]);
        forum_delete_discussion($discussion, false, $this->course, $cm, $this->forum);

        $this->assertSame(0, $DB->count_records('local_postreactions'));
    }

    public function test_deleting_a_forum_deletes_its_reactions_and_setting(): void {
        global $DB;
        forum_settings::set_forum_enabled($this->forum->cmid, false);
        course_delete_module($this->forum->cmid);

        $this->assertSame(0, $DB->count_records('local_postreactions'));
        $this->assertSame(0, $DB->count_records('local_postreactions_forum'));
    }

    public function test_deleting_a_course_deletes_its_reactions(): void {
        global $DB;
        forum_settings::set_forum_enabled($this->forum->cmid, false);
        delete_course($this->course, false);

        $this->assertSame(0, $DB->count_records('local_postreactions'));
        $this->assertSame(0, $DB->count_records('local_postreactions_forum'));
    }

    public function test_resetting_forum_posts_deletes_their_reactions(): void {
        global $DB;
        reset_course_userdata((object) [
            'id' => $this->course->id, 'reset_forum_all' => 1, 'reset_start_date_old' => 0, 'reset_end_date_old' => 0,
        ]);

        $this->assertSame(0, $DB->count_records('local_postreactions'));
    }

    public function test_deleting_a_user_deletes_their_reactions(): void {
        global $DB;
        $other = $this->getDataGenerator()->create_user();
        reactions::toggle($this->post->id, $other->id, reaction_type::SMILE);
        delete_user($this->user);

        $this->assertSame(['smile'], array_values($DB->get_fieldset_select('local_postreactions', 'reaction', '1 = 1')));
    }

    public function test_editing_a_post_keeps_its_reactions(): void {
        global $DB;
        $DB->set_field('forum_posts', 'message', 'Edited', ['id' => $this->post->id]);
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        \mod_forum\event\post_updated::create([
            'objectid' => $this->post->id,
            'context' => \context_module::instance($cm->id),
            'other' => ['discussionid' => $this->discussion->id, 'forumid' => $this->forum->id, 'forumtype' => 'general'],
        ])->trigger();

        $this->assertSame(1, $this->reactions_on($this->post->id));
    }

    public function test_moving_a_discussion_keeps_its_reactions_in_the_new_forum(): void {
        global $DB;
        $target = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $DB->set_field('forum_discussions', 'forum', $target->id, ['id' => $this->discussion->id]);
        \mod_forum\event\discussion_moved::create([
            'objectid' => $this->discussion->id,
            'context' => \context_module::instance($target->cmid),
            'other' => ['fromforumid' => $this->forum->id, 'toforumid' => $target->id],
        ])->trigger();

        $this->assertSame(1, $this->reactions_on($this->post->id));
        $this->setUser($this->user);
        $visible = external\post_access::visible_posts([$this->post->id], $this->user);
        $this->assertEquals(\context_module::instance($target->cmid), $visible[$this->post->id]->context);
        $this->assertTrue($visible[$this->post->id]->canreact);
    }
}
