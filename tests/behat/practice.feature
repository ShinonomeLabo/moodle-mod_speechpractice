@mod @mod_speechpractice @javascript
Feature: Practise listening, dictation and pronunciation
  In order to practise without waiting for a teacher
  As a learner
  I need to hear model speech, answer and get a result at once

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Taro      | Teacher  |
      | student1 | Hanako    | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | English  | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity       | course | name    |
      | speechpractice | C1     | Airport |
    And the speech practice services are simulated

  Scenario: Record, get a score and record again
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content                         | lang  | voice     |
      | Airport        | pronunciation | I'd like a window seat, please. | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    Then I should not see "● Record"
    And I press "I agree and I am 18 or older"
    And I should see "● Record"
    And the microphone hears a tone
    And I press "● Record"
    And I should see "Recording"
    And I wait "1" seconds
    And I press "■ Stop"
    And I should see "78 points"
    And I should see "Estimated by AI"
    And I should see "▲ 62"
    And I should see "Round your lips."
    And I press "Model: window"
    And I wait "2" seconds
    And I should not see "The speech could not be played"
    And I press "● Record again"
    And I wait "1" seconds
    And I press "■ Stop"
    And I should see "91 points"
    And I should not see "▲ 62"
    And I am on the "C1" "grades > User report > View" page logged in as "student1"
    And I should see "91.00"

  Scenario: Shadowing records while the model speech plays
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content      | lang  | voice     |
      | Airport        | pronunciation | window seat. | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    And I press "I agree and I am 18 or older"
    And the microphone hears a tone
    And I set the field "Record while the model speech plays (use earphones)" to "1"
    And I press "● Record"
    And I should see "Recording"
    And I wait "1" seconds
    And I press "■ Stop"
    Then I should see "78 points"

  Scenario: A blocked microphone is explained and listening still works
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content      | lang  | voice     |
      | Airport        | pronunciation | window seat. | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    And I press "I agree and I am 18 or older"
    And the microphone is blocked
    And I press "● Record"
    Then I should see "The microphone is blocked."
    And I press "Play"
    And I wait "2" seconds
    And I should not see "The speech could not be played"

  Scenario: A learner who does not agree keeps a fair grade
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content      | lang  | voice     |
      | Airport        | pronunciation | window seat. | en_us | Testvoice |
      | Airport        | dictation     | Good morning | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    And I press "I do not agree"
    And I should see "pronunciation items are left out of your grade"
    And I should not see "● Record"
    And I follow "Next"
    And I should not see "Good morning"
    And I set the field "Type what you hear" to "good morning"
    And I press "Check"
    And I should see "100 points"
    And I am on the "Airport" "speechpractice activity" page logged in as "teacher1"
    And I follow "Results"
    Then I should see "No consent" in the "Hanako Student" "table_row"
    And I should see "100" in the "Hanako Student" "table_row"
    And I follow "Hanako Student"
    And I should see "Your answer"

  Scenario: Playing the model while shadowing waits for it does not lock the page
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content      | lang  | voice     |
      | Airport        | pronunciation | window seat. | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    And I press "I agree and I am 18 or older"
    And the microphone hears a tone
    And the model speech never arrives
    And I set the field "Record while the model speech plays (use earphones)" to "1"
    And I press "● Record"
    And the page has requested the model speech
    And I press "Play"
    Then I should see "Recording did not start because the model speech was stopped."
    And the "● Record" "button" should be enabled

  Scenario: A lost connection is explained and the answer can be sent again
    Given the following "mod_speechpractice > items" exist:
      | speechpractice | type          | content      | lang  | voice     |
      | Airport        | dictation     | Good morning | en_us | Testvoice |
      | Airport        | pronunciation | window seat. | en_us | Testvoice |
    When I am on the "Airport" "speechpractice activity" page logged in as "student1"
    And I set the field "Type what you hear" to "good morning"
    And the next "submit_dictation" request loses its connection
    And I press "Check"
    Then I should see "The server could not be reached."
    And I press "Check"
    And I should see "100 points"
    And I follow "Next"
    And I press "I agree and I am 18 or older"
    And the microphone hears a tone
    And the next "assess_attempt" request loses its connection
    And I press "● Record"
    And I wait "1" seconds
    And I press "■ Stop"
    And I should see "The recording could not be scored."
    And I press "Score this recording"
    And I should see "78 points"
