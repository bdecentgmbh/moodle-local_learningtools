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
 * Data generator of the bookmarks tool.
 *
 * @package   ltool_bookmarks
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ltool_bookmarks_generator extends component_generator_base {
    /**
     * Create a bookmark of a user of a course page, an activity page or the dashboard.
     *
     * @param array $data userid, and courseid (the course page), cmid (the activity page) or pagetitle (the dashboard);
     *                    optionally timecreated or daysago (the bookmark is created that many days ago).
     * @return stdClass The bookmark record.
     */
    public function create_bookmark(array $data): stdClass {
        global $DB;
        if (empty($data['userid'])) {
            throw new coding_exception('A bookmark needs userid.');
        }
        if (!empty($data['cmid'])) {
            [$course, $cm] = get_course_and_cm_from_cmid($data['cmid']);
            $context = context_module::instance($cm->id);
            $url = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
            $pagetype = 'mod-' . $cm->modname . '-view';
            $pagetitle = $course->shortname . ': ' . $cm->name . ' | ' . format_string(get_site()->fullname) . ' | ';
            $coursemodule = $cm->id;
        } else if (!empty($data['courseid'])) {
            $course = get_course($data['courseid']);
            $context = context_course::instance($course->id);
            $url = new moodle_url('/course/view.php', ['id' => $course->id]);
            $pagetype = 'course-view-' . $course->format;
            $pagetitle = 'Course: ' . $course->fullname . ' | ' . format_string(get_site()->fullname) . ' | ';
            $coursemodule = 0;
        } else if (!empty($data['pagetitle'])) {
            $course = get_site();
            $context = context_user::instance($data['userid']);
            $url = new moodle_url('/my/');
            $pagetype = 'my-index';
            $pagetitle = $data['pagetitle'];
            $coursemodule = 0;
        } else {
            throw new coding_exception('A bookmark needs courseid, cmid or pagetitle.');
        }
        $time = $data['timecreated'] ?? (time() - (int) ($data['daysago'] ?? 0) * DAYSECS);
        $record = (object) [
            'userid' => $data['userid'],
            'course' => $course->id,
            'coursemodule' => $coursemodule,
            'contextlevel' => $context->contextlevel,
            'contextid' => $context->id,
            'pagetype' => $pagetype,
            'pagetitle' => $pagetitle,
            'pageurl' => $url->out(false),
            'itemtype' => '',
            'itemid' => 0,
            'timecreated' => $time,
            'timemodified' => $time,
        ];
        $record->id = $DB->insert_record('ltool_bookmarks_data', $record);
        return $record;
    }
}
