<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Registry;

use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the registry holding the values the running scenario saved.
 */
#[CoversClass(SavedValueRegistry::class)]
class SavedValueRegistryTest extends UnitTestCase {

  /**
   * Tests which tokens a string has replaced.
   *
   * @param string $text
   *   The text holding the tokens.
   * @param string $expected
   *   The expected result.
   */
  #[DataProvider('dataProviderSubstitute')]
  public function testSubstitute(string $text, string $expected): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');
    $registry->set('Order title', 'Blue $1 \0 shoes');
    $registry->set('0', 'zero');
    $registry->set('empty', '');
    $registry->set('nested', '{{ order_id }} [?title] [relative:-1 day]');

    $this->assertSame($expected, $registry->substitute($text));
  }

  public static function dataProviderSubstitute(): \Iterator {
    yield 'token alone' => ['{{ order_id }}', '42'];
    yield 'token without padding' => ['{{order_id}}', '42'];
    yield 'token within text' => ['/orders/{{ order_id }}/edit', '/orders/42/edit'];
    yield '2 tokens' => ['{{ order_id }}-{{ order_id }}', '42-42'];
    yield 'name with a space' => ['{{ Order title }}', 'Blue $1 \0 shoes'];
    yield 'numeric name' => ['{{ 0 }}', 'zero'];
    yield 'empty value' => ['[{{ empty }}]', '[]'];
    yield 'token inside nested JSON braces' => ['{"order":{"id":{{ order_id }}}}', '{"order":{"id":42}}'];
    yield 'tokens inside a saved value' => ['{{ nested }}', '{{ order_id }} [?title] [relative:-1 day]'];
    yield 'name that is not saved' => ['{{ other }}', '{{ other }}'];
    yield 'name in another case' => ['{{ Order_ID }}', '{{ Order_ID }}'];
    yield 'braces over 2 lines' => ["{{ order_id\n}}", "{{ order_id\n}}"];
    yield 'no token' => ['/plain/path', '/plain/path'];
  }

  public function testSetIgnoresWhitespaceAroundTheName(): void {
    $registry = new SavedValueRegistry();
    $registry->set(' order_id ', '42');

    $this->assertTrue($registry->has('order_id'));
    $this->assertTrue($registry->has(' order_id '));
    $this->assertFalse($registry->has('other'));
  }

  public function testSetReplacesTheValueSavedUnderTheSameName(): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');
    $registry->set('order_id', '43');

    $this->assertSame('43', $registry->substitute('{{ order_id }}'));
  }

  /**
   * Tests that a name no token can carry is rejected.
   *
   * @param string $name
   *   The name.
   */
  #[DataProvider('dataProviderSetRejectsInvalidName')]
  public function testSetRejectsInvalidName(string $name): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('The name of a saved value must not be empty or contain a brace or a line break, but "%s" was given.', trim($name)));

    (new SavedValueRegistry())->set($name, '42');
  }

  public static function dataProviderSetRejectsInvalidName(): \Iterator {
    yield 'empty' => [''];
    yield 'whitespace' => ['  '];
    yield 'token' => ['{{ order_id }}'];
    yield 'closing brace' => ['order}'];
    yield 'line break' => ["order\nid"];
  }

  public function testSetRejectsReservedName(): void {
    $registry = new SavedValueRegistry();
    $registry->reserve(['User Login', '7'], 'the "mapping.groups" option');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The value cannot be saved as "User Login", because the "mapping.groups" option already defines that name. Save it under another name.');

    $registry->set(' User Login ', '42');
  }

  public function testReserveRejectsNameWithSavedValue(): void {
    $registry = new SavedValueRegistry();
    $registry->set('User Login', '42');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The value cannot be saved as "User Login", because the "mapping.groups" option already defines that name. Save it under another name.');

    $registry->reserve([' User Login '], 'the "mapping.groups" option');
  }

  public function testGetPiecesReturnsThePartsOfSubstitutedString(): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');

    $registry->substitute('/orders/{{ order_id }}');
    $registry->substitute('/plain/{{ other }}');

    $this->assertSame([['text' => '/orders/', 'value' => NULL], ['text' => '{{ order_id }}', 'value' => '42']], array_values(array_filter($registry->getPieces('/orders/42') ?? [], static fn(array $piece): bool => $piece['text'] !== '')));
    $this->assertNull($registry->getPieces('/plain/{{ other }}'));

    $registry->clear();
    $this->assertNull($registry->getPieces('/orders/42'));
  }

  /**
   * Tests which strings of a step may hold a saved value.
   *
   * @param array<int, string> $arguments
   *   The arguments of the step, with their tokens.
   * @param string $text
   *   The string.
   * @param bool $expected
   *   Whether the string may hold a saved value.
   */
  #[DataProvider('dataProviderMayHoldSavedValue')]
  public function testMayHoldSavedValue(array $arguments, string $text, bool $expected): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');
    array_map($registry->substitute(...), $arguments);

    $this->assertSame($expected, $registry->mayHoldSavedValue($text));

    $registry->clearSubstitutions();
    $this->assertFalse($registry->mayHoldSavedValue($text));
  }

  public static function dataProviderMayHoldSavedValue(): \Iterator {
    yield 'no saved value in the step' => [['written'], 'built', FALSE];
    yield 'saved value' => [['{{ order_id }}'], '42', TRUE];
    yield 'string built in the step' => [['{{ order_id }}', 'written'], '42 written', TRUE];
    yield 'written string' => [['{{ order_id }}', 'written'], 'written', FALSE];
    yield 'written string without its escaped quotes' => [['{{ order_id }}', 'a \"b\"'], 'a "b"', FALSE];
    yield 'string both written and saved' => [['42', '{{ order_id }}'], '42', TRUE];
  }

  public function testEqualTextsWithDifferentSavedPartsCountAsSaved(): void {
    $registry = new SavedValueRegistry();
    $registry->set('name', 'a, b');
    $registry->set('end', 'b');

    $registry->substitute('a, {{ end }}');
    $registry->substitute('{{ name }}');
    $this->assertSame(['a, b'], array_column($registry->getPieces('a, b') ?? [], 'value'));

    $registry->clear();
    $registry->set('end', 'b');
    $registry->set('same', 'b');
    $registry->substitute('a, {{ end }}');
    $registry->substitute('a, {{ same }}');
    $this->assertSame(['b'], array_values(array_filter(array_column($registry->getPieces('a, b') ?? [], 'value'), is_string(...))));
  }

  public function testClearDropsValuesAndReservedNames(): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');
    $registry->reserve(['User Login'], 'the "mapping.groups" option');

    $registry->clear();
    $registry->set('User Login', '/user/login');

    $this->assertFalse($registry->has('order_id'));
    $this->assertSame('/user/login', $registry->substitute('{{ User Login }}'));
  }

}
