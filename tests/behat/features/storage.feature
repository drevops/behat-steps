@storage
Feature: Check that StorageTrait works
  As Behat Steps library developer
  I want to provide steps that set, remove and assert browser storage items
  So that users can start a scenario from the state the browser keeps

  @javascript @phpserver
  Scenario: Assert the local storage steps set, assert and remove an item
    When I visit "http://cli:8888/cookies.html"
    Then the local storage item "theme" should not exist
    Given the local storage item "theme" has the value "dark"
    Then the local storage item "theme" should exist
    And the local storage item "theme" should have the value "dark"
    And the session storage item "theme" should not exist
    Given the local storage item "theme" does not exist
    Then the local storage item "theme" should not exist

  @javascript @phpserver
  Scenario: Assert the session storage steps set, assert and remove an item
    When I visit "http://cli:8888/cookies.html"
    Then the session storage item "draft" should not exist
    Given the session storage item "draft" has the value "Hello"
    Then the session storage item "draft" should exist
    And the session storage item "draft" should have the value "Hello"
    And the local storage item "draft" should not exist
    Given the session storage item "draft" does not exist
    Then the session storage item "draft" should not exist

  @javascript @phpserver
  Scenario: Assert a storage item keeps its value across page loads
    When I visit "http://cli:8888/cookies.html"
    Given the local storage item "it's" has the value "50% \ <b>é</b>"
    And the local storage item "empty" has the value ""
    When I visit "http://cli:8888/elements.html"
    Then the local storage item "it's" should have the value "50% \ <b>é</b>"
    And the local storage item "empty" should have the value ""

  # Setup scenario: the AfterScenario hook removes the items set here, as the
  # following scenario verifies.
  @javascript @phpserver
  Scenario: Set storage items and let the hook remove them
    When I visit "http://cli:8888/cookies.html"
    Given the local storage item "carried" has the value "1"
    And the session storage item "carried" has the value "1"

  @javascript @phpserver
  Scenario: Verify the storage items did not reach this scenario
    When I visit "http://cli:8888/cookies.html"
    Then the local storage item "carried" should not exist
    And the session storage item "carried" should not exist

  # Setup scenario: the scenario ends on another site, so the hook returns to
  # the first one to remove the items.
  @javascript @phpserver
  Scenario: Set storage items and leave the site
    When I visit "http://nginx:8080/user/login"
    Given the local storage item "left" has the value "1"
    And the session storage item "left" has the value "1"
    When I visit "http://cli:8888/cookies.html"
    Then the local storage item "left" should not exist

  @javascript
  Scenario: Verify the storage items of the site left behind did not reach this scenario
    When I visit "http://nginx:8080/user/login"
    Then the local storage item "left" should not exist
    And the session storage item "left" should not exist

  # Setup scenario: the AfterScenario hook is skipped here, so the item
  # persists into the following scenario.
  @javascript @phpserver @behat-steps-skip:StorageTrait
  Scenario: Set a storage item without removing it
    When I visit "http://cli:8888/cookies.html"
    Given the local storage item "kept" has the value "1"

  @javascript @phpserver
  Scenario: Verify the skipped hook left the storage item
    When I visit "http://cli:8888/cookies.html"
    Then the local storage item "kept" should have the value "1"
    Given the local storage item "kept" does not exist
    Then the local storage item "kept" should not exist

  @test-trait:StorageTrait
  Scenario: Assert that a storage step fails on a browser driver that cannot run JavaScript
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      Given the local storage item "theme" has the value "dark"
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      No browser capability "DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface" is available for
      """

  @test-trait:StorageTrait
  Scenario: Assert that a storage step fails before a page is open
    Given some behat configuration
    And scenario steps tagged with "@javascript":
      """
      Given the local storage item "theme" has the value "dark"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The browser has no page of a website open. Visit a page before this step.
      """

  @test-trait:StorageTrait
  Scenario: Assert that negative assertion for "the local storage item :name should exist" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      Then the local storage item "theme" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The local storage item "theme" does not exist, but it should.
      """

  @test-trait:StorageTrait
  Scenario: Assert that negative assertion for "the session storage item :name should not exist" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      Given the session storage item "draft" has the value "Hello"
      Then the session storage item "draft" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The session storage item "draft" exists with the value "Hello", but it should not.
      """

  @test-trait:StorageTrait
  Scenario: Assert that negative assertion for "the local storage item :name should have the value :value" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      Given the local storage item "theme" has the value "light"
      Then the local storage item "theme" should have the value "dark"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The local storage item "theme" has the value "light", but it should have the value "dark".
      """

  @test-trait:StorageTrait
  Scenario: Assert that "the session storage item :name should have the value :value" fails for a missing item
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/cookies.html"
      Then the session storage item "draft" should have the value "Hello"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The session storage item "draft" does not exist, but it should have the value "Hello".
      """
