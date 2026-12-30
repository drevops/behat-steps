<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use Behat\MinkExtension\Context\RawMinkContext;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\HttpBrowser;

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
   * Tests the placeholders that take the place of the saved values.
   *
   * @param array<int, string> $texts
   *   The texts that share 1 map, with a token naming each value.
   * @param array<int, string|null> $expected
   *   The expected texts.
   * @param array<string, string> $expected_values
   *   The expected saved values, keyed by placeholder.
   */
  #[DataProvider('dataProviderExtractKeepsWrittenText')]
  public function testExtractKeepsWrittenText(array $texts, array $expected, array $expected_values): void {
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('name', 'a"b');
    $context->savedValueSet('placeholder', '«0»');
    $texts = array_map($context->savedValueSubstitute(...), $texts);

    [$extracted, $saved_values] = $context->callExtract($texts);

    $this->assertSame($expected, $extracted);
    $this->assertSame($expected_values, $saved_values);

    foreach ($extracted as $index => $text) {
      $this->assertSame($texts[$index], strtr($text ?? $texts[$index], $saved_values));
    }
  }

  public static function dataProviderExtractKeepsWrittenText(): \Iterator {
    yield 'no saved value' => [['written «0»'], [NULL], []];
    yield 'saved values' => [['{{ name }}, {{ name }}'], ['«0», «1»'], ['«0»' => 'a"b', '«1»' => 'a"b']];
    yield 'written placeholder' => [['«0» {{ name }} «2» {{ name }}'], ['«0» «1» «2» «3»'], ['«1»' => 'a"b', '«3»' => 'a"b']];
    yield 'saved placeholder' => [['{{ placeholder }} {{ name }}'], ['«1» «2»'], ['«1»' => '«0»', '«2»' => 'a"b']];
    yield 'parts of a placeholder beside a saved value' => [['«{{ name }}» «0{{ name }}0»'], ['««0»» «0«1»0»'], ['«0»' => 'a"b', '«1»' => 'a"b']];
    yield 'more than 10 saved values' => [[str_repeat('{{ name }}', 11)], ['«0»«1»«2»«3»«4»«5»«6»«7»«8»«9»«10»'], array_fill_keys(['«0»', '«1»', '«2»', '«3»', '«4»', '«5»', '«6»', '«7»', '«8»', '«9»', '«10»'], 'a"b')];
    yield 'several texts' => [['{{ name }}', 'written «1»', '{{ name }}'], ['«0»', NULL, '«2»'], ['«0»' => 'a"b', '«2»' => 'a"b']];
  }

  public function testRulesReadTheSavedValuesOfTheContext(): void {
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('value', '../secret');
    $path = $context->savedValueSubstitute('docs/{{ value }}');
    $element = $this->createStub(NodeElement::class);
    $element->method('getAttribute')->willReturn('file');

    $context->callRequireRelativePath('../written');
    $context->callRequireTextInput($element, '../written');

    $messages = [];

    foreach ([static fn() => $context->callRequireRelativePath($path), static fn() => $context->callRequireTextInput($element, $path)] as $check) {
      try {
        $check();
      }
      catch (\RuntimeException $exception) {
        $messages[] = $exception->getMessage();
      }
    }

    $this->assertSame([
      'A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment, but the result is "docs/../secret". Write that part in the step.',
      'A saved value cannot fill a file input. Use a step that attaches a file.',
    ], $messages);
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
class SavedValueTraitTestImplementation extends RawMinkContext {

  use SavedValueTrait;

  /**
   * {@inheritdoc}
   */
  public function getSession($name = NULL): Session {
    return new Session(new BrowserKitDriver(new HttpBrowser()));
  }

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
   * Replace the saved values in several texts that share 1 map.
   *
   * @param array<int, string> $texts
   *   The texts.
   *
   * @return array{0: array<int, string|null>, 1: array<string, string>}
   *   The rebuilt texts and the saved values, keyed by placeholder.
   */
  public function callExtract(array $texts): array {
    $saved_values = [];
    $extracted = [];

    foreach ($texts as $text) {
      $extracted[] = $this->savedValueExtract($text, $saved_values, implode("\n", $texts));
    }

    return [$extracted, $saved_values];
  }

  /**
   * Check the saved values in a path.
   */
  public function callRequireRelativePath(string $path): void {
    $this->savedValueRequireRelativePath($path, 'the file path');
  }

  /**
   * Check the field a value fills.
   */
  public function callRequireTextInput(NodeElement $element, string $value): void {
    $this->savedValueRequireTextInput($element, $value);
  }

}
