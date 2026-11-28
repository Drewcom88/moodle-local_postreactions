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
 * The fixed set of Reaction types, declared in display order.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum reaction_type: string {
    // Thumbs up.
    case THUMBS_UP = 'thumbsup';
    // Tick.
    case TICK = 'tick';
    // Heart.
    case HEART = 'heart';
    // Student.
    case STUDENT = 'student';
    // Woman student.
    case WOMAN_STUDENT = 'womanstudent';
    // Smile.
    case SMILE = 'smile';
    // Thinking.
    case THINKING = 'thinking';
    // Thumbs down.
    case THUMBS_DOWN = 'thumbsdown';

    /**
     * The human-readable name of this Reaction type.
     *
     * @return string
     */
    public function label(): string {
        return get_string('reaction:' . $this->value, 'local_postreactions');
    }

    /**
     * The image URL of this Reaction type's emoji.
     *
     * @return \moodle_url
     */
    public function image_url(): \moodle_url {
        global $OUTPUT;
        return $OUTPUT->image_url('reaction/' . $this->value, 'local_postreactions');
    }

    /**
     * The position of this Reaction type in the fixed display order.
     *
     * @return int
     */
    public function position(): int {
        return array_search($this, self::cases(), true);
    }
}
