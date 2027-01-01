@mod @mod_vocab @vocabgame @vocabgame_crossword
Feature: Do a crossword made from the words of a Vocabulary activity
  In order to recall words
  As a student
  I need to do a crossword, with hints if I want them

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
      | vocab  | word  |
      | vocab1 | tiger |
      | vocab1 | tea   |
      | vocab1 | rice  |
      | vocab1 | cake  |
    And the following "mod_vocab > dictionary senses" exist:
      | word  | meaning | level | definition                       | gloss |
      | tiger | main    | A1    | A big wild cat with stripes.     | 虎 |
      | tea   | main    | A1    | A hot drink.                     | お茶 |
      | rice  | main    | A1    | White food that many people eat. | 米 |
      | cake  | main    | A1    | A sweet food for birthdays.      | ケーキ |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage  | game      |
      | vocab1 | recall | crossword |
    And the following "mod_vocab > crosswords" exist:
      | vocab  | words                                                  |
      | vocab1 | tiger 0 0 across, tea 0 0 down, rice 4 0 down, cake 1 3 across |
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Crossword (Recall)" "link"

  @javascript
  Scenario: A student does a crossword with a hint and a correction, and continues it later
    When I click on "Start" "link"
    Then I should see "1 Across: A big wild cat with stripes. (5)"
    And I should not see "tiger"
    # Letters can be typed, or chosen on the screen. They are kept when the page is left.
    When I type "tig"
    And I click on "[data-action='letter'][data-letter='e']" "css_element"
    And I press "Show a letter (this word will then score 90%)"
    Then "//span[@data-x='4'][@data-y='0'][contains(@class, 'vocabgame-crossword-fixed')]/span[text()='r']" "xpath_element" should exist
    And I should see "Show a letter (this word will then score 80%)"
    When I click on "Choose another crossword" "link"
    And I click on "Continue" "link"
    Then "//span[@data-x='3'][@data-y='0']/span[text()='e']" "xpath_element" should exist
    # There is a mistake in "cake", so its wrong letter is removed when the grid is full.
    When I click on "[data-action='word'][data-number='1'][data-direction='Down']" "css_element"
    And I type "ea"
    And I click on "//span[@data-x='4'][@data-y='1']" "xpath_element"
    And I type "ice"
    And I click on "//span[@data-x='1'][@data-y='3']" "xpath_element"
    And I type "cok"
    Then I should see "Some letters were not right, so they have been removed."
    And I should see "3 Across" in the ".vocabgame-crossword-current" "css_element"
    And I should see "Show a letter (this word will then score 80%)"
    When I type "a"
    Then I should see "Score: 95%"
    And I should see "tiger"
    When I click on "Choose another crossword" "link"
    Then I should see "Best score: 95%"
    And I should see "You can try this again after"
    And "Try again" "link" should not exist

  @javascript
  Scenario: A student finishes a crossword before it is complete
    When I click on "Start" "link"
    And I type "tiger"
    And I press "Finish now"
    And I click on "Finish" "button" in the "Finish now" "dialogue"
    Then I should see "Score: 25%"
    And I should see "cake"

  @javascript
  Scenario: A student does a crossword in the Moodle app, which gives the game no session
    Given I open the "crossword" game of "vocab1" in the Moodle app as "student1"
    And I should see "4 words"
    And the whole game should be shown in the Moodle app
    # Each page needs another key: the list, the crossword and its result.
    When I click on "Start" "link"
    Then I should see "1 Across: A big wild cat with stripes. (5)"
    And the whole game should be shown in the Moodle app
    # The letters and the hint are saved with the app's token.
    When I click on "[data-action='letter'][data-letter='t']" "css_element"
    And I press "Show a letter (this word will then score 90%)"
    Then I should see "Show a letter (this word will then score 80%)"
    When I click on "Choose another crossword" "link"
    And I click on "Continue" "link"
    Then "//span[@data-x='0'][@data-y='0']/span[text()='t']" "xpath_element" should exist
    And I should see "Show a letter (this word will then score 80%)"
    When I press "Finish now"
    And I click on "Finish" "button" in the "Finish now" "dialogue"
    Then I should see "Score: 0%"
    And the whole game should be shown in the Moodle app
    When I click on "Choose another crossword" "link"
    Then I should see "Best score: 0%"
    When I click on "See the answers" "link"
    Then I should see "Score: 0%"
