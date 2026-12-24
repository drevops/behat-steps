<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\PageChangeTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Type in autocomplete fields and pick from their suggestions.
 *
 * - Type a value and leave the list of suggestions open.
 * - Select a suggestion by its text.
 * - Assert that a field offers a suggestion.
 *
 * The list of a field is the menu of its jQuery UI autocomplete, which Drupal
 * uses, or the element its `aria-controls` or `aria-owns` attribute names. A
 * suggestion of another field on the page never matches.
 *
 * A step waits for a suggestion to appear, so no other wait is needed between
 * typing and selecting.
 *
 * @title Autocomplete fields
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait AutocompleteTrait {

  use PageChangeTrait;
  use SavedValueTrait;
  use StringTrait;

  /**
   * Script starting the search of a field, given the XPath of the field.
   *
   * Browser drivers take the focus away from a field after typing in it, which
   * cancels a pending search and closes the list.
   */
  protected const string AUTOCOMPLETE_SEARCH_SCRIPT = <<<'JS'
    (function (xpath) {
      var field = document.evaluate(xpath, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue;
      field.focus();
      field.dispatchEvent(new Event('input', {bubbles: true}));
    }(%s));
    JS;

  /**
   * Expression for the ID of a field's list, given the XPath of the field.
   */
  protected const string AUTOCOMPLETE_LIST_SCRIPT = <<<'JS'
    (function (xpath) {
      var field = document.evaluate(xpath, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue;
      if (typeof jQuery !== 'undefined' && jQuery(field).data('ui-autocomplete')) {
        return jQuery(field).autocomplete('widget').attr('id') || '';
      }
      return field.getAttribute('aria-controls') || field.getAttribute('aria-owns') || '';
    }(%s))
    JS;

  /**
   * Type a value in an autocomplete field and leave its suggestions open.
   *
   * The value replaces the one the field holds.
   *
   * @code
   * When I type "Lau" in the autocomplete field "Related article"
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[When('I type :value in the autocomplete field :field')]
  public function autocompleteType(string $value, string $field): void {
    $element = $this->autocompleteGetField($field);

    $this->savedValueRequireTextInput($element, $value);
    $element->setValue($this->stringFixStepArgument($value));
    $this->getSession()->executeScript(sprintf(self::AUTOCOMPLETE_SEARCH_SCRIPT, json_encode($element->getXpath(), JSON_UNESCAPED_SLASHES)));
  }

  /**
   * Select a suggestion of an autocomplete field.
   *
   * The suggestion is matched by its whole text, as the list shows it.
   *
   * @code
   * When I select the suggestion "Launch" in the autocomplete field "Related article"
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[When('I select the suggestion :suggestion in the autocomplete field :field')]
  public function autocompleteSelectSuggestion(string $suggestion, string $field): void {
    $this->autocompleteGetSuggestion($suggestion, $field)->click();
  }

  /**
   * Assert that an autocomplete field shows a suggestion.
   *
   * The suggestion is matched by its whole text, as the list shows it.
   *
   * @code
   * Then I should see the suggestion "Launch" in the autocomplete field "Related article"
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[Then('I should see the suggestion :suggestion in the autocomplete field :field')]
  public function autocompleteAssertSuggestionExists(string $suggestion, string $field): void {
    $this->autocompleteGetSuggestion($suggestion, $field);
  }

  /**
   * Get an autocomplete field by its id, name, label or placeholder.
   *
   * @param string $field
   *   The id, name, label or placeholder of the field.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The field.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   */
  public function autocompleteGetField(string $field): NodeElement {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    $field = $this->stringFixStepArgument($field);
    $element = $this->getSession()->getPage()->findField($field);

    if ($element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'autocomplete field', 'id|name|label|placeholder', $field);
    }

    return $element;
  }

  /**
   * Get a suggestion of an autocomplete field, waiting for it to appear.
   *
   * @param string $suggestion
   *   The whole text of the suggestion.
   * @param string $field
   *   The id, name, label or placeholder of the field.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The suggestion.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the page has no such field, or the suggestion does not appear
   *   within the configured timeout.
   */
  public function autocompleteGetSuggestion(string $suggestion, string $field): NodeElement {
    $element = $this->autocompleteGetField($field);
    $suggestion = $this->stringFixStepArgument($suggestion);

    return $this->pageChangeWaitUntil(fn(): ?NodeElement => $this->autocompleteFindSuggestion($suggestion, $element), $this->autocompleteGetTimeout(), sprintf('The suggestion "%s" did not appear in the autocomplete field "%s"', $suggestion, $field));
  }

  /**
   * Find a visible suggestion of an autocomplete field.
   *
   * @param string $suggestion
   *   The whole text of the suggestion.
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The suggestion, or NULL when the field does not show it.
   */
  protected function autocompleteFindSuggestion(string $suggestion, NodeElement $element): ?NodeElement {
    $list_id = (string) $this->getSession()->evaluateScript('return ' . sprintf(self::AUTOCOMPLETE_LIST_SCRIPT, json_encode($element->getXpath(), JSON_UNESCAPED_SLASHES)) . ';');
    $list = $list_id === '' ? NULL : $this->getSession()->getPage()->findById($list_id);
    $text = $this->stringNormalizeWhitespace($suggestion);

    foreach ($list?->findAll('css', 'li, [role="option"]') ?? [] as $item) {
      if ($item->isVisible() && $this->stringNormalizeWhitespace($item->getText()) === $text) {
        return $item;
      }
    }

    return NULL;
  }

  /**
   * Return the longest time to wait for a suggestion, in seconds.
   *
   * Default: 5.
   */
  public function autocompleteGetTimeout(): int {
    return $this->getOptionInt('autocomplete', 'timeout');
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function autocompleteConfigSchema(): array {
    return [
      new Option('timeout', default: 5, description: 'The longest time, in seconds, the autocomplete steps wait for a suggestion to appear.'),
    ];
  }

}
