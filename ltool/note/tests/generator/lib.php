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
 * Data generator of the notes tool.
 *
 * @package   ltool_note
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ltool_note_generator extends component_generator_base {
    /**
     * Create a note of a user on a course page or an activity page.
     *
     * @param array $data userid, note, and courseid (the course page), cmid (the activity page) or pagetitle
     *                    (the dashboard); optionally timecreated or daysago (the note is created that many days ago).
     * @return stdClass The note record.
     */
    public function create_note(array $data): stdClass {
        global $DB;
        if (empty($data['userid']) || !isset($data['note'])) {
            throw new coding_exception('A note needs userid and note.');
        }
        if (!empty($data['cmid'])) {
            [$course, $cm] = get_course_and_cm_from_cmid($data['cmid']);
            $context = context_module::instance($cm->id);
            $url = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
            $pagetype = 'mod-' . $cm->modname . '-view';
            $pagetitle = $course->shortname . ': ' . $cm->name;
            $coursemodule = $cm->id;
        } else if (!empty($data['courseid'])) {
            $course = get_course($data['courseid']);
            $context = context_course::instance($course->id);
            $url = new moodle_url('/course/view.php', ['id' => $course->id]);
            $pagetype = 'course-view-' . $course->format;
            $pagetitle = 'Course: ' . $course->fullname;
            $coursemodule = 0;
        } else if (!empty($data['pagetitle'])) {
            // A page outside courses: the user's dashboard.
            $course = get_site();
            $context = context_user::instance($data['userid']);
            $url = new moodle_url('/my/');
            $pagetype = 'my-index';
            $pagetitle = $data['pagetitle'];
            $coursemodule = 0;
        } else {
            throw new coding_exception('A note needs courseid, cmid or pagetitle.');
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
            'note' => $data['note'],
            'printstatus' => 0,
            'timecreated' => $time,
            'timemodified' => $time,
        ];
        $record->id = $DB->insert_record('ltool_note_data', $record);
        return $record;
    }
}
