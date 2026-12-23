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
 * ltool_note edit notes
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__FILE__) . '/../../../../config.php');
require_login();
require_once(dirname(__FILE__) . '/lib.php');

$context = context_system::instance();
$title = get_string('note', 'local_learningtools');
$PAGE->set_context($context);
$PAGE->set_url('/local/learningtools/ltool/note/editlist.php');
$PAGE->set_title($title);
$PAGE->set_heading($SITE->fullname);

$edit = optional_param('edit', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$childid = optional_param('userid', 0, PARAM_INT);
$teacher = optional_param('teacher', 0, PARAM_INT);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$view = optional_param('view', 0, PARAM_INT);

$editedrecord = $DB->get_record('ltool_note_data', ['id' => $edit]);
if (!ltool_note_require_edit_access($editedrecord, $courseid, $childid, (bool) $teacher)) {
    redirect(new moodle_url('/'));
}
$urlparams = [];
if ($courseid && !$childid) {
    $urlparams['courseid'] = $courseid;
} else if ($childid) {
    $urlparams['userid'] = $childid;
    if ($teacher) {
        $urlparams['courseid'] = $courseid;
        $urlparams['teacher'] = true;
    }
}

$baseurl = new moodle_url('/local/learningtools/ltool/note/list.php', $urlparams);
$baseurl = !empty($returnurl) ? $returnurl : $baseurl;
$pageurl = new moodle_url('/local/learningtools/ltool/note/editlist.php', $urlparams);

if ($view) {
    $baseurl = new moodle_url('/local/learningtools/ltool/note/view.php', ['id' => $view]);
    $returnurl = $baseurl;
}

// If user is logged in, then use profile navigation in breadcrumbs.
if ($profilenode = $PAGE->settingsnav->find('myprofile', null)) {
    $profilenode->make_active();
}
$PAGE->navbar->add($title);

// Edit action in note.
if ($edit && confirm_sesskey()) {
    $params['id'] = $edit;
    $params['courseid'] = $courseid;
    $params['returnurl'] = $returnurl;
    $editorform = new ltool_note_info($pageurl->out(false), $params);
    if ($editorform->is_cancelled()) {
        redirect($baseurl);
    } else if ($fromdata = $editorform->get_data()) {
        if (ltool_note_update_note($editedrecord, $fromdata->noteeditor['text'], $childid)) {
            redirect(
                $baseurl,
                get_string('successeditnote', 'local_learningtools'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect($baseurl);
    } else {
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('editnote', 'local_learningtools'));
        $editorform->display();
        echo $OUTPUT->footer();
    }
}
