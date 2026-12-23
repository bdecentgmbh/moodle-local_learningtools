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
 * Define upgrade function
 * @package    ltool_bookmarks
 * @copyright  bdecent GmbH 2021
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * ltool_bookmarks upgrade function.
 * @param int $oldversion old plugin version
 * @return bool
 */
function xmldb_ltool_bookmarks_upgrade($oldversion) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/local/learningtools/ltool/bookmarks/db/upgradelib.php');
    $dbman = $DB->get_manager();
    if ($oldversion < 2021102700) {
        $table = new xmldb_table('learningtools_bookmarks');
        $field = new xmldb_field(
            'pagetitle',
            XMLDB_TYPE_CHAR,
            '500',
            null,
            null,
            null,
            null,
            'pagetype'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $pageurlfield = new xmldb_field(
            'pageurl',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'pagetitle'
        );
        $dbman->change_field_type($table, $pageurlfield);
        upgrade_plugin_savepoint(true, 2021102700, 'ltool', 'bookmarks');
    }
    if ($oldversion < 2022022600) {
        $oldtable = new xmldb_table('learningtools_bookmarks');
        if ($dbman->table_exists($oldtable)) {
            $dbman->rename_table($oldtable, 'ltool_bookmarks_data');
        }
        upgrade_plugin_savepoint(true, 2022022600, 'ltool', 'bookmarks');
    }

    if ($oldversion < 2025041700) {
        // Modify the bookmarks table to support itemtype and itemid.
        $table = new xmldb_table('ltool_bookmarks_data');

        // Add itemtype field if it doesn't exist.
        $field = new xmldb_field('itemtype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'page', 'pageurl');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add itemid field if it doesn't exist.
        $field = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'itemtype');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Update existing records to use the new fields.
        $DB->execute("UPDATE {ltool_bookmarks_data} SET itemtype = 'page', itemid = 0");

        // Create index for the new fields.
        $index = new xmldb_index('itemtype_itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemtype', 'itemid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Savepoint reached.
        upgrade_plugin_savepoint(true, 2025041700, 'ltool', 'bookmarks');
    }

    if ($oldversion < 2026120300) {
        // Match install.xml (itemtype char(255) nullable) and use '' for normal pages instead of 'page'.
        ltool_bookmarks_upgrade_fix_itemtype_schema();
        ltool_bookmarks_upgrade_fix_page_itemtype();
        ltool_bookmarks_upgrade_remove_duplicates();
        upgrade_plugin_savepoint(true, 2026120300, 'ltool', 'bookmarks');
    }

    return true;
}
