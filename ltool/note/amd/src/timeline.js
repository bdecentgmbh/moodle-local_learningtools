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
 * Notes timeline: shows the older days of notes behind the "Show older notes" button.
 *
 * Used by the drawer and the "Take notes" dialog, which load the timeline with a fragment, so the
 * click is delegated from the document and init() may run several times.
 *
 * @module     ltool_note/timeline
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    SHOWOLDER: '[data-action="lt-notes-showolder"]',
    TIMELINE: '[data-region="lt-notes-timeline"]',
    OLDER: '[data-region="lt-notes-older"]',
};

let initialised = false;

/**
 * Set up the "Show older notes" buttons.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;

    document.addEventListener('click', (e) => {
        const button = e.target.closest(SELECTORS.SHOWOLDER);
        if (!button) {
            return;
        }
        e.preventDefault();
        const timeline = button.closest(SELECTORS.TIMELINE);
        const older = timeline ? timeline.querySelectorAll(SELECTORS.OLDER) : [];
        older.forEach((day) => {
            day.hidden = false;
        });
        button.remove();
        // Keep the keyboard focus in the list: on the first day that was hidden.
        const first = older[0]?.querySelector('.lt-notes-daylabel');
        if (first) {
            first.tabIndex = -1;
            first.focus();
        }
    });
};
