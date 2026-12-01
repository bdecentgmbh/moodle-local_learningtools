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
 * The class defines the focus ltool.
 *
 * @package   ltool_focus
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace ltool_focus;
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/learningtools/lib.php');

require_once(dirname(__DIR__) . '/lib.php');

/**
 *  The class defines the focus ltool
 */
class focus extends \local_learningtools\learningtools {
    /**
     * Tool shortname.
     *
     * @var string
     */
    public $shortname = 'focus';

    /**
     * Tool context level
     * @var string
     */
    public $contextlevel = 'system';

    /**
     * focus name
     * @return string name
     *
     */
    public function get_tool_name() {
        return get_string('focus', 'local_learningtools');
    }

    /**
     * focus icon
     */
    public function get_tool_icon() {

        return 'fa fa-bullseye';
    }

    /**
     * focus icon background color
     */
    public function get_tool_iconbackcolor() {

        return '#343a40';
    }

    /**
     * Get the focus tool  content.
     *
     * @return string display tool focus plugin html.
     */
    public function get_tool_records() {
        $data = [];
        $data['name'] = $this->get_tool_name();
        $data['icon'] = $this->get_tool_icon();
        $data['ltoolfocus'] = true;
        $data['focushovername'] = get_string('focusmode', 'local_learningtools');
        $data['iconbackcolor'] = get_config("ltool_{$this->shortname}", "{$this->shortname}iconbackcolor");
        $data['iconcolor'] = get_config("ltool_{$this->shortname}", "{$this->shortname}iconcolor");
        $data['focusmode'] = self::is_active();
        return $data;
    }

    /**
     * Return the template of focus fab button.
     *
     * @return string focus tool fab button html.
     */
    public function render_template() {
        $data = $this->get_tool_records();
        return ltool_focus_render_template($data);
    }

    /**
     * Focus active tool status.
     * @return string Focus tool fab button html.
     */
    public function tool_active_condition() {
        if (self::is_active()) {
            return $this->render_template();
        }
    }

    /**
     * Whether focus mode belongs on the current page.
     *
     * Not on pages without the normal page chrome (pop-ups, embedded and print pages, login, maintenance).
     *
     * @return bool
     */
    public static function applies_to_page(): bool {
        global $PAGE;
        if (during_initial_install() || CLI_SCRIPT || AJAX_SCRIPT) {
            return false;
        }
        $excluded = ['embedded', 'popup', 'print', 'redirect', 'maintenance', 'secure', 'login', 'frametop'];
        return !in_array($PAGE->pagelayout, $excluded);
    }

    /**
     * Whether the current user can use focus mode: logged in, allowed, and the focus tool is enabled.
     *
     * @return bool
     */
    public static function is_available(): bool {
        global $DB;
        static $enabled = null;
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if (!has_capability('ltool/focus:createfocus', \context_system::instance())) {
            return false;
        }
        if ($enabled === null || PHPUNIT_TEST) {
            $enabled = $DB->record_exists('local_learningtools_products', ['shortname' => 'focus', 'status' => 1]);
        }
        return $enabled;
    }

    /**
     * Whether the current user has focus mode on.
     *
     * Focus mode is kept in the session. It ends with the session: the stored sesskey no longer
     * matches after a new login, which regenerates the session.
     *
     * @return bool
     */
    public static function is_active(): bool {
        global $SESSION;
        if (empty($SESSION->focusmode) || !self::is_available()) {
            return false;
        }
        if (!isset($SESSION->focussesskey) || $SESSION->focussesskey !== sesskey()) {
            $SESSION->focusmode = 0;
            return false;
        }
        return true;
    }
}
