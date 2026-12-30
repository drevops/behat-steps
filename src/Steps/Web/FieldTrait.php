<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\AfterStepScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\AfterStep;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface;
use DrevOps\BehatSteps\Extension\Call\SavedValueValidator;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Helper\Web\PageChangeTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Manipulate form fields and verify widget functionality.
 *
 * - Set field values for various input types including selects and WYSIWYG.
 * - Assert the content of a WYSIWYG field and append to it.
 * - Assert field existence, state, and selected options.
 * - Support for specialized widgets like color pickers and rich text editors.
 * - Save the value of a field for later steps.
 * - Disable browser validation for forms with deferred execution.
 * - The @disable-form-validation tag disables validation for all forms.
 *
 * Skip processing with tag: `@behat-steps-skip:FieldTrait`
 *
 * @title Form fields
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait FieldTrait {

  use PageChangeTrait;
  use SavedValueTrait;
  use StringTrait;

  /**
   * The tag that strips browser validation from every form of the scenario.
   */
  protected const string FIELD_DISABLE_FORM_VALIDATION_TAG = 'disable-form-validation';

  /**
   * Function returning the loaded CKEditor 4 or 5 instance of a field, or null.
   */
  protected const string FIELD_WYSIWYG_EDITOR_SCRIPT = <<<'JS'
    (function (id) {
      if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances[id]) {
        return CKEDITOR.instances[id].status === 'ready' ? CKEDITOR.instances[id] : null;
      }
      var field = document.getElementById(id);
      var editor = field ? field.nextElementSibling : null;
      var editable = editor ? editor.querySelector('.ck-editor__editable') : null;
      return (editable && editable.ckeditorInstance) || null;
    })
    JS;

  /**
   * Registry of form selectors that should have validation disabled.
   *
   * @var array<int, string>
   */
  protected array $fieldFormValidationRegistry = [];

  /**
   * Whether form validation disabling is enabled for current scenario.
   */
  protected bool $fieldFormValidationEnabled = FALSE;

  /**
   * Whether the scenario or its feature carries @disable-form-validation.
   */
  protected bool $fieldDisableAllFormValidation = FALSE;

  /**
   * Initialize form validation registry for scenarios.
   */
  #[BeforeScenario]
  public function fieldBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      $this->fieldFormValidationEnabled = FALSE;
      $this->fieldFormValidationRegistry = [];
      $this->fieldDisableAllFormValidation = FALSE;
      return;
    }

    $this->fieldFormValidationEnabled = TRUE;
    $this->fieldFormValidationRegistry = [];

    $this->fieldDisableAllFormValidation = Tag::has($scope, self::FIELD_DISABLE_FORM_VALIDATION_TAG);
  }

  /**
   * Apply form validation disabling after each step.
   */
  #[AfterStep]
  public function fieldAfterStep(AfterStepScope $scope): void {
    if (!$this->fieldFormValidationEnabled) {
      return;
    }

    if (!$this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      return;
    }

    if ($this->fieldDisableAllFormValidation) {
      $this->fieldDisableFormValidation();
      return;
    }

    if (!empty($this->fieldFormValidationRegistry)) {
      foreach ($this->fieldFormValidationRegistry as $selector) {
        $this->fieldDisableFormValidation($selector);
      }
    }
  }

  /**
   * Clean up form validation registry after scenario.
   */
  #[AfterScenario]
  public function fieldAfterScenario(AfterScenarioScope $scope): void {
    $this->fieldFormValidationRegistry = [];
    $this->fieldFormValidationEnabled = FALSE;
    $this->fieldDisableAllFormValidation = FALSE;
  }

  /**
   * Disable browser validation for the form for validating errors.
   *
   * The form selector is registered, so validation is disabled after each
   * step once the form is available.
   *
   * @code
   * Given the browser validation for the form "#node-article-form" is disabled
   * When I go to "node/add/article"
   * And I press "Save"
   * Then I should see "Title field is required"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the browser validation for the form :selector is disabled')]
  public function fieldDisableFormBrowserValidation(string $selector): void {
    if (!in_array($selector, $this->fieldFormValidationRegistry, TRUE)) {
      $this->fieldFormValidationRegistry[] = $selector;
    }

    if ($this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      $this->fieldDisableFormValidation($selector);
    }
  }

  /**
   * Fill in a multi-value field widget with a list of values.
   *
   * Requires a JavaScript-capable browser driver because the "Add another
   * item" button relies on AJAX.
   *
   * @code
   * When I fill in the multi-value field "Tags" with the following values:
   *   | value   |
   *   | Drupal  |
   *   | Behat   |
   *   | Testing |
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the multi-value field :field with the following values:')]
  public function fieldFillMultiValue(string $field, TableNode $table): void {
    $values = $table->getColumn(0);
    // Drop the header row.
    array_shift($values);

    $this->fieldFillMultiValueItems($field, $values);
  }

  /**
   * Fill value for color field.
   *
   * @code
   * When I fill in the color field "#edit-text-color" with "#3366FF"
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the color field :field with :value')]
  public function fieldFillColor(string $field, string $value): void {
    $this->savedValueCreateValidator()->requireTypedText($value, $this->getSession()->getDriver());

    $this->fieldSetColorValue($field, $value);
  }

  /**
   * Set value for WYSIWYG field.
   *
   * @code
   * When I fill in the WYSIWYG field "edit-body-0-value" with "<p>This is a <strong>formatted</strong> paragraph.</p>"
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the WYSIWYG field :field with :value')]
  public function fieldFillWysiwyg(string $field, string $value): void {
    $element = $this->fieldGetWysiwyg($this->stringFixStepArgument($field));

    $this->savedValueRequireTextInput($element, $value);
    $this->fieldSetWysiwygValue($element, $this->stringFixStepArgument($value));
  }

  /**
   * Append a value to the content of a WYSIWYG field.
   *
   * The value goes after the markup the field already holds, so a value
   * without a block element starts a new paragraph in CKEditor 5.
   *
   * @code
   * When I append "<p>One more paragraph.</p>" to the WYSIWYG field "Body"
   * @endcode
   *
   * @actor:person
   */
  #[When('I append :value to the WYSIWYG field :field')]
  public function fieldAppendWysiwyg(string $value, string $field): void {
    $element = $this->fieldGetWysiwyg($this->stringFixStepArgument($field));

    $this->savedValueRequireTextInput($element, $value);
    $content = $this->fieldGetWysiwygValue($element);

    if ($content !== '' && !$this->browserDriverHas(JavascriptCapabilityInterface::class) && !SavedValueValidator::typesText($this->getSession()->getDriver())) {
      throw new \RuntimeException(sprintf('The browser driver "%s" cannot append to the WYSIWYG field "%s", because it does not promise to type every value as text. Fill in the whole value, or use a browser driver that implements "%s".', $this->getSession()->getDriver()::class, $field, TextInputDriverInterface::class));
    }

    $this->fieldSetWysiwygValue($element, $content . $this->stringFixStepArgument($value));
  }

  /**
   * Unselect an option from a select field.
   *
   * @param string $option
   *   The option label or value to unselect.
   * @param string $selector
   *   The select field id, name or label.
   *
   * @code
   *   When I unselect the option "Administrator" from the select "edit-roles"
   *   When I unselect the option "Option B" from the select "field_multi_select"
   * @endcode
   *
   * @actor:person
   */
  #[When('I unselect the option :option from the select :selector')]
  public function fieldUnselectOption(string $option, string $selector): void {
    $option = $this->stringFixStepArgument($option);
    $selector = $this->stringFixStepArgument($selector);
    $option_value = $this->fieldGetSelectOption($selector, $option)->getValue();

    // @codeCoverageIgnoreStart
    if (is_array($option_value) || is_bool($option_value)) {
      throw new \RuntimeException(sprintf('Unexpected option value type for "%s" in select "%s".', $option, $selector));
    }

    // @codeCoverageIgnoreEnd
    $this->fieldUnselectValue($this->fieldGetSelect($selector), (string) $option_value);
  }

  /**
   * Clear all selections from a select field.
   *
   * This works for both single and multi-select fields.
   *
   * @param string $selector
   *   The select field id, name or label.
   *
   * @code
   *   When I clear the select "edit-roles"
   *   When I clear the select "field_multi_select"
   * @endcode
   *
   * @actor:person
   */
  #[When('I clear the select :selector')]
  public function fieldClearSelect(string $selector): void {
    $select_field = $this->fieldGetSelect($this->stringFixStepArgument($selector));

    $select_field->setValue($select_field->hasAttribute('multiple') ? [] : '');
  }

  /**
   * Check the checkbox.
   *
   * @param string $selector
   *   The checkbox input id, name or label.
   *
   * @code
   *   When I check the checkbox "Checkbox label"
   *   When I check the checkbox "edit-field-terms-0-value"
   * @endcode
   *
   * @actor:person
   */
  #[When('I check the checkbox :selector')]
  public function fieldCheckCheckbox(string $selector): void {
    $selector = $this->stringFixStepArgument($selector);

    $this->getSession()->getPage()->checkField($selector);
  }

  /**
   * Uncheck the checkbox.
   *
   * @param string $selector
   *   The checkbox input id, name or label.
   *
   * @code
   *   When I uncheck the checkbox "Checkbox label"
   *   When I uncheck the checkbox "edit-field-terms-0-value"
   * @endcode
   *
   * @actor:person
   */
  #[When('I uncheck the checkbox :selector')]
  public function fieldUncheckCheckbox(string $selector): void {
    $selector = $this->stringFixStepArgument($selector);

    $this->getSession()->getPage()->uncheckField($selector);
  }

  /**
   * Select a radio button.
   *
   * @param string $selector
   *   The radio button id, name, label or value.
   *
   * @code
   *   When I choose the radio button "Option A"
   *   When I choose the radio button "edit-field-choice-option-a"
   * @endcode
   *
   * @actor:person
   */
  #[When('I choose the radio button :selector')]
  public function fieldChooseRadioButton(string $selector): void {
    $radio_button = $this->fieldGetRadioButton($this->stringFixStepArgument($selector));

    $radio_button->selectOption($radio_button->getAttribute('value'));
  }

  /**
   * Fill in a field identified by CSS selector.
   *
   * @code
   * When I fill in the field ".field--name-body textarea" with "Hello world"
   * When I fill in the field "#edit-field-custom-0-value" with "Test value"
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the field :selector with :value')]
  public function fieldFillField(string $selector, string $value): void {
    $field = $this->getSession()->getPage()->find('css', $selector);

    if ($field === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'field', 'css', $selector);
    }

    $this->savedValueRequireTextInput($field, $value);
    $field->setValue($value);
  }

  /**
   * Fill in datetime field with date and optionally time.
   *
   * An empty time is ignored.
   *
   * @code
   * When I fill in the datetime field "Event date" with the date "2024-01-15" and the time "14:30:00"
   * When I fill in the datetime field "Event date" with the date "2024-01-15" and the time ""
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the datetime field :label with the date :date and the time :time')]
  public function fieldFillDatetime(string $label, string $date, string $time): void {
    $this->fieldFillDatetimeInput($label, 'value', 'date', $date);

    if ($time !== '') {
      $this->fieldFillDatetimeInput($label, 'value', 'time', $time);
    }
  }

  /**
   * Fill in the date part of a datetime field.
   *
   * @code
   * When I fill in the date part of the datetime field "Event date" with "2024-01-15"
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the date part of the datetime field :label with :date')]
  public function fieldFillDatetimeDate(string $label, string $date): void {
    $this->fieldFillDatetimeInput($label, 'value', 'date', $date);
  }

  /**
   * Fill in the time part of a datetime field.
   *
   * @code
   * When I fill in the time part of the datetime field "Event date" with "14:30:00"
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the time part of the datetime field :label with :time')]
  public function fieldFillDatetimeTime(string $label, string $time): void {
    $this->fieldFillDatetimeInput($label, 'value', 'time', $time);
  }

  /**
   * Fill in start datetime field with date and optionally time.
   *
   * Applies to date range fields. An empty time is ignored.
   *
   * @code
   * When I fill in the start datetime field "Event period" with the date "2024-01-15" and the time "14:30:00"
   * When I fill in the start datetime field "Event period" with the date "2024-01-15" and the time ""
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the start datetime field :label with the date :date and the time :time')]
  public function fieldFillDatetimeStart(string $label, string $date, string $time): void {
    $this->fieldFillDatetimeInput($label, 'value', 'date', $date);

    if ($time !== '') {
      $this->fieldFillDatetimeInput($label, 'value', 'time', $time);
    }
  }

  /**
   * Fill in end datetime field with date and optionally time.
   *
   * Applies to date range fields. An empty time is ignored.
   *
   * @code
   * When I fill in the end datetime field "Event period" with the date "2024-01-20" and the time "18:00:00"
   * When I fill in the end datetime field "Event period" with the date "2024-01-20" and the time ""
   * @endcode
   *
   * @actor:person
   */
  #[When('I fill in the end datetime field :label with the date :date and the time :time')]
  public function fieldFillDatetimeEnd(string $label, string $date, string $time): void {
    $this->fieldFillDatetimeInput($label, 'end_value', 'date', $date);

    if ($time !== '') {
      $this->fieldFillDatetimeInput($label, 'end_value', 'time', $time);
    }
  }

  /**
   * Save the value of a field for later steps to use as a token.
   *
   * An empty field and an unchecked checkbox save an empty value. A field that
   * takes several values, such as a multiple select, fails the step.
   *
   * @code
   * When I save the value of the field "Reference" as "reference"
   * And I visit "/orders/{{ reference }}"
   * @endcode
   *
   * @actor:person
   */
  #[When('I save the value of the field :field as :name')]
  public function fieldSaveValue(string $field, string $name): void {
    $this->savedValueSet($name, $this->fieldGetValue($field));
  }

  /**
   * Assert that field is empty.
   *
   * @code
   * Then the field "Name" should be empty
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should be empty')]
  public function fieldAssertEmpty(string $field): void {
    $value = $this->fieldGet($field)->getValue();

    if ($value !== NULL && $value !== '') {
      throw new ExpectationException(sprintf('The field "%s" is not empty, but it should be.', $field), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a field is not empty.
   *
   * @code
   * Then the field "Name" should not be empty
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should not be empty')]
  public function fieldAssertNotEmpty(string $field): void {
    $value = $this->fieldGet($field)->getValue();

    if ($value === NULL || $value === '') {
      throw new ExpectationException(sprintf('The field "%s" is empty, but it should not be.', $field), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the content of a WYSIWYG field contains a value.
   *
   * The value is looked for in the markup and in the text a reader sees, so
   * both "<strong>Welcome</strong>" and "Welcome to the site" match
   * "<p><strong>Welcome</strong> to the site</p>".
   *
   * @code
   * Then the WYSIWYG field "Body" should contain "Welcome"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the WYSIWYG field :field should contain :value')]
  public function fieldAssertWysiwygContains(string $field, string $value): void {
    if (!$this->fieldIsInWysiwyg($field, $value)) {
      throw new ExpectationException(sprintf('The WYSIWYG field "%s" does not contain "%s", but it should.', $field, $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the content of a WYSIWYG field does not contain a value.
   *
   * The value must be absent from the markup and from the text a reader sees.
   *
   * @code
   * Then the WYSIWYG field "Body" should not contain "Lorem ipsum"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the WYSIWYG field :field should not contain :value')]
  public function fieldAssertWysiwygNotContains(string $field, string $value): void {
    if ($this->fieldIsInWysiwyg($field, $value)) {
      throw new ExpectationException(sprintf('The WYSIWYG field "%s" contains "%s", but it should not.', $field, $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that field exists on the page using id,name,label or value.
   *
   * @code
   * Then the field "Body" should exist
   * Then the field "field_body" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should exist')]
  public function fieldAssertExists(string $field): void {
    $this->fieldGet($field);
  }

  /**
   * Assert that field does not exist on the page using id,name,label or value.
   *
   * @code
   * Then the field "Body" should not exist
   * Then the field "field_body" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should not exist')]
  public function fieldAssertNotExists(string $field): void {
    if ($this->fieldFind($field) instanceof NodeElement) {
      throw new ExpectationException(sprintf('The field "%s" appears on this page, but it should not.', $field), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a field is enabled.
   *
   * @code
   * Then the field "Tags" should be enabled
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should be enabled')]
  public function fieldAssertEnabled(string $field): void {
    if ($this->fieldGet($field)->hasAttribute('disabled')) {
      throw new ExpectationException(sprintf('The field "%s" should not be disabled, but it is.', $field), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a field is disabled.
   *
   * @code
   * Then the field "Body" should be disabled
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should be disabled')]
  public function fieldAssertDisabled(string $field): void {
    if (!$this->fieldGet($field)->hasAttribute('disabled')) {
      throw new ExpectationException(sprintf('The field "%s" should be disabled, but it is not.', $field), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a field is marked as required.
   *
   * @code
   * Then the field "Email" should be required
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should be required')]
  public function fieldAssertRequired(string $field): void {
    if ($this->fieldIsMarkedRequired($this->fieldGet($field))) {
      return;
    }

    throw new ExpectationException(sprintf('The field "%s" is not marked as required, but it should be.', $field), $this->getSession()->getDriver());
  }

  /**
   * Assert that a field is not marked as required.
   *
   * @code
   * Then the field "Nickname" should not be required
   * @endcode
   *
   * @actor:system
   */
  #[Then('the field :field should not be required')]
  public function fieldAssertNotRequired(string $field): void {
    if (!$this->fieldIsMarkedRequired($this->fieldGet($field))) {
      return;
    }

    throw new ExpectationException(sprintf('The field "%s" is marked as required, but it should not be.', $field), $this->getSession()->getDriver());
  }

  /**
   * Assert that a color field has a value.
   *
   * @code
   * Then the color field "#edit-background-color" should have the value "#FF5733"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the color field :field should have the value :value')]
  public function fieldAssertColorFieldEquals(string $field, string $value): void {
    $field_js = json_encode($field, JSON_UNESCAPED_SLASHES);
    $script = <<<JS
      (function() {
        var element = document.querySelector({$field_js});
        if (!element) {
          throw new Error('Element not found: ' + {$field_js});
        }
        return element.value;
      })();
JS;
    $actual = $this->getSession()->evaluateScript($script);

    if ($actual !== $value) {
      throw new ExpectationException(sprintf('The color field "%s" expected a value "%s" but has a value "%s".', $field, $value, $actual), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a select has an option.
   *
   * @code
   * Then the option "Administrator" within the select "edit-roles" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the option :option within the select :selector should exist')]
  public function fieldAssertSelectOptionExists(string $selector, string $option): void {
    $this->fieldGetSelectOption($selector, $option);
  }

  /**
   * Assert that a select does not have an option.
   *
   * @code
   * Then the option "Guest" within the select "edit-roles" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the option :option within the select :selector should not exist')]
  public function fieldAssertSelectOptionNotExists(string $selector, string $option): void {
    if ($this->fieldFindSelectOption($selector, $option) instanceof NodeElement) {
      throw new ExpectationException(sprintf('The option "%s" was found in the select "%s" on the page "%s", but it should not exist.', $option, $selector, $this->fieldCurrentPath()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a select option is selected.
   *
   * @code
   * Then the option "Administrator" within the select "edit-roles" should be selected
   * @endcode
   *
   * @actor:system
   */
  #[Then('the option :option within the select :selector should be selected')]
  public function fieldAssertSelectOptionSelected(string $option, string $selector): void {
    if (!$this->fieldGetSelectOption($selector, $option)->isSelected()) {
      throw new ExpectationException(sprintf('The option "%s" was not selected on the page "%s".', $option, $this->fieldCurrentPath()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a select option is not selected.
   *
   * @code
   * Then the option "Editor" within the select "edit-roles" should not be selected
   * @endcode
   *
   * @actor:system
   */
  #[Then('the option :option within the select :selector should not be selected')]
  public function fieldAssertSelectOptionNotSelected(string $option, string $selector): void {
    if ($this->fieldGetSelectOption($selector, $option)->isSelected()) {
      throw new ExpectationException(sprintf('The option "%s" was selected in the select "%s" on the page "%s", but it should not be.', $option, $selector, $this->fieldCurrentPath()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a radio button is selected.
   *
   * @param string $selector
   *   The radio button id, name, label or value.
   *
   * @code
   *   Then the radio button "Option A" should be selected
   *   Then the radio button "edit-field-choice-option-a" should be selected
   * @endcode
   *
   * @actor:system
   */
  #[Then('the radio button :selector should be selected')]
  public function fieldAssertRadioSelected(string $selector): void {
    $selector = $this->stringFixStepArgument($selector);

    if (!$this->fieldGetRadioButton($selector)->isChecked()) {
      throw new ExpectationException(sprintf('The radio button "%s" is not selected, but it should be.', $selector), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a radio button is not selected.
   *
   * @param string $selector
   *   The radio button id, name, label or value.
   *
   * @code
   *   Then the radio button "Option B" should not be selected
   *   Then the radio button "edit-field-choice-option-b" should not be selected
   * @endcode
   *
   * @actor:system
   */
  #[Then('the radio button :selector should not be selected')]
  public function fieldAssertRadioNotSelected(string $selector): void {
    $selector = $this->stringFixStepArgument($selector);

    if ($this->fieldGetRadioButton($selector)->isChecked()) {
      throw new ExpectationException(sprintf('The radio button "%s" is selected, but it should not be.', $selector), $this->getSession()->getDriver());
    }
  }

  /**
   * Fill in the items of a multi-value field widget with a list of values.
   *
   * Locates the field wrapper by label and counts existing rows. "Add another
   * item" is clicked as many times as needed, waiting for AJAX between clicks,
   * and each row is filled in order.
   *
   * @param string $field
   *   The label of the field.
   * @param array<int, string> $values
   *   The values, 1 per item, in order.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the field wrapper, the "Add another item" button or an item input
   *   is not found.
   */
  public function fieldFillMultiValueItems(string $field, array $values): void {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    $values = array_values($values);

    if ($values === []) {
      return;
    }

    $page = $this->getSession()->getPage();

    // Drupal's multi-value widget wraps its rows and add-more button in a
    // 'data-drupal-selector="edit-<field>-wrapper"' container, found here from
    // the widget's title. The 3 lookups that follow are the fallbacks for a
    // widget with other markup.
    $literal = $this->fieldXpathLiteral($field);
    $title_xpath = sprintf('//*[not(self::input or self::select or self::textarea) and (normalize-space(text())=%s or normalize-space(.)=%s)]', $literal, $literal);
    $wrapper_xpath = $title_xpath . '/ancestor::*[@data-drupal-selector and contains(@data-drupal-selector, "-wrapper")][1]';
    $wrapper = $page->find('xpath', $wrapper_xpath);

    if ($wrapper === NULL) {
      $fallback_xpath = $title_xpath . '/ancestor::*[contains(@class, "field-multiple-table") or (@data-drupal-selector and starts-with(@data-drupal-selector, "edit-"))][1]';
      $wrapper = $page->find('xpath', $fallback_xpath);
    }

    if ($wrapper === NULL) {
      $first_input = $page->findField($field);

      if ($first_input !== NULL) {
        $input_wrapper_xpath = 'ancestor::*[@data-drupal-selector and contains(@data-drupal-selector, "-wrapper")][1]';
        $input_fallback_xpath = 'ancestor::*[contains(@class, "field-multiple-table") or (@data-drupal-selector and starts-with(@data-drupal-selector, "edit-"))][1]';
        $wrapper = $first_input->find('xpath', $input_wrapper_xpath) ?? $first_input->find('xpath', $input_fallback_xpath);
      }
    }

    if ($wrapper === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'multi-value field wrapper', 'label', $field);
    }

    // Multi-value rows carry name suffixes such as [0][value] and
    // [1][value]; entity reference widgets use [0][target_id].
    $existing_inputs = $wrapper->findAll('xpath', './/input[contains(@name, "[value]") or contains(@name, "[target_id]")]');
    $existing_count = count($existing_inputs);

    if ($existing_count === 0) {
      $existing_inputs = $wrapper->findAll('xpath', './/input[@type="text"]');
      $existing_count = count($existing_inputs);
    }

    $existing_count = max(1, $existing_count);

    $required = count($values);
    $clicks_needed = max(0, $required - $existing_count);

    for ($i = 0; $i < $clicks_needed; $i++) {
      $add_more = NULL;

      foreach ($this->fieldGetAddMoreButtonSelectors() as $css_selector) {
        $add_more = $wrapper->find('css', $css_selector);

        if ($add_more !== NULL) {
          break;
        }
      }

      $add_more ??= $wrapper->find('xpath', './/input[@type="submit" and (contains(@name, "_add_more") or contains(@value, "Add another"))] | .//button[contains(@name, "_add_more") or contains(normalize-space(.), "Add another")]');

      if ($add_more === NULL) {
        throw new ElementNotFoundException($this->getSession()->getDriver(), '"Add another item" button', 'css', implode(', ', $this->fieldGetAddMoreButtonSelectors()));
      }

      $add_more->press();
      $this->getSession()->wait(5000, '(typeof jQuery === "undefined") || (0 === jQuery.active && 0 === jQuery(\':animated\').length)');
    }

    // Re-collect input rows now that any new rows have been added.
    $inputs = $wrapper->findAll('xpath', './/input[contains(@name, "[value]") or contains(@name, "[target_id]")]');

    if (count($inputs) === 0) {
      $inputs = $wrapper->findAll('xpath', './/input[@type="text"]');
    }

    foreach ($values as $index => $value) {
      if (!isset($inputs[$index])) {
        throw new ElementNotFoundException($this->getSession()->getDriver(), sprintf('input row of the multi-value field "%s"', $field), 'index', (string) $index);
      }

      $this->savedValueRequireTextInput($inputs[$index], $value);
      $inputs[$index]->setValue($value);
    }
  }

  /**
   * Get a WYSIWYG field by its id, name, label, value or placeholder.
   *
   * @param string $field
   *   The id, name, label, value or placeholder of the field.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The field the editor is attached to.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   */
  public function fieldGetWysiwyg(string $field): NodeElement {
    $element = $this->getSession()->getPage()->findField($field);

    if ($element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'form field', 'id|name|label|value|placeholder', $field);
    }

    return $element;
  }

  /**
   * Set the value of a color field through a script of the page.
   *
   * @param string $field
   *   The CSS selector of the field.
   * @param string $value
   *   The color.
   */
  protected function fieldSetColorValue(string $field, string $value): void {
    $field_js = json_encode($field, JSON_UNESCAPED_SLASHES);
    $value_js = json_encode($value, JSON_UNESCAPED_SLASHES);
    $script = <<<JS
      (function() {
        var element = document.querySelector({$field_js});
        if (!element) {
          throw new Error('Element not found: ' + {$field_js});
        }
        element.value = {$value_js};
        var event = new Event('change', { bubbles: true });
        element.dispatchEvent(event);
      })();
JS;
    $this->getSession()->evaluateScript($script);
  }

  /**
   * Set the value of a field that carries a WYSIWYG editor.
   *
   * A JavaScript-capable browser driver waits for the CKEditor 4 or CKEditor 5
   * instance attached to the field and fills it; any other one sets the field
   * value directly.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field the editor is attached to.
   * @param string $value
   *   The value, as markup.
   *
   * @throws \RuntimeException
   *   When the field has no ID for the editor to be found by.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the field has no loaded editor after the configured timeout.
   */
  public function fieldSetWysiwygValue(NodeElement $element, string $value): void {
    if (!$this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      $element->setValue($value);
      return;
    }

    $this->getSession()->executeScript(sprintf('%s.setData(%s);', $this->fieldWaitForWysiwygEditor($element), json_encode($value, JSON_UNESCAPED_SLASHES)));
  }

  /**
   * Get the value of a field that carries a WYSIWYG editor.
   *
   * A JavaScript-capable browser driver waits for the CKEditor 4 or CKEditor 5
   * instance attached to the field and reads it; any other one reads the field
   * value directly.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field the editor is attached to.
   *
   * @return string
   *   The value, as markup.
   *
   * @throws \RuntimeException
   *   When the field has no ID for the editor to be found by.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the field has no loaded editor after the configured timeout.
   */
  public function fieldGetWysiwygValue(NodeElement $element): string {
    if (!$this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      $value = $element->getValue();

      return is_string($value) ? $value : '';
    }

    return (string) $this->getSession()->evaluateScript(sprintf('return %s.getData();', $this->fieldWaitForWysiwygEditor($element)));
  }

  /**
   * Wait for the editor of a WYSIWYG field to load.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field the editor is attached to.
   *
   * @return string
   *   A JavaScript expression for the editor instance.
   *
   * @throws \RuntimeException
   *   When the field has no ID for the editor to be found by.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the field has no loaded editor after the configured timeout.
   */
  protected function fieldWaitForWysiwygEditor(NodeElement $element): string {
    $id = (string) $element->getAttribute('id');

    if ($id === '') {
      throw new \RuntimeException('WYSIWYG field must have an ID attribute.');
    }

    $editor = sprintf('%s(%s)', self::FIELD_WYSIWYG_EDITOR_SCRIPT, json_encode($id, JSON_UNESCAPED_SLASHES));

    $this->pageChangeWaitUntil(fn(): bool => (bool) $this->getSession()->evaluateScript(sprintf('return %s !== null;', $editor)), $this->fieldGetWysiwygTimeout(), sprintf('The editor of the WYSIWYG field with the ID "%s" did not load', $id));

    return $editor;
  }

  /**
   * Check whether the markup or the text of a WYSIWYG field contains a value.
   *
   * @param string $field
   *   The id, name, label, value or placeholder of the field, as a step
   *   argument.
   * @param string $value
   *   The value to look for, as a step argument.
   *
   * @return bool
   *   TRUE when the markup or the text contains the value.
   */
  protected function fieldIsInWysiwyg(string $field, string $value): bool {
    $markup = $this->fieldGetWysiwygValue($this->fieldGetWysiwyg($this->stringFixStepArgument($field)));
    $value = $this->stringFixStepArgument($value);

    return str_contains($markup, $value) || str_contains($this->fieldExtractMarkupText($markup), $this->stringNormalizeWhitespace(str_replace("\u{00A0}", ' ', $value)));
  }

  /**
   * Extract the text a reader sees from markup.
   *
   * @param string $markup
   *   The markup.
   *
   * @return string
   *   The text, with every run of whitespace as 1 space.
   */
  protected function fieldExtractMarkupText(string $markup): string {
    // Text on either side of a block boundary does not run together.
    $spaced = (string) preg_replace('/<(?=\/?(?:address|article|aside|blockquote|br|caption|dd|details|div|dl|dt|fieldset|figcaption|figure|footer|form|h[1-6]|header|hr|legend|li|main|nav|ol|p|pre|section|summary|table|td|th|tr|ul)\b)/i', ' <', $markup);
    $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return $this->stringNormalizeWhitespace(str_replace("\u{00A0}", ' ', $text));
  }

  /**
   * Remove a value from the selection of a select.
   *
   * A select without the `multiple` attribute is cleared.
   *
   * @param \Behat\Mink\Element\NodeElement $select_field
   *   The select.
   * @param string $value
   *   The value of the option to remove.
   */
  public function fieldUnselectValue(NodeElement $select_field, string $value): void {
    if (!$select_field->hasAttribute('multiple')) {
      $select_field->setValue('');
      return;
    }

    $current_values = $select_field->getValue();

    // @codeCoverageIgnoreStart
    if (!is_array($current_values)) {
      $current_values = $current_values ? [$current_values] : [];
    }

    // @codeCoverageIgnoreEnd
    $select_field->setValue(array_values(array_filter(array_diff($current_values, [$value]), is_string(...))));
  }

  /**
   * Find a field by its id, name, label or value.
   *
   * @param string $field
   *   The id, name, label or value of the field.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The field, or NULL when the page has none.
   */
  public function fieldFind(string $field): ?NodeElement {
    $page = $this->getSession()->getPage();

    return $page->findField($field) ?? $page->findById($field);
  }

  /**
   * Get a field by its id, name, label or value.
   *
   * @param string $field
   *   The id, name, label or value of the field.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The field.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   */
  public function fieldGet(string $field): NodeElement {
    $field_element = $this->fieldFind($field);

    if ($field_element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'form field', 'id|name|label|value', $field);
    }

    return $field_element;
  }

  /**
   * Get the value of a field that holds a single value.
   *
   * @param string $field
   *   The id, name, label or value of the field.
   *
   * @return string
   *   The value, or an empty string for an empty field or an unchecked
   *   checkbox.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the field takes several values, as a multiple select does.
   */
  public function fieldGetValue(string $field): string {
    $value = $this->fieldGet($field)->getValue();

    if (is_array($value)) {
      throw new ExpectationException(sprintf('The field "%s" takes several values, but a single value is required.', $field), $this->getSession()->getDriver());
    }

    return (string) $value;
  }

  /**
   * Get a select by its id, name or label.
   *
   * @param string $selector
   *   The id, name or label of the select.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The select.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such select.
   */
  public function fieldGetSelect(string $selector): NodeElement {
    $select_field = $this->getSession()->getPage()->findField($selector);

    if ($select_field === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'select', 'id|name|label', $selector);
    }

    return $select_field;
  }

  /**
   * Find an option of a select by its value or text.
   *
   * @param string $selector
   *   The id, name or label of the select.
   * @param string $option
   *   The value or text of the option.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The option, or NULL when the select has none.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such select.
   */
  public function fieldFindSelectOption(string $selector, string $option): ?NodeElement {
    return $this->fieldGetSelect($selector)->find('named', ['option', $option]);
  }

  /**
   * Get an option of a select by its value or text.
   *
   * @param string $selector
   *   The id, name or label of the select.
   * @param string $option
   *   The value or text of the option.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The option.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such select, or the select has no such option.
   */
  public function fieldGetSelectOption(string $selector, string $option): NodeElement {
    $option_element = $this->fieldFindSelectOption($selector, $option);

    if ($option_element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), sprintf('option in the select "%s"', $selector), 'value|text', $option);
    }

    return $option_element;
  }

  /**
   * Get a radio button by its id, name, label or value.
   *
   * @param string $selector
   *   The id, name, label or value of the radio button.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The radio button.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such radio button.
   */
  public function fieldGetRadioButton(string $selector): NodeElement {
    $radio_button = $this->getSession()->getPage()->findField($selector);

    if ($radio_button === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'radio button', 'id|name|label|value', $selector);
    }

    return $radio_button;
  }

  /**
   * CSS selectors for the "Add another item" button.
   *
   * Returned selectors are tried in order. They come from the
   * `field.add_more_button_selectors` option, so a custom theme or widget
   * implementation sets its own there.
   *
   * @return array<int, string>
   *   CSS selectors to probe for the add-another-item button.
   */
  public function fieldGetAddMoreButtonSelectors(): array {
    return $this->getOptionArray('field', 'add_more_button_selectors');
  }

  /**
   * CSS selectors that indicate a required-field marker.
   *
   * A single-class selector such as `.form-required` and a bare-attribute
   * selector such as `[required]` are also read off the field and its label.
   * Every selector is matched against the label's subtree.
   *
   * @return array<int, string>
   *   CSS selectors to probe for a required marker.
   */
  public function fieldGetRequiredMarkerSelectors(): array {
    return $this->getOptionArray('field', 'required_marker_selectors');
  }

  /**
   * Return the longest time to wait for a WYSIWYG editor to load, in seconds.
   *
   * Default: 5.
   */
  public function fieldGetWysiwygTimeout(): int {
    return $this->getOptionInt('field', 'wysiwyg_timeout');
  }

  /**
   * Check if a given field element is marked as required.
   *
   * Checks the configured marker selectors against the field, then against
   * the associated label. Next, a `*` character in the label text is checked,
   * then any descendant of the label matching a selector.
   */
  public function fieldIsMarkedRequired(NodeElement $field_element): bool {
    $selectors = $this->fieldGetRequiredMarkerSelectors();

    if ($this->fieldMatchesMarker($field_element, $selectors)) {
      return TRUE;
    }

    $page = $this->getSession()->getPage();

    $field_id = $field_element->getAttribute('id');
    $label = NULL;

    if ($field_id !== NULL && $field_id !== '') {
      $label = $page->find('xpath', sprintf('//label[@for=%s]', $this->fieldXpathLiteral($field_id)));
    }

    $label ??= $field_element->find('xpath', 'ancestor::label[1]');

    if ($label instanceof NodeElement) {
      if ($this->fieldMatchesMarker($label, $selectors)) {
        return TRUE;
      }

      if (str_contains($label->getText(), '*')) {
        return TRUE;
      }

      foreach ($selectors as $selector) {
        if ($label->find('css', $selector) !== NULL) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

  /**
   * Check whether an element itself carries one of the marker selectors.
   *
   * Mink can search within an element but cannot test the element against a
   * selector. The 2 selector shapes the markers use are read off the element
   * directly instead.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The element to test.
   * @param array<int, string> $selectors
   *   CSS selectors that mark a field as required.
   *
   * @return bool
   *   TRUE when the element carries one of the selectors.
   */
  protected function fieldMatchesMarker(NodeElement $element, array $selectors): bool {
    foreach ($selectors as $selector) {
      if (preg_match('/^\.([\w-]+)$/', $selector, $matches) === 1 && $element->hasClass($matches[1])) {
        return TRUE;
      }

      if (preg_match('/^\[([\w-]+)]$/', $selector, $matches) === 1 && $element->hasAttribute($matches[1])) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * The path of the current page.
   *
   * @return string
   *   The path component of the current URL.
   */
  protected function fieldCurrentPath(): string {
    return (string) parse_url((string) $this->getSession()->getCurrentUrl(), PHP_URL_PATH);
  }

  /**
   * Wrap a string in an XPath-safe literal.
   *
   * Handles strings containing single quotes, double quotes, or both.
   */
  protected function fieldXpathLiteral(string $value): string {
    if (!str_contains($value, "'")) {
      return "'" . $value . "'";
    }

    if (!str_contains($value, '"')) {
      return '"' . $value . '"';
    }

    $parts = explode("'", $value);
    return "concat('" . implode("', \"'\", '", $parts) . "')";
  }

  /**
   * Disable browser validation for forms.
   *
   * A selector that matches no form raises no error.
   *
   * @param string|null $selector
   *   The CSS selector for form(s), or NULL for every form on the page.
   */
  public function fieldDisableFormValidation(?string $selector = NULL): void {
    $selector ??= 'form';
    $selector_js = json_encode($selector, JSON_UNESCAPED_SLASHES);

    $script = <<<JS
      (function() {
        var forms = document.querySelectorAll({$selector_js});
        if (forms.length > 0) {
          forms.forEach(function(form) {
            form.setAttribute('novalidate', 'novalidate');
          });
        }
      })();
JS;

    $this->getSession()->executeScript($script);
  }

  /**
   * Fill in 1 input of a datetime field.
   *
   * @param string $label
   *   The field label text.
   * @param string $part
   *   The field part: 'value' for single/start or 'end_value' for end.
   * @param string $field
   *   The field type: 'date' or 'time'.
   * @param string $value
   *   The value to set.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   If the datetime field part cannot be located.
   */
  protected function fieldFillDatetimeInput(string $label, string $part, string $field, string $value): void {
    $xpath = sprintf(
      '//label[contains(text(), "%s")]/..//input[contains(@name, "[%s][%s]")]',
      $label,
      $part,
      $field
    );

    $page = $this->getSession()->getPage();
    $element = $page->find('xpath', $xpath);

    // Drupal's datetime widget renders the label as a <span>, so that is the
    // fallback.
    if ($element === NULL) {
      $xpath = sprintf(
        '//span[contains(text(), "%s")]/../..//input[contains(@name, "[%s][%s]")]',
        $label,
        $part,
        $field
      );
      $element = $page->find('xpath', $xpath);
    }

    if ($element === NULL) {
      $xpath = sprintf(
        '//*[contains(text(), "%s")]/ancestor::div[contains(@class, "field--")]//input[contains(@name, "[%s][%s]")]',
        $label,
        $part,
        $field
      );
      $element = $page->find('xpath', $xpath);
    }

    if ($element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'datetime field', 'label', $label . ' (' . $part . '/' . $field . ')');
    }

    $this->savedValueRequireTextInput($element, $value);
    $element->setValue($value);
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function fieldConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, strips HTML5 validation after each step from every form of a `@disable-form-validation` scenario, and from the forms `the browser validation for the form :selector is disabled` names. If `FALSE`, the tag does nothing, and that step strips validation only from the page it runs on.'),
      new Option(
        'add_more_button_selectors',
        default: ['input[value="Add another item"]', 'button.field-add-more-submit'],
        description: 'The CSS selectors of the "Add another item" button of a multi-value field, tried in order within the field\'s wrapper. When none matches, the step looks for a submit input whose name contains `_add_more` or whose value contains `Add another`, or a button whose name contains `_add_more` or whose text contains `Add another`.'
      ),
      new Option('required_marker_selectors', default: ['.form-required', '[required]'], description: "The CSS selectors that mark a field as required, checked on the field, on its label and inside the label. On the field and the label, only a class such as `.form-required` or an attribute such as `[required]` counts. A `*` in the label's text also marks the field as required."),
      new Option('wysiwyg_timeout', default: 5, description: 'The longest time, in seconds, the WYSIWYG steps wait for the CKEditor 4 or CKEditor 5 editor of the field to load. A browser driver that cannot run JavaScript reads and fills the plain text area instead.'),
    ];
  }

}
