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
 * Local plugin "Learning Tools" - lib file.
 *
 * @package   local_learningtools
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_user\output\myprofile\tree;

/**
 * Defines learningtools nodes for my profile navigation tree.
 *
 * @param \core_user\output\myprofile\tree $tree Tree object
 * @param stdClass $user user object
 * @param bool $iscurrentuser is the user viewing profile, current user ?
 * @param stdClass $course course object
 *
 * @return bool
 */
function local_learningtools_myprofile_navigation(tree $tree, $user, $iscurrentuser, $course) {
    // Get the learningtools category.
    if (!array_key_exists('learningtools', $tree->__get('categories'))) {
        // Create the category.
        $categoryname = get_string('learningtools', 'local_learningtools');
        $category = new core_user\output\myprofile\category('learningtools', $categoryname, 'privacyandpolicies');
        $tree->add_category($category);
    } else {
        // Get the existing category.
        $category = $tree->__get('categories')['learningtools'];
    }
    return true;
}

/**
 * Adds ltools action in each page to the given navigation node if caps are met.
 *
 * @param object $settingnav navigation node
 * @param object $context context
 * @return navigation_node Returns the question branch that was added
 */
function local_learningtools_extend_settings_navigation($settingnav, $context) {
    global $PAGE, $CFG;
    $context = context_system::instance();

    if (local_learningtools_is_drawer_mode()) {
        // Drawer launcher: no floating button is injected, but the per-tool JS is still
        // required so the drawer buttons and the lazy-loaded notes editor work.
        if (!local_learningtools_drawer_should_show()) {
            return;
        }
        // The tool JS (bookmarks, notes) reads window.ltools, so it must be present here too.
        $PAGE->requires->data_for_js('ltools', [
            'disappertimenotify' => get_config('local_learningtools', 'notificationdisapper'),
        ]);
    } else {
        $ltoolsjs = [];
        // Content of fab button html.
        $learningtoolsinfo = local_learningtools_get_learningtools_info();
        $fabbuttonhtml = !empty($learningtoolsinfo) ? json_encode($learningtoolsinfo) : false;
        if ($fabbuttonhtml === false) {
            return;
        }
        $ltoolsjs['disappertimenotify'] = get_config('local_learningtools', 'notificationdisapper');
        $PAGE->requires->data_for_js('ltools', $ltoolsjs);
        $PAGE->requires->data_for_js('fabbuttonhtml', $fabbuttonhtml, true);
        $loggedin = false;
        if (isloggedin() && !isguestuser()) {
            $loggedin = true;
        }
        $viewcapability = ['loggedin' => $loggedin];
        $PAGE->requires->js_call_amd('local_learningtools/learningtoolsinfo', 'init', $viewcapability);
    }

    // List of subplugins.
    // Load available subplugins javascript.
    $subplugins = local_learningtools_get_subplugins();
    foreach ($subplugins as $shortname => $plugin) {
        if (method_exists($plugin, 'load_js')) {
            $plugin->load_js();
        }
        // Required load tools function.
        if (method_exists($plugin, 'required_load_data')) {
            $plugin->required_load_data();
        }
    }

    // Render the drawer now (while the page header can still receive header actions) so tools
    // such as focus can register their <link> stylesheet in time. The hook outputs it later.
    // A single available tool is shown directly in the navbar, so no drawer is needed then.
    if (local_learningtools_is_drawer_mode() && count(local_learningtools_get_drawer_tools()) > 1) {
        \local_learningtools\hook_callbacks::$drawerhtml = \local_learningtools\helper::render_drawer();
    }
}

/**
 * Get the type of instance.
 * @param object $record list of the page info.
 * @return object instance object.
 */
function local_learningtools_check_instanceof_block($record) {

    $data = new stdClass();
    if ($record->contextlevel == CONTEXT_SYSTEM) { // System level.
        $data->instance = 'system';
    } else if ($record->contextlevel == CONTEXT_USER) { // User level.
        $data->instance = 'user';
    } else if ($record->contextlevel == CONTEXT_COURSE) {  // Course level.
        $data->instance = 'course';
        $data->courseid = $record->course;
        $data->contextid = $record->contextid;
    } else if ($record->contextlevel == CONTEXT_MODULE) { // Mod level.
        $data->instance = 'mod';
        $data->courseid = $record->course;
        $data->contextid = $record->contextid;
        $data->coursemodule = local_learningtools_get_coursemodule_id($record);
    } else if ($record->contextlevel == CONTEXT_BLOCK) { // Context blocklevel.
        $data->instance = 'block';
    } else {
        $data->instance = '';
    }
    return $data;
}

