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
   * The browser follows redirects on its own, so a host between the URL and the
   * final page is not checked.
   *
   * @param string $url
   *   The absolute URL to visit.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the URL, or the page it redirects to, is on a host that is not
   *   allowed.
   */
  protected function visitAllowedHost(string $url): void {
    $this->assertAllowedHost($url);
    $this->getSession()->visit($url);
    $this->assertPageOnAllowedHost();
  }

  /**
   * Asserts that the current page is on an allowed host.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the host is not allowed.
   */
  protected function assertPageOnAllowedHost(): void {
    if ($this->getParameter('allowed_hosts') !== NULL) {
      $this->assertAllowedHost($this->getSession()->getCurrentUrl());
    }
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
    $allowed_hosts = $this->getParameter('allowed_hosts');

    if ($allowed_hosts === NULL) {
      return;
    }

    $hosts = array_map(strtolower(...), (array) $allowed_hosts);
    $hosts[] = strtolower((string) parse_url((string) $this->getMinkParameter('base_url'), PHP_URL_HOST));

    // A browser reads a backslash in a URL as a slash, and 'parse_url()' reads
    // it as part of the host or the credentials. Both readings are checked.
    foreach ([$url, str_replace('\\', '/', $url)] as $reading) {
      $host = strtolower((string) parse_url($reading, PHP_URL_HOST));

      if ($host === '' || !in_array($host, $hosts, TRUE)) {
        throw new ExpectationException(sprintf('The host "%s" is not allowed. Add it to the "allowed_hosts" option to visit it.', $host), $this->getSession()->getDriver());
      }
    }
  }

}
