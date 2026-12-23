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
 * Edit a note in a dialog (GitHub #15): the Edit item of every note actions menu opens the note in a modal
 * form, and the saved note replaces the text in place. The item's link to the edit page stays the fallback.
 *
 * @module     ltool_note/editnote
 * @copyright  bdecent GmbH 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalForm from 'core_form/modalform';
import {getString} from 'core/str';
import {add as addToast} from 'core/toast';
import {refresh as refreshClamp} from 'local_learningtools/clamp';

const SELECTORS = {
    edit: '[data-action="ltool-note-edit"]',
    note: '.lt-note, .ltool-overview-item, .note-card',
    text: '.desc-block, .ltool-overview-item-content, .note-content',
};

let initialised = false;

/**
 * Open the edit dialog of a note.
 *
 * @param {HTMLAnchorElement} link The Edit item (a link to the edit page).
 */
const openDialog = (link) => {
    const params = new URL(link.href, window.location.href).searchParams;
    const args = {
        id: parseInt(params.get('edit'), 10),
        courseid: parseInt(params.get('courseid') || '0', 10),
        userid: parseInt(params.get('userid') || '0', 10),
        teacher: parseInt(params.get('teacher') || '0', 10),
    };
    const item = link.closest(SELECTORS.note);
    const modal = new ModalForm({
        formClass: 'ltool_note\\form\\edit_note',
        args: args,
        modalConfig: {title: getString('editnote', 'local_learningtools')},
        saveButtonText: getString('savechanges'),
        returnFocus: link.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"], [data-toggle="dropdown"]') || link,
    });
    modal.addEventListener(modal.events.FORM_SUBMITTED, (e) => {
        const text = item ? item.querySelector(SELECTORS.text) : null;
        if (text && typeof e.detail.note === 'string') {
            text.innerHTML = e.detail.note;
            refreshClamp(text);
        }
        if (e.detail.changed) {
            addToast(getString('successeditnote', 'local_learningtools'));
        }
    });
    modal.show();
};

/**
 * Handle the Edit items of all note menus on the page, including menus loaded later (drawer, Take notes dialog).
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;
    document.addEventListener('click', (e) => {
        const link = e.target.closest(SELECTORS.edit);
        if (!link) {
            return;
        }
        e.preventDefault();
        openDialog(link);
    });
};
