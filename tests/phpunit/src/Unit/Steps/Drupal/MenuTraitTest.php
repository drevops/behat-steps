<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\MenuTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for MenuTrait.
 */
#[CoversTrait(MenuTrait::class)]
class MenuTraitTest extends UnitTestCase {

  /**
   * Tests a saved value in a field of a menu link.
   *
   * @param string $type
   *   The type of the field.
   * @param string $cell
   *   The cell, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string|null $expected
   *   The value the backend receives, or NULL when the cell is rejected.
   */
  #[DataProvider('dataProviderCreateLinkChecksSavedFile')]
  public function testCreateLinkChecksSavedFile(string $type, string $cell, string $value, ?string $expected): void {
    $created = [];
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_icon' => $type]);
    $backend->method('createEntity')->willReturnCallback(static function (EntityStubInterface $stub) use (&$created): EntityStubInterface {
      $created[] = $stub->getValue('field_icon');

      return new EntityStub('menu_link_content', NULL, ['id' => 1]);
    });
    $registry = new BackendRegistry(['drupal' => $backend]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);
    $context = new MenuTraitTestImplementation();
    $context->setBackendRegistry($registry);
    $context->savedValueSet('value', $value);

    if ($expected === NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value in the field "field_icon" must not hold a URL scheme');
    }

    $context->menuCreateLink(new EntityStub('menu', NULL, ['id' => 'footer']), ['title' => 'Home, sweet home', 'field_icon' => $context->savedValueSubstitute($cell)]);

    $this->assertSame([$expected], $created);
  }

  public static function dataProviderCreateLinkChecksSavedFile(): \Iterator {
    yield 'data URI' => ['image', '{{ value }}', 'data:,a.svg', NULL];
    yield 'name below a written directory' => ['image', 'icons/{{ value }}', 'a.svg', 'icons/a.svg'];
    yield 'written path' => ['image', 'icons/a.svg', '', 'icons/a.svg'];
    yield 'text' => ['string', '{{ value }}', 'data:,a.svg', 'data:,a.svg'];
  }

}

/**
 * Test implementation of MenuTrait.
 */
class MenuTraitTestImplementation extends WebRawContext {

  use MenuTrait;

}
