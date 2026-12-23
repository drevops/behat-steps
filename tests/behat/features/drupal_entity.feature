Feature: Check that EntityTrait works
  As Behat Steps library developer
  I want to provide steps that create and reference entities of any type
  So that users can cover entity types without a dedicated trait

  Scenario: Assert "Given the following :entity_type entities exist:" works as expected
    Given the following "block_content" entities exist:
      | info                | type  |
      | [TEST] Basic block  | basic |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/content/block"
    Then I should see "[TEST] Basic block"

  # The paired scenarios below rely on Behat running scenarios in file order:
  # the first keeps its entity past teardown, the second removes it so later
  # scenarios do not inherit it.

  @behat-steps-entity-cleanup-skip:block_content
  Scenario: The per-type skip tag keeps entities of the named type
    Given the following "block_content" entities exist:
      | info               | type  |
      | [TEST] Kept block  | basic |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/content/block"
    Then I should see "[TEST] Kept block"

  Scenario: An entity kept by the per-type skip tag survives teardown and is removed manually
    Given the following "basic" content blocks do not exist:
      | [TEST] Kept block |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/content/block"
    Then I should not see "[TEST] Kept block"

  Scenario: Assert "When I fill in the entity reference field :field with the :entity_type entity with the label :label" works
    Given the following users exist:
      | name                  | mail                              | status |
      | test_reference_author | test_reference_author@example.com | 1      |
    And I am logged in as a user with the role "administrator"
    When I go to "node/add/article"
    And I fill in "Title" with "[TEST] Article with a referenced author"
    And I fill in the entity reference field "Authored by" with the "user" entity with the label "test_reference_author"
    And I select "Published" from "edit-moderation-state-0-state"
    And I press "Save"
    And I visit the "article" content edit page with the title "[TEST] Article with a referenced author"
    Then the response should contain "test_reference_author ("

  Scenario: Assert "When I fill in the entity reference field :field with the :bundle :entity_type entity with the label :label" uses the newest of several entities sharing the label
    Given the following "tags" terms exist:
      | name             | description                   |
      | [TEST] Jazz term | [TEST] Older jazz description |
      | [TEST] Jazz term | [TEST] Newer jazz description |
    And I am logged in as a user with the role "administrator"
    When I go to "node/add/article"
    And I fill in "Title" with "[TEST] Article with a referenced term"
    And I fill in the entity reference field "Tags" with the "tags" "taxonomy_term" entity with the label "[TEST] Jazz term"
    And I select "Published" from "edit-moderation-state-0-state"
    And I press "Save"
    And I follow "[TEST] Jazz term"
    Then I should see "[TEST] Newer jazz description"
    And I should not see "[TEST] Older jazz description"

  Scenario: Assert "When I fill in the entity reference field :field with the :entity_type entity with the label :label" keeps a label with a comma as 1 entity
    Given the following "tags" terms exist:
      | name              |
      | [TEST] Rock, pop  |
    And I am logged in as a user with the role "administrator"
    When I go to "node/add/article"
    And I fill in "Title" with "[TEST] Article with a comma term"
    And I fill in the entity reference field "Tags" with the "taxonomy_term" entity with the label "[TEST] Rock, pop"
    And I select "Published" from "edit-moderation-state-0-state"
    And I press "Save"
    And I follow "[TEST] Rock, pop"
    Then the response status code should be 200
    And the "tags" term with the name "[TEST] Rock" should not exist

  Scenario: An entity ID token in a path resolves to the ID of the user with the name
    Given the following users exist:
      | name            | mail                        | status |
      | test_token_user | test_token_user@example.com | 1      |
    And I am logged in as a user with the role "administrator"
    When I visit "/user/[id:user:test_token_user]/edit"
    Then the path should be "/user/[id:user:test_token_user]/edit"
    And the response should contain "test_token_user@example.com"

  Scenario: An entity ID token with a bundle resolves to the newest term with a bracketed name
    Given the following "tags" terms exist:
      | name              | description                    |
      | [TEST] Token term | [TEST] Older token description |
      | [TEST] Token term | [TEST] Newer token description |
    And I am logged in as a user with the role "administrator"
    When I visit "/taxonomy/term/[id:taxonomy_term.tags:[TEST] Token term]"
    Then I should see "[TEST] Newer token description"
    And I should not see "[TEST] Older token description"

  Scenario: An entity ID token in a table cell resolves before the table is used
    Given the following page content exists:
      | title             |
      | [TEST] Token page |
    And the following "block_content" entities exist:
      | info                                                   | type  |
      | [TEST] Block for page [id:node.page:[TEST] Token page] | basic |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/content/block"
    Then I should see "[TEST] Block for page [id:node.page:[TEST] Token page]"
    And I should not see "[id:node.page:"

  @behat-steps-skip:EntityTrait
  Scenario: The skip tag leaves entity ID tokens as written
    Given the following "block_content" entities exist:
      | info                                      | type  |
      | [TEST] Literal [id:user:test_nonexisting] | basic |
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/content/block"
    Then I should see "[TEST] Literal [id:user:test_nonexisting]"

  @test-trait:Drupal\EntityTrait
  Scenario: Assert an entity ID token fails with a non-existing entity
    Given some behat configuration
    And scenario steps:
      """
      When I visit "/user/[id:user:test_nonexisting]"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The "user" entity with the label "test_nonexisting" does not exist.
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert an entity ID token fails with a non-existing bundle
    Given some behat configuration
    And scenario steps:
      """
      When I visit "/taxonomy/term/[id:taxonomy_term.nonexisting:[TEST] Token term]"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The entity type "taxonomy_term" has no bundle "nonexisting".
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative assertion for "When I fill in the entity reference field :field with the :entity_type entity with the label :label" fails with a non-existing entity
    Given some behat configuration
    And scenario steps:
      """
      When I fill in the entity reference field "Tags" with the "taxonomy_term" entity with the label "[TEST] Nonexisting term"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The "taxonomy_term" entity with the label "[TEST] Nonexisting term" does not exist.
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative assertion for "When I fill in the entity reference field :field with the :bundle :entity_type entity with the label :label" fails with a non-existing bundle
    Given some behat configuration
    And scenario steps:
      """
      When I fill in the entity reference field "Tags" with the "nonexisting" "taxonomy_term" entity with the label "[TEST] Jazz term"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The entity type "taxonomy_term" has no bundle "nonexisting".
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative assertion for "When I fill in the entity reference field :field with the :bundle :entity_type entity with the label :label" fails with a non-existing entity in the bundle
    Given some behat configuration
    And scenario steps:
      """
      When I fill in the entity reference field "Tags" with the "tags" "taxonomy_term" entity with the label "[TEST] Nonexisting term"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The "tags" "taxonomy_term" entity with the label "[TEST] Nonexisting term" does not exist.
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative assertion for "When I fill in the entity reference field :field with the :bundle :entity_type entity with the label :label" fails with a non-existing field
    Given some behat configuration
    And scenario steps:
      """
      Given the following "taxonomy_term" entities exist:
        | name             | vid  |
        | [TEST] Jazz term | tags |
      And I am logged in as a user with the role "administrator"
      When I go to "node/add/article"
      And I fill in the entity reference field "Nonexisting field" with the "tags" "taxonomy_term" entity with the label "[TEST] Jazz term"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Form field with id|name|label|value|placeholder "Nonexisting field" not found.
      """

  Scenario: Assert "Then the :entity_type entity with the label :label should have the following fields:" works as expected
    Given the following users exist:
      | name             | mail                         | status | roles         |
      | test_fields_user | test_fields_user@example.com | 1      | administrator |
    And the following "tags" terms exist:
      | name               | description  |
      | [TEST] Fields term | [TEST] Older |
      | [TEST] Fields term | [TEST] Newer |
    Then the "user" entity with the label "test_fields_user" should have the following fields:
      | mail   | test_fields_user@example.com |
      | roles  | administrator                |
      | status | yes                          |
    And the "taxonomy_term" entity with the label "[TEST] Fields term" should have the following fields:
      | vid         | tags         |
      | description | [TEST] Newer |

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative "Then the :entity_type entity with the label :label should have the following fields:" fails with another stored value
    Given some behat configuration
    And scenario steps:
      """
      Given the following "taxonomy_term" entities exist:
        | name               | vid  | description  |
        | [TEST] Fields term | tags | [TEST] Older |
      Then the "taxonomy_term" entity with the label "[TEST] Fields term" should have the following fields:
        | description | [TEST] Newer |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "description" of the "taxonomy_term" entity with the label "[TEST] Fields term" should have the value "[TEST] Newer", but it has the value "[TEST] Older".
      """

  @test-trait:Drupal\EntityTrait
  Scenario: Assert negative "Then the :entity_type entity with the label :label should have the following fields:" fails with a non-existing entity
    Given some behat configuration
    And scenario steps:
      """
      Then the "taxonomy_term" entity with the label "[TEST] Nonexisting term" should have the following fields:
        | description | [TEST] Newer |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The "taxonomy_term" entity with the label "[TEST] Nonexisting term" does not exist.
      """
