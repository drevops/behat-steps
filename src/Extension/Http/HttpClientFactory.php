<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\ScopingHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Builds bare and detached browsers on 1 shared transport.
 *
 * The transport carries the connection options the 'browserkit_http' session
 * declares and the credentials in the base URL, scoped to the site's own host.
 * Each browser limits the size and the total time of a response.
 *
 * @see \DrevOps\BehatSteps\Extension\ServiceContainer\Driver\BrowserKitFactory
 */
class HttpClientFactory implements HttpClientFactoryInterface {

  /**
   * The number of redirects a browser follows unless its caller changes it.
   */
  protected const int MAX_REDIRECTS = 20;

  /**
   * Constructs an HttpClientFactory object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $transport
   *   The transport the detached and bare browsers send through. It carries
   *   the credentials in the base URL, as 'createTransport()' adds them,
   *   because a browser leaves them out of the URL of each request.
   * @param string|null $baseUrl
   *   The site's base URL. A detached browser sends its headers and
   *   credentials to this host only.
   * @param float|null $maxDuration
   *   The time limit, in seconds, of a browser whose caller sets no
   *   'max_duration', or NULL for the default. 0 sets no limit.
   */
  public function __construct(
    protected HttpClientInterface $transport,
    protected readonly ?string $baseUrl = NULL,
    protected readonly ?float $maxDuration = NULL,
  ) {}

  /**
   * Creates the transport the detached and bare browsers share.
   *
   * @param array<array-key, mixed> $options
   *   Symfony HttpClient options, as a 'browserkit_http' session declares
   *   them under 'http_client_parameters'.
   * @param string|null $base_url
   *   The site's base URL. The options apply to requests to its host only,
   *   or to every request when it names no host.
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface|null $client
   *   The client to apply the options to. Defaults to a new client.
   */
  public static function createTransport(array $options, ?string $base_url, ?HttpClientInterface $client = NULL): HttpClientInterface {
    $client = static::withSiteCredentials($client ?? HttpClient::create(), $options, $base_url);

    if ($options === []) {
      return $client;
    }

    $pattern = static::sitePattern($base_url);

    if ($pattern === NULL) {
      return $client->withOptions($options);
    }

    return new ScopingHttpClient($client, [$pattern => $options]);
  }

  /**
   * Returns a client that sends the credentials in the base URL to the site.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to extend.
   * @param array<array-key, mixed> $options
   *   Symfony HttpClient options the client is used with. Credentials among
   *   them replace those in the base URL.
   * @param string|null $base_url
   *   The site's base URL.
   */
  public static function withSiteCredentials(HttpClientInterface $client, array $options, ?string $base_url): HttpClientInterface {
    $credentials = SiteUrl::findCredentials((string) $base_url);
    $pattern = static::sitePattern($base_url);

    if ($credentials === NULL || $pattern === NULL || isset($options['auth_basic']) || isset($options['auth_bearer']) || isset($options['auth_ntlm'])) {
      return $client;
    }

    return new ScopingHttpClient($client, [$pattern => ['auth_basic' => array_values($credentials)]]);
  }

  /**
   * {@inheritdoc}
   */
  public function createBare(array $options = []): AbstractBrowser {
    $browser = new SiteHttpBrowser($this->limit($this->withOptions($this->transport, $options), $options), NULL, new ScopedCookieJar(), $this->baseUrl);
    $browser->setMaxRedirects(self::MAX_REDIRECTS);

    return $browser;
  }

  /**
   * {@inheritdoc}
   */
  public function createDetached(HttpIdentity $identity, array $options = []): AbstractBrowser {
    $transport = $this->withOptions($this->transport, $options);
    $pattern = static::sitePattern($this->baseUrl);
    $site_options = $this->identityOptions($identity);

    if ($pattern !== NULL && $site_options !== []) {
      $transport = new ScopingHttpClient($transport, [$pattern => $site_options]);
    }

    $browser = new SiteHttpBrowser($this->limit($transport, $options), NULL, $this->cookieJar($identity), $this->baseUrl);
    $browser->setMaxRedirects(self::MAX_REDIRECTS);

    return $browser;
  }

  /**
   * {@inheritdoc}
   */
  public function withTransport(callable $decorator): static {
    $factory = clone $this;
    $factory->transport = $decorator($this->transport);

    return $factory;
  }

