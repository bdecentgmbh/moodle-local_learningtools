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

namespace ltool_note\form;

use context;
use context_system;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');

/**
 * Edit a note in a dialog, from the notes page, the drawer or the Take notes dialog (GitHub #15).
 *
 * The same checks as the edit page (editlist.php), which stays as the fallback without JavaScript.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class edit_note extends \core_form\dynamic_form {
    /** @var stdClass|null The note. */
    protected $note = null;

    /**
     * The note being edited.
     *
     * @return stdClass
     */
    protected function get_note(): stdClass {
        global $DB;
        if ($this->note === null) {
            $this->note = $DB->get_record('ltool_note_data', ['id' => $this->optional_param('id', 0, PARAM_INT)], '*', MUST_EXIST);
        }
        return $this->note;
    }

    /**
     * The form: the note editor and the list the note was opened from.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('editor', 'noteeditor', get_string('note', 'local_learningtools'), ['rows' => 8]);
        $mform->setType('noteeditor', PARAM_RAW);
        foreach (['id', 'courseid', 'userid', 'teacher'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
        }
    }

    /**
     * The context of the note's page.
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context::instance_by_id($this->get_note()->contextid, IGNORE_MISSING) ?: context_system::instance();
    }

    /**
     * The user may edit the note in the list it was opened from.
     */
    protected function check_access_for_dynamic_submission(): void {
        $allowed = ltool_note_require_edit_access(
            $this->get_note(),
            $this->optional_param('courseid', 0, PARAM_INT),
            $this->optional_param('userid', 0, PARAM_INT),
            (bool) $this->optional_param('teacher', 0, PARAM_INT)
        );
        if (!$allowed) {
            throw new \moodle_exception('invalidrecord', 'error', '', 'ltool_note_data');
        }
    }

    /**
     * Loads the note into the editor; notes are stored as entered, so they are cleaned first.
     */
    public function set_data_for_dynamic_submission(): void {
        $note = $this->get_note();
        $this->set_data([
            'id' => $note->id,
            'courseid' => $this->optional_param('courseid', 0, PARAM_INT),
            'userid' => $this->optional_param('userid', 0, PARAM_INT),
            'teacher' => $this->optional_param('teacher', 0, PARAM_INT),
            'noteeditor' => ['text' => clean_text((string) $note->note, FORMAT_HTML), 'format' => FORMAT_HTML],
        ]);
    }

    /**
     * Saves the note.
     *
     * @return array id, the formatted note to show in place, and whether it changed
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $note = $this->get_note();
        $changed = ltool_note_update_note($note, (string) $data->noteeditor['text'], (int) $data->userid);
        $note->note = $data->noteeditor['text'];
        return [
            'id' => (int) $note->id,
            'note' => ltool_note_format_note($note),
            'changed' => $changed,
        ];
    }

    /**
     * The edit page of the note.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/local/learningtools/ltool/note/editlist.php', ['edit' => $this->get_note()->id]);
    }
}
