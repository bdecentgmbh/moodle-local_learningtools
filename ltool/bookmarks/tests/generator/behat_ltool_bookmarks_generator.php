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
 * Behat data generator of the bookmarks tool.
 *
 * Given the following "ltool_bookmarks > bookmarks" exist:
 *   | user     | course | activity | pagetitle | daysago |    (activity: its idnumber)
 *   | student1 | C1     |          |           | 0       |
 *   | student1 |        | page1    |           | 3       |
 *   | student1 |        |          | Dashboard | 1       |
 *
 * @package   ltool_bookmarks
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_ltool_bookmarks_generator extends behat_generator_base {
    /**
     * The entities this generator creates.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'bookmarks' => [
                'singular' => 'bookmark',
                'datagenerator' => 'bookmark',
                'required' => ['user'],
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
