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
 * @package   ltool_bookmarks
 * @copyright bdecent GmbH 2021
 * @category  event
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_bookmarks;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * define external class.
 */
class external extends external_api {
    /**
     * Parameters defintion to get added user bookmarks.
     *
     * @return array list of option parameters
     */
    public static function save_userbookmarks_parameters() {

        return new external_function_parameters(
            [
                'contextid' => new external_value(PARAM_INT, 'The context id for the course'),
                'formdata' => new external_value(PARAM_RAW, 'The data from the user bookmarks'),
            ]
        );
    }

    /**
     * Save the user bookmarks.
     * @param int $contextid contextid
     * @param mixed $formdata user data
     * @return array Bookmarks save info details.
     */
    public static function save_userbookmarks($contextid, $formdata) {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/ltool/bookmarks/lib.php');
        $params = self::validate_parameters(
            self::save_userbookmarks_parameters(),
            ['contextid' => $contextid, 'formdata' => $formdata]
        );
        // The bookmark is saved in the page context, so the user must have access to it.
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        require_capability('ltool/bookmarks:createbookmarks', $context);
        if (!ltool_bookmarks_is_bookmarks_status()) {
            throw new \moodle_exception('invalidaccess');
        }
        // Parse serialize form data. The bookmark is always saved for the current user.
        $data = (array) json_decode($params['formdata']);
        return ltool_bookmarks_user_save_bookmarks($context->id, $data);
    }

    /**
     * Return parameters define for save bookmars status.
     */
    public static function save_userbookmarks_returns() {

        return new external_single_structure(
            [
                'bookmarksstatus' => new external_value(PARAM_BOOL, 'save bookmarks status'),
                'bookmarksmsg' => new external_value(PARAM_TEXT, 'bookmarks message'),
                'notificationtype' => new external_value(PARAM_TEXT, 'Notification type'),
            ]
        );
    }
}
