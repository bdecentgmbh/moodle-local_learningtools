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
 * Shared access and input helpers of the learning tools.
 *
 * @package   local_learningtools
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learningtools;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/lib.php');

/**
 * Shared access and input helpers of the learning tools.
 */
final class security_test extends \advanced_testcase {
    /**
     * A record of one course can not be deleted or edited from the list of another course or user.
     *
     * @covers ::local_learningtools_record_in_list_scope
     */
    public function test_record_in_list_scope(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $record = (object) ['userid' => 42, 'course' => 7];

        // Teacher course list: the record must be of that course.
        $this->assertTrue(local_learningtools_record_in_list_scope($record, 7, 0, false));
        $this->assertFalse(local_learningtools_record_in_list_scope($record, 8, 0, false));

        // Teacher view of one student in a course: course and user must match.
        $this->assertTrue(local_learningtools_record_in_list_scope($record, 7, 42, true));
        $this->assertFalse(local_learningtools_record_in_list_scope($record, 8, 42, true));
        $this->assertFalse(local_learningtools_record_in_list_scope($record, 7, 43, true));

        // Parent view of a child: the record must be the child's.
        $this->assertTrue(local_learningtools_record_in_list_scope($record, 0, 42, false));
        $this->assertFalse(local_learningtools_record_in_list_scope($record, 0, 43, false));

        // Own list: the record must be the current user's.
        $this->assertFalse(local_learningtools_record_in_list_scope($record, 0, 0, false));
        $record->userid = $USER->id;
        $this->assertTrue(local_learningtools_record_in_list_scope($record, 0, 0, false));
    }

    /**
     * Only page urls on this site are kept.
     *
     * @covers ::local_learningtools_clean_pageurl
     * @covers ::local_learningtools_require_pageurl
     */
    public function test_pageurl_cleaning(): void {
        global $CFG;
        $local = $CFG->wwwroot . '/course/view.php?id=2';
        $this->assertEquals($local, local_learningtools_clean_pageurl($local));
        $this->assertEquals($local, local_learningtools_require_pageurl($local));
        $this->assertEquals('', local_learningtools_clean_pageurl('javascript:alert(1)'));
        $this->assertEquals('', local_learningtools_clean_pageurl('https://evil.example.org/'));

        $this->expectException(\moodle_exception::class);
        local_learningtools_require_pageurl('javascript:alert(1)');
    }

    /**
     * Stored records with a foreign page url get no view button.
     *
     * @covers ::local_learningtools_get_instance_tool_view_url
     */
    public function test_view_url_ignores_foreign_pageurl(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $row = (object) ['contextlevel' => CONTEXT_USER, 'itemtype' => '', 'pageurl' => 'javascript:alert(1)'];
        $this->assertEquals('', local_learningtools_get_instance_tool_view_url($row));

        $row->pageurl = '/user/profile.php';
        $this->assertStringContainsString('/user/profile.php', local_learningtools_get_instance_tool_view_url($row));
    }

    /**
     * The location of a record comes from its context.
     *
     * @covers ::local_learningtools_get_context_location
     */
    public function test_context_location(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $modcontext = \context_module::instance($page->cmid);

        $location = local_learningtools_get_context_location($modcontext);
        $this->assertEquals($course->id, $location->course);
        $this->assertEquals(CONTEXT_MODULE, $location->contextlevel);
        $this->assertEquals($modcontext->id, $location->contextid);
        $this->assertEquals($page->cmid, $location->coursemodule);

        $location = local_learningtools_get_context_location(\context_system::instance());
        $this->assertEquals(SITEID, $location->course);
        $this->assertEquals(0, $location->coursemodule);
    }

    /**
     * A course in a hidden category: its category name is empty for students, no exception (issue #34).
     *
     * @covers ::local_learningtools_get_course_categoryname
     */
    public function test_course_categoryname_hidden_category(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/lib.php');
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category(['name' => 'Secret', 'visible' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id, 'visible' => 1]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $this->setUser($student);
        $this->assertSame('', \local_learningtools_get_course_categoryname($course->id));

        $this->setAdminUser();
        $this->assertSame('Secret', \local_learningtools_get_course_categoryname($course->id));
    }
}
