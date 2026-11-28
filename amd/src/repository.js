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
 * Web service calls for local_postreactions.
 *
 * @module     local_postreactions/repository
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';

/**
 * Get the Reactions on the given posts.
 *
 * @param {Number[]} postids Forum post ids
 * @returns {Promise<Object[]>} One summary per post the user can see
 */
export const getReactions = (postids) => fetchMany([{
    methodname: 'local_postreactions_get_reactions',
    args: {postids},
}])[0];

/**
 * Add or remove the current user's Reaction of one type on a post.
 *
 * @param {Number} postid Forum post id
 * @param {String} reaction Reaction type key
 * @returns {Promise<Object>} The post's updated summary
 */
export const toggleReaction = (postid, reaction) => fetchMany([{
    methodname: 'local_postreactions_toggle_reaction',
    args: {postid, reaction},
}])[0];
