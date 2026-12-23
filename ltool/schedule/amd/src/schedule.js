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
 * Schedule ltool define js.
 * @module   ltool_schedule
 * @copyright 2021, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

 define(['jquery', 'core/ajax', 'core/fragment', 'core/modal_save_cancel', 'core/str', 'core/modal_events',
    'core/notification', 'local_learningtools/notify'],
 function($, Ajax, Fragment, ModalSaveCancel, String, ModalEvents, Notification, Notify) {

    /**
     * Controls Schedule tool action.
     * @param {object} params
     */
    var LearningToolSchedule = function(params) {
        var self = this;
        var scheduleInfo = document.querySelector(".ltoolschedule-info #ltoolschedule-action");
        if (scheduleInfo) {
            // Hover color of the floating button's label (the drawer has its own styles).
            var schedulehovercolor = scheduleInfo.getAttribute("data-hovercolor");
            var schedulefontcolor = scheduleInfo.getAttribute("data-fontcolor");
            var schedulelabel = document.querySelector('#ltoolschedule-info p');
            if (schedulehovercolor && schedulefontcolor && schedulelabel && scheduleInfo.closest('.floating-button')) {
                scheduleInfo.addEventListener("mouseover", function() {
                    schedulelabel.style.background = schedulehovercolor;
                    schedulelabel.style.color = schedulefontcolor;
                });
                scheduleInfo.addEventListener("mouseout", function() {
                    schedulelabel.style.background = '';
                    schedulelabel.style.color = '';
                });
            }
            scheduleInfo.addEventListener('click', function() {
                self.displaySchedulebox(params);
            });
        }

    };

    LearningToolSchedule.prototype.displaySchedulebox = function(params) {
        var self = this;
        var strschedule = String.get_strings([
            {key: 'schedule', component: 'local_learningtools'},
            {key: 'addtocalendar', component: 'ltool_schedule'}
        ]);
        $.when(strschedule).done(function(strings) {
            ModalSaveCancel.create({
                title: strings[0],
                body: self.getScheduleAction(params),
                buttons: {save: strings[1]},
                large: true
            }).then(function(modal) {
                modal.getRoot().on(ModalEvents.save, e => {
                    // Trigger a form submission, so that any mform elements can do final tricks before the form submission
                    // is processed.
                    // The actual submit event is captured in the next handler.
                    e.preventDefault();
                    $(e.target).find("button[data-action=save]").attr("disabled", true);
                    modal.getRoot().find('form').submit();
                });

                modal.getRoot().on('submit', 'form', e => {
                    e.preventDefault();
                    var schedulenameinfo = document.querySelectorAll("#ltoolschedule-editorbox input[name='schedulename']")[0];
                    if (schedulenameinfo.value) {
                        // The confirmation is shown only once the event was created.
                        self.submitFormData(params.contextid).then(function(result) {
                            if (result.success) {
                                Notify.show(result.message, 'success');
                            }
                            return result;
                        }).catch(Notification.exception);
                    }
                    modal.hide();
                });

                modal.getRoot().on(ModalEvents.hidden, function() {
                    modal.destroy();
                });
                modal.show();
                return modal;
            }).catch(Notification.exception);
        });

    };

    LearningToolSchedule.prototype.submitFormData = function(contextid) {
        var modalform = document.querySelectorAll('#ltoolschedule-editorbox form')[0];
        var formData = new URLSearchParams(new FormData(modalform)).toString();
        return Ajax.call([{
            methodname: 'ltool_schedule_create_event',
            args: {contextid: contextid, formdata: formData},
        }])[0];
    };

    LearningToolSchedule.prototype.getScheduleAction = function(params) {
        return Fragment.loadFragment('ltool_schedule', 'get_schedule_form', params.contextid, params);
    };

    return {
        init: function(params) {
            return new LearningToolSchedule(params);
        }
    };
 });