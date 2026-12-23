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
 * ltool plugin "Learning Tools Information" - library file.
 *
 * @package   ltool_information
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/learningtools/lib.php');

/**
 * Learning tools information template function.
 * @param array $templatecontent template content
 * @return string display html content.
 */
function ltool_information_render_template($templatecontent) {
    global $OUTPUT;
    return $OUTPUT->render_from_template('ltool_information/information', $templatecontent);
}

/**
 * Load js for information tool
 *
 * @return void
 */
function ltool_information_load_js_config() {
    global $PAGE;
    if (!ltool_information_is_available()) {
        return;
    }
    $params = [];
    $params['course'] = $PAGE->course->id;
    $params['contextid'] = context_course::instance($PAGE->course->id)->id;
    $courseelement = new core_course_list_element($PAGE->course);
    $params['coursename'] = $courseelement->get_formatted_fullname();
    $PAGE->requires->js_call_amd('ltool_information/information', 'init', [$params]);
}

/**
 * Whether the information tool can be shown on the current page: inside a course the user can access,
 * with the capability to use the tool.
 *
 * @return bool
 */
function ltool_information_is_available(): bool {
    global $PAGE;
    if (!local_learningtools_can_visible_tool_incourse()) {
        return false;
    }
    return has_capability('ltool/information:createinformation', context_course::instance($PAGE->course->id));
}

/**
 * Get the course info.
 *
 * The course is taken from the context the fragment is loaded in (validated by the fragment API),
 * never from a client supplied course id.
 *
 * @param array $args Fragment arguments, including the context.
 * @return string display the info html
 */
function ltool_information_output_fragment_get_courseinformation($args) {
    $context = $args['context'];
    $coursecontext = ($context instanceof context) ? $context->get_course_context(false) : false;
    if (!$coursecontext || $coursecontext->instanceid == SITEID) {
        throw new moodle_exception('invalidcourseid');
    }
    if (!empty($args['course']) && (int) $args['course'] !== (int) $coursecontext->instanceid) {
        throw new moodle_exception('invalidcourseid');
    }
    $course = get_course($coursecontext->instanceid);
    if (!can_access_course($course) && !core_course_category::can_view_course_info($course)) {
        throw new require_login_exception('The course is not accessible');
    }
    require_capability('ltool/information:createinformation', $coursecontext);

    $content = '';
    $courseelement = new core_course_list_element($course);
    $summary = ltool_information_get_coursesummary($courseelement);
    $courseimgs = ltool_information_get_courseimage($courseelement);
    $coursename = $courseelement->get_formatted_fullname();
    $content .= html_writer::start_tag("div", ["class" => 'ltool-information-course-info']);
    if (!empty($summary) || !empty($courseimgs)) {
        if ($summary) {
            $content .= html_writer::start_tag("div", ["class" => 'summary-block']);
                $content .= html_writer::tag("div", $summary);
            $content .= html_writer::end_tag("div");
        }
        if (!empty($courseimgs)) {
            $content .= html_writer::start_tag("div", ["class" => 'image-block']);
            $content .= ltool_information_get_courses_images_slider($courseimgs);
            $content .= html_writer::end_tag("div");
        }
    } else {
        $content .= html_writer::tag('p', $coursename);
    }
    $content .= html_writer::end_tag('div');
    return $content;
}

/**
 * Get carousel slider html.
 *
 * Emits the Bootstrap 4 (Moodle 4.5) and Bootstrap 5 (Moodle 5.0+) data attributes side by side.
 *
 * @param array $courseimgs List of images (image, num, class).
 * @return string display html carousel
 */
function ltool_information_get_courses_images_slider($courseimgs) {
    $content = '';
    if (!empty($courseimgs)) {
        $content .= html_writer::start_tag('div', [
            'id' => 'carsouselcourseimg',
            'class' => 'carousel slide',
            'data-ride' => 'carousel',
            'data-bs-ride' => 'carousel',
            'data-interval' => 2000,
            'data-bs-interval' => 2000,
        ]);
        if (count($courseimgs) > 1) {
            $content .= html_writer::start_tag('ol', ['class' => 'carousel-indicators']);
            foreach ($courseimgs as $img) {
                $content .= html_writer::tag('li', '', [
                    'data-target' => '#carsouselcourseimg',
                    'data-bs-target' => '#carsouselcourseimg',
                    'data-slide-to' => $img['num'],
                    'data-bs-slide-to' => $img['num'],
                    'class' => $img['class'],
                ]);
            }
            $content .= html_writer::end_tag("ol");
        }
        $content .= html_writer::start_tag('div', ['class' => 'carousel-inner']);
        foreach ($courseimgs as $img) {
            $imgclass = $img['class'];
            $content .= html_writer::start_tag('div', ['class' => trim("carousel-item $imgclass")]);
                $content .= html_writer::empty_tag('img', ['class' => "d-block w-100", 'src' => $img['image'], 'alt' => '']);
            $content .= html_writer::end_tag('div');
        }
        $content .= html_writer::end_tag('div');
        $content .= html_writer::end_tag("div");
    }
    return $content;
}

/**
 * Get course summary.
 *
 * @param core_course_list_element $course
 * @return string course summary
 */
function ltool_information_get_coursesummary($course) {
    global $CFG;
    require_once($CFG->dirroot . '/course/renderer.php');
    $renderer = new coursecat_helper();
    $summary = $renderer->get_course_formatted_summary($course);
    return $summary;
}

/**
 * Get course image.
 *
 * @param core_course_list_element $course
 * @return array|string course images, or an empty string when there are none.
 */
function ltool_information_get_courseimage($course) {
    $data = [];
    if (!empty($course)) {
        $i = 0;
        foreach ($course->get_course_overviewfiles() as $file) {
            if ($file->is_valid_image()) {
                $imgurl = moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    null,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
                $imgclass = ($i == 0) ? 'active' : '';
                $data[] = ['image' => $imgurl, 'num' => $i, 'class' => $imgclass];
                $i++;
            }
        }
    }
    return (!empty($data)) ? $data : '';
}
