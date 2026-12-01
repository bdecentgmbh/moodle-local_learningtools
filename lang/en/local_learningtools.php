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
 * Local plugin "Learning Tools" - string file.
 *
 * @package   local_learningtools
 * @copyright bdecent GmbH 2021
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined("MOODLE_INTERNAL") || die();

$string['activities'] = "Activities";
$string['addbookmark'] = "Add bookmark";
$string['all'] = "All";
$string['allactiviies'] = "All activities";
$string['allcourses'] = "All courses";
$string['allsections'] = 'All sections';
$string['alredyenrolled'] = "User was already enrolled";
$string['alwaysactive'] = "Always show active tools";
$string['alwaysactive_desc'] = 'Tools that are on for the current page, for example a bookmarked page or focus mode, also show outside the list of tools, like tools that are always visible.';
$string['applyfilters'] = 'Apply';
$string['attachments'] = "Attachments";
$string['autosavenotes'] = 'Auto-save notes';
$string['autosavenotes_desc'] = 'If enabled, notes written in the Learning Tools drawer are saved automatically when the user leaves the editor or closes the drawer, so no Save button is needed.';
$string['baseformat'] = '%B %d, %Y, %I:%M %p';
$string['bookmarks'] = "Bookmarks";
$string['bookmarksusermenu'] = "Show the bookmarks tool in the user menu";
$string['bookmarksusermenu_help'] = "bookmarks,local_learningtools|/local/learningtools/ltool/bookmarks/list.php";
$string['buttonposition'] = 'Learning Tools button position';
$string['buttonposition:bottomleft'] = 'Floating button (bottom left)';
$string['buttonposition:bottomright'] = 'Floating button (bottom right)';
$string['buttonposition:drawer'] = 'Navigation bar icon with drawer';
$string['buttonposition_desc'] = 'Choose where the Learning Tools launcher appears: a floating button in the bottom-right or bottom-left corner, or an icon in the navigation bar that opens the tools in a drawer.';
$string['clearfilters'] = 'Clear filters';
$string['countincourse'] = '{$a} in 1 course';
$string['countincourses'] = '{$a->items} in {$a->courses} courses';
$string['course:'] = "Course: ";
$string['courseactivity'] = "Course activity";
$string['coursebookmarks'] = "Course bookmarks";
$string['coursecustomstyle'] = 'Custom styles for {$a->name} {$a->help}';
$string['coursenotes'] = "Course notes";
$string['createnote'] = "Create note";
$string['customstyles'] = "Custom styles";
$string['date'] = "Date";
$string['dayago'] = '{$a} day ago';
$string['daysago'] = '{$a} days ago';
$string['defaultsort'] = 'Default sort order';
$string['defaultsort_desc'] = 'How the overview page is sorted until a user chooses another sort order. Each user\'s choice is remembered.';
$string['delete'] = "Delete";
$string['deletednotmessage'] = 'The note could not be deleted.';
$string['deletemessage'] = 'Confirm deletion';
$string['deletemsgcheckfull'] = 'Are you sure you want to permanently delete this note?';
$string['deletemsgcheckfullbookmarks'] = "Are you sure you want to permanently delete this bookmark?";
$string['disablemodules'] = "Hide Learning Tools in these activity types";
$string['disablemodules_desc'] = 'The Learning Tools are not shown on the pages of these activity types.';
$string['donotcreateusers'] = "Do not create users";
$string['donotresumecourse'] = "You have no pages to resume.";
$string['drawerallnotes'] = 'All notes';
$string['drawerlabels'] = 'Button labels';
$string['drawerlabels:icon'] = 'Icon only';
$string['drawerlabels:icontext'] = 'Icon and text';
$string['drawerlabels:text'] = 'Text only';
$string['drawerlabels_desc'] = 'How the tools in the drawer and the "Exit focus mode" button are labelled. Icon and text is the most accessible and the easiest to learn; icon only saves space, and every icon still has a tooltip and a name for screen readers.';
$string['drawermynotes'] = 'My notes on this page';
$string['drawerwritenote'] = 'Write a note…';
$string['edited'] = 'edited';
$string['editnote'] = 'Edit note';
$string['email'] = "Email";
$string['enrolled'] = "Enrolled successfully";
$string['eventltbookmarkscreated'] = "Bookmark created";
$string['eventltbookmarksdeleted'] = "Bookmark deleted";
$string['eventltbookmarksviewed'] = "Bookmarks viewed";
$string['eventltnotecreated'] = "Note created";
$string['eventltnotedeleted'] = "Note deleted";
$string['eventltnoteedited'] = "Note updated";
$string['eventltnoteviewed'] = "Notes viewed";
$string['everywhere'] = "Everywhere";
$string['fabbuttonvisible_desc'] = 'Choose where Learning Tools are available.';
$string['fabiconbackcolor'] = "Learning Tools icon background colour";
$string['fabiconbackcolor_desc'] = 'The background colour of the floating Learning Tools button. The navigation bar icon uses the colours of the theme.';
$string['fabiconcolor'] = "Learning Tools icon colour";
$string['fabiconcolor_desc'] = 'The colour of the icon on the floating Learning Tools button.';
$string['filterandsort'] = 'Filter and sort';
$string['focus'] = "Focus";
$string['focusmode'] = "Focus mode";
$string['focusmodecss'] = "Customise focus mode";
$string['forceactivity'] = "Force activity";
$string['general'] = 'General';
$string['groupby'] = 'Group by';
$string['groupbycourse'] = 'Course';
$string['groupbydate'] = 'Date';
$string['hideprint'] = 'Hide from print';
$string['hourago'] = '{$a} hour ago';
$string['hoursago'] = '{$a} hours ago';
$string['iconbackcolor'] = '{$a} icon background colour';
$string['iconbackcolor_desc'] = 'The colour of the tool: the background of its button with the floating button, and its outline and its fill when it is on in the drawer. In the drawer, the theme colours are used where this colour has too little contrast.';
$string['iconcolor'] = '{$a} icon colour';
$string['iconcolor_desc'] = 'The colour of the icon and the label on the tool colour. In the drawer, black or white is used instead where this colour has too little contrast.';
$string['information'] = "Information";
$string['invaildemail'] = "No user with this email address exists";
$string['invite'] = "Invite";
$string['invite_maunalenrolerr'] = "Manual enrolments are not available in this course.";
$string['invitenow'] = "Invite now";
$string['inviteusers'] = "Invite users";
$string['inviteusers_help'] = "Enter one email address per line.";
$string['inviteuserslist'] = "Invitation reports";
$string['learningtools'] = "Learning Tools";
$string['learningtools:studentcontroller'] = "Use Learning Tools as a student";
$string['learningtoolsdrawer'] = 'Learning Tools';
$string['learningtoolsltool'] = "Manage Learning Tools";
$string['learningtoolssettings'] = "General settings";
$string['listemailreports'] = "Sent email reports";
$string['ltoolsusermenu'] = "Learning Tools in the user menu";
$string['ltoolusermenu_help'] = "The following tools can be added to the user menu. To add one, copy its line below into the 'User menu items' setting (customusermenuitems) in the theme settings.";
$string['message'] = "Message";
$string['messageerr'] = "Missing message";
$string['minuteago'] = '{$a} minute ago';
$string['minutesago'] = '{$a} minutes ago';
$string['module:'] = "Module: ";
$string['monthago'] = '{$a} month ago';
$string['monthsago'] = '{$a} months ago';
$string['msgemailsent'] = "The email has been sent to the users.";
$string['mynotes'] = 'My notes';
$string['newnote'] = "Take notes";
$string['noactivity'] = "No forced activity";
$string['none'] = "None";
$string['note'] = "Notes";
$string['notes'] = "Notes";
$string['notesusermenu'] = "Show the notes tool in the user menu";
$string['notesusermenu_help'] = "notes,local_learningtools|/local/learningtools/ltool/note/list.php";
$string['notificationdisapperdesc'] = "How long a Learning Tools confirmation stays visible before it disappears, in milliseconds (1 second = 1000 milliseconds). With 0 it stays until the user closes it.";
$string['notificationdisappertitle'] = "Notification display time";
$string['openpage'] = 'Open page';
$string['pagenotes'] = "Page notes";
$string['parsecustomstyles'] = "Use this field to provide CSS code which will be injected at the end of the style sheet for all pages in the current course.";
$string['parsecustomstyles_help'] = "Use this field to provide CSS code which will be injected at the end of the style sheet for all pages in the current course.";
$string['pluginname'] = "Learning Tools";
$string['print'] = "Print";
$string['printlayout'] = 'Print layout';
$string['printnotes'] = 'Print notes';
$string['privacy:metadata'] = 'The Learning Tools plugin does not store any personal data itself. Each learning tool stores its own user data.';
$string['receivedusers'] = "Received by";
$string['recipients'] = "Recipients";
$string['recipientserr'] = "Missing recipient";
$string['registerandenrolled'] = "User was registered and enrolled";
$string['removebookmarkmessage'] = "The bookmark for this page has been removed. You can view your bookmarks under Profile > Learning Tools > Bookmarks.";
$string['removechapterbookmarkmessage'] = "The bookmark for this chapter has been removed. You can view your bookmarks under Profile > Learning Tools > Bookmarks.";
$string['resumecourse'] = "Resume course";
$string['returntonotes'] = 'Return to notes';
$string['review'] = "Review";
$string['schedule'] = "Schedule";
$string['searchmynotes'] = "Search my notes";
$string['secondago'] = '{$a} second ago';
$string['secondsago'] = '{$a} seconds ago';
$string['section'] = "Section";
$string['section:'] = "Section: ";
$string['sentemailparticipants'] = "Send the email to course participants";
$string['sentemailuserslist'] = "Users the email was sent to";
$string['showless'] = 'Show less';
$string['showmore'] = 'Show more';
$string['showprint'] = 'Show in print';
$string['sitepages'] = 'Site pages';
$string['sortby'] = 'Sort by';
$string['sortcourse'] = 'Course';
$string['sortnewest'] = 'Newest first';
$string['sortoldest'] = 'Oldest first';
$string['specificcate'] = "Specific categories";
$string['startdate'] = "Start date";
$string['sticky'] = 'Always visible';
$string['sticky_desc'] = 'The tool shows outside the list of tools, one tap away: with the floating button, above the button; with the drawer, as an icon in the navigation bar next to the Learning Tools icon (on phones it stays in the drawer). At most three tools show in the navigation bar; the like tool always stays in the drawer.';
$string['subject'] = "Subject";
$string['subjecterr'] = "Missing subject";
$string['subplugintype_ltool'] = "Learning tool";
$string['subplugintype_ltool_plural'] = 'Learning Tools';
$string['successbookmarkmessage'] = "This page has been bookmarked. You can view your bookmarks under Profile > Learning Tools > Bookmarks.";
$string['successchapterbookmarkmessage'] = "This chapter has been bookmarked. You can view your bookmarks under Profile > Learning Tools > Bookmarks.";
$string['successdeletemessage'] = "Deleted successfully";
$string['successeditnote'] = "Note updated";
$string['successforceactivityusers'] = "The forced activity has been added to the course.";
$string['successinviteusers'] = 'The users have been invited.';
$string['successnotemessage'] = "Note added. You can view your notes under Profile > Learning Tools > Notes.";
$string['successtoolschedule'] = "The schedule has been added to your calendar.";
$string['suspended'] = "User was suspended";
$string['time'] = "Time";
$string['timeaccess'] = "Time accessed";
$string['today'] = "Today";
$string['togglelearningtools'] = 'Toggle Learning Tools';
$string['topic'] = 'Topic {$a}';
$string['usersemail'] = "User email";
$string['view'] = "View";
$string['viewactivity'] = "View activity";
$string['viewchapter'] = "View chapter";
$string['viewcourse'] = "View course";
$string['viewpage'] = "View page";
$string['visiblecategories'] = "Visible categories";
$string['visiblecategories_desc'] = 'With "Specific categories" chosen in "Learning Tools visibility", the tools are only available in courses directly in these categories (not in their subcategories).';
$string['visiblelearningtools'] = "Learning Tools visibility";
$string['visitpage'] = "Visit page";
$string['weekago'] = '{$a} week ago';
$string['weeksago'] = '{$a} weeks ago';
$string['yearago'] = '{$a} year ago';
$string['yearsago'] = '{$a} years ago';
