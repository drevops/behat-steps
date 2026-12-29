<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures;

use Behat\Mink\Driver\CoreDriver;

/**
 * Browser driver that sends request headers in a way the package cannot limit.
 */
class HeaderSendingDriver extends CoreDriver {

  /**
   * {@inheritdoc}
   */
  public function setRequestHeader(string $name, string $value): void {}

}
