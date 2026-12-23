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
 * Go to the url of the chosen option of a filter/sort select (replaces inline onchange handlers).
 *
 * Usage: <select data-action="local_learningtools-select-navigate"> with option values that are urls.
 *
 * @module     local_learningtools/selectnavigate
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTOR = 'select[data-action="local_learningtools-select-navigate"]';

let registered = false;

/**
 * Listen for changes of the navigation selects on the page (once per page).
 */
export const init = () => {
    if (registered) {
        return;
    }
    registered = true;
    document.addEventListener('change', (e) => {
        const select = e.target.closest(SELECTOR);
        if (select && select.value) {
            window.location.href = select.value;
        }
    });
};
