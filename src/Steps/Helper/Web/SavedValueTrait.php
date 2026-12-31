<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Element\NodeElement;
use DrevOps\BehatSteps\Extension\Call\SavedValueValidator;
use DrevOps\BehatSteps\Extension\Registry\SavedValueOriginInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Saves values that later steps use as `{{ name }}` tokens.
 *
 * Every context of the suite shares the saved values, and they last until the
 * scenario ends. A token resolves in step arguments, table cells and
 * multi-line text, after every other token has been replaced.
 *
 * @phpstan-require-extends \Behat\MinkExtension\Context\RawMinkContext
 */
trait SavedValueTrait {

  /**
   * The sprintf() format of a placeholder that stands in for a saved value.
   *
   * A field cell reads a lowercase letter, a digit or an underscore before a
   * colon as the end of a column name, so the format ends with none of them.
   */
  protected const string SAVED_VALUE_PLACEHOLDER = '«%d»';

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
   * Rebuild a step argument with each saved value in it replaced.
   *
   * @param string $text
   *   The argument, or a table cell, with its tokens already substituted.
   * @param callable(string): string $replace
   *   Returns the text that takes the place of a saved value.
   *
   * @return string|null
   *   The rebuilt text, or NULL when the argument holds no saved value.
   */
  protected function savedValueReplace(string $text, callable $replace): ?string {
    return $this->savedValueCreateValidator()->replace($text, $replace);
  }

  /**
   * Rebuild a step argument with a placeholder in place of each saved value.
   *
   * A placeholder holds no quote, backslash, bracket, separator or whitespace,
   * so a parser reads it as text. strtr() with the map puts the values back.
   *
   * @param string $text
   *   The argument, or a table cell, with its tokens already substituted.
   * @param array<string, string> $saved_values
   *   The saved values, keyed by placeholder. The values in the text are added
   *   to it, so several texts can share 1 map.
   * @param string|null $other_text
   *   Further text that no placeholder may match, such as the other cells that
   *   share the map.
   *
   * @return string|null
   *   The rebuilt text, or NULL when the argument holds no saved value.
   */
  protected function savedValueExtract(string $text, array &$saved_values, ?string $other_text = NULL): ?string {
    $index = count($saved_values);

    return $this->savedValueReplace($text, static function (string $saved_value) use ($text, $other_text, &$saved_values, &$index): string {
      // The text can hold the same characters as a placeholder.
      do {
        $placeholder = sprintf(static::SAVED_VALUE_PLACEHOLDER, $index++);
      } while (isset($saved_values[$placeholder]) || str_contains($text, $placeholder) || str_contains((string) $other_text, $placeholder));

      $saved_values[$placeholder] = $saved_value;

      return $placeholder;
    });
  }

  /**
   * Require the saved values in a path to stay below what the step wrote.
   *
   * A path without a saved value is not checked.
   *
   * @param string $text
   *   The argument or the table cell that holds the path, or several paths.
   * @param string $subject
   *   What the path belongs to, such as 'the field "field_file"'.
   *
   * @throws \RuntimeException
   *   When a saved value adds a URL scheme, an absolute path or a '..' segment.
   */
  protected function savedValueRequireRelativePath(string $text, string $subject): void {
    $this->savedValueCreateValidator()->requireRelativePath($text, $subject);
  }

  /**
   * Whether a saved value supplies the start of a path.
   *
   * @param string $text
   *   The argument or the table cell that holds the path.
   *
   * @return bool
   *   TRUE when the step wrote no directory or scheme before the first saved
   *   value, FALSE when it did or when the path holds no saved value.
   */
  protected function savedValueStartsPath(string $text): bool {
    return $this->savedValueCreateValidator()->startsPath($text);
  }

  /**
   * Require the saved values in a comma-separated list to add no item.
   *
   * @param string $text
   *   The argument or the table cell that holds the list.
   * @param string $subject
   *   What the list holds, such as 'the roles'.
   *
   * @throws \RuntimeException
   *   When a saved value holds a comma.
   */
  protected function savedValueRequireSingleItem(string $text, string $subject): void {
    $this->savedValueCreateValidator()->requireSingleItem($text, $subject);
  }

  /**
   * Require a field that takes a saved value to be no file input.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field to fill.
   * @param string $value
   *   The value, as the step received it or built it.
   *
   * @throws \RuntimeException
   *   When the value may hold a saved value and the field is a file input, or
   *   the browser driver cannot type the value as text.
   */
  protected function savedValueRequireTextInput(NodeElement $element, string $value): void {
    $this->savedValueCreateValidator()->requireTextInput($element, $value, $this->getSession()->getDriver());
  }

  /**
   * Record a string that the suite made itself as holding no saved value.
   *
   * @param string $text
   *   The string, such as a random password.
   */
  protected function savedValueAddWrittenText(string $text): void {
    $registry = $this->savedValueGetRegistry();

    if ($registry instanceof SavedValueOriginInterface) {
      $registry->addWrittenText($text);
    }
  }

  /**
   * Keep for later steps which of an entity's values may hold a saved value.
   *
   * @param array<string, mixed> $values
   *   The values, keyed by name.
   */
  protected function savedValueKeepOrigins(array $values): void {
    $registry = $this->savedValueGetRegistry();

    if ($registry instanceof SavedValueOriginInterface) {
      array_map(static fn(mixed $value) => $registry->keepTextOrigin((string) $value), array_filter($values, is_scalar(...)));
    }
  }

  /**
   * Create a validator of the saved values in the running step.
   */
  protected function savedValueCreateValidator(): SavedValueValidator {
    return new SavedValueValidator($this->savedValueGetRegistry());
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
   * @return array{0: string|null, 1: string|null, 2: bool}
   *   The word open at the end of the text without its quotes, or NULL between
   *   words, the quote open there: a quote character, '#' inside a comment or
   *   NULL for none, and whether a shell would join the '$' that ends the text
   *   with what follows.
   *
   * @throws \RuntimeException
   *   When the text ends in a backslash that escapes what follows, or holds a
   *   "$'" or '$"' quote of a shell.
   */
  protected function savedValueParseWord(string $text, ?string $word, ?string $quote, bool $is_shell): array {
    $separators = $is_shell ? " \t\n;|&()<>" : " \t\n\r\v\f";
    $length = strlen($text);
    $is_dollar = FALSE;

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
          $is_dollar = FALSE;
        }

        continue;
      }

      $follows_dollar = $is_dollar;
      // The second '$' of "$$" ends that variable.
      $is_dollar = $is_shell && $quote === NULL && $char === '$' && !$follows_dollar;

      if ($char === $quote) {
        $quote = NULL;
      }
      elseif ($quote !== NULL) {
        $word .= $char;
      }
      elseif ($char === '"' || $char === "'") {
        if ($follows_dollar) {
          throw new \RuntimeException(sprintf('A "$%s" quote comes before a "{{ name }}" token, and shells disagree on how to read it. Use another quote.', $char));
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

    return [$word, $quote, $is_dollar];
  }

}
