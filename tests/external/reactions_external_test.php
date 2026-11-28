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

namespace local_postreactions\external;

use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');

/**
 * Tests for the Reaction external functions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\external\get_reactions
 * @covers     \local_postreactions\external\toggle_reaction
 * @covers     \local_postreactions\external\post_access
 */
final class reactions_external_test extends \externallib_advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var \stdClass The discussion's first post. */
    private \stdClass $post;

    /** @var \stdClass A reply in the same discussion. */
    private \stdClass $reply;

    /** @var \stdClass A student enrolled in the course. */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $forum = $generator->create_module('forum', ['course' => $this->course->id]);

        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $discussion = $forumgenerator->create_discussion([
            'course' => $this->course->id, 'forum' => $forum->id, 'userid' => $teacher->id,
        ]);
        $this->post = (object) ['id' => $discussion->firstpost];
        $this->reply = $forumgenerator->create_post(['discussion' => $discussion->id, 'userid' => $teacher->id]);
    }

    /**
     * Call toggle_reaction and clean the result.
     *
     * @param int $postid
     * @param string $reaction
     * @return array
     */
    private function toggle(int $postid, string $reaction): array {
        $result = toggle_reaction::execute($postid, $reaction);
        return external_api::clean_returnvalue(toggle_reaction::execute_returns(), $result);
    }

    /**
     * Call get_reactions and clean the result.
     *
     * @param int[] $postids
     * @return array
     */
    private function get(array $postids): array {
        $result = get_reactions::execute($postids);
        return external_api::clean_returnvalue(get_reactions::execute_returns(), $result);
    }

    public function test_student_toggles_a_reaction_on_and_off(): void {
        $this->setUser($this->student);

        $this->assertSame([
            'postid' => (int) $this->post->id,
            'canreact' => true,
            'reactions' => [['type' => 'heart', 'count' => 1, 'reacted' => true, 'description' => 'Heart (1): You']],
        ], $this->toggle($this->post->id, 'heart'));

        $this->assertSame([], $this->toggle($this->post->id, 'heart')['reactions']);
    }

    public function test_other_users_reactions_are_counted_but_not_flagged(): void {
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($other);
        $this->toggle($this->post->id, 'thumbsup');

        $this->setUser($this->student);
        $result = $this->toggle($this->post->id, 'thumbsup');

        $this->assertSame([[
            'type' => 'thumbsup', 'count' => 2, 'reacted' => true,
            'description' => 'Thumbs up (2): You and ' . fullname($other),
        ]], $result['reactions']);
        $this->setUser($other);
        $this->assertSame([[
            'type' => 'thumbsup', 'count' => 2, 'reacted' => true,
            'description' => 'Thumbs up (2): You and ' . fullname($this->student),
        ]], $this->get([$this->post->id])[0]['reactions']);
    }

    public function test_get_reactions_returns_every_visible_post(): void {
        $this->getDataGenerator()->get_plugin_generator('local_postreactions')->create_reaction([
            'postid' => $this->reply->id, 'userid' => $this->student->id, 'reaction' => 'smile',
        ]);
        $this->setUser($this->student);

        $result = $this->get([$this->post->id, $this->reply->id]);

        $bypost = array_column($result, null, 'postid');
        $this->assertSame([], $bypost[$this->post->id]['reactions']);
        $this->assertSame(
            [['type' => 'smile', 'count' => 1, 'reacted' => true, 'description' => 'Smile (1): You']],
            $bypost[$this->reply->id]['reactions']
        );
        $this->assertTrue($bypost[$this->post->id]['canreact']);
    }

    public function test_get_reactions_skips_missing_posts(): void {
        $this->setUser($this->student);

        $this->assertSame([], $this->get([$this->post->id + $this->reply->id + 1000]));
    }

    public function test_user_without_react_capability_cannot_react(): void {
        $roleid = $this->getDataGenerator()->create_role();
        $context = \context_course::instance($this->course->id);
        assign_capability('local/postreactions:react', CAP_PROHIBIT, $roleid, $context->id);
        role_assign($roleid, $this->student->id, $context->id);
        $this->setUser($this->student);

        $this->assertFalse($this->get([$this->post->id])[0]['canreact']);
        $this->expectException(\required_capability_exception::class);
        $this->toggle($this->post->id, 'heart');
    }

    public function test_user_outside_the_course_cannot_react(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        $this->toggle($this->post->id, 'heart');
    }

    public function test_tooltip_names_reactors_viewer_first_then_earliest(): void {
        $generator = $this->getDataGenerator();
        $reactors = [];
        foreach (['Alice', 'Bob', 'Carol', 'Dan'] as $index => $firstname) {
            $reactors[] = $user = $generator->create_and_enrol($this->course, 'student', ['firstname' => $firstname]);
            $generator->get_plugin_generator('local_postreactions')->create_reaction([
                'postid' => $this->post->id, 'userid' => $user->id, 'reaction' => 'heart', 'timecreated' => 100 + $index,
            ]);
        }
        $this->setUser($reactors[2]);

        $this->assertSame(
            'Heart (4): You, ' . fullname($reactors[0]) . ' and 2 others',
            $this->get([$this->post->id])[0]['reactions'][0]['description']
        );
    }

    public function test_tooltip_without_viewreactors_shows_only_the_count(): void {
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->getDataGenerator()->get_plugin_generator('local_postreactions')->create_reaction([
            'postid' => $this->post->id, 'userid' => $other->id, 'reaction' => 'tick',
        ]);
        $roleid = $this->getDataGenerator()->create_role();
        $context = \context_course::instance($this->course->id);
        assign_capability('local/postreactions:viewreactors', CAP_PROHIBIT, $roleid, $context->id);
        role_assign($roleid, $this->student->id, $context->id);
        $this->setUser($this->student);

        $this->assertSame('Tick (1)', $this->get([$this->post->id])[0]['reactions'][0]['description']);
    }

    public function test_unknown_reaction_type_is_rejected(): void {
        $this->setUser($this->student);

        $this->expectException(\invalid_parameter_exception::class);
        $this->toggle($this->post->id, 'rocket');
    }
}
