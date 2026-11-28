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

use core_external\external_api;
use local_postreactions\external\toggle_reaction;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');

/**
 * Tests for the Reaction events.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_postreactions\event\reaction_added
 * @covers     \local_postreactions\event\reaction_removed
 */
final class events_test extends \externallib_advanced_testcase {
    public function test_toggling_fires_added_then_removed(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $discussion = $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $student->id,
        ]);
        $this->setUser($student);
        $sink = $this->redirectEvents();

        $returns = toggle_reaction::execute_returns();
        external_api::clean_returnvalue($returns, toggle_reaction::execute($discussion->firstpost, 'tick'));
        $reactionid = $DB->get_field('local_postreactions', 'id', ['postid' => $discussion->firstpost]);
        external_api::clean_returnvalue($returns, toggle_reaction::execute($discussion->firstpost, 'tick'));

        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof reaction_added || $event instanceof reaction_removed
        ));
        $sink->close();

        $this->assertCount(2, $events);
        $this->assertInstanceOf(reaction_added::class, $events[0]);
        $this->assertInstanceOf(reaction_removed::class, $events[1]);
        $context = \context_module::instance($forum->cmid);
        foreach ($events as $event) {
            $this->assertEquals($context, $event->get_context());
            $this->assertEquals($reactionid, $event->objectid);
            $this->assertEquals($student->id, $event->userid);
            $this->assertSame('tick', $event->other['reaction']);
            $this->assertEquals($discussion->firstpost, $event->other['postid']);
            $this->assertEquals(
                new \moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id], 'p' . $discussion->firstpost),
                $event->get_url()
            );
            $this->assertEventContextNotUsed($event);
            $this->assertNotEmpty($event->get_description());
        }
        $this->assertSame('Reaction added', reaction_added::get_name());
        $this->assertSame('Reaction removed', reaction_removed::get_name());
    }
}
