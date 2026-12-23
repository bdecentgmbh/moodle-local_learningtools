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
        // The focus mode styles moved to styles.css; the setting now holds only additional CSS.
        require_once($CFG->dirroot . '/local/learningtools/ltool/focus/lib.php');
        ltool_focus_clear_former_default_css();

        upgrade_plugin_savepoint(true, 2026120100, 'ltool', 'focus');
    }

    return true;
}
