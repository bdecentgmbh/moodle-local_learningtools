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

namespace local_learningtools\output;

use local_learningtools\overview;
use moodle_url;
use renderer_base;
use stdClass;

/**
 * A list of an overview page ("My notes", "My bookmarks"): toolbar, grouped items, paging and empty state.
 *
 * Filtering, sorting, grouping and paging happen on the server from the url parameters, so the page works
 * without JavaScript.
 *
 * @package   local_learningtools
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class overview_list implements \renderable, \templatable {
    /** @var stdClass The scope, from overview::get_scope(). */
    protected $scope;

    /** @var string Search text. */
    protected $search;

    /** @var int Course filter. */
    protected $courseid;

    /** @var string Sort: newest, oldest or course. */
    protected $sort;

    /** @var string Grouping: date, course or none. */
    protected $group;

    /** @var int Current page. */
    protected $page;

    /** @var int Items per page. */
    protected $perpage;

    /** @var bool The print view: every item, without actions. */
    protected $print;

    /** @var int|null Number of matching items. */
    protected $total = null;

    /** @var int Number of courses of the matching items. */
    protected $coursecount = 0;

    /**
     * Constructor.
     *
     * @param stdClass $scope from overview::get_scope()
     * @param array $filters search, courseid, sort, group, page and perpage
     * @param bool $print the print view
     */
    public function __construct(stdClass $scope, array $filters = [], bool $print = false) {
        $this->scope = $scope;
        $this->search = trim((string) ($filters['search'] ?? ''));
        // Course views are limited to their course already.
        $this->courseid = $scope->courseid ? 0 : (int) ($filters['courseid'] ?? 0);
        $sort = $filters['sort'] ?? 'newest';
        $this->sort = in_array($sort, ['newest', 'oldest', 'course']) ? $sort : 'newest';
        $groupings = $this->get_groupings();
        $group = $filters['group'] ?? '';
        $this->group = $groupings ? (in_array($group, $groupings) ? $group : reset($groupings)) : 'none';
        $this->page = max(0, (int) ($filters['page'] ?? 0));
        $this->perpage = max(1, (int) ($filters['perpage'] ?? overview::PERPAGE));
        $this->print = $print;
    }

    /**
     * The tool: note or bookmarks.
     *
     * @return string
     */
    abstract protected function get_tool(): string;

    /**
     * The table of the tool records.
     *
     * @return string
     */
    abstract protected function get_table(): string;

    /**
     * The title of the list of a scope, e.g. "My notes".
     *
     * @param stdClass $scope from overview::get_scope()
     * @return string
     */
    abstract public static function get_title(stdClass $scope): string;

    /**
     * The counted items, e.g. "8 notes".
     *
     * @param int $count number of items
     * @return string
     */
    abstract protected function get_count_string(int $count): string;

    /**
     * The tool strings of the toolbar and the empty states.
     *
     * @return array search, empty, emptyhint and notfound
     */
    abstract protected function get_strings(): array;

    /**
     * The template context of one item, besides name, url, icon and meta.
     *
     * @param stdClass $record tool record
     * @param array $location from overview::get_location()
     * @param renderer_base $output renderer
     * @return array
     */
    abstract protected function export_item(stdClass $record, array $location, renderer_base $output): array;

    /**
     * The groupings the list supports, the default first. None by default.
     *
     * @return string[]
     */
    protected function get_groupings(): array {
        return [];
    }

    /**
     * Text fields of the tool records the search looks in, besides the page title and the course name.
     *
     * @return string[] fields with the alias t
     */
    protected function get_search_fields(): array {
        return [];
    }

    /**
     * The heading of a day of items.
     *
     * @param int $day midnight of the day in the user's timezone
     * @return string
     */
    protected function get_day_heading(int $day): string {
        return userdate($day, get_string('strftimedaydate', 'langconfig'));
    }

    /**
     * The url parameters of the filters that differ from the defaults.
     *
     * @return array
     */
    public function get_filter_params(): array {
        $params = [];
        if ($this->search !== '') {
            $params['search'] = $this->search;
        }
        if ($this->courseid) {
            $params['selectcourse'] = $this->courseid;
        }
        if ($this->sort !== 'newest') {
            $params['sort'] = $this->sort;
        }
        $groupings = $this->get_groupings();
        if ($groupings && $this->group !== reset($groupings)) {
            $params['group'] = $this->group;
        }
        return $params;
    }

    /**
     * The url of the list with its scope and filters.
     *
     * @param array $extra more parameters
     * @return moodle_url
     */
    public function get_url(array $extra = []): moodle_url {
        $params = $this->scope->params + $this->get_filter_params();
        if ($this->page) {
            $params['page'] = $this->page;
        }
        return new moodle_url('/local/learningtools/ltool/' . $this->get_tool() . '/list.php', array_merge($params, $extra));
    }

    /**
     * The FROM and WHERE part of the queries, and its parameters.
     *
     * @return array sql and params
     */
    protected function get_sql(): array {
        [$scopesql, $params] = overview::scope_sql($this->scope, 't');
        [$filtersql, $filterparams] = overview::filter_sql('t', $this->search, $this->courseid, $this->get_search_fields());
        $params = array_merge($params, $filterparams, ['joinsiteid' => SITEID]);
        $where = "$scopesql $filtersql";
        if ($this->print) {
            $where .= ' AND t.printstatus = 0';
        }
        $sql = "FROM {{$this->get_table()}} t
           LEFT JOIN {course} c ON c.id = t.course AND c.id <> :joinsiteid
               WHERE $where";
        return [$sql, $params];
    }

    /**
     * Number of matching items.
     *
     * @return int
     */
    public function get_total(): int {
        global $DB;
        if ($this->total === null) {
            [$sql, $params] = $this->get_sql();
            $counts = $DB->get_record_sql("SELECT COUNT(1) AS total, COUNT(DISTINCT c.id) AS courses $sql", $params);
            $this->total = (int) $counts->total;
            $this->coursecount = (int) $counts->courses;
        }
        return $this->total;
    }

    /**
     * The matching records of the current page, in list order.
     *
     * @return stdClass[]
     */
    public function get_records(): array {
        global $DB;
        [$sql, $params] = $this->get_sql();
        $direction = ($this->sort === 'oldest') ? 'ASC' : 'DESC';
        if ($this->group === 'course' || ($this->sort === 'course' && $this->group !== 'date')) {
            // Courses by name, then pages outside courses.
            $order = "CASE WHEN c.id IS NULL THEN 1 ELSE 0 END, c.fullname, t.course, t.timecreated $direction, t.id $direction";
        } else {
            $order = "t.timecreated $direction, t.id $direction";
        }
        $from = $this->print ? 0 : $this->page * $this->perpage;
        $limit = $this->print ? 0 : $this->perpage;
        return array_values($DB->get_records_sql(
            "SELECT t.*, c.fullname AS coursefullname $sql ORDER BY $order",
            $params,
            $from,
            $limit
        ));
    }

    /**
     * The items of the current page in their groups.
     *
     * @param renderer_base $output renderer
     * @return array groups with heading and items
     */
    public function get_groups(renderer_base $output): array {
        $groups = [];
        $records = $this->get_records();
        $authors = [];
        if (!$this->scope->userid) {
            $userids = array_unique(array_column($records, 'userid'));
            $authors = $userids ? \core_user::get_users_by_id($userids) : [];
        }
        foreach ($records as $record) {
            $location = overview::get_location($record);
            if ($this->group === 'date') {
                $key = usergetmidnight($record->timecreated);
                $heading = $this->get_day_heading($key);
                $timeformat = get_string('strftimetime', 'langconfig');
            } else if ($this->group === 'course') {
                $key = $location['course'] !== '' ? 'c' . $record->course : 'site';
                $heading = $location['course'] !== '' ? $location['course'] : get_string('sitepages', 'local_learningtools');
                $timeformat = get_string('strftimedatetimeshort', 'langconfig');
            } else {
                $key = 'all';
                $heading = '';
                $timeformat = get_string('strftimedatetimeshort', 'langconfig');
            }
            $meta = [];
            if (isset($authors[$record->userid])) {
                $meta[] = fullname($authors[$record->userid]);
            }
            if (
                $this->group !== 'course' && !$this->scope->courseid && $location['course'] !== '' &&
                    $location['course'] !== $location['name']
            ) {
                $meta[] = $location['course'];
            }
            foreach (['section', 'activity'] as $part) {
                if ($location[$part] !== '' && $location[$part] !== $location['name']) {
                    $meta[] = $location[$part];
                }
            }
            $item = [
                'id' => $record->id,
                'name' => $location['name'],
                'url' => $location['url'],
                'icon' => $location['icon'],
                'coursename' => $location['course'],
                'meta' => $meta,
                'time' => userdate($record->timecreated, $timeformat),
                'datetime' => date('c', $record->timecreated),
            ];
            $item = array_merge($item, $this->export_item($record, $location, $output));
            if (!isset($groups[$key])) {
                $groups[$key] = ['heading' => $heading, 'hasheading' => $heading !== '', 'items' => []];
            }
            $groups[$key]['items'][] = $item;
        }
        foreach ($groups as $key => $group) {
            // Within a day, sort by course when asked to.
            if ($this->group === 'date' && $this->sort === 'course') {
                \core_collator::asort_array_of_arrays_by_key($group['items'], 'coursename');
            }
            $items = [];
            foreach (array_values($group['items']) as $item) {
                $item['metatext'] = implode(' · ', array_merge($item['meta'], [$item['time']]));
                $items[] = $item;
            }
            $groups[$key]['items'] = $items;
        }
        return array_values($groups);
    }

    /**
     * Template context of the toolbar.
     *
     * @return array
     */
    protected function export_toolbar(): array {
        $strings = $this->get_strings();
        $hidden = [];
        foreach ($this->scope->params as $name => $value) {
            $hidden[] = ['name' => $name, 'value' => $value];
        }
        $courses = $this->scope->courseid ? [] : overview::course_options($this->get_table(), $this->scope, $this->courseid);
        $groups = [];
        foreach ($this->get_groupings() as $grouping) {
            $groups[] = [
                'value' => $grouping,
                'name' => get_string('groupby' . $grouping, 'local_learningtools'),
                'selected' => $grouping === $this->group,
            ];
        }
        $hasfilters = $this->search !== '' || $this->courseid;
        return [
            'formid' => \html_writer::random_id('ltool-overview-filter'),
            'action' => (new moodle_url('/local/learningtools/ltool/' . $this->get_tool() . '/list.php'))->out(false),
            'hidden' => $hidden,
            'search' => $this->search,
            'searchlabel' => $strings['search'],
            'hascourses' => !empty($courses),
            'courses' => $courses,
            'sortoptions' => overview::sort_options($this->sort),
            'hasgroups' => !empty($groups),
            'groupoptions' => $groups,
            'selectclass' => local_learningtools_select_class(),
            'hasfilters' => $hasfilters,
            'clearurl' => (new moodle_url(
                '/local/learningtools/ltool/' . $this->get_tool() . '/list.php',
                $this->scope->params
            ))->out(false),
        ];
    }

    /**
     * Export the list for the local_learningtools/overview template.
     *
     * @param renderer_base $output renderer
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $OUTPUT;
        $strings = $this->get_strings();
        $total = $this->get_total();
        $groups = $total ? $this->get_groups($output) : [];
        $hasfilters = $this->search !== '' || $this->courseid;
        $courses = $this->scope->courseid ? 0 : $this->coursecount;
        $baseurl = $this->get_url();
        $baseurl->remove_params('page');
        return [
            'tool' => $this->get_tool(),
            // Long notes are cut after this many lines on screen (with "Show more"); 0 means never.
            'notelines' => $this->get_tool() === 'note' ? $this->get_note_lines() : 0,
            'heading' => static::get_title($this->scope),
            // On course pages the course is the page heading, so the list gets its own; elsewhere the list
            // title already is the page heading.
            'showheading' => !empty($this->scope->courseid),
            'countline' => overview::count_line($this->get_count_string($total), $courses),
            'print' => $this->print,
            'toolbar' => $this->export_toolbar(),
            'hasitems' => !empty($groups),
            'groups' => $groups,
            'emptytitle' => $hasfilters ? '' : $strings['empty'],
            'emptyhint' => $hasfilters ? $strings['notfound'] : $strings['emptyhint'],
            'pagingbar' => $this->print ? '' : $OUTPUT->paging_bar($total, $this->page, $this->perpage, $baseurl),
        ];
    }

    /**
     * After how many lines long notes are cut on screen ("notelines" setting of the notes tool, default 4).
     *
     * @return int number of lines, 0 to always show the full text
     */
    protected function get_note_lines(): int {
        $lines = get_config('ltool_note', 'notelines');
        return ($lines === false) ? 4 : max(0, (int) $lines);
    }
}
