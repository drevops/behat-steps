<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Mink\Element\NodeElement;
use DrevOps\BehatSteps\Extension\Call\SavedValueValidator;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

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

    (new SavedValueValidator($registry))->requireTextInput($element, $registry->substitute($value));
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

}
