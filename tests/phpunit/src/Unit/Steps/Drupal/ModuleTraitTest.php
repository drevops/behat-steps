<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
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
    $backend->method('configExists')->willReturnCallback(static function () use (&$is_enabled, $settings): bool {
      return $is_enabled && $settings !== [];
    });
    $backend->expects($settings === [] ? $this->never() : $this->once())->method('configGetData')->with('shield.settings')->willReturn($settings);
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
   * Tests that the teardown restores every module past one that fails.
   *
   * @param array<int, string> $failing
   *   The modules whose reinstall fails.
   * @param string|null $expected_message
   *   The failure expected, or NULL for none.
   */
  #[DataProvider('dataProviderAfterScenarioContinuesPastFailure')]
  public function testAfterScenarioContinuesPastFailure(array $failing, ?string $expected_message): void {
    $enabled = new \ArrayObject(['a' => TRUE, 'b' => TRUE, 'c' => TRUE]);
    $backend = $this->createModuleBackend();
    $backend->method('moduleIsPresent')->willReturn(TRUE);
    $backend->method('moduleIsEnabled')->willReturnCallback(static fn(string $module): bool => (bool) $enabled[$module]);
    $backend->method('moduleUninstall')->willReturnCallback(static function (string $module) use ($enabled): void {
      $enabled[$module] = FALSE;
    });
    $backend->method('moduleInstall')->willReturnCallback(static function (string $module) use ($enabled, $failing): void {
      if (in_array($module, $failing, TRUE)) {
        throw new \RuntimeException('Failed ' . $module . '.');
      }

      $enabled[$module] = TRUE;
    });
    $context = $this->createContext($backend);
    array_map($context->moduleEnsureDisabled(...), ['a', 'b', 'c']);
    $message = NULL;

    try {
      $context->moduleAfterScenario($this->createAfterScenarioScope());
    }
    catch (\RuntimeException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame($expected_message, $message);
    $this->assertSame($failing, array_keys(array_filter($enabled->getArrayCopy(), static fn(bool $is_enabled): bool => !$is_enabled)));

    // The next teardown has nothing left to restore.
    $context->moduleAfterScenario($this->createAfterScenarioScope());
  }

  public static function dataProviderAfterScenarioContinuesPastFailure(): \Iterator {
    yield 'none fails' => [[], NULL];
    yield '1 fails' => [['a'], 'Failed to enable module "a": Failed a..'];
    yield '2 fail' => [['a', 'b'], 'Failed to enable module "a": Failed a..' . PHP_EOL . 'Failed to enable module "b": Failed b..'];
  }

  /**
   * Tests settings that another teardown restored before the module.
   *
   * @param array<string, string> $settings
   *   The restored settings.
   * @param bool $is_failing
   *   Whether the module cannot be enabled again.
   */
  #[DataProvider('dataProviderAfterScenarioKeepsSettingsRestoredEarlier')]
  public function testAfterScenarioKeepsSettingsRestoredEarlier(array $settings, bool $is_failing): void {
    $enabled = new \ArrayObject(['shield' => TRUE]);
    /** @var \ArrayObject<string, array<string, string>> $config */
    $config = new \ArrayObject(['shield.settings' => ['user' => 'weaker']]);
    $context = $this->createContext($this->createSiteBackend($enabled, $config, [], $is_failing));
    $message = NULL;

    $context->moduleEnsureDisabled('shield');
    $config['shield.settings'] = $settings;

    try {
      $context->moduleAfterScenario($this->createAfterScenarioScope());
    }
    catch (\RuntimeException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame($is_failing ? 'Failed to enable module "shield": The code is missing..' : NULL, $message);
    $this->assertSame(!$is_failing, $enabled['shield']);
    $this->assertSame($settings, $config['shield.settings']);
  }

  public static function dataProviderAfterScenarioKeepsSettingsRestoredEarlier(): \Iterator {
    yield 'settings' => [['user' => 'admin'], FALSE];
    yield 'empty settings' => [[], FALSE];
    yield 'settings of a module that fails to install' => [['user' => 'admin'], TRUE];
  }

  /**
   * Tests that a module disabled along with an earlier one is restored.
   *
   * @param bool $is_tagged
   *   Whether tags disable the modules, rather than the step.
   */
  #[DataProvider('dataProviderAfterScenarioRestoresNamedDependent')]
  public function testAfterScenarioRestoresNamedDependent(bool $is_tagged): void {
    $enabled = new \ArrayObject(['base' => TRUE, 'dependent' => TRUE]);
    /** @var \ArrayObject<string, array<string, string>> $config */
    $config = new \ArrayObject(['dependent.settings' => ['user' => 'admin']]);
    $context = $this->createContext($this->createSiteBackend($enabled, $config, ['base' => 'dependent']));

    if ($is_tagged) {
      $context->moduleBeforeScenario($this->createBeforeScenarioScope(['module:!base', 'module:!dependent']));
    }
    else {
      $context->moduleEnsureDisabledMultiple(new TableNode([['base'], ['dependent']]));
    }

    $this->assertSame(['base' => FALSE, 'dependent' => FALSE], $enabled->getArrayCopy());
    $context->moduleAfterScenario($this->createAfterScenarioScope());

    $this->assertSame(['base' => TRUE, 'dependent' => TRUE], $enabled->getArrayCopy());
    $this->assertSame(['user' => 'admin'], $config['dependent.settings']);
  }

  public static function dataProviderAfterScenarioRestoresNamedDependent(): \Iterator {
    yield 'step' => [FALSE];
    yield 'tags' => [TRUE];
  }

  /**
   * Builds a backend double over the modules and the configuration of a site.
   *
   * @param \ArrayObject<string, bool> $enabled
   *   Whether each module is enabled.
   * @param \ArrayObject<string, array<string, string>> $config
   *   The configuration objects.
   * @param array<string, string> $dependents
   *   The module that depends on another one, keyed by the other one.
   * @param bool $is_failing
   *   Whether every installation fails.
   */
  protected function createSiteBackend(\ArrayObject $enabled, \ArrayObject $config, array $dependents = [], bool $is_failing = FALSE): BackendInterface {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface&\PHPUnit\Framework\MockObject\MockObject $backend */
    $backend = $this->createMockForIntersectionOfInterfaces([BackendInterface::class, ModuleCapabilityInterface::class, ConfigCapabilityInterface::class]);
    $backend->method('moduleIsPresent')->willReturn(TRUE);
    $backend->method('moduleIsEnabled')->willReturnCallback(static fn(string $module): bool => (bool) $enabled[$module]);
    $backend->method('moduleInstall')->willReturnCallback(static function (string $module) use ($enabled, $config, $is_failing): void {
      if (isset($config[$module . '.settings'])) {
        throw new \RuntimeException('The configuration exists.');
      }

      if ($is_failing) {
        throw new \RuntimeException('The code is missing.');
      }

      $enabled[$module] = TRUE;
      $config[$module . '.settings'] = ['user' => 'default'];
    });
    $backend->method('moduleUninstall')->willReturnCallback(static function (string $module) use ($enabled, $config, $dependents): void {
      foreach (array_filter([$module, $dependents[$module] ?? '']) as $name) {
        $enabled[$name] = FALSE;
        unset($config[$name . '.settings']);
      }
    });
    $backend->method('configExists')->willReturnCallback(static fn(string $name): bool => isset($config[$name]));
    $backend->method('configGetData')->willReturnCallback(static fn(string $name): array => $config[$name] ?? []);
    $backend->method('configSetData')->willReturnCallback(static function (string $name, array $data) use ($config): void {
      /** @var array<string, string> $data */
      $config[$name] = $data;
    });
    $backend->method('configDelete')->willReturnCallback(static function (string $name) use ($config): void {
      unset($config[$name]);
    });

    return $backend;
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
