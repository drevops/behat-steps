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
   * Matches 1 '{{ name }}' token, capturing the whole token.
   */
  protected const string TOKEN_REGEX = '/(\{\{[^{}\r\n]+\}\})/';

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
      throw $this->createReservedException($name, $this->reserved[$name]);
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
      $name = trim($name);

      if (isset($this->values[$name])) {
        throw $this->createReservedException($name, $source);
      }

      $this->reserved[$name] = $source;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function substitute(string $text): string {
    return implode('', array_map(static fn(array $piece): string => $piece['value'] ?? $piece['text'], $this->split($text)));
  }

  /**
   * {@inheritdoc}
   */
  public function split(string $text): array {
    $pieces = [];

    // A capturing split alternates literal text and tokens.
    foreach (preg_split(self::TOKEN_REGEX, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text] as $index => $piece) {
      $value = $index % 2 === 1 ? $this->values[trim(substr($piece, 2, -2))] ?? NULL : NULL;
      $pieces[] = ['text' => $piece, 'value' => $value];
    }

    return $pieces;
  }

  /**
   * {@inheritdoc}
   */
  public function clear(): void {
    $this->values = [];
    $this->reserved = [];
  }

  /**
   * Create the exception for a value saved under a reserved name.
   */
  protected function createReservedException(string $name, string $source): \RuntimeException {
    return new \RuntimeException(sprintf('The value cannot be saved as "%s", because %s already defines that name. Save it under another name.', $name, $source));
  }

}
