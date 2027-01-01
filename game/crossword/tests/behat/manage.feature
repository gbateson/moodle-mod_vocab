@mod @mod_vocab @vocabgame @vocabgame_crossword
Feature: Make crosswords from the words of a Vocabulary activity
  In order to give students good crosswords
  As a teacher
  I need to make crosswords, look at them, and keep the ones that I like

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mary1     | Manager1 | manager1@example.com |
      | teacher1 | Terry1    | Teacher1 | teacher1@example.com |
      | student1 | Sam1      | Student1 | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | manager1 | C1     | manager        |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity     | vocab   |
      | course       | C1      |
      | idnumber     | vocab1  |
      | name         | Vocab 1 |
      | wordlang     | en      |
      | glosslang    | ja      |
      | stage_recall | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word    |
      | vocab1 | doctor  |
      | vocab1 | tiger   |
      | vocab1 | teacher |
      | vocab1 | orange  |
      | vocab1 | rice    |
      | vocab1 | bread   |
      | vocab1 | carrot  |
      | vocab1 | train   |
      | vocab1 | go      |
    And the following "mod_vocab > dictionary senses" exist:
      | word    | meaning | level | definition                                 | gloss |
      | doctor  | main    | A1    | A person who helps sick people get better. | 医者 |
      | tiger   | main    | A1    | A big wild cat with stripes.               | 虎 |
      | teacher | main    | A1    | A person who helps people to learn.        | 先生 |
      | orange  | main    | A1    | A round fruit.                             | オレンジ |
      | rice    | main    | A1    | White food that many people eat.           | 米 |
      | bread   | main    | A1    | Food made from flour.                      | パン |
      | carrot  | main    | A1    | A long vegetable that rabbits like.        | にんじん |
      | train   | main    | A1    | It carries people on rails.                | 電車 |
      | go      | main    | A1    | To move somewhere.                         | 行く |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage  | game      |
      | vocab1 | recall | crossword |

  @javascript
  Scenario: A teacher makes, keeps and deletes crosswords
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "teacher1"
    And I click on "Make some crosswords" "link"
    Then I should see "Words that can be used in crosswords: 8"
    And I should see "There are no crosswords yet."
    # New crosswords are not saved until the teacher keeps them.
    When I set the field "Crosswords" to "2"
    And I set the field "Words in each" to "4"
    And I click on "[data-action='make']" "css_element"
    Then I should see "New crosswords: 2"
    And "[data-region='new'] [data-crossword]:nth-child(2)" "css_element" should exist
    When I reload the page
    Then I should see "There are no crosswords yet."
    And "[data-crossword]" "css_element" should not exist
    When I set the field "Crosswords" to "2"
    And I set the field "Words in each" to "4"
    And I click on "[data-action='make']" "css_element"
    And I click on "Remake" "button" in the "[data-region='new'] [data-crossword]:nth-child(1)" "css_element"
    And I click on "Discard" "button" in the "[data-region='new'] [data-crossword]:nth-child(2)" "css_element"
    And I click on "Keep" "button" in the "[data-region='new'] [data-crossword]:nth-child(1)" "css_element"
    Then "[data-region='new'] [data-crossword]" "css_element" should not exist
    And I should see "4 words" in the "[data-region='saved']" "css_element"
    And I should see "Words that are not in a crossword yet:"
    And I should not see "New crosswords: "
    When I reload the page
    Then I should see "4 words" in the "[data-region='saved']" "css_element"
    And I should not see "There are no crosswords yet."
    When I click on "Delete" "button" in the "[data-region='saved']" "css_element"
    And I click on "Delete" "button" in the "Delete crossword" "dialogue"
    Then I should see "There are no crosswords yet."
    When I reload the page
    Then I should see "There are no crosswords yet."
