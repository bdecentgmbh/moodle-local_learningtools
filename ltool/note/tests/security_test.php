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
 * Access and input checks of the note tool.
 *
 * @package   ltool_note
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_note;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');

/**
 * Access and input checks of the note tool.
 *
 * @runTestsInSeparateProcesses
 */
final class security_test extends \advanced_testcase {
    /** @var \stdClass the course */
    private $course;

    /** @var \context_course the course context */
    private $context;

    /** @var string url of the course page */
    private $pageurl;

    /**
     * Create a course.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($this->course->id);
        $this->pageurl = (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false);
    }

    /**
     * Note form data as the browser sends it.
     *
     * @param string $note note text
     * @param array $overrides values to replace
     * @return array
     */
    private function note_data(string $note, array $overrides = []): array {
        global $USER;
        return array_merge([
            'course' => $this->course->id,
            'contextlevel' => CONTEXT_COURSE,
            'contextid' => $this->context->id,
            'pagetype' => 'course-view-topics',
            'pagetitle' => 'Course 1',
            'pageurl' => $this->pageurl,
            'user' => $USER->id,
            'itemtype' => '',
            'itemid' => 0,
            'ltnoteeditor' => $note,
        ], $overrides);
    }

    /**
     * The note form fragment never lists another user's notes, whatever user the client asks for.
     *
     * @covers ::ltool_note_output_fragment_get_note_form
     * @covers ::ltool_note_get_contextuser_notes
     */
    public function test_fragment_does_not_return_other_users_notes(): void {
        $owner = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');

        $this->setUser($owner);
        ltool_note_user_save_notes($this->context->id, $this->note_data('Secret note of the owner'));

        $args = [
            'context' => $this->context,
            'contextid' => $this->context->id,
            'user' => $owner->id,
            'course' => $this->course->id,
            'contextlevel' => CONTEXT_COURSE,
            'pagetype' => 'course-view-topics',
            'pagetitle' => 'Course 1',
            'pageurl' => $this->pageurl,
        ];
        $this->assertStringContainsString('Secret note of the owner', ltool_note_output_fragment_get_note_form($args));

        $this->setUser($other);
        $html = ltool_note_output_fragment_get_note_form($args);
        $this->assertStringNotContainsString('Secret note of the owner', $html);
        $this->assertStringNotContainsString('Secret note of the owner', ltool_note_get_contextuser_notes($args));
        $this->assertEquals(0, ltool_note_get_userpage_countnotes($args));
    }

    /**
     * Notes are displayed through format_text, so scripts are not output.
     *
     * @covers ::ltool_note_format_note
     */
    public function test_notes_are_cleaned_on_output(): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);
        ltool_note_user_save_notes($this->context->id, $this->note_data('Hello<script>alert(1)</script>'));

        $html = ltool_note_get_contextuser_notes(['contextid' => $this->context->id, 'pageurl' => $this->pageurl]);
        $this->assertStringContainsString('Hello', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    /**
     * A note can not be stored with a page url that is not on this site.
     *
     * @covers ::ltool_note_user_save_notes
     */
    public function test_save_rejects_javascript_pageurl(): void {
        global $DB;
        $this->setAdminUser();
        foreach (['javascript:alert(1)', 'https://evil.example.org/', ''] as $pageurl) {
            try {
                ltool_note_user_save_notes($this->context->id, $this->note_data('Note', ['pageurl' => $pageurl]));
                $this->fail("The page url '$pageurl' must be rejected");
            } catch (\moodle_exception $e) {
                $this->assertEquals('invalidurl', $e->errorcode);
            }
        }
        $this->assertEquals(0, $DB->count_records('ltool_note_data'));
    }

    /**
     * Course, context level and course module are taken from the context, not from the client.
     *
     * @covers ::ltool_note_user_save_notes
     */
    public function test_save_derives_location_from_context(): void {
        global $DB;
        $this->setAdminUser();
        $othercourse = $this->getDataGenerator()->create_course();
        $data = $this->note_data('Note', ['course' => $othercourse->id, 'contextlevel' => CONTEXT_MODULE]);
        ltool_note_user_save_notes($this->context->id, $data);

        $record = $DB->get_record('ltool_note_data', []);
        $this->assertEquals($this->course->id, $record->course);
        $this->assertEquals(CONTEXT_COURSE, $record->contextlevel);
        $this->assertEquals(0, $record->coursemodule);
    }

    /**
     * Saving a note into a course the user can not access fails.
     *
     * @covers \ltool_note\external::save_usernote
     */
    public function test_external_save_into_inaccessible_course_fails(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        try {
            \ltool_note\external::save_usernote($this->context->id, http_build_query($this->note_data('Note'), '', '&'));
            $this->fail('Saving into a course the user is not enrolled in must fail');
        } catch (\require_login_exception $e) {
            $this->assertEquals(0, $DB->count_records('ltool_note_data'));
        }

        // Once enrolled the same request is saved.
        $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
        $formdata = http_build_query($this->note_data('Note'), '', '&');
        $this->assertEquals(1, \ltool_note\external::save_usernote($this->context->id, $formdata));
    }

    /**
     * The edit dialog (GitHub #15) saves the user's own note and refuses another user's note.
     *
     * @covers \ltool_note\form\edit_note
     * @covers ::ltool_note_require_edit_access
     * @covers ::ltool_note_update_note
     */
    public function test_edit_dialog_access(): void {
        global $DB;
        $owner = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $note = $this->getDataGenerator()->get_plugin_generator('ltool_note')->create_note([
            'userid' => $owner->id, 'courseid' => $this->course->id, 'note' => 'First text',
        ]);
        $submit = function (string $text) use ($note): array {
            $formdata = http_build_query([
                'id' => $note->id,
                'courseid' => 0,
                'userid' => 0,
                'teacher' => 0,
                'noteeditor' => ['text' => $text, 'format' => FORMAT_HTML],
                'sesskey' => sesskey(),
                '_qf__ltool_note_form_edit_note' => 1,
            ], '', '&');
            // The form library checks the sesskey of the request.
            $_POST['sesskey'] = sesskey();
            return \core_form\external\dynamic_form::execute('ltool_note\\form\\edit_note', $formdata);
        };

        $this->setUser($owner);
        $sink = $this->redirectEvents();
        $result = $submit('<p>Edited text</p>');
        $this->assertTrue($result['submitted']);
        $data = json_decode($result['data'], true);
        $this->assertTrue($data['changed']);
        $this->assertStringContainsString('Edited text', $data['note']);
        $this->assertSame('<p>Edited text</p>', $DB->get_field('ltool_note_data', 'note', ['id' => $note->id]));
        $this->assertInstanceOf(\ltool_note\event\ltnote_edited::class, $sink->get_events()[0]);

        $this->setUser($other);
        try {
            $submit('Overwritten by another user');
            $this->fail('Another user must not edit the note.');
        } catch (\moodle_exception $e) {
            $this->assertSame('<p>Edited text</p>', $DB->get_field('ltool_note_data', 'note', ['id' => $note->id]));
        }
    }
}
