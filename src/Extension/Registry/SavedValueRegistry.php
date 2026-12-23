<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Registry;

/**
 * Holds the values the running scenario saved.
 *
 * @see \DrevOps\BehatSteps\Extension\Listener\BackendListener
 * @see \DrevOps\BehatSteps\Extension\Call\SavedValueFilter
 */
final class SavedValueRegistry implements SavedValueRegistryInterface {

  /**
   * Matches 1 '{{ name }}' token, capturing the still-untrimmed name.
   */
  protected const string TOKEN_REGEX = '/\{\{([^{}\r\n]+)\}\}/';

  /**
   * Saved values, keyed by name.
   *
   * @var array<array-key, string>
   */
  protected array $values = [];

  /**
   * What defines each reserved name, keyed by name.
   *
   * @var array<array-key, string>
   */
  protected array $reserved = [];

  /**
   * {@inheritdoc}
   */
  public function set(string $name, string $value): void {
    $name = trim($name);

    if (preg_match('/^[^{}\r\n]+\z/', $name) !== 1) {
      throw new \RuntimeException(sprintf('The name of a saved value must not be empty or contain a brace or a line break, but "%s" was given.', $name));
    }

    if (isset($this->reserved[$name])) {
      throw new \RuntimeException(sprintf('The value cannot be saved as "%s", because %s already defines that name. Save it under another name.', $name, $this->reserved[$name]));
    }

    $this->values[$name] = $value;
  }

  /**
   * {@inheritdoc}
   */
  public function has(string $name): bool {
    return isset($this->values[trim($name)]);
  }

  /**
   * {@inheritdoc}
   */
  public function reserve(array $names, string $source): void {
    foreach ($names as $name) {
      $this->reserved[trim($name)] = $source;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function substitute(string $text): string {
    $result = preg_replace_callback(self::TOKEN_REGEX, fn(array $matches): string => $this->values[trim($matches[1])] ?? $matches[0], $text);

    return $result ?? $text;
  }

  /**
   * {@inheritdoc}
   */
  public function clear(): void {
    $this->values = [];
    $this->reserved = [];
  }

}
