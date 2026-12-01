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
 * ltool plugin "Learning Tools Schedule" - library file.
 *
 * @package   ltool_schedule
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/local/learningtools/lib.php');
require_once($CFG->libdir . '/formslib.php');

/**
 * Define user edit the schedulebox form.
 */
class ltool_schedule_editbox extends moodleform {
    /**
     * Adds element to form
     */
    public function definition() {
        global $DB;

        $user = $this->_customdata['user'];
        $course = $this->_customdata['course'];
        $pageurl = $this->_customdata['pageurl'];
        $pagetitle = $this->_customdata['pagetitle'];
        $cm = $this->_customdata['cm'];

        $mform = $this->_form;
        // Title.
        $mform->addElement('text', 'schedulename', get_string('schedulename', 'ltool_schedule'), 'size="50"');
        $mform->setDefault('schedulename', $pagetitle);
        $mform->addRule('schedulename', get_string('required'), 'required', null, 'client');
        $mform->setType('schedulename', PARAM_TEXT);
        $mform->addHelpButton('schedulename', 'schedulename', 'ltool_schedule');

        // Event time start field.
        $mform->addElement(
            'date_time_selector',
            'scheduletimestart',
            get_string('scheduletimestart', 'ltool_schedule'),
            ['defaulttime' => time()]
        );
        $mform->addHelpButton('scheduletimestart', 'scheduletimestart', 'ltool_schedule');

        // Description.
        $mform->addElement(
            'textarea',
            'scheduledesc',
            get_string('scheduledesc', 'ltool_schedule'),
            'wrap="virtual" rows="8" cols="60"'
        );
        $mform->setType('scheduledesc', PARAM_TEXT);
        $mform->addHelpButton('scheduledesc', 'scheduledesc', 'ltool_schedule');

        // Duration.
        $mform->addElement('text', 'scheduleduration', get_string('scheduleduration', 'ltool_schedule'));
        $mform->setType('scheduleduration', PARAM_INT);
        $mform->addHelpButton('scheduleduration', 'scheduleduration', 'ltool_schedule');

        $mform->addElement('hidden', 'user');
        $mform->setDefault('user', $user);
        $mform->setType('user', PARAM_INT);

        $mform->addElement('hidden', 'course');
        $mform->setDefault('course', $course);
        $mform->setType('course', PARAM_INT);

        $mform->addElement('hidden', 'cm');
        $mform->setDefault('cm', $cm);
        $mform->setType('cm', PARAM_INT);

        $mform->addElement('hidden', 'pageurl');
        $mform->setDefault('pageurl', $pageurl);
        $mform->setType('pageurl', PARAM_URL);
    }
}

/**
 * Learning tools schedule template function.
 * @param array $templatecontent template content
 * @return string display html content.
 */
function ltool_schedule_render_template($templatecontent) {
    global $OUTPUT;
    return $OUTPUT->render_from_template('ltool_schedule/schedule', $templatecontent);
}

/**
 * Implemented the schedule tool js.
 *
 * @return void
 */
function ltool_schedule_load_js_config() {
    global $PAGE, $USER;
    $params['pagetitle'] = $PAGE->title;
    $params['contextid'] = $PAGE->context->id;
    $params['user'] = $USER->id;
    $params['pageurl'] = $PAGE->url->out(false);
    $params['course'] = $PAGE->course->id;
    $params['cm'] = !empty($PAGE->cm->id) ? $PAGE->cm->id : 0;
    $PAGE->requires->js_call_amd('ltool_schedule/schedule', 'init', [$params]);
}

/**
 * Load the schedule form in display to the modal.
 *
 * @param array $args
 * @return string display form
 */
function ltool_schedule_output_fragment_get_schedule_form($args) {
    $schedulebox = html_writer::start_tag('div', ['id' => 'ltoolschedule-editorbox']);
    $mform = new ltool_schedule_editbox(null, $args);
    $schedulebox .= $mform->render();
    $schedulebox .= html_writer::end_tag('div');
    return $schedulebox;
}

/**
 * Whether the schedule tool is enabled.
 *
 * @return bool
 */
function ltool_schedule_is_schedule_status() {
    global $DB;
    $record = $DB->get_record('local_learningtools_products', ['shortname' => 'schedule']);
    return !empty($record->status);
}

/**
 * Create a user calendar event from the submitted schedule form (web service ltool_schedule_create_event).
 *
 * @param context $context the page context, already validated by the caller
 * @param string $formdata the serialised schedule form
 * @return bool whether the event was created (false when the form is invalid)
 */
function ltool_schedule_create_event(context $context, string $formdata): bool {
    global $CFG, $USER;
    require_once($CFG->dirroot . '/calendar/lib.php');

    // The schedule tool is a course tool: check it is enabled and allowed in the page's course.
    $coursecontext = $context->get_course_context(false);
    if (!ltool_schedule_is_schedule_status() || !$coursecontext || $coursecontext->instanceid == SITEID) {
        throw new moodle_exception('invalidaccess');
    }
    require_capability('ltool/schedule:createschedule', $coursecontext);

    // Read the data through the form, so its sesskey check and parameter cleaning apply.
    parse_str($formdata, $formvalues);
    $customdata = [
        'user' => $USER->id,
        'course' => $coursecontext->instanceid,
        'pageurl' => '',
        'pagetitle' => '',
        'cm' => 0,
    ];
    $mform = new ltool_schedule_editbox(null, $customdata, 'post', '', null, true, $formvalues);
    $data = $mform->get_data();
    if (!$data || trim($data->schedulename) === '') {
        return false;
    }

    $scheduledesc = '';
    if (!empty($data->scheduledesc)) {
        $scheduledesc = s($data->scheduledesc);
        $pageurl = local_learningtools_clean_pageurl($data->pageurl ?? '');
        if ($pageurl !== '') {
            $scheduledesc .= ' ' . html_writer::link(new moodle_url($pageurl), get_string('visitpage', 'local_learningtools'));
        }
    }
    $event = new stdClass();
    $event->type = CALENDAR_EVENT_TYPE_STANDARD;
    $event->eventtype = 'user';
    $event->name = $data->schedulename;
    $event->description = $scheduledesc;
    $event->format = FORMAT_HTML;
    $event->courseid = 0;
    $event->groupid = 0;
    $event->userid = $USER->id;
    $event->timestart = $data->scheduletimestart;
    $event->timeduration = !empty($data->scheduleduration) ? max(0, $data->scheduleduration) * MINSECS : 0;
    $event->visible = 1;
    calendar_event::create($event);
    return true;
}
