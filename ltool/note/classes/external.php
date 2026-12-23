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
 * External functions definition and returns.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @category  event
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_note;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;

/**
 * Define external class.
 */
class external extends external_api {
    /**
     * Parameters defintion to get added user note.
     *
     * @return array list of option parameters
     */
    public static function save_usernote_parameters() {

        return new external_function_parameters(
            [
                'contextid' => new external_value(PARAM_INT, 'The context id for the course'),
                'formdata' => new external_value(PARAM_RAW, 'The data from the user notes'),
            ]
        );
    }

    /**
     * Save the user notes.
     * @param int $contextid context id
     * @param mixed $formdata user data
     * @return int page user notes details.
     */
    public static function save_usernote($contextid, $formdata) {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');
        $validparams = self::validate_parameters(
            self::save_usernote_parameters(),
            ['contextid' => $contextid, 'formdata' => $formdata]
        );
        // The note is saved in the page context, so the user must have access to it.
        $context = \context::instance_by_id($validparams['contextid']);
        self::validate_context($context);
        require_capability('ltool/note:createnote', $context);
        if (!ltool_note_is_note_status()) {
            throw new \moodle_exception('invalidaccess');
        }
        // Parse serialize form data. The note is always saved for the current user.
        parse_str($validparams['formdata'], $data);
        return ltool_note_user_save_notes($context->id, $data);
    }

    /**
     * Return parameters define for save notes status.
     */
    public static function save_usernote_returns() {
        return new external_value(PARAM_INT, 'Count of Page user notes');
    }
}
