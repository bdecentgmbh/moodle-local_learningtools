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

namespace ltool_note;

use local_learningtools\overview;
use ltool_note\output\overview as notes_overview;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');

/**
 * Tests of the notes overview page (My notes).
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\ltool_note\output\overview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_learningtools\overview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_learningtools\output\overview_list::class)]
final class overview_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    protected $course;

    /** @var \stdClass Page activity of the course. */
    protected $page;

    /** @var \stdClass Student. */
    protected $student;

    /** @var \ltool_note_generator Notes generator. */
    protected $generator;

    /**
     * A course with a page activity and a student in Auckland.
     */
    protected function setUp(): void {
        global $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Biology 101', 'shortname' => 'BIO101']);
        $this->page = $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id, 'name' => 'Photosynthesis basics',
        ]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
            'timezone' => 'Pacific/Auckland',
        ]);
        $this->generator = $this->getDataGenerator()->get_plugin_generator('ltool_note');
        $this->setUser($this->student);
        $PAGE->set_url('/local/learningtools/ltool/note/list.php');
        $PAGE->set_context(\context_system::instance());
        overview::reset_caches();
    }

    /**
     * The groups of the own notes list.
     *
     * @param array $filters list filters
     * @return array groups
     */
    protected function get_groups(array $filters = []): array {
        global $PAGE;
        $list = new notes_overview(overview::get_scope('note', 0, 0, false), $filters);
        return $list->export_for_template($PAGE->get_renderer('core'))['groups'];
    }

    /**
     * Notes are grouped by the day in the user's timezone, newest day first.
     */
    public function test_grouped_by_day_in_user_timezone(): void {
        // 00:30 on 23 November in Auckland is still 22 November in UTC.
        $time = make_timestamp(2025, 11, 23, 0, 30, 0, 'Pacific/Auckland');
        $this->generator->create_note(['userid' => $this->student->id, 'courseid' => $this->course->id,
            'note' => 'Late note', 'timecreated' => $time]);
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid,
            'note' => 'Older note', 'timecreated' => $time - 2 * DAYSECS]);
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid,
            'note' => 'Today note']);
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid,
            'note' => 'Yesterday note', 'daysago' => 1]);

        $groups = $this->get_groups();
        $headings = array_column($groups, 'heading');
        $this->assertEquals([
            get_string('today', 'calendar'),
            get_string('yesterday', 'calendar'),
            userdate(make_timestamp(2025, 11, 23, 0, 0, 0, 'Pacific/Auckland'), get_string('strftimedaydate', 'langconfig')),
            userdate(make_timestamp(2025, 11, 21, 0, 0, 0, 'Pacific/Auckland'), get_string('strftimedaydate', 'langconfig')),
        ], $headings);
        $this->assertStringContainsString('23', $headings[2]);
        $this->assertStringContainsString('Late note', $groups[2]['items'][0]['content']);

        // Oldest first reverses the days.
        $headings = array_column($this->get_groups(['sort' => 'oldest']), 'heading');
        $this->assertEquals(get_string('today', 'calendar'), end($headings));
    }

    /**
     * Notes can be grouped by course; pages outside courses come last.
     */
    public function test_grouped_by_course(): void {
        $other = $this->getDataGenerator()->create_course(['fullname' => 'Algebra']);
        $this->getDataGenerator()->enrol_user($this->student->id, $other->id, 'student');
        $this->generator->create_note(['userid' => $this->student->id, 'courseid' => $this->course->id, 'note' => 'Bio']);
        $this->generator->create_note(['userid' => $this->student->id, 'courseid' => $other->id, 'note' => 'Maths']);
        $this->generator->create_note(['userid' => $this->student->id, 'pagetitle' => 'Dashboard', 'note' => 'Site']);

        $groups = $this->get_groups(['group' => 'course']);
        $this->assertEquals(
            ['Algebra', 'Biology 101', get_string('sitepages', 'local_learningtools')],
            array_column($groups, 'heading')
        );
    }

    /**
     * The search looks in the note text, the page title and the course name; the course filter limits the list.
     */
    public function test_search_and_course_filter(): void {
        $other = $this->getDataGenerator()->create_course(['fullname' => 'Algebra']);
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid,
            'note' => 'Chlorophyll absorbs light']);
        $this->generator->create_note(['userid' => $this->student->id, 'courseid' => $other->id, 'note' => 'Quadratic formula']);
        // Another user's note never shows.
        $this->generator->create_note(['userid' => get_admin()->id, 'courseid' => $other->id, 'note' => 'Chlorophyll admin']);

        $scope = overview::get_scope('note', 0, 0, false);
        $this->assertSame(2, (new notes_overview($scope))->get_total());
        $this->assertSame(1, (new notes_overview($scope, ['search' => 'chlorophyll']))->get_total());
        $this->assertSame(1, (new notes_overview($scope, ['search' => 'Algebra']))->get_total());
        $this->assertSame(0, (new notes_overview($scope, ['search' => 'nothing like this']))->get_total());
        $this->assertSame(1, (new notes_overview($scope, ['courseid' => $other->id]))->get_total());

        global $PAGE;
        $data = (new notes_overview($scope))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(get_string(
            'countincourses',
            'local_learningtools',
            ['items' => get_string('countnotes', 'ltool_note', 2), 'courses' => 2]
        ), $data['countline']);
        $this->assertCount(2, $data['toolbar']['courses']);
        $data = (new notes_overview($scope, ['search' => 'nothing']))->export_for_template($PAGE->get_renderer('core'));
        $this->assertFalse($data['hasitems']);
        $this->assertSame(get_string('notesnotfound', 'ltool_note'), $data['emptyhint']);
    }

    /**
     * Titles come from the activity, the course or the cleaned page title, not from the raw page title.
     */
    public function test_titles(): void {
        global $SITE;
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid, 'note' => 'A']);
        $this->generator->create_note(['userid' => $this->student->id, 'courseid' => $this->course->id, 'note' => 'B',
            'daysago' => 1]);
        $this->generator->create_note(['userid' => $this->student->id, 'note' => 'C', 'daysago' => 2,
            'pagetitle' => 'Dashboard | ' . $SITE->fullname . ' |']);

        $items = array_merge(...array_column($this->get_groups(), 'items'));
        $this->assertSame('Photosynthesis basics', $items[0]['name']);
        $this->assertStringStartsWith('Biology 101 · ', $items[0]['metatext']);
        $this->assertStringNotContainsString('BIO101', $items[0]['metatext']);
        $this->assertStringContainsString('activityicon', $items[0]['icon']);
        $this->assertSame('Biology 101', $items[1]['name']);
        $this->assertSame('Dashboard', $items[2]['name']);
    }

    /**
     * The own page setting hides the profile link and the drawer link; teachers keep their course view.
     */
    public function test_page_setting(): void {
        global $DB, $PAGE;
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('ltool/note:viewnote', CAP_ALLOW, $teacherrole, \context_system::instance());
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid, 'note' => 'A']);
        $this->assertTrue(overview::page_enabled('note'));

        set_config('notespage', 0, 'ltool_note');
        $this->assertFalse(overview::page_enabled('note'));
        $tree = new \core_user\output\myprofile\tree();
        ltool_note_myprofile_navigation($tree, $this->student, true, null);
        $this->assertArrayNotHasKey('note', $tree->nodes);
        $drawer = \local_learningtools\helper::render_drawer();
        $this->assertStringNotContainsString(get_string('drawerallnotes', 'local_learningtools'), $drawer);

        // The teacher's view of the course is not affected.
        $this->setUser($teacher);
        $PAGE->set_url('/local/learningtools/ltool/note/list.php');
        $scope = overview::get_scope('note', $this->course->id, 0, false);
        $this->assertFalse($scope->own);
        $this->assertTrue(overview::can_view($scope));
        $this->assertSame(1, (new notes_overview($scope))->get_total());
        $scope = overview::get_scope('note', $this->course->id, $this->student->id, true);
        $this->assertTrue(overview::can_view($scope));
        $this->assertSame(1, (new notes_overview($scope))->get_total());

        set_config('notespage', 1, 'ltool_note');
        $this->setUser($this->student);
        $drawer = \local_learningtools\helper::render_drawer();
        $this->assertStringContainsString(get_string('drawerallnotes', 'local_learningtools'), $drawer);
        $tree = new \core_user\output\myprofile\tree();
        ltool_note_myprofile_navigation($tree, $this->student, true, null);
        $this->assertArrayHasKey('note', $tree->nodes);
    }

    /**
     * The tabs show both lists only when both are available.
     */
    public function test_tabs(): void {
        $scope = overview::get_scope('note', 0, 0, false);
        $this->assertStringContainsString('ltool/bookmarks/list.php', overview::tabs('note', $scope));
        set_config('bookmarkspage', 0, 'ltool_bookmarks');
        $this->assertSame('', overview::tabs('note', $scope));
    }

    /**
     * Notes excluded from print are left out of the print view.
     */
    public function test_print_view(): void {
        global $DB, $PAGE;
        $note = $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid, 'note' => 'A']);
        $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid, 'note' => 'B']);
        $DB->set_field('ltool_note_data', 'printstatus', 1, ['id' => $note->id]);
        $scope = overview::get_scope('note', 0, 0, false);
        $this->assertSame(1, (new notes_overview($scope, [], true))->get_total());
        $data = (new notes_overview($scope))->export_for_template($PAGE->get_renderer('core'));
        $this->assertNotEmpty($data['toolbar']['printurl']);
        $items = $data['groups'][0]['items'];
        $excluded = array_values(array_filter($items, fn($item) => $item['excluded']));
        $this->assertCount(1, $excluded);
        $this->assertStringContainsString('showprint', $excluded[0]['actions']);
    }

    /**
     * The notes of a page (drawer and dialogue) have an actions menu with edit, delete and print.
     */
    public function test_page_notes_actions_menu(): void {
        $note = $this->generator->create_note(['userid' => $this->student->id, 'cmid' => $this->page->cmid, 'note' => 'A']);
        $html = ltool_note_get_contextuser_notes([
            'contextid' => $note->contextid,
            'pageurl' => $note->pageurl,
            'pagetype' => $note->pagetype,
        ]);
        $this->assertStringContainsString('ltool-note-actions', $html);
        $this->assertStringContainsString('editlist.php', $html);
        $this->assertStringContainsString('deletelist.php', $html);
        $this->assertStringContainsString('action=hideprint', $html);
        $this->assertStringContainsString(get_string('noteactionstime', 'ltool_note', ''), $html);
    }
}
