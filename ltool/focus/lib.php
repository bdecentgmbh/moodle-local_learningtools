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
 * ltool plugin "Learning Tools Resume course" - library file.
 *
 * @package   ltool_focus
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/local/learningtools/lib.php');

/**
 * Learning tools focus template function.
 * @param array $templatecontent template content
 * @return string display html content.
 */
function ltool_focus_render_template($templatecontent) {
    global $OUTPUT;
    return $OUTPUT->render_from_template('ltool_focus/focus', $templatecontent);
}

/**
 * Get the URL of the admin's additional focus mode CSS.
 * @return moodle_url|string The URL, or '' when there is no additional CSS.
 */
function ltool_focus_get_focus_css_url() {
    $url = '';
    $fs = get_file_storage();
    $fileinfo = ltool_focus_get_focus_css_fileinfo();
    $filename = $fileinfo['filename'];
    if (
        $files = $fs->get_area_files(
            $fileinfo['contextid'],
            $fileinfo['component'],
            $fileinfo['filearea'],
            $fileinfo['itemid']
        )
    ) {
        foreach ($files as $file) {
            $filename = $file->get_filename();
        }
    }
    if (
        $fs->file_exists(
            $fileinfo['contextid'],
            $fileinfo['component'],
            $fileinfo['filearea'],
            $fileinfo['itemid'],
            $fileinfo['filepath'],
            $filename
        )
    ) {
        $url = moodle_url::make_pluginfile_url(
            $fileinfo['contextid'],
            $fileinfo['component'],
            $fileinfo['filearea'],
            $fileinfo['itemid'],
            $fileinfo['filepath'],
            $filename,
            false
        );
    }
    return $url;
}

/**
 * Store the admin's additional focus mode CSS as a file, served by ltool_focus_pluginfile().
 *
 * @return stored_file|null The file, or null when there is no additional CSS.
 */
function ltool_focus_create_focus_temp_cssfile() {
    $fs = get_file_storage();
    $fileinfo = ltool_focus_get_focus_css_fileinfo();
    $focusmodecss = get_config('ltool_focus', 'focusmodecss');
    if (
        $files = $fs->get_area_files(
            $fileinfo['contextid'],
            $fileinfo['component'],
            $fileinfo['filearea'],
            $fileinfo['itemid']
        )
    ) {
        foreach ($files as $file) {
            if ($file) {
                $file->delete();
            }
        }
    }
    if (trim((string) $focusmodecss) === '') {
        return null;
    }
    return $fs->create_file_from_string($fileinfo, $focusmodecss);
}

/**
 * Get focus tool file info
 *
 * @return array file info
 */
function ltool_focus_get_focus_css_fileinfo() {
    $fileinfo = [
        'contextid' => context_system::instance()->id,
        'component' => 'ltool_focus',
        'filearea' => 'focuscss',
        'itemid' => 0,
        'filepath' => '/',
        'filename' => 'focus_' . time() . '.css',
    ];
    return $fileinfo;
}

/**
 * Serves the focus tool style file settings.
 *
 * @param   stdClass $course course object
 * @param   stdClass $cm course module object
 * @param   stdClass $context context object
 * @param   string $filearea file area
 * @param   array $args extra arguments
 * @param   bool $forcedownload whether or not force download
 * @param   array $options additional options affecting the file serving
 * @return  bool false|void
 */
function ltool_focus_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {

    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }

    if ($filearea !== 'focuscss') {
        return false;
    }
    // Extract the filename / filepath from the $args array.
    $filename = array_pop($args);

    // Retrieve the file from the Files API.
    $itemid = 0;
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'ltool_focus', $filearea, $itemid, '/', $filename);
    if (!$file) {
        return false; // The file does not exist.
    }

    send_stored_file($file, null, 0, $forcedownload, $options);
}

/**
 * Clear the "focusmodecss" setting where it still holds one of its former defaults.
 *
 * The focus mode styles moved to styles.css, and the setting now holds only additional CSS. Its
 * former defaults hide the whole page on Moodle 4.5 and later. CSS an admin wrote is kept. The
 * stylesheet file is rebuilt: there is none when there is no additional CSS.
 *
 * @return void
 */
function ltool_focus_clear_former_default_css() {
    // SHA-1 of the former defaults without whitespace.
    $formerdefaults = [
        '3e0ca041d565d0acf04b3b02ca2243de585a656d', // Version 1.1 (Moodle 4.0) and later.
        '2ac7dbea56ebd3256ee3bb0c8ad5d091fd8a2e72', // Version 1.0.
    ];
    $css = (string) get_config('ltool_focus', 'focusmodecss');
    if (in_array(sha1(preg_replace('/\s+/', '', $css)), $formerdefaults)) {
        set_config('focusmodecss', '', 'ltool_focus');
    }
    get_file_storage()->delete_area_files(context_system::instance()->id, 'ltool_focus', 'focuscss');
    ltool_focus_create_focus_temp_cssfile();
}
