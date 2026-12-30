Feature: Check that MappingTrait works
  As Behat Steps library developer
  I want to provide tools to replace configured tokens in step arguments
  So that users can name paths and values once and reuse them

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

  @phpserver
  Scenario: Assert that Mink's "I attach the file :path to :field" takes a saved value
    When I run the command "echo text"
    And I save the command output as "name"
    And I visit "http://cli:8888/upload.php"
    And I attach the file "{{ name }}.txt" to "Document"
    And I press "Upload"
    Then I should see "Submitted document: text.txt"

  @phpserver
  Scenario: Assert that Mink's "I attach the file :path to :field" takes a written path
    When I visit "http://cli:8888/upload.php"
    And I attach the file "subdir/../text.txt" to "Document"
    And I press "Upload"
    Then I should see "Submitted document: text.txt"

  @phpserver
  Scenario: Assert that every form of Mink's "I fill in :field with :value" takes a saved and a written value
    When I run the command "echo ../report"
    And I save the command output as "name"
    And I visit "http://cli:8888/upload.php"
    And I fill in "Title" with "{{ name }} 1"
    Then the "Title" field should contain "../report 1"
    When I fill in "{{ name }} 2" for "Title"
    Then the "Title" field should contain "../report 2"
    When I fill in "Title" with:
      """
      {{ name }} 3
      """
    Then the "Title" field should contain "../report 3"
    When I fill in "Title" with "../written 1"
    Then the "Title" field should contain "../written 1"
    When I fill in "../written 2" for "Title"
    Then the "Title" field should contain "../written 2"
    When I fill in "Title" with:
      """
      ../written 3
      """
    Then the "Title" field should contain "../written 3"

  @phpserver
  Scenario: Assert that Mink's "I fill in the following:" takes a saved and a written value
    When I run the command "echo ../report"
    And I save the command output as "name"
    And I visit "http://cli:8888/upload.php"
    And I fill in the following:
      | Title | {{ name }} |
    Then the "Title" field should contain "../report"
    When I fill in the following:
      | Title | ../written |
    Then the "Title" field should contain "../written"

  @phpserver @javascript
  Scenario: Assert that a saved value that names a file is typed as text
    When I run the command "echo /etc/hosts"
    And I save the command output as "name"
    And I visit "http://cli:8888/upload.php"
    And I fill in "Title" with "{{ name }}"
    Then the "Title" field should contain "/etc/hosts"
    When I fill in the following:
      | Title | {{ name }}.txt |
    Then the "Title" field should contain "/etc/hosts.txt"

  @test-trait:Web\CommandTrait
  Scenario: Assert that Mink's "I attach the file :path to :field" fails for a saved value that leaves the written directory
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I run the command "echo ../text.txt"
      And I save the command output as "nested_path"
      And I go to "http://cli:8888/upload.php"
      And I attach the file "subdir/{{ nested_path }}" to "Document"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment, but the result is "subdir/../text.txt". Write that part in the step.
      """

  @test-trait:Web\CommandTrait
  Scenario Outline: Assert that Mink's "<step>" fails for a saved value in a file input
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I run the command "echo text.txt"
      And I save the command output as "nested_name"
      And I go to "http://cli:8888/upload.php"
      And <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      A saved value cannot fill a file input. Use a step that attaches a file.
      """

    Examples:
      | step                                          |
      | I fill in "Document" with "{{ nested_name }}" |
      | I fill in "{{ nested_name }}" for "Document"  |

  @test-trait:Web\CommandTrait
  Scenario: Assert that Mink's "I fill in :field with:" fails for a saved value in a file input
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I run the command "echo text.txt"
      And I save the command output as "nested_name"
      And I go to "http://cli:8888/upload.php"
      And I fill in "Document" with:
        '''
        {{ nested_name }}
        '''
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      A saved value cannot fill a file input. Use a step that attaches a file.
      """

  @test-trait:Web\CommandTrait
  Scenario: Assert that Mink's "I fill in the following:" fails for a saved value in a file input
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I run the command "echo text.txt"
      And I save the command output as "nested_name"
      And I go to "http://cli:8888/upload.php"
      And I fill in the following:
        | Title    | Report            |
        | Document | {{ nested_name }} |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      A saved value cannot fill a file input. Use a step that attaches a file.
      """
