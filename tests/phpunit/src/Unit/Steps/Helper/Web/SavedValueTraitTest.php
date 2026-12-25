<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for SavedValueTrait.
 */
#[CoversTrait(SavedValueTrait::class)]
class SavedValueTraitTest extends UnitTestCase {

  public function testSavedValueIsSharedThroughTheRegistry(): void {
    $registry = new SavedValueRegistry();
    $first = new SavedValueTraitTestImplementation();
    $first->savedValueSetRegistry($registry);
    $second = new SavedValueTraitTestImplementation();
    $second->savedValueSetRegistry($registry);

    $first->savedValueSet('order_id', '42');

    $this->assertSame($registry, $second->savedValueGetRegistry());
    $this->assertTrue($second->savedValueExists('order_id'));
    $this->assertFalse($second->savedValueExists('other'));
    $this->assertSame('/orders/42', $second->savedValueSubstitute('/orders/{{ order_id }}'));
  }

  public function testStandaloneContextKeepsItsOwnRegistry(): void {
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('order_id', '42');

    $this->assertSame('42', $context->savedValueSubstitute('{{ order_id }}'));
  }

  public function testReplaceRebuildsArgumentWithSavedValue(): void {
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('name', 'a"b');

    $this->assertSame('<A"B> x', $context->callReplace($context->savedValueSubstitute('{{ name }} x')));
    $this->assertNull($context->callReplace('written'));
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
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('value', $value);
    $path = $context->savedValueSubstitute($text);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment, but the result is "%s". Write that part in the step.', $path));
    }

    $context->callRequireRelativePath($path);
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
   * Tests the word and the quote open at the end of a command line.
   *
   * @param string $text
   *   The text to parse.
   * @param bool $is_shell
   *   Whether a shell reads the text.
   * @param string|null $word
   *   The expected word.
   * @param string|null $quote
   *   The expected quote.
   */
  #[DataProvider('dataProviderParseWord')]
  public function testParseWord(string $text, bool $is_shell, ?string $word, ?string $quote): void {
    $this->assertSame([$word, $quote], (new SavedValueTraitTestImplementation())->callParseWord($text, $is_shell));
  }

  public static function dataProviderParseWord(): \Iterator {
    yield 'empty' => ['', TRUE, NULL, NULL];
    yield 'between words' => ['echo ', TRUE, NULL, NULL];
    yield 'inside a word' => ['echo a', TRUE, 'a', NULL];
    yield 'empty quoted part' => ['echo ""', TRUE, '', NULL];
    yield 'open double quote' => ['echo "a b', TRUE, 'a b', '"'];
    yield 'open single quote' => ["echo 'a\\", TRUE, 'a\\', "'"];
    yield 'escaped quote' => ['echo \\"', TRUE, '"', NULL];
    yield 'literal backslash in double quotes' => ['echo "\\-', TRUE, '\\-', '"'];
    yield 'escaped dollar sign in double quotes' => ['echo "\\$', TRUE, '$', '"'];
    yield 'literal backslash in double quotes without a shell' => ['echo "\\$', FALSE, '\\$', '"'];
    yield 'quote after a process ID' => ["echo \$\$'a", TRUE, '$$a', "'"];
    yield 'quote after an escaped dollar sign' => ["echo \\\$'a", TRUE, '$a', "'"];
    yield 'shell operator' => ['a;', TRUE, NULL, NULL];
    yield 'operator without a shell' => ['a;', FALSE, 'a;', NULL];
    yield 'shell comment' => ['a # "b', TRUE, NULL, '#'];
    yield 'line after a shell comment' => ["a # \"b\nc", TRUE, 'c', NULL];
    yield 'hash without a shell' => ['a #b', FALSE, '#b', NULL];
    yield 'escaped line break in a shell' => ["a \\\n", TRUE, NULL, NULL];
    yield 'escaped line break without a shell' => ["a \\\n", FALSE, "\n", NULL];
  }

  /**
   * Tests that text a saved value can't safely follow is rejected.
   *
   * @param string $text
   *   The text to parse.
   * @param string $message
   *   The start of the failure message.
   */
  #[DataProvider('dataProviderParseWordFails')]
  public function testParseWordFails(string $text, string $message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    (new SavedValueTraitTestImplementation())->callParseWord($text, TRUE);
  }

  public static function dataProviderParseWordFails(): \Iterator {
    yield 'trailing backslash' => ['echo \\', 'A backslash comes right before a "{{ name }}" token'];
    yield 'trailing backslash in double quotes' => ['echo "\\', 'A backslash comes right before a "{{ name }}" token'];
    yield 'dollar quote split by an escaped line break' => ["echo $\\\n'a'", 'A "$\'" quote comes before a "{{ name }}" token'];
    yield 'dollar double quote' => ['echo $"a"', 'A "$"" quote comes before a "{{ name }}" token'];
    yield 'dollar quote' => ["echo \$'a'", 'A "$\'" quote comes before a "{{ name }}" token'];
  }

}

/**
 * Test implementation of SavedValueTrait.
 */
class SavedValueTraitTestImplementation {

  use SavedValueTrait;

  /**
   * Parse text from the start of a command line.
   *
   * @return array{0: string|null, 1: string|null}
   *   The open word and the open quote.
   */
  public function callParseWord(string $text, bool $is_shell): array {
    [$word, $quote] = $this->savedValueParseWord($text, NULL, NULL, $is_shell);

    return [$word, $quote];
  }

  /**
   * Mark each saved value in an argument and put it in upper case.
   */
  public function callReplace(string $text): ?string {
    return $this->savedValueReplace($text, static fn(string $value): string => '<' . strtoupper($value) . '>');
  }

  /**
   * Check the saved values in a path.
   */
  public function callRequireRelativePath(string $path): void {
    $this->savedValueRequireRelativePath($path, 'the file path');
  }

}
