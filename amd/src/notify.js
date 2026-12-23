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
 * Short confirmations of the Learning Tools ("Bookmark added", "Note saved") as toasts.
 *
 * Toasts are announced to screen readers and leave the page's other notifications alone.
 * The "Notification display time" setting (window.ltools.disappertimenotify, in milliseconds)
 * is how long a toast stays; 0 keeps it until the user closes it.
 *
 * @module     local_learningtools/notify
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {add as addToast} from 'core/toast';

/** Toast types by the notification types the Learning Tools web services return. */
const TYPES = {
    success: 'success',
    info: 'info',
    warning: 'warning',
    error: 'danger',
    danger: 'danger',
};

/** How long a toast stays when the setting is not available, as core does. */
const DEFAULTDELAY = 4000;

/**
 * Show a short confirmation.
 *
 * @param {String|Promise<String>} message The message.
 * @param {String} [type=success] success, info, warning or error.
 * @returns {Promise}
 */
export const show = (message, type = 'success') => {
    const setting = window.ltools ? parseInt(window.ltools.disappertimenotify, 10) : NaN;
    const delay = isNaN(setting) ? DEFAULTDELAY : setting;
    return addToast(message, {
        type: TYPES[type] || 'info',
        autohide: delay > 0,
        delay: delay > 0 ? delay : DEFAULTDELAY,
        closeButton: delay <= 0,
    });
};
