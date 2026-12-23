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
 * Behat Learning Tools related steps definitions.
 *
 * @package   local_learningtools
 * @copyright 2021, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode,
    Behat\Mink\Exception\ExpectationException,
    Behat\Mink\Exception\DriverException,
    Behat\Mink\Exception\ElementNotFoundException;

/**
 * Test cases custom function for learning tool FAB buttons.
 *
 * @package   local_learningtools
 * @copyright 2021, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_learningtool extends behat_base {
    /**
     * Check that the fab button exist condition.
     *
     * @Given the FAB button should exist
     */
    public function fab_button_should_exist(): void {
        $this->execute("behat_general::should_exist", ['#tool-action-button', 'css_element']);
    }

    /**
     * Check that click the fab button condition.
     *
     * @Given I click on FAB button
     *
     */
    public function click_fab_button(): void {
        $this->execute("behat_general::i_click_on", ['#tool-action-button', 'css_element']);
    }

    /**
     * Wait until the Take notes dialog is shown with its editor loaded.
     *
     * The dialog body (the note form) is loaded with a fragment request, which can take longer than the
     * standard Behat wait on slow CI runners, so this waits up to three times the extended timeout.
     *
     * @Given the notes dialog is ready
     */
    public function the_notes_dialog_is_ready(): void {
        $this->spin(
            function ($context) {
                $page = $context->getSession()->getPage();
                $title = $page->find('css', '.modal.show .modal-title');
                $editor = $page->find('css', '.modal.show [name="ltnoteeditor"]');
                return $title && $title->isVisible() && $editor;
            },
            [],
            self::get_extended_timeout() * 3
        );
    }

    /**
     * Open the Learning Tools navbar drawer and wait for it to become visible.
     *
     * @Given I open the learning tools drawer
     */
    public function i_open_the_learning_tools_drawer(): void {
        $this->execute("behat_general::i_click_on", ['#learningtools-drawer-toggle', 'css_element']);
        $this->execute("behat_general::wait_until_the_page_is_ready");
        $this->execute("behat_general::should_be_visible", ['#learningtools-drawer', 'css_element']);
    }

    /**
     * Disable every Learning Tool except one.
     *
     * @Given only the :tool learning tool is enabled
     * @param string $tool Short name of the tool, e.g. bookmarks
     */
    public function only_the_learning_tool_is_enabled(string $tool): void {
        global $DB;
        $DB->set_field_select('local_learningtools_products', 'status', 0, 'shortname <> ?', [$tool]);
        $DB->set_field('local_learningtools_products', 'status', 1, ['shortname' => $tool]);
        \cache_helper::purge_all();
    }

    /**
     * Put the given tools first in the tool order, in the given order; the other tools follow in their order.
     *
     * Makes order tests independent of which tools are installed (the pro tools are missing in CI).
     *
     * @Given the learning tools are ordered :tools first
     * @param string $tools Comma separated short names, e.g. "bookmarks, focus"
     */
    public function the_learning_tools_are_ordered_first(string $tools): void {
        global $DB;
        $first = array_map('trim', explode(',', $tools));
        $others = $DB->get_fieldset_select('local_learningtools_products', 'shortname', '', [], 'sort ASC, id ASC');
        $order = array_merge($first, array_values(array_diff($others, $first)));
        foreach ($order as $index => $shortname) {
            $DB->set_field('local_learningtools_products', 'sort', $index + 1, ['shortname' => $shortname]);
        }
        \cache_helper::purge_all();
    }
}
