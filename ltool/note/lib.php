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
 * ltool plugin "Learning Tools notes" - library file.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_user\output\myprofile\tree;
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->dirroot . '/local/learningtools/ltool/note/form_email_popout.php');
require_once($CFG->dirroot . '/local/learningtools/ltool/note/form_note_info.php');

/**
 * Defines the ltool notes nodes for my profile navigation tree.
 *
 * @param \core_user\output\myprofile\tree $tree Tree object
 * @param stdClass $user user object
 * @param bool $iscurrentuser is the user viewing profile, current user ?
 * @param stdClass $course course object
 *
 * @return bool
 */
function ltool_note_myprofile_navigation(tree $tree, $user, $iscurrentuser, $course) {
    global $PAGE, $USER, $DB;
    $userid = optional_param('id', 0, PARAM_INT);
    $context = context_system::instance();
    if (ltool_note_is_note_status()) {
        if ($iscurrentuser) {
            // The learners' own notes page can be switched off.
            if (!\local_learningtools\overview::page_enabled('note')) {
                return true;
            }
            if (!empty($course)) {
                $coursecontext = context_course::instance($course->id);
                $noteurl = new moodle_url(
                    '/local/learningtools/ltool/note/list.php',
                    ['courseid' => $course->id, 'userid' => $userid]
                );
                $notenode = new core_user\output\myprofile\node(
                    'learningtools',
                    'note',
                    get_string('coursenotes', 'local_learningtools'),
                    null,
                    $noteurl
                );
                $tree->add_node($notenode);
            } else {
                if (has_capability('ltool/note:viewownnote', $context)) {
                    $noteurl = new moodle_url('/local/learningtools/ltool/note/list.php');
                    $notenode = new core_user\output\myprofile\node(
                        'learningtools',
                        'note',
                        get_string('note', 'local_learningtools'),
                        null,
                        $noteurl
                    );
                    $tree->add_node($notenode);
                }
            }
        } else {
            if (local_learningtools_is_parentforchild($user->id, 'ltool/note:viewnote')) {
                $params = ['userid' => $user->id];
                $title = get_string('note', 'local_learningtools');
                if (!empty($course)) {
                    $params['courseid'] = $course->id;
                    $title = get_string('coursenotes', 'local_learningtools');
                }
                $noteurl = new moodle_url('/local/learningtools/ltool/note/list.php', $params);
                $notenode = new core_user\output\myprofile\node('learningtools', 'note', $title, null, $noteurl);
                $tree->add_node($notenode);
                return true;
            } else if (!empty($course) && !empty($userid)) {
                $coursecontext = context_course::instance($course->id);
                if (has_capability('ltool/note:viewnote', $coursecontext)) {
                    $noteurl = new moodle_url(
                        '/local/learningtools/ltool/note/list.php',
                        ['courseid' => $course->id, 'userid' => $userid, 'teacher' => 1]
                    );
                    $notenode = new core_user\output\myprofile\node(
                        'learningtools',
                        'note',
                        get_string('coursenotes', 'local_learningtools'),
                        null,
                        $noteurl
                    );
                    $tree->add_node($notenode);
                }
            }
        }
    }
    return true;
}

/**
 * Load the user page notes form
 * @param array $args page arguments
 * @return string Display the html note editor form.
 */
