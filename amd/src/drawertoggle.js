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
 * Learning Tools drawer launcher: wires the navbar toggle to the core drawer, shows a
 * backdrop while open, and lazy-loads the Notes editor when the drawer is first opened.
 *
 * @module     local_learningtools/drawertoggle
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'jquery',
    'core/drawer',
    'core/drawer_events',
    'core/pubsub',
    'core/fragment',
    'core/templates',
    'core/modal_backdrop',
    'core/ajax',
    'core/notification',
    'core/str',
    'local_learningtools/notify'
], function($, Drawer, DrawerEvents, PubSub, Fragment, Templates, ModalBackdrop, Ajax, Notification, Str, Notify) {

    'use strict';

    var SELECTORS = {
        drawer: '#learningtools-drawer',
        toggle: '#learningtools-drawer-toggle',
        notesRegion: '[data-region="lt-drawer-notes"]',
        timeline: '[data-region="lt-drawer-timeline"]',
        noteCount: '[data-region="lt-drawer-notecount"]',
        notesList: '.list-context-existnotes',
        note: '.lt-note',
        composeButton: '[data-action="lt-drawer-compose"]',
        cancelButton: '[data-action="lt-drawer-cancel-note"]',
        closeButton: '[data-action="closedrawer"]',
        saveButton: '[data-action="lt-drawer-save-note"]',
        focusable: 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), '
            + 'textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])',
        noteForm: '.ltoolusernotes form',
        noteBadge: '.ltnoteinfo span'
    };

    // The note editor is loaded on the first drawer open only.
    var notesLoaded = false;
    var backdropPromise = null;
    // Auto-save state.
    var autosave = false;
    var lastSavedContent = '';

    /**
     * Get the TinyMCE editor instance for the drawer note editor, if available.
     *
     * @return {Object|null} The editor or null.
     */
    var getNoteEditor = function() {
        var textarea = document.querySelector(SELECTORS.noteForm + ' textarea[name="ltnoteeditor"]');
        var tiny = window.tinymce || window.tinyMCE;
        if (textarea && tiny && tiny.get) {
            return tiny.get(textarea.id);
        }
        return null;
    };

    /**
     * Whether some editor HTML is effectively empty (no text once tags are stripped).
     *
     * @param {String} html The editor HTML.
     * @return {Boolean} True when empty.
     */
    var isEmptyContent = function(html) {
        return html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() === '';
    };

    /**
     * Auto-save the current note (on editor blur or drawer close) when enabled.
     *
     * @param {Number} contextid The page context id.
     */
    var autoSaveNote = function(contextid) {
        if (!autosave) {
            return;
        }
        // Make sure TinyMCE has flushed its content into the textarea before we read it.
        var editor = getNoteEditor();
        if (editor) {
            editor.save();
        }
        var textarea = document.querySelector(SELECTORS.noteForm + ' textarea[name="ltnoteeditor"]');
        var content = textarea ? textarea.value : '';
        if (isEmptyContent(content) || content === lastSavedContent) {
            return;
        }
        lastSavedContent = content;
        saveNote(contextid);
    };

    /**
     * Close the drawer and return the keyboard focus to the navbar toggle.
     *
     * Used by the close button, the backdrop and Escape (the toggle itself is handled by core/drawer).
     *
     * @param {jQuery} root The drawer root element.
     * @param {Boolean} [returnfocus=true] Whether to move the keyboard focus back to the toggle.
     */
    var closeDrawer = function(root, returnfocus) {
        if (!root.length || !Drawer.isVisible(root)) {
            return;
        }
        Drawer.hide(root);
        var toggle = document.querySelector(SELECTORS.toggle);
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
            if (returnfocus !== false) {
                toggle.focus();
            }
        }
    };

    /**
     * The elements of the drawer the keyboard can reach.
     *
     * @param {HTMLElement} root The drawer root element.
     * @return {HTMLElement[]} The elements, in document order.
     */
    var getFocusable = function(root) {
        return Array.prototype.filter.call(root.querySelectorAll(SELECTORS.focusable), function(el) {
            return el.getClientRects().length > 0 && window.getComputedStyle(el).visibility !== 'hidden';
        });
    };

    /**
     * Keyboard handling of the open drawer: Escape closes it and Tab stays inside it, as it is a modal dialogue.
     *
     * @param {jQuery} root The drawer root element.
     * @param {KeyboardEvent} e The keydown event.
     */
    var handleKeydown = function(root, e) {
        if (!Drawer.isVisible(root)) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            closeDrawer(root);
            return;
        }
        if (e.key !== 'Tab') {
            return;
        }
        var focusable = getFocusable(root[0]);
        if (!focusable.length) {
            e.preventDefault();
            return;
        }
        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        var active = document.activeElement;
        if (e.shiftKey && (active === first || active === root[0])) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && active === last) {
            e.preventDefault();
            first.focus();
        }
    };

    /**
     * Lazily create the backdrop shown behind the drawer; clicking it closes the drawer.
     *
     * @param {jQuery} root The drawer root element.
     * @return {Promise} Resolves with the ModalBackdrop.
     */
    var getBackdrop = function(root) {
        if (!backdropPromise) {
            backdropPromise = Templates.render('core/modal_backdrop', {}).then(function(html) {
                var backdrop = new ModalBackdrop(html);
                var zindex = window.getComputedStyle(root[0]).zIndex;
                if (zindex) {
                    backdrop.setZIndex(zindex - 1);
                }
                backdrop.getAttachmentPoint().get(0).addEventListener('click', function(e) {
                    e.preventDefault();
                    closeDrawer(root);
                });
                return backdrop;
            });
        }
        return backdropPromise;
    };

    /**
     * Lazy-load the Notes editor + recent notes into the drawer.
     *
     * Reuses the same fragment the note modal uses, so no note logic is duplicated.
     *
     * @param {Number} contextid The page context id.
     */
    var loadNotes = function(contextid) {
        if (notesLoaded) {
            return;
        }
        notesLoaded = true;
        var region = document.querySelector(SELECTORS.notesRegion);
        if (!region) {
            return;
        }
        var params = window.ltool_note_config || {};
        params.contextid = contextid;
        // A compact editor: it opens above the notes when the user starts writing.
        params.rows = 4;
        Fragment.loadFragment('ltool_note', 'get_note_form', contextid, params)
            .done(function(html, js) {
                Templates.replaceNodeContents(region, html, js);
                showTimeline(region);
                lastSavedContent = '';
                attachAutosave(contextid);
            })
            .fail(Notification.exception);
    };

    /**
     * Attach the blur listeners that auto-save the note when the option is enabled.
     *
     * @param {Number} contextid The page context id.
     */
    var attachAutosave = function(contextid) {
        if (!autosave) {
            return;
        }
        var textarea = document.querySelector(SELECTORS.noteForm + ' textarea[name="ltnoteeditor"]');
        if (!textarea) {
            return;
        }
        // Plain textarea fallback (non-TinyMCE editors).
        textarea.addEventListener('blur', function() {
            autoSaveNote(contextid);
        });
        // Hook the TinyMCE editor's blur once it has initialised.
        var tries = 0;
        var poll = setInterval(function() {
            tries++;
            var editor = getNoteEditor();
            if (editor) {
                editor.on('blur', function() {
                    autoSaveNote(contextid);
                });
                clearInterval(poll);
            } else if (tries > 30) {
                clearInterval(poll);
            }
        }, 300);
    };

    /**
     * Move the notes list of the fragment below the compose box and show how many notes there are.
     *
     * The fragment returns the editor and the notes list together (it is shared with the notes dialog);
     * in the drawer the editor opens on demand above the notes.
     *
     * @param {HTMLElement} region The region the fragment was loaded into.
     */
    var showTimeline = function(region) {
        var timeline = document.querySelector(SELECTORS.timeline);
        var count = document.querySelector(SELECTORS.noteCount);
        if (!timeline) {
            return;
        }
        var list = region.querySelector(SELECTORS.notesList);
        timeline.innerHTML = '';
        if (list) {
            timeline.appendChild(list);
        }
        if (count) {
            var notes = timeline.querySelectorAll(SELECTORS.note).length;
            count.textContent = notes ? '· ' + notes : '';
        }
    };

    /**
     * Open or close the compose box.
     *
     * @param {HTMLElement} drawerContent The drawer content element.
     * @param {Boolean} open Whether to open it.
     */
    var setComposing = function(drawerContent, open) {
        drawerContent.classList.toggle('lt-composing', open);
        var editor = getNoteEditor();
        if (open) {
            if (editor) {
                editor.focus();
            } else {
                var textarea = document.querySelector(SELECTORS.noteForm + ' textarea[name="ltnoteeditor"]');
                if (textarea) {
                    textarea.focus();
                }
            }
            return;
        }
        if (editor) {
            editor.setContent('');
        }
        var compose = drawerContent.querySelector(SELECTORS.composeButton);
        if (compose) {
            compose.focus();
        }
    };

    /**
     * Save the note currently in the drawer editor.
     *
     * @param {Number} contextid The page context id.
     */
    var saveNote = function(contextid) {
        var form = document.querySelector(SELECTORS.noteForm);
        if (!form) {
            return;
        }
        var formdata = new URLSearchParams(new FormData(form)).toString();
        Ajax.call([{
            methodname: 'ltool_note_save_usernote',
            args: {contextid: contextid, formdata: formdata},
            done: function(response) {
                var badge = document.querySelector(SELECTORS.noteBadge);
                if (badge && response) {
                    badge.classList.add('ticked');
                    badge.innerHTML = response;
                }
                var countDescription = document.getElementById('ltnote-countdesc');
                if (countDescription && response) {
                    Str.get_string('pagenotescount', 'ltool_note', response).then(function(text) {
                        countDescription.textContent = text;
                        return text;
                    }).catch(Notification.exception);
                }
                Notify.show(Str.get_string('successnotemessage', 'local_learningtools'), 'success');
                // Close the compose box and reload the notes so the freshly saved note appears.
                var drawerContent = document.querySelector(SELECTORS.drawer);
                if (drawerContent) {
                    drawerContent.classList.remove('lt-composing');
                }
                notesLoaded = false;
                loadNotes(contextid);
            },
            fail: Notification.exception
        }]);
    };

    /**
     * Initialise the drawer behaviour.
     */
    /**
     * Always visible tools: on screens from 576px on they show in the navbar, next to the Learning Tools icon,
     * while the drawer is closed; on phones, and while the drawer is open (it covers the navbar), they are in
     * the drawer. Each tool is moved, not copied, so it exists once on the page.
     *
     * @param {HTMLElement} drawerContent The drawer content element.
     * @param {jQuery} root The drawer root element.
     */
    var placeAlwaysVisibleTools = function(drawerContent, root) {
        var slot = document.querySelector('[data-region="learningtools-navbar-alwaysvisible"]');
        var wrappers = drawerContent.querySelectorAll('.lt-drawer-tool[data-navbar="1"]');
        if (!slot || !wrappers.length || !window.matchMedia) {
            return;
        }
        var wide = window.matchMedia('(min-width: 576px)');
        wrappers.forEach(function(wrapper, index) {
            if (!wrapper.id) {
                wrapper.id = 'lt-drawer-tool-' + index;
            }
        });
        var place = function() {
            wrappers.forEach(function(wrapper) {
                var tool = wrapper.querySelector(':scope > div') || slot.querySelector('[data-home="' + wrapper.id + '"]');
                if (!tool) {
                    return;
                }
                tool.setAttribute('data-home', wrapper.id);
                var innavbar = wide.matches && !(root.length && Drawer.isVisible(root));
                if (innavbar) {
                    if (tool.parentNode === wrapper) {
                        // The holder carries the tool's colours (set on the drawer wrapper) into the navbar.
                        var holder = document.createElement('div');
                        holder.className = 'lt-navbar-tool';
                        holder.setAttribute('style', wrapper.getAttribute('style') || '');
                        holder.appendChild(tool);
                        slot.appendChild(holder);
                        // Icon only in the navbar: the name shows as a tooltip.
                        var button = tool.querySelector(':scope > button');
                        if (button && !button.title) {
                            button.title = button.getAttribute('aria-label') || '';
                            button.setAttribute('data-lt-navbartitle', '1');
                        }
                    }
                } else if (tool.parentNode !== wrapper) {
                    var oldholder = tool.parentNode;
                    wrapper.appendChild(tool);
                    var titled = tool.querySelector(':scope > button[data-lt-navbartitle]');
                    if (titled && !drawerContent.classList.contains('lt-labels-icon')) {
                        titled.removeAttribute('title');
                        titled.removeAttribute('data-lt-navbartitle');
                    }
                    if (oldholder && oldholder.classList.contains('lt-navbar-tool')) {
                        oldholder.remove();
                    }
                }
            });
        };
        place();
        if (wide.addEventListener) {
            wide.addEventListener('change', place);
        }
        PubSub.subscribe(DrawerEvents.DRAWER_SHOWN, place);
        PubSub.subscribe(DrawerEvents.DRAWER_HIDDEN, place);
    };

    var init = function() {
        var drawerContent = document.querySelector(SELECTORS.drawer);
        if (!drawerContent) {
            return;
        }
        var contextid = drawerContent.getAttribute('data-contextid');
        // Icon-only labels: every tool button gets a tooltip with its name.
        if (drawerContent.classList.contains('lt-labels-icon')) {
            drawerContent.querySelectorAll('.lt-drawer-tools button').forEach(function(button) {
                if (!button.title) {
                    button.title = button.getAttribute('aria-label') || button.textContent.trim();
                }
            });
        }
        autosave = drawerContent.getAttribute('data-autosave') === '1';
        var root = Drawer.getDrawerRoot($(drawerContent));
        placeAlwaysVisibleTools(drawerContent, root);
        var toggle = $(SELECTORS.toggle);
        if (root.length && toggle.length) {
            // Set here, not in the template: the drawer panel is rendered separately from the navbar icon.
            if (root[0].id) {
                toggle.attr('aria-controls', root[0].id);
            }
            Drawer.registerToggles(root, toggle);
            // Load the notes the first time the launcher is clicked.
            toggle.on('click', function() {
                loadNotes(contextid);
            });
        }
        $(drawerContent).on('click', SELECTORS.closeButton, function(e) {
            e.preventDefault();
            closeDrawer(root);
        });
        // Turning focus mode on closes the drawer (focus mode moves the keyboard focus to its exit button).
        document.addEventListener('ltool_focus:changed', function(e) {
            if (e.detail && e.detail.enabled) {
                closeDrawer(root, false);
            }
        });
        if (root.length) {
            root[0].addEventListener('keydown', function(e) {
                handleKeydown(root, e);
            });
        }
        $(drawerContent).on('click', SELECTORS.saveButton, function(e) {
            e.preventDefault();
            saveNote(contextid);
        });
        $(drawerContent).on('click', SELECTORS.composeButton, function(e) {
            e.preventDefault();
            loadNotes(contextid);
            setComposing(drawerContent, true);
        });
        $(drawerContent).on('click', SELECTORS.cancelButton, function(e) {
            e.preventDefault();
            setComposing(drawerContent, false);
        });

        // Show/hide the backdrop in step with the drawer (like the messaging drawer).
        PubSub.subscribe(DrawerEvents.DRAWER_SHOWN, function(shown) {
            if (root.length && shown[0] === root[0]) {
                getBackdrop(root).then(function(backdrop) {
                    backdrop.show();
                    return backdrop;
                }).catch(Notification.exception);
            }
        });
        PubSub.subscribe(DrawerEvents.DRAWER_HIDDEN, function(hidden) {
            if (root.length && hidden[0] === root[0]) {
                // Persist any unsaved note when the drawer is closed.
                autoSaveNote(contextid);
                getBackdrop(root).then(function(backdrop) {
                    backdrop.hide();
                    return backdrop;
                }).catch(Notification.exception);
            }
        });
    };

    return {
        init: init
    };
});
