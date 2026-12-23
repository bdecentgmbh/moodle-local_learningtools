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
 * External functions for the report learning tool.
 *
 * @package   ltool_report
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_report;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External API for submitting an issue report.
 */
class external extends external_api {
    /**
     * Parameters for submit_report.
     *
     * @return external_function_parameters
     */
    public static function submit_report_parameters() {
        return new external_function_parameters(
            [
                'contextid' => new external_value(PARAM_INT, 'The page context id'),
                'formdata' => new external_value(PARAM_RAW, 'JSON encoded page identity, issue type and description'),
            ]
        );
    }

    /**
     * Submit an issue report and notify the resolved recipients.
     *
     * @param int $contextid page context id
     * @param string $formdata JSON page identity, issue type and description
     * @return array|string result, or '' when the request is rejected
     */
    public static function submit_report($contextid, $formdata) {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/ltool/report/lib.php');
        $params = self::validate_parameters(
            self::submit_report_parameters(),
            ['contextid' => $contextid, 'formdata' => $formdata]
        );
        // Recipients are resolved from the page context, so the user must have access to it.
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        require_capability('ltool/report:createreport', $context);
        if (!ltool_report_is_report_status()) {
            throw new \moodle_exception('invalidaccess');
        }
        // The report is always submitted by the current user.
        $data = (array) json_decode($params['formdata']);
        return ltool_report_user_submit_report($context->id, $data);
    }

    /**
     * Return structure for submit_report.
     *
     * @return external_single_structure
     */
    public static function submit_report_returns() {
        return new external_single_structure(
            [
                'success' => new external_value(PARAM_BOOL, 'Whether the report was submitted'),
                'message' => new external_value(PARAM_TEXT, 'Notification message'),
                'notificationtype' => new external_value(PARAM_TEXT, 'Notification type'),
            ]
        );
    }
}