/**
 * Get the course module id.
 * @param int $contextid context id
 * @param int $contextlevel context level
 * @return int course module id
 */
function local_learningtools_get_moduleid($contextid, $contextlevel) {
    $coursemodule = 0;
    if ($contextlevel == CONTEXT_MODULE) {
        $record = new stdClass();
        $record->contextid = $contextid;
        $record->contextlevel = $contextlevel;
        $coursemodule = local_learningtools_get_coursemodule_id($record);
    }
    return $coursemodule;
}

/**
 * Get the course module Id.
 * @param stdclass $record list of the page info.
 * @return int course module id.
 */
function local_learningtools_get_coursemodule_id($record) {
    global $DB;

    $contextinfo = $DB->get_record('context', ['id' => $record->contextid, 'contextlevel' => $record->contextlevel]);
    return isset($contextinfo->instanceid) ? $contextinfo->instanceid : 0;
}

/**
 * Where a tool record belongs, derived from the page context.
 *
 * Save paths use this instead of the course, context level and course module the browser sends,
 * so a record can only be stored against the context the user was validated in.
 *
 * @param context $context page context (already validated by the caller)
 * @return stdClass course, contextlevel, contextid and coursemodule
 */
function local_learningtools_get_context_location(context $context) {
    $coursecontext = $context->get_course_context(false);
    return (object) [
        'course' => $coursecontext ? (int) $coursecontext->instanceid : SITEID,
        'contextlevel' => (int) $context->contextlevel,
        'contextid' => (int) $context->id,
        'coursemodule' => ($context->contextlevel == CONTEXT_MODULE) ? (int) $context->instanceid : 0,
    ];
}

/**
 * Get the title of a content designer chapter, only when it belongs to the given course module.
 *
 * @param int $chapterid chapter id (the record's itemid)
 * @param int $cmid course module id of the content designer activity
 * @return string chapter title, '' when unknown or not part of that activity
 */
function local_learningtools_get_chapter_title($chapterid, $cmid) {
    global $DB;
    if (empty($chapterid) || empty($cmid)) {
        return '';
    }
    // The chapter element of Content Designer is a separate plugin: only query its table when it is installed.
    if (!core_component::get_component_directory('cdelement_chapter') || !get_config('cdelement_chapter', 'version')) {
        return '';
    }
    $sql = "SELECT ch.title
              FROM {cdelement_chapter} ch
              JOIN {course_modules} cm ON cm.instance = ch.contentdesignerid
              JOIN {modules} m ON m.id = cm.module AND m.name = :modname
             WHERE ch.id = :chapterid AND cm.id = :cmid";
    $params = ['modname' => 'contentdesigner', 'chapterid' => $chapterid, 'cmid' => $cmid];
    return (string) $DB->get_field_sql($sql, $params);
}

/**
 * Clean a page URL so only URLs on this site are kept.
 *
 * @param string|null $url page url
 * @return string the url, or '' when it is not a local url (e.g. javascript: or another host)
 */
function local_learningtools_clean_pageurl($url) {
    return clean_param((string) $url, PARAM_LOCALURL);
}

/**
 * Clean a page URL that is about to be stored, rejecting anything that is not a local url.
 *
 * @param string|null $url page url
 * @return string the cleaned url
 * @throws moodle_exception when the url is empty or not local
 */
function local_learningtools_require_pageurl($url) {
    $cleanurl = local_learningtools_clean_pageurl($url);
    if ($cleanurl === '') {
        throw new moodle_exception('invalidurl', 'error');
    }
    return $cleanurl;
}

/**
 * Whether a tool record (note or bookmark) belongs to the list a delete/edit request came from.
 *
 * The list pages check capabilities in the course or child user context taken from the URL, so the
 * record itself must belong to that course or user, otherwise any record id could be acted on.
 *
 * @param stdClass $record the tool record (needs userid and course)
 * @param int $courseid course id of the list (0 when none)
 * @param int $childid user id whose records are listed (0 for the current user)
 * @param bool $teacher whether the list is the teacher's view of a student in the course
 * @param string $capability the manage capability: in the course lists the record must then belong to a learner
 *                           of the course, unless the user has it above the course (see local_learningtools_can_access_learner)
 * @return bool
 */
