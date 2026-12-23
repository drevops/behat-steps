<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Saves values that later steps use as `{{ name }}` tokens.
 *
 * Every context of the suite shares the saved values, and they last until the
 * scenario ends. A token resolves in step arguments, table cells and
 * multi-line text, after every other token has been replaced.
 */
trait SavedValueTrait {

  /**
   * The registry holding the running scenario's saved values.
   */
  protected ?SavedValueRegistryInterface $savedValueRegistry = NULL;

  /**
   * Sets the saved value registry.
   *
   * @internal
   *   Injection point called by the context initializer.
   */
  public function savedValueSetRegistry(SavedValueRegistryInterface $registry): void {
    $this->savedValueRegistry = $registry;
  }

  /**
   * Returns the saved value registry, creating a standalone one on first use.
   *
   * Only the registry the extension injects resolves tokens in later steps.
   */
  public function savedValueGetRegistry(): SavedValueRegistryInterface {
    return $this->savedValueRegistry ??= new SavedValueRegistry();
  }

  /**
   * Save a value for later steps to use as a `{{ name }}` token.
   *
   * A value saved under the same name is replaced.
   *
   * @param string $name
   *   The name the token refers to the value by.
   * @param string $value
   *   The value, substituted as plain text.
   *
   * @code
   *   $this->savedValueSet('order_id', '42');
   * @endcode
   *
   * @throws \RuntimeException
   *   When the name is empty, holds a brace or a line break, or is a key the
   *   `mapping.groups` option configures.
   */
  public function savedValueSet(string $name, string $value): void {
    $this->savedValueGetRegistry()->set($name, $value);
  }

  /**
   * Whether the scenario has saved a value under a name.
   */
  public function savedValueExists(string $name): bool {
    return $this->savedValueGetRegistry()->has($name);
  }

  /**
   * Substitute the tokens naming saved values in a string.
   *
   * A step's arguments arrive with their tokens replaced, so only text from
   * elsewhere, such as a file, needs this call.
   *
   * @param string $text
   *   The text to replace tokens in.
   *
   * @return string
   *   The text, with a token that names no saved value left as written.
   */
  public function savedValueSubstitute(string $text): string {
    return $this->savedValueGetRegistry()->substitute($text);
  }

  /**
   * Find the quote character left open at the end of a command line.
   *
   * @param string $command_line
   *   The command line, quoted as a POSIX shell reads it.
   *
   * @return string|null
   *   The quote character, or NULL outside quotes.
   *
   * @throws \RuntimeException
   *   When the command line ends in a backslash that escapes what follows.
   */
  protected function savedValueFindOpenQuote(string $command_line): ?string {
    $quote = NULL;
    $length = strlen($command_line);

    for ($i = 0; $i < $length; $i++) {
      $char = $command_line[$i];

      if ($char === '\\' && $quote !== "'") {
        $i++;

        if ($i === $length) {
          throw new \RuntimeException('A backslash comes right before a "{{ name }}" token, so it would escape the saved value. Write the backslash twice.');
        }

        continue;
      }

      if ($char === $quote) {
        $quote = NULL;
      }
      elseif ($quote === NULL && ($char === '"' || $char === "'")) {
        $quote = $char;
      }
    }

    return $quote;
  }

}
