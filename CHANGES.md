# Changelog

## 1.4 (2026120100)

Supports Moodle 4.5 to 5.3.

### New

- **Drawer layout**: the Learning Tools can open in a drawer from the navbar instead of the floating button
  (Site administration ▸ Plugins ▸ Local plugins ▸ Learning Tools ▸ Button position). The drawer shows the page
  the tools apply to, the tools as labelled buttons with their state (bookmarked, focus on, likes), and the
  user's notes on the page with a compose box. A single available tool is shown directly in the navbar. LT-370
- **Notes timeline**: notes of several days are grouped under day headings (Today, Yesterday, weekday, date)
  in the drawer and the Take notes dialog; older days are behind one "Show older notes" button.
- **Like** tool: react to a page with like, dislike or superlike, with counts and the list of users. LT-371
- **Report** tool: report a problem with a page (content, question, accessibility) to the course's teachers
  or support, with a review step. LT-372
- **Information** tool, formerly pro, is now free.
- **My notes and My bookmarks pages** rebuilt as one "My learning tools" area with Notes | Bookmarks tabs:
  plain heading with a count, search, course filter, sorting, notes grouped by day (in the user's timezone)
  or by course, names taken from the activity, section or course, an actions menu per note (edit, delete,
  include in or exclude from print, open page) and print layout. Follows the theme, including dark mode. LT-386
- **Notes page** and **Bookmarks page** settings: switch off the learners' own overview pages; their links
  disappear, teachers and parents keep their views. LT-386
- Notes in the drawer and the Take notes dialog have the same actions menu. LT-386

### Improved

- **Focus mode** rewritten for Moodle 4.5 to 5.3: pages load in focus mode without a flash, the activity
  title stays, the content is a centred column also beside open drawers, an "Exit focus mode" button and Esc
  end it, and it works from the floating button, the drawer and the navbar. The admin setting now holds only
  additional CSS; the former default, which hid the whole page on 4.5 and later, is cleared on upgrade.
- Moodle 4.5 support restored: one codebase for 4.5 to 5.3, with Bootstrap 4 and 5 markup side by side.
- Filter selects of the notes and bookmarks pages work without inline JavaScript.
- Web services use the core_external classes (no debugging notices on 5.3).

### Fixed

- The user profile page failed with "Attempt to get the course category for this page before the course was
  set" (with Boost Union and other themes that read the page category).
- Note days followed UTC instead of the user's timezone.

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
