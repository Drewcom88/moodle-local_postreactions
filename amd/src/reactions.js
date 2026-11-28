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
import {getString, getStrings} from 'core/str';
import Templates from 'core/templates';
import {imageUrl} from 'core/url';
import {getReactions, toggleReaction} from './repository';

const SELECTORS = {
    POST: '[data-region="post"][data-post-id]',
    POST_CORE: '[data-region-content="forum-post-core"]',
    POST_ACTIONS: '[data-region="post-actions-container"]',
    BAR: '[data-region="local_postreactions-bar"]',
    PICKER: '[data-region="local_postreactions-picker"]',
    PICKER_OPTION: '[data-region="local_postreactions-picker"] [data-action="local_postreactions-react"]',
    TOGGLE_PICKER: '[data-action="local_postreactions-toggle-picker"]',
    REACT: '[data-action="local_postreactions-react"]',
    CHIP: '.local-postreactions-chip',
};

const CLASSES = {
    TOOLTIP_DISMISSED: 'local-postreactions-tooltip-dismissed',
};

/** Smallest gap, in pixels, kept between a popup and the edges of the area it can be seen in. */
const VIEWPORT_MARGIN = 8;

/**
 * The horizontal bounds within which an element is visible: the viewport, narrowed by any ancestor that clips
 * its overflow (forum posts do).
 *
 * @param {HTMLElement} element
 * @returns {{left: Number, right: Number}}
 */
const visibleBounds = (element) => {
    let left = 0;
    let right = document.documentElement.clientWidth;
    for (let ancestor = element.parentElement; ancestor && ancestor !== document.body; ancestor = ancestor.parentElement) {
        if (window.getComputedStyle(ancestor).overflowX !== 'visible') {
            const rect = ancestor.getBoundingClientRect();
            left = Math.max(left, rect.left);
            right = Math.min(right, rect.right);
        }
    }
    return {left: left + VIEWPORT_MARGIN, right: right - VIEWPORT_MARGIN};
};

/**
 * Fit a just-shown popup (Picker or tooltip) within the area it can be seen in: narrow it to that area's width,
 * letting its contents wrap, then shift it left if it still runs past the right edge.
 *
 * @param {HTMLElement|null} popup
 */
const keepInViewport = (popup) => {
    if (!popup) {
        return;
    }
    const bounds = visibleBounds(popup);
    popup.style.left = '';
    popup.style.maxWidth = `${Math.max(0, bounds.right - bounds.left)}px`;
    const rect = popup.getBoundingClientRect();
    const shift = Math.max(0, Math.min(rect.right - bounds.right, rect.left - bounds.left));
    if (shift > 0) {
        popup.style.left = `${-shift}px`;
    }
};

/**
 * Keep a Chip's tooltip on screen when it is shown by hover or keyboard focus.
 *
 * @param {Event} event
 */
const fitTooltip = (event) => {
    const chip = event.target.closest?.(SELECTORS.CHIP);
    if (chip) {
        keepInViewport(chip.querySelector('[role="tooltip"]'));
    }
};

/**
 * Show a dismissed tooltip again once the pointer or focus leaves its Chip.
 *
 * @param {Event} event
 */
const resetTooltip = (event) => {
    const chip = event.target.closest?.(SELECTORS.CHIP);
    if (chip && !chip.contains(event.relatedTarget)) {
        chip.classList.remove(CLASSES.TOOLTIP_DISMISSED);
    }
};

/** Counts above this are displayed as "{MAX_DISPLAYED_COUNT}+". */
const MAX_DISPLAYED_COUNT = 9;

/** @type {Object[]} Every Reaction type in display order: type, label, imageurl. */
let reactionTypes = [];

/** @type {HTMLElement|null} The visually hidden region announcing Reaction changes to screen readers. */
let liveRegion = null;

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
    const held = new Map(summary.reactions.map((reaction) => [reaction.type, reaction]));
    return {
        postid: summary.postid,
        canreact: summary.canreact,
        picker: reactionTypes.map((type, index) => ({
            ...type,
            first: index === 0,
            reacted: held.get(type.type)?.reacted ?? false,
        })),
        chips: reactionTypes
            .filter((type) => held.has(type.type))
            .map((type) => {
                const {count, reacted, description} = held.get(type.type);
                return {
                    ...type,
                    count,
                    reacted,
                    description,
                    countlabel: count > MAX_DISPLAYED_COUNT ? `${MAX_DISPLAYED_COUNT}+` : String(count),
                };
            }),
    };
};