function local_learningtools_record_in_list_scope($record, $courseid, $childid, $teacher, string $capability = '') {
    global $USER;
    if ($courseid && !$childid) {
        if ($record->course != $courseid) {
            return false;
        }
        return !$capability || local_learningtools_can_access_learner($capability, (int) $record->userid, (int) $courseid);
    }
    if ($childid) {
        if ($teacher && $record->course != $courseid) {
            return false;
        }
        if ($teacher && $capability && !local_learningtools_can_access_learner($capability, (int) $childid, (int) $courseid)) {
            return false;
        }
        return $record->userid == $childid;
    }
    return $record->userid == $USER->id;
}

/**
 * Whether the current user may access the notes or bookmarks of a user through a course.
 *
 * With the capability in the course only (teachers), the user must be a learner of the course
 * (as in local_learningtools_get_students_incourse()). With the capability above the course
 * (category or site: managers, admins), any user of the course.
 *
 * @param string $capability the view or manage capability of the tool
 * @param int $userid the user whose records are accessed
 * @param int $courseid the course
 * @return bool
 */
function local_learningtools_can_access_learner(string $capability, int $userid, int $courseid): bool {
    $coursecontext = context_course::instance($courseid);
    if (!has_capability($capability, $coursecontext)) {
        return false;
    }
    if (has_capability($capability, $coursecontext->get_parent_context())) {
        return true;
    }
    return local_learningtools_is_student_incourse($userid, $courseid);
}

/**
 * Get the courses name.
 * @param array $courses courseids
 * @param string $url page url
 * @param int $selectcourse selected course id
 * @param int $userid user id.
 * @param int $usercourseid  course id.
 * @return array list of the course info.
 */
function local_learningtools_get_courses_name($courses, $url = '', $selectcourse = 0, $userid = 0, $usercourseid = 0) {
    $courseids = [];
    $courseinfo = [];
    $courseids = $courses;
    if (!empty($courseids)) {
        foreach ($courseids as $courseid) {
            $course = get_course($courseid);
            $course = new core_course_list_element($course);
            if ($url) {
                $list = [];
                $list['id'] = $course->id;
                $list['name'] = $course->get_formatted_name();
                $urlparams = ['selectcourse' => $course->id];
                if ($userid) {
                    $urlparams['userid'] = $userid;
                }
                if ($usercourseid) {
                    $urlparams['courseid'] = $usercourseid;
                }
                $url = new moodle_url($url, $urlparams);
                $list['url'] = $url->out(false);
                if ($course->id == $selectcourse) {
                    $list['selected'] = "selected";
                } else {
                    $list['selected'] = "";
                }
                $courseinfo[] = $list;
            } else {
                $courseinfo[$course->id] = $course->get_formatted_name();
            }
        }
    }
    return $courseinfo;
}

/**
 * Get the course name.
 * @param int $courseid course id
 * @return string course name
 */
function local_learningtools_get_course_name($courseid) {

    $course = get_course($courseid);
    $course = new core_course_list_element($course);
    return $course->get_formatted_name();
}

/**
 * Get the course category name.
 *
 * A course can be visible in a category the user may not see (a hidden category): then the name is
 * empty instead of an exception (GitHub issue #34).
 *
 * @param int $courseid course id.
 * @return string category name, or '' when the user may not see the category.
 */
function local_learningtools_get_course_categoryname($courseid) {
    $course = get_course($courseid);
    $category = \core_course_category::get($course->category, IGNORE_MISSING, true);
    if (!$category || !$category->is_uservisible()) {
        return '';
    }
    return $category->get_formatted_name();
}

/**
 * Get the course module name
 * @param object $data instance data
 * @param bool $mod return which type of name
 * @return string modulename | instance name
 */
function local_learningtools_get_module_name($data, $mod = false) {
    global $DB;
    $coursemoduleinfo = $DB->get_record('course_modules', ['id' => $data->coursemodule]);
    if (empty($coursemoduleinfo)) {
        return "";
    }
    $moduleinfo = $DB->get_record('modules', ['id' => $coursemoduleinfo->module]);
    if ($moduleinfo) {
        if ($mod) {
            return $moduleinfo->name;
        }
        // Get module instance name.
        $report = get_coursemodule_from_instance($moduleinfo->name, $coursemoduleinfo->instance, $data->courseid);
        return $report->name;
    }
    return "";
}

/**
 * Get the course module current section.
 * @param int $courseid course id
 * @param int $modid coursemodule id
 * @return string|bool section name.
 */
