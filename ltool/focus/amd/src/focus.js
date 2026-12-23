// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Focus mode: turns the ltool-focusmode body class on and off and saves the state in the session.
 *
 * The server sets the body class on page load while focus mode is on (\ltool_focus\hook_callbacks),
 * so this only handles changes. Clicks are delegated from the document, because the focus button
 * is rendered in the floating button, in the drawer or in the navbar, sometimes after this runs.
 *
 * @module     ltool_focus/focus
 * @copyright  2021, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

const BODYCLASS = 'ltool-focusmode';

const SELECTORS = {
    TOGGLE: '#ltoolfocus-action',
    EXIT: '[data-action="ltool-focus-exit"]',
    TOOL: '.ltoolfocus-info',
    EXTRACSS: 'link#ltool-focuscss',
    OPENMODAL: '.modal.show',
    MAIN: '#region-main, [role="main"]',
};

let initialised = false;

/**
 * Whether focus mode is on.
 *
 * @returns {boolean}
 */
const isActive = () => document.body.classList.contains(BODYCLASS);

/**
 * After focus mode ended: if the focus was on the Exit button, which is now hidden, move it to
 * the focus mode button when that shows, or else to the main region of the page.
 */
const restoreFocus = () => {
    const active = document.activeElement;
    if (active && active !== document.body && !active.closest(SELECTORS.EXIT) && active.getClientRects().length) {
        return;
    }
    const toggle = Array.from(document.querySelectorAll(SELECTORS.TOGGLE)).find((el) => el.getClientRects().length);
    if (toggle) {
        toggle.focus();
        return;
    }
    const main = document.querySelector(SELECTORS.MAIN);
    if (main) {
        if (!main.hasAttribute('tabindex')) {
            main.setAttribute('tabindex', '-1');
        }
        main.focus();
    }
};

/**
 * Turn focus mode on or off.
 *
 * @param {boolean} enabled
 */
const setFocusMode = (enabled) => {
    document.body.classList.toggle(BODYCLASS, enabled);
    const extracss = document.querySelector(SELECTORS.EXTRACSS);
    if (extracss) {
        extracss.media = enabled ? 'all' : 'not all';
    }
    document.querySelectorAll(SELECTORS.TOOL).forEach((tool) => tool.classList.toggle('enable', enabled));
    document.querySelectorAll(SELECTORS.TOGGLE).forEach((button) => {
        button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    });
    // Let the Learning Tools launchers react: the drawer closes and the floating button's list folds away.
    document.dispatchEvent(new CustomEvent('ltool_focus:changed', {detail: {enabled: enabled}}));
    if (enabled) {
        // Focus mode hides the navbar and the drawers, so move the keyboard focus into the page.
        const exit = document.querySelector(SELECTORS.EXIT);
        if (exit) {
            exit.focus();
        }
    } else {
        restoreFocus();
    }

    Ajax.call([{
        methodname: 'ltool_focus_save_userfocusmode',
        args: {status: enabled ? 1 : 0},
    }])[0].catch(Notification.exception);
};

/**
 * Show the tool's colours on the floating button's label while the pointer is on the button, like
 * the other tools. The drawer has its own styles, so the label there is left alone.
 *
 * @param {MouseEvent} e
 */
const hoverColours = (e) => {
    const button = e.target.closest(SELECTORS.TOGGLE);
    if (!button?.closest('.floating-button')) {
        return;
    }
    const label = button.closest(SELECTORS.TOOL)?.querySelector('p');
    if (!label || !button.dataset.hovercolor || !button.dataset.fontcolor) {
        return;
    }
    const hovered = e.type === 'mouseover';
    label.style.background = hovered ? button.dataset.hovercolor : '';
    label.style.color = hovered ? button.dataset.fontcolor : '';
};

/**
 * Set up the focus mode controls.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;

    document.addEventListener('click', (e) => {
        if (e.target.closest(SELECTORS.TOGGLE)) {
            e.preventDefault();
            setFocusMode(!isActive());
        } else if (e.target.closest(SELECTORS.EXIT)) {
            e.preventDefault();
            setFocusMode(false);
        }
    });

    // Escape ends focus mode, unless it closes a dialogue.
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isActive() && !document.querySelector(SELECTORS.OPENMODAL)) {
            setFocusMode(false);
        }
    });

    document.addEventListener('mouseover', hoverColours);
    document.addEventListener('mouseout', hoverColours);
};
