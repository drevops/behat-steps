<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Capability\CacheCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\ModuleTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests for ModuleTrait.
 */
#[CoversTrait(ModuleTrait::class)]
class ModuleTraitTest extends UnitTestCase {

  /**
   * Tests that the tags of the scenario and its feature change each module once.
   *
   * @param list<string> $scenario_tags
   *   Tags on the scenario.
   * @param list<string> $feature_tags
   *   Tags on the feature.
   * @param bool $is_enabled
   *   Whether the module starts enabled.
   * @param string|null $expected_call
   *   The backend method expected to run once, or NULL when neither runs.
   */
  #[DataProvider('dataProviderBeforeScenarioAppliesTags')]
  public function testBeforeScenarioAppliesTags(array $scenario_tags, array $feature_tags, bool $is_enabled, ?string $expected_call): void {
    $backend = $this->createModuleBackend();
    $backend->method('moduleIsEnabled')->willReturn($is_enabled);
    $backend->method('moduleIsPresent')->willReturn(TRUE);
    $backend->expects($expected_call === 'moduleInstall' ? $this->once() : $this->never())->method('moduleInstall')->with('help');
    $backend->expects($expected_call === 'moduleUninstall' ? $this->once() : $this->never())->method('moduleUninstall')->with('help');
    $backend->expects($this->never())->method('cacheClear');

    $this->createContext($backend)->moduleBeforeScenario($this->createBeforeScenarioScope($scenario_tags, $feature_tags));
  }

  public static function dataProviderBeforeScenarioAppliesTags(): array {
    return [
      'enabled on the scenario' => [['module:help'], [], FALSE, 'moduleInstall'],
      'enabled on the feature' => [[], ['module:help'], FALSE, 'moduleInstall'],
      'disabled on the feature' => [[], ['module:!help'], TRUE, 'moduleUninstall'],
      'already in the state the feature asks for' => [[], ['module:help'], TRUE, NULL],
      'the scenario disables what the feature enables' => [['module:!help'], ['module:help'], FALSE, NULL],
      'the scenario enables what the feature disables' => [['module:help'], ['module:!help'], TRUE, NULL],
      'skipped on the feature' => [['module:help'], ['behat-steps-skip:ModuleTrait'], FALSE, NULL],
    ];
  }

  /**
   * Tests that a reinstalled module gets its stored settings back.
   *
   * @param array<string, mixed> $settings
   *   The settings of the module before the scenario.
   * @param bool $is_enabled_again
   *   Whether the scenario enables the module again.
   * @param bool $is_restored
   *   Whether the settings are written back.
   */
  #[DataProvider('dataProviderAfterScenarioRestoresSettings')]
  public function testAfterScenarioRestoresSettings(array $settings, bool $is_enabled_again, bool $is_restored): void {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface&\PHPUnit\Framework\MockObject\MockObject $backend */
    $backend = $this->createMockForIntersectionOfInterfaces([BackendInterface::class, ModuleCapabilityInterface::class, ConfigCapabilityInterface::class]);
    $is_enabled = TRUE;
    $backend->method('moduleIsPresent')->willReturn(TRUE);
    $backend->method('moduleIsEnabled')->willReturnCallback(static function () use (&$is_enabled): bool {
      return $is_enabled;
    });
    $backend->expects($this->once())->method('moduleUninstall')->willReturnCallback(static function () use (&$is_enabled): void {
      $is_enabled = FALSE;
    });
    $backend->expects($this->once())->method('moduleInstall')->willReturnCallback(static function () use (&$is_enabled): void {
      $is_enabled = TRUE;
    });
    $backend->expects($this->once())->method('configGetData')->with('shield.settings')->willReturn($settings);
    $backend->expects($is_restored ? $this->once() : $this->never())->method('configSetData')->with('shield.settings', $settings);

    $context = $this->createContext($backend);
    $context->moduleEnsureDisabled('shield');

    if ($is_enabled_again) {
      $context->moduleEnsureEnabled('shield');
    }

    $context->moduleAfterScenario($this->createAfterScenarioScope());

    $this->assertTrue($context->moduleIsEnabled('shield'));
  }

  public static function dataProviderAfterScenarioRestoresSettings(): \Iterator {
    yield 'stored settings' => [['credentials' => ['user' => 'admin']], FALSE, TRUE];
    yield 'module enabled again by the scenario' => [['credentials' => ['user' => 'admin']], TRUE, TRUE];
    yield 'no settings' => [[], FALSE, FALSE];
  }

  /**
   * Builds a context resolving the module capability to the given backend.
   */
  protected function createContext(BackendInterface $backend): ModuleTraitTestImplementation {
    $backend_registry = new BackendRegistry(['test' => $backend]);
    $backend_registry->setScenarioBackends(['test' => 'test']);

    $context = new ModuleTraitTestImplementation();
    $context->setBackendRegistry($backend_registry);

    return $context;
  }

  /**
   * Builds a backend double that installs modules and clears caches.
   *
   * @return \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface&\PHPUnit\Framework\MockObject\MockObject
   *   The backend double.
   */
  protected function createModuleBackend(): BackendInterface&ModuleCapabilityInterface&MockObject {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface&\PHPUnit\Framework\MockObject\MockObject $backend */
    $backend = $this->createMockForIntersectionOfInterfaces([BackendInterface::class, ModuleCapabilityInterface::class, CacheCapabilityInterface::class]);

    return $backend;
  }

}

/**
 * Test implementation of ModuleTrait.
 */
class ModuleTraitTestImplementation extends WebRawContext {

  use ModuleTrait;

}
