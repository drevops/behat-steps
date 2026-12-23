<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use DrevOps\BehatSteps\Steps\Web\MappingTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for MappingTrait.
 */
#[CoversTrait(MappingTrait::class)]
class MappingTraitTest extends UnitTestCase {

  /**
   * A test implementation of MappingTrait.
   */
  protected MappingTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new MappingTraitTestImplementation();
    $this->testObject->setParameters([
      'steps' => [
        'mapping' => [
          'groups' => [
            'paths' => ['User Login' => '/user/login'],
            'pages' => ['Home' => '/'],
          ],
        ],
      ],
    ]);
  }

  /**
   * Tests that a token is replaced by the value it maps to.
   *
   * @param string $argument
   *   The raw step argument.
   * @param string $expected
   *   The expected result.
   */
  #[DataProvider('dataProviderTransformValue')]
  public function testTransformValue(string $argument, string $expected): void {
    $this->assertSame($expected, $this->testObject->mappingTransformValue($argument));
  }

  public static function dataProviderTransformValue(): array {
    return [
      'token alone' => ['{{ User Login }}', '/user/login'],
      'token without padding' => ['{{User Login}}', '/user/login'],
      'token within text' => ['go to {{ Home }} now', 'go to / now'],
      'two tokens' => ['{{ Home }} then {{ User Login }}', '/ then /user/login'],
      'no token' => ['/plain/path', '/plain/path'],
    ];
  }

  public function testTransformTableResolvesEveryCell(): void {
    $table = new TableNode([
      ['path', 'label'],
      ['{{ User Login }}', 'Log in'],
      ['{{ Home }}', 'Home'],
    ]);

    $expected = [
      ['path', 'label'],
      ['/user/login', 'Log in'],
      ['/', 'Home'],
    ];

    $this->assertSame($expected, $this->testObject->mappingTransformTable($table)->getRows());
  }

  public function testUnknownKeyFailsTheStep(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No such mapping: "Nonexistent Key".');

    $this->testObject->mappingTransformValue('{{ Nonexistent Key }}');
  }

  public function testDuplicateKeyAcrossGroupsFailsTheStep(): void {
    $this->testObject->setParameters([
      'steps' => [
        'mapping' => [
          'groups' => [
            'paths' => ['Home' => '/'],
            'pages' => ['Home' => '/front'],
          ],
        ],
      ],
    ]);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Duplicate mapping key "Home" found in groups "paths" and "pages" under "mapping.groups".');

    $this->testObject->mappingTransformValue('{{ Home }}');
  }

  public function testSkippedScenarioLeavesTokensUntouched(): void {
    $this->testObject->mappingBeforeScenario($this->createBeforeScenarioScope(['behat-steps-skip:MappingTrait']));

    $this->assertSame('{{ User Login }}', $this->testObject->mappingTransformValue('{{ User Login }}'));

    $table = new TableNode([['path'], ['{{ User Login }}']]);
    $this->assertSame([['path'], ['{{ User Login }}']], $this->testObject->mappingTransformTable($table)->getRows());
  }

  public function testTokenNamingSavedValueStaysAsWritten(): void {
    $this->testObject->savedValueSet('order_id', '42');

    $this->assertSame('/user/login?order={{ order_id }}', $this->testObject->mappingTransformValue('{{ User Login }}?order={{ order_id }}'));

    $table = new TableNode([['{{ order_id }}', '{{ Home }}']]);
    $this->assertSame([['{{ order_id }}', '/']], $this->testObject->mappingTransformTable($table)->getRows());
  }

  /**
   * Tests that no value can be saved under a configured key.
   *
   * @param string $key
   *   A configured key.
   */
  #[DataProvider('dataProviderConfiguredKeyIsReserved')]
  public function testConfiguredKeyIsReserved(string $key): void {
    $this->testObject->mappingBeforeScenario($this->createBeforeScenarioScope());

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('The value cannot be saved as "%s", because the "mapping.groups" option already defines that name. Save it under another name.', $key));

    $this->testObject->savedValueSet($key, '42');
  }

  public static function dataProviderConfiguredKeyIsReserved(): \Iterator {
    yield 'first group' => ['User Login'];
    yield 'second group' => ['Home'];
  }

  public function testSkippedScenarioReservesNoKey(): void {
    $this->testObject->mappingBeforeScenario($this->createBeforeScenarioScope(['behat-steps-skip:MappingTrait']));
    $this->testObject->savedValueSet('Home', '42');

    $this->assertSame('42', $this->testObject->savedValueSubstitute('{{ Home }}'));
  }

  public function testUnskippedScenarioResolvesTokens(): void {
    $this->testObject->mappingBeforeScenario($this->createBeforeScenarioScope());

    $this->assertSame('/user/login', $this->testObject->mappingTransformValue('{{ User Login }}'));
  }

}

/**
 * Test implementation of MappingTrait.
 */
class MappingTraitTestImplementation extends WebRawContext {

  use MappingTrait;

}
