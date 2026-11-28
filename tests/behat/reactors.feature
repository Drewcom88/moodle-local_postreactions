@local @local_postreactions @javascript
Feature: See who reacted to a forum post
  In order to know who responded to a post
  As a forum participant
  I need each Chip to tell me who reacted and how many did

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Student   | One      |
      | student2 | Student   | Two      |
      | student3 | Student   | Three    |
      | student4 | Student   | Four     |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | student4 | C1     | student        |
    And the following "activities" exist:
      | activity | name    | course | idnumber |
      | forum    | Forum 1 | C1     | forum1   |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name         | message            |
      | forum1 | teacher1 | Discussion 1 | First post message |
    And the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Discussion 1 | student2 | heart    |
      | Discussion 1 | student3 | heart    |
      | Discussion 1 | student1 | heart    |
      | Discussion 1 | student4 | heart    |

  Scenario: Hovering a Chip names the viewer first and summarises the rest
    Given I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I hover ".local-postreactions-chip[data-reaction='heart']" "css_element"
    Then I should see "Heart (4): You, Student Two and 2 others" in the ".local-postreactions-chip[data-reaction='heart'] [role='tooltip']" "css_element"

  Scenario: The tooltip is available from the keyboard and dismissed with Escape
    Given I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I set the focus on the "Add reaction" "button"
    And I press the tab key
    Then the focused element is ".local-postreactions-chip[data-reaction='heart']" "css_element"
    And ".local-postreactions-chip[data-reaction='heart'] [role='tooltip']" "css_element" should be visible
    When I press the escape key
    Then ".local-postreactions-chip[data-reaction='heart'] [role='tooltip']" "css_element" should not be visible

  Scenario: Without permission to see Reactors only the count is shown
    Given the following "permission overrides" exist:
      | capability                       | permission | role    | contextlevel | reference |
      | local/postreactions:viewreactors | Prohibit   | student | Course       | C1        |
    And I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I hover ".local-postreactions-chip[data-reaction='heart']" "css_element"
    Then I should see "Heart (4)" in the ".local-postreactions-chip[data-reaction='heart'] [role='tooltip']" "css_element"
    And I should not see "Student Two" in the ".local-postreactions-chip[data-reaction='heart'] [role='tooltip']" "css_element"
