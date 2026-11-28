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

namespace local_postreactions\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_postreactions\reaction_type;
use local_postreactions\reactions;

/**
 * Tests for the local_postreactions privacy provider.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\privacy\provider
 */
final class provider_test extends provider_testcase {
    /** @var \context_module The first forum's context. */
    private \context_module $context1;

    /** @var \context_module The second forum's context. */
    private \context_module $context2;

    /** @var \stdClass */
    private \stdClass $alice;

    /** @var \stdClass */
    private \stdClass $bob;

    /** @var int A post in the first forum. */
    private int $post1;

    /** @var int A post in the second forum. */
    private int $post2;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->alice = $generator->create_and_enrol($course, 'student');
        $this->bob = $generator->create_and_enrol($course, 'student');
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        foreach ([1, 2] as $n) {
            $forum = $generator->create_module('forum', ['course' => $course->id]);
            $discussion = $forumgenerator->create_discussion([
                'course' => $course->id, 'forum' => $forum->id, 'userid' => $this->bob->id, 'name' => "Discussion $n",
            ]);
            $this->{"context$n"} = \context_module::instance($forum->cmid);
            $this->{"post$n"} = (int) $discussion->firstpost;
        }
        reactions::toggle($this->post1, $this->alice->id, reaction_type::HEART);
        reactions::toggle($this->post1, $this->alice->id, reaction_type::TICK);
        reactions::toggle($this->post1, $this->bob->id, reaction_type::HEART);
        reactions::toggle($this->post2, $this->alice->id, reaction_type::SMILE);
    }

    /**
     * Count a user's Reactions on a post.
     *
     * @param int $postid
     * @param int $userid
     * @return int
     */
    private function reactions_of(int $postid, int $userid): int {
        global $DB;
        return $DB->count_records('local_postreactions', ['postid' => $postid, 'userid' => $userid]);
    }

    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('local_postreactions'))->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame('local_postreactions', $items[0]->get_name());
    }

    public function test_get_contexts_for_userid(): void {
        $this->assertEqualsCanonicalizing(
            [$this->context1->id, $this->context2->id],
            provider::get_contexts_for_userid($this->alice->id)->get_contextids()
        );
        $this->assertEquals([$this->context1->id], provider::get_contexts_for_userid($this->bob->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist($this->context1, 'local_postreactions');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->alice->id, $this->bob->id], $userlist->get_userids());

        $userlist = new userlist($this->context2, 'local_postreactions');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->alice->id], $userlist->get_userids());
    }

    public function test_export_user_data_groups_reactions_by_post(): void {
        $this->export_context_data_for_user($this->alice->id, $this->context1, 'local_postreactions');

        $data = writer::with_context($this->context1)->get_data([get_string('reactions', 'local_postreactions')]);
        $this->assertCount(1, $data->posts);
        $this->assertSame('Discussion 1', $data->posts[0]->discussion);
        $this->assertEqualsCanonicalizing(['Heart', 'Tick'], array_column($data->posts[0]->reactions, 'reaction'));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        provider::delete_data_for_all_users_in_context($this->context1);

        $this->assertSame(0, $this->reactions_of($this->post1, $this->alice->id));
        $this->assertSame(0, $this->reactions_of($this->post1, $this->bob->id));
        $this->assertSame(1, $this->reactions_of($this->post2, $this->alice->id));
    }

    public function test_delete_data_for_user(): void {
        provider::delete_data_for_user(new approved_contextlist($this->alice, 'local_postreactions', [$this->context1->id]));

        $this->assertSame(0, $this->reactions_of($this->post1, $this->alice->id));
        $this->assertSame(1, $this->reactions_of($this->post1, $this->bob->id));
        $this->assertSame(1, $this->reactions_of($this->post2, $this->alice->id));
    }

    public function test_delete_data_for_users(): void {
        provider::delete_data_for_users(new approved_userlist($this->context1, 'local_postreactions', [$this->bob->id]));

        $this->assertSame(2, $this->reactions_of($this->post1, $this->alice->id));
        $this->assertSame(0, $this->reactions_of($this->post1, $this->bob->id));
    }
}
