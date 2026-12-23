@config
Feature: Check that ConfigTrait works
  As Behat Steps library developer
  I want to provide tools to set and assert Drupal configuration values
  So that users can assert stored and effective config during tests with automatic revert

  Scenario: Set and assert a stored string config value
    Given the config "behat_steps_test.settings" with the key "endpoint" has the value "https://api.example.com"
    Then the config "behat_steps_test.settings" with the key "endpoint" should have the value "https://api.example.com"

  Scenario: Set and assert a stored nested (dotted) config value
    Given the config "behat_steps_test.settings" with the key "api.endpoint" has the value "https://nested.example.com"
    Then the config "behat_steps_test.settings" with the key "api.endpoint" should have the value "https://nested.example.com"

  Scenario: Set multiple config values of different types from a table
    Given the following config values exist:
      | name                   | key      | value           |
      | behat_steps_test.types | enabled  | true            |
      | behat_steps_test.types | disabled | false           |
      | behat_steps_test.types | count    | 30              |
      | behat_steps_test.types | ratio    | 1.5             |
      | behat_steps_test.types | label    | hello world     |
      | behat_steps_test.types | tags     | ["a","b","c"]   |
      | behat_steps_test.types | map      | {"k":"v"}       |
      | behat_steps_test.types | nested   | {"a":["x","y"]} |
      | behat_steps_test.types | empty    |                 |
      | behat_steps_test.types | broken   | [a,b]           |
    Then the config "behat_steps_test.types" with the key "enabled" should have the value "true"
    And the config "behat_steps_test.types" with the key "disabled" should have the value "false"
    And the config "behat_steps_test.types" with the key "count" should have the value "30"
    And the config "behat_steps_test.types" with the key "ratio" should have the value "1.5"
    And the config "behat_steps_test.types" with the key "label" should have the value "hello world"
    And the config "behat_steps_test.types" with the key "tags" should contain "b"
    And the config "behat_steps_test.types" with the key "map" should contain "v"
    And the config "behat_steps_test.types" with the key "nested" should contain "y"
    And the config "behat_steps_test.types" with the key "nested" should not contain "z"
    And the config "behat_steps_test.types" with the key "empty" should have the value ""
    And the config "behat_steps_test.types" with the key "broken" should have the value "[a,b]"

  Scenario: Assert stored string containment and its negations
    Given the config "behat_steps_test.settings" with the key "endpoint" has the value "https://api.example.com/v2"
    Then the config "behat_steps_test.settings" with the key "endpoint" should contain "example.com"
    And the config "behat_steps_test.settings" with the key "endpoint" should not contain "other.org"
    And the config "behat_steps_test.settings" with the key "endpoint" should not have the value "https://api.example.com"

  Scenario: Assert stored array membership and its negation
    Given the following config values exist:
      | name                 | key   | value                 |
      | behat_steps_test.arr | roles | ["editor","reviewer"] |
    Then the config "behat_steps_test.arr" with the key "roles" should contain "editor"
    And the config "behat_steps_test.arr" with the key "roles" should not contain "admin"

  Scenario: Assert an unset stored config key neither has nor contains a value
    Then the config "behat_steps_test.settings" with the key "missing" should not have the value "anything"
    And the config "behat_steps_test.settings" with the key "missing" should not contain "anything"

  Scenario: Setting a config value to null leaves the key unset
    Given the config "behat_steps_test.settings" with the key "cleared" has the value "null"
    Then the config "behat_steps_test.settings" with the key "cleared" should not have the value "null"

  Scenario: Stored assertion reads the saved value ignoring settings.php overrides
    Then the config "system.site" with the key "name" should have the value "Drush Site-Install"
    And the config "system.site" with the key "name" should contain "Drush"

  Scenario: Effective assertion reads the settings.php-overridden value
    Then the config "system.site" with the key "name" should have the effective value "Overridden Site Name"
    And the config "system.site" with the key "name" should contain the effective value "Overridden"

  Scenario: Stored and effective values differ for an overridden key
    Then the config "system.site" with the key "name" should have the value "Drush Site-Install"
    And the config "system.site" with the key "name" should not have the value "Overridden Site Name"
    And the config "system.site" with the key "name" should have the effective value "Overridden Site Name"
    And the config "system.site" with the key "name" should not have the effective value "Drush Site-Install"
    And the config "system.site" with the key "name" should not contain the effective value "Drush"

  # Setup scenario: store a known value so the next scenario can prove it got
  # reverted automatically. The AfterScenario hook is skipped here so the value
  # persists into the following scenario.
  @behat-steps-skip:ConfigTrait
  Scenario: Seed a config value without auto-revert
    Given the config "behat_steps_test.persistent" with the key "flag" has the value "seeded"
    Then the config "behat_steps_test.persistent" with the key "flag" should have the value "seeded"

  Scenario: Config values are reverted after scenario
    Given the config "behat_steps_test.persistent" with the key "flag" has the value "overridden"
    Then the config "behat_steps_test.persistent" with the key "flag" should have the value "overridden"

  Scenario: Verify previous scenario config change was reverted to the seeded value
    Then the config "behat_steps_test.persistent" with the key "flag" should have the value "seeded"

  Scenario: A newly created config object is set during the scenario
    Given the config "behat_steps_test.ephemeral" with the key "foo" has the value "bar"
    Then the config "behat_steps_test.ephemeral" with the key "foo" should have the value "bar"

  Scenario: Verify the new config object was deleted by the previous revert
    Then the config "behat_steps_test.ephemeral" with the key "foo" should not have the value "bar"

  @apiserver
  Scenario: A config value points the site at a mock API server
    Given the config "my_crm.settings" with the key "base_url" has the value "http://cli:8889"
    And the API will respond with JSON and 201 code:
      """
      {"id": "123"}
      """
    When I visit "/contact-us"
    And I fill in "Email" with "jane@example.com"
    And I press "Send"
    Then I should see "Your message has been sent."
    And the API server should have received a "POST" request to "/contacts" with JSON:
      """
      {"email": "jane@example.com"}
      """

  @apiserver
  Scenario: The site reports an error response from a mock API server
    Given the config "my_crm.settings" with the key "base_url" has the value "http://cli:8889"
    And the API will respond with:
      """
      {"code": 503, "reason": "Service Unavailable"}
      """
    When I visit "/contact-us"
    And I fill in "Email" with "jane@example.com"
    And I press "Send"
    Then I should see "Your message could not be sent."
    And the API server should have 1 received request

  # The steps below resolve the Config capability instead of bootstrapping
  # Drupal. The '@backend:drush' tag promotes the Drush backend, so the same
  # step text runs against a site this process never boots.
  @backend:drush
  Scenario: Set and assert a stored string config value over Drush
    Given the config "behat_steps_test.drush" with the key "endpoint" has the value "https://drush.example.com"
    Then the config "behat_steps_test.drush" with the key "endpoint" should have the value "https://drush.example.com"

  @backend:drush
  Scenario: Set and assert a stored nested config value over Drush
    Given the config "behat_steps_test.drush" with the key "api.endpoint" has the value "https://nested.drush.example.com"
    Then the config "behat_steps_test.drush" with the key "api.endpoint" should have the value "https://nested.drush.example.com"

  @backend:drush
  Scenario: Set and assert typed config values over Drush
    Given the following config values exist:
      | name                         | key      | value           |
      | behat_steps_test.drush_types | enabled  | true            |
      | behat_steps_test.drush_types | count    | 30              |
      | behat_steps_test.drush_types | ratio    | 1.5             |
      | behat_steps_test.drush_types | label    | hello world     |
      | behat_steps_test.drush_types | tags     | ["a","b","c"]   |
      | behat_steps_test.drush_types | nested   | {"a":["x","y"]} |
    Then the config "behat_steps_test.drush_types" with the key "enabled" should have the value "true"
    And the config "behat_steps_test.drush_types" with the key "count" should have the value "30"
    And the config "behat_steps_test.drush_types" with the key "ratio" should have the value "1.5"
    And the config "behat_steps_test.drush_types" with the key "label" should have the value "hello world"
    And the config "behat_steps_test.drush_types" with the key "tags" should contain "b"
    And the config "behat_steps_test.drush_types" with the key "nested" should contain "y"

  @behat-steps-skip:ConfigTrait @backend:drush
  Scenario: Seed a config value over Drush without auto-revert
    Given the config "behat_steps_test.drush_persistent" with the key "flag" has the value "seeded"
    Then the config "behat_steps_test.drush_persistent" with the key "flag" should have the value "seeded"

  @backend:drush
  Scenario: Config values set over Drush are reverted after scenario
    Given the config "behat_steps_test.drush_persistent" with the key "flag" has the value "overridden"
    And the config "behat_steps_test.drush_persistent" with the key "added" has the value "extra"
    Then the config "behat_steps_test.drush_persistent" with the key "flag" should have the value "overridden"

  @backend:drush
  Scenario: Verify the Drush revert restored the seed and dropped the added key
    Then the config "behat_steps_test.drush_persistent" with the key "flag" should have the value "seeded"
    And the config "behat_steps_test.drush_persistent" with the key "added" should not have the value "extra"

  @backend:drush
  Scenario: A config object created over Drush is deleted by the revert
    Given the config "behat_steps_test.drush_ephemeral" with the key "foo" should not have the value "bar"
    And the config "behat_steps_test.drush_ephemeral" with the key "foo" has the value "bar"
    Then the config "behat_steps_test.drush_ephemeral" with the key "foo" should have the value "bar"

  @backend:drush
  Scenario: Verify the Drush revert deleted the new config object
    Then the config "behat_steps_test.drush_ephemeral" with the key "foo" should not have the value "bar"

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should have the value" fails on value mismatch
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com"
      Then the config "behat_steps_test.settings" with the key "endpoint" should have the value "https://b.example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com", but it should have the value "https://b.example.com".
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should have the value" fails when the key is not set
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      Then the config "behat_steps_test.absent" with the key "endpoint" should have the value "https://a.example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.absent" with the key "endpoint" is not set, but it should have the value "https://a.example.com".
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should not have the value" fails when it matches
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com"
      Then the config "behat_steps_test.settings" with the key "endpoint" should not have the value "https://a.example.com"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com", but it should not have the value "https://a.example.com".
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should contain" fails when the value is absent
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com"
      Then the config "behat_steps_test.settings" with the key "endpoint" should contain "zzz"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com", which does not contain "zzz".
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should contain" fails when the key is not set
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      Then the config "behat_steps_test.absent" with the key "endpoint" should contain "example"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.absent" with the key "endpoint" is not set, but its value should contain "example".
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: Negative assertion for "should not contain" fails when the value is present
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com"
      Then the config "behat_steps_test.settings" with the key "endpoint" should not contain "example"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The config "behat_steps_test.settings" with the key "endpoint" has the value "https://a.example.com", which contains "example", but it should not.
      """

  @test-trait:Drupal\ConfigTrait
  Scenario: A config values table missing the value column fails with an exception
    Given some behat configuration
    And scenario steps:
      """
      Given I go to "/"
      And the following config values exist:
        | name                      | key    |
        | behat_steps_test.settings | broken |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The config values table must contain "name", "key" and "value" columns.
      """
