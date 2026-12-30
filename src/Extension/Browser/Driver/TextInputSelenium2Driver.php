<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Driver;

use Behat\Mink\Driver\Selenium2Driver;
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
    $this->isTextOnly = TRUE;

    try {
      $fill();
    }
    finally {
      $this->isTextOnly = FALSE;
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
    if (!is_string($value) || (!$this->isTextOnly && $this->savedValueRegistry?->mayHoldSavedValue($value) !== TRUE)) {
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

}
