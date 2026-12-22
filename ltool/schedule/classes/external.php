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
 * External functions of the schedule learning tool.
 *
 * @package   ltool_schedule
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_schedule;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External API of the schedule tool.
 */
class external extends external_api {
    /**
     * Parameters for create_event.
     *
     * @return external_function_parameters
     */
    public static function create_event_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The page context id'),
            'formdata' => new external_value(PARAM_RAW, 'The serialised schedule form'),
        ]);
    }

    /**
     * Create a calendar event of the current user from the schedule form.
     *
     * @param int $contextid page context id
     * @param string $formdata serialised schedule form
     * @return array success and message
     */
    public static function create_event($contextid, $formdata) {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/ltool/schedule/lib.php');
        $params = self::validate_parameters(
            self::create_event_parameters(),
            ['contextid' => $contextid, 'formdata' => $formdata]
        );
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        // Checks that the tool is enabled, the course and the capability, and validates the form.
        $created = ltool_schedule_create_event($context, $params['formdata']);
        return [
            'success' => $created,
            'message' => $created ? get_string('successtoolschedule', 'local_learningtools') : '',
        ];
    }

    /**
     * Return structure for create_event.
     *
     * @return external_single_structure
     */
    public static function create_event_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the event was created'),
            'message' => new external_value(PARAM_TEXT, 'Notification message'),
        ]);
    }
}
