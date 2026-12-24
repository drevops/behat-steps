<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Behat\Definition\Definition;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\StepNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Environment\Environment;
use DrevOps\BehatSteps\Extension\Call\Attribute\KeepSavedValueTokens;
use DrevOps\BehatSteps\Extension\Call\SavedValueFilter;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Web\CommandTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebContext;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests the filter replacing saved value tokens in a step's arguments.
 */
#[CoversClass(SavedValueFilter::class)]
class SavedValueFilterTest extends UnitTestCase {

  /**
   * The filter under test.
   */
  protected SavedValueFilter $filter;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');

    $this->filter = new SavedValueFilter($registry);
  }

  public function testItSupportsOnlyDefinitionCalls(): void {
    $this->assertTrue($this->filter->supportsCall($this->createCall([])));
    $this->assertFalse($this->filter->supportsCall($this->createStub(Call::class)));
  }

  public function testAnotherCallIsReturnedAsIs(): void {
    $call = $this->createStub(Call::class);

    $this->assertSame($call, $this->filter->filterCall($call));
  }

  public function testTokensAreReplacedInEveryKindOfArgument(): void {
    $object = new \stdClass();
    $call = $this->createCall([
      'url' => '/orders/{{ order_id }}',
      'table' => new TableNode([5 => ['id', 'title'], 6 => ['{{ order_id }}', 'Shoes']]),
      'body' => new PyStringNode(['{', '  "id": {{ order_id }}', '}'], 7),
      'object' => $object,
      'count' => 3,
    ]);

    $filtered = $this->filter->filterCall($call);
    $this->assertInstanceOf(DefinitionCall::class, $filtered);

    $arguments = $filtered->getArguments();
    $this->assertSame(['url', 'table', 'body', 'object', 'count'], array_keys($arguments));
    $this->assertSame('/orders/42', $arguments['url']);
    $this->assertInstanceOf(TableNode::class, $arguments['table']);
    $this->assertSame([5 => ['id', 'title'], 6 => ['42', 'Shoes']], $arguments['table']->getTable());
    $this->assertInstanceOf(PyStringNode::class, $arguments['body']);
    $this->assertSame("{\n  \"id\": 42\n}", $arguments['body']->getRaw());
    $this->assertSame(7, $arguments['body']->getLine());
    $this->assertSame($object, $arguments['object']);
    $this->assertSame(3, $arguments['count']);

    $this->assertSame($call->getStep(), $filtered->getStep());
    $this->assertSame($call->getFeature(), $filtered->getFeature());
    $this->assertSame($call->getCallee(), $filtered->getCallee());
    $this->assertSame($call->getEnvironment(), $filtered->getEnvironment());
  }

  public function testWrittenArgumentIsNotTakenForSavedValueOfAnEarlierStep(): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');
    $filter = new SavedValueFilter($registry);

    $filter->filterCall($this->createCall(['/orders/{{ order_id }}']));
    $this->assertNotNull($registry->getPieces('/orders/42'));

    $filter->filterCall($this->createCall(['/orders/42']));
    $this->assertNull($registry->getPieces('/orders/42'));
    $this->assertSame('42', $registry->substitute('{{ order_id }}'));
  }

  public function testWrittenArgumentSharesTheRecordOfAnEqualSavedValueInTheSameStep(): void {
    $registry = new SavedValueRegistry();
    $registry->set('order_id', '42');

    $filtered = (new SavedValueFilter($registry))->filterCall($this->createCall(['{{ order_id }}', '42']));

    $this->assertInstanceOf(DefinitionCall::class, $filtered);
    $this->assertSame(['42', '42'], $filtered->getArguments());
    $this->assertNotNull($registry->getPieces('42'));
  }

  public function testCallWithoutTokensIsReturnedAsIs(): void {
    $call = $this->createCall(['/orders/{{ other }}', new TableNode([['id']]), new PyStringNode(['text'], 7)]);

    $this->assertSame($call, $this->filter->filterCall($call));
  }

  public function testMarkedStepReceivesItsTokensAsWritten(): void {
    $call = $this->createCall(['echo {{ order_id }}'], new \ReflectionMethod(CommandTrait::class, 'commandRun'));

    $this->assertSame($call, $this->filter->filterCall($call));
  }

  public function testOverrideOfMarkedStepReceivesItsTokensAsWritten(): void {
    $this->assertSame([], (new \ReflectionMethod(OverridingCommandContext::class, 'commandRun'))->getAttributes(KeepSavedValueTokens::class));

    foreach ([OverridingCommandContext::class, OverridingTraitCommandContext::class] as $class) {
      $call = $this->createCall(['echo {{ order_id }}'], new \ReflectionMethod($class, 'commandRun'));

      $this->assertSame($call, $this->filter->filterCall($call));
    }
  }

  /**
   * Builds the call Behat makes for a step.
   *
   * @param array<array-key, mixed> $arguments
   *   The step's arguments.
   * @param \ReflectionFunctionAbstract|null $reflection
   *   The step's method, or NULL for an unmarked one.
   */
  protected function createCall(array $arguments, ?\ReflectionFunctionAbstract $reflection = NULL): DefinitionCall {
    $definition = $this->createStub(Definition::class);
    $definition->method('getReflection')->willReturn($reflection ?? new \ReflectionFunction(static function (): void {}));
    $step = new StepNode('When', 'I visit', [], 3, 'When');
    $feature = new FeatureNode('Feature', NULL, [], NULL, [], 'Feature', 'en', NULL, 1);

    return new DefinitionCall($this->createStub(Environment::class), $feature, $step, $definition, $arguments);
  }

}

/**
 * Context overriding a marked step of its parent class.
 */
class OverridingCommandContext extends WebContext {

  /**
   * {@inheritdoc}
   */
  public function commandRun(string $command): void {
    parent::commandRun('time ' . $command);
  }

}

/**
 * Context overriding a marked step of a trait it composes.
 */
class OverridingTraitCommandContext extends WebRawContext {

  use CommandTrait;

  /**
   * {@inheritdoc}
   */
  public function commandRun(string $command): void {
    $this->commandExecute('time ' . $command);
  }

}
