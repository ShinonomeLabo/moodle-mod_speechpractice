@mod @mod_speechpractice @javascript
Feature: Prepare practice items
  In order to give learners speech without recording it myself
  As a teacher
  I need to type texts and choose voices

  Background:
    Given the following "users" exist:
      | username |
      | teacher1 |
    And the following "courses" exist:
      | fullname | shortname |
      | English  | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity       | course | name    |
      | speechpractice | C1     | Airport |
    And the speech practice services are simulated

  Scenario: Add, order and delete items
    When I am on the "Airport" "speechpractice activity" page logged in as "teacher1"
    And I follow "Edit items"
    And I follow "Add an item"
    And I set the following fields to these values:
      | Type               | Dictation          |
      | Language and voice | Testvoice (female) |
      | Text               | Good morning       |
    And I press "Save changes"
    And I follow "Add an item"
    And I set the following fields to these values:
      | Type               | Pronunciation      |
      | Language and voice | Testvoice (female) |
      | Text               | A window seat      |
    And I press "Save changes"
    Then "Good morning" "table_row" should appear before "A window seat" "table_row"
    And I click on "Up" "link" in the "A window seat" "table_row"
    And "A window seat" "table_row" should appear before "Good morning" "table_row"
    And I click on "Delete" "link" in the "Good morning" "table_row"
    And I press "Continue"
    And I should not see "Good morning"
    And I should see "A window seat"

  Scenario: An administrator checks the connection
    When I log in as "admin"
    And I navigate to "Plugins > Activity modules > Speech practice" in site administration
    And I follow "Test the connection to both services"
    And I press "Run the test"
    Then I should see "Voices available: 2"
    And I should see "The AI accepted a sound"
