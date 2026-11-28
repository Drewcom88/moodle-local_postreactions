@local @local_postreactions @javascript
Feature: Reacting to forum posts is accessible
  In order to react to forum posts without a mouse
  As a keyboard or screen reader user
  I need the Reaction bar to be operable by keyboard and to expose its state

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | 1        |
      | student1 | Student   | 1        |
      | student2 | Student   | 2        |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activities" exist:
      | activity | name    | course | idnumber |
      | forum    | Forum 1 | C1     | forum1   |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name         | message            |
      | forum1 | teacher1 | Discussion 1 | First post message |

  @accessibility
  Scenario: A keyboard user opens the Picker, moves through it and reacts
    Given I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I set the focus on the "Add reaction" "button"
    And I press the enter key
    Then the focused element is "Thumbs up" "button"
    And the "[data-region='local_postreactions-bar']" "css_element" should meet accessibility standards
    When I press the right key
    And I press the right key
    Then the focused element is "Heart" "button"
    When I press the end key
    Then the focused element is "Thumbs down" "button"
    When I press the right key
    Then the focused element is "Thumbs up" "button"
    When I press the left key
    And I press the left key
    And I press the left key
    And I press the left key
    And I press the left key
    And I press the left key
    Then the focused element is "Heart" "button"
    When I press the enter key
    Then I should see "1" in the ".local-postreactions-chip[data-reaction='heart']" "css_element"
    And "[data-region='local_postreactions-picker']" "css_element" should not be visible
    And the focused element is "Add reaction" "button"
    And ".local-postreactions-chip[data-reaction='heart'][aria-pressed='true']" "css_element" should exist
    And the "[data-region='local_postreactions-bar']" "css_element" should meet accessibility standards

  Scenario: Escape closes the Picker and returns focus to the add button
    Given I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I set the focus on the "Add reaction" "button"
    And I press the enter key
    And I press the escape key
    Then "[data-region='local_postreactions-picker']" "css_element" should not be visible
    And the focused element is "Add reaction" "button"

  Scenario: Only the viewer's own Reactions are marked as theirs
    Given the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Discussion 1 | student1 | heart    |
      | Discussion 1 | student2 | smile    |
    When I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    Then ".local-postreactions-chip-reacted[data-reaction='heart'][aria-pressed='true']" "css_element" should exist
    And ".local-postreactions-chip[data-reaction='smile'][aria-pressed='false']" "css_element" should exist
    And ".local-postreactions-chip-reacted[data-reaction='smile']" "css_element" should not exist
