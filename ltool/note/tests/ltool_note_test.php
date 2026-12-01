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
 * Note ltool lib test cases defined.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace ltool_note;

/**
 * Note subplugin for learningtools phpunit test cases defined.
 * @runTestsInSeparateProcesses
 */
final class ltool_note_test extends \advanced_testcase {
    /**
     * Summary of context
     * @var object
     */
    public $context;

    /**
     * Summary of page
     * @var object
     */
    public $page;

    /**
     * Create custom page instance and set admin user as loggedin user.
     *
     * @return void
     */
    public function setup(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->context = \context_course::instance($course->id);
        $page = new \moodle_page();
        $page->set_context($this->context);
        $page->set_course($course);
        $page->set_title('Course: Course 1');
        $page->set_pagelayout('standard');
        $page->set_pagetype('course-view');
        $page->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $this->page = $page;
    }

    /**
     * Generate data to create note.
     *
     * @return array
     */
    public function create_note(): array {
        global $CFG, $DB;
        $toolobj = new \ltool_note\note();
        $tool = $DB->get_record('local_learningtools_products', ['shortname' => 'note']);
        $data = $this->get_note_info($toolobj, $tool);
        $data['ltnoteeditor'] = 'Test note';
        return $data;
    }

    /**
     * Test the note save method and the triggered event have correct context.
     * @covers ::ltool_note_user_save_notes
     * @return void
     */
    public function test_save_note(): void {

        $data = $this->create_note();
        $sink = $this->redirectEvents();
        ltool_note_user_save_notes($this->context->id, $data);
        $events = $sink->get_events();
        $event = reset($events);
        $this->assertInstanceOf('\ltool_note\event\ltnote_created', $event);
        $this->assertEquals($this->context, $event->get_context());
    }

    /**
     * Test created notes count.
     * @covers ::ltool_note_get_userpage_countnotes
     * @return void
     */
    public function test_note_count(): void {

        $data = $this->create_note();
        ltool_note_user_save_notes($this->context->id, $data);
        $data1 = $this->create_note();
        ltool_note_user_save_notes($this->context->id, $data1);
        $args = [
            'contextid' => $data['contextid'],
            'pagetype' => $data['pagetype'],
            'user' => $data['user'],
            'pageurl' => $data['pageurl'],
        ];
        $count = ltool_note_get_userpage_countnotes($args);
        $this->assertEquals(2, $count);
        $notes = local_learningtools_check_instanceof_block((object) $data);
        $this->assertEquals('course', $notes->instance);
    }

    /**
     * Notes are only grouped under day headings when they span more than one day.
     * @covers ::ltool_note_get_contextuser_notes
     * @return void
     */
    public function test_notes_grouped_only_across_multiple_days(): void {
        global $DB, $PAGE;
        $PAGE->set_url('/');

        // Two notes created on the same day must render flat (no date heading).
        $data = $this->create_note();
        ltool_note_user_save_notes($this->context->id, $data);
        ltool_note_user_save_notes($this->context->id, $data);
        $args = [
            'contextid' => $data['contextid'],
            'pagetype' => $data['pagetype'],
            'user' => $data['user'],
            'pageurl' => $data['pageurl'],
        ];
        $this->assertStringNotContainsString('lt-notes-daylabel', ltool_note_get_contextuser_notes($args));

        // Move one note to the previous day: the notes now span two days and must be grouped.
        $first = $DB->get_records('ltool_note_data', ['contextid' => $this->context->id], 'id ASC', '*', 0, 1);
        $first = reset($first);
        $DB->set_field('ltool_note_data', 'timecreated', $first->timecreated - DAYSECS - 100, ['id' => $first->id]);
        $html = ltool_note_get_contextuser_notes($args);
        $this->assertStringContainsString('lt-notes-daylabel', $html);
        $this->assertStringContainsString(get_string('today', 'calendar'), $html);
        $this->assertStringContainsString(get_string('yesterday', 'calendar'), $html);
    }

