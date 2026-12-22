Feature: Check that TestmodeTrait works
  As Behat Steps library developer
  I want to provide tools to filter content in test mode
  So that users can focus on test-specific content in their tests

  Background:
    Given the following article content exists:
      | title              | changed |
      | Article 1          | now     |
      | Article 2          | now     |
      | Article 3          | now     |
      | Article 4          | now     |
      | Article 5          | now     |
      | [MYTEST] Article 6 | -1 hour |
      | [MYTEST] Article 7 | -1 hour |

  Scenario: Assert visiting test content page without test mode will put the required content on the second page
    Given I am logged in as a user with the role "administrator"
    When I go to "/content_test"
    Then I should see "Article 1"
    And I should see "Article 2"
    And I should see "Article 3"
    And I should see "Article 4"
    And I should see "Article 5"
    And I should not see "[MYTEST] Article 6"
    And I should not see "[MYTEST] Article 7"

  @testmode
  Scenario: Assert visiting test content page with test mode will put the required content on the second page
    Given I am logged in as a user with the role "administrator"
    When I go to "/content_test"
    Then I should not see "Article 1"
    And I should not see "Article 2"
    And I should not see "Article 3"
    And I should not see "Article 4"
    And I should not see "Article 5"
    And I should see "[MYTEST] Article 6"
    And I should see "[MYTEST] Article 7"
    And I save screenshot

  @test-trait:Drupal\TestmodeTrait
  Scenario: Assert that the skip tag switches the TestmodeTrait hooks off
    Given some behat configuration
    And scenario steps tagged with "@testmode @behat-steps-skip:TestmodeTrait":
      """
      When I visit "/"
      """
    When I run "behat --no-colors"
    Then it should pass

  @test-trait:Drupal\TestmodeTrait
  Scenario: Assert that the @testmode tag on the feature applies to every scenario
    Given some behat configuration
    And a file named "features/stub.feature" with:
      """
      @testmode
      Feature: Stub feature

        Scenario: Test content is listed on its own
          Given the following article content exists:
            | title              |
            | Article 1          |
            | [MYTEST] Article 6 |
          And I am logged in as a user with the role "administrator"
          When I go to "/content_test"
          Then I should see "[MYTEST] Article 6"
          And I should not see "Article 1"
      """
    When I run "behat --no-colors"
    Then it should pass with:
      """
      1 scenario (1 passed)
      """

  # The hooks write the mode through the state and cache capabilities, so
  # '@backend:drush' switches test mode on and off over Drush.
  @testmode @backend:drush
  Scenario: Assert visiting test content page with test mode over Drush lists only the test content
    Given I am logged in as a user with the role "administrator"
    When I go to "/content_test"
    Then I should not see "Article 1"
    And I should see "[MYTEST] Article 6"

  # Testmode 3 overrides config in test mode, and the Drupal 12 fixture is the
  # one that installs it. The page cache stores the response, so each of these
  # scenarios passes after the previous one only if the switch clears the page.
  @test-drupal:12
  Scenario: Assert that a cached page shows the stored config before test mode
    When I go to "/mysite_core/test-config-system-site-mail"
    Then the response status code should be 200
    And the response should not contain "testmode@example.com"

  @testmode @test-drupal:12
  Scenario: Assert that a cached page shows the overridden config in test mode
    When I go to "/mysite_core/test-config-system-site-mail"
    Then the response should contain "testmode@example.com"

  @test-drupal:12
  Scenario: Assert that a cached page shows the stored config after test mode
    When I go to "/mysite_core/test-config-system-site-mail"
    Then the response status code should be 200
    And the response should not contain "testmode@example.com"

  @testmode @backend:drush @test-drupal:12
  Scenario: Assert that a cached page shows the overridden config in test mode over Drush
    When I go to "/mysite_core/test-config-system-site-mail"
    Then the response should contain "testmode@example.com"
