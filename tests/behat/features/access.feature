Feature: Check that AccessTrait works
  As Behat Steps library developer
  I want to provide tools to check which pages the visitor has access to
  So that users can test the permissions of each role in 1 short scenario

  Scenario: Assert "Then I should have access to the following pages:" and "Then I should not have access to the following pages:" as an anonymous visitor
    When I visit "/user/password"
    Then I should have access to the following pages:
      | /user/login |
    And I should not have access to the following pages:
      | /admin/people     |
      | /node/add/article |
    And the path should be "/user/password"

  Scenario: Assert "Then I should have access to the following pages:" and "Then I should not have access to the following pages:" as a user logged in
    Given I am logged in as a user with the permissions "access content, create article content"
    Then I should have access to the following pages:
      | /node/add/article |
    And I should not have access to the following pages:
      | /admin/people |
      | /admin/config |

  @javascript
  Scenario: Assert the page access steps in a JavaScript session
    Given I am logged in as a user with the permissions "access content, create article content"
    When I visit "/node/add/article"
    Then I should have access to the following pages:
      | /node/add/article |
    And I should not have access to the following pages:
      | /admin/people |
    And the path should be "/node/add/article"

  @test-trait:AccessTrait,Drupal\RedirectTrait
  Scenario: Assert that "Then I should have access to the following pages:" lists every page without access
    Given some behat configuration
    And scenario steps:
      """
      Given the following redirects exist:
        | from          | to          | status_code |
        | /access-moved | /user/login | 301         |
      Then I should have access to the following pages:
        | /admin/people   |
        | /user/login     |
        | /access-missing |
        | /access-moved   |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      3 of 4 pages are not accessible, but they should be:
      """
    And the output should contain:
      """
      The path "/admin/people" responds with the status code 403.
      """
    And the output should contain:
      """
      The path "/access-missing" responds with the status code 404.
      """
    And the output should contain:
      """
      The path "/access-moved" redirects to "http://nginx:8080/user/login" with the status code 301.
      """

  @test-trait:AccessTrait
  Scenario: Assert that "Then I should not have access to the following pages:" lists every page that does not deny access
    Given some behat configuration
    And scenario steps:
      """
      Then I should not have access to the following pages:
        | /user/login     |
        | /admin/people   |
        | /access-missing |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      2 of 3 pages do not deny access with the status code 403, but they should:
      """
    And the output should contain:
      """
      The path "/user/login" responds with the status code 200.
      """
    And the output should contain:
      """
      The path "/access-missing" responds with the status code 404.
      """
