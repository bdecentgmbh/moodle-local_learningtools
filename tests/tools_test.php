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

namespace local_learningtools;

/**
 * Every installed tool loads and implements the tool API.
 *
 * Loading a tool class with an incompatible method (for example a static method that clashes with
 * a method of the base class) is a fatal error on every page, so this checks all of them.
 *
 * @package   local_learningtools
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tools_test extends \advanced_testcase {
    /**
     * Each enabled tool is a learningtools object whose base API can be called.
     *
     * @covers ::local_learningtools_get_subplugins
     * @covers \local_learningtools\learningtools::is_available
     */
    public function test_tools_implement_the_api(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/learningtools/lib.php');
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $DB->set_field('local_learningtools_products', 'status', 1);
        local_learningtools_reset_enabled_tools_cache();

        $tools = \local_learningtools_get_subplugins();
        $this->assertNotEmpty($tools);
        foreach ($tools as $shortname => $tool) {
            $this->assertInstanceOf(learningtools::class, $tool, $shortname);
            $this->assertIsBool($tool->is_available(), $shortname);
            $this->assertNotEmpty($tool->get_tool_name(), $shortname);
            $this->assertNotEmpty($tool->get_tool_icon(), $shortname);
        }
    }
}
