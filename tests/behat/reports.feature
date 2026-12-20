@mod @mod_vocab
Feature: See what students have done in a Vocabulary activity
  In order to help students
  As a teacher
  I need reports about the class, each student and each attempt

  Background:
    Given the following "course" exists:
      | fullname  | Course 1 |
      | shortname | C1       |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | 1        |
      | student1 | Ann       | Smith    |
      | student2 | Bob       | Jones    |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | teacher1 | C1     | teacher |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "activity" exists:
      | activity        | vocab   |
      | course          | C1      |
      | idnumber        | vocab1  |
      | name            | Vocab 1 |
      | stage_learn     | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab1 | apple  |
      | vocab1 | banana |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage | game       | title |
      | vocab1 | learn | memory     | Pairs |
      | vocab1 | learn | flashcards | Cards |
    And the following "mod_vocab > game attempts" exist:
      | vocab  | user     | game  | words         | scores |
      | vocab1 | student1 | Pairs | apple, banana | 100, 0 |
      | vocab1 | student1 | Cards | banana        | 0      |

  Scenario: A teacher goes from the class to a student and an attempt, and to a word
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Reports" "link" in the "region-main" "region"
    Then "Bob Jones" "table_row" should exist
    And I should see "Never" in the "Bob Jones" "table_row"
    When I click on "Ann Smith" "link" in the "region-main" "region"
    Then I should see "100%" in the "apple" "table_row"
    And I should see "50%" in the "Pairs" "table_row"
    When I click on "Pairs" "link" in the "region-main" "region"
    Then I should see "Yes" in the "apple" "table_row"
    And I should see "No" in the "banana" "table_row"
    When I click on "Students" "link" in the ".vocab-report-breadcrumbs" "css_element"
    And I click on "Words" "link" in the "region-main" "region"
    And I click on "Success rate" "link"
    Then "banana" "table_row" should appear before "apple" "table_row"
    When I click on "banana" "link" in the "region-main" "region"
    Then I should see "0%" in the "Ann Smith" "table_row"

  @javascript
  Scenario: A student sees only their own report
    Given I am on the "vocab1" "Activity" page logged in as "student1"
    When I click on "My report" "link"
    Then I should see "Ann Smith" in the "region-main" "region"
    And I should not see "Bob Jones"
    And I should see "50%" in the "Pairs" "table_row"
    When I set the field "Game" to "Cards"
    Then "Pairs" "table_row" should not exist
    And "Cards" "table_row" should exist
    When I click on "Cards" "link" in the "region-main" "region"
    Then I should see "No" in the "banana" "table_row"
    And I should not see "Students"
