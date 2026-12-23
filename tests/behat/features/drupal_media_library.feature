Feature: Check that MediaLibraryTrait works
  As Behat Steps library developer
  I want to provide tools to select and upload media in the media library dialog
  So that users can test media fields the way an editor fills them in

  @javascript
  Scenario: Assert that existing media of several types can be selected
    Given the following managed files exist:
      | path         |
      | image.png    |
      | document.pdf |
    And the following "image" media exist:
      | name                   | field_media_image |
      | [TEST] Team photo      | image.png         |
      | [TEST] Team photo 2025 | image.png         |
    And the following "document" media exist:
      | name               | field_media_document |
      | [TEST] Team report | document.pdf         |
    And I am logged in as a user with the role "administrator"
    When I visit "/node/add/article"
    And I select the media "[TEST] Team photo" in the media library field "Media"
    Then I should see an ".js-media-library-widget [aria-label='Remove [TEST] Team photo']" element
    When I select the media "[TEST] Team report" in the media library field "Media"
    Then I should see an ".js-media-library-widget [aria-label='Remove [TEST] Team photo']" element
    And I should see an ".js-media-library-widget [aria-label='Remove [TEST] Team report']" element
    And I should not see an ".js-media-library-widget [aria-label='Remove [TEST] Team photo 2025']" element

  @javascript
  Scenario: Assert that media after the first page of the library can be selected
    Given the following managed files exist:
      | path      |
      | image.png |
    And the following "image" media exist:
      | name              | field_media_image |
      | [TEST] Old photo  | image.png         |
      | [TEST] Filler 01 | image.png         |
      | [TEST] Filler 02 | image.png         |
      | [TEST] Filler 03 | image.png         |
      | [TEST] Filler 04 | image.png         |
      | [TEST] Filler 05 | image.png         |
      | [TEST] Filler 06 | image.png         |
      | [TEST] Filler 07 | image.png         |
      | [TEST] Filler 08 | image.png         |
      | [TEST] Filler 09 | image.png         |
      | [TEST] Filler 10 | image.png         |
      | [TEST] Filler 11 | image.png         |
      | [TEST] Filler 12 | image.png         |
      | [TEST] Filler 13 | image.png         |
      | [TEST] Filler 14 | image.png         |
      | [TEST] Filler 15 | image.png         |
      | [TEST] Filler 16 | image.png         |
      | [TEST] Filler 17 | image.png         |
      | [TEST] Filler 18 | image.png         |
      | [TEST] Filler 19 | image.png         |
      | [TEST] Filler 20 | image.png         |
      | [TEST] Filler 21 | image.png         |
      | [TEST] Filler 22 | image.png         |
      | [TEST] Filler 23 | image.png         |
      | [TEST] Filler 24 | image.png         |
    And I am logged in as a user with the role "administrator"
    When I visit "/node/add/article"
    And I select the media "[TEST] Old photo" in the media library field "Media"
    Then I should see an ".js-media-library-widget [aria-label='Remove [TEST] Old photo']" element

  @javascript @behat-steps-entity-cleanup:media @behat-steps-entity-cleanup:file
  Scenario: Assert that files can be uploaded as media of several types
    Given I am logged in as a user with the role "administrator"
    When I visit "/node/add/article"
    And I upload the file "image.png" in the media library field "Media"
    Then I should see an ".js-media-library-widget [aria-label='Remove image.png']" element
    When I upload the file "document.pdf" in the media library field "Media"
    Then I should see an ".js-media-library-widget [aria-label='Remove document.pdf']" element

  @test-trait:Drupal\MediaLibraryTrait
  Scenario Outline: Assert that a missing field, item or file fails with an error
    Given some behat configuration
    And scenario steps tagged with "@javascript":
      """
      Given I am logged in as a user with the role "administrator"
      When I visit "/node/add/article"
      And <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                                                         | message                                                                                              |
      | I select the media "[TEST] Team photo" in the media library field "Gallery"    | Media library field with id\|label "Gallery" not found.                                              |
      | I select the media "[TEST] Missing photo" in the media library field "Media"   | Media item of the media library field "Media" with name "[TEST] Missing photo" not found.            |
      | I upload the file "archive_multiple.zip" in the media library field "Media"                  | The media library field "Media" has no media type that accepts the file "archive_multiple.zip".      |

  @test-trait:Drupal\MediaLibraryTrait
  Scenario: Assert that uploading a file that is not in the fixtures directory fails with an exception
    Given some behat configuration
    And scenario steps tagged with "@javascript":
      """
      Given I am logged in as a user with the role "administrator"
      When I visit "/node/add/article"
      And I upload the file "missing.png" in the media library field "Media"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      missing.png" does not exist.
      """

  @test-trait:Drupal\MediaLibraryTrait
  Scenario: Assert that the media library steps fail without a JavaScript browser driver
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I visit "/node/add/article"
      And I select the media "[TEST] Team photo" in the media library field "Media"
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      No browser capability
      """
