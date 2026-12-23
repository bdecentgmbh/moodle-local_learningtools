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

namespace ltool_note\output;

use moodle_url;
use renderer_base;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/learningtools/ltool/note/lib.php');

/**
 * The notes overview list ("My notes"): notes grouped by day or course, with search, filters and printing.
 *
 * @package   ltool_note
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview extends \local_learningtools\output\overview_list {
    /** @var bool|null Whether the current user may edit and delete the listed notes. */
    protected $canmanage = null;

    /**
     * The tool.
     *
     * @return string
     */
    protected function get_tool(): string {
        return 'note';
    }

    /**
     * The table of the notes.
     *
     * @return string
     */
    protected function get_table(): string {
        return 'ltool_note_data';
    }

    /**
     * Notes are grouped by day (default) or by course.
     *
     * @return string[]
     */
    protected function get_groupings(): array {
        return ['date', 'course'];
    }

    /**
     * The search looks in the note text too.
     *
     * @return string[]
     */
    protected function get_search_fields(): array {
        return ['t.note'];
    }

    /**
     * The title of the notes list of a scope.
     *
     * @param stdClass $scope from overview::get_scope()
     * @return string
     */
    public static function get_title(stdClass $scope): string {
        if ($scope->own) {
            return get_string('mynotes', 'ltool_note');
        }
        if (!$scope->userid) {
            $course = get_course($scope->courseid);
            $name = format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]);
            return get_string('notesincourse', 'ltool_note', $name);
        }
        return get_string('notesof', 'ltool_note', fullname(\core_user::get_user($scope->userid)));
    }

    /**
     * "1 note", "8 notes".
     *
     * @param int $count number of notes
     * @return string
     */
    protected function get_count_string(int $count): string {
        return ($count == 1) ? get_string('countnote', 'ltool_note') : get_string('countnotes', 'ltool_note', $count);
    }

    /**
     * Strings of the toolbar and the empty states.
     *
     * @return array
     */
    protected function get_strings(): array {
        return [
            'search' => get_string('searchnotes', 'ltool_note'),
            'empty' => get_string('nonotesyet', 'ltool_note'),
            'emptyhint' => $this->scope->own ? get_string('nonotesyethint', 'ltool_note') : '',
            'notfound' => get_string('notesnotfound', 'ltool_note'),
        ];
    }

    /**
     * Days are headed Today, Yesterday, the weekday or the date, as in the drawer.
     *
     * @param int $day midnight of the day in the user's timezone
     * @return string
     */
    protected function get_day_heading(int $day): string {
        return ltool_note_day_label($day, usergetmidnight(time()));
    }

    /**
     * The note text and its actions.
     *
     * @param stdClass $record note
     * @param array $location from overview::get_location()
     * @param renderer_base $output renderer
     * @return array
     */
    protected function export_item(stdClass $record, array $location, renderer_base $output): array {
        $item = [
            'content' => ltool_note_format_note($record),
            'hascontent' => true,
            'excluded' => !empty($record->printstatus) && $this->scope->own,
            'excludedlabel' => get_string('notprinted', 'ltool_note'),
        ];
        if (!$this->print) {
            $item['actions'] = $this->render_actions($record, $location, $output);
        }
        return $item;
    }

    /**
     * The actions menu of a note: edit, delete, include in or exclude from print, open the page.
     *
     * @param stdClass $record note
     * @param array $location from overview::get_location()
     * @param renderer_base $output renderer
     * @return string html
     */
    protected function render_actions(stdClass $record, array $location, renderer_base $output): string {
        if ($this->canmanage === null) {
            $this->canmanage = \local_learningtools\overview::can_manage($this->scope);
        }
        $editurl = $deleteurl = $printurl = null;
        if ($this->canmanage) {
            $editparams = ['edit' => $record->id, 'sesskey' => sesskey(),
                'returnurl' => $this->get_url()->out_as_local_url(false)];
            if (!$this->scope->own) {
                $editparams += $this->scope->params;
            }
            $editurl = new moodle_url('/local/learningtools/ltool/note/editlist.php', $editparams);
            $deleteurl = $this->get_url(['delete' => $record->id, 'sesskey' => sesskey()]);
            if ($this->scope->own) {
                $action = empty($record->printstatus) ? 'hideprint' : 'showprint';
                $printurl = $this->get_url(['action' => $action, 'noteid' => $record->id, 'sesskey' => sesskey()]);
            }
        }
        return ltool_note_render_actions(
            $record,
            get_string('noteactions', 'ltool_note', $location['name']),
            $editurl,
            $deleteurl,
            $printurl,
            $location['url'] !== '' ? new moodle_url($location['url']) : null
        );
    }

    /**
     * Template context, with the print link of the own notes.
     *
     * @param renderer_base $output renderer
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $data = parent::export_for_template($output);
        if ($this->scope->own && !$this->print) {
            $printparams = $this->get_filter_params();
            if ($this->scope->courseid) {
                $printparams['selectcourse'] = $this->scope->courseid;
            }
            $printurl = new moodle_url('/local/learningtools/ltool/note/print.php', $printparams);
            $data['toolbar']['printurl'] = $printurl->out(false);
        }
        return $data;
    }
}
