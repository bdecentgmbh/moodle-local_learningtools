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
 * Learningtools define js.
 * @category  Classes - autoloading
 * @module   local_learningtools
 * @copyright 2021, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
 define([], function() {

    /* global fabbuttonhtml */

    /**
     * Controls Learning Tools action.
     * @param {bool} loggedin login status
     */
    function learningToolsActionHandler(loggedin) {
        // Add fab button.
        if (loggedin) {
            // Before the page footer of the theme, never inside page content: a <footer> in content (for
            // example of a blockquote) must not receive the button, or editors save it with the content.
            var pagefooter = document.getElementById("page-footer");
            if (pagefooter) {
                pagefooter.insertAdjacentHTML("beforebegin", JSON.parse(fabbuttonhtml));
            } else {
                document.body.insertAdjacentHTML("beforeend", JSON.parse(fabbuttonhtml));
            }
            var listtools = document.querySelectorAll(".floating-button .list-learningtools")[0];
            var stickytools = document.querySelectorAll(".floating-button .sticky-tools-list")[0];
            var enablesticky = false;
            if (stickytools) {
                if (stickytools.childElementCount) {
                    enablesticky = true;
                }
            }

            if (listtools) {
               if (listtools.childElementCount == 0 || listtools.childElementCount == 1 && !enablesticky) {
                    var fabbutton = document.querySelectorAll(".floating-button #tool-action-button")[0];
                    if (fabbutton) {
                        fabbutton.style = "display:none";
                    }
                    document.querySelectorAll(".floating-button .list-learningtools")[0].classList.add('show');
               }
            }
        }

        // Add body class
        var body = document.querySelector('body');
        if (body) {
            if (!body.classList.contains('local-learningtools')) {
                body.classList.add('local-learningtools');
            }
        }
        var toolaction = document.getElementById("tool-action-button");
        var toollist = document.getElementById("learningtools-list");
        if (toolaction !== null && toollist !== null) {
            toolaction.addEventListener("click", function() {
                var open = !toollist.classList.contains('show');
                toollist.classList.toggle('show', open);
                toolaction.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            // Turning focus mode on folds the list away (unless it is always open: one tool, no toggle).
            document.addEventListener('ltool_focus:changed', function(e) {
                if (e.detail && e.detail.enabled && toolaction.style.display !== 'none') {
                    toollist.classList.remove('show');
                    toolaction.setAttribute('aria-expanded', 'false');
                }
            });
            // Escape closes the list and returns to the toggle. Listening on the window lets the
            // tools inside the list (e.g. the like flyout) handle Escape first and prevent this.
            window.addEventListener("keydown", function(e) {
                if (e.key !== 'Escape' || e.defaultPrevented || !toollist.classList.contains('show')
                        || toolaction.style.display === 'none' || !e.target.closest
                        || !e.target.closest('.floating-button')) {
                    return;
                }
                toollist.classList.remove('show');
                toolaction.setAttribute('aria-expanded', 'false');
                toolaction.focus();
            });
        }
        // Visible of learningtools.
        var bodyid = document.querySelector("body").id;
        if (bodyid) {
            if (bodyid == 'page-admin-setting-local_learningtools' || bodyid == 'page-admin-setting-local_learningtools_settings') {
                document.querySelectorAll("#admin-visiblecategories")[0].style.display = 'none';
                document.querySelectorAll("#admin-fabbuttonvisible select")[0].addEventListener("change", function() {
                    var val = this.value;
                    if (val == 'specificcate') {
                        document.querySelectorAll("#admin-visiblecategories")[0].style.display = 'flex';
                    } else {
                        document.querySelectorAll("#admin-visiblecategories")[0].style.display = 'none';
                    }
                });

                var select = document.querySelectorAll("#admin-fabbuttonvisible select")[0];
                var option = select.options[select.selectedIndex];
                var optionval = option.value;
                if (optionval == 'specificcate') {
                    document.querySelectorAll("#admin-visiblecategories")[0].style.display = 'flex';
                }
            }
        }
    }

    return {
        init: function(loggedin) {
            learningToolsActionHandler(loggedin);
        }
    };

});