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

namespace ltool_bookmarks;

use local_learningtools\overview;
use ltool_bookmarks\output\overview as bookmarks_overview;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->dirroot . '/local/learningtools/ltool/bookmarks/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\ltool_bookmarks\output\overview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_learningtools\overview::class)]
/**
 * Tests of the bookmarks overview page (My bookmarks).
 *
 * @package   ltool_bookmarks
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \ltool_bookmarks\output\overview
 * @covers    \local_learningtools\overview
 */
final class overview_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    protected $course;

    /** @var \stdClass Page activity of the course. */
    protected $page;

    /** @var \stdClass Student. */
    protected $student;

    /** @var \ltool_bookmarks_generator Bookmarks generator. */
    protected $generator;

    /**
     * A course with a page activity and a student.
     */
    protected function setUp(): void {
        global $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Biology 101', 'shortname' => 'BIO101']);
        $this->page = $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id, 'name' => 'Photosynthesis basics',
        ]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->generator = $this->getDataGenerator()->get_plugin_generator('ltool_bookmarks');
        $this->setUser($this->student);
        $PAGE->set_url('/local/learningtools/ltool/bookmarks/list.php');
        $PAGE->set_context(\context_system::instance());
        overview::reset_caches();
    }

    /**
     * The items of the own bookmarks list.
     *
     * @param array $filters list filters
     * @return array items
     */
    protected function get_items(array $filters = []): array {
        global $PAGE;
        $list = new bookmarks_overview(overview::get_scope('bookmarks', 0, 0, false), $filters);
        $data = $list->export_for_template($PAGE->get_renderer('core'));
        return $data['groups'] ? $data['groups'][0]['items'] : [];
    }

    /**
     * Bookmarks are listed newest first, named after the activity, course or cleaned page title.
     */
    public function test_order_and_titles(): void {
        global $SITE;
        $this->generator->create_bookmark(['userid' => $this->student->id, 'cmid' => $this->page->cmid]);
        $this->generator->create_bookmark(['userid' => $this->student->id, 'courseid' => $this->course->id, 'daysago' => 2]);
        $this->generator->create_bookmark(['userid' => $this->student->id, 'daysago' => 5,
            'pagetitle' => 'Dashboard | ' . $SITE->fullname . ' |']);

        $items = $this->get_items();
        $this->assertSame(['Photosynthesis basics', 'Biology 101', 'Dashboard'], array_column($items, 'name'));
        $this->assertStringStartsWith('Biology 101 · ', $items[0]['metatext']);
        $this->assertStringContainsString(get_string(
            'savedtime',
            'ltool_bookmarks',
            get_string('daysago', 'local_learningtools', 2)
        ), $items[1]['metatext']);
        $this->assertStringContainsString('delete=', $items[0]['removeurl']);
        $this->assertSame(get_string('removebookmark', 'ltool_bookmarks', 'Photosynthesis basics'), $items[0]['removelabel']);

        $items = $this->get_items(['sort' => 'oldest']);
        $this->assertSame('Dashboard', $items[0]['name']);
        $items = $this->get_items(['sort' => 'course']);
        $this->assertSame('Dashboard', end($items)['name']);
    }

    /**
     * Search and course filter.
     */
    public function test_search_and_course_filter(): void {
        $other = $this->getDataGenerator()->create_course(['fullname' => 'Algebra']);
        $this->generator->create_bookmark(['userid' => $this->student->id, 'cmid' => $this->page->cmid]);
        $this->generator->create_bookmark(['userid' => $this->student->id, 'courseid' => $other->id]);
        $this->generator->create_bookmark(['userid' => get_admin()->id, 'courseid' => $other->id]);

        $this->assertCount(2, $this->get_items());
        $this->assertSame(['Photosynthesis basics'], array_column($this->get_items(['search' => 'photo']), 'name'));
        $this->assertSame(['Algebra'], array_column($this->get_items(['search' => 'algebra']), 'name'));
        $this->assertSame(['Algebra'], array_column($this->get_items(['courseid' => $other->id]), 'name'));
        $this->assertSame([], $this->get_items(['search' => 'nothing like this']));
    }

    /**
     * The own page setting hides the profile link and changes the bookmark message; parents keep their view.
     */
    public function test_page_setting(): void {
        $this->generator->create_bookmark(['userid' => $this->student->id, 'cmid' => $this->page->cmid]);
        $this->assertSame(get_string('successbookmarkmessage', 'local_learningtools'), ltool_bookmarks_saved_message(false, true));

        set_config('bookmarkspage', 0, 'ltool_bookmarks');
        $tree = new \core_user\output\myprofile\tree();
        ltool_bookmarks_myprofile_navigation($tree, $this->student, true, null);
        $this->assertArrayNotHasKey('bookmarks', $tree->nodes);
        $this->assertSame(get_string('bookmarkadded', 'ltool_bookmarks'), ltool_bookmarks_saved_message(false, true));
        $this->assertSame(get_string('chapterbookmarkremoved', 'ltool_bookmarks'), ltool_bookmarks_saved_message(true, false));

        // A parent with the capability in the child's user context still sees the child's bookmarks.
        $parent = $this->getDataGenerator()->create_user();
        $roleid = create_role('Parent', 'parent', '');
        set_role_contextlevels($roleid, [CONTEXT_USER]);
        assign_capability('ltool/bookmarks:viewbookmarks', CAP_ALLOW, $roleid, \context_system::instance());
        role_assign($roleid, $parent->id, \context_user::instance($this->student->id));
        $this->setUser($parent);
        $scope = overview::get_scope('bookmarks', 0, $this->student->id, false);
        $this->assertFalse($scope->own);
        $this->assertTrue(overview::can_view($scope));
        $this->assertSame(1, (new bookmarks_overview($scope))->get_total());
        $this->assertSame(
            get_string('bookmarksof', 'ltool_bookmarks', fullname($this->student)),
            bookmarks_overview::get_title($scope)
        );
    }

    /**
     * Stored page titles lose the site name and the empty parts.
     */
    public function test_clean_pagetitle(): void {
        global $SITE;
        $this->assertSame(
            'BIO101: Photosynthesis basics',
            overview::clean_pagetitle('BIO101: Photosynthesis basics | ' . $SITE->fullname . ' |')
        );
        $this->assertSame('Dashboard', overview::clean_pagetitle('Dashboard'));
        // Admin and other deep pages: only the page itself, not its path.
        $this->assertSame(
            'General settings',
            overview::clean_pagetitle('General settings | Learning Tools | Local plugins | Plugins | Administration')
        );
        $this->assertSame(get_string('page'), overview::clean_pagetitle(' | '));
    }

    /**
     * The sort order: the admin default until the user chooses one, then the user's choice (GitHub #20).
     */
    public function test_sort_default_and_remembered(): void {
        $tool = 'bookmarks';
        $get = fn() => overview::get_remembered_option($tool, 'sort', overview::SORTS, overview::get_default_sort($tool));
        $this->assertSame('newest', $get());

        set_config('defaultsort', 'oldest', 'ltool_bookmarks');
        $this->assertSame('oldest', $get());

        // A chosen sort order is used and remembered.
        $_GET['sort'] = 'course';
        $this->assertSame('course', $get());
        unset($_GET['sort']);
        $this->assertSame('course', get_user_preferences('ltool_bookmarks_sort'));
        $this->assertSame('course', $get());

        // Unknown values are ignored and not remembered.
        $_GET['sort'] = 'random';
        $this->assertSame('course', $get());
        unset($_GET['sort']);
        $this->assertSame('course', get_user_preferences('ltool_bookmarks_sort'));

        // Another user still gets the admin default.
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('oldest', $get());

        // The preference is part of the privacy export.
        \ltool_bookmarks\privacy\provider::export_user_preferences($this->student->id);
        $prefs = \core_privacy\local\request\writer::with_context(\context_system::instance())
            ->get_user_preferences('ltool_bookmarks');
        $this->assertSame('course', $prefs->ltool_bookmarks_sort->value);
    }
}
