<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;

/**
 * Tests for SavedValueTrait.
 */
#[CoversTrait(SavedValueTrait::class)]
class SavedValueTraitTest extends UnitTestCase {

  public function testSavedValueIsSharedThroughTheRegistry(): void {
    $registry = new SavedValueRegistry();
    $first = new SavedValueTraitTestImplementation();
    $first->savedValueSetRegistry($registry);
    $second = new SavedValueTraitTestImplementation();
    $second->savedValueSetRegistry($registry);

    $first->savedValueSet('order_id', '42');

    $this->assertSame($registry, $second->savedValueGetRegistry());
    $this->assertTrue($second->savedValueExists('order_id'));
    $this->assertFalse($second->savedValueExists('other'));
    $this->assertSame('/orders/42', $second->savedValueSubstitute('/orders/{{ order_id }}'));
  }

  public function testStandaloneContextKeepsItsOwnRegistry(): void {
    $context = new SavedValueTraitTestImplementation();
    $context->savedValueSet('order_id', '42');

    $this->assertSame('42', $context->savedValueSubstitute('{{ order_id }}'));
  }

}

/**
 * Test implementation of SavedValueTrait.
 */
class SavedValueTraitTestImplementation {

  use SavedValueTrait;

}
