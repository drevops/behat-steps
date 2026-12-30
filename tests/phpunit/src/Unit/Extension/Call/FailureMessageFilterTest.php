<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Behat\Definition\Definition;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\StepNode;
use Behat\Gherkin\Node\TableNode;
use Behat\MinkExtension\Context\MinkContext;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Call\CallResult;
use Behat\Testwork\Environment\Environment;
use DrevOps\BehatSteps\Extension\Call\FailureMessageFilter;
use DrevOps\BehatSteps\Extension\Output\FailureOrigin;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the filter sanitizing the messages of failures.
 */
#[CoversClass(FailureMessageFilter::class)]
#[CoversClass(FailureOrigin::class)]
class FailureMessageFilterTest extends UnitTestCase {

  public function testMessageOfThePackageIsSanitizedInPlace(): void {
    $exception = $this->createPackageException("\x1B[31mhttp://bob:pw@example.com");
    $result = $this->createResult($exception);
    $filter = new FailureMessageFilter();

    $this->assertTrue($filter->supportsResult($result));
    $this->assertSame($result, $filter->filterResult($result));
    $this->assertSame($exception, $result->getException());
    $this->assertStringContainsString('" [31mhttp://example.com{"', $exception->getMessage());
  }

  public function testCleanMessageIsKept(): void {
    $exception = $this->createPackageException('order id');
    $message = $exception->getMessage();

    (new FailureMessageFilter())->filterResult($this->createResult($exception));

    $this->assertSame($message, $exception->getMessage());
  }

  public function testOtherResultsAreNotSupported(): void {
    $filter = new FailureMessageFilter();
    $passed = $this->createResult(NULL);

    $this->assertFalse($filter->supportsResult($passed));
    $this->assertSame($passed, $filter->filterResult($passed));
    $this->assertFalse($filter->supportsResult($this->createResult(new \RuntimeException("\x1B[31mA step of the project"))));
  }

  /**
   * Tests which failures of MinkContext are sanitized.
   *
   * @param string $class
   *   The class of the step.
   * @param array<int, mixed> $arguments
   *   The arguments of the step.
   * @param bool $expected
   *   Whether the failure is sanitized.
   */
  #[DataProvider('dataProviderMinkFailureWithSavedValueIsSupported')]
  public function testMinkFailureWithSavedValueIsSupported(string $class, array $arguments, bool $expected): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', "a\x1B[31m");
    $registry->substitute('{{ value }}');
    $definition = $this->createStub(Definition::class);
    $definition->method('getReflection')->willReturn(new \ReflectionMethod($class, '__construct'));
    $feature = new FeatureNode('Feature', NULL, [], NULL, [], 'Feature', 'en', NULL, 1);
    $call = new DefinitionCall($this->createStub(Environment::class), $feature, new StepNode('Then', 'a step', [], 3, 'Then'), $definition, $arguments);
    $result = new CallResult($call, NULL, new \RuntimeException("The text \"a\x1B[31m\" was not found."));

    $this->assertSame($expected, (new FailureMessageFilter($registry))->supportsResult($result));
    $this->assertFalse((new FailureMessageFilter())->supportsResult($result));
  }

  public static function dataProviderMinkFailureWithSavedValueIsSupported(): \Iterator {
    $value = "a\x1B[31m";

    yield 'saved text' => [FailureMessageMinkContext::class, [$value], TRUE];
    yield 'saved table cell' => [FailureMessageMinkContext::class, [new TableNode([['a', $value]])], TRUE];
    yield 'written text' => [FailureMessageMinkContext::class, ['a'], FALSE];
    yield 'step of another context' => [\ArrayObject::class, [$value], FALSE];
  }

  /**
   * Returns an exception this package raised with the given text in it.
   */
  protected function createPackageException(string $text): \RuntimeException {
    try {
      (new SavedValueRegistry())->set($text . '{', '');
    }
    catch (\RuntimeException $exception) {
      return $exception;
    }

    $this->fail('The registry accepted an invalid name.');
  }

  /**
   * Returns the result of a call that raised the given exception.
   */
  protected function createResult(?\Exception $exception): CallResult {
    return new CallResult($this->createStub(Call::class), NULL, $exception);
  }

}

/**
 * Context whose constructor stands in for a step of MinkContext.
 */
class FailureMessageMinkContext extends MinkContext {

  public function __construct() {}

}
