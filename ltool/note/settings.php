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
 * tool plugin "Learning Tools Note" - settings file.
 * @package   ltool_note
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($hassiteconfig) {
    // Define icon background color.
    $name = "ltool_note/noteiconbackcolor";
    $title = get_string('iconbackcolor', 'local_learningtools', get_string('pluginname', 'ltool_note'));
    $noteinfo = new \ltool_note\note();
    $default = $noteinfo->get_tool_iconbackcolor();
    $description = get_string('iconbackcolor_desc', 'local_learningtools');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $page->add($setting);

    // Define icon color.
    $name = "ltool_note/noteiconcolor";
    $title = get_string('iconcolor', 'local_learningtools', get_string('pluginname', 'ltool_note'));
    $default = '#fff';
    $description = get_string('iconcolor_desc', 'local_learningtools');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $page->add($setting);

    // Define Sticky.
    $name = "ltool_note/sticky";
    $title = get_string('sticky', 'local_learningtools');
    $default = 0;
    $description = get_string('sticky_desc', 'local_learningtools');
    $setting = new admin_setting_configcheckbox($name, $title, $description, $default);
    $page->add($setting);

    // Learners' own overview page of their notes.
    $name = "ltool_note/notespage";
    $title = get_string('notespage', 'ltool_note');
    $description = get_string('notespage_desc', 'ltool_note');
    $setting = new admin_setting_configcheckbox($name, $title, $description, 1);
    $page->add($setting);

    // Sort order of the overview page until a user chooses one (each user's choice is remembered).
    $name = "ltool_note/defaultsort";
    $title = get_string('defaultsort', 'local_learningtools');
    $description = get_string('defaultsort_desc', 'local_learningtools');
    $setting = new admin_setting_configselect(
        $name,
        $title,
        $description,
        'newest',
        \local_learningtools\overview::get_sort_choices()
    );
    $page->add($setting);

    // Long notes are cut after this many lines, with "Show more" (0: always the full text).
    $name = "ltool_note/notelines";
    $title = get_string('notelines', 'ltool_note');
    $description = get_string('notelines_desc', 'ltool_note');
    $setting = new admin_setting_configtext($name, $title, $description, 4, PARAM_INT, 4);
    $page->add($setting);
}
