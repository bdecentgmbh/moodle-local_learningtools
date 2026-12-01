@local @local_learningtools @ltool @ltool_note @ltool_note_overview
Feature: The notes overview page lists a learner's notes
  In order to find my notes again
  As a student
  I want one page with all my notes, grouped by day or course, with search and filters

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email              |
      | student1 | Student   | User 1   | student1@test.com  |
      | teacher1 | Teacher   | User 1   | teacher1@test.com  |
    And the following "courses" exist:
      | fullname    | shortname | category |
      | Biology 101 | BIO101    | 0        |
      | Algebra     | ALG       | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | BIO101 | student        |
      | student1 | ALG    | student        |
      | teacher1 | BIO101 | editingteacher |
    And the following "activities" exist:
      | activity | name                  | course | idnumber |
      | page     | Photosynthesis basics | BIO101 | page1    |
    And the following "ltool_note > notes" exist:
      | user     | course | activity | note                      | daysago |
      | student1 |        | page1    | Chlorophyll absorbs light | 0       |
      | student1 | BIO101 |          | Course overview note      | 1       |
      | student1 | ALG    |          | Quadratic formula         | 10      |

  @javascript
  Scenario: A learner reaches the notes from the profile and sees them grouped by day
    Given I log in as "student1"
    And I follow "Profile" in the user menu
    When I click on "Notes" "link" in the "//section[contains(@class, 'node_category')][.//h3[contains(., 'Learning Tools')]]" "xpath_element"
    Then I should see "My notes" in the "#page-header" "css_element"
    And I should see "3 notes in 2 courses"
    And "Today" "text" should appear before "Yesterday" "text"
    And I should see "Photosynthesis basics" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(1)" "css_element"
    And I should see "Chlorophyll absorbs light" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(1)" "css_element"
    And I should see "Course overview note" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(2)" "css_element"
    And I should not see "BIO101: Photosynthesis basics"
    And ".page-header-image" "css_element" should not exist
    And "Message" "button" should not exist
    And ".ltool-overview .nav-tabs" "css_element" should not exist
    When I visit "/local/learningtools/ltool/bookmarks/list.php"
    Then I should see "My bookmarks" in the "#page-header" "css_element"
    And I should see "No bookmarks yet"

  @javascript
  Scenario: A learner searches, filters and groups the notes
    Given I am on the "student1" "user > profile" page logged in as "student1"
    And I visit "/local/learningtools/ltool/note/list.php"
    When I set the field "Search notes" to "chlorophyll"
    And I press "Search"
    Then I should see "Chlorophyll absorbs light"
    And I should not see "Quadratic formula"
    And I should see "1 note in 1 course"
    And I follow "Clear filters"
    When I set the field "Course" to "Algebra"
    Then I should see "Quadratic formula"
    And I should not see "Chlorophyll absorbs light"
    And I set the field "Course" to "All courses"
    When I set the field "Group by" to "Course"
    Then I should see "Algebra" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(1) .ltool-overview-group-heading" "css_element"
    And I should see "Biology 101" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(2) .ltool-overview-group-heading" "css_element"
    When I set the field "Sort by" to "Oldest first"
    And I set the field "Group by" to "Date"
    Then "Quadratic formula" "text" should appear before "Chlorophyll absorbs light" "text"
    # The chosen sort order and grouping are remembered.
    And I set the field "Group by" to "Course"
    When I visit "/local/learningtools/ltool/note/list.php"
    Then the field "Sort by" matches value "Oldest first"
    And the field "Group by" matches value "Course"

  @javascript
  Scenario: The admin sets the default sort order of the notes page
    Given the following config values are set as admin:
      | defaultsort | oldest | ltool_note |
    And I am on the "student1" "user > profile" page logged in as "student1"
    When I visit "/local/learningtools/ltool/note/list.php"
    Then the field "Sort by" matches value "Oldest first"

  @javascript
  Scenario: A learner edits, excludes from print and deletes a note from the actions menu
    Given I log in as "student1"
    And I visit "/local/learningtools/ltool/note/list.php"
    When I open the action menu in ".ltool-overview-item:nth-child(1)" "css_element"
    And I choose "Hide from print" in the open action menu
    Then I should see "Not printed" in the ".ltool-overview-groups > .ltool-overview-group:nth-child(1)" "css_element"
    And I open the action menu in ".ltool-overview-item:nth-child(1)" "css_element"
    And I choose "Show in print" in the open action menu
    And I should not see "Not printed"
    When I open the action menu in ".ltool-overview-item:nth-child(1)" "css_element"
    And I choose "Edit" in the open action menu
    Then "Edit note" "dialogue" should be visible
    And I set the field "Note" to "Chlorophyll absorbs red and blue light"
    And I click on "Save changes" "button" in the "Edit note" "dialogue"
    Then I should see "Note updated"
    And I should see "Chlorophyll absorbs red and blue light" in the ".ltool-overview-item:nth-child(1)" "css_element"
    And I should see "My notes" in the "#page-header" "css_element"
    When I open the action menu in ".ltool-overview-item:nth-child(1)" "css_element"
    And I choose "Delete" in the open action menu
    And I should see "Are you sure you want to permanently delete this note?"
    And I press "Delete"
    Then I should see "Deleted successfully"
    And I should not see "Chlorophyll absorbs red and blue light"
    And I should see "2 notes in 2 courses"

  Scenario: An empty notes page explains how to add notes
    Given I log in as "teacher1"
    When I visit "/local/learningtools/ltool/note/list.php"
    Then I should see "No notes yet"
    And I should see "Open Learning Tools on a course or activity page and write a note."

  @javascript
  Scenario: The notes page can be switched off for learners, teachers keep their view
    Given the following config values are set as admin:
      | notespage | 0 | ltool_note |
    And the following "permission overrides" exist:
      | capability          | permission | role           | contextlevel | reference |
      | ltool/note:viewnote | Allow      | editingteacher | Course       | BIO101    |
    And I log in as "student1"
    And I follow "Profile" in the user menu
    Then "//section[contains(@class, 'node_category')]//a[contains(@href, 'ltool/note/list.php')]" "xpath_element" should not exist
    When I visit "/local/learningtools/ltool/note/list.php"
    Then I should see "The notes overview page is not available."
    And I should not see "Chlorophyll absorbs light"
    And I log out
    And I am on the "Biology 101" course page logged in as teacher1
    And I navigate to course participants
    And I follow "Student User 1"
    When I click on "Course notes" "link"
    Then I should see "Notes of Student User 1" in the ".ltool-overview-heading" "css_element"
    And I should see "Chlorophyll absorbs light"
    And I should not see "Quadratic formula"
