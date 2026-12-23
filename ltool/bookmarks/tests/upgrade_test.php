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
 * Upgrade of the itemtype column of ltool_bookmarks.
 *
 * @package   ltool_bookmarks
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_bookmarks;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/learningtools/ltool/bookmarks/db/upgradelib.php');

/**
 * Upgrade of the itemtype column of ltool_bookmarks.
 */
final class upgrade_test extends \advanced_testcase {
    /**
     * Add a record.
     *
     * @param array $fields
     * @return int id
     */
    private function add(array $fields): int {
        global $DB;
        $fields += ['course' => 1, 'pagetype' => 'mod-page-view', 'itemid' => 0, 'timemodified' => 0];
        return $DB->insert_record('ltool_bookmarks_data', $fields);
    }

    /**
     * Records with itemtype 'page' of upgraded sites become normal page records ('').
     *
     * @covers ::ltool_bookmarks_upgrade_fix_page_itemtype
     */
    public function test_fix_page_itemtype(): void {
        global $DB;
        $this->resetAfterTest();
        $page = $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => 'x', 'itemtype' => 'page', 'timecreated' => 1]);
        $chapter = $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => 'x', 'itemtype' => 'chapter', 'itemid' => 3,
            'timecreated' => 1]);
        ltool_bookmarks_upgrade_fix_page_itemtype();
        $this->assertSame('', $DB->get_field('ltool_bookmarks_data', 'itemtype', ['id' => $page]));
        $this->assertSame('chapter', $DB->get_field('ltool_bookmarks_data', 'itemtype', ['id' => $chapter]));
    }

    /**
     * Duplicates created while the itemtype was 'page' are removed; the oldest bookmark is kept.
     *
     * @covers ::ltool_bookmarks_upgrade_remove_duplicates
     */
    public function test_remove_duplicates(): void {
        global $DB;
        $this->resetAfterTest();
        $url = (new \moodle_url('/mod/page/view.php', ['id' => 5]))->out(false);
        $other = (new \moodle_url('/mod/page/view.php', ['id' => 6]))->out(false);
        $old = $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => $url, 'itemtype' => 'page', 'timecreated' => 100]);
        $dup = $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => $url, 'itemtype' => '', 'timecreated' => 200]);
        $dup2 = $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => $url, 'itemtype' => '', 'timecreated' => 300]);
        // Not duplicates: other user, other page, other context, a chapter of the page.
        $keep = [
            $this->add(['userid' => 3, 'contextid' => 10, 'pageurl' => $url, 'itemtype' => '', 'timecreated' => 200]),
            $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => $other, 'itemtype' => '', 'timecreated' => 200]),
            $this->add(['userid' => 2, 'contextid' => 11, 'pageurl' => $url, 'itemtype' => '', 'timecreated' => 200]),
            $this->add(['userid' => 2, 'contextid' => 10, 'pageurl' => $url, 'itemtype' => 'chapter', 'itemid' => 4,
                'timecreated' => 200]),
        ];

        ltool_bookmarks_upgrade_fix_page_itemtype();
        $this->assertEquals(2, ltool_bookmarks_upgrade_remove_duplicates());

        $this->assertTrue($DB->record_exists('ltool_bookmarks_data', ['id' => $old, 'itemtype' => '']));
        $this->assertFalse($DB->record_exists('ltool_bookmarks_data', ['id' => $dup]));
        $this->assertFalse($DB->record_exists('ltool_bookmarks_data', ['id' => $dup2]));
        foreach ($keep as $id) {
            $this->assertTrue($DB->record_exists('ltool_bookmarks_data', ['id' => $id]));
        }
        // Nothing left to remove.
        $this->assertEquals(0, ltool_bookmarks_upgrade_remove_duplicates());
    }

    /**
     * The column created by the 2025 upgrade (char(50) NOT NULL DEFAULT 'page' with an index) is changed
     * to the install.xml definition.
     *
     * @covers ::ltool_bookmarks_upgrade_fix_itemtype_schema
     */
    public function test_fix_itemtype_schema(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('ltool_bookmarks_data');
        $index = new \xmldb_index('itemtype_itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemtype', 'itemid']);
        try {
            // The schema of upgraded sites.
            $dbman->change_field_type($table, new \xmldb_field(
                'itemtype',
                XMLDB_TYPE_CHAR,
                '50',
                null,
                XMLDB_NOTNULL,
                null,
                'page',
                'pageurl'
            ));
            $dbman->change_field_type($table, new \xmldb_field(
                'itemid',
                XMLDB_TYPE_INTEGER,
                '10',
                null,
                XMLDB_NOTNULL,
                null,
                '0',
                'itemtype'
            ));
            $dbman->add_index($table, $index);

            ltool_bookmarks_upgrade_fix_itemtype_schema();
        } finally {
            // Leave the table as installed, whatever happened.
            if ($dbman->index_exists($table, $index)) {
                $dbman->drop_index($table, $index);
            }
            $installed = new \xmldb_field('itemtype', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'pageurl');
            $columns = $DB->get_columns('ltool_bookmarks_data', false);
            if ($columns['itemtype']->max_length != 255 || $columns['itemtype']->not_null) {
                $dbman->change_field_type($table, $installed);
                $dbman->change_field_type($table, new \xmldb_field(
                    'itemid',
                    XMLDB_TYPE_INTEGER,
                    '10',
                    null,
                    null,
                    null,
                    '0',
                    'itemtype'
                ));
                $this->fail('The schema was not changed');
            }
        }
        $columns = $DB->get_columns('ltool_bookmarks_data', false);
        $this->assertEquals(255, $columns['itemtype']->max_length);
        $this->assertFalse((bool) $columns['itemtype']->not_null);
        $this->assertFalse((bool) $columns['itemtype']->has_default);
        $this->assertFalse((bool) $columns['itemid']->not_null);
        $this->assertEmpty($DB->get_indexes('ltool_bookmarks_data'));
        // A record without itemtype can be stored again.
        $this->assertNotEmpty($this->add(['userid' => 2, 'contextid' => 1, 'timecreated' => 1]));
    }
}
