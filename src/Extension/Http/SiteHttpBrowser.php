<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\History;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\BrowserKit\Request;
use Symfony\Component\BrowserKit\Response;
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
 * redirect, and one that leads to the site gets the site's own credentials only.
 *
 * A request to another origin than the last page's gets the scheme and host of
 * that page as its 'Referer', as a browser sends it.
 *
 * @see \DrevOps\BehatSteps\Extension\Http\HttpClientFactory::withSiteCredentials()
 */
class SiteHttpBrowser extends HttpBrowser {

  /**
   * Server parameter of a request that takes no identity of the session.
   */
  public const string OMIT_IDENTITY = 'BEHAT_STEPS_OMIT_IDENTITY';

  /**
   * The memory that parsing a UTF-8 page takes, in copies of its body.
   */
  protected const int PARSE_COPIES = 5;

  /**
   * The memory that parsing a page in another encoding takes.
   *
   * The crawler writes each byte outside ASCII as up to 8 characters, and
   * holds the result twice.
   */
  protected const int PARSE_COPIES_ENCODED = 16;

  /**
   * The client that adds the options of a declared session, or NULL for none.
   */
  protected readonly ?SessionHttpClient $sessionClient;

  /**
   * The client that limits the responses, or NULL for none.
   */
  protected readonly ?LimitedHttpClient $limitedClient;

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
   * The origin of the last request that was not a redirect.
   */
  protected ?string $callerOrigin = NULL;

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

    $this->sessionClient = $client instanceof SessionHttpClient ? $client : NULL;
    $this->limitedClient = $client instanceof LimitedHttpClient ? $client : NULL;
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
    $original_server = $this->server;
    $is_cross_origin = $this->redirectingOrigin !== NULL && $this->redirectingOrigin !== $origin;

    if ($this->redirectingOrigin === NULL) {
      $this->limitedClient?->restart();
      $this->callerOrigin = $origin;
    }

    if ($is_cross_origin) {
      $server = $this->removeHeaders($server, ['HTTP_AUTHORIZATION', 'HTTP_COOKIE']);
    }

    // The parent class merges the persistent parameters into those given, on
    // every redirect of a chain.
    if ($is_cross_origin || $origin !== $this->callerOrigin) {
      $this->server = $this->removeHeaders($this->server, ['HTTP_AUTHORIZATION', 'HTTP_COOKIE']);
    }

    $this->redirectingOrigin = NULL;

    // The parent class sends the whole URL of the last page, and repeats the
    // header on a redirect. A header that the caller sets stays as it is.
    if (!isset($this->server['HTTP_REFERER']) && ($is_cross_origin || !isset($server['HTTP_REFERER']))) {
      $referer = $server['HTTP_REFERER'] ?? ($this->getHistory()->isEmpty() ? '' : $this->getHistory()->current()->getUri());
      $referer_origin = SiteUrl::findOrigin((string) $referer);

      if ($referer_origin !== NULL && $referer_origin !== $origin) {
        $server['HTTP_REFERER'] = $referer_origin . '/';
      }
    }

    if ($this->siteCredentials !== NULL && $origin === $this->siteOrigin) {
      $credentials = SiteUrl::findCredentials($url) ?? $this->siteCredentials;
      $is_site = $credentials === $this->siteCredentials;
      $has_header = $this->removeHeaders($server + $this->server, ['HTTP_AUTHORIZATION']) !== $server + $this->server;

      if ($is_site) {
        $uri = SiteUrl::removeCredentials($uri);
      }

      // The client prefers its options to the credentials in a URL, and drops
      // its options on a redirect from another origin. A header replaces both.
      if (!$has_header && ($is_cross_origin || !$is_site)) {
        $server['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode($credentials['username'] . ':' . $credentials['password']);
      }
    }

    try {
      return parent::request($method, $uri, $parameters, $files, $server, $content, $change_history);
    }
    finally {
      $this->server = $original_server;
    }
  }

  /**
   * {@inheritdoc}
   *
   * A limited response whose parsing does not fit in the memory gets an empty
   * crawler. Its body stays complete.
   */
  protected function createCrawlerFromContent(string $uri, string $content, string $type): ?Crawler {
    $memory_limit = ini_parse_quantity(ini_get('memory_limit'));
    $is_utf8 = preg_match('//u', $content) === 1 && preg_match('/<meta[^>]+charset *= *["\']?(?!utf-?8)/i', $content) === 0;
    $copies = $is_utf8 ? self::PARSE_COPIES : self::PARSE_COPIES_ENCODED;

    if ($this->limitedClient instanceof LimitedHttpClient && $memory_limit > 0 && memory_get_usage(TRUE) + $copies * strlen($content) > $memory_limit) {
      return new Crawler(NULL, $uri);
    }

    return parent::createCrawlerFromContent($uri, $content, $type);
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request to send.
   */
  protected function doRequest(object $request): Response {
    $this->sessionClient?->omitIdentity((bool) ($request->getServer()[self::OMIT_IDENTITY] ?? FALSE));

    return parent::doRequest($request);
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request to send.
   *
   * @return array<array-key, mixed>
   *   The headers, keyed by lowercase name.
   */
  protected function getHeaders(Request $request): array {
    $headers = parent::getHeaders($request);

    // Some BrowserKit versions drop these 2 on a redirect to another origin.
    // A request holds them there only when that origin may receive them.
    foreach ($request->getServer() as $key => $value) {
      $name = strtolower(str_replace('_', '-', (string) $key));

      if ($name === 'http-authorization' || $name === 'http-cookie') {
        $headers[substr($name, 5)] ??= $value;
      }
    }

    return $headers;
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
   * Follows the redirect of the last response to a URL the caller resolved.
   *
   * The request shares the time limit of the request that was redirected.
   *
   * @param string $url
   *   The absolute URL, used in place of the 'Location' header.
   *
   * @return \Symfony\Component\DomCrawler\Crawler
   *   The crawler of the page.
   *
   * @throws \LogicException
   *   When the last response is no redirect.
   */
  public function followRedirectTo(string $url): Crawler {
    if (isset($this->redirect)) {
      $this->redirect = $url;
    }

    return $this->followRedirect();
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
