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

namespace local_learningtools;

use context_course;
use context_system;
use context_user;
use html_writer;
use moodle_url;
use stdClass;

/**
 * Shared parts of the notes and bookmarks overview pages ("My learning tools").
 *
 * @package   local_learningtools
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview {
    /** @var int Records shown per page. */
    const PERPAGE = 25;

    /** @var string[] The tools that have an overview page, with their page setting. */
    const TOOLS = ['note' => 'notespage', 'bookmarks' => 'bookmarkspage'];

    /** @var array Course module info per course id, null when the course is gone. */
    protected static $modinfo = [];

    /**
     * The capabilities of a tool's overview page.
     *
     * @param string $tool note or bookmarks
     * @return string[] view, viewown, manage and manageown capability names
     */
    public static function capabilities(string $tool): array {
        $suffix = ($tool === 'note') ? 'note' : 'bookmarks';
        return [
            'view' => "ltool/$tool:view$suffix",
            'viewown' => "ltool/$tool:viewown$suffix",
            'manage' => "ltool/$tool:manage$suffix",
            'manageown' => "ltool/$tool:manageown$suffix",
        ];
    }

    /**
     * Whether the learners' own overview page of a tool is enabled (setting, default on).
     *
     * @param string $tool note or bookmarks
     * @return bool
     */
    public static function page_enabled(string $tool): bool {
        $value = get_config('ltool_' . $tool, self::TOOLS[$tool]);
        return $value === false || !empty($value);
    }

    /**
     * Whether a tool is enabled in the Learning Tools list.
     *
     * @param string $tool note or bookmarks
     * @return bool
     */
    public static function tool_enabled(string $tool): bool {
        global $DB;
        if (!\core_component::get_component_directory('ltool_' . $tool)) {
            return false;
        }
        return !empty($DB->get_field('local_learningtools_products', 'status', ['shortname' => $tool]));
    }

    /**
     * Who and what an overview page lists, and the context its capabilities are checked in.
     *
     * The url parameters are the ones the profile links use: none (own records), courseid (all students of a
     * course, or the own records of that course with userid of the current user), userid (a child's records,
     * optionally of one course) and courseid + userid + teacher (a student's records of a course).
     *
     * @param string $tool note or bookmarks
     * @param int $courseid course of the list
     * @param int $childid user whose records are listed
     * @param bool $teacher the teacher's view of a student in the course
     * @return stdClass own, userid (0 for all students of the course), courseid, teacher, context, viewcap,
     *                  managecap and params (the url parameters that keep this scope)
     */
    public static function get_scope(string $tool, int $courseid, int $childid, bool $teacher): stdClass {
        global $USER;
        $caps = self::capabilities($tool);
        $scope = (object) [
            'tool' => $tool,
            'own' => false,
            'userid' => $childid,
            'courseid' => $courseid,
            'teacher' => $teacher,
            'context' => context_system::instance(),
            'viewcap' => $caps['view'],
            'managecap' => $caps['manage'],
            'params' => [],
        ];
        if ($courseid && !$childid) {
            $scope->context = context_course::instance($courseid);
            $scope->params = ['courseid' => $courseid];
        } else if ($childid && $teacher) {
            $scope->context = context_course::instance($courseid);
            $scope->params = ['courseid' => $courseid, 'userid' => $childid, 'teacher' => 1];
        } else if ($childid && $childid != $USER->id) {
            $scope->context = context_user::instance($childid);
            $scope->params = array_filter(['courseid' => $courseid, 'userid' => $childid]);
        } else {
            $scope->own = true;
            $scope->userid = $USER->id;
            $scope->viewcap = $caps['viewown'];
            $scope->managecap = $caps['manageown'];
            $scope->params = $courseid ? ['courseid' => $courseid, 'userid' => $USER->id] : [];
        }
        return $scope;
    }

    /**
     * Whether the current user may view the list of a scope.
     *
     * @param stdClass $scope from get_scope()
     * @return bool
     */
    public static function can_view(stdClass $scope): bool {
        return has_capability($scope->viewcap, $scope->context) && self::learner_allowed($scope, $scope->viewcap);
    }

    /**
     * Whether the current user may edit and delete the records of a scope.
     *
     * @param stdClass $scope from get_scope()
     * @return bool
     */
    public static function can_manage(stdClass $scope): bool {
        return has_capability($scope->managecap, $scope->context) && self::learner_allowed($scope, $scope->managecap);
    }

    /**
     * Require the capability to view the list of a scope.
     *
     * @param stdClass $scope from get_scope()
     * @return void
     */
    public static function require_view(stdClass $scope): void {
        require_capability($scope->viewcap, $scope->context);
        if (!self::learner_allowed($scope, $scope->viewcap)) {
            throw new \required_capability_exception($scope->context, $scope->viewcap, 'nopermissions', '');
        }
    }

    /**
     * Require the capability to edit and delete the records of a scope.
     *
     * @param stdClass $scope from get_scope()
     * @return void
     */
    public static function require_manage(stdClass $scope): void {
        require_capability($scope->managecap, $scope->context);
        if (!self::learner_allowed($scope, $scope->managecap)) {
            throw new \required_capability_exception($scope->context, $scope->managecap, 'nopermissions', '');
        }
    }

    /**
     * In the teacher's view of a user in a course, the user must be a learner of the course
     * (unless the capability is given above the course, as for managers).
     *
     * @param stdClass $scope from get_scope()
     * @param string $capability view or manage capability
     * @return bool
     */
    protected static function learner_allowed(stdClass $scope, string $capability): bool {
        if ($scope->own || !$scope->teacher || !$scope->userid || !$scope->courseid) {
            return true;
        }
        return local_learningtools_can_access_learner($capability, (int) $scope->userid, (int) $scope->courseid);
    }

    /**
     * The SQL condition limiting the records to a scope.
     *
     * @param stdClass $scope from get_scope()
     * @param string $alias table alias of the tool records
     * @return array sql and params
     */
    public static function scope_sql(stdClass $scope, string $alias): array {
        $params = [];
        if ($scope->userid) {
            $sql = "$alias.userid = :scopeuserid";
            $params['scopeuserid'] = $scope->userid;
        } else {
            // The learners of the course, joined as SQL (no IN list of all ids for large courses).
            [$studentsql, $params] = local_learningtools_get_students_sql($scope->courseid);
            $sql = "$alias.userid IN ($studentsql)";
        }
        if ($scope->courseid) {
            $sql .= " AND $alias.course = :scopecourse";
            $params['scopecourse'] = $scope->courseid;
        }
        return [$sql, $params];
    }

    /**
     * The SQL condition of the search and course filters.
     *
     * @param string $alias table alias of the tool records
     * @param string $search search text
     * @param int $courseid course filter
     * @param string[] $fields searched text fields (with alias), besides the page title and the course name
     * @return array sql (empty or starting with AND) and params
     */
    public static function filter_sql(string $alias, string $search, int $courseid, array $fields = []): array {
        global $DB;
        $sql = '';
        $params = [];
        if ($courseid) {
            $sql .= " AND $alias.course = :filtercourse";
            $params['filtercourse'] = $courseid;
        }
        $search = trim($search);
        if ($search !== '') {
            $likes = [];
            $fields = array_merge($fields, ["$alias.pagetitle", 'c.fullname']);
            foreach ($fields as $index => $field) {
                $likes[] = $DB->sql_like($field, ':search' . $index, false, false);
                $params['search' . $index] = '%' . $DB->sql_like_escape($search) . '%';
            }
            $sql .= ' AND (' . implode(' OR ', $likes) . ')';
        }
        return [$sql, $params];
    }

    /**
     * The courses that records of a scope belong to, as options of the course filter.
     *
     * @param string $table tool records table
     * @param stdClass $scope from get_scope()
     * @param int $selected selected course id
     * @return array id, name and selected of each course, sorted by name
     */
    public static function course_options(string $table, stdClass $scope, int $selected): array {
        global $DB;
        [$scopesql, $params] = self::scope_sql($scope, 't');
        $params['siteid'] = SITEID;
        $courses = $DB->get_records_sql(
            "SELECT DISTINCT c.id, c.fullname
               FROM {{$table}} t
               JOIN {course} c ON c.id = t.course
              WHERE $scopesql AND t.course <> :siteid",
            $params
        );
        $options = [];
        foreach ($courses as $course) {
            $options[] = [
                'id' => $course->id,
                'name' => format_string($course->fullname, true, ['context' => context_course::instance($course->id)]),
                'selected' => $course->id == $selected,
            ];
        }
        \core_collator::asort_array_of_arrays_by_key($options, 'name');
        return array_values($options);
    }

    /**
     * Where a record (note or bookmark) was made: its name, link, icon, course and section.
     *
     * The name comes from the course module, chapter, section or course; the stored page title is only used
     * for other pages (e.g. the dashboard), without the site name.
     *
     * @param stdClass $record tool record
     * @return array name, url, icon (html), course, section and activity (the activity of a chapter)
     */
    public static function get_location(stdClass $record): array {
        global $OUTPUT;
        $location = ['name' => '', 'url' => '', 'icon' => '', 'course' => '', 'section' => '', 'activity' => ''];
        $pageurl = local_learningtools_clean_pageurl($record->pageurl);
        $modinfo = null;
        if (
            !empty($record->course) && $record->course != SITEID &&
            in_array($record->contextlevel, [CONTEXT_COURSE, CONTEXT_MODULE])
        ) {
            $modinfo = self::get_modinfo($record->course);
        }
        if ($modinfo) {
            $course = $modinfo->get_course();
            $coursecontext = context_course::instance($course->id);
            $location['course'] = format_string($course->fullname, true, ['context' => $coursecontext]);
        }
        if ($modinfo && $record->contextlevel == CONTEXT_MODULE) {
            $cm = $modinfo->cms[$record->coursemodule] ?? null;
            if ($cm) {
                $location['name'] = $cm->get_formatted_name();
                $location['icon'] = html_writer::img($cm->get_icon_url()->out(false), '', [
                    'class' => 'icon activityicon', 'aria-hidden' => 'true',
                ]);
                $location['section'] = get_section_name($course, $cm->sectionnum);
                $location['url'] = $pageurl ?: ($cm->url ? $cm->url->out(false) : '');
                if ($record->itemtype == 'chapter') {
                    $chapter = local_learningtools_get_chapter_title($record->itemid, $cm->id);
                    if ($chapter !== '') {
                        $location['activity'] = $location['name'];
                        $location['name'] = format_string($chapter, true, ['context' => $cm->context]);
                    }
                }
            }
        } else if ($modinfo && $record->contextlevel == CONTEXT_COURSE) {
            $location['name'] = $location['course'];
            $location['icon'] = $OUTPUT->pix_icon('i/course', '');
            $location['url'] = $pageurl ?: (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
            // A note or bookmark of a section page belongs to the section.
            if ($pageurl && strpos((string) $record->pagetype, 'course-view-section-') === 0) {
                $sectionid = (int) (new moodle_url($pageurl))->get_param('id');
                $section = $sectionid ? $modinfo->get_section_info_by_id($sectionid) : null;
                if ($section) {
                    $location['name'] = get_section_name($course, $section);
                    $location['icon'] = $OUTPUT->pix_icon('i/section', '');
                }
            }
        }
        if ($location['name'] === '') {
            $location['name'] = self::clean_pagetitle((string) $record->pagetitle);
            $location['icon'] = $OUTPUT->pix_icon(strpos((string) $record->pagetype, 'my-') === 0 ? 'i/dashboard' : 'i/home', '');
            $location['url'] = $pageurl;
        }
        return $location;
    }

    /**
     * The course module info of a course, cached for the request.
     *
     * @param int $courseid course id
     * @return \course_modinfo|null null when the course does not exist any more
     */
    protected static function get_modinfo(int $courseid): ?\course_modinfo {
        global $DB;
        if (!array_key_exists($courseid, self::$modinfo)) {
            self::$modinfo[$courseid] = $DB->record_exists('course', ['id' => $courseid]) ? get_fast_modinfo($courseid) : null;
        }
        return self::$modinfo[$courseid];
    }

    /**
     * Forget the cached course module info (after course changes, e.g. in tests).
     */
    public static function reset_caches(): void {
        self::$modinfo = [];
    }

    /**
     * A stored page title without the site name and the empty parts the browser title leaves.
     *
     * @param string $title e.g. "Dashboard | Acceptance test site |"
     * @return string e.g. "Dashboard"
     */
    public static function clean_pagetitle(string $title): string {
        global $SITE;
        $sitenames = [
            trim($SITE->fullname),
            trim($SITE->shortname),
            format_string($SITE->fullname, true, ['context' => context_system::instance()]),
            format_string($SITE->shortname, true, ['context' => context_system::instance()]),
        ];
        // Moodle builds page titles from the most specific part on ("General settings | Learning Tools |
        // Local plugins | Plugins | Administration | Site"): the first part that is not the site is the page.
        foreach (explode('|', html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8')) as $part) {
            $part = trim($part);
            if ($part !== '' && !in_array($part, $sitenames, true)) {
                return $part;
            }
        }
        return get_string('page');
    }

    /**
     * The count line under the heading, e.g. "8 notes in 2 courses".
     *
     * @param string $items the counted items, e.g. "8 notes"
     * @param int $courses number of courses, 0 to leave them out
     * @return string
     */
    public static function count_line(string $items, int $courses): string {
        if ($courses == 1) {
            return get_string('countincourse', 'local_learningtools', $items);
        }
        if ($courses > 1) {
            return get_string('countincourses', 'local_learningtools', ['items' => $items, 'courses' => $courses]);
        }
        return $items;
    }

    /** @var string[] Sort orders of the overview lists. */
    public const SORTS = ['newest', 'oldest', 'course'];

    /**
     * A sort order or grouping of an overview list: chosen now (and then remembered), remembered, or the default.
     *
     * The user's choice is kept in the user preference ltool_{tool}_{name}, e.g. ltool_note_sort.
     *
     * @param string $tool note or bookmarks
     * @param string $name url parameter and preference suffix: sort or group
     * @param string[] $allowed allowed values, the first is the fallback
     * @param string $default default value, e.g. from the admin setting
     * @return string
     */
    public static function get_remembered_option(string $tool, string $name, array $allowed, string $default): string {
        $preference = 'ltool_' . $tool . '_' . $name;
        $value = optional_param($name, '', PARAM_ALPHA);
        if (in_array($value, $allowed, true)) {
            if (get_user_preferences($preference) !== $value) {
                set_user_preference($preference, $value);
            }
            return $value;
        }
        $value = get_user_preferences($preference);
        if (in_array($value, $allowed, true)) {
            return $value;
        }
        return in_array($default, $allowed, true) ? $default : reset($allowed);
    }

    /**
     * The admin's default sort order of an overview list.
     *
     * @param string $tool note or bookmarks
     * @return string
     */
    public static function get_default_sort(string $tool): string {
        $sort = (string) get_config('ltool_' . $tool, 'defaultsort');
        return in_array($sort, self::SORTS, true) ? $sort : 'newest';
    }

    /**
     * Admin setting choices of the default sort order.
     *
     * @return array
     */
    public static function get_sort_choices(): array {
        $choices = [];
        foreach (self::SORTS as $value) {
            $choices[$value] = get_string('sort' . $value, 'local_learningtools');
        }
        return $choices;
    }

    /**
     * Template context of the select options of the sort menu.
     *
     * @param string $sort selected sort
     * @return array
     */
    public static function sort_options(string $sort): array {
        $options = [];
        foreach (self::SORTS as $value) {
            $options[] = [
                'value' => $value,
                'name' => get_string('sort' . $value, 'local_learningtools'),
                'selected' => $value === $sort,
            ];
        }
        return $options;
    }

    /**
     * Sets up the page: layout, title, heading, breadcrumb and context.
     *
     * Own and parent views are system context pages, so no user profile header is shown; course views are
     * course pages.
     *
     * @param stdClass $scope from get_scope()
     * @param moodle_url $url page url
     * @param string $title the list title, e.g. "My notes"
     */
    public static function setup_page(stdClass $scope, moodle_url $url, string $title): void {
        global $PAGE, $SITE;
        $PAGE->set_url($url);
        $PAGE->set_pagelayout('standard');
        if ($scope->courseid) {
            $course = get_course($scope->courseid);
            $PAGE->set_course($course);
            $PAGE->set_context(context_course::instance($course->id));
            $PAGE->set_heading(format_string($course->fullname, true, ['context' => $PAGE->context]));
            $PAGE->set_title($title . ' | ' . format_string($course->shortname, true, ['context' => $PAGE->context]));
        } else {
            $PAGE->set_context(context_system::instance());
            // The list is the page: its title ("My notes") is the page heading.
            $PAGE->set_heading($title);
            $PAGE->set_title($title);
        }
        if ($scope->own && !$scope->courseid) {
            $PAGE->navbar->add(get_string('profile'), new moodle_url('/user/profile.php'));
        } else if (!$scope->own && $scope->userid && !$scope->courseid) {
            $PAGE->navbar->add(
                fullname(\core_user::get_user($scope->userid)),
                new moodle_url('/user/profile.php', ['id' => $scope->userid])
            );
        }
        $PAGE->navbar->add($title, $url);
    }

    /**
     * Renders the notice shown on a learner's own overview page when that page is disabled.
     *
     * @param string $message the notice
     * @return string html
     */
    public static function disabled_notice(string $message): string {
        global $OUTPUT;
        return $OUTPUT->notification($message, \core\output\notification::NOTIFY_INFO, false) .
            $OUTPUT->continue_button(new moodle_url('/user/profile.php'));
    }
}
