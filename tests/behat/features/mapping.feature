Feature: Check that MappingTrait works
  As Behat Steps library developer
  I want to provide tools to replace configured tokens in step arguments
  So that users can name paths and values once and reuse them

  # An unknown key is covered by a unit test rather than a scenario: the
  # BehatCliContext harness uses "{{ }}" for its own template placeholders and
  # strips them from the generated feature file.

  Scenario: Assert that a mapping token resolves in a step argument
    Given I am an anonymous user
    When I visit "{{ User Login }}"
    Then the path should be "/user/login"

  Scenario: Assert that a mapping token resolves without surrounding whitespace
    Given I am an anonymous user
    When I visit "{{User Registration}}"
    Then the path should be "/user/register"

  @phpserver
  Scenario: Assert that a mapping token and a random token resolve in one table
    Given I am an anonymous user
    When I visit "http://cli:8888/form1.html"
    And I fill in the following:
      | username | [?person]        |
      | message  | {{ User Login }} |
    Then the "username" field should contain "[?person]"
    And the "message" field should contain "/user/login"

  Scenario: Assert that a saved value resolves in a step argument, a table and multi-line text
    When I run the command "echo user/login"
    And I save the command output as "path"
    And I visit "/{{ path }}"
    Then the path should be "/user/login"
    Given the response JSON is the following:
      """
      {"path": "{{ path }}", "other": "{{ User Login }}"}
      """
    Then the JSON path "$.path" should have the value "user/login"
    And the JSON path "$.other" should match "/^\{\{ User Login }}$/"

  @phpserver
  Scenario: Assert that a saved value and a mapped value resolve in one table
    When I run the command "echo 42"
    And I save the command output as "order_id"
    And I visit "http://cli:8888/form1.html"
    And I fill in the following:
      | username | {{ User Login }}/{{ order_id }} |
      | message  | {{order_id}}                    |
    Then the "username" field should contain "/user/login/42"
    And the "message" field should contain "42"

  Scenario: Assert that saving under the same name replaces the value
    When I run the command "echo first"
    And I save the command output as "result"
    And I run the command "echo {{ result }} second"
    And I save the command output as "result"
    Then the command output should be "first second"
    And the command output should be "{{ result }}"

  Scenario: Assert that the tokens inside a saved value are not replaced
    Given the response JSON is the following:
      """
      {"raw": "[?title] [relative:+1 day] {{ User Login }} [id:node:Page]"}
      """
    When I save the value of the JSON path "$.raw" as "raw"
    And I run the command "echo '{{ raw }}'"
    Then the command output should contain "?title]"
    And the command output should contain "relative:+1 day]"
    And the command output should contain "User Login }"
    And the command output should contain "id:node:Page]"

  # The scenarios above save a value as "path". A value that outlived its
  # scenario would replace the token here.
  @behat-steps-skip:MappingTrait
  Scenario: Assert that a saved value is cleared between scenarios
    When I run the command "echo '{{ path }}'"
    Then the command output should contain "path }"

  @test-trait:Web\MappingTrait,Web\CommandTrait
  Scenario: Assert that a value cannot be saved under a configured key
    Given a configuration with the step options:
      """
      'mapping' => ['groups' => ['paths' => ['User Login' => '/user/login']]],
      """
    And some behat configuration
    And scenario steps:
      """
      When I run the command "echo hello"
      And I save the command output as "User Login"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The value cannot be saved as "User Login", because the "mapping.groups" option already defines that name. Save it under another name.
      """
