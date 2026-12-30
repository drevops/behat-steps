<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Registry;

/**
 * Interface for saved value registries that know where a text comes from.
 */
interface SavedValueOriginInterface {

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
   * Whether a string may hold a saved value of any step of the scenario.
   *
   * @param string $text
   *   The string, such as a user name that an earlier step set.
   *
   * @return bool
   *   TRUE when mayHoldSavedValue() is TRUE or was TRUE when
   *   keepTextOrigin() received the string, and when the string is a saved
   *   value that no step of the scenario wrote.
   */
  public function mayHoldSavedValueOfScenario(string $text): bool;

  /**
   * Records a string that the suite made itself, such as a random password.
   */
  public function addWrittenText(string $text): void;

  /**
   * Keeps what is known about a string until the scenario ends.
   *
   * @param string $text
   *   The string, such as the password of a user that the step creates.
   */
  public function keepTextOrigin(string $text): void;

}
