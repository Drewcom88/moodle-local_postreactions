@local @local_postreactions @javascript
Feature: React to forum posts
  In order to respond to a forum post without writing a reply
  As a student
  I need to add and remove Reactions on posts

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

  Scenario: A student adds a Reaction from the Picker and removes it from its Chip
    Given I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I click on "Add reaction" "button"
    And I click on "Heart" "button" in the "[data-region='local_postreactions-picker']" "css_element"
    Then I should see "1" in the ".local-postreactions-chip[data-reaction='heart']" "css_element"
    And "[data-region='local_postreactions-picker']" "css_element" should not be visible
    When I click on ".local-postreactions-chip[data-reaction='heart']" "css_element"
    Then ".local-postreactions-chip[data-reaction='heart']" "css_element" should not exist

  Scenario: Reactions from several users are counted and persist on reload
    Given the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Discussion 1 | student2 | thumbsup |
    And I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    And I should see "1" in the ".local-postreactions-chip[data-reaction='thumbsup']" "css_element"
    When I click on ".local-postreactions-chip[data-reaction='thumbsup']" "css_element"
    Then I should see "2" in the ".local-postreactions-chip[data-reaction='thumbsup']" "css_element"
    And I reload the page
    And I should see "2" in the ".local-postreactions-chip[data-reaction='thumbsup']" "css_element"

  Scenario: Counts above nine are shown as 9+
    Given the following "users" exist:
      | username | firstname | lastname |
      | reactor1 | Reactor | 1 |
      | reactor2 | Reactor | 2 |
      | reactor3 | Reactor | 3 |
      | reactor4 | Reactor | 4 |
      | reactor5 | Reactor | 5 |
      | reactor6 | Reactor | 6 |
      | reactor7 | Reactor | 7 |
      | reactor8 | Reactor | 8 |
      | reactor9 | Reactor | 9 |
      | reactor10 | Reactor | 10 |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | reactor1 | C1 | student |
      | reactor2 | C1 | student |
      | reactor3 | C1 | student |
      | reactor4 | C1 | student |
      | reactor5 | C1 | student |
      | reactor6 | C1 | student |
      | reactor7 | C1 | student |
      | reactor8 | C1 | student |
      | reactor9 | C1 | student |
      | reactor10 | C1 | student |
    And the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Discussion 1 | reactor1 | heart |
      | Discussion 1 | reactor2 | heart |
      | Discussion 1 | reactor3 | heart |
      | Discussion 1 | reactor4 | heart |
      | Discussion 1 | reactor5 | heart |
      | Discussion 1 | reactor6 | heart |
      | Discussion 1 | reactor7 | heart |
      | Discussion 1 | reactor8 | heart |
      | Discussion 1 | reactor9 | heart |
      | Discussion 1 | reactor10 | heart |
    When I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    Then I should see "9+" in the ".local-postreactions-chip[data-reaction='heart']" "css_element"

  Scenario: Past the forum's cut-off date Chips are shown but cannot be changed
    Given the following "activities" exist:
      | activity | name         | course | idnumber | cutoffdate     |
      | forum    | Closed forum | C1     | forum2   | ##yesterday##  |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name         | message      |
      | forum2 | teacher1 | Closed topic | Closed post  |
    And the following "local_postreactions > reactions" exist:
      | post         | user     | reaction |
      | Closed topic | student2 | tick     |
    When I am on the "Closed forum" "forum activity" page logged in as "student1"
    And I follow "Closed topic"
    Then "Add reaction" "button" should not exist
    And ".local-postreactions-chip[data-reaction='tick'][aria-disabled='true']" "css_element" should exist
    When I click on ".local-postreactions-chip[data-reaction='tick']" "css_element"
    Then I should see "1" in the ".local-postreactions-chip[data-reaction='tick']" "css_element"
    And ".local-postreactions-chip-reacted" "css_element" should not exist

  Scenario: Students see Chips in an announcements forum but cannot react
    Given the following "activities" exist:
      | activity | name          | course | idnumber | type |
      | forum    | Announcements | C1     | news1    | news |
    And the following "mod_forum > discussions" exist:
      | forum | user     | name      | message      |
      | news1 | teacher1 | Welcome   | Hello class  |
    And the following "local_postreactions > reactions" exist:
      | post    | user     | reaction |
      | Welcome | teacher1 | smile    |
    When I am on the "Announcements" "forum activity" page logged in as "student1"
    And I follow "Welcome"
    Then "Add reaction" "button" should not exist
    And ".local-postreactions-chip[data-reaction='smile'][aria-disabled='true']" "css_element" should exist
