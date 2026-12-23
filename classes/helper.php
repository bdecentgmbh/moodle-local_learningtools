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
 * Helper for the Learning Tools drawer launcher.
 *
 * @package   local_learningtools
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helper {
    /** @var int How many always visible tools the navbar takes at most. */
    const MAX_NAVBAR_TOOLS = 3;

    /** @var string The drawer background in light mode, for the contrast of the tool colours. */
    const SURFACE_LIGHT = '#ffffff';

    /** @var string The drawer background in Moodle 5.3's dark mode. */
    const SURFACE_DARK = '#343a40';
    /**
     * Render the Learning Tools drawer.
     *
     * Shows the Notes tool expanded (lazy loaded by JS) and every other usable tool as a button,
     * reusing each tool's existing render_template() output.
     *
     * @return string The drawer HTML.
     */
    public static function render_drawer(): string {
        global $OUTPUT, $PAGE;

        $tools = \local_learningtools_get_drawer_tools();
        // The note editor only belongs in the drawer when the note tool is enabled and permitted.
        $shownotes = isset($tools['note']);
        $rendered = [];
        foreach ($tools as $shortname => $toolobj) {
            // Notes are shown expanded in their own region, not as a button.
            if ($shortname === 'note' || !method_exists($toolobj, 'render_template')) {
                continue;
            }
            $html = $toolobj->render_template();
            if (trim((string) $html) !== '') {
                $rendered[$shortname] = $html;
            }
        }
        // Always visible tools (and, with "Show active tools", tools in an active state) also show in
        // the navbar on wider screens: the drawer script moves them there, so each tool exists once.
        $navbartools = self::get_navbar_tools(array_intersect_key($tools, $rendered));
        $toolbuttons = '';
        foreach ($rendered as $shortname => $html) {
            $toolbuttons .= \html_writer::div($html, 'lt-drawer-tool', [
                'style' => self::get_tool_colour_style($shortname, $tools[$shortname]),
                'data-navbar' => isset($navbartools[$shortname]) ? '1' : '0',
            ]);
        }

        return $OUTPUT->render_from_template('local_learningtools/drawer', [
            'contextid' => $PAGE->context->id,
            'pagecontext' => self::get_page_context(),
            'toolbuttons' => $toolbuttons,
            'hastools' => $toolbuttons !== '',
            'shownotes' => $shownotes,
            // The link to all notes is only shown while the learners' notes page is enabled.
            'notesurl' => overview::page_enabled('note') ?
                (new \moodle_url('/local/learningtools/ltool/note/list.php'))->out(false) : '',
            'autosave' => (bool) get_config('local_learningtools', 'autosavenotes'),
            'labelstyle' => self::get_label_style(),
        ]);
    }

    /**
     * What the drawer is about: the activity, or the course, of the current page.
     *
     * Tells students where a note or bookmark will be saved.
     *
     * @return array|null Title, subtitle and icon URL, or null outside courses.
     */
    public static function get_page_context(): ?array {
        global $PAGE, $SITE;
        $course = $PAGE->course;
        if (empty($course->id) || $course->id == $SITE->id) {
            return null;
        }
        $coursename = format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]);
        $cm = $PAGE->cm;
        if ($cm && $cm->uservisible) {
            return [
                'title' => $cm->get_formatted_name(),
                'subtitle' => $coursename . ' · ' . get_section_name($course, $cm->sectionnum),
                'iconurl' => $cm->get_icon_url()->out(false),
                'modname' => (string) $cm->get_module_type_name(),
            ];
        }
        return ['title' => $coursename, 'subtitle' => '', 'iconurl' => '', 'modname' => ''];
    }

    /**
     * How the tools are labelled in the drawer: icon and text (default), icon only or text only.
     *
     * @return string icontext, icon or text
     */
    public static function get_label_style(): string {
        $style = get_config('local_learningtools', 'drawerlabels');
        return in_array($style, ['icontext', 'icon', 'text'], true) ? $style : 'icontext';
    }

    /**
     * The tools that also show in the navbar, at most MAX_NAVBAR_TOOLS: the "Always visible" ones first,
     * then, with "Show active tools", those in an active state. Like needs room for its reactions, so it
     * always stays in the drawer. Resume course is "active" on every page with something to resume, so it
     * does not count as active here; it shows in the navbar only when it is set to always visible.
     *
     * @param array $tools Tool objects keyed by shortname, in tool order
     * @return array Shortname => true
     */
    public static function get_navbar_tools(array $tools): array {
        $sticky = [];
        $active = [];
        foreach ($tools as $shortname => $toolobj) {
            if ($shortname === 'like' || $shortname === 'note') {
                continue;
            }
            if (get_config('ltool_' . $shortname, 'sticky')) {
                $sticky[$shortname] = true;
            } else if ($shortname !== 'resumecourse' && self::is_always_visible($shortname, $toolobj)) {
                $active[$shortname] = true;
            }
        }
        return array_slice($sticky + $active, 0, self::MAX_NAVBAR_TOOLS, true);
    }

    /**
     * Whether a tool shows outside the drawer: its "Always visible" (sticky) setting, or an active state
     * (page bookmarked, focus mode on…) when "Show active tools" is on.
     *
     * @param string $shortname The tool's short name.
     * @param \local_learningtools\learningtools $toolobj The tool.
     * @return bool
     */
    public static function is_always_visible(string $shortname, $toolobj): bool {
        if (get_config('ltool_' . $shortname, 'sticky')) {
            return true;
        }
        if (get_config('local_learningtools', 'showactive') && method_exists($toolobj, 'tool_active_condition')) {
            return trim((string) $toolobj->tool_active_condition()) !== '';
        }
        return false;
    }

    /**
     * The tool's colours as CSS custom properties for its drawer pill.
     *
     * The pill uses the tool's background colour for its outline and icon (where it contrasts at least 3:1
     * with the drawer, separately for light and dark mode) and, when the tool is on, as its fill with the
     * tool's icon colour for icon and text (switched to black or white below 4.5:1). Colours that cannot be
     * read (not hexadecimal) leave the pill in the theme's colours.
     *
     * @param string $shortname The tool's short name.
     * @param \local_learningtools\learningtools $toolobj The tool.
     * @return string The style attribute value, '' for theme colours.
     */
    public static function get_tool_colour_style(string $shortname, $toolobj): string {
        $back = get_config('ltool_' . $shortname, $shortname . 'iconbackcolor');
        if (empty($back) && method_exists($toolobj, 'get_tool_iconbackcolor')) {
            $back = $toolobj->get_tool_iconbackcolor();
        }
        $backrgb = self::parse_colour((string) $back);
        if (!$backrgb) {
            return '';
        }
        $fore = get_config('ltool_' . $shortname, $shortname . 'iconcolor');
        $forergb = self::parse_colour((string) ($fore ?: '#ffffff'));

        $fill = self::to_hex($backrgb);
        $vars = ['--lt-tool-fill' => $fill];
        if (self::contrast($backrgb, self::parse_colour(self::SURFACE_LIGHT)) >= 3) {
            $vars['--lt-tool-accent-light'] = $fill;
        }
        if (self::contrast($backrgb, self::parse_colour(self::SURFACE_DARK)) >= 3) {
            $vars['--lt-tool-accent-dark'] = $fill;
        }
        if ($forergb && self::contrast($forergb, $backrgb) >= 4.5) {
            $vars['--lt-tool-on'] = self::to_hex($forergb);
        } else {
            $black = self::contrast([0, 0, 0], $backrgb);
            $white = self::contrast([255, 255, 255], $backrgb);
            $vars['--lt-tool-on'] = $black >= $white ? '#000000' : '#ffffff';
        }
        $style = [];
        foreach ($vars as $name => $value) {
            $style[] = $name . ': ' . $value;
        }
        return implode('; ', $style) . ';';
    }

    /**
     * Parse a hexadecimal colour (#rgb or #rrggbb).
     *
     * @param string $colour The colour.
     * @return int[]|null [r, g, b], or null when it is not a hexadecimal colour.
     */
    public static function parse_colour(string $colour): ?array {
        $colour = ltrim(trim($colour), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $colour)) {
            $colour = $colour[0] . $colour[0] . $colour[1] . $colour[1] . $colour[2] . $colour[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $colour)) {
            return null;
        }
        return [hexdec(substr($colour, 0, 2)), hexdec(substr($colour, 2, 2)), hexdec(substr($colour, 4, 2))];
    }

    /**
     * The WCAG contrast ratio of two colours.
     *
     * @param int[] $a [r, g, b]
     * @param int[] $b [r, g, b]
     * @return float From 1 to 21.
     */
    public static function contrast(array $a, array $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * The WCAG relative luminance of a colour.
     *
     * @param int[] $rgb [r, g, b]
     * @return float From 0 to 1.
     */
    protected static function luminance(array $rgb): float {
        $channels = array_map(function ($value) {
            $value /= 255;
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * A colour as #rrggbb.
     *
     * @param int[] $rgb [r, g, b]
     * @return string
     */
    protected static function to_hex(array $rgb): string {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
