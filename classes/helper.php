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
        $toolbuttons = '';
        foreach ($tools as $shortname => $toolobj) {
            // Notes are shown expanded in their own region, not as a button.
            if ($shortname === 'note') {
                continue;
            }
            if (method_exists($toolobj, 'render_template')) {
                $toolbuttons .= $toolobj->render_template();
            }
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
}
