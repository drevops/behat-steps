<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\Core\Field\DatetimeHandler;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\ImageHandler;
use DrevOps\BehatSteps\Extension\Drupal\FileFieldTypes;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests which field types take the path of a file.
 */
#[CoversClass(FileFieldTypes::class)]
class FileFieldTypesTest extends UnitTestCase {

  /**
   * Tests a field type against the configured handlers.
   *
   * @param string $field_type
   *   The field type.
   * @param array<string, mixed> $handlers
   *   The handler classes, keyed by field type.
   * @param bool $expected
   *   Whether the type takes a path.
   */
  #[DataProvider('dataProviderIncludes')]
  public function testIncludes(string $field_type, array $handlers, bool $expected): void {
    $this->assertSame($expected, FileFieldTypes::includes($field_type, $handlers));
  }

  public static function dataProviderIncludes(): \Iterator {
    yield 'file' => ['file', [], TRUE];
    yield 'supported image' => ['supported_image', [], TRUE];
    yield 'text' => ['string', [], FALSE];
    yield 'type mapped to a file handler' => ['svg_image', ['svg_image' => ImageHandler::class], TRUE];
    yield 'type mapped to another handler' => ['rating', ['rating' => DatetimeHandler::class, 'svg_image' => ImageHandler::class], FALSE];
    yield 'invalid entry' => ['rating', ['rating' => 1], FALSE];
  }

}
