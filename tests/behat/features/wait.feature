Feature: Check that WaitTrait works
  As Behat Steps library developer
  I want to provide tools to wait for elements or time periods
  So that users can synchronize tests with page loading and AJAX events

  Scenario: Assert "When I wait for :seconds second(s)"
    When I go to the homepage
    And I wait for 1 second
    Then I save screenshot
    When I wait for 2 seconds
    Then I save screenshot
    When I wait for 1 second
    Then I save screenshot
    When I wait for 2 seconds

  @javascript
  Scenario: Assert "When I wait for :seconds second(s) for AJAX to finish"
    Given I am logged in as a user with the role "administrator"
    When I visit "admin/structure/types/manage/page/form-display"
    Then I should not see an "input[name=fields\[title\]\[settings_edit_form\]\[settings\]\[placeholder\]]" element
    When I press "title_settings_edit"
    And I wait for "5" seconds for AJAX to finish
    Then I should see an "input[name=fields\[title\]\[settings_edit_form\]\[settings\]\[placeholder\]]" element

  @test-trait:WaitTrait
  Scenario: Assert that "When I wait for :seconds second(s) for AJAX to finish" fails when AJAX does not complete in time
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/ajax_timeout.html"
      And I wait for "2" seconds for AJAX to finish
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The AJAX calls on the page "http://cli:8888/ajax_timeout.html" did not finish within 2 seconds. Still pending: 1 jQuery request, a Drupal request to the URL "/system/ajax".
      """

  @test-trait:WaitTrait
  Scenario Outline: Assert that a wait step fails when the number of seconds is not an integer of 0 or more
    Given some behat configuration
    And scenario steps:
      """
      <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | step                                                        | message                                                          |
      | When I wait for "a few" seconds                             | The number of seconds must be an integer, but "a few" was given. |
      | When I wait for "-1" seconds                                | The number of seconds must be 0 or greater, but "-1" was given.  |
      | When I wait for "1.5" seconds for AJAX to finish            | The number of seconds must be an integer, but "1.5" was given.   |
      | When I wait for "-1" seconds for the text "Saved" to appear | The number of seconds must be 0 or greater, but "-1" was given.  |

  @test-trait:WaitTrait
  Scenario: Assert that negative assertion for "When I wait for :seconds second(s) for AJAX to finish" can be used only with JS-capable driver
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "admin/structure/types/manage/page/form-display"
      Then I should not see an "input[name=fields\[title\]\[settings_edit_form\]\[settings\]\[placeholder\]]" element
      Then I press "title_settings_edit"
      Then I wait for "5" seconds for AJAX to finish
      Then I should see an "input[name=fields\[title\]\[settings_edit_form\]\[settings\]\[placeholder\]]" element
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      No browser capability "DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface" is available for
      """

  @javascript @phpserver
  Scenario: Assert the wait steps wait for the page to change
    When I visit "http://cli:8888/wait.html"
    Then the element "#results" should not be displayed
    And the element "#spinner" should be displayed
    When I press "Load results"
    And I wait for the element "#results" to appear
    And I wait for the element "#spinner" to disappear
    And I wait for the text "Changes saved" to appear
    Then the element "#results" should be displayed
    When I press "Redirect"
    And I wait for the path to be "/links.html"
    Then the path should be "/links.html"

  @javascript @phpserver
  Scenario: Assert the wait steps take their own number of seconds
    When I visit "http://cli:8888/wait.html"
    And I press "Load results"
    And I wait for 10 seconds for the text "Changes saved" to appear
    And I wait for 1 second for the element "#results" to appear
    And I wait for 1 second for the element "#spinner" to disappear
    And I press "Redirect"
    And I wait for 10 seconds for the path to be "/links.html"
    Then the path should be "/links.html"

  @phpserver
  Scenario: Assert the wait steps check the markup once on a browser driver that cannot run JavaScript
    When I visit "http://cli:8888/wait.html"
    And I wait for the element "#results" to appear
    And I wait for the element "#absent" to disappear
    And I wait for the text "Wait Test Page" to appear
    And I wait for the path to be "/wait.html"
    Then the path should be "/wait.html"

  @test-trait:WaitTrait
  Scenario Outline: Assert that a wait step names what it waited for and how long
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/wait.html"
      And <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                         | message                                                    |
      | I wait for 1 second for the element "#never" to appear       | The element "#never" did not appear within 1 second.       |
      | I wait for 2 seconds for the element "#spinner" to disappear | The element "#spinner" did not disappear within 2 seconds. |
      | I wait for 1 second for the text "Never shown" to appear     | The text "Never shown" did not appear within 1 second.     |
      | I wait for the path to be "/links.html"                      | The path did not become "/links.html" within 5 seconds.    |

  @test-trait:WaitTrait
  Scenario Outline: Assert that a wait step fails after 1 check on a browser driver that cannot run JavaScript
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/wait.html"
      And <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message> The page was checked once, because the browser driver cannot run JavaScript.
      """
    Examples:
      | step                                           | message                                   |
      | I wait for the element "#absent" to appear     | The element "#absent" did not appear.     |
      | I wait for the element "#spinner" to disappear | The element "#spinner" did not disappear. |
      | I wait for the text "Absent" to appear         | The text "Absent" did not appear.         |
      | I wait for the path to be "/links.html"        | The path did not become "/links.html".    |
