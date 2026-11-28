@local @local_postreactions @javascript
Feature: Switch Reactions on or off
  In order to keep some forums free of Reactions
  As a teacher or administrator
  I need to switch Reactions off for a forum or for the whole site

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | 1        |
      | student1 | Student   | 1        |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name    | course | idnumber |
      | forum    | Forum 1 | C1     | forum1   |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name         | message            |
      | forum1 | teacher1 | Discussion 1 | First post message |
    And the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Discussion 1 | teacher1 | heart    |

  Scenario: A teacher switches Reactions off for a forum and back on
    Given I am on the "Forum 1" "forum activity editing" page logged in as "teacher1"
    And I expand all fieldsets
    When I set the field "Enable reactions" to "0"
    And I press "Save and display"
    And I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    Then "[data-region='local_postreactions-bar']" "css_element" should not exist
    And I am on the "Forum 1" "forum activity editing" page logged in as "teacher1"
    And I expand all fieldsets
    And I set the field "Enable reactions" to "1"
    And I press "Save and display"
    And I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    And I should see "1" in the ".local-postreactions-chip[data-reaction='heart']" "css_element"

  Scenario: Switching Reactions off site-wide hides them everywhere
    Given the following config values are set as admin:
      | enabled | 0 | local_postreactions |
    When I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    Then "[data-region='local_postreactions-bar']" "css_element" should not exist
