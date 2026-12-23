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
 * Upgrade helpers of ltool_note.
 *
 * @package    ltool_note
 * @copyright  bdecent GmbH 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Make the itemtype and itemid columns match install.xml.
 *
 * The 2025 upgrade added itemtype as char(50) NOT NULL DEFAULT 'page' with an index on (itemtype, itemid),
 * while new installs have char(255) nullable without default and no index.
 */
function ltool_note_upgrade_fix_itemtype_schema(): void {
    global $DB;
    $dbman = $DB->get_manager();
    $table = new xmldb_table('ltool_note_data');

    $index = new xmldb_index('itemtype_itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemtype', 'itemid']);
    if ($dbman->index_exists($table, $index)) {
        $dbman->drop_index($table, $index);
    }

    $fields = [];
    $fields[] = new xmldb_field('itemtype', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'pageurl');
    // Fields added by the 2025 upgrade as NOT NULL, nullable in install.xml.
    $fields[] = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'itemtype');
    $fields[] = new xmldb_field('printstatus', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'itemid');
    foreach ($fields as $field) {
        if ($dbman->field_exists($table, $field)) {
            // Generates the full column definition: length, null and default.
            $dbman->change_field_type($table, $field);
        }
    }
}

/**
 * Records of normal pages carry itemtype '' (only Content Designer chapters have one); upgraded sites stored 'page'.
 */
function ltool_note_upgrade_fix_page_itemtype(): void {
    global $DB;
    $DB->set_field('ltool_note_data', 'itemtype', '', ['itemtype' => 'page']);
}
