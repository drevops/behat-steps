<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\AbstractBrowser;

/**
 * Builds the browsers a trait sends its own requests through.
 *
 * Each browser is a fresh instance on the shared transport, so a request sent
 * through it leaves the page the Mink session holds untouched.
 *
 * @see \DrevOps\BehatSteps\WebRawContext::httpDetachedClient()
 * @see \DrevOps\BehatSteps\WebRawContext::httpBareClient()
 */
interface HttpClientFactoryInterface {

  /**
   * Creates a browser carrying the site's connection options and nothing else.
   *
   * @param array<string, mixed> $options
   *   Symfony HttpClient options for this browser, merged over the site's.
   *
   * @return \Symfony\Component\BrowserKit\AbstractBrowser<covariant object, covariant object>
   *   A fresh browser with an empty cookie jar.
   */
  public function createBare(array $options = []): AbstractBrowser;

  /**
   * Creates a browser carrying the site's connection options and an identity.
   *
   * Each of the identity's cookies goes to the exact host it was read for, or
   * to every host its own domain covers. The headers and credentials go to the
   * site's own host only.
   *
   * @param \DrevOps\BehatSteps\Extension\Http\HttpIdentity $identity
   *   The scenario state to send.
   * @param array<string, mixed> $options
   *   Symfony HttpClient options for this browser, merged over the site's.
   *
   * @return \Symfony\Component\BrowserKit\AbstractBrowser<covariant object, covariant object>
   *   A fresh browser holding the identity.
   */
  public function createDetached(HttpIdentity $identity, array $options = []): AbstractBrowser;

  /**
   * Returns a copy whose browsers send through a decorated transport.
   *
   * The decorator receives the shared transport, so the copy keeps the site's
   * connection options. Retries, tracing or a mock added this way apply to
   * every detached and bare browser.
   *
   * @param callable(\Symfony\Contracts\HttpClient\HttpClientInterface): \Symfony\Contracts\HttpClient\HttpClientInterface $decorator
   *   Receives the transport and returns the one to send through.
   */
  public function withTransport(callable $decorator): static;

}
