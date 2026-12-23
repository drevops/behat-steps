Feature: Check that automatic entity cleanup works
  As a Behat Steps library developer
  I want entities created during a scenario to be tracked and removed at teardown
  So that a test database stays clean across long suites without manual cleanup

  # Entities created through the library's creation steps are registered in a
  # shared registry and deleted in reverse creation order at scenario teardown.
  # These paired scenarios rely on Behat running scenarios in file order: the
  # first scenario of each pair creates an entity, the second asserts what the
  # teardown of the first scenario did with it.

  Scenario: Registered entities exist during the scenario that creates them
    Given the following redirects exist:
      | from                 | to          |
      | /entity-cleanup-auto | /user/login |
    Then the following redirects should exist:
      | from                 |
      | /entity-cleanup-auto |

  Scenario: Registered entities are deleted at teardown of the creating scenario
    Then the following redirects should not exist:
      | /entity-cleanup-auto |

  @behat-steps-skip:EntityLifecycleTrait
  Scenario: The cleanup skip tag keeps all registered entities
    Given the following redirects exist:
      | from                     | to          |
      | /entity-cleanup-kept-all | /user/login |
    Then the following redirects should exist:
      | from                     |
      | /entity-cleanup-kept-all |

  Scenario: An entity kept by the skip tag survives teardown and is removed manually
    Then the following redirects should exist:
      | from                     |
      | /entity-cleanup-kept-all |
    Given the following redirects do not exist:
      | /entity-cleanup-kept-all |

  @behat-steps-entity-cleanup-skip:redirect
  Scenario: The per-type skip tag keeps entities of the named type
    Given the following redirects exist:
      | from                      | to          |
      | /entity-cleanup-kept-type | /user/login |
    Then the following redirects should exist:
      | from                      |
      | /entity-cleanup-kept-type |

  Scenario: An entity kept by the per-type skip tag survives teardown and is removed manually
    Then the following redirects should exist:
      | from                      |
      | /entity-cleanup-kept-type |
    Given the following redirects do not exist:
      | /entity-cleanup-kept-type |

  Scenario: Entities of several types created in one scenario are all registered
    Given the following "tags" terms exist:
      | name                 |
      | [TEST] Cleanup term  |
    And the following "page" content exists:
      | title                   | status |
      | [TEST] Cleanup page     | 1      |
    Then the "tags" term with the name "[TEST] Cleanup term" should exist

  Scenario: Entities of several types are all deleted at teardown
    Then the "tags" term with the name "[TEST] Cleanup term" should not exist
    And the "page" content with the title "[TEST] Cleanup page" should not exist

  # The steps register none of the entities a submitted form creates.

  @behat-steps-skip:EntityLifecycleTrait
  Scenario: Entities that exist before the scenarios with the cleanup tag
    Given the following "tags" terms exist:
      | name                      |
      | [TEST] Cleanup older term |
    And the following "page" content exists:
      | title                     | status |
      | [TEST] Cleanup older page | 1      |

  @behat-steps-entity-cleanup:node @behat-steps-entity-cleanup:taxonomy_term
  Scenario: Entities created through forms exist during the scenario with the cleanup tags
    Given the following "page" content exists:
      | title                    | status |
      | [TEST] Cleanup step page | 1      |
    And I am logged in as a user with the role "administrator"
    When I go to "node/add/article"
    And I fill in "Title" with "[TEST] Cleanup form article"
    And I press "Save"
    And I go to "admin/structure/taxonomy/manage/tags/add"
    And I fill in "Name" with "[TEST] Cleanup form term"
    And I press "Save"
    Then the "node" entity with the label "[TEST] Cleanup form article" should have the following fields:
      | type | article |
    And the "tags" term with the name "[TEST] Cleanup form term" should exist

  Scenario: The cleanup tags delete the new entities and keep the older ones
    Then the "article" content with the title "[TEST] Cleanup form article" should not exist
    And the "tags" term with the name "[TEST] Cleanup form term" should not exist
    And the "page" content with the title "[TEST] Cleanup step page" should not exist
    And the "node" entity with the label "[TEST] Cleanup older page" should have the following fields:
      | type | page |
    And the "tags" term with the name "[TEST] Cleanup older term" should exist
    Given the following "page" content does not exist:
      | [TEST] Cleanup older page |
    And the following "tags" terms do not exist:
      | [TEST] Cleanup older term |

  @behat-steps-entity-cleanup:user
  Scenario: A user created through a form exists during the scenario with the cleanup tag
    Given I am logged in as a user with the role "administrator"
    When I go to "admin/people/create"
    And I fill in "Email address" with "test_cleanup_form_user@example.com"
    And I fill in "Username" with "test_cleanup_form_user"
    And I fill in "Password" with "test_cleanup_password"
    And I fill in "Confirm password" with "test_cleanup_password"
    And I press "Create new account"
    Then the "user" entity with the label "test_cleanup_form_user" should have the following fields:
      | mail | test_cleanup_form_user@example.com |

  Scenario: The cleanup tag deletes a user created through a form
    Then user "test_cleanup_form_user" should not exist

  @test-trait:Drupal\ContentTrait
  Scenario: The cleanup tag deletes new entities after a failed scenario
    Given some behat configuration
    And scenario steps tagged with "@behat-steps-entity-cleanup:node":
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/article"
      And I fill in "Title" with "[TEST] Cleanup failed article"
      And I press "Save"
      Then the "article" content with the title "[TEST] Cleanup failed article" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The "article" content with the title "[TEST] Cleanup failed article" should not exist, but it does
      """
    And the "article" content with the title "[TEST] Cleanup failed article" should not exist

  @test-trait:Drupal\ContentTrait
  Scenario: The cleanup tag fails for an entity type that does not exist
    Given some behat configuration
    And scenario steps tagged with "@behat-steps-entity-cleanup:nonexistent":
      """
      Given I go to "/"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The tag "@behat-steps-entity-cleanup:nonexistent" cannot be applied: Unknown entity type "nonexistent".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: The cleanup tag fails for an entity type without integer IDs
    Given some behat configuration
    And scenario steps tagged with "@behat-steps-entity-cleanup:node_type":
      """
      Given I go to "/"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The tag "@behat-steps-entity-cleanup:node_type" cannot be applied: The entity type "node_type" has no integer ids.
      """