function local_learningtools_get_mod_section($courseid, $modid) {
    global $DB;

    $sections = $DB->get_records('course_sections', ['course' => $courseid]);
    $sectionname = [];
    $sectionmod = [];
    if (!empty($sections)) {
        foreach ($sections as $key => $value) {
            $sequence = '';
            if (!empty($value->name)) {
                $sectionname[$value->id] = $value->name;
            } else {
                if ($value->section == 0) {
                    $sectionname[$value->id] = get_string('general', 'local_learningtools');
                } else {
                    $sectionname[$value->id] = get_string('topic', 'local_learningtools', $value->section);
                }
            }
            if ($value->sequence) {
                $sequence = explode(',', $value->sequence);
            }
            $sectionmod[$value->id] = isset($sequence) ? $sequence : '';
        }
    }
    if ($sectionname && $sectionmod) {
        foreach ($sectionmod as $key => $value) {
            if (!empty($value)) {
                if (is_numeric(array_search($modid, $value))) {
                    return $sectionname[$key];
                }
            }
        }
    }
    return '';
}

/**
 * Get list of available sub plugins.
 *
 * @return array $plugins List of available subplugins.
 */
function local_learningtools_get_subplugins() {
    $plugins = [];
    foreach (local_learningtools_get_enabled_tools() as $tool) {
        $classname = "\\ltool_{$tool->shortname}\\{$tool->shortname}";
        if (class_exists($classname)) {
            $plugins[$tool->shortname] = new $classname();
        }
    }
    return $plugins;
}

/**
 * The enabled tools in their sort order, read once per request.
 *
 * @return stdClass[] records of local_learningtools_products
 */
function local_learningtools_get_enabled_tools(): array {
    global $DB;
    $cache = cache::make_from_params(cache_store::MODE_REQUEST, 'local_learningtools', 'enabledtools');
    $tools = $cache->get('tools');
    if ($tools === false) {
        $tools = $DB->get_records('local_learningtools_products', ['status' => 1], 'sort');
        $cache->set('tools', $tools);
    }
    return $tools;
}

/**
 * Move a tool one place up or down in the order of the tools.
 *
 * Nothing happens when the tool is already the first (up) or the last (down) one.
 *
 * @param string $shortname tool short name
 * @param string $direction 'up' or 'down'
 * @return bool whether the tool was moved
 */
function local_learningtools_move_tool(string $shortname, string $direction): bool {
    global $DB;
    $tool = $DB->get_record('local_learningtools_products', ['shortname' => $shortname]);
    if (!$tool || !in_array($direction, ['up', 'down'], true)) {
        return false;
    }
    if ($direction === 'up') {
        $select = 'sort < :sort';
        $order = 'sort DESC';
    } else {
        $select = 'sort > :sort';
        $order = 'sort ASC';
    }
    $others = $DB->get_records_select('local_learningtools_products', $select, ['sort' => $tool->sort], $order, '*', 0, 1);
    $other = reset($others);
    if (!$other) {
        return false;
    }
    $DB->set_field('local_learningtools_products', 'sort', $other->sort, ['id' => $tool->id]);
    $DB->set_field('local_learningtools_products', 'sort', $tool->sort, ['id' => $other->id]);
    local_learningtools_reset_enabled_tools_cache();
    return true;
}

/**
 * Reset the per-request cache of the enabled tools (after enabling, disabling or reordering tools).
 *
 * @return void
 */
function local_learningtools_reset_enabled_tools_cache(): void {
    cache::make_from_params(cache_store::MODE_REQUEST, 'local_learningtools', 'enabledtools')->purge();
}

/**
 * The supported Learning Tools launcher positions.
 *
 * @return string[] List of valid position keys.
 */
function local_learningtools_get_button_positions() {
    return ['bottomright', 'bottomleft', 'drawer'];
}

/**
 * Get the configured Learning Tools launcher position.
 *
 * Falls back to the bottom-right floating button (the historical default) when the
 * setting is unset or holds an unexpected value.
 *
 * @return string One of bottomright|bottomleft|drawer.
 */
function local_learningtools_get_button_position() {
    $position = get_config('local_learningtools', 'buttonposition');
    if (!in_array($position, local_learningtools_get_button_positions(), true)) {
        return 'bottomright';
    }
    return $position;
}

/**
 * Map a launcher position to the CSS modifier class on the floating button container.
 *
 * @param string $position One of bottomright|bottomleft|drawer.
 * @return string The container modifier class ('' when no modifier is needed).
 */
function local_learningtools_get_fab_container_class($position) {
    return ($position === 'bottomleft') ? 'floating-button-left' : '';
}

/**
 * Whether the launcher is configured to use the navbar icon + drawer.
 *
 * @param string|null $position Position to test; reads the setting when null.
 * @return bool True when the drawer launcher should be used.
 */