function ltool_note_output_fragment_get_note_form($args) {

    global $PAGE, $USER, $CFG;

    // The fragment API has validated the user's access to this context. Everything the form and
    // the note list use comes from it or from the current user, never from the client arguments.
    $context = $args['context'];
    $location = local_learningtools_get_context_location($context);
    $args['contextid'] = $context->id;
    $args['user'] = $USER->id;
    $args['pageurl'] = local_learningtools_clean_pageurl($args['pageurl'] ?? '');
    $args['pagetype'] = clean_param($args['pagetype'] ?? '', PARAM_ALPHANUMEXT);
    $args['pagetitle'] = clean_param($args['pagetitle'] ?? '', PARAM_TEXT);
    $args['itemtype'] = clean_param($args['itemtype'] ?? '', PARAM_ALPHANUMEXT);
    $args['itemid'] = clean_param($args['itemid'] ?? 0, PARAM_INT);

    $PAGE->set_url(new moodle_url('/'));

    require_once($CFG->dirroot . '/lib/form/editor.php');
    require_once($CFG->dirroot . '/lib/editorlib.php');
    $editorhtml = '';
    $editor = editors_get_preferred_editor();

    // Generate a unique ID for the editor to prevent content caching.
    $editorid = "usernotes_" . time();
    $editor->use_editor($editorid, ['autosave' => false]);

    $editor->set_text('');

    $editorhtml .= \html_writer::start_tag('div', ['class' => 'ltoolusernotes']);
    $editorhtml .= \html_writer::start_tag('form', ['method' => 'post', 'action' => $args['pageurl'], 'class' => 'mform']);

    // The editor height follows the textarea rows; callers (e.g. the drawer) can request a
    // more compact editor by passing a smaller "rows" value.
    $rows = isset($args['rows']) ? (int) $args['rows'] : 20;
    $editorhtml .= \html_writer::label(
        get_string('newnote', 'local_learningtools'),
        $editorid,
        false,
        ['class' => 'sr-only visually-hidden']
    );
    $editorhtml .= \html_writer::tag(
        'textarea',
        '',
        ['id' => $editorid, 'name' => 'ltnoteeditor', 'class' => 'form-group', 'rows' => $rows, 'cols' => 100]
    );

    $hiddenfields = [
        'course' => $location->course,
        'itemtype' => $args['itemtype'],
        'itemid' => $args['itemid'],
        'contextid' => $context->id,
        'contextlevel' => $location->contextlevel,
        'pagetype' => $args['pagetype'],
        'pagetitle' => $args['pagetitle'],
        'pageurl' => $args['pageurl'],
        'user' => $USER->id,
    ];
    foreach ($hiddenfields as $name => $value) {
        $editorhtml .= \html_writer::tag('input', '', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }

    $editorhtml .= \html_writer::end_tag('form');
    $editorhtml .= \html_writer::end_tag('div');
    $editorhtml .= ltool_note_load_context_notes($args);
    return $editorhtml;
}

/**
 * Page user exist notes info.
 * @param array $args page arguments.
 * @return string display the html exist notes list.
 */
function ltool_note_load_context_notes($args) {
    $editorhtml = '';
    $context = context_system::instance();
    if (ltool_note_get_userpage_countnotes($args) && has_capability('ltool/note:viewownnote', $context)) {
        $editorhtml .= \html_writer::start_tag('div', ['class' => 'list-context-existnotes']);
        $editorhtml .= ltool_note_get_contextuser_notes($args);
        $editorhtml .= \html_writer::end_tag('div');
    }
    return $editorhtml;
}

/**
 * Get the user in page context notes info.
 * @param array $args page arguments list.
 * @return string return to html the user notes.
 */
function ltool_note_get_contextuser_notes($args) {
    global $DB, $OUTPUT, $USER;
    $context = context_system::instance();
    $template = [];
    $sql = "SELECT * FROM {ltool_note_data}
    WHERE userid = ? AND
    contextid = ? AND ";
    // Only ever list the current user's own notes, whatever user the caller passes.
    $params = [
        $USER->id,
        $args['contextid'],
    ];
    if (isset($args['itemtype']) && !empty($args['itemtype'])) {
        $sql .= " itemtype = ? AND itemid = ? AND ";
        $params[] = $args['itemtype'];
        $params[] = $args['itemid'];
    } else {
        $sql .= " itemtype = '' AND ";
    }
    $params[] = $args['pageurl'];
    $sql .= $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) .
    " ORDER BY timecreated DESC";
    $records = $DB->get_records_sql($sql, $params);

    // Group the notes by day, in the user's timezone, newest first.
    $days = [];
    foreach ($records as $record) {
        $days[usergetmidnight($record->timecreated)][] = $record;
    }
    $canmanage = has_capability('ltool/note:manageownnote', $context);
    $returnparams = ['returnurl' => $args['pageurl']];
    $today = usergetmidnight(time());
    $reports = [];
    $shown = 0;
    $older = 0;
    foreach (array_values(array_keys($days)) as $index => $day) {
        $notes = [];
        foreach ($days[$day] as $note) {
            $notetime = !empty($note->timemodified) ? $note->timemodified : $note->timecreated;
            $item = [
                'note' => ltool_note_format_note($note),
                'time' => userdate($notetime, get_string('strftimetime', 'langconfig')),
            ];
            if ($canmanage) {
                $printurl = new moodle_url('/local/learningtools/ltool/note/list.php', [
                    'action' => empty($note->printstatus) ? 'hideprint' : 'showprint',
                    'noteid' => $note->id,
                    'sesskey' => sesskey(),
                    'returnurl' => $args['pageurl'],
                ]);
                $item['actions'] = ltool_note_render_actions(
                    $note,
                    get_string('noteactionstime', 'ltool_note', $item['time']),
                    new moodle_url('/local/learningtools/ltool/note/editlist.php', ['edit' => $note->id,
                        'sesskey' => sesskey()] + $returnparams),
                    new moodle_url('/local/learningtools/ltool/note/deletelist.php', ['delete' => $note->id,
                        'sesskey' => sesskey()] + $returnparams),
                    $printurl
                );
            }
            $notes[] = $item;
        }
        // The newest two days are open, or more days until five notes show; older days sit behind one link.
        $open = $index < 2 || $shown < 5;
        if ($open) {
            $shown += count($notes);
        } else {
            $older += count($notes);
        }
        $reports[] = [
            'title' => ltool_note_day_label($day, $today),
            'count' => count($notes),
            'older' => !$open,
            'notes' => $notes,
        ];
    }
    $template['records'] = $reports;
    $template['usernotes'] = true;
    $template['notelines'] = ltool_note_get_note_lines();
    // Only show day headings when the notes span more than one day.
    $template['grouped'] = count($days) > 1;
    $template['hasolder'] = $older > 0;
    $template['olderscount'] = $older;
    return $OUTPUT->render_from_template('ltool_note/usernotes', $template);
}

