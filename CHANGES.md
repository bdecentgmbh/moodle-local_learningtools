# Changelog

## 1.4 (2026122100)

Supports Moodle 4.5 to 5.3.

### Upgrade notes

- **Time management has been removed.** After upgrading, go to Site administration ▸ Plugins ▸ Plugins
  overview, find *Time management* (shown as "Missing from disk") and click Uninstall to remove its data.
- Non-editing teachers no longer have the Email, Invite and Force activity tools by default; the upgrade
  removes these permissions from the non-editing teacher role. Allow them again in the role if you want.

### New

- **Drawer layout**: the Learning Tools can open in a drawer from the navbar instead of the floating button
  (Site administration ▸ Plugins ▸ Local plugins ▸ Learning Tools ▸ Button position). The drawer shows the page
  the tools apply to, the tools as labelled buttons with their state (bookmarked, focus on, likes), and the
  user's notes on the page with a compose box. A single available tool is shown directly in the navbar. LT-370
- **Notes timeline**: notes of several days are grouped under day headings (Today, Yesterday, weekday, date)
  in the drawer and the Take notes dialog; older days are behind one "Show older notes" button.
- **Like** tool: react to a page with like, dislike or superlike, with counts and the list of users. LT-371
- **Report** tool: report a problem with a page (content, question, accessibility) to the course's teachers
  or support, with a review step. By default content errors go to the page's teachers, questions to its
  teachers and non-editing teachers, technical and accessibility issues to the support user; the reporter
  gets a confirmation. LT-372
- **Information** tool, formerly pro, is now free.
- **My notes and My bookmarks pages** rebuilt: a heading with a count, search, course filter, sorting,
  notes grouped by day (in the user's timezone)
  or by course, names taken from the activity, section or course, an actions menu per note (edit, delete,
  include in or exclude from print, open page) and print layout. Follows the theme, including dark mode. LT-386
- **Notes page** and **Bookmarks page** settings: switch off the learners' own overview pages; their links
  disappear, teachers and parents keep their views. LT-386
- **Default sort order** settings for the notes and bookmarks pages; each user's last sort order (and grouping
  of notes) is remembered. GitHub #20, LT-392
- **Edit a note in a dialog** from the notes pages, the drawer and the Take notes dialog; the note is updated
  in place. The edit page stays as the fallback without JavaScript. GitHub #15, LT-393
- Notes in the drawer and the Take notes dialog have the same actions menu. LT-386

### Improved

- **Focus mode** rewritten for Moodle 4.5 to 5.3: pages load in focus mode without a flash, the activity
  title stays, the content is a centred column also beside open drawers, an "Exit focus mode" button and Esc
  end it, and it works from the floating button, the drawer and the navbar. The admin setting now holds only
  additional CSS; the former default, which hid the whole page on 4.5 and later, is cleared on upgrade.
- Moodle 4.5 support restored: one codebase for 4.5 to 5.3, with Bootstrap 4 and 5 markup side by side.
- Filter selects of the notes and bookmarks pages work without inline JavaScript.
- Web services use the core_external classes (no debugging notices on 5.3).
- **Report** tool: new setting "Reports per user per hour" (default 5, 0 = unlimited); further reports are
  refused with a message.
- **Email** tool: emails are sent from the no-reply address in the teacher's name ("Teacher via Site"),
  replies go to the teacher. At most 5 attachments of document, image and archive types.
- Section and activity names in the notes filters and lists are formatted and follow the course format's
  default section names.
- Fewer database queries: the enabled tools are read once per request, the Resume course tool no longer
  writes on every view of the same page, and the teacher's course lists join the enrolment SQL instead of
  loading all learners.
- Log events of creating, editing and deleting notes and bookmarks are logged as create, update and delete.

### Fixed

- The user profile page failed with "Attempt to get the course category for this page before the course was
  set" (with Boost Union and other themes that read the page category).
- Note days followed UTC instead of the user's timezone.
- Notes and bookmarks of sites upgraded from 1.2 (item type "page") were not shown on their page and the
  bookmark button created a second bookmark. The upgrade converts them and removes the duplicate bookmarks
  (the oldest one is kept).
- Moving the last tool down in Site administration ▸ Learning Tools failed; moving the first tool up or the
  last one down now does nothing.
- The schedule tool shows its confirmation only after the event was created, and an error otherwise.
- Hard-coded English texts in the notes search and dialog are translatable.
- Saving in the Invite and Custom styles dialogs no longer makes the browser ask "Leave site?" or "Reload
  site?"; the success message shows on the next page.
- The "New settings" page no longer lists *Visible categories* and *Disable activity types* after every
  install; *Visible categories* sits directly below *Learning Tools visibility*.

### Security

- Users could read other users' notes on a page through the notes fragment.
- Notes, page titles and section names are formatted on output (stored XSS).
- Page URLs of notes, bookmarks, likes and reports are validated as local URLs.
- Deleting or editing notes and bookmarks from a list checks that the record belongs to that list.
- Hiding or showing a note for printing needs a sesskey and the user's own note.
- Web services and fragments of all tools validate the target context and check capabilities there, and only
  for enabled tools; course and context come from the validated context, not from the client.
- The report tool escapes its message and only sends reports for courses the user can access.
- The schedule tool validates its form and checks its capability.
- Capabilities that expose or change other users' data carry RISK_PERSONAL and RISK_DATALOSS.
- The activity and section filters of the course notes page listed hidden activities and sections.
- Teachers with the capability to view or manage notes and bookmarks in a course only reach the learners of
  that course (managers with the capability above the course keep full access).
- The schedule tool creates events through a web service instead of a fragment.
- Email tool: non-editing teachers no longer have ltool/email:createemail by default (removed on upgrade).
- Force activity tool: non-editing teachers no longer have ltool/forceactivity:createforceactivity by default
  (removed on upgrade), like the other tools that change the course for all students.
- Invite tool privacy: deleting a user's data also removes them as the inviter of other users' invitations.

### Removed

- The **time management** tool (pro) is no longer part of Learning Tools. Uninstall `ltool_timemanagement`
  after upgrading.

### Pro tools

The pro tools (custom styles, email, force activity, invite, resume course) now live in their own private
repositories and are published as the Learning Tools bundle (see moodle-local_learningtools_pro).

## 1.3 R4 (2026061200)

- Moodle 5.x compatibility.

## 1.3 R3 (2025121101)

- LT-368 The profile page failed with "Attempt to get the course category for this page before the course was set".
- LT-349 New interface for notes.
- LT-350 Printing notes.
- LT-364 Include the title in printed notes.

## 1.3 R2 (2025051501)

- LT-349 New interface for notes.
- LT-350 Printing notes.
- LT-364 Include the title in printed notes.

## 1.3 R1 (2025051501)

- LT-349 New interface for notes.
- LT-350 Printing notes.

## 1.2 R2 (2025051501)

- CD-417 Bookmarks for Content Designer chapters.
- CD-418 Notes for Content Designer chapters.
