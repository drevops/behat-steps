<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Registry;

/**
 * Interface for classes that hold the values the running scenario saved.
 */
interface SavedValueRegistryInterface {

  /**
   * Saves a value, replacing any value saved under the same name.
   *
   * @param string $name
   *   The name a '{{ name }}' token refers to the value by. Surrounding
   *   whitespace is ignored.
   * @param string $value
   *   The value.
   *
   * @throws \RuntimeException
   *   When the name is empty, holds a brace or a line break, or is reserved.
   */
  public function set(string $name, string $value): void;

  /**
   * Whether a value is saved under a name.
   */
  public function has(string $name): bool;

  /**
   * Reserves names that no value can be saved under.
   *
   * @param array<int, string> $names
   *   The names to reserve.
   * @param string $source
   *   What defines the names, as a phrase completing "because ... already
   *   defines that name".
   *
   * @throws \RuntimeException
   *   When a value is already saved under one of the names.
   */
  public function reserve(array $names, string $source): void;

  /**
   * Replaces every token naming a saved value in a string.
   *
   * The string is read once, so a token inside a saved value stays as it is.
   * A token naming nothing saved stays as written.
   */
  public function substitute(string $text): string;

  /**
   * Splits a string at its tokens.
   *
   * @param string $text
   *   The text to split.
   *
   * @return array<int, array{text: string, value: string|null}>
   *   The pieces in order. Their texts joined are the string itself, and
   *   'value' is the saved value of a token naming one, NULL otherwise.
   */
  public function split(string $text): array;

  /**
   * Drops every saved value and every reserved name.
   */
  public function clear(): void;

}
