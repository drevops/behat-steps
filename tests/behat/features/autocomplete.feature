Feature: Check that AutocompleteTrait works
  As Behat Steps library developer
  I want to provide tools to type in autocomplete fields and pick from their suggestions
  So that users can test the suggestions an editor sees

  @javascript @phpserver
  Scenario: Assert that suggestions of a list named by "aria-controls" can be seen and selected
    When I visit "http://cli:8888/autocomplete.html"
    And I type "mel" in the autocomplete field "City"
    Then I should see the suggestion "Melbourne" in the autocomplete field "City"
    And I should see the suggestion "Melbourne East" in the autocomplete field "City"
    When I select the suggestion "Melbourne" in the autocomplete field "City"
    Then the "City" field should contain "Melbourne"

  @javascript @phpserver
  Scenario: Assert that suggestions of a list named by "aria-owns" can be seen and selected
    When I visit "http://cli:8888/autocomplete.html"
    And I type "syd" in the autocomplete field "City"
    And I type "aus" in the autocomplete field "country"
    And I select the suggestion "Austria" in the autocomplete field "country"
    Then the "Country" field should contain "Austria"

  @javascript @behat-steps-entity-cleanup:node
  Scenario: Assert that suggestions of a Drupal autocomplete field can be seen and selected
    Given the following "tags" terms exist:
      | name                  |
      | [TEST] Launch         |
      | [TEST] Launch archive |
    And I am logged in as a user with the role "administrator"
    When I visit "/node/add/article"
    And I fill in "Title" with "[TEST] Autocomplete"
    And I type "[TEST] Lau" in the autocomplete field "Tags"
    Then I should see the suggestion "[TEST] Launch" in the autocomplete field "Tags"
    And I should see the suggestion "[TEST] Launch archive" in the autocomplete field "Tags"
    When I select the suggestion "[TEST] Launch archive" in the autocomplete field "Tags"
    And I press "Save"
    Then I should see the link "[TEST] Launch archive"

  @test-trait:AutocompleteTrait
  Scenario Outline: Assert that a missing autocomplete field or suggestion fails with an error
    Given a configuration with the step options:
      """
      'autocomplete' => ['timeout' => 1],
      """
    And some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/autocomplete.html"
      And I type "mel" in the autocomplete field "City"
      <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                                      | message                                                                                     |
      | When I type "mel" in the autocomplete field "Suburb"                      | Autocomplete field with id\|name\|label\|placeholder "Suburb" not found.                    |
      | When I select the suggestion "Sydney" in the autocomplete field "City"    | The suggestion "Sydney" did not appear in the autocomplete field "City" within 1 second.    |
      | Then I should see the suggestion "Melb" in the autocomplete field "City"  | The suggestion "Melb" did not appear in the autocomplete field "City" within 1 second.      |
      | Then I should see the suggestion "Melbourne" in the autocomplete field "Plain" | The suggestion "Melbourne" did not appear in the autocomplete field "Plain" within 1 second. |

  @test-trait:AutocompleteTrait
  Scenario: Assert that typing in an autocomplete field fails without a JavaScript browser driver
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/autocomplete.html"
      And I type "mel" in the autocomplete field "City"
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      No browser capability
      """
