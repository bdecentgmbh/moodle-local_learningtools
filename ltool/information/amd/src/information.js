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
 * Information ltool: show the course summary and images in a modal.
 *
 * The button may be rendered after start-up (floating button, drawer or single navbar slot),
 * so clicks are handled by delegation on the document.
 *
 * @module     ltool_information/information
 * @copyright  2021, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalCancel from 'core/modal_cancel';
import Fragment from 'core/fragment';
import Notification from 'core/notification';

const SELECTOR = '.ltoolinformation-info #ltoolinformation-action';

let initialised = false;

/**
 * Show the course information modal.
 *
 * @param {object} params
 */
const showModal = (params) => {
    ModalCancel.create({
        title: params.coursename,
        body: Fragment.loadFragment('ltool_information', 'get_courseinformation', params.contextid, {course: params.course}),
        large: true,
        show: true,
        removeOnClose: true,
    }).catch(Notification.exception);
};

/**
 * Initialise the tool.
 *
 * @param {object} params course, contextid, coursename
 */
export const init = (params) => {
    if (initialised) {
        return;
    }
    initialised = true;

    document.addEventListener('click', (e) => {
        if (e.target.closest(SELECTOR)) {
            e.preventDefault();
            showModal(params);
        }
    });

    // Hover colour of the floating button label.
    document.addEventListener('mouseover', (e) => {
        const button = e.target.closest(SELECTOR);
        if (!button) {
            return;
        }
        const hovercolor = button.getAttribute('data-hovercolor');
        const fontcolor = button.getAttribute('data-fontcolor');
        const label = button.parentElement.querySelector('p');
        if (hovercolor && fontcolor && label) {
            label.style.background = hovercolor;
            label.style.color = fontcolor;
        }
    });
};
