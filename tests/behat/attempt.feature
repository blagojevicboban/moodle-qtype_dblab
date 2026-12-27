@qtype @qtype_dblab
Feature: Attempt a quiz with DBLab questions
  In order to show what I know about databases
  As a student
  I need my answers to be graded by the server

  Background:
    Given the following "users" exist:
      | username |
      | student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name        | course | idnumber | preferredbehaviour |
      | quiz     | SQL quiz    | C1     | quiz1    | deferredfeedback   |
      | quiz     | Theory quiz | C1     | quiz2    | deferredfeedback   |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype | name                | template      |
      | Test questions   | dblab | dblab-select        | select        |
      | Test questions   | dblab | dblab-normalization | normalization |
    And quiz "SQL quiz" contains the following questions:
      | question     | page |
      | dblab-select | 1    |
    And quiz "Theory quiz" contains the following questions:
      | question            | page |
      | dblab-normalization | 1    |

  Scenario: Keys and the normal form of a relation are graded
    Given I am on the "Theory quiz" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I should see "R(A, B, C)"
    When I set the field "Candidate keys, such as {A, B}; {C}" to "A"
    And I set the field "Highest normal form of the relation" to "2NF"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    Then I should see "Mark 1.00 out of 1.00"

  @javascript
  Scenario: A query written in the workspace is graded with SQLite on the server
    Given I am on the "SQL quiz" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I wait until ".dblab-workspace" "css_element" exists
    When I set the field "SQL editor" to "SELECT first_name FROM students WHERE class_id = 1"
    And I press "Run SQL"
    And I should see "Anna"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then I should see "Mark 1.00 out of 1.00"
