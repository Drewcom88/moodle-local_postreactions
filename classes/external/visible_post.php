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

/**
 * A forum post the current user can see, with whether they may react to it.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class visible_post {
    /** @var \context_module The forum's context. */
    public readonly \context_module $context;

    /** @var int The post's discussion id. */
    public readonly int $discussionid;

    /** @var bool Whether the user may add or remove Reactions on the post. */
    public readonly bool $canreact;

    /** @var bool Whether the user holds local/postreactions:react, regardless of the forum's state. */
    public readonly bool $hasreactcapability;

    /** @var bool Whether Reactions are switched on for the post's forum and site-wide. */
    public readonly bool $enabled;

    /**
     * Constructor.
     *
     * @param \context_module $context The forum's context.
     * @param int $discussionid The post's discussion id.
     * @param bool $canreact Whether the user may add or remove Reactions on the post.
     * @param bool $hasreactcapability Whether the user holds local/postreactions:react, regardless of the forum's state.
     * @param bool $enabled Whether Reactions are switched on for the post's forum and site-wide.
     */
    public function __construct(
        \context_module $context,
        int $discussionid,
        bool $canreact,
        bool $hasreactcapability,
        bool $enabled
    ) {
        $this->context = $context;
        $this->discussionid = $discussionid;
        $this->canreact = $canreact;
        $this->hasreactcapability = $hasreactcapability;
        $this->enabled = $enabled;
    }
}
