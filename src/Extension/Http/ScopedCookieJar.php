<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\Exception\InvalidArgumentException;

/**
 * Cookie jar that scopes a cookie to hosts as a browser does.
 *
 * The domain of a cookie holds its scope. With a leading dot, it covers the
 * domain and its subdomains. Without one, it covers that exact host. An empty
 * domain covers every host, as in the parent class.
 *
 * BrowserKit versions differ in whether they tell the 2 scopes apart and in
 * whether they match different spellings of a host, so this class does not
 * rely on the parent for either.
 */
final class ScopedCookieJar extends CookieJar {

  /**
   * {@inheritdoc}
   *
   * A cookie replaces the one with its name, path and domain in either scope.
   */
  public function set(Cookie $cookie): void {
    $domain = self::normalizeHost($cookie->getDomain());

    if ($domain !== '') {
      $this->expire($cookie->getName(), $cookie->getPath(), str_starts_with($domain, '.') ? substr($domain, 1) : '.' . $domain);
    }

    parent::set($domain === $cookie->getDomain() ? $cookie : $this->withDomain($cookie, $domain));
  }

  /**
   * {@inheritdoc}
   */
  public function get(string $name, string $path = '/', ?string $domain = NULL): ?Cookie {
    if ($domain === NULL || $domain === '') {
      return parent::get($name, $path, $domain);
    }

    $domain = self::normalizeHost($domain);

    return $this->filterByHost(ltrim($domain, '.'))->get($name, $path, $domain);
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, string>
   *   Cookie values keyed by name.
   */
  public function allValues(string $uri, bool $returns_raw_value = FALSE): array {
    // The scheme and the host ignore letter case, unlike the path.
    $uri = (string) preg_replace_callback('~^[^/?#]+//[^/?#]*~', static fn(array $matches): string => self::normalizeHost($matches[0]), $uri);

    return $this->filterByHost((string) parse_url($uri, PHP_URL_HOST))->allValues($uri, $returns_raw_value);
  }

  /**
   * {@inheritdoc}
   *
   * A cookie whose 'Domain' attribute does not cover the host of the response
   * is ignored.
   *
   * @param array<int, string> $set_cookies
   *   The 'Set-Cookie' headers.
   * @param string|null $uri
   *   The URL of the response.
   */
  public function updateFromSetCookie(array $set_cookies, ?string $uri = NULL): void {
    $host = $uri === NULL ? NULL : parse_url($uri, PHP_URL_HOST);

    if (!is_string($host) || $host === '') {
      parent::updateFromSetCookie($set_cookies, $uri);

      return;
    }

    foreach ($this->splitHeaders($set_cookies) as $header) {
      try {
        $cookie = Cookie::fromString($header, $uri);
        // Parsed without a URL, a cookie has a domain only from its attribute.
        $domain = $this->resolveDomain(Cookie::fromString($header)->getDomain(), $host);
      }
      catch (InvalidArgumentException) {
        // The parent class ignores a malformed header too.
        continue;
      }

      if ($domain !== NULL) {
        $this->set($this->withDomain($cookie, $domain));
      }
    }
  }

  /**
   * Normalizes the letter case and the IPv6 address of a host.
   *
   * @param string $host
   *   The host, or a part of a URL that holds it.
   *
   * @return string
   *   The text in lowercase, with a bracketed IPv6 address in its short form.
   */
  public static function normalizeHost(string $host): string {
    return (string) preg_replace_callback('/\[([^\[\]]+)\]/', static function (array $matches): string {
      $is_ipv6 = filter_var($matches[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== FALSE;

      return $is_ipv6 ? '[' . inet_ntop((string) inet_pton($matches[1])) . ']' : $matches[0];
    }, strtolower($host));
  }

  /**
   * Returns a copy of a cookie with another domain.
   */
  protected function withDomain(Cookie $cookie, string $domain): Cookie {
    return new Cookie($cookie->getName(), $cookie->getRawValue(), $cookie->getExpiresTime(), $cookie->getPath(), $domain, $cookie->isSecure(), $cookie->isHttpOnly(), TRUE, $cookie->getSameSite());
  }

  /**
   * Returns a jar without the cookies scoped to another exact host.
   *
   * The parent class applies the subdomain, path and secure rules to the rest.
   *
   * @param string $host
   *   The host a request goes to, normalized.
   */
  protected function filterByHost(string $host): CookieJar {
    $jar = new CookieJar();

    foreach ($this->all() as $cookie) {
      $domain = $cookie->getDomain();

      if ($domain === '' || str_starts_with($domain, '.') || $domain === $host) {
        $jar->set($cookie);
      }
    }

    return $jar;
  }

  /**
   * Resolves the domain a received cookie is stored under.
   *
   * @param string $attribute
   *   The value of the 'Domain' attribute, or an empty string without one.
   * @param string $host
   *   The host that sent the cookie.
   *
   * @return string|null
   *   The host itself for a cookie of that exact host, the domain with a
   *   leading dot for one that covers subdomains, or NULL when the host cannot
   *   set a cookie for the domain.
   */
  protected function resolveDomain(string $attribute, string $host): ?string {
    $host = self::normalizeHost($host);
    $domain = self::normalizeHost(ltrim($attribute, '.'));
    $is_ip = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== FALSE;
    // A top-level domain or an IP address has no subdomains to cover.
    $has_subdomains = !$is_ip && str_contains(rtrim($domain, '.'), '.');

    if ($domain === '' || ($domain === $host && !$has_subdomains)) {
      return $host;
    }

    return $has_subdomains && str_ends_with('.' . $host, '.' . $domain) ? '.' . $domain : NULL;
  }

  /**
   * Splits headers that hold several cookies separated by commas.
   *
   * @param array<int, string> $headers
   *   The 'Set-Cookie' headers.
   *
   * @return array<int, string>
   *   1 header per cookie.
   */
  protected function splitHeaders(array $headers): array {
    $cookies = [];

    foreach ($headers as $header) {
      // A comma inside an attribute, such as a date, has no 'name=' after it.
      array_push($cookies, ...(array) preg_split('/,(?=\s*[0-9A-Za-z!#$%&\'*+\-.^_`|~]+=)/', $header));
    }

    return array_map(static fn(mixed $cookie): string => ltrim((string) $cookie), $cookies);
  }

}
