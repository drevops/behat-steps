<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\TestmodeTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;

/**
 * Tests switching Testmode on and off around a scenario.
 */
#[CoversTrait(TestmodeTrait::class)]
class TestmodeTraitTest extends UnitTestCase {

  public function testTeardownOfScenarioThatEnabledNothingTouchesNoBackend(): void {
    $this->expectNotToPerformAssertions();

    // The context holds no backend registry, so resolving a backend would
    // throw.
    (new TestmodeTraitTestImplementation())->testmodeAfterScenario($this->createAfterScenarioScope(['testmode']));
  }

  public function testUnmetPrerequisiteFailsTheSetupAndLeavesNothingToUndo(): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(FALSE);

    $registry = new BackendRegistry(['drupal' => $drupal]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new TestmodeTraitTestImplementation();
    $context->setBackendRegistry($registry);

    try {
      $context->testmodeBeforeScenario($this->createBeforeScenarioScope(['testmode']));
      $this->fail('A missing "testmode" module did not fail the setup.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('TestmodeTrait requires that the "testmode" module from the "drupal/testmode" package is enabled, which does not hold. Meet the prerequisite, or switch TestmodeTrait off with the "testmode.enabled" option or the "@behat-steps-skip:TestmodeTrait" tag.', $exception->getMessage());
    }

    $this->assertFalse($context->testIsActive());
  }

  public function testSetupWritesTheModeAndTeardownRemovesIt(): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);
    $drupal->expects($this->once())->method('stateSet')->with('testmode.enabled', TRUE);
    $drupal->expects($this->once())->method('stateDelete')->with('testmode.enabled');
    $drupal->expects($this->exactly(2))->method('cacheInvalidateTags')->with(['testmode:views', 'testmode:config']);

    $registry = new BackendRegistry(['drupal' => $drupal]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new TestmodeTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $context->testmodeBeforeScenario($this->createBeforeScenarioScope(['testmode']));
    $this->assertTrue($context->testIsActive());

    $context->testmodeAfterScenario($this->createAfterScenarioScope(['testmode']));
    $this->assertFalse($context->testIsActive());
  }

  public function testScenarioWithoutTheTagTouchesNoBackend(): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($this->never())->method($this->anything());

    $registry = new BackendRegistry(['drupal' => $drupal]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new TestmodeTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $context->testmodeBeforeScenario($this->createBeforeScenarioScope());
    $context->testmodeAfterScenario($this->createAfterScenarioScope());

    $this->assertFalse($context->testIsActive());
  }

}

/**
 * Test implementation of TestmodeTrait.
 *
 * Exposes whether the scenario enabled test mode.
 */
class TestmodeTraitTestImplementation extends WebRawContext {

  use TestmodeTrait;

  public function testIsActive(): bool {
    return $this->testmodeActive;
  }

}
