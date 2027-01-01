@mod @mod_vocab @vocabgame @vocabgame_invaders
Feature: Shoot the falling words of a Vocabulary activity
  In order to recognize words
  As a student
  I need to shoot the word that matches each clue

  Background:
    Given the following "users" exist:
      | username | firstname |
      | manager1 | Mary      |
      | teacher1 | Terry     |
      | student1 | Sam       |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | manager1 | C1     | manager        |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity        | vocab   |
      | course          | C1      |
      | idnumber        | vocab1  |
      | name            | Vocab 1 |
      | wordlang        | en      |
      | glosslang       | ja      |
      | stage_recognize | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab1 | doctor |
      | vocab1 | tea    |
      | vocab1 | river  |
      | vocab1 | photosynthesis |
    And the following "mod_vocab > dictionary senses" exist:
      | word   | meaning        | level | definition                                 | gloss | sample                 | form   | translation |
      | doctor | medical person | A1    | A person who helps sick people get better. | 医者    | My mother is a doctor. | doctor | 私の母は医者です。   |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage     | game     |
      | vocab1 | recognize | invaders |
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out

  @javascript
  Scenario: A student shoots a wrong word, and then the right one
    Given I am on the "vocab1" "Activity" page logged in as "student1"
    When I click on "Word Invaders" "link"
    Then I should see "shoot the word that matches it"
    And I should see "Move left and right"
    And I should see "Or click or tap a word"
    When I set the field "Speed" to "Not falling"
    And I press "Start"
    Then "doctor" "button" should be visible
    And I should see "Words left: 1"
    And I should not see "shoot the word that matches it"
    And I should see "Level 1"
    When I move the ship under "river" and fire
    And I wait "1" seconds
    Then the "aria-disabled" attribute of "river" "button" should contain "true"
    When I move the ship under "doctor" and fire
    Then I should see "Right this time:"
    And I should see "A person who helps sick people get better."
    # The word comes back, until the first shot is right. Pausing stops the game.
    When I press "Continue"
    And I press "Pause"
    Then I should see "Paused"
    When I press "Resume"
    And I press "doctor"
    Then I should see "Well done!"
    And I should see "You shot 0 of 1 words with your first shot."
    And I should see "Points: 10"
    And I should see "Words to revise again"
    When I click on "Start another round" "link"
    # The speed is remembered.
    Then the field "Speed" matches value "Not falling"
    When I press "Start"
    And I press "doctor"
    Then I should see "You shot 1 of 1 words with your first shot."
    When I press "Return to the activity"
    Then I should see "Completed" in the "region-main" "region"

  @javascript
  Scenario: The levels get more difficult
    Given the following "mod_vocab > words" exist:
      | vocab  | word    |
      | vocab1 | apple   |
      | vocab1 | school  |
      | vocab1 | winter  |
      | vocab1 | bicycle |
    And the following "mod_vocab > dictionary senses" exist:
      | word           | meaning | level | definition            | gloss |
      | tea            | drink   | A1    | A hot drink.          | お茶    |
      | river          | water   | A1    | Water that flows.     | 川     |
      | photosynthesis | plants  | A1    | How plants make food. | 光合成   |
      | apple          | fruit   | A1    | A round fruit.        | りんご   |
      | school         | place   | A1    | A place to learn.     | 学校    |
      | winter         | season  | A1    | The cold season.      | 冬     |
      | bicycle        | vehicle | A1    | It has two wheels.    | 自転車   |
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Word Invaders" "link"
    And I set the field "Speed" to "Slow"
    And I press "Start"
    Then 4 falling words should be easy to see
    When I shoot the right words until level 2 of "Word Invaders"
    Then 4 falling words should be easy to see
    When I shoot the right words until level 3 of "Word Invaders"
    And I shoot the right words until level 4 of "Word Invaders"
    And I wait "1" seconds
    Then 6 falling words should be easy to see

  @javascript
  Scenario: The words land in the Moodle app, which gives the game no session
    When I open the "invaders" game of "vocab1" in the Moodle app as "student1"
    Then the whole game should be shown in the Moodle app
    When I set the field "Speed" to "Fast"
    And I press "Start"
    And I wait "2" seconds
    Then the falling words should be lower than before
    When I wait "10" seconds
    Then I should see "The words have landed. The answer was:"
    When I press "Continue"
    And I press "doctor"
    Then I should see "You shot 0 of 1 words with your first shot."
    And the whole game should be shown in the Moodle app
    When I click on "Start another round" "link"
    And I press "Start"
    And I press "doctor"
    Then I should see "You shot 1 of 1 words with your first shot."

  @javascript
  Scenario: A teacher adds the game in a popup
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Add a game: Recognize" "link"
    And I click on "Word Invaders" "link" in the "Add a game: Recognize" "dialogue"
    And I set the field "Title" in the "Adding a Word Invaders game" "dialogue" to "My invaders"
    And I click on "Save changes" "button" in the "Adding a Word Invaders game" "dialogue"
    Then I should see "My invaders"
