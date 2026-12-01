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
 * focus ltool lib test cases defined.
 *
 * @package   ltool_focus
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace ltool_focus;

/**
 * focus subplugin for learningtools phpunit test cases defined.
 */
final class ltool_focus_test extends \advanced_testcase {
    /**
     * Create custom page instance and set admin user as loggedin user.
     *
     * @return void
     */
    public function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . "/local/learningtools/ltool/focus/lib.php");
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * The additional CSS is stored as a file, and there is no file without additional CSS.
     *
     * @covers ::ltool_focus_create_focus_temp_cssfile
     * @covers ::ltool_focus_get_focus_css_url
     */
    public function test_ltool_focus_create_focus_temp_cssfile(): void {
        set_config('focusmodecss', '', 'ltool_focus');
        $this->assertNull(ltool_focus_create_focus_temp_cssfile());
        $this->assertSame('', ltool_focus_get_focus_css_url());

        set_config('focusmodecss', '.main-inner { font-size: 1.1rem; }', 'ltool_focus');
        $file = ltool_focus_create_focus_temp_cssfile();
        $this->assertSame('.main-inner { font-size: 1.1rem; }', $file->get_content());
        $this->assertInstanceOf(\moodle_url::class, ltool_focus_get_focus_css_url());
    }

    /**
     * Focus mode is on only for the session that turned it on, and only while the tool is enabled.
     *
     * @covers \ltool_focus\focus::is_active
     * @covers \ltool_focus\focus::is_available
     */
    public function test_is_active(): void {
        global $DB, $SESSION;
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(focus::is_active());

        external::save_userfocusmode(1);
        $this->assertTrue(focus::is_active());

        // A focus state left over from another session (other sesskey) is reset.
        $SESSION->focussesskey = 'stale';
        $this->assertFalse(focus::is_active());
        $this->assertEmpty($SESSION->focusmode);

        // Not while the focus tool is disabled.
        external::save_userfocusmode(1);
        $DB->set_field('local_learningtools_products', 'status', 0, ['shortname' => 'focus']);
        $this->assertFalse(focus::is_active());

        // Never for guests.
        $DB->set_field('local_learningtools_products', 'status', 1, ['shortname' => 'focus']);
        $this->setGuestUser();
        $this->assertFalse(focus::is_active());
    }

    /**
     * Pages load in focus mode: the body class is added before the page header is printed.
     *
     * @covers \ltool_focus\hook_callbacks::before_http_headers
     */
    public function test_body_class(): void {
        global $PAGE;
        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url(new \moodle_url('/my/'));
        $PAGE->set_pagelayout('mydashboard');
        $renderer = $PAGE->get_renderer('core');

        hook_callbacks::before_http_headers(new \core\hook\output\before_http_headers($renderer));
        $this->assertStringNotContainsString('ltool-focusmode', $PAGE->bodyclasses);

        external::save_userfocusmode(1);
        hook_callbacks::before_http_headers(new \core\hook\output\before_http_headers($renderer));
        $this->assertStringContainsString('ltool-focusmode', $PAGE->bodyclasses);
    }

    /**
     * The upgrade clears the former default CSS and keeps CSS an admin wrote.
     *
     * @covers ::xmldb_ltool_focus_upgrade
     */
    public function test_upgrade_clears_former_default_css(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/learningtools/ltool/focus/db/upgrade.php');
        $formerdefault = "#page-footer, .navbar, #page.drawers {\n display: none;\n }\n .header-maxwidth, .secondary-navigation {\n"
            . " max-width: none;\n }\n #page.drawers {\n margin-top: 0;\n }\n"
            . " .pagelayout-standard #page.drawers .main-inner, body.limitedwidth #page.drawers .main-inner {\n"
            . " max-width: none;\n }\n #page {\n margin-top: 0px;\n transition: margin-top .5s;\n }\n"
            . " #region-main-settings-menu.has-blocks, #region-main.has-blocks {\n width: 100%;\n margin: auto;\n"
            . " transition: width .5s;\n }\n @media (min-width: 768px ) {\n body.drawer-open-left {\n"
            . " transition: margin-left .5s;\n margin-left: 0;\n }\n }";
        set_config('focusmodecss', $formerdefault, 'ltool_focus');
        xmldb_ltool_focus_upgrade(2024120300);
        $this->assertSame('', get_config('ltool_focus', 'focusmodecss'));

        set_config('focusmodecss', '.mine { color: red; }', 'ltool_focus');
        xmldb_ltool_focus_upgrade(2024120300);
        $this->assertSame('.mine { color: red; }', get_config('ltool_focus', 'focusmodecss'));
    }
}
