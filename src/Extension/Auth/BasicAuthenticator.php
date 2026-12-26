<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Auth;

use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use DrevOps\BehatSteps\Extension\Browser\MinkAwareTrait;
use DrevOps\BehatSteps\Extension\Http\SiteUrl;

/**
 * Applies webserver-level HTTP Basic authentication to the Mink session.
 *
 * This is not user authentication: it carries no user and reads no site
 * configuration. It needs only the Mink session and the configured base URL,
 * so a suite for a basic-auth site uses it without any backend.
 */
final class BasicAuthenticator implements BasicAuthenticatorInterface {

  use MinkAwareTrait;

  /**
   * Constructs a BasicAuthenticator object.
   *
   * @param \Behat\Mink\Mink $mink
   *   The Mink instance.
   * @param array<string, mixed> $mink_parameters
   *   Mink configuration parameters.
   */
  public function __construct(Mink $mink, array $mink_parameters) {
    $this->setMink($mink);
    $this->setMinkParameters($mink_parameters);
  }

  /**
   * {@inheritdoc}
   */
  public function applyBasicAuth(): void {
    $credentials = $this->findCredentials();

    if ($credentials === NULL) {
      return;
    }

    try {
      $this->getSession()->setBasicAuth($credentials['username'], $credentials['password']);
    }
    catch (UnsupportedDriverActionException) {
      // The active browser driver cannot set basic auth headers (a JavaScript
      // one, for example); those receive credentials via the 'base_url'
      // userinfo.
    }
  }

  /**
   * {@inheritdoc}
   *
   * Credentials are derived from the 'base_url' userinfo
   * ('http://user:pass@host').
   */
  public function findCredentials(): ?array {
    return SiteUrl::findCredentials((string) $this->getMinkParameter('base_url'));
  }

}
