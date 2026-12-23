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
 * Access and input checks of the report tool.
 *
 * @package   ltool_report
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_report;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/report/lib.php');

/**
 * Access and input checks of the report tool.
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
     * Report data as the browser sends it.
     *
     * @param string $pagetitle page title
     * @param string $pageurl page url
     * @return array
     */
    private function report_data(string $pagetitle, string $pageurl = ''): array {
        global $USER;
        return [
            'user' => $USER->id,
            'course' => $this->course->id,
            'contextlevel' => CONTEXT_COURSE,
            'pagetype' => 'course-view-topics',
            'pagetitle' => $pagetitle,
            'pageurl' => $pageurl ?: (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'issuetype' => 'technical',
            'description' => 'Fish & chips',
        ];
    }

    /**
     * Reporting from a course the user can not access fails, so its role holders can not be messaged.
     *
     * @covers \ltool_report\external::submit_report
     */
    public function test_external_submit_from_inaccessible_course_fails(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $sink = $this->redirectMessages();
        try {
            external::submit_report($this->context->id, json_encode($this->report_data('Course 1')));
            $this->fail('Reporting from a course the user is not enrolled in must fail');
        } catch (\require_login_exception $e) {
            $this->assertEquals(0, $DB->count_records('ltool_report_data'));
            $this->assertCount(0, $sink->get_messages());
        }
    }

    /**
     * A report can not carry a javascript: url.
     *
     * @covers ::ltool_report_user_submit_report
     */
    public function test_submit_rejects_javascript_pageurl(): void {
        $this->setAdminUser();
        $this->expectException(\moodle_exception::class);
        ltool_report_user_submit_report($this->context->id, $this->report_data('Course 1', 'javascript:alert(1)'));
    }

    /**
     * The html message escapes the user's input.
     *
     * @covers ::ltool_report_send_report_notifications
     */
    public function test_html_message_escapes_input(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        $sink = $this->redirectMessages();
        ltool_report_user_submit_report($this->context->id, $this->report_data('Tom & "Jerry"'));

        $messages = $sink->get_messages();
        $this->assertNotEmpty($messages);
        $message = reset($messages);
        $this->assertStringContainsString('Tom &amp; &quot;Jerry&quot;', $message->fullmessagehtml);
        $this->assertStringContainsString('Fish &amp; chips', $message->fullmessagehtml);
        $this->assertStringNotContainsString('"Jerry"', $message->fullmessagehtml);
    }
}
