<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Adapter;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use DrevOps\BehatSteps\Extension\Browser\BrowserAdapterBase;
use DrevOps\BehatSteps\Extension\Browser\Capability\CookieCapabilityInterface;
use DrevOps\BehatSteps\Extension\Browser\Capability\HttpClientCapabilityInterface;
use DrevOps\BehatSteps\Extension\Browser\Capability\RequestHeaderCapabilityInterface;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Cookie;

/**
 * Capabilities of a BrowserKit-based browser driver.
 *
 * The browser driver wraps an HTTP client rather than a browser. It holds
 * cookies, sets request headers and exposes its client, but runs no
 * JavaScript and dispatches no key events.
 */
class BrowserKitAdapter extends BrowserAdapterBase implements CookieCapabilityInterface, HttpClientCapabilityInterface, RequestHeaderCapabilityInterface {

  /**
   * {@inheritdoc}
   */
  public static function supports(DriverInterface $driver): bool {
    return $driver instanceof BrowserKitDriver;
  }

  /**
   * {@inheritdoc}
   */
  public function cookieGetAll(): array {
    /** @var \Behat\Mink\Driver\BrowserKitDriver<object, object> $driver */
    $driver = $this->driver;
    $jar = $driver->getClient()->getCookieJar();

    // 'allValues()' returns 1 value per name, already resolved for the
    // current URL by domain, path and secure flag. 'all()' flattens every
    // domain and path, so of several objects sharing a name, the one with
    // that raw value that applies to this URL is the resolved one.
    $url = $driver->getCurrentUrl();
    $resolved = $jar->allValues($url, TRUE);
    $cookies = [];

    foreach ($jar->all() as $cookie) {
      if (!$cookie instanceof Cookie) {
        // @codeCoverageIgnoreStart
        continue;
        // @codeCoverageIgnoreEnd
      }

      $name = $cookie->getName();

      if (isset($cookies[$name]) || ($resolved[$name] ?? NULL) !== $cookie->getRawValue() || !$this->cookieIsVisible($cookie)) {
        continue;
      }

      $cookies[$name] = [
        'name' => $name,
        'value' => $cookie->getRawValue(),
        'domain' => $cookie->getDomain(),
        'secure' => $cookie->isSecure(),
      ];
    }

    return array_values($cookies);
  }

  /**
   * {@inheritdoc}
   */
  public function cookieSet(string $name, string $value): void {
    // Parsed with a URL, the cookie belongs to the exact host of that URL.
    $cookie = Cookie::fromString(sprintf('%s=%s; Path=/', $name, $value), $this->driver->getCurrentUrl());

    $this->httpClient()->getCookieJar()->set($cookie);
  }

  /**
   * {@inheritdoc}
   */
  public function cookieDelete(string $name): void {
    $jar = $this->httpClient()->getCookieJar();

    foreach ($this->cookieLoadVisible($name) as $cookie) {
      $jar->expire($name, $cookie->getPath(), $cookie->getDomain());
    }
  }

  /**
   * {@inheritdoc}
   *
   * The cookie jar drops the 'Secure' attribute of a cookie received over
   * HTTP. On such a page the attribute comes from the last response, and is
   * NULL when that response did not set the cookie.
   */
  public function cookieFindAttributes(string $name): ?array {
    $cookies = $this->cookieLoadVisible($name);

    if ($cookies === []) {
      return NULL;
    }

    // The jar resolves a name to the cookie with the longest path.
    usort($cookies, static fn(Cookie $a, Cookie $b): int => strlen($b->getPath()) <=> strlen($a->getPath()));
    $cookie = $cookies[0];
    $is_https = parse_url($this->driver->getCurrentUrl(), PHP_URL_SCHEME) === 'https';

    return [
      'Secure' => $is_https ? $cookie->isSecure() : $this->cookieFindSecureInResponse($cookie),
      'HttpOnly' => $cookie->isHttpOnly(),
      'SameSite' => (string) $cookie->getSameSite(),
    ];
  }

  /**
   * Loads the cookies with a name that the open page can see.
   *
   * @param string $name
   *   The cookie name.
   *
   * @return array<int, \Symfony\Component\BrowserKit\Cookie>
   *   The cookies, empty when there is none.
   */
  protected function cookieLoadVisible(string $name): array {
    $cookies = [];

    foreach ($this->httpClient()->getCookieJar()->all() as $cookie) {
      if ($cookie->getName() === $name && $this->cookieIsVisible($cookie)) {
        $cookies[] = $cookie;
      }
    }

    return $cookies;
  }

  /**
   * Whether the open page can see a cookie.
   *
   * @param \Symfony\Component\BrowserKit\Cookie $cookie
   *   The cookie, as the jar holds it.
   */
  protected function cookieIsVisible(object $cookie): bool {
    // A jar holding only this cookie applies the domain, path and secure
    // rules to it alone.
    $jar = $this->cookieCreateJar();
    $jar->set($cookie);

    return $jar->allValues($this->driver->getCurrentUrl()) !== [];
  }

  /**
   * Creates an empty jar with the scope rules of the session's own jar.
   *
   * The native return type is 'object' for the reason the parameter type of
   * 'cookieFindSecureInResponse()' is.
   *
   * @return \Symfony\Component\BrowserKit\CookieJar
   *   The jar.
   */
  protected function cookieCreateJar(): object {
    $jar = clone $this->httpClient()->getCookieJar();
    $jar->clear();

    return $jar;
  }

  /**
   * Finds whether the last response set a cookie as secure.
   *
   * The native parameter type is 'object': a narrower one would load the
   * browser driver's classes with this adapter, which must load without them.
   *
   * @param \Symfony\Component\BrowserKit\Cookie $cookie
   *   The cookie, as the jar holds it.
   *
   * @return bool|null
   *   Whether the cookie is secure, or NULL when the response did not set it.
   */
  protected function cookieFindSecureInResponse(object $cookie): ?bool {
    // The parser drops 'Secure' unless the URL is an HTTPS one.
    $url = (string) preg_replace('#^http:#i', 'https:', $this->driver->getCurrentUrl());
    $identify = static fn(Cookie $cookie): array => [
      $cookie->getName(),
      $cookie->getRawValue(),
      $cookie->getPath(),
      $cookie->getDomain(),
      $cookie->isHttpOnly(),
      $cookie->getSameSite(),
    ];
    $is_secure = NULL;

    foreach ((array) $this->httpClient()->getInternalResponse()->getHeader('Set-Cookie', FALSE) as $header) {
      $jar = $this->cookieCreateJar();
      $jar->updateFromSetCookie([(string) $header], $url);

      foreach ($jar->all() as $candidate) {
        if ($identify($candidate) === $identify($cookie)) {
          $is_secure = $candidate->isSecure();
        }
      }
    }

    return $is_secure;
  }

  /**
   * {@inheritdoc}
   */
  public function httpClient(): AbstractBrowser {
    /** @var \Behat\Mink\Driver\BrowserKitDriver<object, object> $driver */
    $driver = $this->driver;

    return $driver->getClient();
  }

  /**
   * {@inheritdoc}
   */
  public function requestHeaderSet(string $name, string $value): void {
    /** @var \Behat\Mink\Driver\BrowserKitDriver<object, object> $driver */
    $driver = $this->driver;
    $driver->setRequestHeader($name, $value);
  }

}