/**
 * The heading of a day of notes: Today, Yesterday, the weekday within a week, else the date.
 *
 * @param int $day Midnight of the day, in the user's timezone.
 * @param int $today Midnight of today, in the user's timezone.
 * @return string
 */
function ltool_note_day_label(int $day, int $today): string {
    $daysago = (int) round(($today - $day) / DAYSECS);
    if ($daysago <= 0) {
        return get_string('today', 'calendar');
    }
    if ($daysago == 1) {
        return get_string('yesterday', 'calendar');
    }
    if ($daysago < 7) {
        return userdate($day, '%A');
    }
    return userdate($day, get_string('strftimedaydate', 'langconfig'));
}

/**
 * Save the user notes.
 * @param int $contextid contextid
 * @param array $data page data
 * @return int save notes status
 */
function ltool_note_user_save_notes($contextid, $data) {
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
    $record = new stdclass();
    $record->userid = $USER->id;
    $record->course = $location->course;
    $record->contextlevel = $location->contextlevel;
    $record->contextid = $context->id;
    $record->coursemodule = $location->coursemodule;
    $record->pagetitle = clean_param($data['pagetitle'] ?? '', PARAM_TEXT);
    $record->pagetype = clean_param($data['pagetype'] ?? '', PARAM_ALPHANUMEXT);
    $record->pageurl = local_learningtools_require_pageurl($data['pageurl'] ?? '');
    $itemtype = clean_param($data['itemtype'] ?? '', PARAM_ALPHANUMEXT);
    $itemid = clean_param($data['itemid'] ?? 0, PARAM_INT);
    $record->itemtype = $itemtype;
    $record->itemid = $itemid;
    // Stored as entered (like the edit form does) and formatted with its context on output.
    $record->note = $data['ltnoteeditor'] ?? '';
    $record->timecreated = time();

    $notesrecord = $DB->insert_record('ltool_note_data', $record);
    $eventcourseid = local_learningtools_get_eventlevel_courseid($context, $location->course);
    // Add event to user create the note.
    $event = \ltool_note\event\ltnote_created::create([
        'objectid' => $notesrecord,
        'courseid' => $eventcourseid,
        'context' => $context,
        'other' => [
            'pagetype' => $record->pagetype,
        ],
    ]);
    $event->trigger();

    $sql = "SELECT COUNT(*)
    FROM {ltool_note_data}
    WHERE " . $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) . "
    AND pagetype = ?
    AND userid = ?";
    $params = [
        $record->pageurl,
        $record->pagetype,
        $USER->id,
    ];

    if (!empty($itemtype)) {
        $sql .= " AND itemtype = ? AND itemid = ?";
        $params[] = $itemtype;
        $params[] = $itemid;
    }

    $pageusernotes = $DB->count_records_sql($sql, $params);
    return $pageusernotes;
}

/**
 * Format a stored note for display, in the context it was written in.
 *
 * @param stdClass $note note record (needs note and contextid)
 * @return string safe html
 */
