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
 * Upgrade steps of the focus tool.
 *
 * @package   ltool_focus
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the focus tool.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_ltool_focus_upgrade($oldversion) {
    global $CFG;

    if ($oldversion < 2026120100) {
        // The focus mode styles moved to styles.css, and the "focusmodecss" setting now holds only
        // additional CSS. Clear it where it still holds one of the former defaults (compared without
        // whitespace), which hide the whole page on Moodle 4.5 and later; keep CSS an admin wrote.
        require_once($CFG->dirroot . '/local/learningtools/ltool/focus/lib.php');
        $formerdefaults = [
            '3e0ca041d565d0acf04b3b02ca2243de585a656d', // Version 1.1 (Moodle 4.0) and later.
            '2ac7dbea56ebd3256ee3bb0c8ad5d091fd8a2e72', // Version 1.0.
        ];
        $css = (string) get_config('ltool_focus', 'focusmodecss');
        if (in_array(sha1(preg_replace('/\s+/', '', $css)), $formerdefaults)) {
            set_config('focusmodecss', '', 'ltool_focus');
        }
        // Rebuild the stylesheet file: none when there is no additional CSS.
        get_file_storage()->delete_area_files(context_system::instance()->id, 'ltool_focus', 'focuscss');
        ltool_focus_create_focus_temp_cssfile();

        upgrade_plugin_savepoint(true, 2026120100, 'ltool', 'focus');
    }

    return true;
}
