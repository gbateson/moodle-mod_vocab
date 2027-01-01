@mod @mod_vocab @vocabgame @vocabgame_quiz
Feature: Answer a quiz of questions about the words of a Vocabulary activity
  In order to learn words
  As a student
  I need to answer questions about them, on the website and in the Moodle app

  Background:
    Given the following "users" exist:
      | username | firstname |
      | student1 | Sam       |
      | teacher1 | Terry     |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activity" exists:
      | activity        | vocab   |
      | course          | C1      |
      | idnumber        | vocab1  |
      | name            | Vocab 1 |
      | stage_recognize | 1       |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "mod_vocab > game instances" exist:
      | vocab  | stage     | game | wordcount |
      | vocab1 | recognize | quiz | 8         |

  @javascript
  Scenario: A student answers a quiz on the website, and continues it later
    Given the following "questions" exist:
      | questioncategory | qtype       | name | template |
      | Test questions   | truefalse   | TF   | true     |
      | Test questions   | shortanswer | SA   | frogtoad |
    And the following "mod_vocab > words" exist:
      | vocab  | word  |
      | vocab1 | right |
      | vocab1 | frog  |
    And the following "mod_vocab > word questions" exist:
      | word  | question |
      | right | TF       |
      | frog  | SA       |
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Quiz" "link"
    When I set the field "Answer Question" to "frog"
    And I press "Save and continue later"
    And I click on "Quiz" "link"
    Then the field "Answer Question" matches value "frog"
    When I press "Finish"
    Then I should see "Your results"
    And the following should exist in the "generaltable" table:
      | Word  | Score |
      | frog  | 100%  |
      | right | 0%    |
    When I press "Return to the activity"
    Then I should see "Recognize" in the ".vocab-stage" "css_element"
    And I should see "1 of 2 words passed" in the ".vocab-stage" "css_element"

  @javascript
  Scenario: A student answers each type of question in the Moodle app, which gives the quiz no session
    Given the following "questions" exist:
      | questioncategory | qtype       | name | template    |
      | Test questions   | truefalse   | TF   | true        |
      | Test questions   | shortanswer | SA   | frogtoad    |
      | Test questions   | numerical   | NU   | pi          |
      | Test questions   | match       | MA   | foursubq    |
      | Test questions   | multianswer | CL   | twosubq     |
      | Test questions   | gapselect   | GS   | missingchoiceno |
      | Test questions   | ddwtos      | DD   | fox         |
      | Test questions   | multichoice | MC   | one_of_four |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab1 | right  |
      | vocab1 | frog   |
      | vocab1 | pi     |
      | vocab1 | animal |
      | vocab1 | owl    |
      | vocab1 | cat    |
      | vocab1 | fox    |
      | vocab1 | one    |
    And the following "mod_vocab > word questions" exist:
      | word   | question |
      | right  | TF       |
      | frog   | SA       |
      | pi     | NU       |
      | animal | MA       |
      | owl    | CL       |
      | cat    | GS       |
      | fox    | DD       |
      | one    | MC       |
    When I open the "quiz" game of "vocab1" in the Moodle app as "student1"
    Then I should see "Name an amphibian"
    And the whole game should be shown in the Moodle app
    # Dragging a word changes a hidden field.
    When I drag "quick" to space "1" in the drag and drop into text question
    And I drag "fox" to space "2" in the drag and drop into text question
    And I drag "lazy" to space "3" in the drag and drop into text question
    And I click on "One" "qtype_multichoice > Answer"
    And I set the field with xpath "//div[contains(@class, 'shortanswer')]//input[@type='text']" to "frog"
    And I set the field with xpath "//div[contains(@class, 'numerical')]//input[@type='text']" to "3.14"
    And I set the field with xpath "//div[contains(@class, 'gapselect')]//span[contains(@class, 'group1')][1]//select" to "cat"
    And I press "Save and continue later"
    Then I should see "Your answers have been saved."
    When I press "Finish"
    Then I should see "Your results"
    And the following should exist in the "generaltable" table:
      | Word  | Score |
      | fox   | 100%  |
      | frog  | 100%  |
      | one   | 100%  |
      | pi    | 100%  |
      | right | 0%    |
    And the whole game should be shown in the Moodle app

  @javascript
  Scenario: A word has no score until a teacher marks the answer
    Given the following "questions" exist:
      | questioncategory | qtype | name | template |
      | Test questions   | essay | ES   | plain    |
    And the following "mod_vocab > words" exist:
      | vocab  | word |
      | vocab1 | frog |
    And the following "mod_vocab > word questions" exist:
      | word | question |
      | frog | ES       |
    And I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Quiz" "link"
    When I set the field with xpath "//div[contains(@class, 'essay')]//textarea" to "It is green."
    And I press "Finish"
    Then I should see "Waiting to be marked" in the "frog" "table_row"
    And I should see "Some of your answers are waiting to be marked."
    When I press "Return to the activity"
    Then I should see "Your answers are waiting to be marked"
    And I log out
    And I am on the "vocab1" "Activity" page logged in as "teacher1"
    And I click on "Reports" "link" in the "region-main" "region"
    And I click on "Sam" "link" in the "region-main" "region"
    And I click on "Quiz (Recognize)" "link" in the "region-main" "region"
    And I should see "Waiting to be marked" in the "frog" "table_row"
    When I press "Change scores"
    And I set the field "Score for frog" to "90"
    And I press "Save changes"
    Then I should see "90%" in the "frog" "table_row"

  @javascript @qtype_speakup
  Scenario: A student records answers to SpeakUp questions in the Moodle app
    Given the "qtype_speakup" plugin is installed
    And the following "questions" exist:
      | questioncategory | qtype   | name | template |
      | Test questions   | speakup | SU   | manual   |
    And the following "mod_vocab > words" exist:
      | vocab  | word |
      | vocab1 | frog |
    And the following "mod_vocab > word questions" exist:
      | word | question |
      | frog | SU       |
    When I open the "quiz" game of "vocab1" in the Moodle app as "student1"
    And I click on "button.qtype_speakup-main-button" "css_element"
    And the SpeakUp recorder should be "recording"
    And I wait "2" seconds
    And I click on "button.qtype_speakup-main-button" "css_element"
    And I wait until the SpeakUp recording is uploaded
    # The recording is saved without a click.
    And I wait "4" seconds
    And I open the "quiz" game of "vocab1" in the Moodle app as "student1"
    Then the SpeakUp recorder should be "recorded"
    And the whole game should be shown in the Moodle app
    # Finish while recording again.
    When I click on "button.qtype_speakup-main-button" "css_element"
    And the SpeakUp recorder should be "recording"
    And I wait "2" seconds
    And I press "Finish"
    And I click on "Keep recording" "button" in the "You are recording" "dialogue"
    Then the SpeakUp recorder should be "recording"
    When I press "Finish"
    And I click on "Stop recording and go on" "button" in the "You are recording" "dialogue"
    Then I should see "Your results"
    And I should see "Waiting to be marked" in the "frog" "table_row"
    And the browser should load 1 recording
    And the whole game should be shown in the Moodle app