function local_learningtools_is_drawer_mode($position = null) {
    if ($position === null) {
        $position = local_learningtools_get_button_position();
    }
    return $position === 'drawer';
}

/**
 * Whether the Learning Tools drawer should be shown to the current user on this page.
 *
 * The drawer obeys the same rules as the floating button: drawer mode must be selected, the
 * user must be a logged-in non-guest, the tools must be visible on this page, and at least one
 * tool must be usable by the user.
 *
 * @return bool True when the navbar icon + drawer should be rendered.
 */
function local_learningtools_drawer_should_show() {
    if (!local_learningtools_is_drawer_mode()) {
        return false;
    }
    if (!isloggedin() || isguestuser()) {
        return false;
    }
    if (!local_learningtools_tools_visible_on_page()) {
        return false;
    }
    return !empty(local_learningtools_get_drawer_tools());
}

/**
 * Get the subplugin tools the current user may use, in their configured sort order.
 *
 * Applies the same per-tool capability gate as the floating button
 * (ltool/<short>:create<short> against the system context for system-level tools).
 *
 * @return array Tool objects keyed by shortname.
 */
function local_learningtools_get_drawer_tools() {
    $tools = [];
    $context = context_system::instance();
    foreach (local_learningtools_get_subplugins() as $shortname => $toolobj) {
        $capability = 'ltool/' . $shortname . ':create' . $shortname;
        if ($toolobj->contextlevel == 'system' && !has_capability($capability, $context)) {
            continue;
        }
        if (!$toolobj->is_available()) {
            continue;
        }
        $tools[$shortname] = $toolobj;
    }
    return $tools;
}

/**
 * Render the Learning Tools navbar icon when the drawer launcher is enabled.
 *
 * Core calls this for every plugin via core_renderer::navbar_plugin_output().
 *
 * @param \renderer_base $renderer The core renderer.
 * @return string The navbar icon HTML, or '' when the drawer is not in use.
 */
function local_learningtools_render_navbar_output(\renderer_base $renderer) {
    if (!local_learningtools_drawer_should_show()) {
        return '';
    }
    // When only one tool is available, show that tool directly (like the floating button does)
    // instead of the generic drawer launcher - the drawer is not used.
    $tools = local_learningtools_get_drawer_tools();
    if (count($tools) === 1) {
        $tool = reset($tools);
        return $renderer->render_from_template('local_learningtools/navbar_single', [
            'tool' => $tool->render_template(),
        ]);
    }
    return $renderer->render_from_template('local_learningtools/navbar_icon', [
        'icon' => 'fa fa-magic',
    ]);
}

/**
 * Whether the Learning Tools launcher should be shown on the current page.
 *
 * Honors the admin visibility scope (everywhere / only courses / specific categories)
 * and the "disable on these module types" setting. Shared by the floating button and
 * the navbar drawer so both obey the same rules.
 *
 * @return bool True when the tools may be shown on this page.
 */
function local_learningtools_tools_visible_on_page() {
    global $PAGE, $SITE;
    // Visiblity of learningtools.
    $fabvisiablestatus = get_config('local_learningtools', 'fabbuttonvisible');
    if ($fabvisiablestatus == 'allcourses') {
        if (empty($PAGE->course->id) || ($PAGE->course->id == $SITE->id)) {
            return false;
        }
    } else if ($fabvisiablestatus == 'specificcate') {
        if (isset($PAGE->course->category) && !empty($PAGE->course->category)) {
            $visiblecategories = explode(",", get_config('local_learningtools', 'visiblecategories'));
            if (!in_array($PAGE->course->category, $visiblecategories)) {
                return false;
            }
        } else {
            return false;
        }
    }

    // Disable of activities.
    $disablemodstatus = get_config('local_learningtools', 'disablemod');
    if ($disablemodstatus != 0) {
        if (isset($PAGE->cm->module) && !empty($PAGE->cm->module)) {
            $visiblemods = explode(",", get_config('local_learningtools', 'disablemod'));
            if (in_array($PAGE->cm->module, $visiblemods)) {
                return false;
            }
        }
    }
    return true;
}

/**
 * Display fab button html.
 * @return string fab button html content.
 */
