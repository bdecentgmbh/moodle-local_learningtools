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
 * ltool plugin "Learning Tools Bookmarks" - library file.
 *
 * @package   ltool_bookmarks
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
use core_user\output\myprofile\tree;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/learningtools/lib.php');

/**
 * Defines ltool bookmarks nodes for my profile navigation tree.
 *
 * @param \core_user\output\myprofile\tree $tree Tree object
 * @param stdClass $user user object
 * @param bool $iscurrentuser is the user viewing profile, current user ?
 * @param stdClass $course course object
 *
 * @return bool
 */
function ltool_bookmarks_myprofile_navigation(tree $tree, $user, $iscurrentuser, $course) {
    global $PAGE, $USER, $DB;

    $context = context_system::instance();
    $userid = optional_param('id', 0, PARAM_INT);
    if (ltool_bookmarks_is_bookmarks_status()) {
        if ($iscurrentuser) {
            // The learners' own bookmarks page can be switched off.
            if (!\local_learningtools\overview::page_enabled('bookmarks')) {
                return true;
            }
            if (!empty($course)) {
                $coursecontext = context_course::instance($course->id);
                $bookmarksurl = new moodle_url('/local/learningtools/ltool/bookmarks/list.php', ['courseid' => $course->id,
                    'userid' => $userid]);
                $bookmarksnode = new core_user\output\myprofile\node(
                    'learningtools',
                    'bookmarks',
                    get_string('coursebookmarks', 'local_learningtools'),
                    null,
                    $bookmarksurl
                );
                $tree->add_node($bookmarksnode);
            } else {
                if (has_capability('ltool/bookmarks:viewownbookmarks', $context)) {
                    $bookmarksurl = new moodle_url('/local/learningtools/ltool/bookmarks/list.php');
                    $bookmarksnode = new core_user\output\myprofile\node(
                        'learningtools',
                        'bookmarks',
                        get_string('bookmarks', 'local_learningtools'),
                        null,
                        $bookmarksurl
                    );
                    $tree->add_node($bookmarksnode);
                }
            }
        } else {
            if (local_learningtools_is_parentforchild($user->id, 'ltool/bookmarks:viewbookmarks')) {
                $params = ['userid' => $user->id];
                $title = get_string('bookmarks', 'local_learningtools');
                if (!empty($course)) {
                    $params['courseid'] = $course->id;
                    $title = get_string('coursebookmarks', 'local_learningtools');
                }

                $bookmarksurl = new moodle_url('/local/learningtools/ltool/bookmarks/list.php', $params);
                $bookmarksnode = new core_user\output\myprofile\node('learningtools', 'bookmarks', $title, null, $bookmarksurl);
                $tree->add_node($bookmarksnode);
                return true;
            } else if (!empty($course) && !empty($userid)) {
                $coursecontext = context_course::instance($course->id);
                if (has_capability('ltool/bookmarks:viewbookmarks', $coursecontext)) {
                    $bookmarksurl = new moodle_url('/local/learningtools/ltool/bookmarks/list.php', ['courseid' => $course->id,
                        'userid' => $userid,
                        'teacher' => 1,
                    ]);
                    $bookmarksnode = new core_user\output\myprofile\node(
                        'learningtools',
                        'bookmarks',
                        get_string('coursebookmarks', 'local_learningtools'),
                        null,
                        $bookmarksurl
                    );
                    $tree->add_node($bookmarksnode);
                }
            }
        }
    }
    return true;
}

/**
 * Save the user bookmarks function.
 * @param int $contextid page contextid
 * @param mixed $data user data
 * @return array bookmarks save info details.
 */
