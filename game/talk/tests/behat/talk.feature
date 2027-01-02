@mod @mod_vocab @vocabgame @vocabgame_talk
Feature: Use the words of a Vocabulary activity in a live spoken conversation with an AI
  In order to use words when I speak
  As a student
  I need to talk, find out how I did, and try again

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
      | vocab1 | produce | talk |

  @javascript
  Scenario: A student talks with the AI, and tries again
    Given there is an AI for live conversations
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "scene": "You are a nurse.", "character": "Nurse", "voice": "female"}

      {"words": [{"word": "doctor", "form": "doctor", "verdict": "nearly", "comment": "Say the doctor."}], "grammar": {"score": 40, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      {"words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "Say the doctor."}], "grammar": {"score": 65, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      """
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Talk" "link"
    Then I should see "Your voice is sent to an AI service"
    And I should see "you accept this policy"
    And I should see "for up to 3 mins"
    When I press "Start"
    Then I should see "You are ill."
    And I should see "You talk with: Nurse"
    And I should see "Time left for talking today (minutes:seconds): 10:00"
    When the microphone is not allowed
    And I press "Start talking"
    Then I should see "The microphone cannot be used"
    When the live conversation will be:
      """
      AI: Hello! What happened?
      Student: I go doctor.
      """
    And I press "Start talking"
    Then I should see "You are connected"
    And I should not see "The microphone cannot be used"
    And ".vocabgame-talk-bar" "css_element" should be visible
    And I should see "doctor" in the ".vocabgame-talk-used" "css_element"
    And I should not see "What happened?"
    When I press "Show the text"
    Then I should see "What happened?"
    # The AI that assesses does not answer. What was said is still there when the page is loaded again.
    When I press "Stop talking"
    Then I should see "The AI did not answer"
    When I reload the page
    Then I should see "Nearly"
    And I should see "Say the doctor."
    And I should see "40" in the "[data-score='grammar']" "css_element"
    And I should see "Use the past."
    And I should see "25" in the "[data-score='vocabulary']" "css_element"
    And I should see "I went to the doctor."
    And I should see "Where did you fall?"
    And I should not see "What happened?"
    When I click on "Conversation" "text" in the "details" "css_element"
    Then I should see "What happened?"
    # The same situation and words, with the feedback.
    When I press "Try again"
    Then I should see "Last time"
    And I should see "You are ill."
    And I should see "I went to the doctor."
    And I should see "river"
    When the live conversation will be:
      """
      AI: Hello!
      Student: I went to the doctor.
      """
    And I press "Start talking"
    And I press "Stop talking"
    Then I should see "your best result for each word counts"
    And I should see "40" in the "[data-score='grammar'] .vocabgame-talk-old" "css_element"
    And I should see "65" in the "[data-score='grammar']" "css_element"
    When I press "Try again"
    And I should see "Last time"
    And I press "Talk about something else"
    Then I should see "Your voice is sent to an AI service"
    And I should not see "doctor"
    And I should see "river"

  @javascript
  Scenario: A student loads the page again during a conversation
    Given there is an AI for live conversations
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "scene": "You are a nurse.", "character": "Nurse", "voice": "female"}
      {"words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "Say the doctor."}], "grammar": {"score": 65, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      """
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Talk" "link"
    And I press "Start"
    And I should see "You are ill."
    And the live conversation will be:
      """
      AI: Hello!
      Student: I saw the doctor.
      """
    And I press "Start talking"
    And I should see "You are connected"
    And I reload the page
    Then I should see "Your conversation"
    And I should see "65" in the "[data-score='grammar']" "css_element"

  @javascript
  Scenario: A student leaves the page during a conversation
    Given there is an AI for live conversations
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "scene": "You are a nurse.", "character": "Nurse", "voice": "female"}
      {"words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "Say the doctor."}], "grammar": {"score": 65, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      """
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Talk" "link"
    And I press "Start"
    And I should see "You are ill."
    And the live conversation will be:
      """
      AI: Hello!
      Student: I saw the doctor.
      """
    And I press "Start talking"
    And I should see "You are connected"
    And the browser cannot keep what was said
    And I am on the "vocab1" "Activity" page
    And I click on "Talk" "link"
    Then I should see "Your conversation"
    And I should see "65" in the "[data-score='grammar']" "css_element"

  @javascript
  Scenario: A student talks with the AI in the Moodle app, which gives the game no session
    Given there is an AI for live conversations
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "scene": "You are a nurse.", "character": "Nurse", "voice": "female"}
      {"words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "Say the doctor."}], "grammar": {"score": 65, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      """
    When I open the "talk" game of "vocab1" in the Moodle app as "student1"
    And I press "Start"
    Then I should see "You are ill."
    When the live conversation will be:
      """
      AI: Hello!
      Student: I saw the doctor.
      """
    And I press "Start talking"
    And I press "Stop talking"
    Then I should see "Use the past."
    And the whole game should be shown in the Moodle app
    When I press "Try again"
    Then I should see "Last time"

  @javascript
  Scenario: A teacher adds the game, and reads what a student said
    Given there is an AI for live conversations
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the following config values are set as admin:
      | requirepolicy | 0 | tool_aibridge |
    And the AI will reply:
      """
      {"situation": "You are ill.", "scene": "You are a nurse.", "character": "Nurse", "voice": "female"}
      {"words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "Say the doctor."}], "grammar": {"score": 65, "comment": "Use the past."}, "conversation": {"score": 55, "comment": "Ask more."}, "good": "You asked well.", "better": [{"said": "I go doctor", "better": "I went to the doctor."}], "missed": [{"word": "river", "question": "Where did you fall?"}]}
      """
    When I am on the "vocab1" "Activity" page logged in as "teacher1"
    And I click on "Add a game: Produce" "link"
    And I click on "Talk" "link" in the "Add a game: Produce" "dialogue"
    And I set the field "Title" in the "Adding a Talk game" "dialogue" to "On the phone"
    And I set the field "Talk: length of a conversation" in the "Adding a Talk game" "dialogue" to "1 min"
    And I set the field "Talk: AI that talks" in the "Adding a Talk game" "dialogue" to "Live AI"
    And I set the field "Talk: hide the text at first" in the "Adding a Talk game" "dialogue" to "No"
    And I click on "Save changes" "button" in the "Adding a Talk game" "dialogue"
    Then I should see "On the phone"
    When I click on "Actions" "button" in the "[data-title='On the phone']" "css_element"
    And I click on "Preview" "link" in the "[data-title='On the phone']" "css_element"
    Then I should see "for up to 1 min"
    When I press "Start"
    And I should see "You are ill."
    And the live conversation will be:
      """
      AI: What happened?
      Student: I saw the doctor.
      """
    And I press "Start talking"
    Then I should see "What happened?"
    When I press "Stop talking"
    Then I should see "Use the past."
