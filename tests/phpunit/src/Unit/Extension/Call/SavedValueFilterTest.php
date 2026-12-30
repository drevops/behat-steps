<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Behat\Context\Environment\InitializedContextEnvironment;
use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Behat\Definition\Definition;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\StepNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use Behat\MinkExtension\Context\MinkContext;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Environment\Environment;
use Behat\Testwork\Suite\Suite;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface;
use DrevOps\BehatSteps\Extension\Call\Attribute\KeepSavedValueTokens;
use DrevOps\BehatSteps\Extension\Call\SavedValueFilter;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Web\CommandTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebContext;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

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
   * Tests the steps of MinkContext whose saved values break a rule.
   *
   * @param class-string<\Behat\MinkExtension\Context\MinkContext> $class
   *   The context that holds the step.
   * @param string $method
   *   The method of the step.
   * @param array<array-key, mixed> $arguments
   *   The arguments of the step.
   * @param string $message
   *   A part of the expected failure message.
   */
  #[DataProvider('dataProviderMinkStepFailsForSavedValueThatBreaksRule')]
  public function testMinkStepFailsForSavedValueThatBreaksRule(string $class, string $method, array $arguments, string $message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    $this->createMinkFilter()->filterCall($this->createMinkCall($class, $method, $arguments));
  }

  public static function dataProviderMinkStepFailsForSavedValueThatBreaksRule(): \Iterator {
    $path = 'A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment';
    $input = 'A saved value cannot fill a file input.';

    yield 'path' => [MinkContext::class, 'attachFileToField', ['field' => 'file', 'path' => 'docs/{{ parent }}'], $path];
    yield 'path of an override' => [OverridingMinkContext::class, 'attachFileToField', ['field' => 'file', 'file_name' => '{{ parent }}'], $path];
    yield 'control character in the path' => [MinkContext::class, 'attachFileToField', ['file', '{{ control }}'], 'but the result is "/ [31m"'];
    yield 'value' => [MinkContext::class, 'fillField', ['field' => 'file', 'value' => '{{ name }}'], $input];
    yield 'value of a field with an escaped quote' => [MinkContext::class, 'fillField', ['field' => 'file \"quoted\"', 'value' => '{{ name }}'], $input];
    yield 'value of an override' => [OverridingMinkContext::class, 'fillField', ['name' => 'file', 'text' => '{{ name }}'], $input];
    yield 'multi-line text' => [MinkContext::class, 'fillField', ['field' => 'file', 1 => new PyStringNode(['a', '{{ name }}'], 1)], $input];
    yield 'table as a value' => [MinkContext::class, 'fillField', ['field' => 'file', 1 => new TableNode([['a'], ['{{ name }}']])], $input];
    yield 'row' => [MinkContext::class, 'fillFields', [new TableNode([['text', 'a'], ['file', '{{ name }}']])], $input];
    yield 'row with several values' => [MinkContext::class, 'fillFields', [new TableNode([['file', 'a', '{{ name }}']])], $input];
  }

  /**
   * Tests the fill steps on a driver that cannot type a value as text.
   *
   * @param string $method
   *   The method of the step.
   * @param array<array-key, mixed> $arguments
   *   The arguments of the step.
   * @param bool $is_accepted
   *   Whether the step runs.
   */
  #[DataProvider('dataProviderFillStepOnOtherDriver')]
  public function testFillStepOnOtherDriver(string $method, array $arguments, bool $is_accepted): void {
    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('cannot fill a field with a saved value');
    }

    $call = $this->createMinkCall(MinkContext::class, $method, $arguments, '', $this->createStub(DriverInterface::class));

    $this->assertInstanceOf(DefinitionCall::class, $this->createMinkFilter()->filterCall($call));
  }

  public static function dataProviderFillStepOnOtherDriver(): \Iterator {
    yield 'text field' => ['fillField', ['text', '{{ name }}'], FALSE];
    yield 'missing field' => ['fillField', ['missing', '{{ name }}'], FALSE];
    yield 'row' => ['fillFields', [new TableNode([['text', '{{ name }}']])], FALSE];
    yield 'written value of a saved field' => ['fillField', ['{{ field }}', '/a.txt'], TRUE];
  }

  /**
   * Tests the steps of MinkContext whose arguments keep every rule.
   *
   * @param string $method
   *   The method of the step.
   * @param array<array-key, mixed> $arguments
   *   The arguments of the step.
   */
  #[DataProvider('dataProviderMinkStepIsAccepted')]
  public function testMinkStepIsAccepted(string $method, array $arguments): void {
    $call = $this->createMinkCall(MinkContext::class, $method, $arguments);

    $this->assertInstanceOf(DefinitionCall::class, $this->createMinkFilter()->filterCall($call));
  }

  public static function dataProviderMinkStepIsAccepted(): \Iterator {
    yield 'saved file name' => ['attachFileToField', ['file', '../{{ name }}']];
    yield 'written path' => ['attachFileToField', ['{{ name }}', '../a.txt']];
    yield 'saved value in a text field' => ['fillField', ['text', '{{ parent }}']];
    yield 'saved value in a missing field' => ['fillField', ['missing', '{{ name }}']];
    yield 'written value in a file input' => ['fillField', ['file', '/a.txt']];
    yield 'value that is no text' => ['fillField', ['{{ name }}', 3]];
    yield 'written row beside a saved one' => ['fillFields', [new TableNode([['text', '{{ name }}'], ['file', '/a.txt']])]];
    yield 'other step' => ['pressButton', ['{{ parent }}']];
  }

  /**
   * Tests the files that a path starting with a saved value can attach.
   *
   * @param string $path
   *   The path, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param bool $is_accepted
   *   Whether the step runs.
   */
  #[DataProvider('dataProviderAttachedFileIsFixture')]
  public function testAttachedFileIsFixture(string $path, string $value, bool $is_accepted): void {
    $this->writeFixture('fixtures/text.txt', 'content');
    $this->writeFixture('outside.txt', 'content');
    $registry = new SavedValueRegistry();
    $registry->set('value', $value);
    $call = $this->createMinkCall(MinkContext::class, 'attachFileToField', ['file', $path], static::$tmp . '/fixtures');

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('The file "%s" is not in the directory that the Mink "files_path" parameter names.', $value));
    }

    $this->assertInstanceOf(DefinitionCall::class, (new SavedValueFilter($registry))->filterCall($call));
  }

  public static function dataProviderAttachedFileIsFixture(): \Iterator {
    yield 'fixture' => ['{{ value }}', 'text.txt', TRUE];
    yield 'no fixture' => ['{{ value }}', 'composer.json', FALSE];
    yield 'directory' => ['{{ value }}', '.', FALSE];
    yield 'below a written directory' => ['tests/{{ value }}', 'composer.json', TRUE];
  }

  public function testAttachedFileBelowTheRootDirectoryIsFixture(): void {
    $file = realpath($this->writeFixture('text.txt', 'content'));
    $registry = new SavedValueRegistry();
    $registry->set('value', ltrim((string) $file, '/'));
    $call = $this->createMinkCall(MinkContext::class, 'attachFileToField', ['file', '{{ value }}'], '/');

    $this->assertInstanceOf(DefinitionCall::class, (new SavedValueFilter($registry))->filterCall($call));
  }

  public function testFillStepIsAcceptedWithoutMinkContextInTheSuite(): void {
    $environment = new InitializedContextEnvironment($this->createStub(Suite::class));
    $environment->registerContext(new WebRawContext());
    $call = $this->createCall(['file', '{{ order_id }}'], new \ReflectionMethod(MinkContext::class, 'fillField'), $environment);

    $this->assertInstanceOf(DefinitionCall::class, $this->filter->filterCall($call));
  }

  /**
   * Creates a filter holding a value for each rule.
   */
  protected function createMinkFilter(): SavedValueFilter {
    $registry = new SavedValueRegistry();
    $registry->set('name', 'text.txt');
    $registry->set('parent', '../text.txt');
    $registry->set('field', 'text');
    $registry->set('control', "/\x1B[31m");

    return new SavedValueFilter($registry);
  }

  /**
   * Builds the call of a step of MinkContext on a page with fields.
   *
   * @param class-string<\Behat\MinkExtension\Context\MinkContext> $class
   *   The context that holds the step.
   * @param string $method
   *   The method of the step.
   * @param array<array-key, mixed> $arguments
   *   The arguments of the step.
   * @param string $files_path
   *   The directory of the fixtures.
   * @param \Behat\Mink\Driver\DriverInterface|null $driver
   *   The browser driver, or NULL for one that types text.
   */
  protected function createMinkCall(string $class, string $method, array $arguments, string $files_path = '', ?DriverInterface $driver = NULL): DefinitionCall {
    $file = $this->createStub(NodeElement::class);
    $file->method('getAttribute')->willReturn('file');
    $text = $this->createStub(NodeElement::class);
    $text->method('getAttribute')->willReturn('text');
    $text->method('findAll')->willReturn([]);
    $page = $this->createStub(DocumentElement::class);
    $page->method('findField')->willReturnMap([['file', $file], ['file "quoted"', $file], ['text', $text], ['missing', NULL]]);
    $session = $this->createStub(Session::class);
    $session->method('getPage')->willReturn($page);
    $session->method('getDriver')->willReturn($driver ?? $this->createStubForIntersectionOfInterfaces([DriverInterface::class, TextInputDriverInterface::class]));
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $context = new $class();
    $context->setMink($mink);
    $context->setMinkParameters(['files_path' => $files_path]);
    $environment = new InitializedContextEnvironment($this->createStub(Suite::class));
    $environment->registerContext(new WebRawContext());
    $environment->registerContext($context);

    return $this->createCall($arguments, new \ReflectionMethod($class, $method), $environment);
  }

  /**
   * Builds the call Behat makes for a step.
   *
   * @param array<array-key, mixed> $arguments
   *   The step's arguments.
   * @param \ReflectionFunctionAbstract|null $reflection
   *   The step's method, or NULL for an unmarked one.
   * @param \Behat\Testwork\Environment\Environment|null $environment
   *   The environment of the step, or NULL for one without contexts.
   */
  protected function createCall(array $arguments, ?\ReflectionFunctionAbstract $reflection = NULL, ?Environment $environment = NULL): DefinitionCall {
    $definition = $this->createStub(Definition::class);
    $definition->method('getReflection')->willReturn($reflection ?? new \ReflectionFunction(static function (): void {}));
    $step = new StepNode('When', 'I visit', [], 3, 'When');
    $feature = new FeatureNode('Feature', NULL, [], NULL, [], 'Feature', 'en', NULL, 1);

    return new DefinitionCall($environment ?? $this->createStub(Environment::class), $feature, $step, $definition, $arguments);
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

/**
 * Context overriding steps of MinkContext with parameters it renames.
 *
 * Mink extension 2 leaves these parameters untyped and version 3 types them as
 * strings, so only 'mixed' is compatible with both.
 */
class OverridingMinkContext extends MinkContext {

  /**
   * {@inheritdoc}
   */
  public function fillField(mixed $name, mixed $text): void {
    if (is_string($name) && is_string($text)) {
      parent::fillField($name, trim($text));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function attachFileToField(mixed $field, mixed $file_name): void {
    if (is_string($field) && is_string($file_name)) {
      parent::attachFileToField($field, trim($file_name));
    }
  }

}
