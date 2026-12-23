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
   * Parse a part of a command line up to the word a saved value joins.
   *
   * @param string $text
   *   The text between the previous saved value, or the start of the command
   *   line, and the next one.
   * @param string|null $word
   *   The word open before the text, or NULL for none.
   * @param string|null $quote
   *   The quote open before the text, or NULL for none.
   * @param bool $is_shell
   *   Whether a shell reads the command line, so operators separate words and
   *   '#' starts a comment.
   *
   * @return array{0: string|null, 1: string|null}
   *   The word open at the end of the text without its quotes, or NULL between
   *   words, and the quote open there: a quote character, '#' inside a comment
   *   or NULL for none.
   *
   * @throws \RuntimeException
   *   When the text ends in a backslash that escapes what follows, or holds a
   *   "$'" quote of a shell.
   */
  protected function savedValueParseWord(string $text, ?string $word, ?string $quote, bool $is_shell): array {
    $separators = $is_shell ? " \t\n;|&()<>" : " \t\n\r\v\f";
    $length = strlen($text);

    for ($i = 0; $i < $length; $i++) {
      $char = $text[$i];

      if ($quote === '#') {
        $quote = $char === "\n" ? NULL : $quote;

        continue;
      }

      if ($char === '\\' && $quote !== "'") {
        // Inside double quotes, a backslash escapes only these characters.
        if ($quote === '"' && $i + 1 < $length && !str_contains($is_shell ? "$`\"\\\n" : '"\\', $text[$i + 1])) {
          $word .= $char;

          continue;
        }

        $i++;

        if ($i === $length) {
          throw new \RuntimeException('A backslash comes right before a "{{ name }}" token, so it would escape the saved value. Write the backslash twice.');
        }

        // A shell drops an escaped line break without starting a word.
        if (!$is_shell || $text[$i] !== "\n") {
          $word .= $text[$i];
        }

        continue;
      }

      if ($char === $quote) {
        $quote = NULL;
      }
      elseif ($quote !== NULL) {
        $word .= $char;
      }
      elseif ($char === '"' || $char === "'") {
        // A shell joins lines at an escaped line break, so it can split "$'".
        if ($is_shell && $char === "'" && preg_match('/\$(\\\\\n)*\z/', substr($text, 0, $i)) === 1) {
          throw new \RuntimeException('A "$\'" quote comes before a "{{ name }}" token, and shells disagree on where it ends. Use another quote.');
        }

        // An empty quoted part still makes a word.
        $word ??= '';
        $quote = $char;
      }
      elseif (str_contains($separators, $char)) {
        $word = NULL;
      }
      elseif ($is_shell && $char === '#' && $word === NULL) {
        $quote = '#';
      }
      else {
        $word .= $char;
      }
    }

    return [$word, $quote];
  }

}