function ltool_bookmarks_user_save_bookmarks($contextid, $data) {
    global $DB, $PAGE, $USER;
    $context = context::instance_by_id($contextid, MUST_EXIST);
    $PAGE->set_context($context);
    if (!PHPUNIT_TEST) {
        if (!confirm_sesskey()) {
            return '';
        }
    }

    // Course, context level and course module come from the context, not from the client.
    $location = local_learningtools_get_context_location($context);
    $pageurl = local_learningtools_require_pageurl($data['pageurl'] ?? '');
    $pagetype = clean_param($data['pagetype'] ?? '', PARAM_ALPHANUMEXT);
    $itemtype = clean_param($data['itemtype'] ?? '', PARAM_ALPHANUMEXT);
    $itemid = clean_param($data['itemid'] ?? 0, PARAM_INT);

    $sql = "SELECT *
        FROM {ltool_bookmarks_data}
        WHERE " . $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) . "
        AND contextid = ?
        AND userid = ?";
    $params = [$pageurl, $context->id, $USER->id];
    if ($itemtype == 'chapter') {
        $sql .= " AND itemtype = ? AND itemid = ?";
        $params = array_merge($params, [$itemtype, $itemid]);
        $chaptertitle = local_learningtools_get_chapter_title($itemid, $location->coursemodule);
    } else {
        $sql .= " AND itemtype = ''";
        $chaptertitle = '';
    }
    $bookrecord = $DB->get_record_sql($sql, $params);

    if (empty($bookrecord)) {
        $record = new stdclass();
        $record->userid = $USER->id;
        $record->course = $location->course;
        $record->coursemodule = $location->coursemodule;
        $record->contextlevel = $location->contextlevel;
        $record->contextid = $context->id;
        $record->pagetype = $pagetype;
        $record->pagetitle = clean_param($data['pagetitle'] ?? '', PARAM_TEXT) . " | " . $chaptertitle;
        $record->pageurl = $pageurl;
        $record->timecreated = time();
        $record->itemtype = $itemtype;
        $record->itemid = $itemid;
        $bookmarksrecord = $DB->insert_record('ltool_bookmarks_data', $record);
        $eventcourseid = local_learningtools_get_eventlevel_courseid($context, $location->course);
        // Add event to user create the bookmark.
        $event = \ltool_bookmarks\event\ltbookmarks_created::create([
            'objectid' => $bookmarksrecord,
            'userid' => $USER->id,
            'courseid' => $eventcourseid,
            'context' => $context,
            'other' => [
                'pagetype' => $pagetype,
            ],
        ]);
        $event->trigger();
        $bookmarksmsg = ltool_bookmarks_saved_message($itemtype == 'chapter', true);
        $bookmarksstatus = !empty($bookmarksrecord) ? true : false;
        $notificationtype = 'success';
    } else {
        $selectdelete = $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) .
            " AND contextid = ? AND userid = ?";
        $deletedparams = [$pageurl, $context->id, $USER->id];
        if ($itemtype == 'chapter') {
            $selectdelete .= " AND itemtype = ? AND itemid = ?";
            $deletedparams = array_merge($deletedparams, [$itemtype, $itemid]);
        } else {
            $selectdelete .= " AND itemtype = ''";
        }
        $DB->delete_records_select('ltool_bookmarks_data', $selectdelete, $deletedparams);

        // Add event to user delete the bookmark.
        $relateduserid = ($bookrecord->userid != $USER->id) ? $USER->id : 0;
        $eventcourseid = local_learningtools_get_eventlevel_courseid($context, $location->course);
        $event = \ltool_bookmarks\event\ltbookmarks_deleted::create([
            'objectid' => $bookrecord->id,
            'userid' => $USER->id,
            'courseid' => $eventcourseid,
            'context' => $context,
            'relateduserid' => $relateduserid,
            'other' => [
                'pagetype' => $pagetype,
            ],
        ]);

        $event->trigger();
        $bookmarksstatus = false;
        $bookmarksmsg = ltool_bookmarks_saved_message($itemtype == 'chapter', false);
        $notificationtype = 'info';
    }
    return ['bookmarksstatus' => $bookmarksstatus, 'bookmarksmsg' => $bookmarksmsg, 'notificationtype' => $notificationtype];
}

/**
 *
 * Check capability to show bookmarks.
 * @return bool bookmarks status
 */
function ltool_bookmarks_check_view_bookmarks() {

    $viewbookmarks = false;
    $context = context_system::instance();
    if (has_capability('ltool/bookmarks:viewownbookmarks', $context) && ltool_bookmarks_is_bookmarks_status()) {
        $viewbookmarks = true;
    }

    return $viewbookmarks;
}

/**
 * Load bookmarks js files.
 * @param array $data bookmarks info data
 * @return void
 */
