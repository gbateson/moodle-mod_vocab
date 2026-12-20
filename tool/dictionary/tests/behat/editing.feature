@mod @mod_vocab @vocabtool @vocabtool_dictionary
Feature: Edit and add items in the dictionary entries of the words in a Vocabulary activity
  In order to correct and complete the dictionary entries that AI has made
  As a teacher
  I need to edit the items of a word's entry, and add new ones

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry1    | Teacher1 | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activity" exists:
      | activity | vocab   |
      | course   | C1      |
      | idnumber | vocab1  |
      | name     | Vocab 1 |
    And the following "mod_vocab > words" exist:
      | vocab  | word   |
      | vocab1 | apples |
      | vocab1 | pear   |
    And the following "mod_vocab > dictionary senses" exist:
      | word   | lemma | meaning       | definition                            | gloss | sample                    | form  | translation        |
      | apples | apple | a round fruit | A round fruit with red or green skin. | りんご   | I eat an apple every day. | apple | 私は毎日りんごを食べます。 |

  @javascript
  Scenario: A teacher adds a definition and edits a gloss in a popup
    Given I am logged in as "teacher1"
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page
    When I click on "apples" "link"
    And I click on "Add a definition" "link"
    And I set the following fields to these values:
      | Definition | A fruit that grows on trees. |
      | Level      | A2                           |
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "A fruit that grows on trees." in the ".vocabtool_dictionary_entries" "css_element"
    And I should see "Draft" in the "A fruit that grows on trees." "list_item"
    When I click on "Edit" "link" in the "りんご" "list_item"
    Then the field "Gloss" matches value "りんご"
    When I set the field "Gloss" to "林檎"
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "林檎" in the ".vocabtool_dictionary_entries" "css_element"
    # The only item that still has "りんご" is the translation of the sample.
    And I should see "私は毎日りんごを食べます。" in the "りんご" "list_item"
    When I click on "Add a related word" "link" in the "apples" "list_item"
    And I set the following fields to these values:
      | Relation     | Word family |
      | Related word | apple tree  |
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "Word family" in the "apple tree" "list_item"
    # A sense with the same part of speech and meaning cannot be added again.
    When I click on "Add a sense" "link" in the "apples" "list_item"
    And I set the following fields to these values:
      | Part of speech | noun          |
      | Meaning        | A Round Fruit |
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "This word already has a sense with this part of speech and meaning." in the ".modal-dialog" "css_element"

  Scenario: A teacher adds a sense to a word without JavaScript
    Given I am logged in as "teacher1"
    And I am on the "vocab1" "vocabtool_dictionary > Dictionary" page
    When I click on "pear" "link"
    Then I should see "This word has no dictionary entry yet."
    When I click on "Add a sense" "link"
    And I set the following fields to these values:
      | Part of speech | noun          |
      | Meaning        | a sweet fruit |
      | Level          | A2            |
    And I press "Save changes"
    Then I should see "The dictionary entry has been saved."
    And I should see "a sweet fruit"
    And I should see "Senses: 1" in the "pear" "list_item"
    And I should not see "This word has no dictionary entry yet."
