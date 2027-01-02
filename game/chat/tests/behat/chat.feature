@mod @mod_vocab @vocabgame @vocabgame_chat
Feature: Use the words of a Vocabulary activity in a conversation with an AI
  In order to use words to communicate
  As a student
  I need to have a conversation, and find out how I used the words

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
      | vocab1 | produce | chat |

  @javascript
  Scenario: A student has a conversation, in which the AI does not always answer
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "character": "Nurse", "message": "Hello! How can I help you?"}
      {"message": "Who do you want to see?", "used": []}

      {"message": "He is free now.", "used": []}
      {"message": "Goodbye!", "words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "A good question!"}], "tips": ["Use please."]}
      """
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Chat" "link"
    Then I should see "Your teachers can read them too"
    And I should see "医者"
    And I should not see "Messages left"
    And I should see "you accept this policy"
    When I press "Start typing"
    Then I should see "You are ill."
    And I should see "How can I help you?"
    And I should see "Messages left: 6"
    And "Finish and see the results" "button" should not be visible
    And ".vocabgame-chat-used" "css_element" should not exist
    When I set the field "Your message" to "Can I see the doctor?"
    And I press "Send"
    Then I should see "Who do you want to see?"
    And I should see "Messages left: 5"
    And I should see "doctor" in the ".vocabgame-chat-used" "css_element"
    And the field "Your message" matches value ""
    # The AI does not answer. The conversation is still there when the page is loaded again.
    When I set the field "Your message" to "<b>Anyone</b>"
    And I press "Send"
    Then I should see "The AI did not answer"
    And I should see "<b>Anyone</b>"
    When I reload the page
    Then I should see "The AI did not answer"
    And I should see "<b>Anyone</b>"
    When I press "Try again"
    Then I should see "He is free now."
    And I should see "Messages left: 4"
    And I should not see "The AI did not answer"
    When I press "Finish and see the results"
    Then I should see "Goodbye!"
    And I should see "A good question!"
    And I should see "Not used"
    And I should see "Use please."
    And "Your message" "field" should not be visible
    When I click on "Start another conversation" "link"
    Then I should see "Your teachers can read them too"
    And I should not see "doctor"
    And I should see "river"
    And I should not see "you accept this policy"

  @javascript
  Scenario: A student has a spoken conversation
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "character": "Nurse", "voice": "female", "message": "Hello! How can I help you?"}
      {"message": "Who do you want to see?", "used": []}
      {"message": "Goodbye!", "words": [{"word": "doctor", "form": "doctor", "verdict": "right", "comment": "A good question!"}]}
      """
    When I am on the "vocab1" "Activity" page logged in as "student1"
    And I click on "Chat" "link"
    And the browser will hear "can I see the doctor"
    And I press "Start speaking"
    Then I should see "You are ill."
    And I should see "Press the button and speak"
    # Students hear the AI, and can show the text.
    And I should not see "How can I help you?"
    And "Listen" "button" should be visible
    When I press "Show the text"
    Then I should see "How can I help you?"
    When I click on ".vocabgame-chat-microphone" "css_element"
    Then I should see "your browser may send the recording"
    When I press "OK, I understand"
    # The browser suggests several texts. The one with a word is the most likely. Students can correct it.
    Then I should see "Is this what you said?"
    And the field "Your message" matches value "can I see the doctor"
    When the browser will hear "error: not-allowed"
    And I click on ".vocabgame-chat-microphone" "css_element"
    Then I should see "Speaking does not work here"
    And ".vocabgame-chat-microphone" "css_element" should not be visible
    And the field "Your message" matches value "can I see the doctor"
    When I press "Send"
    Then I should see "Messages left: 5"
    And I should see "doctor" in the ".vocabgame-chat-used" "css_element"
    And I should not see "Who do you want to see?"
    When I press "Finish and see the results"
    Then I should see "A good question!"
    And I should see "Who do you want to see?"
    And I should see "Goodbye!"

  @javascript
  Scenario: A student has a conversation in the Moodle app, which gives the game no session
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the AI will reply:
      """
      {"situation": "You are ill.", "character": "Nurse", "message": "Hello! How can I help you?"}
      {"message": "Where did you fall?", "used": []}
      {"message": "Goodbye!", "words": [{"word": "river", "form": "river", "verdict": "nearly", "comment": "Say: into the river."}]}
      """
    When I open the "chat" game of "vocab1" in the Moodle app as "student1"
    And I press "Start typing"
    Then I should see "How can I help you?"
    And the whole game should be shown in the Moodle app
    When I set the field "Your message" to "I fell river."
    And I press "Send"
    Then I should see "Where did you fall?"
    When I press "Finish and see the results"
    Then I should see "Say: into the river."
    And the whole game should be shown in the Moodle app
    When I click on "Start another conversation" "link"
    Then I should see "Your teachers can read them too"

  @javascript
  Scenario: A teacher adds the game, and plays it
    Given I am on the "vocab1" "vocabtool_dictionary > Dictionary" page logged in as "manager1"
    And I press "Approve all drafts"
    And I click on "Yes" "button" in the "Confirmation" "dialogue"
    And I log out
    And the following config values are set as admin:
      | requirepolicy | 0 | tool_aibridge |
    And the AI will reply:
      """
      {"situation": "You are ill.", "character": "Nurse", "message": "Hello! How can I help you?"}
      """
    When I am on the "vocab1" "Activity" page logged in as "teacher1"
    And I click on "Add a game: Produce" "link"
    And I click on "Chat" "link" in the "Add a game: Produce" "dialogue"
    And I set the field "Title" in the "Adding a Chat game" "dialogue" to "At the clinic"
    And I set the field "Chat: words in a conversation" in the "Adding a Chat game" "dialogue" to "1"
    And I set the field "Chat: messages from the student" in the "Adding a Chat game" "dialogue" to "3"
    And I set the field "Chat: situations" in the "Adding a Chat game" "dialogue" to "The student is at a clinic."
    And I set the field "Chat: speaking or typing" in the "Adding a Chat game" "dialogue" to "Typing"
    And I click on "Save changes" "button" in the "Adding a Chat game" "dialogue"
    Then I should see "At the clinic"
    When I click on "Actions" "button" in the "[data-title='At the clinic']" "css_element"
    And I click on "Preview" "link" in the "[data-title='At the clinic']" "css_element"
    And I press "Start"
    Then I should see "How can I help you?"
    And I should see "Messages left: 3"