function ltool_note_format_note($note) {
    if (empty($note->note)) {
        return '';
    }
    $context = context::instance_by_id($note->contextid, IGNORE_MISSING) ?: context_system::instance();
    return format_text($note->note, FORMAT_HTML, ['context' => $context]);
}

/**
 * The actions menu of a note (a core action menu with a kebab trigger): edit, delete, include in or exclude
 * from print, and open the page of the note.
 *
 * @param stdClass $note note record (needs printstatus)
 * @param string $label accessible name of the menu
 * @param moodle_url|null $editurl edit page, null when the note cannot be edited
 * @param moodle_url|null $deleteurl delete page (asks for confirmation), null when it cannot be deleted
 * @param moodle_url|null $printurl toggles the print status, null to leave it out
 * @param moodle_url|null $openurl the page of the note, null to leave it out
 * @return string html, '' when there is no action
 */
function ltool_note_render_actions(
    stdClass $note,
    string $label,
    ?moodle_url $editurl,
    ?moodle_url $deleteurl,
    ?moodle_url $printurl = null,
    ?moodle_url $openurl = null
): string {
    global $OUTPUT, $PAGE;
    $menu = new action_menu();
    $menu->set_kebab_trigger($label, $OUTPUT);
    $menu->set_additional_classes('ltool-note-actions');
    if ($editurl) {
        // Opens the edit dialog (ltool_note/editnote); the edit page is the fallback.
        $menu->add_secondary_action(new action_menu_link_secondary(
            $editurl,
            new pix_icon('t/edit', ''),
            get_string('edit'),
            ['data-action' => 'ltool-note-edit']
        ));
        $PAGE->requires->js_call_amd('ltool_note/editnote', 'init');
    }
    if ($deleteurl) {
        $menu->add_secondary_action(new action_menu_link_secondary(
            $deleteurl,
            new pix_icon('t/delete', ''),
            get_string('delete'),
            ['class' => 'text-danger']
        ));
    }
    if ($printurl) {
        $excluded = !empty($note->printstatus);
        $menu->add_secondary_action(new action_menu_link_secondary(
            $printurl,
            new pix_icon($excluded ? 't/show' : 't/hide', ''),
            get_string($excluded ? 'showprint' : 'hideprint', 'local_learningtools')
        ));
    }
    if ($openurl) {
        $menu->add_secondary_action(new action_menu_link_secondary(
            $openurl,
            new pix_icon('i/externallink', ''),
            get_string('openpage', 'local_learningtools')
        ));
    }
    return $menu->is_empty() ? '' : $OUTPUT->render($menu);
}

/**
 * Get notes edit records
 * @param object $row record
 * @param array $params page url params
 * @return string edit note html
 */
function ltool_note_edit_note_record($row, $params = []) {
    global $OUTPUT;
    $stredit = get_string('edit');
    $buttons = [];
    $returnurl = new moodle_url('/local/learningtools/ltool/note/editlist.php');
    $optionyes = ['edit' => $row->id, 'sesskey' => sesskey()];
    $optionyes = array_merge($optionyes, $params);
    $url = new moodle_url($returnurl, $optionyes);
    $buttons[] = \html_writer::link($url, $OUTPUT->pix_icon('t/edit', $stredit));
    $buttonhtml = implode(' ', $buttons);
    return $buttonhtml;
}

/**
 * Get notes delete records
 * @param object $row note record
 * @param array $params page url params
 * @return string delete note html
 */
function ltool_note_delete_note_record($row, $params = []) {

    global $OUTPUT;
    $strdelete = get_string('delete');
    $buttons = [];
    $returnurl = new moodle_url('/local/learningtools/ltool/note/deletelist.php');
    $optionyes = ['delete' => $row->id, 'sesskey' => sesskey()];
    $optionyes = array_merge($optionyes, $params);
    $url = new moodle_url($returnurl, $optionyes);
    $buttons[] = \html_writer::link($url, $OUTPUT->pix_icon('t/delete', $strdelete));
    $buttonhtml = implode(' ', $buttons);
    return $buttonhtml;
}
/**
 * Access the delete note user capability.
 * @param int $id note id.
 * @return bool|string return status.
 */
