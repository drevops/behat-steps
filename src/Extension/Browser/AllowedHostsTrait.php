<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser;

use Behat\Mink\Exception\ExpectationException;

/**
 * Visits a URL only on the hosts the 'allowed_hosts' option names.
 *
 * The host of the Mink 'base_url' is always allowed. The check is off while
 * the option is NULL.
 *
 * The class composing this trait provides 'getSession()',
 * 'getMinkParameter()' and 'getParameter()'.
 *
 * @see \DrevOps\BehatSteps\Extension\Browser\MinkAwareTrait
 * @see \DrevOps\BehatSteps\Extension\Config\ParametersTrait
 */
trait AllowedHostsTrait {

  /**
   * Visits a URL, asserting its host and the host of the page it leads to.
   *
   * @param string $url
   *   The absolute URL to visit.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the URL, or the page it redirects to, is on a host that is not
   *   allowed.
   */
  protected function visitAllowedHost(string $url): void {
    $session = $this->getSession();

    if ($this->getParameter('allowed_hosts') === NULL) {
      $session->visit($url);

      return;
    }

    $this->assertAllowedHost($url);
    $session->visit($url);
    $this->assertAllowedHost($session->getCurrentUrl());
  }

  /**
   * Asserts that a URL is on an allowed host, whatever its port.
   *
   * @param string $url
   *   The absolute URL to check.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the host is not allowed.
   */
  protected function assertAllowedHost(string $url): void {
    // A browser reads a backslash in a URL as a slash, and 'parse_url()' reads
    // it as part of the host or the credentials.
    $host = strtolower((string) parse_url(str_replace('\\', '/', $url), PHP_URL_HOST));

    $hosts = array_map(strtolower(...), (array) $this->getParameter('allowed_hosts'));
    $hosts[] = strtolower((string) parse_url((string) $this->getMinkParameter('base_url'), PHP_URL_HOST));

    if ($host === '' || !in_array($host, $hosts, TRUE)) {
      throw new ExpectationException(sprintf('The host "%s" is not allowed. Add it to the "allowed_hosts" option to visit it.', $host), $this->getSession()->getDriver());
    }
  }

}
