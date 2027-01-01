@mod @mod_vocab @vocabgame @vocabgame_grow
Feature: Guess the words of a Vocabulary activity to help a seedling grow
  In order to recall words
  As a student
  I need to guess them one letter at a time, with clues if I want them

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
      | vocab  | word   |
      | vocab1 | doctor |
    And the following "mod_vocab > dictionary senses" exist:
      | word   | meaning         | level | definition                                   | gloss | sample                                   | form   | translation                  |
      | doctor | medical person  | A1    | A person who helps sick people get better.   | 医者    | My mother is a doctor.                   | doctor | 私の母は医者です。                    |
      | doctor | medical person  | B1    |                                              | 医者    | She trained for years to become a doctor. | doctor | 彼女は医者になるために何年も訓練を受けました。      |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage  | game       |
      | vocab1 | recall | grow       |

  @javascript
  Scenario: A student finds a word after running out of water
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Grow a Word" "link"
    Then I should see "Words left: 1"
    And I should see "Drops of water left: 6"
    And I should not see "doctor"
    # There are no clues at first. Each one uses a drop.
    And I should not see "A person who helps sick people get better."
    When I press "Get a clue"
    Then I should see "A person who helps sick people get better."
    And I should see "Drops of water left: 5"
    And I should not see "My mother is a"
    When I press "Get a clue"
    Then I should see "My mother is a _____."
    And I should not see "医者"
    # A wrong letter uses a drop too, but only once. A right letter does not.
    When I click on "[data-action='guess'][data-key='x']" "css_element"
    And I click on "[data-action='guess'][data-key='x']" "css_element"
    Then I should see "Drops of water left: 3"
    When I click on "[data-action='guess'][data-key='d']" "css_element"
    Then I should see "Drops of water left: 3"
    When I click on "[data-action='guess'][data-key='z']" "css_element"
    And I click on "[data-action='guess'][data-key='q']" "css_element"
    Then I should see "Drops of water left: 1"
    # Loading the page again does not give any water back.
    When I wait until the page is ready
    And I reload the page
    Then I should see "Drops of water left: 1"
    And I should see "My mother is a _____."
    And I should not see "医者"
    # A clue cannot use the last drop.
    And the "disabled" attribute of "[data-region='word']:not([hidden]) [data-action='clue']" "css_element" should be set
    When I click on "[data-action='guess'][data-key='j']" "css_element"
    Then I should see "The water has run out, but rain is on the way."
    And I should see "My mother is a doctor."
    And "[data-action='guess'][data-key='x']" "css_element" should not be visible
    When I press "Continue"
    Then I should see "You found 0 of 1 words."
    And I should see "Words to revise again"
    # Find it, with the keyboard.
    When I click on "Start another round" "link"
    Then I should see "Words left: 1"
    When I type "doctr"
    Then I should see "The seedling has grown into a tree!"
    When I press "Continue"
    Then I should see "You found 1 of 1 words."
    And I should not see "Words to revise again"

  @javascript
  Scenario: A teacher adds the game in a popup
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Add a game: Recall" "link"
    And I click on "Grow a Word" "link" in the "Add a game: Recall" "dialogue"
    And I set the field "Title" in the "Adding a Grow a Word game" "dialogue" to "My seedlings"
    And I click on "Save changes" "button" in the "Adding a Grow a Word game" "dialogue"
    Then I should see "My seedlings"

  @javascript
  Scenario: A student plays in the Moodle app, which gives the game no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "grow" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Drops of water left: 6"
    And the whole game should be shown in the Moodle app
    # The clue and the letters are saved with the app's token.
    When I press "Get a clue"
    And I click on "[data-action='guess'][data-key='x']" "css_element"
    Then I should see "Drops of water left: 4"
    When I open the "grow" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Drops of water left: 4"
    # The next round is another page, which needs another key.
    When I click on "[data-action='guess'][data-key='z']" "css_element"
    And I click on "[data-action='guess'][data-key='q']" "css_element"
    And I click on "[data-action='guess'][data-key='j']" "css_element"
    And I click on "[data-action='guess'][data-key='w']" "css_element"
    Then I should see "The water has run out, but rain is on the way."
    When I press "Continue"
    And I click on "Start another round" "link"
    Then I should see "Drops of water left: 6"
    When I type "doctr"
    Then I should see "The seedling has grown into a tree!"
    And the whole game should be shown in the Moodle app