function ltool_note_require_deletenote_cap($id) {
    global $DB, $USER;

    $context = context_system::instance();
    $returnurl = new moodle_url('/my');
    $currentrecord = $DB->get_record('ltool_note_data', ['id' => $id]);
    if (!empty($currentrecord)) {
        if ($currentrecord->userid == $USER->id) {
            if (has_capability('ltool/note:manageownnote', $context)) {
                return true;
            }
        } else {
            if (has_capability('ltool/note:managenote', $context)) {
                return true;
            }
        }
    }
    return redirect($returnurl);
}

/**
 * Get the user pagenotes
 * @param array $args page info
 * @return int page user notes.
 */
function ltool_note_get_userpage_countnotes($args) {
    global $DB, $USER;
    $sql = "SELECT COUNT(*)
        FROM {ltool_note_data}
        WHERE " . $DB->sql_compare_text('pageurl', 255) . " = " . $DB->sql_compare_text('?', 255) . "
        AND pagetype = ?
        AND userid = ?";
    // Only ever count the current user's own notes, whatever user the caller passes.
    $params = [
        $args['pageurl'],
        $args['pagetype'],
        $USER->id,
    ];
    if (isset($args['itemtype']) && !empty($args['itemtype'])) {
        $sql .= " AND itemtype = ? AND itemid = ?";
        $params[] = $args['itemtype'];
        $params[] = $args['itemid'];
    } else {
        $sql .= " AND itemtype = '' AND itemid = 0";
    }
    return $DB->count_records_sql($sql, $params);
}

/**
 * Check capability to show notes.
 * @return bool notes status
 */
function ltool_note_check_view_notes() {
    $viewnote = false;
    $context = context_system::instance();
    if (has_capability('ltool/note:viewownnote', $context) && ltool_note_is_note_status()) {
        $viewnote = true;
    }
    return $viewnote;
}

/**
 * Load notes js files.
 * @return void
 */
function ltool_note_load_js_config() {
    global $COURSE, $PAGE, $USER;
    // Create config data.
    $config = [
        'course' => $COURSE->id,
        'contextlevel' => $PAGE->context->contextlevel,
        'pagetype' => $PAGE->pagetype,
        'pagetitle' => $PAGE->title,
        'pageurl' => local_learningtools_clean_mod_assign_userlistid($PAGE->url->out(false), $PAGE->cm),
        'user' => $USER->id,
        'contextid' => $PAGE->context->id,
        'title' => $PAGE->title,
        'heading' => $PAGE->heading,
        'sesskey' => sesskey(),
        'noteheading' => get_string('mynotes', 'local_learningtools'),
    ];

    // Set the configuration for the module.
    $PAGE->requires->js_call_amd('ltool_note/learningnote', 'init', [$PAGE->context->id]);
    $PAGE->requires->js_call_amd('ltool_note/editnote', 'init');

    // Register the configuration.
    $PAGE->requires->data_for_js('ltool_note_config', $config);
}

/**
 * Learning tools template function.
 * @param array $templatecontent template content
 * @return string display html content.
 */
function ltool_note_render_template($templatecontent) {
    global $OUTPUT;
    return $OUTPUT->render_from_template('ltool_note/note', $templatecontent);
}

/**
 * Check the note status.
 * @return bool
 */
function ltool_note_is_note_status() {
    global $DB;
    $noterecord = $DB->get_record('local_learningtools_products', ['shortname' => 'note']);
    if (isset($noterecord->status) && !empty($noterecord->status)) {
        return true;
    }
    return false;
}
/**
 * Check the note view capability.
 * @return bool|redirect status
 */
function ltool_note_require_note_status() {
    if (!ltool_note_is_note_status()) {
        $url = new moodle_url('/my');
        redirect($url);
    }
    return true;
}

/**
 * Delete the course notes.
 * @param int $courseid course id.
 */
function ltool_note_delete_course_note($courseid) {
    global $DB;
    if ($DB->record_exists('ltool_note_data', ['course' => $courseid])) {
        $DB->delete_records('ltool_note_data', ['course' => $courseid]);
    }
}

/**
 * Delete the course notes.
 * @param int $module course moudleid
 */
function ltool_note_delete_module_note($module) {
    global $DB;

    if ($DB->record_exists('ltool_note_data', ['coursemodule' => $module])) {
        $DB->delete_records('ltool_note_data', ['coursemodule' => $module]);
    }
}

/**
 * Get the Notes course module include with section.
 * @param object $data instance of the page.
 * @param object $record notes record
 * @return string instance of coursemodule name.
 */
