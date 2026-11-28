@local @local_postreactions
Feature: Post reactions plugin installation
  In order to use post reactions
  As an administrator
  I need the plugin to be installed

  Scenario: The plugin appears in the plugins overview
    Given I log in as "admin"
    When I navigate to "Plugins > Plugins overview" in site administration
    Then I should see "local_postreactions"
