<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Driver;

/**
 * Browser driver that can type a value as text into a field of any type.
 */
interface TextInputDriverInterface {

  /**
   * Runs a callback whose fills type every value as text.
   *
   * @param callable(): void $fill
   *   Fills 1 or more fields through the driver.
   */
  public function fillAsText(callable $fill): void;

}
