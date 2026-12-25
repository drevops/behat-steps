<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Element\NodeElement;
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
    $pieces = $this->savedValueGetRegistry()->getPieces($text);

    if ($pieces === NULL) {
      return NULL;
    }

    $values = array_filter(array_column($pieces, 'value'), is_string(...));

    return implode('', array_replace(array_column($pieces, 'text'), array_map($replace, $values)));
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
    // A NUL byte ends neither a scheme nor a path segment, so a pattern that
    // needs the saved value to match does not match the written text.
    $written = $this->savedValueReplace($text, static fn(): string => "\0");

    if ($written === NULL) {
      return;
    }

    $patterns = [
      '~[a-z][a-z0-9+.-]*://~i',
      '~(?:^|[,;:"/\\\\\r\n])\s*\.\.(?=\s*(?:$|[,;"/\\\\\r\n]))~',
      '~(?:^|[,;"]|://)[\s"]*(?:[a-z]:)?[/\\\\]~i',
    ];

    foreach ($patterns as $pattern) {
      if (preg_match_all($pattern, $text) > preg_match_all($pattern, $written)) {
        throw new \RuntimeException(sprintf('A saved value in %s must not hold a URL scheme, an absolute path or a ".." segment, but the result is "%s". Write that part in the step.', $subject, $text));
      }
    }
  }

  /**
   * Require a field that takes a saved value to be no file input.
   *
   * A browser driver reads the value of a file input as a local path and
   * attaches that file, and the page chooses the type of its fields.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field to fill.
   * @param string $value
   *   The value, as the step received it.
   *
   * @throws \RuntimeException
   *   When the value holds a saved value and the field is a file input.
   */
  protected function savedValueRequireTextInput(NodeElement $element, string $value): void {
    if ($this->savedValueReplace($value, static fn(): string => '') !== NULL && strtolower((string) $element->getAttribute('type')) === 'file') {
      throw new \RuntimeException('A saved value cannot fill a file input. Use a step that attaches a file.');
    }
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
