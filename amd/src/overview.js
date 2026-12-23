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
 * Overview pages (My notes, My bookmarks): apply a filter menu as soon as it changes.
 *
 * Without JavaScript the toolbar is submitted with its Apply button.
 *
 * @module     local_learningtools/overview
 * @copyright  bdecent GmbH 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Submit the toolbar form when one of its menus changes.
 *
 * @param {string} formid id of the toolbar form
 */
export const init = (formid) => {
    const form = document.getElementById(formid);
    if (!form) {
        return;
    }
    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => form.submit());
    });
    // The menus apply themselves and the search submits on Enter or with its button.
    const apply = form.querySelector('[data-region="ltool-overview-apply"]');
    if (apply) {
        apply.classList.add('d-none');
    }
};
