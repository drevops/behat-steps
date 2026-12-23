@user
Feature: Check that UserTrait works
  As Behat Steps library developer
  I want to provide tools to manage users and their properties
  So that users can test user functionality and permissions

  Background:
    Given the following users exist:
      | name                       | mail                                     | roles         | status |
      | administrator_user         | administrator_user@myexample.com         | administrator | 1      |
      | authenticated_user         | authenticated_user@myexample.com         |               | 1      |
      | authenticated_user_blocked | authenticated_user_blocked@myexample.com |               | 0      |

  Scenario: Assert "Given the following users do not exist:" by name
    Given I am logged in as a user with the role "administrator"
    And user "authenticated_user" should exist
    And user "non_existing" should not exist
    When the following users do not exist:
      | name               |
      | authenticated_user |
      | non_existing       |
    Then user "authenticated_user" should not exist
    And user "non_existing" should not exist

  Scenario: Assert "Given the following users do not exist:" by email
    Given I am logged in as a user with the role "administrator"
    And user "authenticated_user" should exist
    And user "non_existing" should not exist
    When the following users do not exist:
      | mail                             |
      | authenticated_user@myexample.com |
      | non_existing@example.com         |
    Then user "authenticated_user" should not exist
    And user "non_existing" should not exist

  Scenario: Assert "Then the user with the email :mail should exist" works
    Then the user with the email "authenticated_user@myexample.com" should exist
    And the user with the email "AUTHENTICATED_USER@myexample.com" should exist
    And the user with the email "nobody@example.com" should not exist

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user with the email :mail should exist" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Then the user with the email "nobody@example.com" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user with the email "nobody@example.com" is expected to exist, but they do not.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user with the email :mail should not exist" fails for existing user
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name       | mail              | status |
        | alice_user | alice@example.com | 1      |
      Then the user with the email "alice@example.com" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user with the email "alice@example.com" is expected to not exist, but they do.
      """

  Scenario: Assert "When the password for the user :name is :password" works
    Given the password for the user "authenticated_user" is "password123"

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When the password for the user :name is :password" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      When the password for the user "non_existing" is "password123"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When the password for the user :name is :password" fails for an existing user with an empty password
    Given some behat configuration
    And scenario steps:
      """
      When the password for the user "authenticated_user" is ""
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Password must not be empty.
      """

  Scenario: Assert "When the last access time for the user :name is :datetime" works
    Given the last access time for the user "authenticated_user" is "Friday, 22 November 2024 13:46:14"
    And the last access time for the user "authenticated_user" is "1732319174"
    And the last access time for the user "authenticated_user" is "-10 years"
    And the last access time for the user "authenticated_user" is "[relative:-10 years]"

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When the last access time for the user :name is :datetime" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      When the last access time for the user "non_existing" is "Friday, 22 November 2024 13:46:14"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When the last access time for the user :name is :datetime" fails for invalid datetime
    Given some behat configuration
    And scenario steps:
      """
      When the last access time for the user "authenticated_user" is "ten years"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Invalid date format.
      """

  Scenario: Assert "Given the last login time for the user :name is :datetime" works
    Given the last login time for the user "authenticated_user" is "Friday, 22 November 2024 13:46:14"
    Given the last login time for the user "authenticated_user" is "1732319174"
    Given the last login time for the user "authenticated_user" is "-10 years"
    Given the last login time for the user "authenticated_user" is "[relative:-10 years]"

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given the last login time for the user :name is :datetime" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Given the last login time for the user "non_existing" is "Friday, 22 November 2024 13:46:14"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given the last login time for the user :name is :datetime" fails for invalid datetime
    Given some behat configuration
    And scenario steps:
      """
      Given the last login time for the user "authenticated_user" is "ten years"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Invalid date format.
      """

  Scenario: Assert "When I visit the profile page of the user :name" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit the profile page of the user "authenticated_user"
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit the profile page of the user :name" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the profile page of the user "non_existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "When I visit my own profile page" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit my own profile page
    Then the response status code should be 200

  Scenario: Assert "Given I am logged in as a user with the role(s) :roles and I have the following fields:" works as expected
    Given I am logged in as a user with the role "content_editor" and I have the following fields:
      | name | [TEST] fields_user      |
      | mail | fields_user@example.com |
    Then the user "[TEST] fields_user" should have the role "content_editor" assigned
    And the user with the email "fields_user@example.com" should exist
    When I visit my own profile page
    Then the response status code should be 200
    And I should see "[TEST] fields_user"

  Scenario Outline: Assert "Given I am logged in as a user with the role(s) :roles" treats the anonymous role as a logout
    Given I am logged in as a user with the role "<role>"
    When I go to "admin/people"
    Then the response status code should be <response>

    Examples:
      | role           | response |
      | administrator  | 200      |
      | authenticated  | 403      |
      | anonymous      | 403      |
      | anonymous user | 403      |
      | Anonymous      | 403      |

  Scenario Outline: Assert "Given I am logged in as a user with the role(s) :roles" logs out a logged-in user for the anonymous role
    Given I am logged in as a user with the role "administrator"
    And I am logged in as a user with the role "<role>"
    When I go to "user/login"
    Then the path should be "/user/login"
    And the response status code should be 200

    Examples:
      | role           |
      | anonymous      |
      | anonymous user |
      | Anonymous      |

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given I am logged in as a user with the role(s) :roles" fails for the anonymous role beside other roles
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the roles "anonymous, administrator"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The role "anonymous" cannot be assigned to a user.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given the following users exist:" fails for the anonymous role
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name                  | mail                       | roles          |
        | [TEST] anonymous_role | anonymous_role@example.com | anonymous user |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The role "anonymous user" cannot be assigned to a user.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit my own profile page" fails for non-logged in user
    Given some behat configuration
    And scenario steps:
      """
      When I visit my own profile page
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Current user is not logged in.
      """

  Scenario: Assert "When I visit the profile edit page of the user :name" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit the profile edit page of the user "authenticated_user"
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit the profile edit page of the user :name" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the profile edit page of the user "non_existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "When I visit my own profile edit page" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit my own profile edit page
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit my own profile edit page" fails for non-logged in user
    Given some behat configuration
    And scenario steps:
      """
      When I visit my own profile edit page
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Current user is not logged in.
      """

  Scenario: Assert "When I visit the profile delete page of the user :name" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit the profile delete page of the user "authenticated_user"
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit the profile delete page of the user :name" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the profile delete page of the user "non_existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "When I visit my own profile delete page" for existing user
    Given I am logged in as a user with the role "administrator"
    When I visit my own profile delete page
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit my own profile delete page" fails for non-logged in user
    Given some behat configuration
    And scenario steps:
      """
      When I visit my own profile delete page
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Current user is not logged in.
      """

  Scenario: Assert "When I visit the password reset link for the user :name" works
    Given I am logged in as the user "authenticated_user"
    When I visit the password reset link for the user "authenticated_user"
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit the password reset link for the user :name" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the password reset link for the user "non_existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "When I visit my own password reset link" works
    Given I am logged in as the user "authenticated_user"
    When I visit my own password reset link
    Then the response status code should be 200

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I visit my own password reset link" fails for non-logged in user
    Given some behat configuration
    And scenario steps:
      """
      When I visit my own password reset link
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Current user is not logged in.
      """

  Scenario: Assert "When I log in through the one-time login link for the user :name" works
    When I log in through the one-time login link for the user "authenticated_user"
    Then the response status code should be 200
    And the url should match "/user/\d+/edit"
    And I should see "You have used a one-time login link."
    When I visit my own profile page
    Then I should see "authenticated_user"

  Scenario: Assert "When I log in through the one-time login link for the user :name" replaces the logged-in user
    Given I am logged in as the user "administrator_user"
    When I log in through the one-time login link for the user "authenticated_user"
    And I visit my own profile page
    Then I should see "authenticated_user"
    And I should not see "administrator_user"

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I log in through the one-time login link for the user :name" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      When I log in through the one-time login link for the user "non_existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "When I log in through the one-time login link for the user :name" fails for blocked user
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name         | mail                     | status |
        | blocked_user | blocked_user@example.com | 0      |
      When I log in through the one-time login link for the user "blocked_user"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "blocked_user" is not logged in after visiting the URL "
      """

  Scenario: Assert "Then the user :name should have the role(s) :roles assigned" works
    Given the following users exist:
      | name           | roles                         |
      | single_role    | administrator                 |
      | multiple_roles | administrator, content_editor |
    Then the user "single_role" should have the role "administrator" assigned
    And the user "multiple_roles" should have the role "administrator, content_editor" assigned
    And the user "multiple_roles" should have the role "administrator,content_editor" assigned

  # User creation resolves the User capability instead of bootstrapping Drupal,
  # so '@backend:drush' creates the users, assigns their roles and deletes them
  # over Drush.
  @backend:drush
  Scenario: Assert "Given the following users exist:" creates users with their roles over Drush
    Given the following users exist:
      | name       | mail                     | roles          |
      | drush_user | drush_user@myexample.com | content_editor |
    Then the user "drush_user" should have the role "content_editor" assigned

  @backend:drush
  Scenario: Assert "Given the following users exist:" assigns a role named by its label over Drush
    Given the following users exist:
      | name             | mail                           | roles          |
      | drush_label_user | drush_label_user@myexample.com | Content editor |
    Then the user "drush_label_user" should have the role "content_editor" assigned

  @backend:drush
  Scenario: Assert "Given the following users exist:" creates a blocked user over Drush
    Given the following users exist:
      | name               | mail                             | status | roles          |
      | drush_blocked_user | drush_blocked_user@myexample.com | 0      | content_editor |
    Then the user "drush_blocked_user" should be blocked
    And the user "drush_blocked_user" should have the role "content_editor" assigned

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given the following users exist:" fails over Drush for a value Drush cannot set
    Given a configuration listing the backends "drupal, drush, blackbox"
    And some behat configuration
    And scenario steps tagged with "@backend:drush":
      """
      Given the following users exist:
        | name          | mail                        | timezone         |
        | drush_tz_user | drush_tz_user@myexample.com | Australia/Sydney |
      """
    When I run "behat --no-colors"
    Then it should fail with a "DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException" exception:
      """
      The Drush backend cannot set "timezone" on a user: "drush user:create" takes only a name, a password and an email, and "status" only as 0 or 1. Remove the values, or run the scenario on the "drupal" backend.
      """
    And the user with the email "drush_tz_user@myexample.com" should not exist

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should have the role(s) :roles assigned" fails for missing single role
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name           | roles                         |
        | single_role    | administrator                 |
        | multiple_roles | administrator, content_editor |
      Then the user "single_role" should have the role "content_editor" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "single_role" does not have role(s) "content_editor", but has roles "authenticated", "administrator".
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should have the role(s) :roles assigned" fails for missing multiple roles
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name           | roles                         |
        | single_role    | administrator                 |
        | multiple_roles | administrator, content_editor |
      Then the user "single_role" should have the roles "administrator, content_editor" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "single_role" does not have role(s) "administrator", "content_editor", but has roles "authenticated", "administrator".
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should have the role(s) :roles assigned" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "non_existing" should have the role "administrator" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "Then the user :name should not have the role(s) :roles assigned" works
    Given the following users exist:
      | name        | roles         |
      | single_role | administrator |
    Then the user "single_role" should not have the role "content_editor" assigned
    And the user "single_role" should not have the roles "content_editor, content_approver" assigned
    And the user "single_role" should not have the role "content_editor,content_approver" assigned

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should not have the role(s) :roles assigned" fails for having a single role
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name           | roles                         |
        | single_role    | administrator                 |
      Then the user "single_role" should not have the role "administrator" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "single_role" should not have role(s) "administrator", but has "authenticated", "administrator".
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should not have the role(s) :roles assigned" fails for missing multiple roles
    Given some behat configuration
    And scenario steps:
      """
      Given the following users exist:
        | name           | roles                                           |
        | single_role    | administrator, content_editor, content_approver |
      Then the user "single_role" should not have the roles "administrator, content_editor" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "single_role" should not have role(s) "administrator", "content_editor", but has "authenticated", "administrator", "content_editor", "content_approver".
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should not have the role(s) :roles assigned" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "non_existing" should not have the role "administrator" assigned
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "Then the user :name should be blocked"
    Then the user "authenticated_user_blocked" should be blocked

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should be blocked" fails for non-blocked user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "authenticated_user" should be blocked
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "authenticated_user" is expected to be blocked, but they are not.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should be blocked" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "non_existing" should be blocked
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "Then the user :name should not be blocked"
    Then the user "authenticated_user" should not be blocked

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should not be blocked" fails for non-blocked user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "authenticated_user_blocked" should not be blocked
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "authenticated_user_blocked" is expected to not be blocked, but they are.
      """

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Then the user :name should not be blocked" fails for non-existing user
    Given some behat configuration
    And scenario steps:
      """
      Then the user "non_existing" should not be blocked
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The user "non_existing" does not exist.
      """

  Scenario: Assert "Given the role :role has the permission(s) :permissions" works
    Given the role "Content Manager" has the permissions "access content, create article content"
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/people/roles"
    Then I should see "Content Manager"

  Scenario: Assert "Given the role :role has the permission(s) :permissions" replaces existing role
    Given the role "Editor" has the permissions "access content"
    And the role "Editor" has the permissions "access content, create article content"
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/people/roles"
    Then I should see "Editor"

  Scenario: Assert "Given the following roles exist:" works with table
    Given the following roles exist:
      | name             | permissions                              |
      | Content Editor   | access content, create article content   |
      | Content Approver | access content, edit any article content |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/people/roles"
    Then I should see "Content Editor"
    And I should see "Content Approver"

  Scenario: Assert "Given the following roles exist:" works with empty permissions
    Given the following roles exist:
      | name           | permissions |
      | Limited Editor |             |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/people/roles"
    Then I should see "Limited Editor"

  @test-trait:Drupal\UserTrait
  Scenario: Assert "Given the following roles exist:" fails when name column is missing
    Given some behat configuration
    And scenario steps:
      """
      Given the following roles exist:
        | role        | permissions         |
        | Test Role   | access content      |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Missing required column "name"
      """

  Scenario: Create single user with vertical field format
    Given I am logged in as a user with the role "administrator"
    And the following users with fields exist:
      | name   | [TEST] vertical_user |
      | mail   | vertical@example.com |
      | status | 1                    |
    When I go to "/admin/people"
    Then I should see "[TEST] vertical_user"

  Scenario: Create multiple users with vertical field format
    Given I am logged in as a user with the role "administrator"
    And the following users with fields exist:
      | name   | [TEST] vuser1      | [TEST] vuser2      | [TEST] vuser3      |
      | mail   | vuser1@example.com | vuser2@example.com | vuser3@example.com |
      | status | 1                  | 1                  | 1                  |
    When I go to "/admin/people"
    Then I should see "[TEST] vuser1"
    And I should see "[TEST] vuser2"
    And I should see "[TEST] vuser3"

  # The password reset link comes from the user capability, so '@backend:drush'
  # builds it with 'user:login'.
  @backend:drush
  Scenario: Assert "When I visit the password reset link for the user :name" works over Drush
    Given I am logged in as the user "authenticated_user"
    When I visit the password reset link for the user "authenticated_user"
    Then the response status code should be 200

  @backend:drush
  Scenario: Assert "When I log in through the one-time login link for the user :name" works over Drush
    When I log in through the one-time login link for the user "authenticated_user"
    Then the url should match "/user/\d+/edit"
    And I should see "You have used a one-time login link."

  Scenario: Assert "Then the user :name should have the :operation access to the :content_type content with the title :title" and its negation
    Given the role "Access Editor" has the permissions "access content, edit own article content, use editorial transition create_new_draft"
    And the following users exist:
      | name          | roles         |
      | access_editor | Access Editor |
    And the following "article" content exists:
      | title                | moderation_state | author        |
      | [TEST] Access own    | published        | access_editor |
      | [TEST] Access others | published        | admin         |
    Then the user "access_editor" should have the "view" access to the "article" content with the title "[TEST] Access others"
    And the user "access_editor" should have the "update" access to the "article" content with the title "[TEST] Access own"
    And the user "access_editor" should not have the "update" access to the "article" content with the title "[TEST] Access others"
    And the user "access_editor" should not have the "delete" access to the "article" content with the title "[TEST] Access others"

  Scenario: Assert "Then the user :name should have the :operation access to the :entity_type entity with the label :label" and its negation
    Given the following users exist:
      | name          | roles          |
      | access_editor | content_editor |
    And the following "tags" terms exist:
      | name               |
      | [TEST] Access term |
    Then the user "access_editor" should have the "update" access to the "taxonomy_term" entity with the label "[TEST] Access term"
    And the user "access_editor" should not have the "delete" access to the "taxonomy_term" entity with the label "[TEST] Access term"

  # Only the in-process backend reads access, so it answers although the
  # scenario lists Drush first.
  @backend:drush
  Scenario: Assert the access and permission steps in a scenario that prefers Drush
    Given the following users exist:
      | name          | mail                      | roles          |
      | access_editor | access_editor@example.com | content_editor |
    Then the user "access_editor" should have the "update" access to the "user" entity with the label "access_editor"
    And the role "content_editor" should have the permission "create article content"

  @test-trait:Drupal\UserTrait,Drupal\ContentTrait
  Scenario Outline: Assert that an access step fails naming the user, the operation and the entity
    Given some behat configuration
    And scenario steps:
      """
      Given the role "Access Editor" has the permissions "access content, edit own article content, use editorial transition create_new_draft"
      And the following users exist:
        | name          | roles         |
        | access_editor | Access Editor |
      And the following "article" content exists:
        | title                | moderation_state | author        |
        | [TEST] Access own    | published        | access_editor |
        | [TEST] Access others | published        | admin         |
      Then the user "access_editor" <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The user "access_editor" <message>
      """
    Examples:
      | step                                                                                                           | message                                                                                                                        |
      | should have the "update" access to the "article" content with the title "[TEST] Access others"                 | does not have the "update" access to the "article" content with the title "[TEST] Access others", but they should.             |
      | should not have the "update" access to the "article" content with the title "[TEST] Access own"                | has the "update" access to the "article" content with the title "[TEST] Access own", but they should not.                      |
      | should have the "update" access to the "node" entity with the label "[TEST] Access others"                     | does not have the "update" access to the "node" entity with the label "[TEST] Access others", but they should.                 |
      | should not have the "update" access to the "node" entity with the label "[TEST] Access own"                    | has the "update" access to the "node" entity with the label "[TEST] Access own", but they should not.                          |

  @test-trait:Drupal\UserTrait
  Scenario Outline: Assert that an access or a permission step fails on a name that does not exist
    Given some behat configuration
    And scenario steps:
      """
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | step                                                                                                             | message                                                                         |
      | the user "authenticated_user" should not have the "edit" access to the "article" content with the title "Any"    | The operation must be 1 of "view", "update", "delete", but "edit" was given.    |
      | the user "non_existing" should have the "view" access to the "article" content with the title "Any"              | The user "non_existing" does not exist.                                         |
      | the user "authenticated_user" should not have the "view" access to the "article" content with the title "Absent" | The "article" "node" entity with the label "Absent" does not exist.             |
      | the user "authenticated_user" should not have the "view" access to the "node" entity with the label "Absent"     | The "node" entity with the label "Absent" does not exist.                       |
      | the role "non_existing" should not have the permission "access content"                                          | No role "non_existing" exists.                                                  |
      | the role "content_editor" should not have the permission "fly to the moon"                                       | The permission "fly to the moon" does not exist.                                |

  Scenario: Assert "Then the role :role should have the permission :permission" and "Then the role :role should not have the permission :permission"
    Given the role "Access Manager" has the permissions "access content, create article content"
    Then the role "Access Manager" should have the permission "create article content"
    And the role "Access Manager" should not have the permission "administer users"
    And the role "content_editor" should have the permission "create page content"
    And the role "administrator" should have the permission "administer users"
    And the role "anonymous" should not have the permission "administer users"

  @test-trait:Drupal\UserTrait
  Scenario Outline: Assert that a permission step fails naming the role and the permission
    Given some behat configuration
    And scenario steps:
      """
      Then the role "content_editor" <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The role "content_editor" <message>
      """
    Examples:
      | step                                                     | message                                                               |
      | should have the permission "administer users"            | does not have the permission "administer users", but it should.       |
      | should not have the permission "create article content"  | has the permission "create article content", but it should not.       |