    /**
     * The newest two days of notes are open, or more days until five notes show; older days are hidden.
     * @covers ::ltool_note_get_contextuser_notes
     * @covers ::ltool_note_day_label
     * @return void
     */
    public function test_older_days_are_hidden(): void {
        global $DB, $PAGE;
        $PAGE->set_url('/');
        $data = $this->create_note();
        $args = [
            'contextid' => $data['contextid'],
            'pagetype' => $data['pagetype'],
            'pageurl' => $data['pageurl'],
        ];
        // One note on each of the last seven days.
        for ($i = 0; $i < 7; $i++) {
            ltool_note_user_save_notes($this->context->id, $data);
        }
        $ids = array_keys($DB->get_records('ltool_note_data', ['contextid' => $this->context->id], 'id ASC', 'id'));
        foreach (array_values($ids) as $daysago => $id) {
            $DB->set_field('ltool_note_data', 'timecreated', time() - $daysago * DAYSECS, ['id' => $id]);
        }
        $html = ltool_note_get_contextuser_notes($args);
        // Five days (five notes) are open, the two oldest are behind the button.
        $this->assertSame(2, substr_count($html, 'data-region="lt-notes-older"'));
        $this->assertStringContainsString(get_string('showoldernotes', 'ltool_note', 2), $html);

        // Labels: weekday within a week, then the date.
        $today = usergetmidnight(time());
        $this->assertSame(userdate($today - 3 * DAYSECS, '%A'), ltool_note_day_label($today - 3 * DAYSECS, $today));
        $this->assertSame(
            userdate($today - 8 * DAYSECS, get_string('strftimedaydate', 'langconfig')),
            ltool_note_day_label($today - 8 * DAYSECS, $today)
        );
    }

    /**
     * Case to test the external method to create/delete notes.
     * @covers \ltool_note\external::save_usernote
     * @runInSeparateProcess
     * @return void
     */
    public function test_external_test(): void {
        global $CFG, $DB, $USER;
        $data = $this->create_note();
        $data = str_replace('amp;', '', http_build_query($data));
        // Redirect all events. Created event must trigger when the note saved.
        $sink = $this->redirectEvents();
        $notecount = \ltool_note\external::save_usernote($this->context->id, $data);
        $events = $sink->get_events();
        $event = reset($events);
        $this->assertInstanceOf('\ltool_note\event\ltnote_created', $event);
        $this->assertEquals($this->context, $event->get_context());
        $notecount = \ltool_note\external::save_usernote($this->context->id, $data);
        $this->assertEquals(2, $notecount);
    }

    /**
     * Generate and fetch data for create new note instnace.
     *
     * @param  mixed $toolobj
     * @param  mixed $tool
     * @return void
     */
    public function get_note_info($toolobj, $tool) {
        global $DB, $USER;
        $data = $toolobj->get_tool_info();
        $data['course'] = $this->page->course->id;
        $data['pageurl'] = $this->page->url->out(false);
        $data['pagetype'] = $this->page->pagetype;
        $data['contextlevel'] = $this->page->context->contextlevel;
        $data['contextid'] = $this->page->context->id;
        $data['pagetitle'] = $this->page->title;
        $data['user'] = $USER->id;
        $data['ltnote'] = true;
        return $data;
    }

    /**
     * Loading the notes config must not need the page course.
     *
     * The user profile page sets no course on $PAGE. Asking the theme for its CSS URLs there made
     * themes such as Boost Union read $PAGE->category, which throws "Attempt to get the course
     * category for this page before the course was set".
     *
     * @covers ::ltool_note_load_js_config
     */
    public function test_load_js_config_without_page_course(): void {
        global $CFG, $PAGE, $USER;
        require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');

        // Boost Union is the theme that reported the error; use it when it is installed.
        if (\core_component::get_component_directory('theme_boost_union')) {
            $CFG->theme = 'boost_union';
        }

        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_user::instance($USER->id));
        $PAGE->set_url(new \moodle_url('/user/profile.php', ['id' => $USER->id]));
        $PAGE->set_pagelayout('mypublic');

        ltool_note_load_js_config();

        $this->assertStringContainsString('ltool_note_config', $PAGE->requires->get_end_code());
    }
}
