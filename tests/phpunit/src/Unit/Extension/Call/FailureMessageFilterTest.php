<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Call;

use Behat\Testwork\Call\Call;
use Behat\Testwork\Call\CallResult;
use DrevOps\BehatSteps\Extension\Call\FailureMessageFilter;
use DrevOps\BehatSteps\Extension\Output\FailureOrigin;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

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
