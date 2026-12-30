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
   * Returns the pieces a substituted string was built from.
   *
   * @param string $text
   *   The string as substitute() returned it.
   *
   * @return array<int, array{text: string, value: string|null}>|null
   *   The pieces split() returned for the string before its tokens were
   *   replaced, or NULL when no saved value is part of the string.
   */
  public function getPieces(string $text): ?array;

  /**
   * Whether a string may hold a saved value of the running step.
   *
   * A step can build a new string from its arguments, so every string counts
   * in a step that received a saved value, except the ones the step wrote.
   *
   * @param string $text
   *   The string, such as the value a browser driver is about to type.
   */
  public function mayHoldSavedValue(string $text): bool;

  /**
   * Drops the record of every substitution and keeps the saved values.
   *
   * The record is keyed by the resulting string, so it must not outlive the
   * step whose arguments it describes.
   */
  public function clearSubstitutions(): void;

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
   * Drops every saved value, reserved name and record of a substitution.
   */
  public function clear(): void;

}