  /**
   * Returns a client that limits the size and the total time of a response.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to extend.
   * @param array<string, mixed> $options
   *   The options of the browser. 'max_duration' and 'max_size' under 'extra'
   *   replace the defaults, and 0 sets no limit.
   */
  protected function limit(HttpClientInterface $client, array $options): HttpClientInterface {
    $max_size = $options['extra'][LimitedHttpClient::MAX_SIZE] ?? LimitedHttpClient::DEFAULT_MAX_SIZE;
    $max_duration = $options['max_duration'] ?? $this->maxDuration ?? LimitedHttpClient::DEFAULT_MAX_DURATION;

    return new LimitedHttpClient($client, (int) $max_size, (float) $max_duration);
  }

  /**
   * Returns the pattern matching requests to the site's own host.
   *
   * Symfony matches the pattern against a normalized URL, which keeps any
   * credentials, lowercases the host and drops a default port.
   *
   * @param string|null $base_url
   *   The site's base URL.
   *
   * @return string|null
   *   The pattern, or NULL when the base URL names no host.
   */
  protected static function sitePattern(?string $base_url): ?string {
    $origin = SiteUrl::findOrigin((string) $base_url);

    if ($origin === NULL) {
      return NULL;
    }

    [$scheme, $authority] = explode('://', $origin, 2);

    return preg_quote($scheme . '://', '{') . '(?:[^/?#@]*@)?' . preg_quote($authority, '{') . '(?=[/?#]|$)';
  }

  /**
   * Returns a client that merges the given options over the transport's.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to extend.
   * @param array<string, mixed> $options
   *   Symfony HttpClient options.
   */
  protected function withOptions(HttpClientInterface $client, array $options): HttpClientInterface {
    if ($options === []) {
      return $client;
    }

    $client = $client->withOptions($options);
    $pattern = static::sitePattern($this->baseUrl);

    // A scoping transport merges the site's options over those added through
    // 'withOptions()'. Scoping the same options to the site on top restores
    // their precedence there.
    return $pattern === NULL ? $client : new ScopingHttpClient($client, [$pattern => static::replaceCredentials($options)]);
  }

  /**
   * Returns options whose credentials replace those of an inner client.
   *
   * Symfony rejects a request with both 'auth_basic' and 'auth_bearer', and a
   * NULL option keeps an inner client from adding its own.
   *
   * @param array<string, mixed> $options
   *   Symfony HttpClient options.
   *
   * @return array<string, mixed>
   *   The options, unchanged when they hold no credentials.
   */
  protected static function replaceCredentials(array $options): array {
    if (!isset($options['auth_basic']) && !isset($options['auth_bearer']) && !isset($options['auth_ntlm'])) {
      return $options;
    }

    return $options + ['auth_basic' => NULL, 'auth_bearer' => NULL];
  }

  /**
   * Returns the options that send an identity's headers and credentials.
   *
   * @param \DrevOps\BehatSteps\Extension\Http\HttpIdentity $identity
   *   The identity to send.
   *
   * @return array<string, mixed>
   *   Symfony HttpClient options, empty when the identity carries neither.
   */
  protected function identityOptions(HttpIdentity $identity): array {
    $options = [];

    if ($identity->headers !== []) {
      $options['headers'] = $identity->headers;
    }

    // An 'Authorization' header among the headers takes precedence, because
    // Symfony applies 'auth_basic' only to a request without one.
    if ($identity->credentials !== NULL) {
      $options['auth_basic'] = [$identity->credentials['username'], $identity->credentials['password']];
    }

    return static::replaceCredentials($options);
  }

  /**
   * Returns a cookie jar holding an identity's cookies in their own scope.
   *
   * @param \DrevOps\BehatSteps\Extension\Http\HttpIdentity $identity
   *   The identity whose cookies to hold.
   */
  protected function cookieJar(HttpIdentity $identity): CookieJar {
    $jar = new ScopedCookieJar();
    $host = $identity->cookieUrl === NULL ? NULL : parse_url($identity->cookieUrl, PHP_URL_HOST);

    // Without a host the cookies would match every request, so none are held.
    if (!is_string($host) || $host === '') {
      return $jar;
    }

    foreach ($identity->cookies as $name => $value) {
      $jar->set(new Cookie($name, $value, NULL, '/', $identity->cookieDomains[$name] ?? $host, in_array((string) $name, $identity->secureCookies, TRUE), TRUE, TRUE));
    }

    return $jar;
  }

}
