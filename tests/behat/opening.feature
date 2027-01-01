@mod @mod_vocab
Feature: Set when the games of a Vocabulary activity are open
  In order to decide when students practise
  As a teacher
  I need to set the dates between which the games can be played

  Background:
    Given the following "users" exist:
      | username | firstname |
      | manager1 | Mary      |
      | teacher1 | Terry     |
      | student1 | Sam       |
    And the following "courses" exist:
      | fullname | shortname | showactivitydates |
      | Course 1 | C1        | 1                 |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | manager1 | C1     | manager        |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | course | idnumber | name            | stage_learn | activityopen   | activityclose    | gamesopen         | gamesclose       |
      | vocab    | C1     | before   | Before games    | 1           | 0              | 0                | ##tomorrow noon## | 0                |
      | vocab    | C1     | during   | Open games      | 1           | 0              | 0                | ##yesterday##     | ##tomorrow##     |
      | vocab    | C1     | after    | After games     | 1           | 0              | 0                | 0                 | ##yesterday##    |
      | vocab    | C1     | closed   | Closed activity | 1           | 0              | ##yesterday##    | 0                 | 0                |
    And the following "mod_vocab > words" exist:
      | vocab  | word |
      | before | tea  |
      | during | tea  |
      | after  | tea  |
      | closed | tea  |
    And the following "mod_vocab > game instances" exist:
      | vocab  | game     | stage |
      | before | glossary | learn |
      | during | glossary | learn |
      | after  | glossary | learn |
      | closed | glossary | learn |
    And the following "mod_vocab > dictionary senses" exist:
      | word | meaning | level | definition   | gloss |
      | tea  | drink   | A1    | A hot drink. | お茶    |
    And I am on the "before" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I log out

  Scenario: Students can only play the games while they are open
    Given I am on the "before" "Activity" page logged in as "student1"
    Then I should see "The games open on"
    And I should see "Not open yet"
    And I should see "tea"
    And "Glossary" "link" should not exist in the ".vocab-games" "css_element"
    When I am on the "during" "Activity" page
    Then I should see "You can play the games until"
    And "Glossary" "link" should exist in the ".vocab-games" "css_element"
    And I should not see "Not open yet"
    When I am on the "after" "Activity" page
    Then I should see "The games closed on"
    And I should see "Closed" in the ".vocab-games" "css_element"
    And I should see "In progress"
    When I am on the "closed" "Activity" page
    Then I should see "This activity closed on"
    And I should not see "Glossary"
    When I press "Continue"
    Then I should see "Games open:"

  Scenario: Teachers see when the games are open, and cannot set dates that do not fit
    Given I am on the "before" "Activity" page logged in as "teacher1"
    Then I should see "The games open on"
    And I should see "Only teachers can play them now."
    When I click on "Preview" "link" in the ".vocab-games" "css_element"
    Then I should see "A hot drink."
    And I should not see "you do not currently have permissions"
    When I am on the "before" "Activity editing" page
    And I set the following fields to these values:
      | gamesclose[enabled] | 1                 |
      | gamesclose          | ##yesterday##     |
    And I press "Save and display"
    Then I should see "This must be later than the date and time of opening."
