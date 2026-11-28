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

namespace local_postreactions\backup;

use backup;
use backup_controller;
use local_postreactions\forum_settings;
use local_postreactions\reaction_type;
use local_postreactions\reactions;
use restore_controller;
use restore_dbops;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests that Reactions and the forum setting survive backup and restore.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_local_postreactions_plugin
 * @covers     \restore_local_postreactions_plugin
 */
final class backup_restore_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var \stdClass */
    private \stdClass $forum;

    /** @var \stdClass */
    private \stdClass $alice;

    /** @var \stdClass */
    private \stdClass $bob;

    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->keeptempdirectoriesonbackup = true;

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->alice = $generator->create_and_enrol($this->course, 'student');
        $this->bob = $generator->create_and_enrol($this->course, 'student');
        $this->forum = $generator->create_module('forum', ['course' => $this->course->id]);
        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $discussion = $forumgenerator->create_discussion([
            'course' => $this->course->id, 'forum' => $this->forum->id, 'userid' => $this->alice->id, 'name' => 'Topic',
        ]);
        $reply = $forumgenerator->create_post([
            'discussion' => $discussion->id, 'userid' => $this->bob->id, 'parent' => $discussion->firstpost, 'subject' => 'Reply',
        ]);
        reactions::toggle($discussion->firstpost, $this->bob->id, reaction_type::HEART);
        reactions::toggle($discussion->firstpost, $this->alice->id, reaction_type::TICK);
        reactions::toggle($reply->id, $this->alice->id, reaction_type::SMILE);
        forum_settings::set_forum_enabled($this->forum->cmid, false);
        $this->assertSame(3, $DB->count_records('local_postreactions'));
    }

    /**
     * Back the course up and restore it as a new course.
     *
     * @param bool $users Whether to include user data.
     * @return int The new course id.
     */
    private function backup_and_restore(bool $users): int {
        global $USER;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($users);
        $bc->execute_plan();
        $backupid = $bc->get_backupid();
        $bc->destroy();

        $newcourseid = restore_dbops::create_new_course('Restored', 'R' . random_string(4), $this->course->category);
        $rc = new restore_controller(
            $backupid,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        if ($users) {
            $rc->get_plan()->get_setting('users')->set_value(true);
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourseid;
    }

    /**
     * Reactions in a course, as "post subject: user id reaction" strings.
     *
     * @param int $courseid
     * @return string[]
     */
    private function reactions_in_course(int $courseid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            'SELECT r.id, p.subject, r.userid, r.reaction
               FROM {local_postreactions} r
               JOIN {forum_posts} p ON p.id = r.postid
               JOIN {forum_discussions} d ON d.id = p.discussion
               JOIN {forum} f ON f.id = d.forum
              WHERE f.course = ?',
            [$courseid]
        );
        $result = array_map(fn($row) => "{$row->subject}: {$row->userid} {$row->reaction}", array_values($rows));
        sort($result);
        return $result;
    }

    public function test_reactions_are_restored_onto_the_restored_posts_with_user_data(): void {
        $newcourseid = $this->backup_and_restore(true);

        $this->assertSame($this->reactions_in_course($this->course->id), $this->reactions_in_course($newcourseid));
        $this->assertCount(3, $this->reactions_in_course($newcourseid));
        $cm = get_coursemodule_from_instance('forum', $this->get_restored_forum_id($newcourseid));
        $this->assertFalse(forum_settings::forum_enabled($cm->id));
    }

    public function test_reactions_are_left_out_without_user_data(): void {
        $newcourseid = $this->backup_and_restore(false);

        $this->assertSame([], $this->reactions_in_course($newcourseid));
        $cm = get_coursemodule_from_instance('forum', $this->get_restored_forum_id($newcourseid));
        $this->assertFalse(forum_settings::forum_enabled($cm->id));
    }

    /**
     * The id of the forum in a restored course.
     *
     * @param int $courseid
     * @return int
     */
    private function get_restored_forum_id(int $courseid): int {
        global $DB;
        return (int) $DB->get_field('forum', 'id', ['course' => $courseid, 'name' => $this->forum->name], MUST_EXIST);
    }
}
