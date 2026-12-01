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
 * Define plugin services.
 *
 * @package   ltool_schedule
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'ltool_schedule_create_event' => [
        'classname'   => 'ltool_schedule\external',
        'methodname'  => 'create_event',
        'description' => 'Create a calendar event of the current user from the schedule form.',
        'type'        => 'write',
        'capabilities' => 'ltool/schedule:createschedule',
        'ajax'          => true,
        'loginrequired' => true,
    ],
];
