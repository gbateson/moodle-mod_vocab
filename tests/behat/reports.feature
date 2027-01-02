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
      | teacher2 | Teacher   | 2        |
      | student1 | Ann       | Smith    |
      | student2 | Bob       | Jones    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | teacher        |
      | teacher2 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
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

  Scenario: A teacher changes scores, marks a word as completed, and deletes an attempt
    Given I am on the "vocab1" "Activity" page logged in as "teacher2"
    And I click on "Reports" "link" in the "region-main" "region"
    And I click on "Ann Smith" "link" in the "region-main" "region"
    When I press "Mark \"banana\" as completed"
    Then I should see "The word was marked as completed."
    And I should see "Marked as completed by Teacher 2" in the "banana" "table_row"
    When I press "Undo marking \"banana\" as completed"
    Then I should see "The word is no longer marked as completed by a teacher."
    And I should not see "Marked as completed by" in the "banana" "table_row"
    When I click on "Pairs" "link" in the "region-main" "region"
    And I press "Change scores"
    And I set the field "Score for banana" to "101"
    And I press "Save changes"
    Then I should see "Enter a number from 0 to 100."
    When I set the field "Score for banana" to "90"
    And I press "Save changes"
    Then I should see "Scores changed: 1"
    And I should see "0% to 90% by Teacher 2" in the "banana" "table_row"
    And I should not see "Teacher 2" in the "apple" "table_row"
    When I press "Delete attempt"
    And I press "Cancel"
    And I press "Delete attempt"
    And I press "Continue"
    Then I should see "The attempt was deleted."
    And "Pairs" "table_row" should not exist
    And "Cards" "table_row" should exist

  @javascript
  Scenario: A teacher selects several attempts of a student and deletes them
    Given I am on the "vocab1" "Activity" page logged in as "teacher2"
    And I click on "Reports" "link" in the "region-main" "region"
    And I click on "Ann Smith" "link" in the "region-main" "region"
    When I press "Delete selected attempts"
    Then I should see "No attempts were selected."
    When I click on "Select all" "checkbox"
    And I press "Delete selected attempts"
    Then I should see "Number of attempts: 2"
    And I should see "Pairs: 1"
    And I should see "Cards: 1"
    When I press "Cancel"
    Then "Pairs" "table_row" should exist
    When I click on "//tr[contains(., 'Cards')]//input[@type='checkbox']" "xpath_element"
    And I press "Delete selected attempts"
    And I press "Continue"
    Then I should see "Attempts deleted: 1"
    And "Cards" "table_row" should not exist
    And "Pairs" "table_row" should exist

  Scenario: Teachers see the results of the class, and delete their previews
    Given the following "mod_vocab > game attempts" exist:
      | vocab  | user     | game  | words         | scores   |
      | vocab1 | teacher1 | Pairs | apple, banana | 100, 100 |
      | vocab1 | teacher2 | Cards | banana        | 0        |
    When I am on the "vocab1" "Activity" page logged in as "teacher1"
    Then I should see "Results for 2 students"
    And I should see "Students who have started: 1"
    And I should see "25%" in the ".vocab-results" "css_element"
    And I should not see "100%" in the ".vocab-results" "css_element"
    When I click on "Reports" "link" in the "region-main" "region"
    Then "Teacher 1" "table_row" should not exist
    When I click on "Teachers' previews" "link"
    Then I should see "2" in the "Teacher 1" "table_row"
    And "Ann Smith" "table_row" should not exist
    # Teachers can look at a preview, as at the attempts of students.
    When I click on "Teacher 2" "link" in the "region-main" "region"
    Then "Cards" "table_row" should exist
    When I click on "Teachers' previews" "link" in the ".vocab-report-breadcrumbs" "css_element"
    # Non-editing teachers can only delete their own previews.
    And I press "Delete my previews"
    Then I should see "Teacher 1: 1"
    And I should not see "Teacher 2: 1"
    When I press "Continue"
    Then I should see "The previews were deleted."
    And "Teacher 1" "table_row" should not exist
    And "Teacher 2" "table_row" should exist
    When I am on the "vocab1" "Activity" page logged in as "teacher2"
    And I click on "Reports" "link" in the "region-main" "region"
    And I click on "Teachers' previews" "link"
    And I press "Delete all previews"
    And I press "Continue"
    Then I should see "No teachers have previewed the games yet."
    When I click on "Students" "link" in the "region-main" "region"
    Then I should see "2" in the "Ann Smith" "table_row"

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
