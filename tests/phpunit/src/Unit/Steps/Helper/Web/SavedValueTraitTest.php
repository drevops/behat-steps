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
    return $this->savedValueParseWord($text, NULL, NULL, $is_shell);
  }

}
