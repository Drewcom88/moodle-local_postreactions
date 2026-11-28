@local @local_postreactions @javascript
Feature: Reaction bars appear on every displayed post
  In order to react to any post I can see
  As a forum participant
  I need a Reaction bar on posts added after the page loads and in every display mode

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

  Scenario: An inline reply gets a working Reaction bar straight away
    Given I log in as "student1"
    When I reply "Discussion 1" post from "Forum 1" forum using an inpage reply with:
      | post | Inline reply message |
    Then I should see "Inline reply message"
    And "(//*[@data-region='local_postreactions-bar'])[2]" "xpath_element" should exist
    And "(//*[@data-region='local_postreactions-bar'])[3]" "xpath_element" should not exist
    When I click on "(//*[@data-action='local_postreactions-toggle-picker'])[2]" "xpath_element"
    And I click on "(//*[@data-region='local_postreactions-picker'])[2]//button[@aria-label='Heart']" "xpath_element"
    Then I should see "1" in the "(//*[@data-region='local_postreactions-bar'])[2]//*[@data-reaction='heart' and contains(@class, 'local-postreactions-chip')]" "xpath_element"
    And "(//*[@data-region='local_postreactions-bar'])[1]//*[contains(@class, 'local-postreactions-chip')]" "xpath_element" should not exist

  Scenario Outline: Each display mode shows one Reaction bar per displayed post
    Given the following "mod_forum > posts" exist:
      | user     | parentsubject | subject       | message       |
      | teacher1 | Discussion 1  | Reply subject | Reply message |
    And I am on the "Forum 1" "forum activity" page logged in as "student1"
    And I follow "Discussion 1"
    When I select "<mode>" from the "mode" singleselect
    Then "(//*[@data-region='local_postreactions-bar'])[<bars>]" "xpath_element" should exist
    And "(//*[@data-region='local_postreactions-bar'])[<bars> + 1]" "xpath_element" should not exist

    Examples:
      | mode                                    | bars |
      | Display replies flat, with oldest first | 2    |
      | Display replies flat, with newest first | 2    |
      | Display replies in nested form          | 2    |
      | Display replies in threaded form        | 1    |
