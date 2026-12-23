<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Hook\AfterScenario;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\OriginTrait;

/**
 * Set, remove and assert the browser's local and session storage items.
 *
 * - Set or remove an item, such as a dismissed banner or a chosen theme.
 * - Assert that an item exists or has a value.
 * - Remove every item a step set after the scenario.
 *
 * A browser keeps storage per site, so visit a page of the site before the
 * first storage step, and again after it when the page reads the item as it
 * loads. The steps need a browser driver that runs JavaScript.
 *
 * Skip processing with tag: `@behat-steps-skip:StorageTrait`.
 *
 * @title Browser storage
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait StorageTrait {

  use OriginTrait;

  /**
   * The area that outlives the browser window.
   */
  public const string STORAGE_LOCAL = 'local';

  /**
   * The area that belongs to 1 browser window.
   */
  public const string STORAGE_SESSION = 'session';

  /**
   * Items the steps set, as area and name pairs, keyed by origin.
   *
   * @var array<string, array<int, array{0: string, 1: string}>>
   */
  protected array $storageItems = [];

  /**
   * Remove the items the scenario's steps set.
   */
  #[AfterScenario]
  public function storageAfterScenario(AfterScenarioScope $scope): void {
    $items = $this->storageItems;
    $this->storageItems = [];

    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    $this->originCleanEach($items, fn(array $item) => $this->storageDelete(...$item));
  }

  /**
   * Set a local storage item for the site of the open page.
   *
   * @code
   * Given the local storage item "theme" has the value "dark"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the local storage item :name has the value :value')]
  public function storageSetLocalItem(string $name, string $value): void {
    $this->storageSet(self::STORAGE_LOCAL, $name, $value);
  }

  /**
   * Remove a local storage item from the site of the open page.
   *
   * @code
   * Given the local storage item "theme" does not exist
   * @endcode
   *
   * @actor:system
   */
  #[Given('the local storage item :name does not exist')]
  public function storageDeleteLocalItem(string $name): void {
    $this->storageDelete(self::STORAGE_LOCAL, $name);
  }

  /**
   * Set a session storage item for the site of the open page.
   *
   * @code
   * Given the session storage item "draft" has the value "Hello"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the session storage item :name has the value :value')]
  public function storageSetSessionItem(string $name, string $value): void {
    $this->storageSet(self::STORAGE_SESSION, $name, $value);
  }

  /**
   * Remove a session storage item from the site of the open page.
   *
   * @code
   * Given the session storage item "draft" does not exist
   * @endcode
   *
   * @actor:system
   */
  #[Given('the session storage item :name does not exist')]
  public function storageDeleteSessionItem(string $name): void {
    $this->storageDelete(self::STORAGE_SESSION, $name);
  }

  /**
   * Assert that a local storage item exists.
   *
   * @code
   * Then the local storage item "theme" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the local storage item :name should exist')]
  public function storageAssertLocalItemExists(string $name): void {
    $this->storageAssertExists(self::STORAGE_LOCAL, $name);
  }

  /**
   * Assert that a local storage item does not exist.
   *
   * @code
   * Then the local storage item "theme" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the local storage item :name should not exist')]
  public function storageAssertLocalItemNotExists(string $name): void {
    $this->storageAssertNotExists(self::STORAGE_LOCAL, $name);
  }

  /**
   * Assert that a local storage item has a value.
   *
   * @code
   * Then the local storage item "theme" should have the value "dark"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the local storage item :name should have the value :value')]
  public function storageAssertLocalItemValueEquals(string $name, string $value): void {
    $this->storageAssertValueEquals(self::STORAGE_LOCAL, $name, $value);
  }

  /**
   * Assert that a session storage item exists.
   *
   * @code
   * Then the session storage item "draft" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the session storage item :name should exist')]
  public function storageAssertSessionItemExists(string $name): void {
    $this->storageAssertExists(self::STORAGE_SESSION, $name);
  }

  /**
   * Assert that a session storage item does not exist.
   *
   * @code
   * Then the session storage item "draft" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the session storage item :name should not exist')]
  public function storageAssertSessionItemNotExists(string $name): void {
    $this->storageAssertNotExists(self::STORAGE_SESSION, $name);
  }

  /**
   * Assert that a session storage item has a value.
   *
   * @code
   * Then the session storage item "draft" should have the value "Hello"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the session storage item :name should have the value :value')]
  public function storageAssertSessionItemValueEquals(string $name, string $value): void {
    $this->storageAssertValueEquals(self::STORAGE_SESSION, $name, $value);
  }

  /**
   * Set a storage item for the site of the open page.
   *
   * The item is removed after the scenario.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   * @param string $value
   *   The value.
   */
  public function storageSet(string $area, string $name, string $value): void {
    $this->storageCall($area, 'setItem', $name, $value);

    $this->storageItems[$this->originGet()][] = [$area, $name];
  }

  /**
   * Delete a storage item from the site of the open page.
   *
   * Does nothing when the item does not exist.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   */
  public function storageDelete(string $area, string $name): void {
    $this->storageCall($area, 'removeItem', $name);
  }

  /**
   * Find the value of a storage item.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   *
   * @return string|null
   *   The value, or NULL when the item does not exist.
   */
  public function storageFindValue(string $area, string $name): ?string {
    return $this->storageCall($area, 'getItem', $name);
  }

  /**
   * Assert that a storage item exists.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   */
  public function storageAssertExists(string $area, string $name): void {
    if ($this->storageFindValue($area, $name) === NULL) {
      throw new ExpectationException(sprintf('The %s storage item "%s" does not exist, but it should.', $area, $name), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a storage item does not exist.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   */
  public function storageAssertNotExists(string $area, string $name): void {
    $value = $this->storageFindValue($area, $name);

    if ($value !== NULL) {
      throw new ExpectationException(sprintf('The %s storage item "%s" exists with the value "%s", but it should not.', $area, $name, $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a storage item has a value.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $name
   *   The item name.
   * @param string $value
   *   The expected value.
   */
  public function storageAssertValueEquals(string $area, string $name, string $value): void {
    $actual = $this->storageFindValue($area, $name);

    if ($actual === NULL) {
      throw new ExpectationException(sprintf('The %s storage item "%s" does not exist, but it should have the value "%s".', $area, $name, $value), $this->getSession()->getDriver());
    }

    if ($actual !== $value) {
      throw new ExpectationException(sprintf('The %s storage item "%s" has the value "%s", but it should have the value "%s".', $area, $name, $actual, $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Call a method of a storage area on the open page.
   *
   * @param string $area
   *   The storage area: 'local' or 'session'.
   * @param string $method
   *   The method of the JavaScript 'Storage' object.
   * @param string ...$arguments
   *   The arguments of the method.
   *
   * @return string|null
   *   What the method returned, or NULL for nothing.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \RuntimeException
   *   When the area is unknown or no page of a website is open.
   */
  protected function storageCall(string $area, string $method, string ...$arguments): ?string {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    if (!in_array($area, [self::STORAGE_LOCAL, self::STORAGE_SESSION], TRUE)) {
      throw new \RuntimeException(sprintf('The storage area must be "local" or "session", but "%s" was given.', $area));
    }

    // A blank page has no storage, and its script error names no cause.
    $this->originGet();

    $encoded = implode(', ', array_map(static fn(string $argument): string => json_encode($argument, JSON_THROW_ON_ERROR), $arguments));
    $result = $this->getSession()->evaluateScript(sprintf('return window.%sStorage.%s(%s);', $area, $method, $encoded));

    return is_string($result) ? $result : NULL;
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function storageConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, removes the local and session storage items a scenario set after it ends. If `FALSE`, the browser keeps them.'),
    ];
  }

}