/**
 * Render a post's Reaction bar from its summary.
 *
 * @param {Object} summary The post's summary from the web service
 * @returns {Promise<HTMLElement|null>} The bar, once rendered
 */
const renderBar = async(summary) => {
    const post = document.querySelector(`${SELECTORS.POST}[data-post-id="${summary.postid}"]`);
    const container = post ? getBarContainer(post) : null;
    if (!container) {
        return null;
    }
    const {html, js} = await Templates.renderForPromise('local_postreactions/reaction_bar', buildContext(summary));
    Templates.replaceNodeContents(container, html, js);
    return container;
};

/**
 * Announce a change to screen-reader users.
 *
 * @param {String} message
 */
const announce = (message) => {
    if (!liveRegion) {
        liveRegion = document.createElement('div');
        liveRegion.className = 'sr-only visually-hidden';
        liveRegion.setAttribute('aria-live', 'polite');
        liveRegion.dataset.region = 'local_postreactions-announcer';
        document.body.append(liveRegion);
    }
    liveRegion.textContent = message;
};

/**
 * Show or hide a Picker, moving focus into it when opened and back to the add button when closed.
 *
 * @param {HTMLElement} bar The bar containing the Picker
 * @param {Boolean} open Whether to show it
 * @param {Boolean} moveFocus Whether to move keyboard focus
 */
const setPickerOpen = (bar, open, moveFocus = false) => {
    const picker = bar.querySelector(SELECTORS.PICKER);
    const button = bar.querySelector(SELECTORS.TOGGLE_PICKER);
    if (!picker || !button || picker.hidden === !open) {
        return;
    }
    picker.hidden = !open;
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
        keepInViewport(picker);
    }
    if (moveFocus) {
        (open ? picker.querySelector('[tabindex="0"]') : button)?.focus();
    }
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
 * Toggle the viewer's Reaction, re-render the bar, restore focus and announce the result.
 *
 * @param {HTMLElement} bar The bar
 * @param {String} type The Reaction type key
 * @param {Boolean} fromPicker Whether the Reaction was chosen in the Picker
 */
const react = async(bar, type, fromPicker) => {
    const summary = await toggleReaction(Number(bar.dataset.postId), type);
    await renderBar(summary);

    // Return focus to where the user was: the add button after picking, else the same Chip if it remains.
    const chip = fromPicker ? null : bar.querySelector(`${SELECTORS.CHIP}[data-reaction="${type}"]`);
    (chip || bar.querySelector(SELECTORS.TOGGLE_PICKER))?.focus();

    const reaction = summary.reactions.find((item) => item.type === type);
    const label = reactionTypes.find((item) => item.type === type)?.label ?? type;
    const held = reaction?.reacted ?? false;
    announce(await getString(held ? 'reactionadded' : 'reactionremoved', 'local_postreactions', {
        reaction: label,
        count: reaction?.count ?? 0,
    }));
};

/**
 * Report a refused Reaction, then re-render the bar from the server's current view so it reflects what the user
 * may now do: when reacting has become unavailable, the bar turns read-only.
 *
 * @param {HTMLElement} bar The bar
 * @param {Error} error The refusal
 */
const refuse = async(bar, error) => {
    Notification.exception(error);
    try {
        const [summary] = await getReactions([Number(bar.dataset.postId)]);
        if (summary) {
            await renderBar(summary);
        } else {
            // Reactions are no longer available on this post at all.
            bar.remove();
        }
    } catch (refreshError) {
        Notification.exception(refreshError);
    }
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
        setPickerOpen(bar, toggle.getAttribute('aria-expanded') !== 'true', true);
        return;
    }

    const option = event.target.closest(SELECTORS.REACT);
    if (option && option.getAttribute('aria-disabled') !== 'true') {
        const fromPicker = !!option.closest(SELECTORS.PICKER);
        setPickerOpen(bar, false);
        react(bar, option.dataset.reaction, fromPicker).catch((error) => refuse(bar, error));
    }
};

