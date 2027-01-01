@mod @mod_vocab
Feature: Manage the games of a Vocabulary activity on its page
  In order to give students games to practise their vocabulary
  As a teacher
  I need to add, edit, hide, show and delete the games of an activity

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry1    | Teacher1 | teacher1@example.com |
      | student1 | Sam1      | Student1 | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity        | vocab   |
      | course          | C1      |
      | idnumber        | vocab1  |
      | name            | Vocab 1 |
      | stage_recognize | 1       |
      | stage_recall    | 1       |

  Scenario: A teacher manages games without JavaScript
    Given I am logged in as "teacher1"
    And I am on the "vocab1" "Activity" page
    Then I should see "This activity has no games yet."
    And I should see "No games yet" in the ".vocab-stage-recall" "css_element"
    When I click on "Add a game: Recall" "link"
    Then I should see "Choose a game to add"
    And I should see "Crossword"
    # Flashcards cannot be used at the recall stage.
    And I should not see "Flashcards"
    When I click on "Quiz" "link" in the ".vocab-game-chooser" "css_element"
    Then I should see "Adding a Quiz game"
    # The stage whose button was used is already chosen.
    And the field "Stage" matches value "Recall"
    And the field "Title" matches value "Quiz (Recall)"
    When I set the field "Title" to "Food quiz"
    And I press "Save changes"
    Then I should see "The game was saved."
    And I should see "Food quiz" in the ".vocab-stage-recall" "css_element"
    When I click on "Food quiz" "link"
    Then I should see "Editing a Quiz game"
    # A suggested title, even for another stage, is saved as the suggested title for the game's stage.
    When I set the field "Title" to "Quiz (Recognize)"
    And I press "Save changes"
    # The heading shows the stage, so the tile does not.
    Then I should see "Quiz" in the ".vocab-stage-recall" "css_element"
    And "Quiz (Recall)" "link" should not exist
    When I click on "Hide game" "link"
    Then I should see "The game is now hidden from students."
    And I should see "Hidden from students"
    When I click on "Show game" "link"
    Then I should see "The game is now shown to students."
    And I should not see "Hidden from students"
    When I click on "Delete game" "link"
    Then I should see "Delete the game \"Quiz (Recall)\" from this activity?"
    When I press "Continue"
    Then I should see "The game was deleted."
    And I should see "This activity has no games yet."

  @javascript
  Scenario: A teacher manages games in popups
    Given I am logged in as "teacher1"
    And I am on the "vocab1" "Activity" page
    When I click on "Add a game: Recall" "link"
    Then I should not see "Flashcards" in the "Add a game: Recall" "dialogue"
    When I click on "Quiz" "link" in the "Add a game: Recall" "dialogue"
    Then the field "Stage" in the "Adding a Quiz game" "dialogue" matches value "Recall"
    And the field "Title" in the "Adding a Quiz game" "dialogue" matches value "Quiz (Recall)"
    When I click on "Cancel" "button" in the "Adding a Quiz game" "dialogue"
    And I click on "Add a game: Recognize" "link"
    And I click on "Quiz" "link" in the "Add a game: Recognize" "dialogue"
    Then the field "Title" in the "Adding a Quiz game" "dialogue" matches value "Quiz (Recognize)"
    # A suggested title follows the stage, but a title that the teacher typed does not.
    When I set the field "Stage" in the "Adding a Quiz game" "dialogue" to "Recall"
    Then the field "Title" in the "Adding a Quiz game" "dialogue" matches value "Quiz (Recall)"
    When I set the field "Title" in the "Adding a Quiz game" "dialogue" to "Food quiz"
    And I set the field "Stage" in the "Adding a Quiz game" "dialogue" to "Recognize"
    Then the field "Title" in the "Adding a Quiz game" "dialogue" matches value "Food quiz"
    When I click on "Save changes" "button" in the "Adding a Quiz game" "dialogue"
    Then I should see "Food quiz"
    When I click on "Food quiz" "link"
    And I set the field "Title" in the "Editing a Quiz game" "dialogue" to "Animal quiz"
    And I click on "Save changes" "button" in the "Editing a Quiz game" "dialogue"
    Then I should see "Animal quiz"
    And I should not see "Food quiz"
    When I click on "Actions" "button" in the "[data-title='Animal quiz']" "css_element"
    And I click on "Hide game" "link" in the "[data-title='Animal quiz']" "css_element"
    Then I should see "Hidden from students"
    When I click on "Actions" "button" in the "[data-title='Animal quiz']" "css_element"
    And I click on "Delete game" "link" in the "[data-title='Animal quiz']" "css_element"
    Then I should see "Delete the game \"Animal quiz\" from this activity?"
    When I click on "Delete" "button" in the "Delete game" "dialogue"
    Then I should see "This activity has no games yet."

  Scenario: Students see only the games that are shown, at stages that are used
    Given I am logged in as "teacher1"
    And I am on the "vocab1" "Activity" page
    And I click on "Add a game: Recognize" "link"
    And I click on "Quiz" "link" in the ".vocab-game-chooser" "css_element"
    And I set the following fields to these values:
      | Stage | Recognize |
      | Title | Shown quiz |
    And I press "Save changes"
    And I click on "Add a game: Recognize" "link"
    And I click on "Quiz" "link" in the ".vocab-game-chooser" "css_element"
    And I set the following fields to these values:
      | Stage | Recall      |
      | Title | Hidden quiz |
    And I press "Save changes"
    And I click on "Hide game" "link" in the "[data-title='Hidden quiz']" "css_element"
    And I log out
    When I am logged in as "student1"
    And I am on the "vocab1" "Activity" page
    Then I should see "Shown quiz" in the ".vocab-stage-recognize" "css_element"
    # A stage without games is not shown to students.
    And I should not see "Recall" in the ".vocab-games" "css_element"
    And I should not see "Hidden quiz"
    And I should not see "Add a game"

  @javascript @accessibility
  Scenario: A teacher reorders games, and drags a game to the trash
    Given the following "mod_vocab > game instances" exist:
      | vocab  | game | stage     | title       |
      | vocab1 | quiz | recognize | First quiz  |
      | vocab1 | quiz | recall    | Other quiz  |
      | vocab1 | quiz | recognize | Second quiz |
      | vocab1 | quiz | recognize | Third quiz  |
      | vocab1 | quiz | produce   | Unused quiz |
    And I am logged in as "teacher1"
    And I am on the "vocab1" "Activity" page
    And the page should meet accessibility standards
    And I should see "Stage not enabled" in the ".vocab-stage-unused" "css_element"
    And I should see "Unused quiz" in the ".vocab-stage-unused" "css_element"
    And "Second quiz" "text" should appear before "Other quiz" "text"
    When I click on "Move Third quiz" "button"
    And I click on "To the top of the list" "link" in the "Move Third quiz" "dialogue"
    And I reload the page
    Then "Third quiz" "text" should appear before "First quiz" "text"
    And "First quiz" "text" should appear before "Second quiz" "text"
    And "Second quiz" "text" should appear before "Other quiz" "text"
    When I drag "Move First quiz" "button" and I drop it in "[data-region='vocab-game-trash']" "css_element"
    Then I should see "Delete the game \"First quiz\" from this activity?"
    When I click on "Delete" "button" in the "Delete game" "dialogue"
    Then I should see "Third quiz"
    And I should see "Second quiz"
    And I should not see "First quiz"