function local_learningtools_get_learningtools_info() {
    global $PAGE, $SITE, $USER;
    $content = '';
    // In drawer mode the launcher is a navbar icon + drawer, so no floating button is rendered.
    if (local_learningtools_is_drawer_mode()) {
        return '';
    }
    // Visibility of learningtools (scope + disabled modules).
    if (!local_learningtools_tools_visible_on_page()) {
        return '';
    }

    $contentinner = '';
    // Get list of ltool sub plugins.
    $subplugins = local_learningtools_get_subplugins();
    $context = context_system::instance();
    $stickytools = '';
    if (!empty($subplugins)) {
        foreach ($subplugins as $shortname => $toolobj) {
            if (!$toolobj->is_available()) {
                continue;
            }
            $capability = 'ltool/' . $toolobj->shortname . ':create' . $toolobj->shortname;
            if ($toolobj->contextlevel == 'system') {
                if (has_capability($capability, $context)) {
                    if (get_config('ltool_' . $toolobj->shortname, 'sticky')) {
                        $stickytools .= $toolobj->render_template();
                    } else if (get_config('local_learningtools', 'showactive')) {
                        if (method_exists($toolobj, 'tool_active_condition')) {
                            if ($activecondition = $toolobj->tool_active_condition()) {
                                $stickytools .= $activecondition;
                            } else {
                                $contentinner .= $toolobj->render_template();
                            }
                        }
                    } else {
                        $contentinner .= $toolobj->render_template();
                    }
                }
            } else {
                if (get_config('ltool_' . $toolobj->shortname, 'sticky')) {
                    $stickytools .= $toolobj->render_template();
                } else if (get_config('local_learningtools', 'showactive')) {
                    $activetool = $toolobj->render_template();
                    if (method_exists($toolobj, 'tool_active_condition')) {
                        if ($activecondition = $toolobj->tool_active_condition()) {
                            $stickytools .= $activecondition;
                            $activetool = '';
                        }
                    }
                    $contentinner .= $activetool;
                } else {
                    $contentinner .= $toolobj->render_template();
                }
            }
        }
    }
    $stickytoolstatus = local_learningtools_get_stickytool_status();
    $stickyclass = '';
    $fabiconclass = "fa fa-magic";
    if ($stickytoolstatus && !empty($stickytools)) {
        $fabiconclass = "fa fa-angle-double-up";
        $stickyclass = 'sticky-tool';
    }
    $fabbackiconcolor = get_config('local_learningtools', 'fabiconbackcolor');
    $fabiconcolor = get_config('local_learningtools', 'fabiconcolor');
    $positionclass = local_learningtools_get_fab_container_class(local_learningtools_get_button_position());
    $content .= html_writer::start_tag('div', ['class' => trim('learningtools-action-info ' . $positionclass)]);
    $content .= html_writer::start_tag('div', ['class' => "floating-button $stickyclass"]);
    $content .= html_writer::start_tag('div', ['class' => 'list-learningtools', 'id' => 'learningtools-list']);
    $content .= $contentinner;
    $content .= html_writer::end_tag('div');
    $content .= html_writer::start_tag('button', [
        'type' => 'button',
        'class' => 'btn btn-primary',
        'id' => 'tool-action-button',
        'style' => "background:$fabbackiconcolor;",
        'aria-label' => get_string('learningtools', 'local_learningtools'),
        'aria-controls' => 'learningtools-list',
        'aria-expanded' => 'false',
    ]);
    $content .= html_writer::start_tag('i', [
        'class' => $fabiconclass,
        'style' => "color:$fabiconcolor;",
        'aria-hidden' => 'true',
    ]);
    $content .= html_writer::end_tag('i');
    $content .= html_writer::end_tag("button");
        $content .= html_writer::start_tag('div', ['class' => 'sticky-tools-list']);
        $content .= $stickytools;
        $content .= html_writer::end_tag('div');
    $content .= html_writer::end_tag('div');
    $content .= html_writer::end_tag('div');
    return $content;
}

/**
 * Get sticky tools.
 * @return void
 */
function local_learningtools_get_stickytool_status() {
    $subplugins = local_learningtools_get_subplugins();
    $stickystatus = false;
    if (!empty($subplugins)) {
        foreach ($subplugins as $shortname => $toolobj) {
            $capability = 'ltool/' . $toolobj->shortname . ':create' . $toolobj->shortname;
            if ($toolobj->contextlevel == 'system') {
                if (has_capability($capability, context_system::instance())) {
                    if (
                        get_config('ltool_' . $toolobj->shortname, 'sticky') ||
                        get_config('local_learningtools', 'showactive')
                    ) {
                        $stickystatus = true;
                    }
                }
            } else {
                if (
                    get_config('ltool_' . $toolobj->shortname, 'sticky') ||
                    get_config('local_learningtools', 'showactive')
                ) {
                    $stickystatus = true;
                }
            }
        }
    }
    return $stickystatus;
}

