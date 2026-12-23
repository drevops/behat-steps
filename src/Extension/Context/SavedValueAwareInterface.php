<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Context;

use Behat\Behat\Context\Context;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Contract for a context that saves values for later steps to use.
 *
 * A trait cannot implement an interface, so a context composing
 * 'SavedValueTrait' declares this one to receive the shared registry.
 *
 * @see \DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait
 */
interface SavedValueAwareInterface extends Context {

  /**
   * Sets the saved value registry.
   *
   * @internal
   *   Injection point called by the context initializer.
   */
  public function savedValueSetRegistry(SavedValueRegistryInterface $registry): void;

  /**
   * Returns the saved value registry.
   */
  public function savedValueGetRegistry(): SavedValueRegistryInterface;

}
