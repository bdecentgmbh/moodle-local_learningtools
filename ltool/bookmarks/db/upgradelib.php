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
 * Upgrade helpers of ltool_bookmarks.
 *
 * @package    ltool_bookmarks
 * @copyright  bdecent GmbH 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Make the itemtype and itemid columns match install.xml.
 *
 * The 2025 upgrade added itemtype as char(50) NOT NULL DEFAULT 'page' with an index on (itemtype, itemid),
 * while new installs have char(255) nullable without default and no index.
 */
function ltool_bookmarks_upgrade_fix_itemtype_schema(): void {
    global $DB;
    $dbman = $DB->get_manager();
    $table = new xmldb_table('ltool_bookmarks_data');

    $index = new xmldb_index('itemtype_itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemtype', 'itemid']);
    if ($dbman->index_exists($table, $index)) {
        $dbman->drop_index($table, $index);
    }

    $fields = [];
    $fields[] = new xmldb_field('itemtype', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'pageurl');
    // Field added by the 2025 upgrade as NOT NULL, nullable in install.xml.
    $fields[] = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'itemtype');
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
function ltool_bookmarks_upgrade_fix_page_itemtype(): void {
    global $DB;
    $DB->set_field('ltool_bookmarks_data', 'itemtype', '', ['itemtype' => 'page']);
}

/**
 * Remove duplicate bookmarks created while the itemtype was 'page'.
 *
 * The bookmark toggle did not find the 'page' bookmark and created a second one with ''. Bookmarks of the same
 * user, context, page URL, item type and item are duplicates; the oldest one is kept.
 *
 * @return int number of deleted duplicates
 */
function ltool_bookmarks_upgrade_remove_duplicates(): int {
    global $DB;
    $rs = $DB->get_recordset(
        'ltool_bookmarks_data',
        null,
        'userid, contextid, timecreated, id',
        'id, userid, contextid, pageurl, itemtype, itemid, timecreated'
    );
    $seen = [];
    $group = null;
    $delete = [];
    foreach ($rs as $record) {
        $groupkey = $record->userid . '/' . $record->contextid;
        if ($groupkey !== $group) {
            $group = $groupkey;
            $seen = [];
        }
        $key = (string) $record->pageurl . "\n" . (string) $record->itemtype . "\n" . (int) $record->itemid;
        if (isset($seen[$key])) {
            $delete[] = $record->id;
        } else {
            $seen[$key] = true;
        }
    }
    $rs->close();
    foreach (array_chunk($delete, 500) as $ids) {
        $DB->delete_records_list('ltool_bookmarks_data', 'id', $ids);
    }
    return count($delete);
}