function ltool_bookmarks_load_bookmarks_js_config($data) {
    global $PAGE, $USER;
    $pagebookmarks = $data['pagebookmarks'];
    $PAGE->requires->data_for_js('pagebookmarks', $pagebookmarks, true);
    $PAGE->requires->js_call_amd('ltool_bookmarks/learningbookmarks', 'init', [$PAGE->context->id, $data]);
}

/**
 * Learning tools bookmarks template function.
 * @param array $templatecontent template content
 * @return string display html content.
 */
function ltool_bookmarks_render_template($templatecontent) {
    global $OUTPUT;
    return $OUTPUT->render_from_template('ltool_bookmarks/bookmarks', $templatecontent);
}

/**
 * Check the page bookmarks exists or not.
 * @param int $contextid page context id
 * @param string $pageurl page url
 * @param int $userid user id
 * @return bool page bookmarks status
 */
function ltool_bookmarks_check_page_bookmarks_exist($contextid, $pageurl, $userid) {
    global $DB;
    $pagebookmarks = false;
    $sql = "SELECT id
        FROM {ltool_bookmarks_data}
        WHERE " . $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) . "
        AND contextid = ?
        AND userid = ?
        AND itemtype = ''";
    $params = [$pageurl, $contextid, $userid];
    if ($DB->record_exists_sql($sql, $params)) {
        $pagebookmarks = true;
    }
    return $pagebookmarks;
}

/**
 * Check the bookmarks status.
 * @return bool
 */
function ltool_bookmarks_is_bookmarks_status() {
    global $DB;
    $bookmarksrecord = $DB->get_record('local_learningtools_products', ['shortname' => 'bookmarks']);
    if (isset($bookmarksrecord->status) && !empty($bookmarksrecord->status)) {
        return true;
    }
    return false;
}

/**
 * Check the bookmarks view capability
 * @return bool|redirect status
 */
function ltool_bookmarks_require_bookmarks_status() {
    if (!ltool_bookmarks_is_bookmarks_status()) {
        $url = new moodle_url('/my');
        redirect($url);
    }
    return true;
}

/**
 * Delete the course bookmarks
 * @param int $courseid course id.
 */
function ltool_bookmarks_delete_course_bookmarks($courseid) {
    global $DB;
    if ($DB->record_exists('ltool_bookmarks_data', ['course' => $courseid])) {
        $DB->delete_records('ltool_bookmarks_data', ['course' => $courseid]);
    }
}

/**
 * Delete the course bookmarks.
 * @param int $module course module id.
 */
function ltool_bookmarks_delete_module_bookmarks($module) {
    global $DB;

    if ($DB->record_exists('ltool_bookmarks_data', ['coursemodule' => $module])) {
        $DB->delete_records('ltool_bookmarks_data', ['coursemodule' => $module]);
    }
}

/**
 * Get the bookmarks course module include with section.
 * @param object $data instance of the page.
 * @return string instance of coursemodule name.
 */
function ltool_bookmarks_get_bookmarks_module_coursesection($data) {
    $coursename = local_learningtools_get_course_name($data->courseid);
    $section = local_learningtools_get_mod_section($data->courseid, $data->coursemodule);
    return $coursename . ' / ' . $section;
}

/**
 * The message after a bookmark is added or removed.
 *
 * It only points to the bookmarks page (Profile > Learning Tools > Bookmarks) when that page is enabled.
 *
 * @param bool $chapter whether a Content Designer chapter was bookmarked
 * @param bool $added added or removed
 * @return string
 */
function ltool_bookmarks_saved_message(bool $chapter, bool $added): string {
    // Strings used: successbookmarkmessage, successchapterbookmarkmessage, removebookmarkmessage,
    // removechapterbookmarkmessage (local_learningtools); bookmarkadded, bookmarkremoved, chapterbookmarkadded,
    // chapterbookmarkremoved (ltool_bookmarks).
    if (\local_learningtools\overview::page_enabled('bookmarks')) {
        $identifier = ($added ? 'success' : 'remove') . ($chapter ? 'chapter' : '') . 'bookmarkmessage';
        return get_string($identifier, 'local_learningtools');
    }
    $identifier = ($chapter ? 'chapterbookmark' : 'bookmark') . ($added ? 'added' : 'removed');
    return get_string($identifier, 'ltool_bookmarks');
}
