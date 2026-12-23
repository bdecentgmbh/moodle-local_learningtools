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
 * Access and input checks of the bookmarks tool.
 *
 * @package   ltool_bookmarks
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_bookmarks;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/bookmarks/lib.php');

/**
 * Access and input checks of the bookmarks tool.
 *
 * @runTestsInSeparateProcesses
 */
final class security_test extends \advanced_testcase {
    /** @var \stdClass the course */
    private $course;

    /** @var \context_course the course context */
    private $context;

    /**
     * Create a course.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($this->course->id);
    }

    /**
     * Bookmark data as the browser sends it.
     *
     * @param string $pageurl page url
     * @return array
     */
    private function bookmark_data(string $pageurl): array {
        global $USER;
        return [
            'user' => $USER->id,
            'course' => $this->course->id,
            'contextlevel' => CONTEXT_COURSE,
            'coursemodule' => 0,
            'pagetype' => 'course-view-topics',
            'pagetitle' => 'Course 1',
            'pageurl' => $pageurl,
        ];
    }

    /**
     * A bookmark can not point to a javascript: or foreign url.
     *
     * @covers ::ltool_bookmarks_user_save_bookmarks
     */
    public function test_save_rejects_foreign_pageurl(): void {
        global $DB;
        $this->setAdminUser();
        foreach (['javascript:alert(1)', 'https://evil.example.org/'] as $pageurl) {
            try {
                ltool_bookmarks_user_save_bookmarks($this->context->id, $this->bookmark_data($pageurl));
                $this->fail("The page url '$pageurl' must be rejected");
            } catch (\moodle_exception $e) {
                $this->assertEquals('invalidurl', $e->errorcode);
            }
        }
        $this->assertEquals(0, $DB->count_records('ltool_bookmarks_data'));
    }

    /**
     * Saving a bookmark into a course the user can not access fails.
     *
     * @covers \ltool_bookmarks\external::save_userbookmarks
     */
    public function test_external_save_into_inaccessible_course_fails(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $pageurl = (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false);
        try {
            external::save_userbookmarks($this->context->id, json_encode($this->bookmark_data($pageurl)));
            $this->fail('Saving into a course the user is not enrolled in must fail');
        } catch (\require_login_exception $e) {
            $this->assertEquals(0, $DB->count_records('ltool_bookmarks_data'));
        }

        // Once enrolled the bookmark is saved in that course.
        $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
        $result = external::save_userbookmarks($this->context->id, json_encode($this->bookmark_data($pageurl)));
        $this->assertTrue($result['bookmarksstatus']);
        $this->assertEquals($this->course->id, $DB->get_field('ltool_bookmarks_data', 'course', ['userid' => $user->id]));
    }
}
