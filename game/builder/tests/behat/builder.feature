@mod @mod_vocab @vocabgame @vocabgame_builder
Feature: Build the words of a Vocabulary activity, and sentences, from tiles
  In order to remember and use words
  As a student
  I need to put letters and words in the right order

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
      | vocab1 | river  |
    And the following "mod_vocab > dictionary senses" exist:
      | word   | meaning         | level | definition                                   | gloss | sample                                   | form   | translation                  |
      | doctor | medical person  | A1    | A person who helps sick people get better.   | 医者    | My mother is a doctor.                   | doctor | 私の母は医者です。                    |
      | river  | moving water    | A1    | Water that moves through the land to the sea. | 川     | We swim in the river.                    | river  | 私たちは川で泳ぎます。                  |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage   | game       |
      | vocab1 | recall  | builder    |

  @javascript
  Scenario: A student sees the answers, and the words to revise
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Word Builder" "link"
    Then I should see "Words left: 2"
    And I should not see "doctor"
    And the "Check" "button" should be disabled
    And I should not see "Start again"
    # The words are in any order, so this finishes the first one, whichever it is.
    When I press "Show the answer"
    Then I should see "This is the answer:"
    And "Check" "button" should not be visible
    When I press "Continue"
    Then I should see "Words left: 1"
    When I press "Show the answer"
    And I press "Continue"
    Then I should see "You built 0 of 2 words."
    And I should see "doctor"
    And I should see "river"
    When I click on "Start another round" "link"
    Then I should see "Words left: 2"

  @javascript
  Scenario: A student has two tries, and the tiles that are in the right place stay there
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the following "activity" exists:
      | activity      | vocab   |
      | course        | C1      |
      | idnumber      | vocab2  |
      | name          | Vocab 2 |
      | wordlang      | en      |
      | glosslang     | ja      |
      | stage_recall  | 1       |
      | stage_produce | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab2 | doctor |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage   | game    |
      | vocab2 | recall  | builder |
      | vocab2 | produce | builder |
    When I am on the "vocab2" "Activity" page logged in as "student1"
    And I click on "Word Builder" "link"
    Then I should see "医者"
    And the slots should contain "_ _ _ _ _ _"
    When I choose the tiles "d o r"
    Then the slots should contain "d o r _ _ _"
    # The last tile goes back, and any tile can be taken out.
    When I press the backspace key
    Then the slots should contain "d o _ _ _ _"
    When I click on ".vocabgame-builder-answer button" "css_element"
    Then the slots should contain "_ o _ _ _ _"
    When I type "drtoc"
    Then the slots should contain "d o r t o c"
    When I press "Check"
    Then I should see "The green ones are in the right place"
    And the slots should contain "d o _ t o _"
    When I reload the page
    Then the slots should contain "d o _ t o _"
    When I choose the tiles "r c"
    And I press "Start again"
    Then the slots should contain "d o _ t o _"
    When I choose the tiles "c r"
    And I press "Check"
    Then I should see "Well done!"
    And I should see "A person who helps sick people get better."
    When I press "Continue"
    Then I should see "You built 1 of 1 words."
    # Now the word is at the next stage, where students build a sentence.
    When I am on the "vocab2" "Activity" page
    And I click on "Word Builder" "link" in the ".vocab-stage-produce" "css_element"
    Then I should see "私の母は医者です。"
    And the slots should contain "_ _ _ _ _ ."
    # The first letter of a word places it. If several words start with it, each of them can be reached.
    When I type "m" and take the word out again until the slots contain "mother _ _ _ _ ."
    And I press the backspace key
    And I type "m" and take the word out again until the slots contain "My _ _ _ _ ."
    And I type "mixad"
    Then the slots should contain "My mother is a doctor ."
    When I press "Check"
    Then I should see "Well done!"
    When I press "Continue"
    Then I should see "You built 1 of 1 sentences."

  @javascript
  Scenario: A student plays in the Moodle app, which gives the game no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "builder" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Words left: 2"
    And the whole game should be shown in the Moodle app
    When I press "Show the answer"
    Then I should see "This is the answer:"
    And the whole game should be shown in the Moodle app
    When I press "Continue"
    And I press "Show the answer"
    And I press "Continue"
    Then I should see "You built 0 of 2 words."
    When I click on "Start another round" "link"
    Then I should see "Words left: 2"

  @javascript
  Scenario: A teacher adds the game, in which students hear the words
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I am on the "vocab1" "Activity" page logged in as "teacher1"
    And I click on "Add a game: Recall" "link"
    And I click on "Word Builder" "link" in the "Add a game: Recall" "dialogue"
    And I set the field "Title" in the "Adding a Word Builder game" "dialogue" to "Listen and spell"
    And I set the field "Word Builder: clue" in the "Adding a Word Builder game" "dialogue" to "Audio"
    And I click on "Save changes" "button" in the "Adding a Word Builder game" "dialogue"
    Then I should see "Listen and spell"
    When I click on "Actions" "button" in the "[data-title='Listen and spell']" "css_element"
    And I click on "Preview" "link" in the "[data-title='Listen and spell']" "css_element"
    Then I should see "Words left: 2"
    And I should see "Show the meaning"
    And ".vocabgame-builder-gloss" "css_element" should not be visible
    When I press "Show the meaning"
    Then ".vocabgame-builder-gloss" "css_element" should be visible
