<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Mink\Element\NodeElement;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Checks where a step may use the saved values in its arguments.
 */
final readonly class SavedValueValidator {

  /**
   * Constructs a SavedValueValidator.
   *
   * @param \DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface $savedValueRegistry
   *   The registry that substituted the step's arguments.
   */
  public function __construct(
    protected SavedValueRegistryInterface $savedValueRegistry,
  ) {}

  /**
   * Whether a substituted argument, line or table cell holds a saved value.
   */
  public function hasSavedValue(string $text): bool {
    return $this->savedValueRegistry->getPieces($text) !== NULL;
  }

  /**
   * Rebuilds a step argument with each saved value in it replaced.
   *
   * @param string $text
   *   The argument, or a table cell, with its tokens already substituted.
   * @param callable(string): string $replace
   *   Returns the text that takes the place of a saved value.
   *
   * @return string|null
   *   The rebuilt text, or NULL when the argument holds no saved value.
   */
  public function replace(string $text, callable $replace): ?string {
    $pieces = $this->savedValueRegistry->getPieces($text);

    if ($pieces === NULL) {
      return NULL;
    }

    $values = array_filter(array_column($pieces, 'value'), is_string(...));

    return implode('', array_replace(array_column($pieces, 'text'), array_map($replace, $values)));
  }

  /**
   * Requires the saved values in a path to stay below what the step wrote.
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
  public function requireRelativePath(string $text, string $subject): void {
    // A NUL byte ends neither a scheme nor a path segment, so a pattern that
    // needs the saved value to match does not match the written text.
    $written = $this->replace($text, static fn(): string => "\0");

    if ($written === NULL) {
      return;
    }

    $patterns = [
      '~[a-z][a-z0-9+.-]*://~i',
      '~data:~i',
      '~(?:^@?|[,;:"/\\\\\r\n])\s*\.\.(?=\s*(?:$|[,;"/\\\\\r\n]))~',
      '~(?:^@?|[,;"]|://)[\s"]*(?:[a-z]:)?[/\\\\]~i',
    ];

    foreach ($patterns as $pattern) {
      if (preg_match_all($pattern, $text) > preg_match_all($pattern, $written)) {
        throw new \RuntimeException(sprintf('A saved value in %s must not hold a URL scheme, an absolute path or a ".." segment, but the result is "%s". Write that part in the step.', $subject, $text));
      }
    }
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
  public function startsPath(string $text): bool {
    $written = '';

    foreach ($this->savedValueRegistry->getPieces($text) ?? [] as $piece) {
      if ($piece['value'] === NULL) {
        $written .= $piece['text'];
      }
      elseif ($piece['value'] !== '') {
        return strpbrk($written, '/\\') === FALSE;
      }
    }

    return FALSE;
  }

  /**
   * Requires the saved values in a comma-separated list to add no item.
   *
   * @param string $text
   *   The argument or the table cell that holds the list.
   * @param string $subject
   *   What the list holds, such as 'the roles'.
   *
   * @throws \RuntimeException
   *   When a saved value holds a comma.
   */
  public function requireSingleItem(string $text, string $subject): void {
    foreach ($this->savedValueRegistry->getPieces($text) ?? [] as $piece) {
      if (str_contains((string) $piece['value'], ',')) {
        throw new \RuntimeException(sprintf('A saved value in %s must not hold a comma, but "%s" does. Write the list in the step.', $subject, $piece['value']));
      }
    }
  }

  /**
   * Requires a field that takes a saved value to be no file input.
   *
   * A browser driver reads the value of a file input as a local path and
   * attaches that file, and the page chooses the type of its fields. A driver
   * without a real browser finds the field by its name, so a file input that
   * shares the name counts too.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field to fill.
   * @param string $value
   *   The value, as the step received it.
   *
   * @throws \RuntimeException
   *   When the value holds a saved value and the field, or another one with
   *   its name, is a file input.
   */
  public function requireTextInput(NodeElement $element, string $value): void {
    if (!$this->hasSavedValue($value)) {
      return;
    }

    if (self::isFileInput($element)) {
      throw new \RuntimeException('A saved value cannot fill a file input. Use a step that attaches a file.');
    }
  }

  /**
   * Whether a field, or another one with its name, is a file input.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field.
   */
  public static function isFileInput(NodeElement $element): bool {
    return strtolower((string) $element->getAttribute('type')) === 'file' || self::sharesNameWithFileInput($element);
  }

  /**
   * Whether a form can hold a file input with the name of a field.
   *
   * An input joins a form from outside it through a 'form' attribute, so every
   * file input with that attribute counts.
   */
  protected static function sharesNameWithFileInput(NodeElement $element): bool {
    $name = (string) $element->getAttribute('name');

    if ($name === '') {
      return FALSE;
    }

    $file_input = 'input[translate(@type, "FILE", "file") = "file"]';
    $xpath = implode(' | ', [
      '/ancestor::form[1]/descendant::' . $file_input,
      '/ancestor::*[last()]/descendant::' . $file_input . '[@form]',
      '/self::*[@form or not(ancestor::form)]/ancestor::*[last()]/descendant::' . $file_input,
    ]);

    foreach ($element->findAll('xpath', $xpath) as $input) {
      if ($input->getAttribute('name') === $name) {
        return TRUE;
      }
    }

    return FALSE;
  }

}
