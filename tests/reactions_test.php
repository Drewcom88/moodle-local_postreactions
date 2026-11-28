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
 * Tests for storing and summarising Reactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\reactions
 */
final class reactions_test extends \advanced_testcase {
    /**
     * Create a forum post to react to.
     *
     * @return \stdClass The post record.
     */
    private function create_post(): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $discussion = $forumgenerator->create_discussion(['course' => $course->id, 'forum' => $forum->id, 'userid' => $user->id]);
        return $forumgenerator->create_post(['discussion' => $discussion->id, 'userid' => $user->id]);
    }

    public function test_toggle_adds_then_removes_a_reaction(): void {
        $this->resetAfterTest();
        $post = $this->create_post();
        $user = $this->getDataGenerator()->create_user();

        $this->assertTrue(reactions::toggle($post->id, $user->id, reaction_type::HEART)['added']);
        $this->assertSame(1, $this->summary_count($post->id, $user->id, reaction_type::HEART));

        $this->assertFalse(reactions::toggle($post->id, $user->id, reaction_type::HEART)['added']);
        $this->assertSame([], reactions::summaries([$post->id], $user->id)[$post->id]);
    }

    public function test_a_user_may_hold_several_types_on_one_post(): void {
        $this->resetAfterTest();
        $post = $this->create_post();
        $user = $this->getDataGenerator()->create_user();

        reactions::toggle($post->id, $user->id, reaction_type::THUMBS_UP);
        reactions::toggle($post->id, $user->id, reaction_type::HEART);

        $chips = reactions::summaries([$post->id], $user->id)[$post->id];
        $this->assertSame([reaction_type::THUMBS_UP, reaction_type::HEART], array_column($chips, 'type'));
        $this->assertSame([1, 1], array_column($chips, 'count'));
    }

    public function test_summaries_count_all_reactors_and_flag_the_viewer(): void {
        $this->resetAfterTest();
        $post = $this->create_post();
        $alice = $this->getDataGenerator()->create_user();
        $bob = $this->getDataGenerator()->create_user();

        reactions::toggle($post->id, $alice->id, reaction_type::TICK);
        reactions::toggle($post->id, $bob->id, reaction_type::TICK);
        reactions::toggle($post->id, $bob->id, reaction_type::THINKING);

        $chips = reactions::summaries([$post->id], $alice->id)[$post->id];
        $this->assertSame([
            ['type' => reaction_type::TICK, 'count' => 2, 'reacted' => true],
            ['type' => reaction_type::THINKING, 'count' => 1, 'reacted' => false],
        ], $chips);
    }

    public function test_summaries_follow_the_fixed_display_order(): void {
        $this->resetAfterTest();
        $post = $this->create_post();
        $user = $this->getDataGenerator()->create_user();

        foreach (array_reverse(reaction_type::cases()) as $type) {
            reactions::toggle($post->id, $user->id, $type);
        }

        $chips = reactions::summaries([$post->id], $user->id)[$post->id];
        $this->assertSame(reaction_type::cases(), array_column($chips, 'type'));
    }

    public function test_summaries_include_posts_without_reactions_and_ignore_unknown_types(): void {
        global $DB;
        $this->resetAfterTest();
        $post = $this->create_post();
        $other = $this->create_post();
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('local_postreactions', (object) [
            'postid' => $post->id, 'userid' => $user->id, 'reaction' => 'retired', 'timecreated' => time(),
        ]);

        $this->assertSame(
            [$post->id => [], $other->id => []],
            reactions::summaries([$post->id, $other->id], $user->id)
        );
    }

    /**
     * Count the Reactions of one type on a post.
     *
     * @param int $postid
     * @param int $viewerid
     * @param reaction_type $type
     * @return int
     */
    private function summary_count(int $postid, int $viewerid, reaction_type $type): int {
        foreach (reactions::summaries([$postid], $viewerid)[$postid] as $chip) {
            if ($chip['type'] === $type) {
                return $chip['count'];
            }
        }
        return 0;
    }
}
