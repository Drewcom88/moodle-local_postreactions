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
 * Callbacks for local_postreactions.
 *
 * @package    local_postreactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_postreactions\forum_settings;

/**
 * Add the "Enable reactions" option to forum settings forms.
 *
 * @param moodleform_mod $formwrapper The activity settings form.
 * @param MoodleQuickForm $mform The form's underlying QuickForm.
 */
function local_postreactions_coursemodule_standard_elements($formwrapper, $mform): void {
    if (!($formwrapper instanceof mod_forum_mod_form) || !forum_settings::site_enabled()) {
        return;
    }

    $mform->addElement('header', 'local_postreactions', get_string('reactions', 'local_postreactions'));
    $mform->addElement('advcheckbox', 'local_postreactions_enabled', get_string('enablereactions', 'local_postreactions'));
    $mform->addHelpButton('local_postreactions_enabled', 'enablereactions', 'local_postreactions');
    $cm = $formwrapper->get_coursemodule();
    $mform->setDefault('local_postreactions_enabled', $cm ? (int) forum_settings::forum_enabled($cm->id) : 1);
}

/**
 * Save the "Enable reactions" option when a forum's settings are saved.
 *
 * @param stdClass $data The submitted activity data.
 * @param stdClass $course The course.
 * @return stdClass The data, unchanged.
 */
function local_postreactions_coursemodule_edit_post_actions($data, $course) {
    if (($data->modulename ?? '') === 'forum' && isset($data->local_postreactions_enabled) && !empty($data->coursemodule)) {
        forum_settings::set_forum_enabled((int) $data->coursemodule, (bool) $data->local_postreactions_enabled);
    }
    return $data;
}
