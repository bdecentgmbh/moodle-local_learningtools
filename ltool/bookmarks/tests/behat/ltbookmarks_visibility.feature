@local @local_learningtools @ltool @ltool_bookmarks

Feature: Check the Bookmarks ltool add/edit delete and list viewes.
  In order to check ltools bookmark features works
  As a studnet
  I should add and remove bookmarks of any page.

  Background: Create users to check the visbility.
    Given the following "users" exist:
      | username | firstname | lastname | email              |
      | student1 | Student   | User 1   | student1@test.com  |
      | teacher1 | Teacher   | User 1   | teacher1@test.com  |
    And the following "courses" exist:
      | fullname | shortname | category | enablecompletion | showcompletionconditions |
      | Course 1 | C1        | 0        | 1                | 1                        |
    And the following "course enrolments" exist:
      | user | course | role           |
      | student1 | C1 | student        |
      | teacher1 | C1 | editingteacher |

  @javascript
  Scenario: Make bookmark the page.
    Given I log in as "student1"
    And I click on FAB button
    And I click on "#ltbookmarksinfo" "css_element"
    Then I should see "This page has been bookmarked."
    And ".fa-bookmark.marked" "css_element" should exist
    Then I click on "#ltbookmarksinfo" "css_element"
    And ".fa-bookmark.marked" "css_element" should not exist
    And I should see "The bookmark for this page has been removed."
    And I log out

  @javascript
  Scenario: Create and test the list of bookmarks.
    Given I log in as "student1"
    And I click on FAB button
    And I click on "#ltbookmarksinfo" "css_element"
    Then I should see "This page has been bookmarked."
    # Add second note.
    When I am on "Course 1" course homepage
    # When I click on "Site home" "link"
    And I click on FAB button
    And I click on "#ltbookmarksinfo" "css_element"
    Then I should see "This page has been bookmarked."
    # List page.
    Then I follow "Profile" in the user menu
    And I click on "Bookmarks" "link" in the "//section[contains(@class, 'node_category')][.//h3[contains(., 'Learning Tools')]]" "xpath_element"
    Then I should see "My bookmarks" in the ".ltool-overview-heading" "css_element"
    And I should see "2 bookmarks in 1 course"
    And I should see "Course 1" in the ".ltool-overview-item:nth-child(1)" "css_element"
    And I should see "Dashboard" in the ".ltool-overview-item:nth-child(2)" "css_element"
