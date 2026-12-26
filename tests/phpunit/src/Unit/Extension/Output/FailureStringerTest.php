<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Output;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use DrevOps\BehatSteps\Extension\Output\FailureOrigin;
use DrevOps\BehatSteps\Extension\Output\FailureStringer;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Tests the text printed for a failure at each verbosity.
 */
#[CoversClass(FailureStringer::class)]
#[CoversClass(FailureOrigin::class)]
class FailureStringerTest extends UnitTestCase {

  public function testSupportsOnlyFailuresOfThePackage(): void {
    $stringer = new FailureStringer();

    $this->assertFalse($stringer->supportsException(new \RuntimeException('A step of the project')));

    try {
      (new SavedValueRegistry())->set('{', '');
      $this->fail('The registry accepted an invalid name.');
    }
    catch (\RuntimeException $exception) {
      $this->assertTrue($stringer->supportsException($exception));
    }
  }

  #[DataProvider('dataProviderStringException')]
  public function testStringException(int $verbosity, bool $is_debug): void {
    $driver = $this->createStub(DriverInterface::class);
    $driver->method('getContent')->willReturn("<body>\x1B[31m {\"a\":\"https:\\/\\/bob:pw@example.com\\/a\"} ##[error]</body>");
    $driver->method('getCurrentUrl')->willReturn('https://bob:pw@example.com/user/reset/1/1700000000/aB-c_d');
    $driver->method('getStatusCode')->willReturn(200);

    $text = (new FailureStringer())->stringException(new ExpectationException("\x1B[31mNot found on https://bob:pw@example.com.", $driver), $verbosity);

    $this->assertStringContainsString(' [31mNot found on https://example.com.', $text);
    $this->assertStringNotContainsString('bob', $text);
    $this->assertStringNotContainsString("\x1B", $text);
    $this->assertStringNotContainsString('##[', $text);
    $this->assertStringNotContainsString('aB-c_d', $text);
    $this->assertSame($is_debug, str_contains($text, '|  <body> [31m {"a":"https:\/\/example.com\/a"} # #[error]</body>'));
    $this->assertSame($is_debug, str_contains($text, 'https://example.com/user/reset/1/1700000000/***'));

    $previous = new \RuntimeException("Previous\x07 https://bob:pw@example.com");

    $text = (new FailureStringer())->stringException(new \RuntimeException('Failed.', 0, $previous), $verbosity);

    $this->assertStringContainsString('Failed.', $text);
    $this->assertStringNotContainsString('bob', $text);
    $this->assertSame($is_debug, str_contains($text, 'Previous  https://example.com'));
  }

  public static function dataProviderStringException(): \Iterator {
    yield 'normal' => [OutputInterface::VERBOSITY_NORMAL, FALSE];
    yield 'verbose' => [OutputInterface::VERBOSITY_VERBOSE, FALSE];
    yield 'very verbose' => [OutputInterface::VERBOSITY_VERY_VERBOSE, FALSE];
    yield 'debug' => [OutputInterface::VERBOSITY_DEBUG, TRUE];
  }

  public function testFormatIsBehatsOwn(): void {
    $this->assertSame('Failed. (RuntimeException)', (new FailureStringer())->stringException(new \RuntimeException('Failed.'), OutputInterface::VERBOSITY_NORMAL));
  }

}
