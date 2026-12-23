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
 * Information ltool lib test cases defined.
 *
 * @package   ltool_information
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_information;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/information/lib.php');

/**
 * Informaion subplugin for learningtools phpunit test cases defined.
 *
 * @covers \ltool_information\information
 */
final class ltool_information_test extends \advanced_testcase {
    /**
     * @var string
     */
    public $summary;

    /**
     * Summary of course
     * @var object
     */
    public $course;

    /**
     * Summary of user
     *
     * @var object
     */
    public $user;

    /**
     * Create custom page instance and set admin user as loggedin user.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->summary = "Test course summary";
        $this->course = $this->getDataGenerator()->create_course(['summary' => $this->summary]);
        $this->user = $this->getDataGenerator()->create_user();
    }

    /**
     * Test access_data
     * @covers ::ltool_information_get_coursesummary
     */
    public function test_ltool_information_access_data(): void {
        $course = new \core_course_list_element($this->course);
        $coursesummary = ltool_information_get_coursesummary($course);
        $coursesummary = format_string($coursesummary);
        $this->assertEquals($coursesummary, $this->course->summary);
    }

    /**
     * The tool is offered only inside a course the user can access.
     *
     * @covers \ltool_information\information::is_available
     * @covers \ltool_information\information::render_template
     */
    public function test_is_available_and_render(): void {
        global $PAGE;
        $tool = new information();

        $PAGE->set_course(get_site());
        $this->assertFalse($tool->is_available());
        $this->assertSame('', $tool->render_template());

        $this->getDataGenerator()->enrol_user($this->user->id, $this->course->id, 'student');
        $this->setUser($this->user);
        $PAGE = new \moodle_page();
        $PAGE->set_course($this->course);
        $this->assertTrue($tool->is_available());
        $html = $tool->render_template();
        $this->assertStringContainsString('ltoolinformation-action', $html);

        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $this->assertFalse($tool->is_available());
    }

    /**
     * The fragment only returns the course of the context it was loaded in (finding P5).
     *
     * @covers ::ltool_information_output_fragment_get_courseinformation
     */
    public function test_fragment_access(): void {
        $hidden = $this->getDataGenerator()->create_course(['visible' => 0, 'summary' => 'Secret summary']);
        $this->getDataGenerator()->enrol_user($this->user->id, $this->course->id, 'student');
        $this->setUser($this->user);

        $context = \context_course::instance($this->course->id);
        $html = ltool_information_output_fragment_get_courseinformation(['context' => $context, 'course' => $this->course->id]);
        $this->assertStringContainsString($this->summary, $html);

        // A different course id than the context's course is refused.
        try {
            ltool_information_output_fragment_get_courseinformation(['context' => $context, 'course' => $hidden->id]);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('invalidcourseid', $e->errorcode);
        }

        // A hidden course the user cannot access is refused.
        $this->expectException(\moodle_exception::class);
        ltool_information_output_fragment_get_courseinformation(['context' => \context_course::instance($hidden->id)]);
    }

    /**
     * The carousel carries the Bootstrap 4 and 5 attributes.
     *
     * @covers ::ltool_information_get_courses_images_slider
     */
    public function test_carousel_markup(): void {
        $html = ltool_information_get_courses_images_slider([
            ['image' => 'http://example.com/a.png', 'num' => 0, 'class' => 'active'],
            ['image' => 'http://example.com/b.png', 'num' => 1, 'class' => ''],
        ]);
        foreach (['data-ride', 'data-bs-ride', 'data-target', 'data-bs-target', 'data-slide-to', 'data-bs-slide-to'] as $attr) {
            $this->assertStringContainsString($attr . '=', $html);
        }
    }
}
