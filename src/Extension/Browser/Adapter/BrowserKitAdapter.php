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
use Symfony\Component\BrowserKit\CookieJar;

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
    // that raw value belongs to this URL.
    $resolved = $jar->allValues($driver->getCurrentUrl(), TRUE);
    $cookies = [];

    foreach ($jar->all() as $cookie) {
      if (!$cookie instanceof Cookie) {
        // @codeCoverageIgnoreStart
        continue;
        // @codeCoverageIgnoreEnd
      }

      $name = $cookie->getName();

      if (isset($cookies[$name]) || ($resolved[$name] ?? NULL) !== $cookie->getRawValue()) {
        continue;
      }

      $cookies[$name] = [
        'name' => $name,
        'value' => $cookie->getRawValue(),
      ];
    }

    return array_values($cookies);
  }

  /**
   * {@inheritdoc}
   */
  public function cookieSet(string $name, string $value): void {
    $host = (string) parse_url($this->driver->getCurrentUrl(), PHP_URL_HOST);

    // Without a domain, the jar would send the cookie to every host.
    $this->httpClient()->getCookieJar()->set(new Cookie($name, $value, NULL, '/', $host, FALSE, FALSE, TRUE));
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
      'Secure' => $is_https ? $cookie->isSecure() : $this->cookieFindSecureInResponse($name),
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
    $url = $this->driver->getCurrentUrl();
    $cookies = [];

    foreach ($this->httpClient()->getCookieJar()->all() as $cookie) {
      if ($cookie->getName() !== $name) {
        continue;
      }

      // A jar holding only this cookie applies the domain, path and secure
      // rules to it alone.
      $jar = new CookieJar();
      $jar->set($cookie);

      if ($jar->allValues($url) !== []) {
        $cookies[] = $cookie;
      }
    }

    return $cookies;
  }

  /**
   * Finds whether the last response set a cookie as secure.
   *
   * @param string $name
   *   The cookie name.
   *
   * @return bool|null
   *   Whether the cookie is secure, or NULL when the response did not set it.
   */
  protected function cookieFindSecureInResponse(string $name): ?bool {
    $is_secure = NULL;

    foreach ((array) $this->httpClient()->getInternalResponse()->getHeader('Set-Cookie', FALSE) as $header) {
      $parts = array_map(trim(...), explode(';', (string) $header));
      $pair = (string) array_shift($parts);

      if (str_starts_with($pair, $name . '=')) {
        $is_secure = in_array('secure', array_map(strtolower(...), $parts), TRUE);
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
