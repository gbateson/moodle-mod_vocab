@mod @mod_vocab @vocabtool @vocabtool_wordlist
Feature: Edit the word list of a Vocabulary activity
  In order to choose the words that students learn
  As a teacher
  I need to add words to the word list, and remove them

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
      | vocab1 | doctor |
      | vocab1 | dream  |

  @javascript
  Scenario: A teacher removes words from the list and adds one again
    Given I am on the "vocab1" "vocabtool_wordlist > Word list" page logged in as "teacher1"
    Then I should see "Select all"
    And the "wordlist[wordlistaction]" "select" should be disabled
    When I click on "//label[contains(., 'doctor')]//input[@type='checkbox']" "xpath_element"
    And I set the field "wordlist[wordlistaction]" to "Remove"
    And I press "Go"
    Then I should see "The following words were removed from this word list"
    And "//*[contains(@class, 'wordtext') and contains(., 'doctor')]" "xpath_element" should not exist
    And "//*[contains(@class, 'wordtext') and contains(., 'dream')]" "xpath_element" should exist
    When I set the field "addwordselements[addwords]" to "doctor"
    And I press "Add"
    Then "//*[contains(@class, 'wordtext') and contains(., 'doctor')]" "xpath_element" should exist

  @javascript
  Scenario: A teacher imports a word list
    Given I am on the "vocab1" "vocabtool_wordlist > Word list" page logged in as "teacher1"
    And I expand all fieldsets
    And the field "Audio" matches value "1"
    When I choose the word list file "wordlist.xml" to import
    And I click on "Import" "button" in the "#id_importcontainer" "css_element"
    Then I should see "Words that were already in this word list: 1"
    And I should see "Sample sentences: 1"
    And I should see "but were added as drafts"
    And "//*[contains(@class, 'wordtext') and contains(., 'go on summer vacation')]" "xpath_element" should exist