function ltool_note_get_module_coursesection($data, $record) {
    $coursename = local_learningtools_get_course_name($data->courseid);
    $section = local_learningtools_get_mod_section($data->courseid, $data->coursemodule);
    $modulename = $record->pagetitle;
    return $coursename . ' / ' . $section . ' / ' . $modulename;
}

/**
 * Get the Notes content designer chapter name include with section.
 * @param object $data instance of the page.
 * @param object $record notes record
 * @return string instance of chapter name.
 */
function local_learningtools_get_chapter_name($data, $record) {
    $coursename = local_learningtools_get_course_name($data->courseid);
    $section = local_learningtools_get_mod_section($data->courseid, $data->coursemodule);
    $chaptertitle = local_learningtools_get_chapter_title($record->itemid, $data->coursemodule);
    $modulename = $record->pagetitle . " | " . $chaptertitle;
    return $coursename . ' / ' . $section . ' / ' . $modulename;
}

/**
 * Fragment output for notes list with search functionality.
 * @param array $args
 * @return string
 */
function ltool_note_output_fragment_get_notes_list($args) {
    global $PAGE;

    $args = (object) $args;
    $context = $args->context;

    $PAGE->set_context($context);

    $courseid = $args->courseid ?? 0;
    $search = $args->search ?? '';
    $sectionid = $args->sectionid ?? 0;
    $activity = $args->activity ?? 0;
    $filter = $args->filter ?? '';
    $print = $args->print ?? false;

    $noteslist = new \ltool_note\output\notes_list($courseid, $sectionid, $activity, $search, $filter, $print);
    $renderer = $PAGE->get_renderer('local_learningtools');

    return $renderer->render($noteslist);
}

/**
 * After how many lines long notes are cut (with "Show more"), from the "notelines" setting.
 *
 * @return int number of lines, 0 to always show the full text
 */
function ltool_note_get_note_lines(): int {
    $lines = get_config('ltool_note', 'notelines');
    return ($lines === false) ? 4 : max(0, (int) $lines);
}

/**
 * Whether the current user may edit a note from a notes list, and the capability check of that list.
 *
 * Used by the edit page and the edit dialog. The list is given by its url parameters: the own notes (no
 * course or user), a course's notes (courseid), a child user's notes (userid) or a teacher's view of a
 * learner in a course (userid, courseid and teacher).
 *
 * @param stdClass|false $note the note record
 * @param int $courseid course of the list
 * @param int $childid user whose notes are listed, 0 for the own notes
 * @param bool $teacher teacher's view of a learner in the course
 * @return bool false when the note does not belong to the list; capabilities are required (exception)
 */
function ltool_note_require_edit_access($note, int $courseid, int $childid, bool $teacher): bool {
    global $USER;
    // The capability checks below are in the course or user context of the list, so the note must belong to it.
    if (
        empty($note)
        || !local_learningtools_record_in_list_scope($note, $courseid, $childid, $teacher, 'ltool/note:managenote')
    ) {
        return false;
    }
    if ($courseid && !$childid) {
        require_capability('ltool/note:managenote', context_course::instance($courseid));
    } else if ($childid) {
        if ($teacher) {
            require_capability('ltool/note:managenote', context_course::instance($courseid));
        } else {
            require_capability('ltool/note:managenote', context_user::instance($childid), $USER->id);
        }
    } else {
        require_capability('ltool/note:manageownnote', context_system::instance());
    }
    return true;
}

/**
 * Saves the new text of a note and triggers the note edited event.
 *
 * @param stdClass $note the note record
 * @param string $text the new text (HTML, cleaned when it is shown)
 * @param int $childid user whose notes are listed, 0 for the own notes
 * @return bool whether the text changed
 */
function ltool_note_update_note(stdClass $note, string $text, int $childid = 0): bool {
    global $DB;
    if ($text === (string) $note->note) {
        return false;
    }
    $DB->update_record('ltool_note_data', (object) ['id' => $note->id, 'note' => $text, 'timemodified' => time()]);
    $context = context::instance_by_id($note->contextid, MUST_EXIST);
    $params = [
        'objectid' => $note->id,
        'courseid' => local_learningtools_get_eventlevel_courseid($context, $note->course),
        'context' => $context,
        'other' => ['pagetype' => $note->pagetype],
    ];
    if ($childid) {
        $params['relateduserid'] = $childid;
    }
    \ltool_note\event\ltnote_edited::create($params)->trigger();
    return true;
}