/**
 * SQL returning the ids of the learners (students) of a course: users enrolled with
 * local/learningtools:studentcontroller.
 *
 * @param int $courseid course id
 * @return array [sql selecting the column id, params]
 */
function local_learningtools_get_students_sql(int $courseid): array {
    $coursecontext = context_course::instance($courseid);
    return get_enrolled_sql($coursecontext, 'local/learningtools:studentcontroller');
}

/**
 * Get the students in course.
 * @param int $courseid course id
 * @return int[] students user ids.
 */
function local_learningtools_get_students_incourse($courseid) {
    global $DB;
    [$sql, $params] = local_learningtools_get_students_sql((int) $courseid);
    return array_map('intval', $DB->get_fieldset_sql($sql, $params));
}

/**
 * Whether a user is a learner (student) of a course, as in local_learningtools_get_students_incourse().
 *
 * @param int $userid user id
 * @param int $courseid course id
 * @return bool
 */
function local_learningtools_is_student_incourse(int $userid, int $courseid): bool {
    return is_enrolled(context_course::instance($courseid), $userid, 'local/learningtools:studentcontroller');
}

/**
 * Find the logged in user is assigned into any relative roles to the shared user.
 * @param int $childuserid userid
 * @param string $capability
 * @return object|bool
 */
function local_learningtools_is_parentforchild(int $childuserid, string $capability = '') {
    global $USER;
    $usercontext = \context_user::instance($childuserid); // USER - child id.
    $usercontextroles = get_user_roles($usercontext, $USER->id); // Loggedin - parent.
    if (!empty($capability)) {
        return local_learningtools_has_viewtool_capability_role($usercontextroles, $capability);
    }
    return (!empty($usercontextroles)) ? $usercontextroles : false;
}

/**
 * Check the tool capability for parents.
 * @param array $assignedroles list of the roles.
 * @param string $capability acces capability.
 * @return bool stauts
 */
function local_learningtools_has_viewtool_capability_role($assignedroles, string $capability) {
    $roles = [];
    if (empty($assignedroles)) {
        return false;
    }
    foreach ($assignedroles as $assignid => $role) {
        $roles[] = $role->roleid;
    }
    $roleshascaps = get_roles_with_capability($capability);
    $result = array_intersect($roles, array_keys($roleshascaps));
    return !empty($result) ? true : false;
}

/**
 * Get the tool instance view url.
 * @param object $row list of the tool record
 * @return string view html
 */
function local_learningtools_get_instance_tool_view_url($row) {
    global $OUTPUT;
    $data = local_learningtools_check_instanceof_block($row);
    if (!isset($data->instance)) {
        return '';
    }
    if ($data->instance == 'course') {
        $courseurl = new moodle_url('/course/view.php', ['id' => $data->courseid]);
        $viewurl = $OUTPUT->single_button($courseurl, get_string('viewcourse', 'local_learningtools'), 'get');
    } else {
        // Records stored before page urls were validated may hold any url: only link local ones.
        $pageurl = local_learningtools_clean_pageurl($row->pageurl);
        if ($pageurl === '') {
            return '';
        }
        if ($data->instance == 'mod') {
            $buttonstr = ($row->itemtype == 'chapter') ? 'viewchapter' : 'viewactivity';
        } else {
            $buttonstr = 'viewpage';
        }
        $viewurl = $OUTPUT->single_button(new moodle_url($pageurl), get_string($buttonstr, 'local_learningtools'), 'get');
    }
    return $viewurl;
}

/**
 * Get the event level course id.
 * @param object $context context object
 * @param int $courseid related course id
 * @return string view html
 */
function local_learningtools_get_eventlevel_courseid($context, $courseid) {
    $course = 0;
    if ($context->contextlevel == CONTEXT_COURSE || $context->contextlevel == CONTEXT_MODULE) {
        return $courseid;
    } else {
        return $course;
    }
}

/**
 * Add the learningtools in db.
 * @param string $plugin plugin name
 * @return void
 */
