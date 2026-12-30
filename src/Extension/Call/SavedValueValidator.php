<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\NodeElement;
use DMore\ChromeDriver\ChromeDriver;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueOriginInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;
use Symfony\Component\DomCrawler\Field\FileFormField;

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
      '~(?:^@?|[,;:"/\\\\\r\n])\s*\.\.(?=\s*(?:$|[,;"/\\\\\r\n]))~',
      '~(?:^@?|[,;"]|://)[\s"]*(?:[a-z]:)?[/\\\\]~i',
    ];

    $is_refused = $this->suppliesDataScheme($text);

    foreach ($patterns as $pattern) {
      $is_refused = $is_refused || preg_match_all($pattern, $text) > preg_match_all($pattern, $written);
    }

    if ($is_refused) {
      throw new \RuntimeException(sprintf('A saved value in %s must not hold a URL scheme, an absolute path or a ".." segment, but the result is "%s". Write that part in the step.', $subject, $text));
    }
  }

  /**
   * Whether a saved value supplies any part of a 'data:' scheme.
   *
   * A name that ends in 'data', such as 'metadata:', is not the scheme.
   */
  protected function suppliesDataScheme(string $text): bool {
    // A saved value can turn a written scheme into the end of a name, so the
    // number of schemes does not tell whether it adds one.
    $mask = (string) $this->replace($text, static fn(string $value): string => str_repeat("\0", strlen($value)));
    preg_match_all('~(?<![a-z0-9])data:~i', $text, $matches, PREG_OFFSET_CAPTURE);

    foreach ($matches[0] as [$scheme, $offset]) {
      if (str_contains(substr($mask, $offset, strlen($scheme)), "\0")) {
        return TRUE;
      }
    }

    return FALSE;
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
   * BrowserKit finds the field by its name, so a file input that it finds
   * under that name counts too.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field to fill.
   * @param string $value
   *   The value, as the step received it or built it.
   * @param \Behat\Mink\Driver\DriverInterface $driver
   *   The browser driver that fills the field.
   *
   * @throws \RuntimeException
   *   When the value holds a saved value and isFileInput() is TRUE for the
   *   field, or the value may hold one and typesText() is FALSE for the driver.
   */
  public function requireTextInput(NodeElement $element, string $value, DriverInterface $driver): void {
    if ($this->hasSavedValue($value) && self::isFileInput($element, $driver)) {
      throw new \RuntimeException('A saved value cannot fill a file input. Use a step that attaches a file.');
    }

    $this->requireTypedText($value, $driver);
  }

  /**
   * Requires a browser driver to type a value as text.
   *
   * @param string $value
   *   The value, as the step received it or built it.
   * @param \Behat\Mink\Driver\DriverInterface $driver
   *   The browser driver that fills the field.
   *
   * @throws \RuntimeException
   *   When the value may hold a saved value and typesText() is FALSE for the
   *   driver.
   */
  public function requireTypedText(string $value, DriverInterface $driver): void {
    if ($this->mayHoldSavedValue($value) && !self::typesText($driver)) {
      throw new \RuntimeException(sprintf('The browser driver "%s" cannot fill a field with a saved value, because it does not promise to type every value as text. Write the value in the step, or use a browser driver that implements "%s".', $driver::class, TextInputDriverInterface::class));
    }
  }

  /**
   * Requires a user name or a password that the driver types as text.
   *
   * When typesText() is TRUE for the driver, the value is not checked.
   * Otherwise, no line of the value may be a file path, and the value must hold
   * no saved value.
   *
   * An earlier step or scenario can have set the text, so
   * mayHoldSavedValueOfScenario() decides whether it may hold a saved value.
   *
   * @param string $value
   *   The user name or the password.
   * @param string $subject
   *   What the value fills, such as 'the login field "Username"'.
   * @param \Behat\Mink\Driver\DriverInterface $driver
   *   The browser driver that fills the field.
   *
   * @throws \RuntimeException
   *   When typesText() is FALSE for the driver, and either a line of the value
   *   is a file path, the value may hold a saved value, or the registry does
   *   not implement SavedValueOriginInterface.
   */
  public function requireTypedCredential(string $value, string $subject, DriverInterface $driver): void {
    if (self::typesText($driver)) {
      return;
    }

    if (self::isPath($value)) {
      throw new \RuntimeException(sprintf('The browser driver "%s" cannot type a file path into %s. Use another user name or password, or a browser driver that implements "%s".', $driver::class, $subject, TextInputDriverInterface::class));
    }

    if (!$this->savedValueRegistry instanceof SavedValueOriginInterface) {
      throw new \RuntimeException(sprintf('The browser driver "%s" cannot fill %s, because the saved value registry "%s" does not implement "%s". Implement it, or use a browser driver that implements "%s".', $driver::class, $subject, $this->savedValueRegistry::class, SavedValueOriginInterface::class, TextInputDriverInterface::class));
    }

    if ($this->savedValueRegistry->mayHoldSavedValueOfScenario($value)) {
      throw new \RuntimeException(sprintf('The browser driver "%s" cannot fill %s with a saved value, because it does not promise to type every value as text. Write the user name and the password in the step that creates the user, or use a browser driver that implements "%s".', $driver::class, $subject, TextInputDriverInterface::class));
    }
  }

  /**
   * Whether a browser driver types every value as text.
   *
   * BrowserKit runs no page script, the Chrome driver attaches a file only
   * through its own method for it, and a TextInputDriverInterface types every
   * value as text. Any other driver makes no such promise.
   */
  public static function typesText(DriverInterface $driver): bool {
    return $driver instanceof BrowserKitDriver || $driver instanceof ChromeDriver || $driver instanceof TextInputDriverInterface;
  }

  /**
   * Whether a string holds a saved value, or was built from one.
   */
  protected function mayHoldSavedValue(string $text): bool {
    return $this->hasSavedValue($text) || ($this->savedValueRegistry instanceof SavedValueOriginInterface && $this->savedValueRegistry->mayHoldSavedValue($text));
  }

  /**
   * Whether a line of a value is a file path.
   *
   * @param string $value
   *   The value.
   */
  public static function isPath(string $value): bool {
    foreach (preg_split('/[\r\n]+/', $value) ?: [] as $line) {
      if (preg_match('~^\s*(?:[/\\\\]|[a-z]:[/\\\\]|file:)~i', $line) === 1 || (!str_contains($line, "\0") && is_file($line))) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Whether a field, or the one a driver fills for it, is a file input.
   *
   * @param \Behat\Mink\Element\NodeElement $element
   *   The field.
   * @param \Behat\Mink\Driver\DriverInterface $driver
   *   The browser driver that fills the field.
   */
  public static function isFileInput(NodeElement $element, DriverInterface $driver): bool {
    return strtolower((string) $element->getAttribute('type')) === 'file' || self::resolvesToFileInput($element, $driver);
  }

  /**
   * Whether BrowserKit finds a file input under the name of a field.
   *
   * BrowserKit nests the fields of a form by the brackets in their names, so 2
   * different names can lead to 1 field. Only the driver can find that field.
   */
  protected static function resolvesToFileInput(NodeElement $element, DriverInterface $driver): bool {
    if (!$driver instanceof BrowserKitDriver) {
      return FALSE;
    }

    try {
      $field = (new \ReflectionMethod($driver, 'getFormField'))->invoke($driver, $element->getXpath());
    }
    catch (\Exception) {
      // The driver throws the same exception when it fills the field.
      return FALSE;
    }

    return $field instanceof FileFormField;
  }

}
