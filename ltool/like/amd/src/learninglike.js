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
 * Like ltool: inline reaction buttons + manager user-list modal.
 *
 * @module     ltool_like/learninglike
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'core/ajax', 'core/notification', 'core/modal', 'core/fragment', 'core/str', 'local_learningtools/notify'
], function(Ajax, Notification, Modal, Fragment, Str, Notify) {

    'use strict';

    var SELECTORS = {
        root: '.ltlikeinfo',
        button: '.ltlike-btn',
        launcher: '.ltlike-launcher',
        countClickable: '.ltlike-count-clickable',
        pillMain: '.ltlike-pill-main',
        pillMore: '.ltlike-pill-more'
    };

    var OPEN_CLASS = 'ltlike-open';
    var DISMISSED_CLASS = 'ltlike-dismissed';

    /**
     * Open or close the floating-button reaction flyout.
     *
     * @param {HTMLElement} info The .ltlikeinfo element.
     * @param {Boolean} open Whether the flyout should be open.
     */
    var setFlyout = function(info, open) {
        info.classList.toggle(OPEN_CLASS, open);
        info.querySelectorAll(SELECTORS.launcher + ', ' + SELECTORS.pillMore).forEach(function(toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    };

    /**
     * Close every open reaction flyout on the page.
     */
    var closeAllFlyouts = function() {
        document.querySelectorAll(SELECTORS.root + '.' + OPEN_CLASS).forEach(function(info) {
            setFlyout(info, false);
        });
    };

    /**
     * Escape: dismiss the floating-button reaction flyouts that show (opened, hovered or focused)
     * and return the focus to their launcher.
     *
     * @param {KeyboardEvent} e The keydown event.
     */
    var dismissFlyouts = function(e) {
        var focused = null;
        document.querySelectorAll('.floating-button ' + SELECTORS.root).forEach(function(info) {
            var shown = info.classList.contains(OPEN_CLASS) || info.matches(':hover') || info.contains(document.activeElement);
            if (!shown || info.classList.contains(DISMISSED_CLASS)) {
                return;
            }
            setFlyout(info, false);
            info.classList.add(DISMISSED_CLASS);
            if (info.contains(document.activeElement) || !focused) {
                focused = info;
            }
        });
        if (focused) {
            e.preventDefault();
            // The launcher in the floating button, the pill's chevron in the drawer: whichever shows.
            var launcher = Array.from(focused.querySelectorAll(SELECTORS.launcher + ', ' + SELECTORS.pillMore))
                .find(function(toggle) {
                    return toggle.offsetParent !== null;
                });
            if (launcher) {
                launcher.focus();
            }
        }
    };

    /**
     * A dismissed flyout can show again once the pointer and the focus have left its widget.
     *
     * @param {Event} e The mouseout or focusout event.
     */
    var resetDismissed = function(e) {
        var info = e.target.closest && e.target.closest(SELECTORS.root + '.' + DISMISSED_CLASS);
        if (!info || (e.relatedTarget && info.contains(e.relatedTarget))) {
            return;
        }
        if (e.type === 'mouseout' && info.contains(document.activeElement)) {
            return;
        }
        if (e.type === 'focusout' && info.matches(':hover')) {
            return;
        }
        info.classList.remove(DISMISSED_CLASS);
    };

    /**
     * Reflect the server response: the active button and (if allowed) the counts.
     *
     * @param {HTMLElement} root The #ltlikeinfo element.
     * @param {Object} response The save_userlike response.
     */
    var applyState = function(root, response) {
        root.querySelectorAll(SELECTORS.button).forEach(function(btn) {
            var isactive = btn.getAttribute('data-reaction') === response.reaction;
            btn.classList.toggle('active', isactive);
            btn.setAttribute('aria-pressed', isactive ? 'true' : 'false');
        });
        // Mirror the chosen reaction on the floating-button launcher.
        var pill = root.querySelector(SELECTORS.pillMain);
        var launcher = root.querySelector(SELECTORS.launcher);
        if (launcher) {
            var current = response.reaction || '';
            launcher.classList.toggle('active', current !== '');
            launcher.classList.toggle('ltlike-launcher-superlike', current === 'superlike');
            var icon = launcher.querySelector('i');
            if (icon) {
                icon.className = 'fa ' + ({dislike: 'fa-thumbs-down', superlike: 'fa-star'}[current] || 'fa-thumbs-up');
            }
            // Name the reaction: "Rate this page (Super liked)".
            var hovername = launcher.getAttribute('data-hovername');
            var name = current && pill ? pill.getAttribute('data-label-' + current) : '';
            var launcherlabel = name ? hovername + ' (' + name + ')' : hovername;
            launcher.setAttribute('aria-label', launcherlabel);
            launcher.setAttribute('title', launcherlabel);
        }
        // The drawer pill: the user's reaction and the number of likes and super likes.
        if (pill) {
            var reaction = response.reaction || '';
            pill.classList.toggle('active', reaction !== '');
            pill.setAttribute('aria-pressed', reaction !== '' ? 'true' : 'false');
            var pillicon = pill.querySelector('i');
            if (pillicon) {
                var icons = {dislike: 'fa-thumbs-down', superlike: 'fa-star'};
                pillicon.className = 'fa ' + (icons[reaction] || 'fa-thumbs-up');
            }
            var label = pill.querySelector('.ltlike-pill-label');
            if (label) {
                label.textContent = pill.getAttribute('data-label-' + (reaction || 'none'));
            }
            var total = pill.querySelector('.ltlike-pill-total');
            if (total && response.cancount && response.counts) {
                var positive = (parseInt(response.counts.like, 10) || 0) + (parseInt(response.counts.superlike, 10) || 0);
                total.hidden = positive === 0;
                total.querySelector('span').textContent = positive;
            }
        }
        if (response.cancount && response.counts) {
            Object.keys(response.counts).forEach(function(type) {
                var el = root.querySelector('#ltlike-count-' + type);
                if (!el) {
                    return;
                }
                // Counts of 0 are hidden, so there is no empty list of users to open.
                el.hidden = parseInt(response.counts[type], 10) === 0;
                var num = el.querySelector('[aria-hidden="true"]');
                if (num) {
                    num.textContent = response.counts[type];
                }
                var sr = el.querySelector('.sr-only, .visually-hidden');
                if (sr) {
                    var parts = sr.textContent.trim().split(' ');
                    parts[0] = String(response.counts[type]);
                    sr.textContent = parts.join(' ');
                }
            });
        }
    };

    /**
     * Save, switch or remove the reaction.
     *
     * @param {HTMLElement} root The #ltlikeinfo element.
     * @param {Number} contextid The page context id.
     * @param {Object} params The page identity data.
     * @param {String} reaction The chosen reaction, or '' to remove.
     */
    var saveLike = function(root, contextid, params, reaction) {
        var formdata = Object.assign({}, params, {reaction: reaction});
        var buttons = root.querySelectorAll(SELECTORS.button);
        // Briefly lock the group so a second click cannot race the in-flight request.
        // core/ajax only honours done/fail (not always), so each must release the lock.
        buttons.forEach(function(b) {
            b.disabled = true;
        });
        var release = function() {
            buttons.forEach(function(b) {
                b.disabled = false;
            });
        };
        Ajax.call([{
            methodname: 'ltool_like_save_userlike',
            args: {contextid: contextid, formdata: JSON.stringify(formdata)},
            done: function(response) {
                applyState(root, response);
                Notify.show(response.message, response.notificationtype);
                release();
            },
            fail: function(ex) {
                release();
                Notification.exception(ex);
            }
        }]);
    };

    /**
     * Open the manager modal listing the users who reacted.
     *
     * @param {HTMLElement} root The #ltlikeinfo element.
     */
    var openUsersModal = function(root) {
        var contextid = parseInt(root.getAttribute('data-contextid'), 10);
        var pageurl = root.getAttribute('data-pageurl');
        Str.get_string('reactionusers', 'ltool_like').then(function(title) {
            return Modal.create({
                title: title,
                body: Fragment.loadFragment('ltool_like', 'get_like_users', contextid,
                    {contextid: contextid, pageurl: pageurl}),
                large: true,
                removeOnClose: true
            });
        }).then(function(modal) {
            modal.show();
            return modal;
        }).catch(Notification.exception);
    };

    return {
        init: function(contextid, params) {
            contextid = parseInt(contextid, 10);
            params = params || {};
            // Delegated handlers, so they work whether the buttons are server-rendered
            // (drawer) or injected into the page later by the floating button.
            document.addEventListener('click', function(e) {
                // The drawer pill: a tap likes, or removes the user's reaction.
                var pillmain = e.target.closest(SELECTORS.root + ' ' + SELECTORS.pillMain);
                if (pillmain) {
                    e.preventDefault();
                    var quick = pillmain.classList.contains('active') ? '' : pillmain.getAttribute('data-quick');
                    closeAllFlyouts();
                    saveLike(pillmain.closest(SELECTORS.root), contextid, params, quick);
                    return;
                }
                // The launcher (floating button) and the pill's chevron (drawer) open/close the reactions.
                var launcher = e.target.closest(SELECTORS.root + ' ' + SELECTORS.launcher + ', ' +
                    SELECTORS.root + ' ' + SELECTORS.pillMore);
                if (launcher) {
                    e.preventDefault();
                    var info = launcher.closest(SELECTORS.root);
                    var open = !info.classList.contains(OPEN_CLASS) || info.classList.contains(DISMISSED_CLASS);
                    info.classList.remove(DISMISSED_CLASS);
                    setFlyout(info, open);
                    return;
                }
                var btn = e.target.closest(SELECTORS.root + ' ' + SELECTORS.button);
                if (btn) {
                    // Toggle off if the active reaction is clicked again.
                    var chosen = btn.classList.contains('active') ? '' : btn.getAttribute('data-reaction');
                    var btninfo = btn.closest(SELECTORS.root);
                    // In the drawer the reactions are a picker: close it once one is chosen.
                    if (btninfo.closest('.learningtools-drawer-app')) {
                        setFlyout(btninfo, false);
                    }
                    saveLike(btninfo, contextid, params, chosen);
                    return;
                }
                var count = e.target.closest(SELECTORS.root + ' ' + SELECTORS.countClickable);
                if (count) {
                    openUsersModal(count.closest(SELECTORS.root));
                    return;
                }
                // A click anywhere outside a reaction widget closes any open flyout.
                if (!e.target.closest(SELECTORS.root)) {
                    closeAllFlyouts();
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    dismissFlyouts(e);
                    return;
                }
                if (e.key !== 'Enter' && e.key !== ' ') {
                    return;
                }
                var count = e.target.closest(SELECTORS.root + ' ' + SELECTORS.countClickable);
                if (count) {
                    e.preventDefault();
                    openUsersModal(count.closest(SELECTORS.root));
                }
            });
            document.addEventListener('mouseout', resetDismissed);
            document.addEventListener('focusout', resetDismissed);
        }
    };
});