function local_learningtools_add_learningtools_plugin($plugin) {
    global $DB;
    $strpluginname = get_string('pluginname', 'ltool_' . $plugin);
    if (!$DB->record_exists('local_learningtools_products', ['shortname' => $plugin])) {
        $existrecords = $DB->get_records('local_learningtools_products', null);
        $maxrecord = $DB->get_record_sql('SELECT MAX(sort) AS value FROM {local_learningtools_products}', null);
        $sortval = !empty($existrecords) ? $maxrecord->value + 1 : 1;
        $record = new stdClass();
        $record->shortname = $plugin;
        $record->name = $strpluginname;
        $record->status = 1;
        $record->sort = $sortval;
        $record->timecreated = time();
        $DB->insert_record('local_learningtools_products', $record);
        local_learningtools_reset_enabled_tools_cache();
    }
}

/**
 * Remove the learningtools in db.
 * @param string $plugin ltool plugin shortname
 * @return void
 */
function local_learningtools_delete_ltool_table($plugin) {
    global $DB;
    if ($DB->record_exists('local_learningtools_products', ['shortname' => $plugin])) {
        $DB->delete_records('local_learningtools_products', ['shortname' => $plugin]);
        local_learningtools_reset_enabled_tools_cache();
    }
}

/**
 * Clean the assignment page userlist id.
 * @param string $pageurl pageurl
 * @param object $cm course module id.
 * @return string pageurl
 */
function local_learningtools_clean_mod_assign_userlistid($pageurl, $cm) {
    if (!empty($cm->id)) {
        $data = new stdClass();
        $data->coursemodule = $cm->id;
        $modname = local_learningtools_get_module_name($data, true);
        if ($modname == 'assign') {
            // Keep the port and path of the site url, which the page url must keep to stay a local url.
            $url = new moodle_url($pageurl);
            $url->remove_params('useridlistid');
            return $url->out(false);
        } else {
            return $pageurl;
        }
    } else {
        return $pageurl;
    }
}

/**
 * Can access the Course tool for current page.
 *
 * @return void
 */
function local_learningtools_can_visible_tool_incourse() {
    global $SITE, $PAGE, $USER;
    $access = false;
    if (!empty($PAGE->course->id) && $PAGE->course->id != $SITE->id) {
        if (can_access_course($PAGE->course, $USER, '', true)) {
            $access = true;
        }
    }
    return $access;
}

/**
 * Add Learning Tools to the course secondary navigation.
 *
 * @param navigation_node $navigation The navigation node to extend
 * @param stdClass $course The course object
 * @param context $context The course context
 */
function local_learningtools_extend_navigation_course($navigation, $course, $context) {
    if (isloggedin() && !isguestuser()) {
        $url = new moodle_url('/local/learningtools/ltool/note/view.php', ['id' => $course->id]);
        $navigation->add(
            get_string('notes', 'local_learningtools'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'ltool_notes',
            new pix_icon('i/learningtools', get_string('learningtools', 'local_learningtools'))
        );
    }
}

/**
 * The classes of a select menu: Bootstrap 4 (Moodle 4.x) needs custom-select, Moodle 5 flags it as deprecated.
 *
 * @param bool $small the small variant
 * @return string
 */
function local_learningtools_select_class(bool $small = false): string {
    global $CFG;
    $classes = ($CFG->branch < 500) ? ['custom-select', 'form-select'] : ['form-select'];
    if ($small) {
        $classes = array_merge($classes, ($CFG->branch < 500) ? ['custom-select-sm', 'form-select-sm'] : ['form-select-sm']);
    }
    return implode(' ', $classes);
}

/**
 * A short relative time, e.g. "3 days ago".
 *
 * @param int $timestamp the time
 * @param int|null $now the current time (for tests)
 * @return string
 */
function local_learningtools_relative_time(int $timestamp, ?int $now = null): string {
    $diff = max(0, ($now ?? time()) - $timestamp);
    $units = [
        ['seconds' => YEARSECS, 'one' => 'yearago', 'many' => 'yearsago'],
        ['seconds' => 30 * DAYSECS, 'one' => 'monthago', 'many' => 'monthsago'],
        ['seconds' => WEEKSECS, 'one' => 'weekago', 'many' => 'weeksago'],
        ['seconds' => DAYSECS, 'one' => 'dayago', 'many' => 'daysago'],
        ['seconds' => HOURSECS, 'one' => 'hourago', 'many' => 'hoursago'],
        ['seconds' => MINSECS, 'one' => 'minuteago', 'many' => 'minutesago'],
    ];
    foreach ($units as $unit) {
        if ($diff >= $unit['seconds']) {
            $count = (int) floor($diff / $unit['seconds']);
            return get_string($count == 1 ? $unit['one'] : $unit['many'], 'local_learningtools', $count);
        }
    }
    return get_string($diff == 1 ? 'secondago' : 'secondsago', 'local_learningtools', $diff);
}
