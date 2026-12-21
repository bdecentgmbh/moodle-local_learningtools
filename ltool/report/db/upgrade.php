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
 * Upgrade steps of the Report tool.
 *
 * @package    ltool_report
 * @copyright  2026, bdecent gmbh bdecent.de
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the Report tool.
 *
 * @param int $oldversion Version before the upgrade
 * @return bool
 */
function xmldb_ltool_report_upgrade($oldversion) {
    if ($oldversion < 2026122100) {
        // Content errors and questions go to the page's teachers, as the form says, unless roles are chosen.
        \ltool_report\report::apply_default_roles();
        upgrade_plugin_savepoint(true, 2026122100, 'ltool', 'report');
    }
    return true;
}
