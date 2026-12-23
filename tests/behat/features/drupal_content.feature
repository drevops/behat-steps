Feature: Check that ContentTrait works
  As Behat Steps library developer
  I want to provide tools to manage Drupal content programmatically
  So that users can test content functionality reliably

  Scenario: Assert "@Given the content type :content_type does not exist" works as expected
    Given I am logged in as a user with the role "administrator"
    When I visit "/admin/structure/types/add"
    And I fill in "Name" with "test_content_type"
    And I fill in "Machine-readable name" with "test_content_type"
    And I press "Save"
    And I visit "/admin/structure/types"
    Then I should see "test_content_type"
    When the content type "test_content_type" does not exist
    And I visit "/admin/structure/types"
    Then I should not see "test_content_type"

  Scenario: Assert "@Given the content type :content_type does not exist" works as expected on non-existing content type
    Given the content type "test_content_type" does not exist
    And I am logged in as a user with the role "administrator"
    When I visit "/admin/structure/types"
    Then I should not see "test_content_type"

  Scenario: Assert "@Given the following :content_type content does not exist:" works as expected
    Given the following page content exists:
      | title              |
      | [TEST] Page title1 |
      | [TEST] Page title2 |
    And I am logged in as a user with the role "administrator"
    When I go to "content/test-page-title1"
    Then the response status code should be 200
    When I go to "content/test-page-title2"
    Then the response status code should be 200
    When the following "page" content does not exist:
      | title              |
      | [TEST] Page title1 |
      | [TEST] Page title2 |
    And I go to "content/test-page-title1"
    Then the response status code should be 404
    When I go to "content/test-page-title2"
    Then the response status code should be 404

  Scenario: Assert "When I visit the :content_type content page with the title :title" works as expected
    Given the following page content exists:
      | title             |
      | [TEST] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Page title"
    Then I should see "[TEST] Page title"

  Scenario: Assert "When I visit the :content_type content page with the title :title" visits the most recently created content when titles are duplicated
    Given the following article content exists:
      | title                          | body              |
      | [TEST] Duplicate article title | [TEST] Older body |
      | [TEST] Duplicate article title | [TEST] Newer body |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content page with the title "[TEST] Duplicate article title"
    Then I should see "[TEST] Newer body"
    And I should not see "[TEST] Older body"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content page with the title :title" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "non_existing" content page with the title "[TEST] Page title"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content page with the title :title" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "page" content page with the title "[TEST] Non-existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert "When I visit the :content_type content edit page with the title :title" works as expected
    Given the following page content exists:
      | title             |
      | [TEST] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Page title"
    Then I should see "[TEST] Page title"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content edit page with the title :title" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "non_existing" content edit page with the title "[TEST] Page title"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content edit page with the title :title" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "page" content edit page with the title "[TEST] Non-existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert "When I visit the :content_type content delete page with the title :title" works as expected
    Given the following page content exists:
      | title             |
      | [TEST] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content delete page with the title "[TEST] Page title"
    Then I should see "[TEST] Page title"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content delete page with the title :title" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "non_existing" content delete page with the title "[TEST] Page title"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content delete page with the title :title" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "page" content delete page with the title "[TEST] Non-existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert "When I visit the :content_type content scheduled transitions page with the title :title" works as expected
    Given the following page content exists:
      | title             |
      | [TEST] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content scheduled transitions page with the title "[TEST] Page title"
    Then I should see "[TEST] Page title"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content scheduled transitions page with the title :title" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "non_existing" content scheduled transitions page with the title "[TEST] Page title"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content scheduled transitions page with the title :title" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "page" content scheduled transitions page with the title "[TEST] Non-existing"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert "When the moderation state of the :content_type content with the title :title changes to the state :new_state" works as expected
    Given the following page content exists:
      | title             | moderation_state |
      | [TEST] Page title | draft            |
    And I am an anonymous user
    When I visit the "page" content page with the title "[TEST] Page title"
    Then the response status code should be 403
    When the moderation state of the "page" content with the title "[TEST] Page title" changes to the state "published"
    And I visit the "page" content page with the title "[TEST] Page title"
    Then the response status code should be 200

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the moderation state of the :content_type content with the title :title changes to the state :new_state" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When the moderation state of the "non_existing" content with the title "[TEST] Page title" changes to the state "published"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the moderation state of the :content_type content with the title :title changes to the state :new_state" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When the moderation state of the "page" content with the title "[TEST] Non-existing" changes to the state "published"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the moderation state of the :content_type content with the title :title changes to the state :new_state" works as expected for a node without moderation state enabled
    Given some behat configuration
    And scenario steps:
      """
      Given the following landing_page content exists:
        | title             |
        | [TEST] Page title |
      And I am logged in as a user with the role "administrator"
      When the moderation state of the "landing_page" content with the title "[TEST] Page title" changes to the state "published"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      State "published" is not defined in the workflow for "landing_page" content type.
      """

  Scenario: Assert "When I visit the :content_type content revisions page with the title :title" works as expected
    Given the following article content exists:
      | title                | body        |
      | [TEST] Article title | First draft |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Article title"
    And I fill in "Body" with "Updated content"
    And I press "Save"
    When I visit the "article" content revisions page with the title "[TEST] Article title"
    Then I should see "[TEST] Article title"
    And I should see "Revisions"
    And I should see "Current revision"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When I visit the :content_type content revisions page with the title :title" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit the "article" content edit page with the title "[TEST] No existing title"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "article" content with title "[TEST] No existing title".
      """

  Scenario: Create single node with vertical field format
    Given I am logged in as a user with the role "administrator"
    And the following page content with fields exists:
      | title  | [TEST] Vertical Page    |
      | body   | Vertical format content |
      | status | 1                       |
    When I go to "/admin/content"
    Then I should see "[TEST] Vertical Page"

  Scenario: Create multiple nodes with vertical field format
    Given I am logged in as a user with the role "administrator"
    And the following page content with fields exists:
      | title  | [TEST] V-Page 1    | [TEST] V-Page 2     | [TEST] V-Page 3    |
      | body   | First page content | Second page content | Third page content |
      | status | 1                  | 1                   | 1                  |
    When I go to "/admin/content"
    Then I should see "[TEST] V-Page 1"
    And I should see "[TEST] V-Page 2"
    And I should see "[TEST] V-Page 3"

  Scenario: Assert "Given the :content_type content with the title :title has the following fields:" works as expected
    Given the following page content exists:
      | title                 | field_description      |
      | [TEST] Page to update | [TEST] Old description |
    And the "page" content with the title "[TEST] Page to update" has the following fields:
      | title             | [TEST] Updated page    |
      | field_description | [TEST] New description |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Updated page"
    Then I should see "[TEST] New description"
    And I should not see "[TEST] Old description"
    And the "page" content with the title "[TEST] Page to update" should not exist

  Scenario: Assert "Given the :content_type content with the title :title has the following fields:" clears a field given an empty value
    Given the following page content exists:
      | title                | field_description          |
      | [TEST] Page to clear | [TEST] Cleared description |
    And the "page" content with the title "[TEST] Page to clear" has the following fields:
      | field_description |  |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Page to clear"
    Then I should see "[TEST] Page to clear"
    And I should not see "[TEST] Cleared description"

  Scenario: Assert "Given the :content_type content with the title :title has the following fields:" expands a relative date token
    Given the following article content exists:
      | title                      |
      | [TEST] Article to backdate |
    And the "article" content with the title "[TEST] Article to backdate" has the following fields:
      | created | [relative:-10 years] |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Article to backdate"
    Then the response should contain "2014-07-"

  Scenario: Assert "Given the :content_type content with the title :title has the following fields:" resolves a fixture file
    Given the following article content exists:
      | title                         |
      | [TEST] Article to attach file |
    And the "article" content with the title "[TEST] Article to attach file" has the following fields:
      | field_file | text.txt |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Article to attach file"
    Then the response should contain ".txt"

  Scenario: Assert "Given the :content_type content with the title :title has the following fields:" updates the most recently created content when titles are duplicated
    Given the following page content exists:
      | title                       | field_description        |
      | [TEST] Duplicate page title | [TEST] Older description |
      | [TEST] Duplicate page title | [TEST] Newer description |
    And the "page" content with the title "[TEST] Duplicate page title" has the following fields:
      | field_description | [TEST] Updated description |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Duplicate page title"
    Then I should see "[TEST] Updated description"
    And I should not see "[TEST] Newer description"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Given the :content_type content with the title :title has the following fields:" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given the "non_existing" content with the title "[TEST] Page title" has the following fields:
        | field_description | [TEST] Description |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Given the :content_type content with the title :title has the following fields:" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given the "page" content with the title "[TEST] Non-existing" has the following fields:
        | field_description | [TEST] Description |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Given the :content_type content with the title :title has the following fields:" works as expected for a field the content does not have
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title              |
        | [TEST] Page fields |
      And the "page" content with the title "[TEST] Page fields" has the following fields:
        | field_missing | [TEST] Value |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The field "field_missing" does not exist on entity type "node".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Given the :content_type content with the title :title has the following fields:" works as expected for a table with more than 2 columns
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title              |
        | [TEST] Page fields |
      And the "page" content with the title "[TEST] Page fields" has the following fields:
        | field_description | [TEST] First | [TEST] Second |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The table of fields must have 2 columns, a field name and a value, but it has 3.
      """

  Scenario: Create a node with a column a configured creation alias resolves
    Given the following page content exists:
      | headline                  |
      | [TEST] Page from headline |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Page from headline"
    Then I should see "[TEST] Page from headline"

  Scenario: Create a node with a field a configured handler from the bootstrap directory expands
    Given the following article content exists:
      | title                              | comment |
      | [TEST] Article with hidden comments | hidden  |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Article with hidden comments"
    Then the radio button "edit-comment-0-status-0" should be selected
    And the radio button "edit-comment-0-status-2" should not be selected

  Scenario: Create a node with the "author" column naming its author
    Given the following users exist:
      | name                 | mail                             |
      | content_author_behat | content_author_behat@example.com |
    And the following page content exists:
      | title                | author               |
      | [TEST] Authored page | content_author_behat |
    And I am logged in as a user with the role "administrator"
    When I go to "/admin/content"
    Then I should see the text "content_author_behat" in the row containing "[TEST] Authored page"

  Scenario: Assert "Then the :content_type content with the title :title should not exist" works as expected
    Given I am logged in as a user with the role "administrator"
    Then the "page" content with the title "[TEST] Non-existing page" should not exist

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should not exist" works as expected when content exists
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title              |
        | [TEST] Exists page |
      Then the "page" content with the title "[TEST] Exists page" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The "page" content with the title "[TEST] Exists page" should not exist, but it does (nid:
      """

  Scenario: Assert "When the access grants for the :content_type content with the title :title are rebuilt" works as expected
    Given the following page content exists:
      | title                    |
      | [TEST] Grants page title |
    And I am logged in as a user with the role "administrator"
    When the access grants for the "page" content with the title "[TEST] Grants page title" are rebuilt
    And I visit the "page" content page with the title "[TEST] Grants page title"
    Then I should see "[TEST] Grants page title"

  Scenario: Assert "When the access grants for all content are rebuilt" works as expected
    Given the following page content exists:
      | title                        |
      | [TEST] Grants all page title |
    And I am logged in as a user with the role "administrator"
    When the access grants for all content are rebuilt
    And I visit the "page" content page with the title "[TEST] Grants all page title"
    Then I should see "[TEST] Grants all page title"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the access grants for the :content_type content with the title :title are rebuilt" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When the access grants for the "page" content with the title "[TEST] Non-existing" are rebuilt
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert file field on node resolves bare fixture filename without explicit managed file
    Given the following article content exists:
      | title                | field_file |
      | [TEST] Fixture file  | text.txt   |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Fixture file"
    Then I should see "[TEST] Fixture file"
    And the response should contain ".txt"

  Scenario: Assert image field on node resolves bare fixture filename without explicit managed file
    Given the following article content exists:
      | title                 | field_image |
      | [TEST] Fixture image  | image.png   |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Fixture image"
    Then I should see "[TEST] Fixture image"

  Scenario: Assert file field on node resolves compound fixture filename without explicit managed file
    Given the following article content exists:
      | title                         | field_file                                       |
      | [TEST] Compound fixture file  | target_id:"text.txt", description:"My document"  |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Compound fixture file"
    Then I should see "[TEST] Compound fixture file"
    And the response should contain ".txt"

  Scenario: Assert image field on node resolves compound fixture filename without explicit managed file
    Given the following article content exists:
      | title                          | field_image                              |
      | [TEST] Compound fixture image  | target_id:"image.png", alt:"My image"    |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Compound fixture image"
    Then I should see "[TEST] Compound fixture image"

  Scenario: Assert file field on node resolves fixture path in a subdirectory
    Given the following article content exists:
      | title                          | field_file          |
      | [TEST] Subdirectory file       | subdir/document.pdf |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Subdirectory file"
    Then I should see "[TEST] Subdirectory file"
    And the response should contain ".pdf"

  Scenario: Assert file field on node resolves compound fixture path in a subdirectory
    Given the following article content exists:
      | title                            | field_file                                              |
      | [TEST] Compound subdirectory file | target_id:"subdir/document.pdf", description:"My doc"  |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Compound subdirectory file"
    Then I should see "[TEST] Compound subdirectory file"
    And the response should contain ".pdf"

  Scenario: Assert color field on node stores a hex value with no opacity
    Given the following page content exists:
      | title               | field_color |
      | [TEST] Single color | #502001     |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Single color"
    Then I should see "#502001 1"

  Scenario: Assert color field on node stores a list of hex values as separate deltas
    Given the following page content exists:
      | title             | field_color      |
      | [TEST] Two colors | #502001, #ffffff |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Two colors"
    Then I should see "#502001 1"
    And I should see "#ffffff 1"

  Scenario: Assert color field on node stores compound color and opacity records
    Given the following page content exists:
      | title                     | field_color                                       |
      | [TEST] Translucent colors | color:"#502001", opacity:"0.5"; color:"#ffffff"   |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Translucent colors"
    Then I should see "#502001 0.5"
    And I should see "#ffffff 1"

  Scenario: Assert color field on node stores color and opacity columns and skips a row with both empty
    Given the following page content exists:
      | title                      | field_color:color | field_color:opacity |
      | [TEST] Column color        | #502001           | 0.25                |
      | [TEST] Column color opaque | #ffffff           |                     |
      | [TEST] Column color empty  |                   |                     |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content page with the title "[TEST] Column color"
    Then I should see "#502001 0.25"
    When I visit the "page" content page with the title "[TEST] Column color opaque"
    Then I should see "#ffffff 1"
    When I visit the "page" content page with the title "[TEST] Column color empty"
    Then I should see "[TEST] Column color empty"
    And the response should not contain "field--name-field-color"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative color field on node with an opacity and no color fails
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title               | field_color:color | field_color:opacity |
        | [TEST] Opacity only |                   | 0.5                 |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The color field record sets the opacity "0.5" but no color.
      """

  Scenario: Assert "When the path alias of the :content_type content with the title :title is set to :alias" works as expected
    Given the following page content exists:
      | title                   |
      | [TEST] Alias page title |
    And I am logged in as a user with the role "administrator"
    When the path alias of the "page" content with the title "[TEST] Alias page title" is set to "/test-custom-alias"
    And I go to "test-custom-alias"
    Then the response status code should be 200
    And I should see "[TEST] Alias page title"

  Scenario: Assert "When the path alias of the :content_type content with the title :title is set to :alias" works as expected for an alias without a leading slash
    Given the following page content exists:
      | title                            |
      | [TEST] Alias no slash page title |
    And I am logged in as a user with the role "administrator"
    When the path alias of the "page" content with the title "[TEST] Alias no slash page title" is set to "test-no-slash-alias"
    And I go to "test-no-slash-alias"
    Then the response status code should be 200
    And I should see "[TEST] Alias no slash page title"

  Scenario: Assert "When the path alias of the :content_type content with the title :title is set to :alias" replaces an existing alias instead of adding a second one
    Given the following page content exists:
      | title                            |
      | [TEST] Alias replaced page title |
    And I am logged in as a user with the role "administrator"
    When the path alias of the "page" content with the title "[TEST] Alias replaced page title" is set to "/test-alias-first"
    And I go to "test-alias-first"
    Then the response status code should be 200
    When the path alias of the "page" content with the title "[TEST] Alias replaced page title" is set to "/test-alias-second"
    And I go to "test-alias-second"
    Then the response status code should be 200
    And the path should be "/test-alias-second"
    When I go to "test-alias-first"
    Then the path should be "/test-alias-second"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the path alias of the :content_type content with the title :title is set to :alias" works as expected for non-existing content type
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When the path alias of the "non_existing" content with the title "[TEST] Page title" is set to "/test-alias"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The content type "non_existing" does not exist.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the path alias of the :content_type content with the title :title is set to :alias" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When the path alias of the "page" content with the title "[TEST] Non-existing" is set to "/test-alias"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "When the path alias of the :content_type content with the title :title is set to :alias" works as expected for an empty alias
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title                         |
        | [TEST] Empty alias page title |
      When the path alias of the "page" content with the title "[TEST] Empty alias page title" is set to ""
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Path alias for "page" content with the title "[TEST] Empty alias page title" cannot be empty.
      """

  Scenario: Assert "Then the :content_type content with the title :title should be published" works as expected
    Given the following page content exists:
      | title                       | moderation_state |
      | [TEST] Published page title | published        |
    Then the "page" content with the title "[TEST] Published page title" should be published

  Scenario: Assert "Then the :content_type content with the title :title should not be published" works as expected
    Given the following page content exists:
      | title                         | moderation_state |
      | [TEST] Unpublished page title | draft            |
    Then the "page" content with the title "[TEST] Unpublished page title" should not be published

  Scenario: Assert publish state assertions resolve the most recently created content when titles are duplicated
    Given the following page content exists:
      | title                       | moderation_state |
      | [TEST] Duplicate page title | published        |
      | [TEST] Duplicate page title | draft            |
    Then the "page" content with the title "[TEST] Duplicate page title" should not be published

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should be published" works as expected when content is not published
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title                         | moderation_state |
        | [TEST] Unpublished page title | draft            |
      Then the "page" content with the title "[TEST] Unpublished page title" should be published
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The "page" content with the title "[TEST] Unpublished page title" should be published, but it is not (nid:
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should not be published" works as expected when content is published
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title                       | moderation_state |
        | [TEST] Published page title | published        |
      Then the "page" content with the title "[TEST] Published page title" should not be published
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The "page" content with the title "[TEST] Published page title" should not be published, but it is (nid:
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should be published" works as expected for non-existing content
    Given some behat configuration
    And scenario steps:
      """
      Then the "page" content with the title "[TEST] Non-existing" should be published
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      Unable to find "page" content with title "[TEST] Non-existing".
      """

  Scenario: Assert "Then the :content_type content with the title :title should have the following fields:" works as expected
    Given the following "tags" terms exist:
      | name        |
      | [TEST] News |
      | [TEST] Tech |
    And the following article content exists:
      | title                  | body          | field_tags               | status |
      | [TEST] Fields article  | [TEST] Older  | [TEST] News              | 1      |
      | [TEST] Fields article  | [TEST] Newer  | [TEST] News, [TEST] Tech | 0      |
    And the following page content exists:
      | title              | field_test_tags | field_datetime   | field_date_only | field_daterange                                             | field_color                                     |
      | [TEST] Fields page | first, second   | 2024-07-15 10:30 | 2024-07-15      | value:"2024-07-15 10:00", end_value:"2024-07-16 11:00"      | color:"#502001", opacity:"0.5"; color:"#ffffff" |
    Then the "article" content with the title "[TEST] Fields article" should have the following fields:
      | title      | [TEST] Fields article    |
      | body       | [TEST] Newer             |
      | field_tags | [TEST] News, [TEST] Tech |
      | field_file |                          |
      | status     | 0                        |
    And the "page" content with the title "[TEST] Fields page" should have the following fields:
      | field_test_tags   | first, second                                          |
      | field_datetime    | 2024-07-15 10:30                                       |
      | field_date_only   | 2024-07-15                                             |
      | field_daterange   | value:"2024-07-15 10:00", end_value:"2024-07-16 11:00" |
      | field_color       | color:"#502001", opacity:"0.50"; color:"#FFFFFF"       |
      | field_description |                                                        |

  Scenario: Assert "Then the :content_type content with the title :title should have the following fields:" reads the values a form saved
    Given the following article content exists:
      | title                | body         |
      | [TEST] Saved article | [TEST] Older |
    And the "article" content with the title "[TEST] Saved article" should have the following fields:
      | body | [TEST] Older |
    And I am logged in as a user with the role "administrator"
    When I visit the "article" content edit page with the title "[TEST] Saved article"
    And I fill in "Body" with "[TEST] Newer"
    And I press "Save"
    Then the "article" content with the title "[TEST] Saved article" should have the following fields:
      | body | [TEST] Newer |

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should have the following fields:" names every field that differs
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title              | field_test_tags | field_description |
        | [TEST] Fields page | first, second   | [TEST] Stored     |
      Then the "page" content with the title "[TEST] Fields page" should have the following fields:
        | title             | [TEST] Fields page |
        | field_test_tags   | first              |
        | field_description |                    |
        | field_date_only   | 2024-07-15         |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field_test_tags" of the "page" content with the title "[TEST] Fields page" should have the value "first", but it has the value "first, second".
      """
    And the output should contain:
      """
      The field "field_description" of the "page" content with the title "[TEST] Fields page" should be empty, but it has the value "[TEST] Stored".
      """
    And the output should contain:
      """
      The field "field_date_only" of the "page" content with the title "[TEST] Fields page" should have the value "2024-07-15", but it is empty.
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should have the following fields:" works as expected for a field the content does not have
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title              |
        | [TEST] Fields page |
      Then the "page" content with the title "[TEST] Fields page" should have the following fields:
        | field_missing | [TEST] Value |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The field "field_missing" does not exist on entity type "node".
      """

  Scenario: Assert "Then the :content_type content with the title :title should have the moderation state :state" works as expected
    Given the following page content exists:
      | title               | moderation_state |
      | [TEST] State page   | published        |
      | [TEST] State page   | draft            |
    Then the "page" content with the title "[TEST] State page" should have the moderation state "draft"
    When the moderation state of the "page" content with the title "[TEST] State page" changes to the state "published"
    Then the "page" content with the title "[TEST] State page" should have the moderation state "published"

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should have the moderation state :state" works as expected for another state
    Given some behat configuration
    And scenario steps:
      """
      Given the following page content exists:
        | title             | moderation_state |
        | [TEST] State page | draft            |
      Then the "page" content with the title "[TEST] State page" should have the moderation state "published"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The "page" content with the title "[TEST] State page" should have the moderation state "published", but it has the moderation state "draft".
      """

  @test-trait:Drupal\ContentTrait
  Scenario: Assert negative "Then the :content_type content with the title :title should have the moderation state :state" works as expected for content without moderation
    Given some behat configuration
    And scenario steps:
      """
      Given the following landing_page content exists:
        | title             |
        | [TEST] State page |
      Then the "landing_page" content with the title "[TEST] State page" should have the moderation state "published"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      State "published" is not defined in the workflow for "landing_page" content type.
      """
