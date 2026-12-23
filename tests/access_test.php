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
 * Visibility, learner access and tool list helpers of the learning tools.
 *
 * @package   local_learningtools
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learningtools;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Visibility, learner access and tool list helpers of the learning tools.
 */
final class access_test extends \advanced_testcase {
    /**
     * The activity and section filters of the course notes page only list what the user can see.
     *
     * @covers \local_learningtools\output\general_action_bar::get_activities
     * @covers \local_learningtools\output\general_action_bar::get_sections
     */
    public function test_action_bar_lists_only_visible_activities(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 2]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Visible page', 'section' => 1]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Hidden page', 'section' => 1,
            'visible' => 0]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Page in hidden section', 'section' => 2]);
        // Hide section 2 with its activities (as the course format's section actions do).
        $DB->set_field('course_sections', 'visible', 0, ['course' => $course->id, 'section' => 2]);
        $section1 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1]);
        $section2 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 2]);
        $DB->set_field('course_sections', 'name', 'Week <b>one</b> & more', ['id' => $section1->id]);
        $DB->execute("UPDATE {course_modules} SET visibleold = visible, visible = 0 WHERE section = ?", [$section2->id]);
        rebuild_course_cache($course->id, true);

        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        // Notes on both sections, as each user.
        foreach ([$student, $teacher] as $user) {
            foreach ([$section1, $section2] as $section) {
                $DB->insert_record('ltool_note_data', ['userid' => $user->id, 'course' => $course->id,
                    'pagetype' => 'course-view-section-' . $course->format, 'note' => 'Note',
                    'pageurl' => (new \moodle_url('/course/section.php', ['id' => $section->id]))->out(false),
                    'timecreated' => time()]);
            }
        }

        $context = \context_course::instance($course->id);
        $url = new \moodle_url('/local/learningtools/ltool/note/view.php', ['id' => $course->id]);
        $names = function () use ($context, $url, $course) {
            $bar = new output\general_action_bar($context, $url, 'note', 'note', $course->id, 0, 0);
            return [
                array_column($bar->get_activities(), 'mod'),
                array_column($bar->get_sections(), 'sectionname'),
            ];
        };

        $this->setUser($student);
        [$activities, $sections] = $names();
        $this->assertEquals(['Visible page'], $activities);
        $this->assertEquals([format_string('Week <b>one</b> & more')], $sections);

        // Teachers (moodle/course:viewhiddenactivities, moodle/course:viewhiddensections) see all.
        $this->setUser($teacher);
        [$activities, $sections] = $names();
        $this->assertEqualsCanonicalizing(['Visible page', 'Hidden page', 'Page in hidden section'], $activities);
        $this->assertCount(2, $sections);

        // Filtered by a section.
        $bar = new output\general_action_bar($context, $url, 'note', 'note', $course->id, $section2->id, 0);
        $this->assertEquals(['Page in hidden section'], array_column($bar->get_activities(), 'mod'));
    }

    /**
     * Teachers with the capability in the course only reach the course's learners; managers everyone.
     *
     * @covers ::local_learningtools_can_access_learner
     * @covers ::local_learningtools_record_in_list_scope
     * @covers \local_learningtools\overview::can_view
     * @covers \local_learningtools\overview::require_view
     */
    public function test_teacher_access_limited_to_learners(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $otherteacher = $generator->create_and_enrol($course, 'editingteacher');
        $outsider = $generator->create_user();
        $editingteacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        foreach (['ltool/note:viewnote', 'ltool/note:managenote'] as $cap) {
            assign_capability($cap, CAP_ALLOW, $editingteacher, $context->id, true);
        }
        $manager = $generator->create_user();
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $generator->role_assign($managerrole, $manager->id);
        assign_capability('ltool/note:managenote', CAP_ALLOW, $managerrole, \context_system::instance()->id, true);

        $this->setUser($teacher);
        $this->assertTrue(local_learningtools_can_access_learner('ltool/note:viewnote', $student->id, $course->id));
        $this->assertFalse(local_learningtools_can_access_learner('ltool/note:viewnote', $otherteacher->id, $course->id));
        $this->assertFalse(local_learningtools_can_access_learner('ltool/note:viewnote', $outsider->id, $course->id));

        $this->assertTrue(overview::can_view(overview::get_scope('note', $course->id, $student->id, true)));
        $scope = overview::get_scope('note', $course->id, $otherteacher->id, true);
        $this->assertFalse(overview::can_view($scope));
        $this->assertFalse(overview::can_manage($scope));

        // Edit and delete from the course list and the teacher's view of a user.
        $teacherrecord = (object) ['userid' => $otherteacher->id, 'course' => $course->id];
        $studentrecord = (object) ['userid' => $student->id, 'course' => $course->id];
        $cap = 'ltool/note:managenote';
        $this->assertTrue(local_learningtools_record_in_list_scope($studentrecord, $course->id, 0, false, $cap));
        $this->assertFalse(local_learningtools_record_in_list_scope($teacherrecord, $course->id, 0, false, $cap));
        $this->assertTrue(local_learningtools_record_in_list_scope($studentrecord, $course->id, $student->id, true, $cap));
        $this->assertFalse(local_learningtools_record_in_list_scope(
            $teacherrecord,
            $course->id,
            $otherteacher->id,
            true,
            $cap
        ));

        // Managers (capability in the system context) keep full access.
        $this->setUser($manager);
        $this->assertTrue(local_learningtools_can_access_learner('ltool/note:viewnote', $otherteacher->id, $course->id));
        $this->assertTrue(overview::can_view($scope));
        $this->assertTrue(local_learningtools_record_in_list_scope($teacherrecord, $course->id, 0, false, $cap));

        $this->setUser($teacher);
        $this->expectException(\required_capability_exception::class);
        overview::require_view($scope);
    }

    /**
     * The course scope of the overview lists the learners' records through the enrolment SQL.
     *
     * @covers \local_learningtools\overview::scope_sql
     * @covers ::local_learningtools_get_students_incourse
     */
    public function test_scope_sql_lists_learners(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        foreach ([$student, $teacher] as $user) {
            $DB->insert_record('ltool_note_data', ['userid' => $user->id, 'course' => $course->id, 'note' => 'x',
                'timecreated' => time()]);
        }
        $this->assertSame([(int) $student->id], local_learningtools_get_students_incourse($course->id));
        $this->setAdminUser();
        $scope = overview::get_scope('note', $course->id, 0, false);
        [$sql, $params] = overview::scope_sql($scope, 'n');
        $userids = $DB->get_fieldset_sql("SELECT n.userid FROM {ltool_note_data} n WHERE $sql", $params);
        $this->assertEquals([$student->id], $userids);
    }

    /**
     * Tools move up and down; the first and the last tool stay in place.
     *
     * @covers ::local_learningtools_move_tool
     * @covers ::local_learningtools_get_enabled_tools
     */
    public function test_move_tool(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->set_field('local_learningtools_products', 'status', 1);
        local_learningtools_reset_enabled_tools_cache();
        $order = fn() => $DB->get_fieldset_sql('SELECT shortname FROM {local_learningtools_products} ORDER BY sort');
        $before = $order();
        $first = $before[0];
        $last = end($before);

        $this->assertFalse(local_learningtools_move_tool($first, 'up'));
        $this->assertFalse(local_learningtools_move_tool($last, 'down'));
        $this->assertFalse(local_learningtools_move_tool('nosuchtool', 'down'));
        $this->assertEquals($before, $order());

        $this->assertTrue(local_learningtools_move_tool($first, 'down'));
        $after = $order();
        $this->assertEquals([$before[1], $before[0]], array_slice($after, 0, 2));
        // The cached list of enabled tools follows the new order.
        $this->assertEquals($after, array_values(array_column(local_learningtools_get_enabled_tools(), 'shortname')));
    }

    /**
     * Created, edited and deleted events of notes and bookmarks carry the matching crud value.
     *
     * @covers \ltool_note\event\ltnote_created
     * @covers \ltool_note\event\ltnote_edited
     * @covers \ltool_note\event\ltnote_deleted
     * @covers \ltool_bookmarks\event\ltbookmarks_created
     * @covers \ltool_bookmarks\event\ltbookmarks_deleted
     */
    public function test_event_crud(): void {
        $this->resetAfterTest();
        $classes = [
            \ltool_note\event\ltnote_created::class => 'c',
            \ltool_note\event\ltnote_edited::class => 'u',
            \ltool_note\event\ltnote_deleted::class => 'd',
            \ltool_note\event\ltnote_viewed::class => 'r',
            \ltool_bookmarks\event\ltbookmarks_created::class => 'c',
            \ltool_bookmarks\event\ltbookmarks_deleted::class => 'd',
        ];
        foreach ($classes as $class => $crud) {
            $event = $class::create(['context' => \context_system::instance(), 'objectid' => 1,
                'other' => ['pagetype' => 'site-index']]);
            $this->assertSame($crud, $event->crud, $class);
        }
    }
}
