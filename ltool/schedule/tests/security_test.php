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
 * Access and input checks of the schedule tool.
 *
 * @package   ltool_schedule
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_schedule;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/schedule/lib.php');

/**
 * Access and input checks of the schedule tool.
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
     * The serialised schedule form, as the browser sends it.
     *
     * @param string $pageurl page url
     * @return string
     */
    private function formdata(string $pageurl): string {
        global $USER;
        return http_build_query([
            'sesskey' => sesskey(),
            '_qf__ltool_schedule_editbox' => 1,
            'schedulename' => 'Revise <b>chapter</b>',
            'scheduletimestart' => ['day' => 1, 'month' => 6, 'year' => 2030, 'hour' => 9, 'minute' => 0],
            'scheduledesc' => 'Read it again',
            'scheduleduration' => 30,
            'user' => $USER->id,
            'course' => $this->course->id,
            'cm' => 0,
            'pageurl' => $pageurl,
        ], '', '&');
    }

    /**
     * Users without the capability in the course can not create events.
     *
     * @covers \ltool_schedule\external::create_event
     */
    public function test_requires_capability(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $pageurl = (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false);
        try {
            external::create_event($this->context->id, $this->formdata($pageurl));
            $this->fail('A user without the capability must not create events');
        } catch (\require_login_exception $e) {
            $this->assertEquals(0, $DB->count_records('event', ['userid' => $user->id]));
        }

        // Enrolled, but the capability is prohibited.
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('ltool/schedule:createschedule', CAP_PROHIBIT, $roleid, $this->context->id, true);
        $this->setUser($student);
        try {
            external::create_event($this->context->id, $this->formdata($pageurl));
            $this->fail('A user without the capability must not create events');
        } catch (\required_capability_exception $e) {
            $this->assertEquals(0, $DB->count_records('event', ['userid' => $student->id]));
        }
    }

    /**
     * Events can not be created when the tool is disabled.
     *
     * @covers \ltool_schedule\external::create_event
     */
    public function test_requires_enabled_tool(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);
        $DB->set_field('local_learningtools_products', 'status', 0, ['shortname' => 'schedule']);
        $this->expectException(\moodle_exception::class);
        external::create_event($this->context->id, $this->formdata(''));
    }

    /**
     * The event is created from the cleaned form data, without links to other sites.
     *
     * @covers \ltool_schedule\external::create_event
     */
    public function test_creates_event_from_cleaned_form_data(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);
        // The ajax request carries the sesskey in its url, which the form checks.
        $_GET['sesskey'] = sesskey();

        $result = external::create_event($this->context->id, $this->formdata('javascript:alert(1)'));
        $result = \core_external\external_api::clean_returnvalue(external::create_event_returns(), $result);
        $this->assertTrue($result['success']);
        $this->assertEquals(get_string('successtoolschedule', 'local_learningtools'), $result['message']);
        $event = $DB->get_record('event', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertEquals('Revise chapter', $event->name);
        $this->assertEquals('user', $event->eventtype);
        $this->assertEquals(30 * MINSECS, $event->timeduration);
        $this->assertStringNotContainsString('javascript', $event->description);
        $this->assertStringNotContainsString('<a', $event->description);

        $DB->delete_records('event', ['userid' => $user->id]);
        $pageurl = (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false);
        external::create_event($this->context->id, $this->formdata($pageurl));
        $event = $DB->get_record('event', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertStringContainsString('/course/view.php', $event->description);
    }

    /**
     * An invalid form (no title, or no sesskey) creates no event and reports no success.
     *
     * @covers \ltool_schedule\external::create_event
     */
    public function test_invalid_form_creates_no_event(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);
        $_GET['sesskey'] = sesskey();
        parse_str($this->formdata(''), $values);
        $values['schedulename'] = '  ';
        $result = external::create_event($this->context->id, http_build_query($values, '', '&'));
        $this->assertFalse($result['success']);
        $this->assertSame('', $result['message']);
        $this->assertEquals(0, $DB->count_records('event', ['userid' => $user->id]));
    }

    /**
     * The fragment that used to create events is gone (writes go through the web service).
     *
     * @coversNothing
     */
    public function test_no_write_fragment(): void {
        $this->assertFalse(function_exists('ltool_schedule_output_fragment_set_calendar_event'));
    }
}
