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

namespace ltool_focus;

use core\hook\output\before_http_headers;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Hook callbacks of the focus tool.
 *
 * Focus mode is a body class (ltool-focusmode). The server sets it on every page while the user has
 * focus mode on, so pages load in focus mode without a flash; the JS toggles it without a reload.
 * The styles are in styles.css, scoped to that class; the admin's additional CSS is a stylesheet that
 * only applies while focus mode is on.
 *
 * @package   ltool_focus
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add the focus mode body class while the page can still take body classes.
     *
     * @param before_http_headers $hook The hook.
     */
    public static function before_http_headers(before_http_headers $hook): void {
        global $PAGE;
        if (focus::applies_to_page() && focus::is_active()) {
            $PAGE->add_body_class('ltool-focusmode');
        }
    }

    /**
     * Add the stylesheet with the admin's additional focus mode CSS.
     *
     * @param before_standard_head_html_generation $hook The hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        if (!focus::applies_to_page() || !focus::user_can_use()) {
            return;
        }
        $url = ltool_focus_get_focus_css_url();
        if ($url === '') {
            return;
        }
        $hook->add_html(\html_writer::empty_tag('link', [
            'id' => 'ltool-focuscss',
            'rel' => 'stylesheet',
            'href' => $url->out(false),
            // Only applies in focus mode; the JS switches it when focus mode is turned on or off.
            'media' => focus::is_active() ? 'all' : 'not all',
        ]));
    }

    /**
     * Add the button that ends focus mode, and the JS that turns focus mode on and off.
     *
     * @param before_standard_top_of_body_html_generation $hook The hook.
     */
    public static function before_standard_top_of_body_html_generation(
        before_standard_top_of_body_html_generation $hook
    ): void {
        global $OUTPUT, $PAGE;
        if (!focus::applies_to_page() || !focus::user_can_use()) {
            return;
        }
        $labelstyle = \local_learningtools\helper::get_label_style();
        $hook->add_html($OUTPUT->render_from_template('ltool_focus/exit', [
            'labelstyle' => $labelstyle,
            'icononly' => $labelstyle === 'icon',
            'textonly' => $labelstyle === 'text',
        ]));
        $PAGE->requires->js_call_amd('ltool_focus/focus', 'init');
    }
}
