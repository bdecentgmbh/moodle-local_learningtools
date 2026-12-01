@local @local_learningtools @ltool @ltool_bookmarks @ltool_bookmarks_overview
Feature: The bookmarks overview page lists a learner's bookmarks
  In order to return to saved pages
  As a student
  I want one page with all my bookmarks, with search and filters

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
    And the following "ltool_bookmarks > bookmarks" exist:
      | user     | course | activity | pagetitle | daysago |
      | student1 |        | page1    |           | 0       |
      | student1 | ALG    |          |           | 3       |
      | student1 |        |          | Dashboard | 5       |

  @javascript
  Scenario: A learner sees, searches, filters and removes bookmarks
    Given I log in as "student1"
    When I visit "/local/learningtools/ltool/bookmarks/list.php"
    Then I should see "My bookmarks" in the ".ltool-overview-heading" "css_element"
    And I should see "3 bookmarks in 2 courses"
    And I should see "Photosynthesis basics" in the ".ltool-overview-item:nth-child(1)" "css_element"
    And I should see "Biology 101" in the ".ltool-overview-item:nth-child(1) .ltool-overview-item-meta" "css_element"
    And I should see "saved 3 days ago" in the ".ltool-overview-item:nth-child(2)" "css_element"
    And I should not see "BIO101: Photosynthesis basics"
    When I set the field "Search bookmarks" to "photo"
    And I press "Search"
    Then I should see "Photosynthesis basics"
    And I should not see "Dashboard" in the ".ltool-overview-items" "css_element"
    And I follow "Clear filters"
    When I set the field "Course" to "Algebra"
    Then I should see "1 bookmark in 1 course"
    And I set the field "Course" to "All courses"
    When I set the field "Sort by" to "Oldest first"
    Then I should see "Dashboard" in the ".ltool-overview-item:nth-child(1)" "css_element"
    When I click on "Remove bookmark: Dashboard" "link"
    Then I should see "Are you sure you want to permanently delete this bookmark?"
    And I press "Delete"
    And I should see "Deleted successfully"
    And I should see "2 bookmarks in 2 courses"

  Scenario: An empty bookmarks page explains how to add bookmarks
    Given I log in as "teacher1"
    When I visit "/local/learningtools/ltool/bookmarks/list.php"
    Then I should see "No bookmarks yet"
    And I should see "Open Learning Tools on any page and choose Bookmarks to save the page here."

  @javascript
  Scenario: The bookmarks page can be switched off for learners
    Given the following config values are set as admin:
      | bookmarkspage | 0 | ltool_bookmarks |
    And I log in as "student1"
    And I follow "Profile" in the user menu
    Then "//section[contains(@class, 'node_category')]//a[contains(@href, 'ltool/bookmarks/list.php')]" "xpath_element" should not exist
    And I click on FAB button
    And I click on "#ltbookmarksinfo" "css_element"
    And I should see "This page has been bookmarked."
    And I should not see "Profile > Learning Tools > Bookmarks"
    When I visit "/local/learningtools/ltool/bookmarks/list.php"
    Then I should see "The bookmarks overview page is not available."
    And I should not see "Photosynthesis basics"
    And I visit "/local/learningtools/ltool/note/list.php"
    And ".ltool-overview .nav-tabs" "css_element" should not exist
