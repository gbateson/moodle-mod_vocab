@mod @mod_vocab @vocabgame @vocabgame_say
Feature: Say whole sentences with the words of a Vocabulary activity
  In order to use words to communicate
  As a student
  I need to say sentences, or type them, and find out which words were right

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
      | stage_produce | 1       |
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
      | vocab1 | produce | say       |

  @javascript
  Scenario: A student types one sentence, and says another one
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "How do you say that?" "link"
    Then I should see "Sentences left: 2"
    And I should not see "My mother"
    And the browser will hear "error: no-speech"
    # The sentences are in any order, so this finishes the first one, whichever it is.
    When I press "Show the answer"
    Then I should see "The sentence is:"
    When I press "Continue"
    Then I should see "Sentences left: 1"
    And I should not see "The sentence is:"
    # The browser has no speech recognition of its own in some tests, and needs to be asked again after the first sentence.
    When I press "Speak"
    Then I should see "your browser may send the recording"
    When I press "OK, I understand"
    Then I should see "Nothing was heard"
    When the browser will hear "nonsense"
    And I press "Speak"
    Then I should see "Not quite what we expected"
    And I should not see "your browser may send the recording"
    When I press "That is not what I said"
    Then I should see "That try does not count"
    When the browser will hear "error: not-allowed"
    And I press "Speak"
    Then I should see "Please type the sentence"
    When I set the field "Type the whole sentence" to "the river a doctor"
    And I press "Check"
    Then I should see "Not quite what we expected"
    When I press "Show the answer"
    And I press "Continue"
    Then I should see "You said 0 of 2 sentences."
    And I should see "doctor"
    And I should see "river"
    When I click on "Start another round" "link"
    Then I should see "Sentences left: 2"

  @javascript
  Scenario: A student plays in the Moodle app, which gives the game no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "say" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Sentences left: 2"
    And the whole game should be shown in the Moodle app
    When I press "Show the answer"
    Then I should see "The sentence is:"
    And the whole game should be shown in the Moodle app
    When I press "Continue"
    And I press "Show the answer"
    And I press "Continue"
    Then I should see "You said 0 of 2 sentences."
    When I click on "Start another round" "link"
    Then I should see "Sentences left: 2"

  @javascript
  Scenario: A teacher adds the game, and plays it without passing words at earlier stages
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
      | stage_learn   | 1       |
      | stage_produce | 1       |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab2 | doctor |
    When I am on the "vocab2" "Activity" page logged in as "teacher1"
    And I click on "Add a game: Produce" "link"
    And I click on "How do you say that?" "link" in the "Add a game: Produce" "dialogue"
    And I set the field "Title" in the "Adding a How do you say that? game" "dialogue" to "My sentences"
    And I set the field "How do you say that: speaking" in the "Adding a How do you say that? game" "dialogue" to "Typing only"
    And I click on "Save changes" "button" in the "Adding a How do you say that? game" "dialogue"
    Then I should see "My sentences"
    When I click on "Actions" "button" in the "[data-title='My sentences']" "css_element"
    And I click on "Preview" "link" in the "[data-title='My sentences']" "css_element"
    Then I should see "Sentences left: 1"
    When I set the field "Type the whole sentence" to "my mother is a doctor"
    And I press "Check"
    Then I should see "Well done"
    And I should see "医者"
    # The word is completed now, but a teacher can preview the game again.
    When I am on the "vocab2" "Activity" page
    Then I should not see "All words completed"
    When I click on "Actions" "button" in the "[data-title='My sentences']" "css_element"
    And I click on "Preview" "link" in the "[data-title='My sentences']" "css_element"
    Then I should see "Sentences left: 1"
    # Students must pass the word first.
    When I log out
    And I am on the "vocab2" "Activity" page logged in as "student1"
    Then I should see "Pass words at the earlier stages first"
