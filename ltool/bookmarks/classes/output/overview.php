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

namespace ltool_bookmarks\output;

use renderer_base;
use stdClass;

/**
 * The bookmarks overview list ("My bookmarks"), with search and filters.
 *
 * @package   ltool_bookmarks
 * @copyright bdecent GmbH 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview extends \local_learningtools\output\overview_list {
    /** @var bool|null Whether the current user may remove the listed bookmarks. */
    protected $canmanage = null;

    /**
     * The tool.
     *
     * @return string
     */
    protected function get_tool(): string {
        return 'bookmarks';
    }

    /**
     * The table of the bookmarks.
     *
     * @return string
     */
    protected function get_table(): string {
        return 'ltool_bookmarks_data';
    }

    /**
     * The title of the bookmarks list of a scope.
     *
     * @param stdClass $scope from overview::get_scope()
     * @return string
     */
    public static function get_title(stdClass $scope): string {
        if ($scope->own) {
            return get_string('mybookmarks', 'ltool_bookmarks');
        }
        if (!$scope->userid) {
            $course = get_course($scope->courseid);
            $name = format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]);
            return get_string('bookmarksincourse', 'ltool_bookmarks', $name);
        }
        return get_string('bookmarksof', 'ltool_bookmarks', fullname(\core_user::get_user($scope->userid)));
    }

    /**
     * "1 bookmark", "8 bookmarks".
     *
     * @param int $count number of bookmarks
     * @return string
     */
    protected function get_count_string(int $count): string {
        return ($count == 1) ? get_string('countbookmark', 'ltool_bookmarks') :
            get_string('countbookmarks', 'ltool_bookmarks', $count);
    }

    /**
     * Strings of the toolbar and the empty states.
     *
     * @return array
     */
    protected function get_strings(): array {
        return [
            'search' => get_string('searchbookmarks', 'ltool_bookmarks'),
            'empty' => get_string('nobookmarksyet', 'ltool_bookmarks'),
            'emptyhint' => $this->scope->own ? get_string('nobookmarksyethint', 'ltool_bookmarks') : '',
            'notfound' => get_string('bookmarksnotfound', 'ltool_bookmarks'),
        ];
    }

    /**
     * The saved time and the remove button.
     *
     * @param stdClass $record bookmark
     * @param array $location from overview::get_location()
     * @param renderer_base $output renderer
     * @return array
     */
    protected function export_item(stdClass $record, array $location, renderer_base $output): array {
        if ($this->canmanage === null) {
            $this->canmanage = \local_learningtools\overview::can_manage($this->scope);
        }
        $item = [
            'time' => get_string('savedtime', 'ltool_bookmarks', local_learningtools_relative_time($record->timecreated)),
        ];
        if ($this->canmanage) {
            $item['removeurl'] = $this->get_url(['delete' => $record->id, 'sesskey' => sesskey()])->out(false);
            $item['removelabel'] = get_string('removebookmark', 'ltool_bookmarks', $location['name']);
        }
        return $item;
    }
}
