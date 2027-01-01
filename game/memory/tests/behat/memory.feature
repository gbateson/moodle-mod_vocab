@mod @mod_vocab @vocabgame @vocabgame_memory
Feature: Match the words of a Vocabulary activity in a memory game
  In order to learn words
  As a student
  I need to find the cards that go together

  Background:
    Given the following "course" exists:
      | fullname  | Course 1 |
      | shortname | C1       |
    And the following "users" exist:
      | username | firstname | lastname |
      | manager1 | Manager   | 1        |
      | teacher1 | Teacher   | 1        |
      | student1 | Student   | 1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | manager1 | C1     | manager        |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity    | vocab   |
      | course      | C1      |
      | idnumber    | vocab1  |
      | name        | Vocab 1 |
      | wordlang    | en      |
      | glosslang   | ja      |
      | stage_learn | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word  |
      | vocab1 | big   |
      | vocab1 | happy |
    And the following "mod_vocab > dictionary senses" exist:
      | word  | pos | meaning       | definition                | gloss | synonym | antonym |
      | big   | ADJ | not small     | Of more than usual size.  | 大きい   | large   | small   |
      | happy | ADJ | feeling good  | Feeling pleased and well. | 幸せな   | glad    | sad     |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage | game   |
      | vocab1 | learn | memory |

  @javascript
  Scenario: A student plays a round of the memory game
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Memory (Learn)" "link"
    Then I should see "Pairs left: 2"
    And I should not see "big"
    When I set the field "Match the words with" to "Synonym"
    And I wait until the page is ready
    Then the field "Match the words with" matches value "Synonym"
    # Two cards that are not a pair stay face up until another card is chosen.
    When I click on "//button[@data-text='big']" "xpath_element"
    Then I should see "big"
    And I should see "Now find the card that goes with it."
    When I click on "//button[@data-text='glad']" "xpath_element"
    Then I should see "These cards are not a pair."
    And I should see "glad"
    When I click on "//button[@data-text='large']" "xpath_element"
    Then I should not see "glad"
    When I click on "//button[@data-text='big']" "xpath_element"
    Then I should see "That is a pair!"
    And I should see "Of more than usual size."
    And I should see "Pairs left: 1"
    # The round is continued when the page is loaded again, also with other matches.
    When I wait until the page is ready
    And I set the field "Match the words with" to "Antonym"
    And I wait until the page is ready
    Then I should see "Pairs left: 1"
    And I should see "small"
    And I should not see "happy"
    When I click on "//button[@data-text='happy']" "xpath_element"
    And I click on "//button[@data-text='sad']" "xpath_element"
    Then I should see "You found 2 pairs, 2 of them with at most one mistake."
    And I should not see "Words to revise again"
    When I click on "Start another round" "link"
    Then I should see "Pairs left: 2"
    And the field "Match the words with" matches value "Antonym"

  @javascript
  Scenario: Words that were found with too many mistakes are to be revised
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Memory (Learn)" "link"
    And I set the field "Match the words with" to "Translation"
    And I wait until the page is ready
    # The first time, the right card has not been seen, so it is not a mistake.
    And I click on "//button[@data-text='big']" "xpath_element"
    And I click on "//button[@data-text='幸せな']" "xpath_element"
    And I click on "//button[@data-text='happy']" "xpath_element"
    And I click on "//button[@data-text='大きい']" "xpath_element"
    And I click on "//button[@data-text='big']" "xpath_element"
    And I click on "//button[@data-text='幸せな']" "xpath_element"
    # What the student has seen and missed is remembered when the page is loaded again.
    And I reload the page
    And I click on "//button[@data-text='big']" "xpath_element"
    And I click on "//button[@data-text='happy']" "xpath_element"
    And I click on "//button[@data-text='big']" "xpath_element"
    And I click on "//button[@data-text='大きい']" "xpath_element"
    And I click on "//button[@data-text='happy']" "xpath_element"
    And I click on "//button[@data-text='幸せな']" "xpath_element"
    Then I should see "You found 2 pairs, 1 of them with at most one mistake."
    And I should see "big" in the "//*[@data-region='missed']" "xpath_element"
    And I should not see "happy" in the "//*[@data-region='missed']" "xpath_element"

  @javascript
  Scenario: A blank tile fills the last row of the board
    Given the following "mod_vocab > words" exist:
      | vocab  | word |
      | vocab1 | cold |
      | vocab1 | new  |
    And the following "mod_vocab > dictionary senses" exist:
      | word | pos | meaning  | definition             | gloss |
      | cold | ADJ | not warm | At a low temperature.  | 寒い    |
      | new  | ADJ | not old  | Made a short time ago. | 新しい   |
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Memory (Learn)" "link"
    When I click on "//button[@data-text='cold']" "xpath_element"
    And I click on "Blank tile" "button"
    Then I should see "This tile doesn't match anything." in the "Blank tile" "dialogue"
    When I click on "OK" "button" in the "Blank tile" "dialogue"
    Then I should see "Now find the card that goes with it."
    And I should see "Pairs left: 4"

  @javascript
  Scenario: A teacher adds a memory game in a popup
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Add a game" "link"
    And I click on "Memory" "link" in the "Add a game" "dialogue"
    And I set the field "Title" in the "Adding a Memory game" "dialogue" to "My pairs"
    And I set the field "Memory game: match the words with" in the "Adding a Memory game" "dialogue" to "Audio"
    And I set the field "Memory game: audio" in the "Adding a Memory game" "dialogue" to "No audio"
    And I click on "Save changes" "button" in the "Adding a Memory game" "dialogue"
    Then I should see "This game has no audio."
    When I set the field "Memory game: audio" in the "Adding a Memory game" "dialogue" to "The student's browser"
    And I click on "Save changes" "button" in the "Adding a Memory game" "dialogue"
    Then I should see "My pairs"

  @javascript
  Scenario: A student plays the memory game in the Moodle app, which gives the game no session
    Given the following "mod_vocab > words" exist:
      | vocab  | word |
      | vocab1 | cold |
      | vocab1 | new  |
    And the following "mod_vocab > dictionary senses" exist:
      | word | pos | meaning  | definition             | gloss |
      | cold | ADJ | not warm | At a low temperature.  | 寒い    |
      | new  | ADJ | not old  | Made a short time ago. | 新しい   |
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "memory" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Pairs left: 4"
    And the whole game should be shown in the Moodle app
    When I click on "Blank tile" "button"
    Then I should see "This tile doesn't match anything." in the "Blank tile" "dialogue"
    When I click on "OK" "button" in the "Blank tile" "dialogue"
    # The pairs are saved with the app's token. Other matches are another page, which needs another key.
    And I set the field "Match the words with" to "Translation"
    And I wait "2" seconds
    Then the field "Match the words with" matches value "Translation"
    When I click on "//button[@data-text='big']" "xpath_element"
    And I click on "//button[@data-text='大きい']" "xpath_element"
    Then I should see "Pairs left: 3"
    When I open the "memory" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Pairs left: 3"
