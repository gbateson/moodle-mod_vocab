@mod @mod_vocab @vocabgame @vocabgame_flashcards
Feature: Revise the words of a Vocabulary activity with flashcards
  In order to remember new words
  As a student
  I need to turn over flashcards, and see the words that I did not know again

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
      | activity    | vocab   |
      | course      | C1      |
      | idnumber    | vocab1  |
      | name        | Vocab 1 |
      | wordlang    | en      |
      | glosslang   | ja      |
      | stage_learn | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab1 | doctor |
      | vocab1 | dream  |
    And the following "mod_vocab > dictionary senses" exist:
      | word   | meaning         | level | definition                                   | gloss | sample                                   | form   | translation                  |
      | doctor | medical person  | A1    | A person who helps sick people get better.   | 医者    | My mother is a doctor.                   | doctor | 私の母は医者です。                    |
      | doctor | medical person  | B1    |                                              | 医者    | She trained for years to become a doctor. | doctor | 彼女は医者になるために何年も訓練を受けました。      |
      | dream  | hope for future | A2    | Something that you hope will happen one day. | 夢     | My dream is to live in Spain.            | dream  | 私の夢はスペインに住むことです。             |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage | game       |
      | vocab1 | learn | flashcards |

  @javascript
  Scenario: A student plays a round of flashcards
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Flashcards" "link"
    Then I should see "Cards left: 2"
    And I should not see "医者"
    And I should not see "夢"
    # The front of the card can be changed.
    When I set the field "Front of the cards" to "Definition"
    Then "Turn over" "button" should be visible
    And I should not see "doctor"
    And I should not see "dream"
    When I press "Turn over"
    Then "Turn over" "button" should not be visible
    And I should see "My "
    # The first card is not known, so it comes back after the second.
    When I press "Not yet"
    Then I should see "Cards left: 2"
    # The round is continued when the page is loaded again.
    When I wait until the page is ready
    And I reload the page
    Then I should see "Cards left: 2"
    When I press "Turn over"
    And I press "I knew it"
    Then I should see "Cards left: 1"
    When I press "Turn over"
    And I press "I knew it"
    Then I should see "You knew 1 of 2 words the first time."
    And I should see "Words to revise again"
    When I click on "Start another round" "link"
    Then I should see "Cards left: 2"

  @javascript
  Scenario: A teacher adds flashcards in a popup
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Add a game: Learn" "link"
    And I click on "Flashcards" "link" in the "Add a game: Learn" "dialogue"
    And I set the field "Title" in the "Adding a Flashcards game" "dialogue" to "My cards"
    And I set the field "Flashcards: front of the cards" in the "Adding a Flashcards game" "dialogue" to "Audio of the word"
    And I set the field "Flashcards: audio" in the "Adding a Flashcards game" "dialogue" to "No audio"
    And I click on "Save changes" "button" in the "Adding a Flashcards game" "dialogue"
    Then I should see "The cards have no audio."
    When I set the field "Flashcards: audio" in the "Adding a Flashcards game" "dialogue" to "The student's browser"
    And I click on "Save changes" "button" in the "Adding a Flashcards game" "dialogue"
    Then I should see "My cards"

  @javascript
  Scenario: A student revises with flashcards in the Moodle app, which gives the game no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "flashcards" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Cards left: 2"
    And the whole game should be shown in the Moodle app
    # The answer is saved with the app's token.
    When I press "Turn over"
    And I press "I knew it"
    Then I should see "Cards left: 1"
    When I open the "flashcards" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Cards left: 1"
    # The next round is another page, which needs another key. It has the same front.
    When I set the field "Front of the cards" to "Definition"
    And I press "Turn over"
    And the whole game should be shown in the Moodle app
    And I press "I knew it"
    Then I should see "You knew 2 of 2 words the first time."
    When I click on "Start another round" "link"
    Then I should see "Cards left: 2"
    And the field "Front of the cards" matches value "Definition"
