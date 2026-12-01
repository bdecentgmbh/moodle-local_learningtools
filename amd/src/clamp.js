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
 * Long texts (notes) cut after a number of lines, with a "Show more" / "Show less" button.
 *
 * Elements with the class lt-clamp and data-lines="n" (n > 0) are limited to n lines by CSS. The button
 * is only added where the text is actually longer. Elements are measured again when they resize or become
 * visible (older days of notes, a drawer opening), so init() can run on every render.
 *
 * @module     local_learningtools/clamp
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

const SELECTOR = '.lt-clamp[data-lines]:not([data-lines="0"]):not([data-lines=""])';
const OPEN = 'lt-clamp-open';
const CUT = 'lt-clamp-cut';

let strings = null;
let counter = 0;

/**
 * The button texts, loaded once.
 *
 * @returns {Promise<string[]>} [show more, show less]
 */
const getButtonStrings = () => {
    if (!strings) {
        strings = getStrings([
            {key: 'showmore', component: 'local_learningtools'},
            {key: 'showless', component: 'local_learningtools'},
        ]);
    }
    return strings;
};

/**
 * Show the button only when the text is cut (or open).
 *
 * @param {HTMLElement} element The text element.
 * @param {HTMLButtonElement} button Its toggle button.
 */
const update = (element, button) => {
    if (element.classList.contains(OPEN)) {
        button.hidden = false;
        return;
    }
    const cut = element.scrollHeight > element.clientHeight + 2;
    element.classList.toggle(CUT, cut);
    button.hidden = !cut;
};

/**
 * Set up one element: its button, and measuring when it resizes.
 *
 * @param {HTMLElement} element The text element.
 * @param {string[]} texts [show more, show less]
 */
const setup = (element, texts) => {
    element.dataset.clampReady = '1';
    if (!element.id) {
        counter++;
        element.id = 'lt-clamp-' + Date.now().toString(36) + '-' + counter;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-link btn-sm lt-clamp-toggle';
    button.setAttribute('aria-controls', element.id);
    button.setAttribute('aria-expanded', 'false');
    button.textContent = texts[0];
    button.hidden = true;
    button.addEventListener('click', () => {
        const open = !element.classList.contains(OPEN);
        element.classList.toggle(OPEN, open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.textContent = open ? texts[1] : texts[0];
        update(element, button);
    });
    element.after(button);

    if (window.ResizeObserver) {
        new ResizeObserver(() => update(element, button)).observe(element);
    }
    update(element, button);
};

/**
 * Set up every limited text on the page that is not set up yet.
 */
export const init = () => {
    const elements = Array.from(document.querySelectorAll(SELECTOR)).filter((element) => !element.dataset.clampReady);
    if (!elements.length) {
        return;
    }
    getButtonStrings().then((texts) => {
        elements.forEach((element) => {
            if (!element.dataset.clampReady) {
                setup(element, texts);
            }
        });
        return texts;
    }).catch(() => {
        // Without the strings the texts stay cut by CSS only; open them all rather than hide content.
        elements.forEach((element) => element.classList.add(OPEN));
    });
};

/**
 * Measure a limited text again after its content changed (its size may not change when it is cut).
 *
 * @param {HTMLElement} element The text element.
 */
export const refresh = (element) => {
    const button = element.nextElementSibling;
    if (button && button.classList.contains('lt-clamp-toggle')) {
        update(element, button);
    }
};
