<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

/**
 * The hosts a browser session sends its credentials and step headers to.
 *
 * The site matches by the scheme, host and port of its base URL. A listed host
 * matches with any scheme and port.
 */
final readonly class CredentialScope {

  /**
   * The listed hosts, normalized.
   *
   * @var array<int, string>
   */
  protected array $hosts;

  /**
   * Constructs a CredentialScope object.
   *
   * @param string|null $baseUrl
   *   The site's base URL, or NULL to cover the listed hosts only.
   * @param array<int, string> $hosts
   *   The other hosts to cover, without a scheme or a port.
   */
  public function __construct(
    protected ?string $baseUrl,
    array $hosts = [],
  ) {
    $this->hosts = array_map(ScopedCookieJar::normalizeHost(...), array_values($hosts));
  }

  /**
   * Whether a request to a URL may carry the credentials and step headers.
   *
   * @param string $url
   *   The absolute URL of the request.
   */
  public function covers(string $url): bool {
    // A browser reads a backslash in a URL as a slash, and 'parse_url()' reads
    // it as part of the host or the credentials. Both readings are checked.
    foreach ([$url, str_replace('\\', '/', $url)] as $reading) {
      $origin = self::parseOrigin($reading);

      if ($origin === NULL || ($origin !== $this->parseBaseOrigin() && !in_array($origin['host'], $this->hosts, TRUE))) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Returns the hosts covered, the site's own included.
   *
   * @return array<int, string>
   *   The hosts, without a scheme or a port.
   */
  public function getHosts(): array {
    $origin = $this->parseBaseOrigin();

    return array_values(array_unique($origin === NULL ? $this->hosts : [$origin['host'], ...$this->hosts]));
  }

  /**
   * Parses the origin of the site.
   *
   * @return array{scheme: string, host: string, port: int}|null
   *   The normalized origin, or NULL without a base URL. A base URL without a
   *   scheme is read as an HTTP one.
   */
  protected function parseBaseOrigin(): ?array {
    $base_url = (string) $this->baseUrl;

    return self::parseOrigin(str_starts_with($base_url, '//') ? 'http:' . $base_url : $base_url);
  }

  /**
   * Parses the origin of a URL.
   *
   * @param string $url
   *   The URL.
   *
   * @return array{scheme: string, host: string, port: int}|null
   *   The normalized origin, or NULL when the URL is not an HTTP one or names
   *   no host.
   */
  protected static function parseOrigin(string $url): ?array {
    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = ScopedCookieJar::normalizeHost($parts['host'] ?? '');

    if ($host === '' || !in_array($scheme, ['http', 'https'], TRUE)) {
      return NULL;
    }

    return ['scheme' => $scheme, 'host' => $host, 'port' => $parts['port'] ?? ($scheme === 'https' ? 443 : 80)];
  }

}
