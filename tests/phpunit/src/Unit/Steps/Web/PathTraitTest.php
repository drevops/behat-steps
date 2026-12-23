<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\MinkExtension\Context\RawMinkContext;
use DrevOps\BehatSteps\Steps\Web\PathTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for PathTrait.
 */
#[CoversTrait(PathTrait::class)]
class PathTraitTest extends UnitTestCase {

  #[DataProvider('dataProviderIsCurrentReadsTheOverriddenPath')]
  public function testIsCurrentReadsTheOverriddenPath(string $path, bool $expected): void {
    $this->assertSame($expected, (new PathTraitTestImplementation())->pathIsCurrent($path));
  }

  public static function dataProviderIsCurrentReadsTheOverriddenPath(): array {
    return [
      'overridden path' => ['/about', TRUE],
      'another path' => ['/en/about', FALSE],
    ];
  }

}

/**
 * Test implementation of PathTrait that overrides the current path.
 */
class PathTraitTestImplementation extends RawMinkContext {

  use PathTrait;

  /**
   * {@inheritdoc}
   */
  public function pathGetCurrent(): string {
    return '/about';
  }

}
