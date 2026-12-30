<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Drupal;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Exception\AssertionException;

/**
 * Enable and disable Drupal modules with automatic state restoration.
 *
 * Supports automatic module management via scenario and feature tags. A
 * scenario tag overrides a feature tag naming the same module.
 *
 * Drupal deletes a module's configuration when it uninstalls the module. A
 * module disabled for a scenario gets its `<module>.settings` object back. Its
 * other configuration, its content and the modules that depend on it do not
 * come back, so keep a module that protects the site enabled when it has any.
 *
 * Skip processing with tag: `@behat-steps-skip:ModuleTrait`.
 *
 * Special tags:
 * - `@module:module_name` - enable module for scenario
 * - `@module:!module_name` - disable module for scenario
 *
 * @title Modules
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait ModuleTrait {

  /**
   * The tag that enables the module it names, or disables it after a '!'.
   */
  protected const string MODULE_TAG = 'module';

  /**
   * Stores original module states for restoration.
   *
   * @var array<string, bool>
   */
  protected array $moduleOriginalStates = [];

  /**
   * The stored settings of the modules a scenario disabled.
   *
   * NULL stands for a module without a settings object.
   *
   * @var array<string, array<int|string, mixed>|null>
   */
  protected array $moduleOriginalSettings = [];

  /**
   * Enable/disable modules before scenario based on tags.
   */
  #[BeforeScenario]
  public function moduleBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    $states = Tag::valueStates($scope, self::MODULE_TAG);
    $this->moduleStoreOriginals(array_map(strval(...), array_keys($states)));

    foreach ($states as $module_name => $should_enable) {
      $this->moduleSetEnabled($module_name, $should_enable);
    }
  }

  /**
   * Restore module states after scenario, continuing past one that fails.
   *
   * @throws \Exception
   *   The failure of the module that failed, or a \RuntimeException naming each
   *   failure when there are several.
   */
  #[AfterScenario]
  public function moduleAfterScenario(AfterScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    $failures = [];

    foreach ($this->moduleOriginalStates as $module_name => $original_state) {
      try {
        $this->moduleRestoreState($module_name, $original_state);
      }
      catch (\Exception $exception) {
        $failures[] = $exception;
      }
    }

    $this->moduleOriginalStates = [];
    $this->moduleOriginalSettings = [];

    if (count($failures) > 1) {
      throw new \RuntimeException(implode(PHP_EOL, array_map(static fn(\Exception $failure): string => $failure->getMessage(), $failures)), 0, $failures[0]);
    }

    if ($failures !== []) {
      throw $failures[0];
    }
  }

  /**
   * Enable a module.
   *
   * @code
   * Given the module "ctools" is enabled
   * @endcode
   *
   * @actor:system
   */
  #[Given('the module :module is enabled')]
  public function moduleEnsureEnabled(string $module): void {
    $this->moduleSetEnabled($module, TRUE);
  }

  /**
   * Disable a module.
   *
   * @code
   * Given the module "shield" is disabled
   * @endcode
   *
   * @actor:system
   */
  #[Given('the module :module is disabled')]
  public function moduleEnsureDisabled(string $module): void {
    $this->moduleSetEnabled($module, FALSE);
  }

  /**
   * Enable multiple modules.
   *
   * @code
   * Given the following modules are enabled:
   *   | ctools |
   *   | views  |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following modules are enabled:')]
  public function moduleEnsureEnabledMultiple(TableNode $modules_table): void {
    foreach ($modules_table->getColumn(0) as $module) {
      $this->moduleSetEnabled($module, TRUE);
    }
  }

  /**
   * Disable multiple modules.
   *
   * @code
   * Given the following modules are disabled:
   *   | shield           |
   *   | stage_file_proxy |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following modules are disabled:')]
  public function moduleEnsureDisabledMultiple(TableNode $modules_table): void {
    $this->moduleStoreOriginals($modules_table->getColumn(0));

    foreach ($modules_table->getColumn(0) as $module) {
      $this->moduleSetEnabled($module, FALSE);
    }
  }

  /**
   * Assert that a module is enabled.
   *
   * @code
   * Then the module "ctools" should be enabled
   * @endcode
   *
   * @actor:system
   */
  #[Then('the module :module should be enabled')]
  public function moduleAssertEnabled(string $module): void {
    if (!$this->moduleIsEnabled($module)) {
      throw new AssertionException(sprintf('The module "%s" is not enabled, but it should be.', $module));
    }
  }

  /**
   * Assert that a module is disabled.
   *
   * @code
   * Then the module "shield" should be disabled
   * @endcode
   *
   * @actor:system
   */
  #[Then('the module :module should be disabled')]
  public function moduleAssertDisabled(string $module): void {
    if ($this->moduleIsEnabled($module)) {
      throw new AssertionException(sprintf('The module "%s" is enabled, but it should not be.', $module));
    }
  }

  /**
   * Assert that multiple modules are enabled.
   *
   * @code
   * Then the following modules should be enabled:
   *   | ctools |
   *   | views  |
   * @endcode
   *
   * @actor:system
   */
  #[Then('the following modules should be enabled:')]
  public function moduleAssertEnabledMultiple(TableNode $modules_table): void {
    foreach ($modules_table->getColumn(0) as $module) {
      if (!$this->moduleIsEnabled($module)) {
        throw new AssertionException(sprintf('The module "%s" is not enabled, but it should be.', $module));
      }
    }
  }

  /**
   * Assert that multiple modules are disabled.
   *
   * @code
   * Then the following modules should be disabled:
   *   | shield           |
   *   | stage_file_proxy |
   * @endcode
   *
   * @actor:system
   */
  #[Then('the following modules should be disabled:')]
  public function moduleAssertDisabledMultiple(TableNode $modules_table): void {
    foreach ($modules_table->getColumn(0) as $module) {
      if ($this->moduleIsEnabled($module)) {
        throw new AssertionException(sprintf('The module "%s" is enabled, but it should not be.', $module));
      }
    }
  }

  /**
   * Check if a module is enabled.
   *
   * @param string $module
   *   The module machine name.
   *
   * @return bool
   *   TRUE if the module is enabled, FALSE otherwise.
   */
  public function moduleIsEnabled(string $module): bool {
    return $this->backendFor(ModuleCapabilityInterface::class)->moduleIsEnabled($module);
  }

  /**
   * Enable a module.
   *
   * @param string $module
   *   The module machine name.
   */
  public function moduleEnable(string $module): void {
    // @codeCoverageIgnoreStart
    if ($this->moduleIsEnabled($module)) {
      return;
    }

    // @codeCoverageIgnoreEnd
    if (!$this->moduleIsPresent($module)) {
      throw new \RuntimeException(sprintf('Cannot enable module "%s": module is not installed.', $module));
    }

    // @codeCoverageIgnoreStart
    try {
      $this->backendFor(ModuleCapabilityInterface::class)->moduleInstall($module);
    }
    catch (\Exception $exception) {
      throw new \RuntimeException(sprintf('Failed to enable module "%s": %s.', $module, $exception->getMessage()), $exception->getCode(), $exception);
    }
    // @codeCoverageIgnoreEnd
  }

  /**
   * Disable a module.
   *
   * @param string $module
   *   The module machine name.
   */
  public function moduleDisable(string $module): void {
    // @codeCoverageIgnoreStart
    if (!$this->moduleIsEnabled($module)) {
      return;
    }

    // @codeCoverageIgnoreEnd
    // @codeCoverageIgnoreStart
    try {
      $this->backendFor(ModuleCapabilityInterface::class)->moduleUninstall($module);
    }
    catch (\Exception $exception) {
      throw new \RuntimeException(sprintf('Failed to disable module "%s": %s.', $module, $exception->getMessage()), $exception->getCode(), $exception);
    }
    // @codeCoverageIgnoreEnd
  }

  /**
   * Check if a module's code is present.
   *
   * @param string $module
   *   The module machine name.
   *
   * @return bool
   *   TRUE if the module's code is present, FALSE otherwise.
   */
  public function moduleIsPresent(string $module): bool {
    return $this->backendFor(ModuleCapabilityInterface::class)->moduleIsPresent($module);
  }

  /**
   * Enable or disable a module, restored after the scenario.
   *
   * @param string $module
   *   The module machine name.
   * @param bool $is_enabled
   *   TRUE to enable the module, FALSE to disable it.
   */
  public function moduleSetEnabled(string $module, bool $is_enabled): void {
    $this->moduleStoreOriginalState($module);

    if ($this->moduleIsEnabled($module) === $is_enabled) {
      return;
    }

    if ($is_enabled) {
      $this->moduleEnable($module);
    }
    else {
      $this->moduleStoreOriginalSettings($module);
      $this->moduleDisable($module);
    }
  }

  /**
   * Store the state and the settings of modules before the first one changes.
   *
   * Disabling a module also disables the modules that depend on it.
   *
   * @param array<int, string> $modules
   *   The module names.
   */
  protected function moduleStoreOriginals(array $modules): void {
    foreach ($modules as $module) {
      $this->moduleStoreOriginalState($module);

      if ($this->moduleIsEnabled($module)) {
        $this->moduleStoreOriginalSettings($module);
      }
    }
  }

  /**
   * Store original module state if not already stored.
   *
   * @param string $module
   *   The module name.
   */
  protected function moduleStoreOriginalState(string $module): void {
    if (!array_key_exists($module, $this->moduleOriginalStates)) {
      $this->moduleOriginalStates[$module] = $this->moduleIsEnabled($module);
    }
  }

  /**
   * Store the settings of a module if not already stored.
   *
   * @param string $module
   *   The module name.
   */
  protected function moduleStoreOriginalSettings(string $module): void {
    if (array_key_exists($module, $this->moduleOriginalSettings)) {
      return;
    }

    $name = $module . '.settings';

    try {
      $backend = $this->backendFor(ConfigCapabilityInterface::class);
      $this->moduleOriginalSettings[$module] = $backend->configExists($name) ? $backend->configGetData($name) : NULL;
    }
    catch (UnsupportedBackendActionException) {
      // Without the capability, the module comes back with its defaults.
    }
  }

  /**
   * Restore the state a module had before the scenario.
   *
   * @param string $module_name
   *   The module.
   * @param bool $original_state
   *   Whether the module was enabled.
   */
  protected function moduleRestoreState(string $module_name, bool $original_state): void {
    $current_state = $this->moduleIsEnabled($module_name);

    if (!$original_state) {
      if ($current_state) {
        $this->moduleDisable($module_name);
      }

      return;
    }

    if (!$current_state) {
      $is_taken = $this->moduleTakeWrittenSettings($module_name);

      try {
        $this->moduleEnable($module_name);
      }
      catch (\Exception $exception) {
        if ($is_taken) {
          $this->moduleRestoreSettings($module_name);
        }

        throw $exception;
      }
    }

    // A scenario that enables the module again installs its defaults.
    $this->moduleRestoreSettings($module_name);
  }

  /**
   * Take over the settings that another teardown wrote for a disabled module.
   *
   * Drupal deletes the settings with the module, and refuses to install a
   * module whose settings exist. Settings found here are the original ones that
   * a configuration teardown has restored.
   *
   * @param string $module
   *   The module name.
   *
   * @return bool
   *   Whether the site had settings of the module, which are now deleted.
   */
  protected function moduleTakeWrittenSettings(string $module): bool {
    try {
      $backend = $this->backendFor(ConfigCapabilityInterface::class);
    }
    catch (UnsupportedBackendActionException) {
      return FALSE;
    }

    $name = $module . '.settings';

    if (!$backend->configExists($name)) {
      return FALSE;
    }

    $this->moduleOriginalSettings[$module] = $backend->configGetData($name);
    $backend->configDelete($name);

    return TRUE;
  }

  /**
   * Write the stored settings of a module back.
   *
   * @param string $module
   *   The module name.
   */
  protected function moduleRestoreSettings(string $module): void {
    $settings = $this->moduleOriginalSettings[$module] ?? NULL;

    if ($settings !== NULL) {
      $this->backendFor(ConfigCapabilityInterface::class)->configSetData($module . '.settings', $settings);
    }
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function moduleConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: "If `TRUE`, applies a scenario's `@module:` tags before it starts, and restores every module the tags and the module steps changed after it finishes. If `FALSE`, the tags do nothing and the steps' changes stay."),
    ];
  }

}
