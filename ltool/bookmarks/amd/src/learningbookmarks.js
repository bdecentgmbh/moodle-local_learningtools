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
 * Bookmarks ltool define js.
 * @module   ltool_bookmarks
 * @category  Classes - autoloading
 * @copyright 2021, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/str', 'core/ajax', 'core/notification', 'jquery', 'local_learningtools/notify'],
    function(String, Ajax, notification, $, Notify) {

    /* global pagebookmarks */

    /**
     * Controls bookmarks tool action.
     * @param {int} contextid
     * @param {object} params
     */
    function learningToolBookmarksAction(contextid, params) {

        setMarked(!!pagebookmarks);

        var bookmarksform = document.getElementById('ltbookmarks-action');
        if (bookmarksform) {
            bookmarksform.addEventListener("click", function(e) {
                e.preventDefault();
                submitFormdata(contextid, params);
            });
            // Hover color of the floating button's label (the drawer has its own styles).
            var bookmarkshovercolor = bookmarksform.getAttribute("data-hovercolor");
            var bookmarksfontcolor = bookmarksform.getAttribute("data-fontcolor");
            var bookmarkslabel = document.querySelector('#ltbookmarksinfo p');
            if (bookmarkshovercolor && bookmarksfontcolor && bookmarkslabel && bookmarksform.closest('.floating-button')) {
                bookmarksform.addEventListener("mouseover", function() {
                    bookmarkslabel.style.background = bookmarkshovercolor;
                    bookmarkslabel.style.color = bookmarksfontcolor;
                });
                bookmarksform.addEventListener("mouseout", function() {
                    bookmarkslabel.style.background = '';
                    bookmarkslabel.style.color = '';
                });
            }

        }

        // Content designer bookmarks.
        $(document).on('click', '.content-designer-learningtool-bookmark', function(e) {
            e.preventDefault();
            var button = $(this);
            var itemType = button.data('itemtype');
            var itemId = button.data('itemid');
            var userid = button.data('userid');
            var sesskey = button.data('sesskey');
            var course = button.data('courseid');
            var coursemodule = button.data('coursemodule');
            var contextlevel = button.data('contextlevel');
            var pagetype = button.data('pagetype');
            var pageurl = button.data('pageurl');
            // Prepare the parameters for the bookmark.
            var contextId = M.cfg.contextid;
            var params = {
                pagetitle: document.title,
                pageurl: pageurl,
                pageid: 0,
                itemtype: itemType,
                itemid: itemId,
                user: userid,
                sesskey: sesskey,
                course: course,
                coursemodule: coursemodule,
                contextlevel: contextlevel,
                pagetype: pagetype,
            };
            submitFormdata(contextId, params, button);
        });

        var bookmarkssorttype = document.getElementById("bookmarkssorttype");

        if (bookmarkssorttype) {
            bookmarkssorttype.addEventListener("click", function() {
                var sorttype = this.getAttribute("data-type");
                bookmarksSortActionPage(sorttype);
            });
        }
    }

    /**
     * Show whether the page is bookmarked, on the icon and to screen readers.
     * @param {bool} marked whether the page is bookmarked
     */
    function setMarked(marked) {
        var bookmarkmarked = document.getElementById('bookmarks-marked');
        if (bookmarkmarked) {
            bookmarkmarked.classList.toggle('marked', marked);
        }
        var bookmarkbutton = document.getElementById('ltbookmarks-action');
        if (bookmarkbutton) {
            bookmarkbutton.setAttribute('aria-pressed', marked ? 'true' : 'false');
        }
    }

    /**
     * Sort the bookmarks list.
     * @param {string} sorttype type of sort
     * @return {void}
     */
    function bookmarksSortActionPage(sorttype) {

        var pageurl = window.location.href;
        var para = '';
        pageurl = removeURLParameter(pageurl, 'sorttype');

        if (sorttype == 'asc') {
            sorttype = 'desc';
        } else if (sorttype == 'desc') {
            sorttype = 'asc';
        }

        if (pageurl.indexOf('?') > -1) {
            para = '&';
        } else {
            para = '?';
        }

        pageurl = pageurl + para + 'sorttype=' + sorttype;
        window.open(pageurl, '_self');
    }


    /**
     * Clean the url parameters.
     * @param {string} url page url.
     * @param {string} parameter url parameter.
     * @return {url} sort url
     */
    function removeURLParameter(url, parameter) {
        // Prefer to use l.search if you have a location/link object.
        var urlparts = url.split('?');
        if (urlparts.length >= 2) {

            var prefix = encodeURIComponent(parameter) + '=';
            var pars = urlparts[1].split(/[&;]/g);

            // Reverse iteration as may be destructive.
            for (var i = pars.length; i-- > 0;) {
                // Idiom for string.startsWith.
                if (pars[i].lastIndexOf(prefix, 0) !== -1) {
                    pars.splice(i, 1);
                }
            }
            url = urlparts[0] + (pars.length > 0 ? '?' + pars.join('&') : "");
            return url;
        } else {
            return url;
        }
    }

    /**
     * Bookmarks submit the form data.
     * @param {int} contextid context id.
     * @param {object} formData form instance data.
     * @param {jQuery|null} button the Content Designer bookmark button, if it was used.
     * @return {void} ajax response
     */
    function submitFormdata(contextid, formData, button = null) {

        if (formData.pagetitle == "") {
            formData.pagetitle = document.querySelector('title').innerHTML;
        }
        var Formdata = JSON.stringify(formData);
        Ajax.call([{
            methodname: 'ltool_bookmarks_save_userbookmarks',
            args: {contextid: contextid, formdata: Formdata},
            done: function(response) {

                Notify.show(response.bookmarksmsg, response.notificationtype);

                if (response.bookmarksstatus) {
                    if (button) {
                        require(['mod_contentdesigner/elements'], function(Elements) {
                            var chapterId = formData.itemid;
                            if (chapterId) {
                                Elements.removeWarning();
                                Elements.refreshContent();
                            }
                        });
                    } else {
                        setMarked(true);
                    }
                } else {
                    if (button) {
                        require(['mod_contentdesigner/elements'], function(Elements) {
                            var chapterId = formData.itemid;
                            if (chapterId) {
                                Elements.removeWarning();
                                Elements.refreshContent();
                            }
                        });
                    } else {
                        setMarked(false);
                    }
                }
            },fail: function(error) {
                notification.exception(error);
            }
        }]);
    }

    return {
        init: function(contextid, params) {
            learningToolBookmarksAction(contextid, params);
        }
    };
});
