<?php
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
 * List of the user notes.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__FILE__) . '/../../../../config.php');
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once(dirname(__FILE__) . '/lib.php');

use local_learningtools\overview;

require_login();
ltool_note_require_note_status();

$courseid = optional_param('courseid', 0, PARAM_INT);
$childid = optional_param('userid', 0, PARAM_INT);
$teacher = optional_param('teacher', 0, PARAM_BOOL);
$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', '', PARAM_ALPHANUM);
$action = optional_param('action', '', PARAM_ALPHA);
$noteid = optional_param('noteid', 0, PARAM_INT);
$filters = [
    'search' => optional_param('search', '', PARAM_TEXT),
    'courseid' => optional_param('selectcourse', 0, PARAM_INT),
    'sort' => overview::get_remembered_option('note', 'sort', overview::SORTS, overview::get_default_sort('note')),
    'group' => overview::get_remembered_option('note', 'group', ['date', 'course'], 'date'),
    'page' => optional_param('page', 0, PARAM_INT),
];

$scope = overview::get_scope('note', $courseid, $childid, $teacher);
$list = new \ltool_note\output\overview($scope, $filters);
$title = \ltool_note\output\overview::get_title($scope);
$pageurl = $list->get_url();
overview::setup_page($scope, $pageurl, $title);

// Include an own note in the print view or exclude it (from this page, the drawer or the notes dialogue).
if ($noteid && ($action === 'hideprint' || $action === 'showprint')) {
    require_sesskey();
    require_capability('ltool/note:manageownnote', context_system::instance());
    // Only the user's own note is changed.
    $DB->set_field('ltool_note_data', 'printstatus', ($action === 'hideprint') ? 1 : 0, ['id' => $noteid, 'userid' => $USER->id]);
    $returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
    redirect($returnurl ? new moodle_url($returnurl) : $pageurl);
}

// The learners' own page can be switched off; teachers and parents keep their views.
if ($scope->own && !overview::page_enabled('note')) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title, 2);
    echo overview::disabled_notice(get_string('notespagedisabled', 'ltool_note'));
    echo $OUTPUT->footer();
    die;
}

overview::require_view($scope);

if ($delete) {
    $deleterecord = $DB->get_record('ltool_note_data', ['id' => $delete]);
    // The capability checks are in the course or user context of the list, so the note must belong to it.
    if (
        empty($deleterecord) || !local_learningtools_record_in_list_scope(
            $deleterecord,
            $courseid,
            $childid,
            $teacher,
            $scope->managecap
        )
    ) {
        redirect(new moodle_url('/'));
    }
    overview::require_manage($scope);
    require_sesskey();
    if ($confirm != md5($delete)) {
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('deletemessage', 'local_learningtools'), 2);
        $deleteurl = $list->get_url(['delete' => $delete, 'confirm' => md5($delete), 'sesskey' => sesskey()]);
        $deletebutton = new single_button($deleteurl, get_string('delete'), 'post', single_button::BUTTON_DANGER);
        echo $OUTPUT->confirm(get_string('deletemsgcheckfull', 'local_learningtools'), $deletebutton, $pageurl);
        echo $OUTPUT->footer();
        die;
    } else if (data_submitted()) {
        $deleteeventcontext = context::instance_by_id($deleterecord->contextid, MUST_EXIST);
        $DB->delete_records('ltool_note_data', ['id' => $delete]);
        $deleteeventparams = [
            'objectid' => $deleterecord->id,
            'courseid' => local_learningtools_get_eventlevel_courseid($deleteeventcontext, $deleterecord->course),
            'context' => $deleteeventcontext,
            'other' => [
                'pagetype' => $deleterecord->pagetype,
            ],
        ];
        if ($childid) {
            $deleteeventparams['relateduserid'] = $childid;
        }
        \ltool_note\event\ltnote_deleted::create($deleteeventparams)->trigger();
        redirect(
            $pageurl,
            get_string('successdeletemessage', 'local_learningtools'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

echo $OUTPUT->header();
$data = $list->export_for_template($OUTPUT);
echo $OUTPUT->render_from_template('local_learningtools/overview', $data);
echo $OUTPUT->footer();

$createeventparams = [
    'context' => context_system::instance(),
];
if ($childid) {
    $createeventparams['relateduserid'] = $childid;
}
// Add event to user view the note.
\ltool_note\event\ltnote_viewed::create($createeventparams)->trigger();
