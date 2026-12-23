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
 * Behat data generator of the notes tool.
 *
 * Given the following "ltool_note > notes" exist:
 *   | user     | course | activity    | note        | daysago |    (activity: its idnumber)
 *   | student1 | C1     |             | Course note | 0       |
 *   | student1 |        | Page 1      | Page note   | 3       |
 *
 * @package   ltool_note
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_ltool_note_generator extends behat_generator_base {
    /**
     * The entities this generator creates.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'notes' => [
                'singular' => 'note',
                'datagenerator' => 'note',
                'required' => ['user', 'note'],
                'switchids' => ['user' => 'userid', 'course' => 'courseid', 'activity' => 'cmid'],
            ],
        ];
    }

    /**
     * The course id of a shortname; an empty cell means no course.
     *
     * @param string $shortname course shortname
     * @return int
     */
    protected function get_course_id($shortname) {
        return ($shortname === '') ? 0 : parent::get_course_id($shortname);
    }

    /**
     * The course module id of an activity idnumber; an empty cell means no activity.
     *
     * @param string $idnumber activity idnumber
     * @return int
     */
    protected function get_activity_id(string $idnumber) {
        return ($idnumber === '') ? 0 : parent::get_activity_id($idnumber);
    }
}