/**
 * Handle Escape anywhere in a bar, and arrow, Home and End keys within a Picker.
 *
 * @param {KeyboardEvent} event
 */
const handleKeydown = (event) => {
    const bar = event.target.closest(SELECTORS.BAR);
    if (!bar) {
        return;
    }

    if (event.key === 'Escape') {
        const chip = event.target.closest(SELECTORS.CHIP);
        if (chip) {
            // Let the user dismiss a Chip's tooltip without moving focus.
            chip.classList.add(CLASSES.TOOLTIP_DISMISSED);
        }
        const picker = bar.querySelector(SELECTORS.PICKER);
        if (picker && !picker.hidden) {
            event.preventDefault();
            setPickerOpen(bar, false, true);
        }
        return;
    }

    if (!event.target.closest(SELECTORS.PICKER)) {
        return;
    }
    const options = [...bar.querySelectorAll(SELECTORS.PICKER_OPTION)];
    const current = options.indexOf(event.target.closest(SELECTORS.REACT));
    const targets = {
        ArrowRight: current + 1,
        ArrowDown: current + 1,
        ArrowLeft: current - 1,
        ArrowUp: current - 1,
        Home: 0,
        End: options.length - 1,
    };
    if (!(event.key in targets) || current === -1) {
        return;
    }
    event.preventDefault();
    const next = options[(targets[event.key] + options.length) % options.length];
    options.forEach((option) => option.setAttribute('tabindex', option === next ? '0' : '-1'));
    next.focus();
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

/** @type {Set<Number>} Posts waiting to have their Reaction bar loaded. */
const pendingPostIds = new Set();

/** @type {Number|null} Timer batching newly added posts into one request. */
let pendingTimer = null;

/** Milliseconds to wait for more posts to be added before loading their Reactions. */
const BATCH_DELAY = 50;

/**
 * Find posts within the given nodes that do not have a Reaction bar yet.
 *
 * @param {Node[]} nodes The nodes to search, including themselves
 * @returns {HTMLElement[]}
 */
const findPostsWithoutBar = (nodes) => nodes
    .filter((node) => node.nodeType === Node.ELEMENT_NODE)
    .flatMap((node) => [...(node.matches(SELECTORS.POST) ? [node] : []), ...node.querySelectorAll(SELECTORS.POST)])
    .filter((post) => !findOwn(post, SELECTORS.BAR));

/**
 * Load and render the Reaction bars of the given posts, batching posts that arrive close together.
 *
 * @param {HTMLElement[]} posts
 */
const queuePosts = (posts) => {
    posts.forEach((post) => pendingPostIds.add(Number(post.dataset.postId)));
    if (!pendingPostIds.size || pendingTimer !== null) {
        return;
    }
    pendingTimer = setTimeout(async() => {
        const postids = [...pendingPostIds];
        pendingPostIds.clear();
        pendingTimer = null;
        try {
            const summaries = await getReactions(postids);
            await Promise.all(summaries.map(renderBar));
        } catch (error) {
            Notification.exception(error);
        }
    }, BATCH_DELAY);
};

/**
 * Give a Reaction bar to posts added after the page loaded, such as inline replies and expanded nested replies.
 */
const watchForNewPosts = () => {
    const observer = new MutationObserver((mutations) => {
        queuePosts(findPostsWithoutBar(mutations.flatMap((mutation) => [...mutation.addedNodes])));
    });
    observer.observe(document.body, {childList: true, subtree: true});
};

/**
 * Render the Reaction bar on every post on the page, and on posts added to it later.
 *
 * @param {String[]} types Reaction type keys in display order
 */
export const init = async(types) => {
    document.addEventListener('click', handleClick);
    document.addEventListener('keydown', handleKeydown);
    document.addEventListener('mouseout', resetTooltip);
    document.addEventListener('focusout', resetTooltip);
    document.addEventListener('mouseover', fitTooltip);
    document.addEventListener('focusin', fitTooltip);
    try {
        reactionTypes = await describeTypes(types);
    } catch (error) {
        Notification.exception(error);
        return;
    }
    watchForNewPosts();
    queuePosts([...document.querySelectorAll(SELECTORS.POST)]);
};
