<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures;

use DrevOps\BehatSteps\Extension\Browser\AllowedHostsTrait;
use DrevOps\BehatSteps\Extension\Browser\MinkAwareTrait;
use DrevOps\BehatSteps\Extension\Config\ParametersTrait;

/**
 * Object that visits a URL only on the allowed hosts.
 */
class AllowedHostsObject {

  use AllowedHostsTrait;
  use MinkAwareTrait;
  use ParametersTrait;

  /**
   * Runs the protected visit.
   */
  public function callVisitAllowedHost(string $url): void {
    $this->visitAllowedHost($url);
  }

}
