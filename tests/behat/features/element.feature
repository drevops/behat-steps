Feature: Check that ElementTrait works
  As Behat Steps library developer
  I want to provide tools to verify HTML element attributes, properties, and visibility
  So that users can test DOM structure, styling, and UI element behaviors correctly

  @phpserver
  Scenario: Assert "Then the element :selector with the attribute :attribute and the value :value should exist" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "html" with the attribute "dir" and the value "ltr" should exist

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should exist" fails as expected when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexisting-element" with the attribute "dir" and the value "ltr" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexisting-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should exist" fails as expected when the attribute does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "no-existing-attribute" and the value "ltr" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ExpectationException" exception:
      """
      The attribute "no-existing-attribute" does not exist on the element "html".
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should exist" fails as expected when the attribute does not contain the exact value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "dir" and the value "lt" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "dir" exists on the element "html" with a value "ltr", but it does not have a value "lt".
      """

  @phpserver
  Scenario: Assert "Then the element :selector with the attribute :attribute and a value containing :partial_value should exist" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "html" with the attribute "dir" and a value containing "lt" should exist

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should exist" fails as expected when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexisting-element" with the attribute "dir" and a value containing "ltr" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexisting-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should exist" fails as expected when the attribute is not found
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "no-existing-attribute" and a value containing "ltr" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "no-existing-attribute" does not exist on the element "html".
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should exist" fails as expected when the attribute does not contain the partial value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "dir" and a value containing "ltr1" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "dir" exists on the element "html" with a value "ltr", but it does not contain a value "ltr1".
      """

  @phpserver
  Scenario: Assert "Then the element :selector with the attribute :attribute and the value :value should not exist" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "html" with the attribute "dir" and the value "nonexistingvalue" should not exist

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should not exist" fails as expected when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexisting-element" with the attribute "dir" and the value "ltr" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexisting-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should not exist" fails as expected when the attribute does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "no-existing-attribute" and the value "ltr" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "no-existing-attribute" does not exist on the element "html".
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and the value :value should not exist" fails as expected when the attribute does not contain the exact value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "dir" and the value "ltr" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "dir" exists on the element "html" with a value "ltr", but it should not.
      """

  @phpserver
  Scenario: Assert "Then the element :selector with the attribute :attribute and a value containing :partial_value should not exist" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "html" with the attribute "dir" and a value containing "nonexistingvalue" should not exist

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should not exist" fails as expected when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexisting-element" with the attribute "dir" and a value containing "ltr" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexisting-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should not exist" fails as expected when the attribute does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "no-existing-attribute" and a value containing "ltr" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "no-existing-attribute" does not exist on the element "html".
      """

  @test-trait:ElementTrait
  Scenario: Negative assertion for "Then the element :selector with the attribute :attribute and a value containing :partial_value should not exist" fails as expected when the attribute does not contain the exact value
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "html" with the attribute "dir" and a value containing "lt" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "dir" exists on the element "html" with a value containing "lt", but it should not.
      """

  @javascript @phpserver
  Scenario: Assert click on element
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element "#overlay-off-canvas-trigger"

  @javascript @phpserver
  Scenario: Assert trigger event on element
    Given I visit "http://cli:8888/elements_relative.html"
    Then I should not see an ".overlay-visible" element
    When the JS event "click" is triggered on the element "#overlay-off-canvas-trigger"
    Then I should see an ".overlay-visible" element

  @javascript @phpserver
  Scenario: Assert "Given I accept all confirmation dialogs" works
    Given I visit "http://cli:8888/elements_relative.html"
    And I accept all confirmation dialogs
    Then I should see the button "Test confirm"
    And I should not see the button "You pressed OK!"
    When I press "Test confirm"
    Then I should see the button "You pressed OK!"

  @javascript @phpserver
  Scenario: Assert "Given I decline all confirmation dialogs" works
    Given I visit "http://cli:8888/elements_relative.html"
    And I decline all confirmation dialogs
    Then I should see the button "Test confirm"
    And I should not see the button "You canceled!"
    When I press "Test confirm"
    Then I should see the button "You canceled!"

  @javascript @phpserver @dialog
  Scenario: Assert "Then I should see the dialog message :message" works for an alert with no dialog step before it
    Given I visit "http://cli:8888/dialogs.html"
    When I press "Preview"
    Then I should see the dialog message "The preview is ready."
    And I should not see the dialog message "You have unsaved changes"
    And the "#result" element should contain "Previewed"

  @javascript @phpserver @dialog
  Scenario: Assert "Then I should see the dialog message :message" works for a confirmation
    Given I accept all confirmation dialogs
    When I visit "http://cli:8888/dialogs.html"
    And I press "Archive"
    Then I should see the dialog message "Archive this item? It moves to the archive."
    And the "#result" element should contain "Archived"

  @javascript @phpserver @dialog
  Scenario: Assert a confirmation is declined and a prompt is dismissed when no step sets the answer
    Given I visit "http://cli:8888/dialogs.html"
    When I press "Archive"
    Then the "#result" element should contain "Kept"
    When I press "Rename"
    Then the "#result" element should contain "Name unchanged"
    And I should see the dialog message "Enter a new name"

  @javascript @phpserver @dialog
  Scenario: Assert the last confirmation answer applies
    Given I accept all confirmation dialogs
    And I visit "http://cli:8888/dialogs.html"
    And I decline all confirmation dialogs
    When I press "Archive"
    Then the "#result" element should contain "Kept"

  @javascript @phpserver @dialog
  Scenario: Assert "Given I answer all prompt dialogs with :value" works
    Given I answer all prompt dialogs with "Editor's report"
    When I visit "http://cli:8888/dialogs.html"
    And I press "Rename"
    Then I should see the dialog message "Enter a new name"
    And the "#result" element should contain "Renamed to Editor's report"

  @javascript @phpserver @dialog
  Scenario: Assert a dialog message is available after the dialog's action loads another page
    Given I accept all confirmation dialogs
    When I visit "http://cli:8888/dialogs.html"
    And I follow "Delete"
    Then the "#status" element should contain "The item was deleted."
    And I should see the dialog message "Are you sure you want to delete this item?"
    When I press "Archive"
    Then the "#result" element should contain "Archived"
    And I should see the dialog message "Are you sure you want to delete this item?"

  # Setup scenario: it leaves a recorded message unread in the browser, as the
  # following scenario verifies.
  @javascript @phpserver @dialog
  Scenario: Record a dialog message in the last step
    Given I decline all confirmation dialogs
    And I visit "http://cli:8888/dialogs.html"
    When I press "Archive"

  @javascript @phpserver @dialog
  Scenario: Verify the messages of the previous scenario are cleared
    When I visit "http://cli:8888/dialogs.html"
    Then I should not see the dialog message "Archive this item? It moves to the archive."

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the dialog message :message" fails and lists the recorded messages
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/dialogs.html"
      When I click on the element "#preview"
      And I click on the element "#archive"
      Then I should see the dialog message "You have unsaved changes"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The dialog message "You have unsaved changes" did not appear. The recorded dialog messages are: "The preview is ready.", "Archive this item? It moves to the archive.".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the dialog message :message" fails when no dialog opened
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/dialogs.html"
      Then I should see the dialog message "The preview is ready."
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The dialog message "The preview is ready." did not appear. No dialog messages were recorded.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should not see the dialog message :message" fails when the dialog opened
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/dialogs.html"
      When I click on the element "#preview"
      Then I should not see the dialog message "The preview is ready."
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The dialog message "The preview is ready." appeared, but it should not. The recorded dialog messages are: "The preview is ready.".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should not see the dialog message :message" fails when the recording is skipped
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver @behat-steps-skip:DialogTrait":
      """
      Given I visit "http://cli:8888/dialogs.html"
      Then I should not see the dialog message "The preview is ready."
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The dialog messages are not recorded.
      """

  @test-trait:ElementTrait
  Scenario Outline: Assert a dialog step fails on a browser driver that cannot run JavaScript
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      Given I visit "http://cli:8888/dialogs.html"
      Then <step>
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\UnsupportedDriverActionException" exception:
      """
      is not supported by
      """

    Examples:
      | step                                                       |
      | I accept all confirmation dialogs                          |
      | I decline all confirmation dialogs                         |
      | I answer all prompt dialogs with "Report"                  |
      | I should see the dialog message "The preview is ready."     |
      | I should not see the dialog message "The preview is ready." |

  @javascript @phpserver
  Scenario: Assert scroll to an element with selector uses center alignment by default
    Given I visit "http://cli:8888/elements_relative.html"
    When I scroll to the element "#main-inner"
    Then the element "#main-inner" should be centered in the viewport

  @javascript @phpserver
  Scenario: Assert scroll to an element with top alignment when configured
    Given I set scroll to top alignment
    And I visit "http://cli:8888/elements_relative.html"
    When I scroll to the element "#main-inner"
    Then the element "#main-inner" should be at the top of the viewport

  @javascript @phpserver
  Scenario: Assert selectors with quotes in attribute values work correctly
    Given I visit "http://cli:8888/elements_relative.html"
    When I scroll to the element "button[data-action='save']"
    Then the element "button[data-action='save']" should be centered in the viewport
    When I scroll to the element "button[data-action='delete']"
    Then the element "button[data-action='delete']" should be centered in the viewport
    When the JS event "click" is triggered on the element "button[data-action='edit']"

  @javascript @phpserver
  Scenario: Assert step definition "Then the element :selector should be displayed" succeeds as expected
    When I visit "http://cli:8888/elements_relative.html"
    Then the element "#top" should be displayed

  # Here and below: skipped because of Behat hanging in the child process.
  @test-trait:ElementTrait @test-skipped
  Scenario: Assert step definition "Then the element :selector should be displayed" fails as expected
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/elements_relative.html"
      Then the element "#hidden" should be displayed
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#hidden" is not visible on the page.
      """

  @javascript @phpserver
  Scenario: Assert step definition "Then the element :selector should not be displayed" succeeds as expected
    When I visit "http://cli:8888/elements_relative.html"
    Then the element "#hidden" should not be displayed

  @test-trait:ElementTrait @test-skipped
  Scenario: Assert step definition "Then the element :selector should not be displayed" fails as expected
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should not be displayed
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is visible on the page, but it should not be.
      """

  @javascript @phpserver
  Scenario: Assert step definition "Then the element :selector should not be displayed within the viewport with a top offset of :offset pixels" succeeds as expected
    Given I visit "http://cli:8888/elements_relative.html"
    Then the element "#hidden" should not be displayed within the viewport with a top offset of 10 pixels
    # A negative offset scrolls the top of the element above the viewport.
    And the element "#top" should not be displayed within the viewport with a top offset of -300 pixels
    # A selector that matches no element is not displayed.
    And the element "#nonexistent" should not be displayed within the viewport with a top offset of 10 pixels

  @javascript @phpserver
  Scenario: Assert step definition "Then the element :selector should be displayed within the viewport with a top offset of :offset pixels" succeeds as expected
    Given I visit "http://cli:8888/elements_relative.html"
    Then the element "#top" should be displayed within the viewport with a top offset of 10 pixels
    And the element "#top" should be displayed within the viewport with a top offset of 100 pixels
    And the element "#bottom" should be displayed within the viewport with a top offset of 100 pixels
    And the element "#positioned-child" should be displayed within the viewport with a top offset of 100 pixels

  @javascript @phpserver @test-skipped
  Scenario: Assert step definition "Then the element :selector should be displayed within the viewport with a top offset of :offset pixels" fails as expected
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should be displayed within the viewport with a top offset of -300 pixels
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is not displayed within the viewport with a top offset of -300 pixels.
      """

  @javascript @phpserver
  Scenario: Assert step definition "Then the element :selector should be displayed within the viewport" and "Then the element :selector should not be displayed within the viewport" succeeds as expected
    Given I visit "http://cli:8888/elements_relative.html"
    Then the element "#top" should be displayed within the viewport
    And the element "#top-inner" should be displayed within the viewport
    And the element "#left" should be displayed within the viewport
    And the element "#left-inner" should be displayed within the viewport
    And the element "#positioned-child" should be displayed within the viewport
    # Accessibility elements visible to screen readers are visible to normal
    # visibility assertion, but visually hidden.
    And the element "#sr-only" should be displayed
    And the element "#sr-only" should not be displayed within the viewport
    And the element "#sr-only-focusable" should not be displayed within the viewport
    And the element ".sr-only" should not be displayed within the viewport
    # A selector that matches no element is not displayed.
    And the element "#nonexistent" should not be displayed within the viewport

  @test-trait:ElementTrait @test-skipped
  Scenario: Assert step definition "Then the element :selector should be displayed within the viewport" fails as expected
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_relative.html"
      Then the element "#sr-only" should be displayed within the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#sr-only" is not displayed within the viewport.
      """

  @test-trait:ElementTrait @test-skipped
  Scenario: Assert step definition "Then the element :selector should not be displayed within the viewport" fails as expected
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should not be displayed within the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is displayed within the viewport, but it should not be.
      """

  @phpserver
  Scenario: Assert "Then I should see the heading :heading" works as expected
    When I visit "http://cli:8888/elements.html"
    Then I should see the heading "Element Testing Page"
    And I should see the heading "Basic Elements"

  @phpserver
  Scenario: Assert "Then I should not see the heading :heading" works as expected
    When I visit "http://cli:8888/elements.html"
    Then I should not see the heading "Nonexistent heading"
    And I should not see the heading "Basic"

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the heading :heading" fails when no heading has the exact text
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should see the heading "Basic"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Heading with text "Basic" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should not see the heading :heading" fails when a heading has the text
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should not see the heading "Basic Elements"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The heading "Basic Elements" was found on the page "http://cli:8888/elements.html".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should not see the button :button" fails when the button exists
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should not see the button "focus-button-outline"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The button "focus-button-outline" was found on the page "http://cli:8888/elements.html".
      """

  @phpserver
  Scenario: Assert "Then I should see the heading :heading with the level :level" works in a browser without JavaScript
    When I visit "http://cli:8888/headings.html"
    Then I should see the heading "Contact us" with the level 1
    And I should see the heading "Team" with the level 2
    And I should see the heading "Team" with the level 3
    And I should see the heading "Email" with the level 4
    And I should see the heading "Phone" with the level 3
    And I should see the heading "Address" with the level 2
    And I should see the heading "Fax" with the level 5

  @phpserver
  Scenario: Assert "Then I should see the following texts in order:" works in a browser without JavaScript
    When I visit "http://cli:8888/headings.html"
    Then I should see the following texts in order:
      | Opening hours |
      | Alpha         |
      | Bravo         |
      | Alpha         |
      | Charlie Delta |

  @javascript @phpserver
  Scenario: Assert "Then I should see the heading :heading with the level :level" works in a JavaScript browser
    When I visit "http://cli:8888/headings.html"
    Then I should see the heading "Contact us" with the level 1
    And I should see the heading "Team" with the level 2
    And I should see the heading "Team" with the level 3
    And I should see the heading "Email" with the level 4
    And I should see the heading "Phone" with the level 3
    And I should see the heading "Address" with the level 2
    And I should see the heading "Fax" with the level 5

  @javascript @phpserver
  Scenario: Assert "Then I should see the following texts in order:" works in a JavaScript browser
    When I visit "http://cli:8888/headings.html"
    Then I should see the following texts in order:
      | Opening hours |
      | Alpha         |
      | Bravo         |
      | Alpha         |
      | Charlie Delta |

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the heading :heading with the level :level" fails when the heading has another level
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the heading "Contact us" with the level 2
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Heading with the level 2 with text "Contact us" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the heading :heading with the level :level" fails when "aria-level" replaces the level of the tag
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the heading "Email" with the level 2
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Heading with the level 2 with text "Email" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the heading :heading with the level :level" fails when the element has no heading role
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the heading "Level without role" with the level 2
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Heading with the level 2 with text "Level without role" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the heading :heading with the level :level" fails when the level is not a number
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the heading "Contact us" with the level "h1"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The level must be an integer, but "h1" was given.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the following texts in order:" fails when a text is out of place
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the following texts in order:
        | Alpha         |
        | Charlie Delta |
        | Bravo         |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "Bravo" was not found after the text "Charlie Delta".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the following texts in order:" fails when a text is missing
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the following texts in order:
        | Alpha |
        | Zulu  |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "Zulu" was not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the following texts in order:" fails when a repeated text appears too few times
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the following texts in order:
        | Bravo |
        | Bravo |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "Bravo" was not found after the text "Bravo".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then I should see the following texts in order:" fails when the table has 2 columns
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/headings.html"
      Then I should see the following texts in order:
        | Alpha | Bravo |
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The table of texts must have 1 column, but 2 were given.
      """

  @phpserver
  Scenario: Text appears after another text
    When I visit "http://cli:8888/elements.html"
    Then I should see the text "Copyright 2024" after the text "Welcome"

  @phpserver
  Scenario: Assert "Then the element :selector1 should appear after the element :selector2" works as expected
    When I visit "http://cli:8888/elements.html"
    Then the element "body" should appear after the element "head"

  @test-trait:ElementTrait
  Scenario: Assert element order fails when first element is before second
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then the element "head" should appear after the element "body"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "head" appears before the element "body".
      """

  @test-trait:ElementTrait
  Scenario: Assert text order fails when first text is before second
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should see the text "Welcome" after the text "Copyright 2024"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "Welcome" appears before the text "Copyright 2024".
      """

  @test-trait:ElementTrait
  Scenario: Assert element order fails when first element is not found
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexistent" should appear after the element "body"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert element order fails when second element is not found
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then the element "body" should appear after the element "#nonexistent"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert text order fails when first text is not found
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should see the text "NonExistentText123" after the text "Welcome"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "NonExistentText123" was not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert text order fails when second text is not found
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then I should see the text "Welcome" after the text "NonExistentText123"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The text "NonExistentText123" was not found.
      """

  @javascript @phpserver
  Scenario: Assert "When I hover over the element :selector" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "#hover-reveal" should not be displayed
    When I hover over the element "#hover-target"
    Then the element "#hover-reveal" should be displayed

  @test-trait:ElementTrait
  Scenario: Assert that "When I hover over the element :selector" fails when element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      And I hover over the element "#nonexistent-element"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @javascript @phpserver
  Scenario: Assert "When I focus on the element :selector" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    And I focus on the element "#focus-input"
    Then the element "#focus-input" with the attribute "data-focused" and the value "true" should exist

  @test-trait:ElementTrait
  Scenario: Assert that "When I focus on the element :selector" fails when element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      And I focus on the element "#nonexistent-element"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should have keyboard focus" and its negative form work as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    And I focus on the element "#focus-input"
    Then the element "#focus-input" should have keyboard focus
    And the element "#focus-button-outline" should not have keyboard focus

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should have a visible focus outline" passes for an element with a CSS outline
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "#focus-button-outline" should have a visible focus outline
    And the element "#focus-button-no-outline" should not have a visible focus outline

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should have a visible focus outline" passes for an element using box-shadow as the indicator
    Given I am an anonymous user
    When I visit "http://cli:8888/elements.html"
    Then the element "#focus-button-shadow" should have a visible focus outline

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have keyboard focus" fails when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexistent-element" should have keyboard focus
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have keyboard focus" fails when a different element is focused
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      And I focus on the element "#focus-input"
      Then the element "#focus-button-outline" should have keyboard focus
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#focus-button-outline" to have keyboard focus, but focus is on:
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have keyboard focus" fails when no element is focused
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#focus-input" should have keyboard focus
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#focus-input" to have keyboard focus, but no element is focused.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should not have keyboard focus" fails when the element is focused
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      And I focus on the element "#focus-input"
      Then the element "#focus-input" should not have keyboard focus
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#focus-input" to not have keyboard focus, but it does.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have a visible focus outline" fails when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#nonexistent-element" should have a visible focus outline
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have a visible focus outline" fails when the element has no visible indicator
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#focus-button-no-outline" should have a visible focus outline
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#focus-button-no-outline" to have a visible focus outline, but outline-style is "none"
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should not have a visible focus outline" fails when the element has an outline
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements.html"
      Then the element "#focus-button-outline" should not have a visible focus outline
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#focus-button-outline" to not have a visible focus outline, but outline-style is "solid"
      """

  @javascript @phpserver
  Scenario: Assert click on element works
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element "#overlay-trigger"
    Then I should see an ".overlay-visible" element

  @test-trait:ElementTrait
  Scenario: Assert click on element fails when element not found
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      When I click on the element "#nonexistent-element"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert scroll to element not at top of viewport fails
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#bottom" should be at the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#bottom" is not at the top of the viewport.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be at the top of the viewport" fails when the element is in the viewport below its top
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top-inner" should be at the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top-inner" is not at the top of the viewport.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be at the top of the viewport" fails when the element is not rendered
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#hidden" should be at the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#hidden" is not at the top of the viewport.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be at the top of the viewport" fails when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#nonexistent" should be at the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert element visibility fails when element is not present
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#nonexistent" should be displayed
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert element visibility fails when no elements are visible
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#hidden" should be displayed
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#hidden" is not visible on the page.
      """

  @test-trait:ElementTrait
  Scenario: Assert element not visible fails when element is visible
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should not be displayed
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is visible on the page, but it should not be.
      """

  @test-trait:ElementTrait
  Scenario: Assert element visually visible fails when not in viewport
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#sr-only" should be displayed within the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#sr-only" is not displayed within the viewport.
      """

  @test-trait:ElementTrait
  Scenario: Assert element visually visible with offset fails when not in viewport
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should be displayed within the viewport with a top offset of -300 pixels
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is not displayed within the viewport with a top offset of -300 pixels.
      """

  @test-trait:ElementTrait
  Scenario: Assert element not visually visible with offset fails when visible
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should not be displayed within the viewport with a top offset of 0 pixels
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is displayed within the viewport with a top offset of 0 pixels, but it should not be.
      """

  @test-trait:ElementTrait
  Scenario: Assert element visually hidden fails when visible in viewport
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      Then the element "#top" should not be displayed within the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The element "#top" is displayed within the viewport, but it should not be.
      """

  @javascript @phpserver
  Scenario: Assert "When I click on the element :selector with the index :index" clicks the Nth match
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element ".nth-btn" with the index 2
    Then I should see "Clicked 2"

  @javascript @phpserver
  Scenario: Assert "When I click on the element :selector with the text :text" clicks the element with the exact text
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element "summary" with the text "Add new"
    Then I should see "Clicked details-new"
    When I click on the element "summary" with the text "Expand for existing (3 items)"
    Then I should see "Clicked details-existing"

  @javascript @phpserver
  Scenario: Assert "When I click on the element :selector with the text :text" matches text with quotes
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element "summary" with the text "Editor's pick"
    Then I should see "Clicked details-apostrophe"
    When I click on the element "summary" with the text 'The "featured" pick'
    Then I should see "Clicked details-double-quote"

  @javascript @phpserver
  Scenario: Assert "When I click on the element :selector with a text containing :partial_text" clicks the first element containing the text
    Given I visit "http://cli:8888/elements_relative.html"
    When I click on the element "summary" with a text containing "for existing"
    Then I should see "Clicked details-existing"
    When I click on the element "summary" with a text containing "pick"
    Then I should see "Clicked details-apostrophe"
    When I click on the element "summary" with a text containing '"featured"'
    Then I should see "Clicked details-double-quote"

  @test-trait:ElementTrait
  Scenario Outline: Assert clicking on an element by its text fails when no element matches
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/elements_relative.html"
      <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | step                                                                             | message                                                                        |
      | When I click on the element ".does-not-exist" with the text "Add new"            | Element with the text "Add new" matching css ".does-not-exist" not found.      |
      | When I click on the element "summary" with the text "Missing text"               | Element with the text "Missing text" matching css "summary" not found.         |
      | When I click on the element "summary" with the text "Expand for existing"        | Element with the text "Expand for existing" matching css "summary" not found.  |
      | When I click on the element ".does-not-exist" with a text containing "Add"       | Element with a text containing "Add" matching css ".does-not-exist" not found. |
      | When I click on the element "summary" with a text containing "Missing"           | Element with a text containing "Missing" matching css "summary" not found.     |

  @javascript @phpserver
  Scenario: Assert "When I press the button :label with the index :index" presses the Nth match
    Given I visit "http://cli:8888/elements_relative.html"
    When I press the button "Repeated action" with the index 3
    Then I should see "Clicked 3"

  @phpserver
  Scenario: Assert "When I follow the link :text with the index :index" follows the Nth match
    When I visit "http://cli:8888/elements.html"
    And I follow the link "Repeated link" with the index 2
    Then I should see "Link Testing Fixture"

  @phpserver
  Scenario: Assert "Then the element :parent should have :count element(s) matching :selector" counts matches within a parent
    When I visit "http://cli:8888/elements.html"
    Then the element "#nth-parent" should have 3 elements matching ".nth-child"

  @test-trait:ElementTrait
  Scenario: Assert index-based interaction fails when the index is below 1
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      When I click on the element ".nth-child" with the index 0
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The index must be 1 or greater, but "0" was given.
      """

  @test-trait:ElementTrait
  Scenario Outline: Assert that a numeric element step fails on an invalid number
    Given some behat configuration
    And scenario steps:
      """
      <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      <message>
      """
    Examples:
      | step                                                                                                  | message                                                |
      | When I click on the element ".nth-child" with the index "second"                                      | The index must be an integer, but "second" was given.  |
      | When I follow the link "Repeated link" with the index "2.0"                                           | The index must be an integer, but "2.0" was given.     |
      | When I press the button "Submit" with the index "x"                                                   | The index must be an integer, but "x" was given.       |
      | Then the element "#nth-parent" should have "three" elements matching ".nth-child"                  | The count must be an integer, but "three" was given.   |
      | Then the element "#nth-parent" should have -1 elements matching ".nth-child"                       | The count must be 0 or greater, but "-1" was given.    |
      | Then the element "#top" should be displayed within the viewport with a top offset of "ten" pixels     | The offset must be an integer, but "ten" was given.    |
      | Then the element "#top" should not be displayed within the viewport with a top offset of "1e3" pixels | The offset must be an integer, but "1e3" was given.    |
      | Then the element "#pinned-header" should be pinned to the top of the viewport within "5px" pixels     | The tolerance must be an integer, but "5px" was given. |

  @test-trait:ElementTrait
  Scenario: Assert index-based interaction fails when the index is out of range
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      When I click on the element ".nth-child" with the index 99
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Cannot use the element matching ".nth-child" at index 99: only 3 found.
      """

  @test-trait:ElementTrait
  Scenario: Assert index-based interaction fails when no element matches
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      When I click on the element ".does-not-exist" with the index 1
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching ".does-not-exist" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :parent should have :count element(s) matching :selector" fails on a count mismatch
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then the element "#nth-parent" should have 5 elements matching ".nth-child"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#nth-parent" to contain 5 element(s) matching ".nth-child", but found 3.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :parent should have :count element(s) matching :selector" fails when the parent is missing
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/elements.html"
      Then the element "#does-not-exist" should have 1 element matching ".nth-child"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#does-not-exist" not found.
      """

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should have the CSS property :property with the value :value" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#css-box" should have the CSS property "background-color" with the value "rgb(0, 0, 255)"
    And the element "#css-box" should have the CSS property "backgroundColor" with the value "rgb(0, 0, 255)"
    And the element "#css-box" should have the CSS property "--css-brand" with the value "teal"
    And the element "#css-box" should not have the CSS property "display" with the value "none"
    And the element "#css-hidden" should have the CSS property "display" with the value "none"

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should have the CSS property :property with a value containing :partial_value" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#css-box" should have the CSS property "box-shadow" with a value containing "rgb(255, 0, 0)"
    And the element "#css-box" should not have the CSS property "box-shadow" with a value containing "inset"

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have the CSS property :property with the value :value" fails when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#nonexistent-element" should have the CSS property "display" with the value "block"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have the CSS property :property with the value :value" fails when the property has no computed value
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#css-box" should have the CSS property "bogus-property" with the value "block"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The CSS property "bogus-property" has no computed value on the element "#css-box".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have the CSS property :property with the value :value" fails on a value mismatch
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#css-box" should have the CSS property "background-color" with the value "rgb(255, 0, 0)"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The CSS property "background-color" on the element "#css-box" has a computed value "rgb(0, 0, 255)", but it should have a value "rgb(255, 0, 0)".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should not have the CSS property :property with the value :value" fails when the value matches
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#css-box" should not have the CSS property "background-color" with the value "rgb(0, 0, 255)"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The CSS property "background-color" on the element "#css-box" has a computed value "rgb(0, 0, 255)", but it should not.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should have the CSS property :property with a value containing :partial_value" fails when the value is not contained
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#css-box" should have the CSS property "box-shadow" with a value containing "inset"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      but it should contain a value "inset".
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should not have the CSS property :property with a value containing :partial_value" fails when the value is contained
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#css-box" should not have the CSS property "box-shadow" with a value containing "rgb(255, 0, 0)"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      containing "rgb(255, 0, 0)", but it should not.
      """

  @javascript @phpserver
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" compares the z-index of both elements
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#stack-high" should stack above the element "#stack-low"
    And the element "#stack-low" should stack below the element "#stack-high"

  @javascript @phpserver
  Scenario: Assert stacking order resolves the effective z-index across stacking contexts
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#stack-sibling" should stack above the element "#stack-trap-child"
    And the element "#stack-trap-child" should stack below the element "#stack-sibling"

  @javascript @phpserver
  Scenario: Assert stacking order falls back to document order for an equal z-index
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#stack-second" should stack above the element "#stack-first"
    And the element "#stack-first" should stack below the element "#stack-second"

  @javascript @phpserver
  Scenario: Assert stacking order of an element nested in another element
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#stack-child" should stack above the element "#stack-parent"
    And the element "#stack-parent" should stack below the element "#stack-child"
    And the element "#stack-behind" should stack below the element "#stack-parent"
    And the element "#stack-parent" should stack above the element "#stack-behind"

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when the first element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#nonexistent-element" should stack above the element "#stack-low"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when the second element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-low" should stack above the element "#nonexistent-element"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when both selectors match the same element
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-low" should stack above the element "#stack-low"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The selectors "#stack-low" and "#stack-low" match the same element.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when the element stacks below
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-low" should stack above the element "#stack-high"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#stack-low" to stack above the element "#stack-high", but it stacks below it: their effective z-indexes are 1 and 5.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack below the element :selector2" fails when the element stacks above
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-second" should stack below the element "#stack-first"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#stack-second" to stack below the element "#stack-first", but it stacks above it: both have an effective z-index of 0 and "#stack-first" comes earlier in the document.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when the first element is nested in the second one
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-behind" should stack above the element "#stack-parent"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#stack-behind" to stack above the element "#stack-parent", but it stacks below it: "#stack-behind" sits inside the stacking context of "#stack-parent" with an effective z-index of -1.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector1 should stack above the element :selector2" fails when the second element is nested in the first one
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#stack-parent" should stack above the element "#stack-child"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#stack-parent" to stack above the element "#stack-child", but it stacks below it: "#stack-child" sits inside the stacking context of "#stack-parent" with an effective z-index of 0.
      """

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#pinned-header" should be pinned to the top of the viewport
    And the element "#not-pinned" should not be pinned to the top of the viewport
    And the element "#pinned-hidden" should not be pinned to the top of the viewport

  @javascript @phpserver
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport within :tolerance pixels" works as expected
    Given I am an anonymous user
    When I visit "http://cli:8888/elements_css.html"
    Then the element "#pinned-offset" should be pinned to the top of the viewport within 25 pixels
    And the element "#pinned-offset" should not be pinned to the top of the viewport

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport" fails when the element does not exist
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#nonexistent-element" should be pinned to the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Element matching css "#nonexistent-element" not found.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport" fails when the element is not at the top
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#not-pinned" should be pinned to the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#not-pinned" to be pinned to the top of the viewport within 2 pixel(s), but its top edge is at
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport" fails when the element is not rendered
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#pinned-hidden" should be pinned to the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#pinned-hidden" to be pinned to the top of the viewport, but it is not rendered.
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should not be pinned to the top of the viewport" fails when the element is pinned
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#pinned-header" should not be pinned to the top of the viewport
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Expected the element "#pinned-header" to not be pinned to the top of the viewport, but its top edge is at
      """

  @test-trait:ElementTrait
  Scenario: Assert "Then the element :selector should be pinned to the top of the viewport within :tolerance pixels" fails when the tolerance is negative
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I am an anonymous user
      When I visit "http://cli:8888/elements_css.html"
      Then the element "#pinned-header" should be pinned to the top of the viewport within -5 pixels
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      The tolerance must be 0 or greater, but "-5" was given.
      """

  @phpserver
  Scenario: Assert "When I save the text of the element :selector as :name" saves the text
    When I visit "http://cli:8888/elements.html"
    And I save the text of the element "#link-element" as "text"
    And I run the command "echo '{{ text }}'"
    Then the command output should be "Test Link"

  @phpserver
  Scenario: Assert "When I save the value of the attribute :attribute of the element :selector as :name" saves the value
    When I visit "http://cli:8888/elements.html"
    And I save the value of the attribute "data-custom" of the element "#element-with-attributes" as "custom"
    And I run the command "echo '{{ custom }}'"
    Then the command output should be "test-value"

  @test-trait:ElementTrait
  Scenario: Assert that "When I save the value of the attribute :attribute of the element :selector as :name" fails for a missing attribute
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I go to "http://cli:8888/elements.html"
      And I save the value of the attribute "data-missing" of the element "#link-element" as "missing"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The attribute "data-missing" does not exist on the element "#link-element".
      """
