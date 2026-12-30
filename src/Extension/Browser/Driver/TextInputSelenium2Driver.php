<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Driver;

use Behat\Mink\Driver\Selenium2Driver;
use DrevOps\BehatSteps\Extension\Registry\SavedValueOriginInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;
use WebDriver\Key;

/**
 * Selenium2 driver that types a saved value as text into any field.
 *
 * Each line of the value starts with the WebDriver key that releases the
 * modifier keys. The key types nothing, and the line names no file, so the
 * value is text in a field of any type.
 */
final class TextInputSelenium2Driver extends Selenium2Driver implements TextInputDriverInterface {

  /**
   * A date or a time, as the value of a 'date' or a 'time' input.
   */
  protected const string DATE_TIME_PATTERN = '/^(?:\d{4,6}-\d\d-\d\d|\d\d:\d\d(?::\d\d(?:\.\d{1,3})?)?)\z/';

  /**
   * The registry that substituted the arguments of the running step.
   */
  protected ?SavedValueRegistryInterface $savedValueRegistry = NULL;

  /**
   * Whether every value is text, whatever the running step holds.
   */
  protected bool $isTextOnly = FALSE;

  /**
   * Sets the registry that knows the text of the running step.
   */
  public function setSavedValueRegistry(SavedValueRegistryInterface $registry): void {
    $this->savedValueRegistry = $registry;
  }

  /**
   * {@inheritdoc}
   */
  public function fillAsText(callable $fill): void {
    $is_text_only = $this->isTextOnly;
    $this->isTextOnly = TRUE;

    try {
      $fill();
    }
    finally {
      $this->isTextOnly = $is_text_only;
    }
  }

  /**
   * {@inheritdoc}
   *
   * @param string $xpath
   *   The XPath of the field.
   * @param string|bool|list<string> $value
   *   The value.
   */
  public function setValue($xpath, $value): void {
    if (!is_string($value) || (!$this->isTextOnly && !$this->mayHoldSavedValue($value))) {
      parent::setValue($xpath, $value);

      return;
    }

    // Firefox assigns the text to a date or a time field without typing it, so
    // the value has to stay valid. It names no path.
    if (preg_match(self::DATE_TIME_PATTERN, $value) === 1) {
      parent::setValue($xpath, $value);

      return;
    }

    $tag = strtolower($this->getTagName($xpath));
    $type = $tag === 'input' ? strtolower((string) $this->getAttribute($xpath, 'type')) : '';

    // These fields compare the value with their options instead of typing it.
    if ($tag === 'select' || $type === 'radio') {
      $this->selectOption($xpath, $value);

      return;
    }

    if ($type === 'checkbox') {
      (bool) $value ? $this->check($xpath) : $this->uncheck($xpath);

      return;
    }

    parent::setValue($xpath, Key::NULL_KEY . str_replace("\n", "\n" . Key::NULL_KEY, $value));
  }

  /**
   * Whether a value may hold a saved value of the running step.
   *
   * Every value counts when the registry does not know where a text comes
   * from.
   */
  protected function mayHoldSavedValue(string $value): bool {
    if ($this->savedValueRegistry instanceof SavedValueOriginInterface) {
      return $this->savedValueRegistry->mayHoldSavedValue($value);
    }

    return $this->savedValueRegistry instanceof SavedValueRegistryInterface;
  }

}
