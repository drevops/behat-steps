Feature: Check that FieldTrait works
  As Behat Steps library developer
  I want to provide tools to verify form field existence, state, values, and select options
  So that users can test form interactions reliably

  @phpserver
  Scenario: Assert that a field is empty
    When I visit "http://cli:8888/fields.html"
    Then the field "field1" should be empty

  @phpserver
  Scenario: Assert that a field is not empty
    When I visit "http://cli:8888/fields.html"
    And I fill in "field1" with "Test value"
    Then the field "field1" should not be empty

  @phpserver
  Scenario: Assert that a field with "0" is not empty
    When I visit "http://cli:8888/fields.html"
    And I fill in "field1" with "0"
    Then the field "field1" should not be empty

  @phpserver
  Scenario: Assert "When I fill in the field :selector with :value" works with CSS selector
    When I visit "http://cli:8888/fields.html"
    And I fill in the field "#field1" with "CSS filled value"
    Then the field "field1" should not be empty

  @test-trait:FieldTrait
  Scenario: Assert that "When I fill in the field :selector with :value" fails when element does not exist
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      And I fill in the field "#nonexistent-field" with "some value"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Field matching css "#nonexistent-field" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the :field field should be empty" for field with "0"
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      And I fill in "field1" with "0"
      Then the field "field1" should be empty
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" is not empty, but it should be.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the :field field should be empty" for non-empty field
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      And I fill in "field1" with "Some text"
      Then the field "field1" should be empty
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" is not empty, but it should be.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the :field field should not be empty" for empty field
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "field1" should not be empty
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" is empty, but it should not be.
      """

  @phpserver
  Scenario: Assert field exists
    When I visit "http://cli:8888/fields.html"
    Then the field "field1" should exist
    And the field "Field 1" should exist

  @phpserver
  Scenario: Assert field does not exist
    When I visit "http://cli:8888/fields.html"
    Then the field "some_random_field" should not exist

  @phpserver
  Scenario Outline: Assert field existence
    When I visit "http://cli:8888/fields.html"
    Then the field "<field>" should <existence>
    Examples:
      | field        | existence |
      | field1       | exist     |
      | Field 1      | exist     |
      | field2       | exist     |
      | Field 2      | exist     |
      | random_field | not exist |

  @phpserver
  Scenario Outline: Assert if field is disabled or enabled
    When I visit "http://cli:8888/fields.html"
    Then the field "<field>" should be <state>
    Examples:
      | field          | state    |
      | field1         | enabled  |
      | Field 1        | enabled  |
      | field2         | enabled  |
      | Field 2        | enabled  |
      | field3disabled | disabled |
      | Field 3        | disabled |

  @javascript @phpserver
  Scenario: Assert fills in form color field with specified id|name|label|value
    When I visit "http://cli:8888/fields.html"
    Then the color field "#edit-color-input" should have the value "#000000"
    When I fill in the color field "#edit-color-input" with "#ffffff"
    Then the color field "#edit-color-input" should have the value "#ffffff"

  @javascript @phpserver
  Scenario: Assert fills in form color field with specified id|name|label|value using an alternate step definition
    When I visit "http://cli:8888/fields.html"
    Then the color field "#edit-color-input" should have the value "#000000"
    When I fill in the color field "#edit-color-input" with "#ffffff"
    Then the color field "#edit-color-input" should have the value "#ffffff"

  @test-trait:FieldTrait
  Scenario: Assert that negative assertion for "The field :field should exist" fails with an error
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "No existing field" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Form field with id|name|label|value "No existing field" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert that negative assertion for "The field :field should not exist" fails with an error for a label
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "Field 1" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "Field 1" appears on this page, but it should not.
      """

  @test-trait:FieldTrait
  Scenario: Assert that negative assertion for "The field :field should not exist" fails with an error for an id
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "field1" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" appears on this page, but it should not.
      """

  @test-trait:FieldTrait
  Scenario: Assert that "the field :field should be enabled" fails when it is disabled
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "field3disabled" should be enabled
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field3disabled" should not be disabled, but it is.
      """

  @test-trait:FieldTrait
  Scenario: Assert that "the field :field should be disabled" fails when it is not disabled
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "field1" should be disabled
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" should be disabled, but it is not.
      """

  @phpserver
  Scenario: Assert that a field with the native required attribute is required
    When I visit "http://cli:8888/fields.html"
    Then the field "username" should be required
    And the field "contact-email" should be required

  @phpserver
  Scenario: Assert that a non-required field is not required
    When I visit "http://cli:8888/fields.html"
    Then the field "field1" should not be required

  @phpserver
  Scenario: Assert that a field is required when it or its label carries a required marker
    When I visit "http://cli:8888/fields.html"
    Then the field "marker-field-class" should be required
    And the field "marker-label-class" should be required
    And the field "marker-asterisk" should be required
    And the field "marker-descendant" should be required

  @test-trait:FieldTrait
  Scenario: Assert negative "the field :field should be required" for a non-required field
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "field1" should be required
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "field1" is not marked as required, but it should be.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the field :field should not be required" for a required field
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the field "username" should not be required
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "username" is marked as required, but it should not be.
      """

  Scenario: Assert "When I fill in the WYSIWYG field :field with :value" works as expected
    Given the following page content exists:
      | title             |
      | [TEST] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Page title"
    When I fill in the WYSIWYG field "Body" with "[TEST] body"
    And I fill in the WYSIWYG field "Description" with "[TEST] description"
    Then the WYSIWYG field "Body" should contain "[TEST] body"
    And the WYSIWYG field "Body" should not contain "[TEST] description"
    When I append " and [TEST] <strong>more</strong> body" to the WYSIWYG field "Body"
    Then the WYSIWYG field "Body" should contain "[TEST] body and [TEST] more body"
    And the WYSIWYG field "Body" should contain "<strong>more</strong>"
    And I press "Save"
    Then I should see "[TEST] body"
    And I should see "[TEST] description"

  @javascript
  Scenario: Assert "When I fill in the WYSIWYG field :field with :value" works as expected with JS driver
    Given the following page content exists:
      | title                       |
      | [TEST-JS-Driver] Page title |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST-JS-Driver] Page title"
    When I fill in the WYSIWYG field "Body" with "[TEST-JS-Driver] body"
    And I fill in the WYSIWYG field "Description" with "[TEST-JS-Driver] description"
    And I append "<p>[TEST-JS-Driver] <strong>more</strong> body</p>" to the WYSIWYG field "Body"
    Then the WYSIWYG field "Body" should contain "<p>[TEST-JS-Driver] body</p>"
    And the WYSIWYG field "Body" should contain "[TEST-JS-Driver] body [TEST-JS-Driver] more body"
    And the WYSIWYG field "Body" should not contain "[TEST-JS-Driver] description"
    And I press "Save"
    Then I should see "[TEST-JS-Driver] body"
    And I should see "[TEST-JS-Driver] description"
    And I should see "[TEST-JS-Driver] more body"

  Scenario: Assert that a select has/has not an option
    Given I am logged in as a user with the role "administrator"
    When I visit "/admin/config/regional/settings"
    Then the option "AU" within the select "site_default_country" should exist
    And the option "DUMMY-COUNTRY" within the select "site_default_country" should not exist

  Scenario: Assert that a select option is selected
    Given I am logged in as a user with the role "administrator"
    When I visit "/admin/config/regional/settings"
    Then the option "UTC" within the select "date_default_timezone" should exist
    And the option "UTC" within the select "date_default_timezone" should be selected

  Scenario: Assert that a select option is not selected
    Given I am logged in as a user with the role "administrator"
    When I visit "/admin/config/regional/settings"
    Then the option "Australia/Sydney" within the select "date_default_timezone" should exist
    And the option "Australia/Sydney" within the select "date_default_timezone" should not be selected

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should exist" for non-existent select
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "non_existent_select" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ElementNotFoundException" exception:
      """
      Select with id|name|label "non_existent_select" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should exist" for non-existent option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "INVALID_OPTION" within the select "date_default_timezone" should exist
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Option in the select "date_default_timezone" with value|text "INVALID_OPTION" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should not exist" for existing option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "date_default_timezone" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ExpectationException" exception:
      """
      The option "UTC" was found in the select "date_default_timezone" on the page "/admin/config/regional/settings", but it should not exist.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should be selected" for non-existent select
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "non_existent_select" should be selected
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ElementNotFoundException" exception:
      """
      Select with id|name|label "non_existent_select" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should not be selected" for non-existent option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "INVALID_OPTION" within the select "date_default_timezone" should not be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Option in the select "date_default_timezone" with value|text "INVALID_OPTION" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should not be selected" for selected option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "date_default_timezone" should not be selected
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ExpectationException" exception:
      """
      The option "UTC" was selected in the select "date_default_timezone" on the page "/admin/config/regional/settings", but it should not be.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should not exist" for non-existent select
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "non_existent_select" should not exist
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ElementNotFoundException" exception:
      """
      Select with id|name|label "non_existent_select" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should be selected" for non-existent option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "INVALID_OPTION" within the select "date_default_timezone" should be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Option in the select "date_default_timezone" with value|text "INVALID_OPTION" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should be selected" for non-selected option
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "Australia/Sydney" within the select "date_default_timezone" should be selected
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ExpectationException" exception:
      """
      The option "Australia/Sydney" was not selected on the page "/admin/config/regional/settings".
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the option :option within the select :selector should not be selected" for non-existent select
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      Then I visit "/admin/config/regional/settings"
      Then the option "UTC" within the select "non_existent_select" should not be selected
      """
    When I run "behat --no-colors"
    Then it should fail with a "Behat\Mink\Exception\ElementNotFoundException" exception:
      """
      Select with id|name|label "non_existent_select" not found.
      """

  @phpserver
  Scenario: Assert that checkboxes are checked and unchecked
    Given I visit "http://cli:8888/elements_relative.html"
    Then the field "Checkbox unchecked" should exist
    And the field "Checkbox checked" should exist

    And the checkbox "Checkbox unchecked" should not be checked
    And the checkbox "Checkbox checked" should be checked

    When I check the checkbox "Checkbox unchecked"
    Then the checkbox "Checkbox unchecked" should be checked

    When I uncheck the checkbox "Checkbox unchecked"
    Then the checkbox "Checkbox unchecked" should not be checked

    When I check the checkbox "Checkbox checked"
    Then the checkbox "Checkbox checked" should be checked

  @phpserver
  Scenario: Assert that radio buttons are selected
    When I visit "http://cli:8888/fields.html"
    Then the field "radio1" should exist
    And the field "Option 1" should exist
    And the radio button "Option 1" should not be selected
    And the radio button "Option 2 (selected)" should be selected
    And the radio button "Option 3" should not be selected

  @phpserver
  Scenario: Select radio button by label
    When I visit "http://cli:8888/fields.html"
    When I choose the radio button "Option 1"
    Then the radio button "Option 1" should be selected
    And the radio button "Option 2 (selected)" should not be selected

  @phpserver
  Scenario: Select radio button by ID
    When I visit "http://cli:8888/fields.html"
    When I choose the radio button "radio3"
    Then the radio button "radio3" should be selected
    And the radio button "Option 2 (selected)" should not be selected

  @test-trait:FieldTrait
  Scenario: Assert negative "When I choose the radio button" for non-existent radio button
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      When I choose the radio button "Non-existent radio"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Radio button with id|name|label|value "Non-existent radio" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the radio button should be selected" for non-existent radio button
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the radio button "Non-existent radio" should be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Radio button with id|name|label|value "Non-existent radio" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the radio button should not be selected" for non-existent radio button
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the radio button "Non-existent radio" should not be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Radio button with id|name|label|value "Non-existent radio" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the radio button should be selected" for unselected radio button
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the radio button "Option 1" should be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The radio button "Option 1" is not selected, but it should be.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "the radio button should not be selected" for selected radio button
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      Then the radio button "Option 2 (selected)" should not be selected
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The radio button "Option 2 (selected)" is selected, but it should not be.
      """

  @javascript @phpserver
  Scenario: Disable browser validation for form after visiting page
    When I visit "http://cli:8888/fields.html"
    And the browser validation for the form "#login-form" is disabled
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"

  @javascript @phpserver
  Scenario: Disable browser validation as the very first step
    Given the browser validation for the form "#login-form" is disabled
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"

  @javascript @phpserver
  Scenario: Disable browser validation for multiple forms
    Given the browser validation for the form "#login-form" is disabled
    And the browser validation for the form "#contact-form" is disabled
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"

  @javascript @behat-steps-skip:FieldTrait @phpserver
  Scenario: Skip FieldTrait hooks with behat-steps-skip tag
    Given the browser validation for the form "#login-form" is disabled
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    # With the skip tag, validation disabling is not applied, so
    # browser validation catches the empty fields before form submission.
    Then I should not see "Please fill in all required fields"

  @test-trait:FieldTrait
  Scenario: Negative test for scenario-level behat-steps-skip tag
    Given some behat configuration
    And scenario steps tagged with "@javascript @behat-steps-skip:FieldTrait @phpserver":
      """
      Given the browser validation for the form "#login-form" is disabled
      When I visit "http://cli:8888/fields.html"
      And I press "Submit 1"
      Then I should not see "Please fill in all required fields"
      """
    When I run "behat --no-colors"
    Then it should pass

  @phpserver
  Scenario: Validation step works without JavaScript driver
    Given the browser validation for the form "#login-form" is disabled
    When I visit "http://cli:8888/fields.html"
    Then the field "username" should exist

  @javascript @disable-form-validation @phpserver
  Scenario: Tag disables all forms on page automatically
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"
    When I press "Submit 2"
    Then I should see "Please fill in all required fields"

  @javascript @disable-form-validation @phpserver
  Scenario: Tag validation disabled across page navigation
    When I visit "http://cli:8888/form1.html"
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"
    When I follow "Go to Second Page"
    And I press "Submit"
    Then I should see "Please fill in all required fields"

  @javascript @disable-form-validation @phpserver
  Scenario: Tag works before visiting any page
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should see "Please fill in all required fields"

  @javascript @phpserver
  Scenario: Without tag browser validation blocks submission
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should not see "Please fill in all required fields"

  @javascript @phpserver
  Scenario: Selector-based approach still works independently
    Given the browser validation for the form "#login-form" is disabled
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should see "Login form error: Please fill in all required fields"
    When I press "Submit 2"
    Then I should not see "Contact form error: Please fill in all required fields"

  @javascript @disable-form-validation @behat-steps-skip:FieldTrait @phpserver
  Scenario: Skip tag overrides disable-form-validation tag
    When I visit "http://cli:8888/fields.html"
    And I press "Submit 1"
    Then I should not see "Please fill in all required fields"

  @disable-form-validation @phpserver
  Scenario: Tag works gracefully without JavaScript driver
    When I visit "http://cli:8888/fields.html"
    Then the field "username" should exist

  @test-trait:FieldTrait
  Scenario: Assert that the @disable-form-validation tag on the feature applies to every scenario
    Given some behat configuration
    And a file named "features/stub.feature" with:
      """
      @javascript @disable-form-validation @phpserver
      Feature: Stub feature

        Scenario: Forms submit without browser validation
          When I visit "http://cli:8888/fields.html"
          And I press "Submit 1"
          Then I should see "Please fill in all required fields"
      """
    When I run "behat --no-colors"
    Then it should pass with:
      """
      1 scenario (1 passed)
      """

  @datetime
  Scenario: Fill datetime field with date and time
    Given the following page content exists:
      | title                     |
      | [TEST] Datetime test page |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Datetime test page"
    And I fill in the datetime field "Event date" with the date "2024-01-15" and the time "14:30:00"
    And I press "Save"
    Then I should see "Page [TEST] Datetime test page has been updated."
    When I visit the "page" content edit page with the title "[TEST] Datetime test page"
    Then the "field_datetime[0][value][date]" field should contain "2024-01-15"
    And the "field_datetime[0][value][time]" field should contain "14:30:00"

  @datetime
  Scenario: Fill datetime field using separate date and time steps
    Given the following page content exists:
      | title                          |
      | [TEST] Datetime separate steps |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Datetime separate steps"
    And I fill in the date part of the datetime field "Event date" with "2024-02-20"
    And I fill in the time part of the datetime field "Event date" with "15:45:00"
    And I press "Save"
    Then I should see "Page [TEST] Datetime separate steps has been updated."
    When I visit the "page" content edit page with the title "[TEST] Datetime separate steps"
    Then the "field_datetime[0][value][date]" field should contain "2024-02-20"
    And the "field_datetime[0][value][time]" field should contain "15:45:00"

  @datetime
  Scenario: Fill date-only field
    Given the following page content exists:
      | title                      |
      | [TEST] Date only test page |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Date only test page"
    And I fill in the datetime field "Event date only" with the date "2024-03-10" and the time ""
    And I press "Save"
    Then I should see "Page [TEST] Date only test page has been updated."
    When I visit the "page" content edit page with the title "[TEST] Date only test page"
    Then the "field_date_only[0][value][date]" field should contain "2024-03-10"

  @datetime
  Scenario: Fill date-only field using date part step
    Given the following page content exists:
      | title                      |
      | [TEST] Date part test page |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Date part test page"
    And I fill in the date part of the datetime field "Event date only" with "2024-04-05"
    And I press "Save"
    Then I should see "Page [TEST] Date part test page has been updated."
    When I visit the "page" content edit page with the title "[TEST] Date part test page"
    Then the "field_date_only[0][value][date]" field should contain "2024-04-05"

  @datetime
  Scenario: Fill daterange field with start and end dates
    Given the following page content exists:
      | title                      |
      | [TEST] Daterange test page |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Daterange test page"
    And I fill in the start datetime field "Event period" with the date "2024-06-01" and the time "09:00:00"
    And I fill in the end datetime field "Event period" with the date "2024-06-05" and the time "17:00:00"
    And I press "Save"
    Then I should see "Page [TEST] Daterange test page has been updated."
    When I visit the "page" content edit page with the title "[TEST] Daterange test page"
    Then the "field_daterange[0][value][date]" field should contain "2024-06-01"
    And the "field_daterange[0][value][time]" field should contain "09:00:00"
    And the "field_daterange[0][end_value][date]" field should contain "2024-06-05"
    And the "field_daterange[0][end_value][time]" field should contain "17:00:00"

  @datetime
  Scenario: Fill daterange date-only field
    Given the following page content exists:
      | title                                |
      | [TEST] Daterange date only test page |
    And I am logged in as a user with the role "administrator"
    When I visit the "page" content edit page with the title "[TEST] Daterange date only test page"
    And I fill in the start datetime field "Event period date only" with the date "2024-07-10" and the time ""
    And I fill in the end datetime field "Event period date only" with the date "2024-07-15" and the time ""
    And I press "Save"
    Then I should see "Page [TEST] Daterange date only test page has been updated."
    When I visit the "page" content edit page with the title "[TEST] Daterange date only test page"
    Then the "field_daterange_date_only[0][value][date]" field should contain "2024-07-10"
    And the "field_daterange_date_only[0][end_value][date]" field should contain "2024-07-15"

  @test-trait:FieldTrait @datetime
  Scenario: Assert negative "fill in the datetime field" for non-existent field
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the datetime field "Non-existent field" with the date "2024-01-01" and the time "12:00:00"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Datetime field with label "Non-existent field (value/date)" not found.
      """

  @test-trait:FieldTrait @datetime
  Scenario: Assert negative "fill in the date part of the datetime field" for non-existent field
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the date part of the datetime field "Non-existent field" with "2024-01-01"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Datetime field with label "Non-existent field (value/date)" not found.
      """

  @test-trait:FieldTrait @datetime
  Scenario: Assert negative "fill in the time part of the datetime field" for non-existent field
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the time part of the datetime field "Non-existent field" with "12:00:00"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Datetime field with label "Non-existent field (value/time)" not found.
      """

  @test-trait:FieldTrait @datetime
  Scenario: Assert negative "fill in the start datetime field" for non-existent field
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the start datetime field "Non-existent range" with the date "2024-01-01" and the time ""
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Datetime field with label "Non-existent range (value/date)" not found.
      """

  @test-trait:FieldTrait @datetime
  Scenario: Assert negative "fill in the end datetime field" for non-existent field
    Given some behat configuration
    And scenario steps:
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the end datetime field "Non-existent range" with the date "2024-01-05" and the time ""
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Datetime field with label "Non-existent range (end_value/date)" not found.
      """

  @javascript
  Scenario: Fill in multi-value field with more values than existing rows
    Given I am logged in as a user with the role "administrator"
    When I go to "node/add/page"
    And I fill in "Title" with "[TEST] Multi-value tags"
    And I fill in the multi-value field "Test tags" with the following values:
      | value   |
      | Drupal  |
      | Behat   |
      | Testing |
    And I press "Save"
    Then I should see "[TEST] Multi-value tags"

  @test-trait:FieldTrait
  Scenario: Assert negative "fill in the multi-value field" for non-existent field
    Given some behat configuration
    And scenario steps tagged with "@javascript":
      """
      Given I am logged in as a user with the role "administrator"
      When I go to "node/add/page"
      And I fill in the multi-value field "Non-existent multi field" with the following values:
        | value |
        | Foo   |
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Multi-value field wrapper with label "Non-existent multi field" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative color field value assertion when values don't match
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      Given I visit "http://cli:8888/fields.html"
      Then the color field "#edit-color-input" should have the value "#000000"
      When I fill in the color field "#edit-color-input" with "#ffffff"
      Then the color field "#edit-color-input" should have the value "#000000"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The color field "#edit-color-input" expected a value "#000000" but has a value "#ffffff".
      """

  @javascript @phpserver
  Scenario: Fill in WYSIWYG field with CKEditor 5
    When I visit "http://cli:8888/wysiwyg_ckeditor5.html"
    Then the WYSIWYG field "Body" should contain "Initial content"
    When I fill in the WYSIWYG field "Body" with "Updated CKEditor 5 body content"
    And I fill in the WYSIWYG field "Description" with "Updated CKEditor 5 description"
    Then the WYSIWYG field "Body" should contain "Updated CKEditor 5 body content"
    And the WYSIWYG field "Body" should not contain "Initial content"
    When I append "<p>Appended &amp; read</p>" to the WYSIWYG field "Body"
    Then the WYSIWYG field "Body" should contain "Updated CKEditor 5 body content Appended & read"

  # The non-commercial version of CKEditor 4 throws an error about being insecure.
  @javascript @js-errors @phpserver
  Scenario: Fill in WYSIWYG field with CKEditor 4
    When I visit "http://cli:8888/wysiwyg_ckeditor4.html"
    Then the WYSIWYG field "Body" should contain "Initial CKEditor 4 content"
    When I fill in the WYSIWYG field "Body" with "Updated CKEditor 4 body content"
    And I fill in the WYSIWYG field "Description" with "Updated CKEditor 4 description"
    Then the WYSIWYG field "Body" should contain "Updated CKEditor 4 body content"
    And the WYSIWYG field "Body" should not contain "Initial CKEditor 4 content"
    When I append "<p>Appended &amp; read</p>" to the WYSIWYG field "Body"
    Then the WYSIWYG field "Body" should contain "Updated CKEditor 4 body content Appended & read"

  @test-trait:FieldTrait
  Scenario: Assert negative WYSIWYG field not found
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/wysiwyg_ckeditor5.html"
      When I fill in the WYSIWYG field "Non-existent WYSIWYG" with "test content"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Form field with id|name|label|value|placeholder "Non-existent WYSIWYG" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative WYSIWYG field without an ID
    Given some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/wysiwyg_ckeditor5.html"
      When I fill in the WYSIWYG field "noid" with "test content"
      """
    When I run "behat --no-colors"
    Then it should fail with an exception:
      """
      WYSIWYG field must have an ID attribute.
      """

  @test-trait:FieldTrait
  Scenario Outline: Assert that the WYSIWYG steps fail with an error
    Given a configuration with the step options:
      """
      'field' => ['wysiwyg_timeout' => 1],
      """
    And some behat configuration
    And scenario steps tagged with "@javascript @phpserver":
      """
      When I visit "http://cli:8888/<page>"
      <step>
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      <message>
      """
    Examples:
      | page                   | step                                                                 | message                                                                              |
      | wysiwyg_ckeditor5.html | Then the WYSIWYG field "Summary" should contain "Initial"            | Form field with id\|name\|label\|value\|placeholder "Summary" not found.             |
      | wysiwyg_ckeditor5.html | When I append "more" to the WYSIWYG field "Summary"                  | Form field with id\|name\|label\|value\|placeholder "Summary" not found.             |
      | wysiwyg_ckeditor5.html | Then the WYSIWYG field "Body" should contain "Missing"               | The WYSIWYG field "Body" does not contain "Missing", but it should.                  |
      | wysiwyg_ckeditor5.html | Then the WYSIWYG field "Body" should not contain "Initial"           | The WYSIWYG field "Body" contains "Initial", but it should not.                      |
      | autocomplete.html      | Then the WYSIWYG field "Plain" should contain "text"                 | The editor of the WYSIWYG field with the ID "plain" did not load within 1 second.    |

  @select @phpserver
  Scenario: Unselect option from multi-select field
    When I visit "http://cli:8888/fields.html"
    And I additionally select "Option A" from "Multi-select options"
    And I additionally select "Option B" from "Multi-select options"
    And I additionally select "Option C" from "Multi-select options"
    Then the option "Option A" within the select "Multi-select options" should be selected
    And the option "Option B" within the select "Multi-select options" should be selected
    And the option "Option C" within the select "Multi-select options" should be selected
    When I unselect the option "Option B" from the select "Multi-select options"
    Then the option "Option A" within the select "Multi-select options" should be selected
    And the option "Option B" within the select "Multi-select options" should not be selected
    And the option "Option C" within the select "Multi-select options" should be selected

  @select @phpserver
  Scenario: Clear all selections from multi-select field
    When I visit "http://cli:8888/fields.html"
    And I additionally select "Option A" from "Multi-select options"
    And I additionally select "Option B" from "Multi-select options"
    Then the option "Option A" within the select "Multi-select options" should be selected
    And the option "Option B" within the select "Multi-select options" should be selected
    When I clear the select "Multi-select options"
    Then the option "Option A" within the select "Multi-select options" should not be selected
    And the option "Option B" within the select "Multi-select options" should not be selected
    And the option "Option C" within the select "Multi-select options" should not be selected

  @select @phpserver
  Scenario: Clear single select field
    When I visit "http://cli:8888/fields.html"
    And I select "Choice 1" from "Single select field"
    Then the option "Choice 1" within the select "Single select field" should be selected
    When I clear the select "Single select field"
    Then the option "Choice 1" within the select "Single select field" should not be selected

  @select @phpserver
  Scenario: Unselect option from single select field
    When I visit "http://cli:8888/fields.html"
    And I select "Choice 2" from "Single select field"
    Then the option "Choice 2" within the select "Single select field" should be selected
    When I unselect the option "Choice 2" from the select "Single select field"
    Then the option "Choice 2" within the select "Single select field" should not be selected

  @test-trait:FieldTrait
  Scenario: Assert negative "When I unselect the option :option from the select :selector" for non-existent select
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      When I unselect the option "Option A" from the select "Non-existent select"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Select with id|name|label "Non-existent select" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "When I unselect the option :option from the select :selector" for non-existent option
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      When I unselect the option "Invalid Option" from the select "Multi-select options"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Option in the select "Multi-select options" with value|text "Invalid Option" not found.
      """

  @test-trait:FieldTrait
  Scenario: Assert negative "When I clear the select :selector" for non-existent select
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I visit "http://cli:8888/fields.html"
      When I clear the select "Non-existent select"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      Select with id|name|label "Non-existent select" not found.
      """

  @phpserver
  Scenario: Assert "When I save the value of the field :field as :name" saves the value
    When I visit "http://cli:8888/fields.html"
    And I fill in "field1" with "Saved text"
    And I save the value of the field "field1" as "text"
    And I run the command "echo '{{ text }}'"
    Then the command output should be "Saved text"

  @test-trait:FieldTrait
  Scenario: Assert that "When I save the value of the field :field as :name" fails for a field with several values
    Given some behat configuration
    And scenario steps tagged with "@phpserver":
      """
      When I go to "http://cli:8888/fields.html"
      And I select "Option A" from "multi-select-options"
      And I save the value of the field "multi-select-options" as "options"
      """
    When I run "behat --no-colors"
    Then it should fail with an error:
      """
      The field "multi-select-options" takes several values, but a single value is required.
      """
