@mod @mod_vocab @vocabgame @vocabgame_glossary
Feature: Browse the words of a Vocabulary activity in a glossary
  In order to learn new words
  As a student
  I need to see their meanings with sample sentences, and mark the words that I have learned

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
      | vocab  | stage | game     |
      | vocab1 | learn | glossary |

  @javascript
  Scenario: A manager approves the drafts, then a student browses and marks the words
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    When I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    Then I should see "items were approved."
    And I log out
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Glossary" "link"
    Then I should see "2 of 2 words"
    And I should see "A person who helps sick people get better." in the "doctor" "vocabgame_glossary > Word"
    And I should see "私の母は医者です。" in the "doctor" "vocabgame_glossary > Word"
    # Hide the translations of one word, and choose the level of its samples.
    When I click on "JA" "button" in the "doctor" "vocabgame_glossary > Word"
    Then I should not see "私の母は医者です。"
    And I should see "私の母 ..." in the "doctor" "vocabgame_glossary > Word"
    And I should see "私の夢はスペインに住むことです。" in the "dream" "vocabgame_glossary > Word"
    When I click on "B1" "button" in the "doctor" "vocabgame_glossary > Word"
    Then I should see "She trained for years"
    And I should not see "My mother is a doctor."
    # Clicking the only level that is shown shows them all again.
    When I click on "B1" "button" in the "doctor" "vocabgame_glossary > Word"
    Then I should see "My mother is a doctor."
    # Filter the words by level.
    When I click on "A2" "button" in the ".vocabgame-glossary-toolbar" "css_element"
    Then I should see "1 of 2 words"
    And I should not see "My mother is a doctor."
    When I click on "All" "button" in the ".vocabgame-glossary-toolbar" "css_element"
    # Marks are saved.
    And I click on "I know this word" "checkbox" in the "doctor" "vocabgame_glossary > Word"
    And I wait until the page is ready
    And I reload the page
    And I set the field "Show" to "Words without marks"
    Then I should see "1 of 2 words"
    And I should see "My dream is to live in Spain."
    And I should not see "My mother is a doctor."
    When I set the field "Show" to "I know this word"
    Then I should see "My mother is a doctor."
    And I should not see "My dream is to live in Spain."

  @javascript
  Scenario: A teacher adds a glossary in a popup
    Given I am on the "vocab1" "Activity" page logged in as "teacher1"
    When I click on "Add a game: Learn" "link"
    And I click on "Glossary" "link" in the "Add a game: Learn" "dialogue"
    And I set the field "Title" in the "Adding a Glossary game" "dialogue" to "My word list"
    And I click on "Save changes" "button" in the "Adding a Glossary game" "dialogue"
    Then I should see "My word list"
    When I click on "My word list" "link"
    Then I should see "I know this word" in the "Editing a Glossary game" "dialogue"
    And I should see "B2" in the "Editing a Glossary game" "dialogue"

  @javascript
  Scenario: A student marks words in the Moodle app, which gives the glossary no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    When I open the "glossary" game of "vocab1" in the Moodle app as "student1"
    Then I should see "2 of 2 words"
    And the whole game should be shown in the Moodle app
    When I click on "A2" "button" in the ".vocabgame-glossary-toolbar" "css_element"
    Then I should see "1 of 2 words"
    When I click on "All" "button" in the ".vocabgame-glossary-toolbar" "css_element"
    # The marks are saved with the app's token.
    And I click on "I know this word" "checkbox" in the "doctor" "vocabgame_glossary > Word"
    And I wait "1" seconds
    And I open the "glossary" game of "vocab1" in the Moodle app as "student1"
    And I set the field "Show" to "I know this word"
    Then I should see "1 of 2 words"
    And I should see "My mother is a doctor."
