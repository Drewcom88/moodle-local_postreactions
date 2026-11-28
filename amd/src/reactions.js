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
 * Renders the Reaction bar under each forum post and handles reacting.
 *
 * @module     local_postreactions/reactions
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getStrings} from 'core/str';
import Templates from 'core/templates';
import {imageUrl} from 'core/url';
import {getReactions, toggleReaction} from './repository';

const SELECTORS = {
    POST: '[data-region="post"][data-post-id]',
    POST_CORE: '[data-region-content="forum-post-core"]',
    POST_ACTIONS: '[data-region="post-actions-container"]',
    BAR: '[data-region="local_postreactions-bar"]',
    PICKER: '[data-region="local_postreactions-picker"]',
    TOGGLE_PICKER: '[data-action="local_postreactions-toggle-picker"]',
    REACT: '[data-action="local_postreactions-react"]',
};

/** Counts above this are displayed as "{MAX_DISPLAYED_COUNT}+". */
const MAX_DISPLAYED_COUNT = 9;

/** @type {Object[]} Every Reaction type in display order: type, label, imageurl. */
let reactionTypes = [];

/**
 * Find the descendants of a post matching a selector that belong to that post, not to a nested reply.
 *
 * @param {HTMLElement} post The post element
 * @param {String} selector The selector
 * @returns {HTMLElement|undefined}
 */
const findOwn = (post, selector) => [...post.querySelectorAll(selector)]
    .find((element) => element.closest(SELECTORS.POST) === post);

/**
 * Get, creating if needed, the element holding a post's Reaction bar.
 *
 * The bar goes to the left of the post's action links when there are any, else at the end of the post.
 *
 * @param {HTMLElement} post The post element
 * @returns {HTMLElement|null}
 */
const getBarContainer = (post) => {
    const existing = findOwn(post, SELECTORS.BAR);
    if (existing) {
        return existing;
    }
    const core = findOwn(post, SELECTORS.POST_CORE);
    if (!core) {
        return null;
    }
    const container = document.createElement('div');
    container.dataset.region = 'local_postreactions-bar';
    container.dataset.postId = post.dataset.postId;
    const actions = findOwn(post, SELECTORS.POST_ACTIONS);
    if (actions) {
        actions.before(container);
    } else {
        core.append(container);
    }
    return container;
};

/**
 * Build the template context for one post's Reaction bar.
 *
 * @param {Object} summary The post's summary from the web service
 * @returns {Object}
 */
const buildContext = (summary) => {
    const counts = new Map(summary.reactions.map((reaction) => [reaction.type, reaction]));
    return {
        postid: summary.postid,
        canreact: summary.canreact,
        picker: reactionTypes,
        chips: reactionTypes
            .filter((type) => counts.has(type.type))
            .map((type) => {
                const {count, reacted} = counts.get(type.type);
                return {
                    ...type,
                    count,
                    reacted,
                    countlabel: count > MAX_DISPLAYED_COUNT ? `${MAX_DISPLAYED_COUNT}+` : String(count),
                };
            }),
    };
};

/**
 * Render a post's Reaction bar from its summary.
 *
 * @param {Object} summary The post's summary from the web service
 * @returns {Promise}
 */
const renderBar = async(summary) => {
    const post = document.querySelector(`${SELECTORS.POST}[data-post-id="${summary.postid}"]`);
    const container = post ? getBarContainer(post) : null;
    if (!container) {
        return;
    }
    const {html, js} = await Templates.renderForPromise('local_postreactions/reaction_bar', buildContext(summary));
    Templates.replaceNodeContents(container, html, js);
};

/**
 * Show or hide a Picker.
 *
 * @param {HTMLElement} bar The bar containing the Picker
 * @param {Boolean} open Whether to show it
 */
const setPickerOpen = (bar, open) => {
    const picker = bar.querySelector(SELECTORS.PICKER);
    const button = bar.querySelector(SELECTORS.TOGGLE_PICKER);
    if (!picker || !button) {
        return;
    }
    picker.hidden = !open;
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
};

/**
 * Close every open Picker except the one in the given bar.
 *
 * @param {HTMLElement|null} keep The bar whose Picker stays as it is
 */
const closeOtherPickers = (keep) => {
    document.querySelectorAll(SELECTORS.BAR).forEach((bar) => {
        if (bar !== keep) {
            setPickerOpen(bar, false);
        }
    });
};

/**
 * Handle clicks on the add button, Picker options and Chips, and outside any Picker.
 *
 * @param {MouseEvent} event
 */
const handleClick = (event) => {
    const bar = event.target.closest(SELECTORS.BAR);
    closeOtherPickers(bar);
    if (!bar) {
        return;
    }

    const toggle = event.target.closest(SELECTORS.TOGGLE_PICKER);
    if (toggle) {
        setPickerOpen(bar, toggle.getAttribute('aria-expanded') !== 'true');
        return;
    }

    const react = event.target.closest(SELECTORS.REACT);
    if (react && !react.disabled) {
        setPickerOpen(bar, false);
        toggleReaction(Number(bar.dataset.postId), react.dataset.reaction)
            .then(renderBar)
            .catch(Notification.exception);
    }
};

/**
 * Look up the label and image of each Reaction type.
 *
 * @param {String[]} types Reaction type keys in display order
 * @returns {Promise<Object[]>} type, label, imageurl for each, in the same order
 */
const describeTypes = async(types) => {
    const labels = await getStrings(types.map((type) => ({key: `reaction:${type}`, component: 'local_postreactions'})));
    return types.map((type, index) => ({
        type,
        label: labels[index],
        imageurl: imageUrl(`reaction/${type}`, 'local_postreactions'),
    }));
};

/**
 * Render the Reaction bar on every post on the page.
 *
 * @param {String[]} types Reaction type keys in display order
 */
export const init = async(types) => {
    const postids = [...document.querySelectorAll(SELECTORS.POST)].map((post) => Number(post.dataset.postId));
    if (!postids.length) {
        return;
    }

    document.addEventListener('click', handleClick);
    try {
        const [described, summaries] = await Promise.all([describeTypes(types), getReactions([...new Set(postids)])]);
        reactionTypes = described;
        await Promise.all(summaries.map(renderBar));
    } catch (error) {
        Notification.exception(error);
    }
};
