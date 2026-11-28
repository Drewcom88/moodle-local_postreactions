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
 * External function definitions for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_postreactions_get_reactions' => [
        'classname' => \local_postreactions\external\get_reactions::class,
        'description' => 'Get the reactions on a set of forum posts.',
        'type' => 'read',
        'ajax' => true,
    ],
    'local_postreactions_toggle_reaction' => [
        'classname' => \local_postreactions\external\toggle_reaction::class,
        'description' => 'Add or remove the current user\'s reaction of one type on a forum post.',
        'type' => 'write',
        'ajax' => true,
    ],
];
