<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\History;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Browser that keeps the credentials of the site's base URL out of its URLs.
 *
 * The client it sends through carries those credentials as an option. Other
 * credentials in a URL stay in it.
 *
 * BrowserKit versions differ in which credentials they keep on a redirect to
 * another origin, so this class does not rely on the parent for it. The
 * 'Authorization' and 'Cookie' headers of a request never follow such a
 * redirect, and a request to the site always gets the options of the client.
 *
 * @see \DrevOps\BehatSteps\Extension\Http\HttpClientFactory::withSiteCredentials()
 */
final class SiteHttpBrowser extends HttpBrowser {

  /**
   * The origin of the site, or NULL when the base URL names no host.
   */
  protected readonly ?string $siteOrigin;

  /**
   * The credentials in the base URL, or NULL when it has none.
   *
   * @var array{username: string, password: string}|null
   */
  protected readonly ?array $siteCredentials;

  /**
   * The origin of the response being followed, or NULL outside a redirect.
   */
  protected ?string $redirectingOrigin = NULL;

  /**
   * Constructs a SiteHttpBrowser object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to send through.
   * @param \Symfony\Component\BrowserKit\History|null $history
   *   The history, or NULL for an empty one.
   * @param \Symfony\Component\BrowserKit\CookieJar|null $cookie_jar
   *   The cookie jar, or NULL for an empty one.
   * @param string|null $base_url
   *   The site's base URL.
   */
  public function __construct(HttpClientInterface $client, ?History $history = NULL, ?CookieJar $cookie_jar = NULL, ?string $base_url = NULL) {
    parent::__construct($client, $history, $cookie_jar);

    $this->siteOrigin = SiteUrl::findOrigin((string) $base_url);
    // The client matches a host with other characters in its encoded form, so
    // it sends the credentials of such a host only from the URL.
    $this->siteCredentials = preg_match('/[^\x21-\x7E]/', (string) $this->siteOrigin) === 1 ? NULL : SiteUrl::findCredentials((string) $base_url);
  }

  /**
   * {@inheritdoc}
   *
   * @param string $method
   *   The HTTP method.
   * @param string $uri
   *   The URL.
   * @param array<array-key, mixed> $parameters
   *   The request parameters.
   * @param array<array-key, mixed> $files
   *   The files.
   * @param array<array-key, mixed> $server
   *   The server parameters, which hold the headers.
   * @param string|null $content
   *   The raw body.
   * @param bool $change_history
   *   Whether to add the request to the history.
   */
  public function request(string $method, string $uri, array $parameters = [], array $files = [], array $server = [], ?string $content = NULL, bool $change_history = TRUE): Crawler {
    $url = $this->getAbsoluteUri($uri);
    $origin = SiteUrl::findOrigin($url);

    $persistent = $this->server;

    // The parent class merges the persistent parameters into those given.
    if ($this->redirectingOrigin !== NULL && $this->redirectingOrigin !== $origin) {
      $server = $this->removeHeaders($server, ['HTTP_AUTHORIZATION', 'HTTP_COOKIE']);
      $this->server = $this->removeHeaders($this->server, ['HTTP_AUTHORIZATION', 'HTTP_COOKIE']);
    }

    $this->redirectingOrigin = NULL;
    $credentials = $this->siteCredentials !== NULL && $origin === $this->siteOrigin ? SiteUrl::findCredentials($url) : NULL;

    if ($credentials !== NULL && $credentials === $this->siteCredentials) {
      $uri = SiteUrl::removeCredentials($uri);
    }
    elseif ($credentials !== NULL && $this->removeHeaders($server + $this->server, ['HTTP_AUTHORIZATION']) === $server + $this->server) {
      // The client prefers its option to the credentials in a URL, and a header
      // to both.
      $server['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode($credentials['username'] . ':' . $credentials['password']);
    }

    try {
      return parent::request($method, $uri, $parameters, $files, $server, $content, $change_history);
    }
    finally {
      $this->server = $persistent;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function followRedirect(): Crawler {
    $this->redirectingOrigin = SiteUrl::findOrigin($this->getInternalRequest()->getUri());

    try {
      return parent::followRedirect();
    }
    finally {
      $this->redirectingOrigin = NULL;
    }
  }

  /**
   * {@inheritdoc}
   *
   * The parent class drops the options that hold credentials when this
   * returns TRUE. The site's own credentials are safe to send to the site,
   * whichever origin redirects there.
   */
  protected function isCrossOriginRedirect(): bool {
    if ($this->siteOrigin !== NULL && SiteUrl::findOrigin($this->getInternalRequest()->getUri()) === $this->siteOrigin) {
      return FALSE;
    }

    return parent::isCrossOriginRedirect();
  }

  /**
   * Returns server parameters without the given headers.
   *
   * @param array<array-key, mixed> $server
   *   The server parameters.
   * @param array<int, string> $names
   *   The parameter names of the headers, such as 'HTTP_COOKIE'.
   *
   * @return array<array-key, mixed>
   *   The other parameters.
   */
  protected function removeHeaders(array $server, array $names): array {
    return array_filter($server, static fn(int|string $key): bool => !in_array(strtoupper(str_replace('-', '_', (string) $key)), $names, TRUE), ARRAY_FILTER_USE_KEY);
  }

}
