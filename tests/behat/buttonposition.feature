@local @local_learningtools @ltool @ltool_note
Feature: Configure the Learning Tools button position
  In order to place the Learning Tools launcher to suit the site
  As an admin
  I need to choose between a bottom-right button, a bottom-left button, or a navbar drawer.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email             |
      | student1 | Student   | User 1   | student1@test.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |

  @javascript
  Scenario: The default position is the bottom-right floating button
    Given I log in as "student1"
    Then the FAB button should exist
    And ".learningtools-action-info .floating-button" "css_element" should exist
    And ".learningtools-action-info.floating-button-left" "css_element" should not exist
    And "#learningtools-drawer-toggle" "css_element" should not exist

  @javascript
  Scenario: The bottom-left position moves the floating button to the left
    Given the following config values are set as admin:
      | buttonposition | bottomleft | local_learningtools |
    And I log in as "student1"
    Then the FAB button should exist
    And ".learningtools-action-info.floating-button-left .floating-button" "css_element" should exist

  @javascript
  Scenario: The drawer position replaces the floating button with a navbar icon
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    Then "#tool-action-button" "css_element" should not exist
    And "#learningtools-drawer-toggle" "css_element" should exist
    And "#learningtools-drawer-panel.hidden" "css_element" should exist

  @javascript
  Scenario: The drawer shows the tools as buttons and opens the notes editor on demand
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I wait until ".ltoolusernotes" "css_element" exists
    Then ".ltoolusernotes" "css_element" should not be visible
    And I press "Write a note…"
    And ".ltoolusernotes" "css_element" should be visible
    And "#learningtools-drawer #ltbookmarksinfo" "css_element" should exist
    And "#learningtools-drawer #ltoolfocus-info" "css_element" should exist
    And "#learningtools-drawer #ltnoteinfo" "css_element" should not exist

  @javascript
  Scenario: A note can be saved from the drawer
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I press "Write a note…"
    And I set the field "ltnoteeditor" to "Drawer note one"
    And I press "Save changes"
    Then I should see "Note added."
    And I should see "Drawer note one" in the "#learningtools-drawer [data-region=\"lt-drawer-timeline\"]" "css_element"
    And I should see "· 1" in the "#learningtools-drawer [data-region=\"lt-drawer-notecount\"]" "css_element"
    And ".ltoolusernotes" "css_element" should not be visible

  @javascript
  Scenario: Focus mode works from the drawer
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I click on "#ltoolfocus-info" "css_element"
    And I wait "3" seconds
    Then I check focus mode enable

  @javascript
  Scenario: Bookmarking from the drawer marks the bookmark button
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I click on "#ltbookmarks-action" "css_element"
    Then I wait until "#learningtools-drawer #bookmarks-marked.marked" "css_element" exists

  @javascript
  Scenario: Clicking the backdrop closes the drawer
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I click on ".modal-backdrop" "css_element"
    Then "#learningtools-drawer-panel.hidden" "css_element" should exist

  @javascript
  Scenario: Notes auto-save when the drawer is closed
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
      | autosavenotes  | 1      | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And "[data-action=\"lt-drawer-save-note\"]" "css_element" should not exist
    And I press "Write a note…"
    And I set the field "ltnoteeditor" to "Auto note one"
    And I click on ".modal-backdrop" "css_element"
    Then I should see "Note added."

  @javascript
  Scenario: Notes of several days show under day headings, the oldest behind one button
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And the following "ltool_note > notes" exist:
      | user     | course | note                 | daysago |
      | student1 | C1     | Note of today        | 0       |
      | student1 | C1     | Note of yesterday    | 1       |
      | student1 | C1     | Note of two days ago | 2       |
      | student1 | C1     | Note of day three    | 3       |
      | student1 | C1     | Note of day four     | 4       |
      | student1 | C1     | Note of day five     | 5       |
      | student1 | C1     | Note of day nine     | 9       |
    And I am on the "Course 1" course page logged in as student1
    When I open the learning tools drawer
    And I wait until "#learningtools-drawer .lt-notes-timeline" "css_element" exists
    Then I should see "Today" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I should see "Yesterday" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I should see "Note of day four" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I should see "· 7" in the "#learningtools-drawer [data-region=\"lt-drawer-notecount\"]" "css_element"
    And I should not see "Note of day five" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I should not see "Note of day nine" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I press "Show older notes (2)"
    And I should see "Note of day five" in the "#learningtools-drawer .lt-notes-timeline" "css_element"
    And I should see "Note of day nine" in the "#learningtools-drawer .lt-notes-timeline" "css_element"

  @javascript
  Scenario: A note in the drawer has an actions menu to edit, exclude from print and delete it
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And I log in as "student1"
    When I open the learning tools drawer
    And I press "Write a note…"
    And I set the field "ltnoteeditor" to "Drawer note one"
    And I press "Save changes"
    And I should see "Drawer note one" in the "#learningtools-drawer [data-region=\"lt-drawer-timeline\"]" "css_element"
    When I open the action menu in "#learningtools-drawer .lt-note" "css_element"
    Then I should see "Edit" in the "#learningtools-drawer .lt-note .dropdown-menu" "css_element"
    And I should see "Delete" in the "#learningtools-drawer .lt-note .dropdown-menu" "css_element"
    And I choose "Edit" in the open action menu
    And I set the field "Note" to "Drawer note edited"
    And I click on "Save changes" "button" in the "Edit note" "dialogue"
    And I should see "Drawer note edited" in the "#learningtools-drawer .lt-note" "css_element"
    And I open the action menu in "#learningtools-drawer .lt-note" "css_element"
    And I choose "Hide from print" in the open action menu
    And I open the learning tools drawer
    And I open the action menu in "#learningtools-drawer .lt-note" "css_element"
    And I should see "Show in print" in the "#learningtools-drawer .lt-note .dropdown-menu" "css_element"
    And I choose "Delete" in the open action menu
    And I should see "Are you sure you want to permanently delete this note?"
    And I press "Delete"
    And I should see "Note deleted"
    And I open the learning tools drawer
    And I should not see "Drawer note edited"

  @javascript
  Scenario: A single tool shows in the navbar like the other navbar icons
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And only the "bookmarks" learning tool is enabled
    And I log in as "student1"
    Then "#learningtools-drawer-toggle" "css_element" should not exist
    And ".learningtools-navbar-alwaysvisible .lt-navbar-tool #ltbookmarksinfo" "css_element" should exist
    And I click on ".learningtools-navbar-alwaysvisible #ltbookmarks-action" "css_element"
    And I wait until ".learningtools-navbar-alwaysvisible #bookmarks-marked.marked" "css_element" exists

  @javascript
  Scenario: An always visible tool sits in the navbar while the drawer is closed
    Given the following config values are set as admin:
      | buttonposition | drawer | local_learningtools |
    And the following config values are set as admin:
      | sticky | 1 | ltool_bookmarks |
    And I log in as "student1"
    Then ".learningtools-navbar-alwaysvisible #ltbookmarksinfo" "css_element" should exist
    And I click on ".learningtools-navbar-alwaysvisible #ltbookmarks-action" "css_element"
    And I wait until ".learningtools-navbar-alwaysvisible #bookmarks-marked.marked" "css_element" exists
    When I open the learning tools drawer
    Then "#learningtools-drawer #ltbookmarksinfo" "css_element" should exist
    And ".learningtools-navbar-alwaysvisible #ltbookmarksinfo" "css_element" should not exist
