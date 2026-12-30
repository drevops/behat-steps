<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use DMore\ChromeDriver\ChromeDriver;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface;
use DrevOps\BehatSteps\Extension\Call\SavedValueValidator;
use DrevOps\BehatSteps\Extension\Registry\SavedValueOriginInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests the rules for the saved values in a step's arguments.
 */
#[CoversClass(SavedValueValidator::class)]
class SavedValueValidatorTest extends UnitTestCase {

  public function testReplaceRebuildsArgumentWithSavedValue(): void {
    $registry = new SavedValueRegistry();
    $registry->set('name', 'a"b');
    $validator = new SavedValueValidator($registry);
    $text = $registry->substitute('{{ name }} x');

    $this->assertTrue($validator->hasSavedValue($text));
    $this->assertSame('<A"B> x', $validator->replace($text, static fn(string $value): string => '<' . strtoupper($value) . '>'));
    $this->assertFalse($validator->hasSavedValue('written'));
    $this->assertNull($validator->replace('written', strtoupper(...)));
  }

  /**
   * Tests the paths a saved value may be part of.
   *
   * @param string $text
   *   The path, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param bool $is_accepted
   *   Whether the path is accepted.
   */
  #[DataProvider('dataProviderRequireRelativePath')]
  public function testRequireRelativePath(string $text, string $value, bool $is_accepted): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', $value);
    $path = $registry->substitute($text);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment, but the result is "%s". Write that part in the step.', $path));
    }

    (new SavedValueValidator($registry))->requireRelativePath($path, 'the file path');
    $this->addToAssertionCount(1);
  }

  public static function dataProviderRequireRelativePath(): \Iterator {
    yield 'no saved value' => ['../a', '', TRUE];
    yield 'file name' => ['{{ value }}', 'report.pdf', TRUE];
    yield 'directory and name' => ['{{ value }}', 'docs/report..final.pdf', TRUE];
    yield 'name after a written scheme' => ['public://{{ value }}', 'report.pdf', TRUE];
    yield 'name after a written absolute path' => ['/app/{{ value }}', 'report.pdf', TRUE];
    yield 'name after a written parent' => ['../{{ value }}', 'report.pdf', TRUE];
    yield 'scheme' => ['{{ value }}', 'php://filter/resource=a', FALSE];
    yield 'scheme name' => ['{{ value }}://settings.php', 'private', FALSE];
    yield 'end of a scheme' => ['private{{ value }}', '://settings.php', FALSE];
    yield 'absolute path' => ['{{ value }}', '/etc/passwd', FALSE];
    yield 'absolute path after a space' => ['{{ value }}', ' /etc/passwd', FALSE];
    yield 'Windows path' => ['{{ value }}', 'C:\\secret', FALSE];
    yield 'absolute path after a written local scheme' => ['file://{{ value }}', '/etc/passwd', FALSE];
    yield 'absolute path after a written stream wrapper' => ['public://{{ value }}', '/etc/passwd', FALSE];
    yield 'name after a written absolute URL' => ['file:///app/{{ value }}', 'report.pdf', TRUE];
    yield 'absolute path in a list' => ['a.pdf, {{ value }}', '/etc/passwd', FALSE];
    yield 'parent' => ['public://{{ value }}', '../private/a', FALSE];
    yield 'parent in the middle' => ['public://{{ value }}', 'a/../../b', FALSE];
    yield 'half of a parent' => ['public://.{{ value }}', './private/a', FALSE];
    yield 'parent with backslashes' => ['public://{{ value }}', '..\\a', FALSE];
    yield 'parent alone' => ['{{ value }}', '..', FALSE];
    yield 'parent in a list' => ['a.pdf, {{ value }}', '../b.pdf', FALSE];
    yield 'parent after a column name' => ['target_id:{{ value }}', '../b.pdf', FALSE];
    yield 'data URI' => ['{{ value }}', 'data:,text.html', FALSE];
    yield 'data URI in a list' => ['a.pdf,{{ value }}', 'data:,text.html', FALSE];
    yield 'data URI after a written at sign' => ['@{{ value }}', 'data:,text.html', FALSE];
    yield 'name that ends like the data scheme' => ['reports/{{ value }}', 'metadata:report.pdf', TRUE];
    yield 'data URI before a written scheme that it turns into a name' => ['{{ value }}data:,tail', 'data:,payload meta', FALSE];
    yield 'end of a data scheme' => ['da{{ value }}', 'ta:,a', FALSE];
    yield 'written data URI' => ['data:,{{ value }}', 'text', TRUE];
    yield 'written end of a name' => ['{{ value }}data:a', 'meta', TRUE];
    yield 'data URI in another letter case' => ['{{ value }}', 'DATA:text/plain,a', FALSE];
    yield 'absolute path after a written at sign' => ['@{{ value }}', '/etc/passwd', FALSE];
    yield 'parent after a written at sign' => ['@{{ value }}', '../a', FALSE];
    yield 'name after a written at sign' => ['@{{ value }}', 'report.pdf', TRUE];
    yield 'dots between spaces in a name' => ['public://{{ value }}', 'release .. notes.txt', TRUE];
  }

  /**
   * Tests the fields a value may fill.
   *
   * @param string $value
   *   The value, as the step wrote it.
   * @param string|null $type
   *   The type of the field.
   * @param bool $is_accepted
   *   Whether the field takes the value.
   */
  #[DataProvider('dataProviderRequireTextInput')]
  public function testRequireTextInput(string $value, ?string $type, bool $is_accepted): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'text.txt');
    $element = $this->createStub(NodeElement::class);
    $element->method('getAttribute')->willReturn($type);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value cannot fill a file input. Use a step that attaches a file.');
    }

    (new SavedValueValidator($registry))->requireTextInput($element, $registry->substitute($value), $this->createDriver(TextInputDriverInterface::class));
    $this->addToAssertionCount(1);
  }

  public static function dataProviderRequireTextInput(): \Iterator {
    yield 'saved value in a file input' => ['{{ value }}', 'file', FALSE];
    yield 'saved value in a file input in upper case' => ['{{ value }}', 'FILE', FALSE];
    yield 'part of a value in a file input' => ['a/{{ value }}', 'file', FALSE];
    yield 'saved value in a text field' => ['{{ value }}', 'text', TRUE];
    yield 'saved value in a field without a type' => ['{{ value }}', NULL, TRUE];
    yield 'written value in a file input' => ['other.txt', 'file', TRUE];
  }

  /**
   * Tests a text field on a page that also holds a file input.
   *
   * @param string $html
   *   The page, whose text field has the ID 'field'.
   * @param bool $is_accepted
   *   Whether the text field takes a saved value.
   */
  #[DataProvider('dataProviderRequireTextInputChecksTheNameInTheForm')]
  public function testRequireTextInputChecksTheNameInTheForm(string $html, bool $is_accepted): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'text.txt');
    $browser = new HttpBrowser(new MockHttpClient(new MockResponse('<html><body>' . $html . '</body></html>', ['response_headers' => ['Content-Type: text/html']])));
    $session = new Session(new BrowserKitDriver($browser));
    $session->visit('http://example.com/');
    $element = $session->getPage()->find('css', '#field');
    $this->assertInstanceOf(NodeElement::class, $element);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value cannot fill a file input. Use a step that attaches a file.');
    }

    (new SavedValueValidator($registry))->requireTextInput($element, $registry->substitute('{{ value }}'), $session->getDriver());
    $this->addToAssertionCount(1);
  }

  public static function dataProviderRequireTextInputChecksTheNameInTheForm(): \Iterator {
    yield 'same name in the form' => ['<form><input id="field" type="text" name="a"><input type="FILE" name="a"></form>', FALSE];
    yield 'another name in the form' => ['<form><input id="field" type="text" name="a"><input type="file" name="b"></form>', TRUE];
    yield 'same name in another form' => ['<form><input id="field" type="text" name="a"></form><form><input type="file" name="a"></form>', TRUE];
    yield 'same name joined to a form' => ['<form id="f"><input id="field" type="text" name="a"></form><input type="file" name="a" form="f">', FALSE];
    yield 'same name joined to another form' => ['<form id="f"><input id="field" type="text" name="a"><input type="file" name="a" form="g"></form><form id="g"></form>', TRUE];
    yield 'field joined to a form' => ['<form id="f"><input type="file" name="a"></form><input id="field" type="text" name="a" form="f">', TRUE];
    yield 'field without a name' => ['<form><input id="field" type="text"><input type="file"></form>', TRUE];
    yield 'list and its first item' => ['<form><input id="field" type="text" name="a[]"><input type="file" name="a[0]"></form>', FALSE];
    yield 'item of a field' => ['<form><input id="field" type="text" name="a"><input type="file" name="a[0]"></form>', FALSE];
    yield 'item of a nested field' => ['<form><input id="field" type="text" name="a[0][b]"><input type="file" name="a[0][b][0]"></form>', FALSE];
    yield 'another item' => ['<form><input id="field" type="text" name="a[0]"><input type="file" name="a[1]"></form>', TRUE];
    yield 'field outside a form' => ['<input id="field" type="text" name="a">', TRUE];
  }

  /**
   * Tests which values each browser driver types into a text field.
   *
   * @param class-string $driver
   *   The class or the interface of the browser driver.
   * @param string $text
   *   The value, with tokens.
   * @param string $saved
   *   The saved value.
   * @param bool $is_accepted
   *   Whether the value is accepted.
   */
  #[DataProvider('dataProviderRequireTextInputNeedsDriverThatTypesText')]
  public function testRequireTextInputNeedsDriverThatTypesText(string $driver, string $text, string $saved, bool $is_accepted): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', $saved);
    $element = $this->createStub(NodeElement::class);
    $element->method('getAttribute')->willReturn('text');
    $element->method('getXpath')->willReturn('//input');
    $driver = $this->createDriver($driver);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('use a browser driver that implements "%s".', TextInputDriverInterface::class));
    }

    (new SavedValueValidator($registry))->requireTextInput($element, $registry->substitute($text), $driver);
    $this->addToAssertionCount(1);
  }

  public static function dataProviderRequireTextInputNeedsDriverThatTypesText(): \Iterator {
    yield 'BrowserKit' => [BrowserKitDriver::class, '{{ value }}', '/a.txt', TRUE];
    yield 'Chrome' => [ChromeDriver::class, '{{ value }}', '/a.txt', TRUE];
    yield 'driver that types text' => [TextInputDriverInterface::class, '{{ value }}', '/a.txt', TRUE];
    yield 'other driver' => [DriverInterface::class, '{{ value }}', '/a.txt', FALSE];
    yield 'text on another driver' => [DriverInterface::class, '{{ value }}', 'and or', FALSE];
    yield 'part of a value on another driver' => [DriverInterface::class, 'a {{ value }}', 'b', FALSE];
    yield 'written path on another driver' => [DriverInterface::class, '/a.txt', 'b', TRUE];
  }

  public function testRequireTypedTextCoversTextBuiltFromSavedValue(): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'a');
    $registry->substitute('{{ value }}');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('cannot fill a field with a saved value');

    (new SavedValueValidator($registry))->requireTypedText('A.txt', $this->createDriver(DriverInterface::class));
  }

  /**
   * Tests the credentials that each browser driver types.
   *
   * @param class-string $driver
   *   The class or the interface of the browser driver.
   * @param string $value
   *   The user name or the password.
   * @param string|null $message
   *   Part of the failure message, or NULL when the value is accepted.
   */
  #[DataProvider('dataProviderRequireTypedCredential')]
  public function testRequireTypedCredential(string $driver, string $value, ?string $message): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'jane');
    $registry->substitute('{{ value }}');
    $registry->clearSubstitutions();

    if ($message !== NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage($message);
    }

    (new SavedValueValidator($registry))->requireTypedCredential($value, 'the login field "Username"', $this->createDriver($driver));
    $this->addToAssertionCount(1);
  }

  public static function dataProviderRequireTypedCredential(): \Iterator {
    $path = 'cannot type a file path into the login field "Username".';

    yield 'written name' => [DriverInterface::class, 'admin', NULL];
    yield 'text with a slash' => [DriverInterface::class, 'and/or', NULL];
    yield 'saved value' => [DriverInterface::class, 'jane', 'cannot fill the login field "Username" with a saved value'];
    yield 'path' => [DriverInterface::class, '/a.txt', $path];
    yield 'path on another line' => [DriverInterface::class, "a\n /a.txt", $path];
    yield 'Windows path' => [DriverInterface::class, 'C:\a.txt', $path];
    yield 'file URL' => [DriverInterface::class, 'file:///a.txt', $path];
    yield 'relative path of a file' => [DriverInterface::class, 'composer.json', $path];
    yield 'BrowserKit' => [BrowserKitDriver::class, 'jane', NULL];
    yield 'Chrome' => [ChromeDriver::class, '/a.txt', NULL];
    yield 'driver that types text' => [TextInputDriverInterface::class, 'jane', NULL];
  }

  public function testRequireTypedCredentialNeedsRegistryWithTextOrigins(): void {
    $validator = new SavedValueValidator($this->createStub(SavedValueRegistryInterface::class));

    $validator->requireTypedCredential('admin', 'the login field "Username"', $this->createDriver(TextInputDriverInterface::class));

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('does not implement "%s".', SavedValueOriginInterface::class));

    $validator->requireTypedCredential('admin', 'the login field "Username"', $this->createDriver(DriverInterface::class));
  }

  /**
   * Tests whether a saved value supplies the start of a path.
   *
   * @param string $text
   *   The path, with tokens.
   * @param bool $expected
   *   Whether a saved value starts it.
   */
  #[DataProvider('dataProviderStartsPath')]
  public function testStartsPath(string $text, bool $expected): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'report.pdf');
    $registry->set('empty', '');

    $this->assertSame($expected, (new SavedValueValidator($registry))->startsPath($registry->substitute($text)));
  }

  public static function dataProviderStartsPath(): \Iterator {
    yield 'written path' => ['docs/report.pdf', FALSE];
    yield 'whole path' => ['{{ value }}', TRUE];
    yield 'end of the first name' => ['a-{{ value }}', TRUE];
    yield 'after a written directory' => ['docs/{{ value }}', FALSE];
    yield 'after a written scheme' => ['public://{{ value }}', FALSE];
    yield 'after an empty value' => ['{{ empty }}{{ value }}', TRUE];
    yield 'only an empty value' => ['{{ empty }}report.pdf', FALSE];
  }

  public function testRequireSingleItem(): void {
    $registry = new SavedValueRegistry();
    $registry->set('one', 'editor');
    $registry->set('several', 'editor, admin');
    $validator = new SavedValueValidator($registry);

    $validator->requireSingleItem('editor, admin', 'the roles');
    $validator->requireSingleItem($registry->substitute('{{ one }}, admin'), 'the roles');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value in the roles must not hold a comma, but "editor, admin" does. Write the list in the step.');

    $validator->requireSingleItem($registry->substitute('{{ several }}'), 'the roles');
  }

  /**
   * Creates a browser driver of a class or an interface.
   *
   * @param class-string $driver
   *   The class or the interface.
   */
  protected function createDriver(string $driver): DriverInterface {
    if ($driver === BrowserKitDriver::class) {
      return new BrowserKitDriver(new HttpBrowser(new MockHttpClient()));
    }

    if (is_a($driver, DriverInterface::class, TRUE)) {
      return $this->createStub($driver);
    }

    /** @var \Behat\Mink\Driver\DriverInterface&\PHPUnit\Framework\MockObject\Stub $stub */
    $stub = $this->createStubForIntersectionOfInterfaces([DriverInterface::class, $driver]);

    return $stub;
  }

}
