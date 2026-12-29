<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\History;
use Symfony\Component\BrowserKit\Request;
use Symfony\Component\BrowserKit\Response;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Browser that sends the headers of its requests to the covered hosts only.
 *
 * A request to any other host carries only the headers that the browser sets
 * itself. A redirect chain or a history step that returns to a covered host
 * sends them there again.
 *
 * The parent class drops the 'Authorization' and 'Cookie' headers on a redirect
 * to another origin. This class adds them back when that origin is covered.
 */
final class ScopedHttpBrowser extends SiteHttpBrowser {

  /**
   * Server parameters that describe the body of a request.
   */
  protected const array BODY_PARAMETERS = ['CONTENT_LENGTH' => TRUE, 'CONTENT_MD5' => TRUE, 'CONTENT_TYPE' => TRUE];

  /**
   * Server parameters that describe 1 request, so none is added to a redirect.
   */
  protected const array REQUEST_PARAMETERS = [
    'HTTPS' => TRUE,
    'HTTP_HOST' => TRUE,
    'HTTP_IF_MODIFIED_SINCE' => TRUE,
    'HTTP_IF_NONE_MATCH' => TRUE,
    'HTTP_REFERER' => TRUE,
    ...self::BODY_PARAMETERS,
  ];

  /**
   * The headers of the last request that was not a redirect.
   *
   * @var array<array-key, mixed>
   */
  protected array $callerParameters = [];

  /**
   * Constructs a ScopedHttpBrowser object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to send through.
   * @param \Symfony\Component\BrowserKit\History|null $history
   *   The history, or NULL for an empty one.
   * @param \Symfony\Component\BrowserKit\CookieJar|null $cookie_jar
   *   The cookie jar, or NULL for an empty one.
   * @param string|null $base_url
   *   The site's base URL.
   * @param \DrevOps\BehatSteps\Extension\Http\CredentialScope $scope
   *   The hosts to send the headers to.
   */
  public function __construct(HttpClientInterface $client, ?History $history, ?CookieJar $cookie_jar, ?string $base_url, protected readonly CredentialScope $scope) {
    parent::__construct($client, $history, $cookie_jar, $base_url);
  }

  /**
   * {@inheritdoc}
   */
  public function request(string $method, string $uri, array $parameters = [], array $files = [], array $server = [], ?string $content = NULL, bool $change_history = TRUE): Crawler {
    if ($this->redirectingOrigin === NULL) {
      $this->callerParameters = array_diff_key($server + $this->server, self::REQUEST_PARAMETERS);
    }

    return parent::request($method, $uri, $parameters, $files, $server, $content, $change_history);
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request to send.
   */
  protected function doRequest(object $request): Response {
    return parent::doRequest($this->scope->covers($request->getUri()) ? $this->withCallerHeaders($request) : $this->withoutCallerHeaders($request));
  }

  /**
   * Returns a copy of a request with the headers its redirect chain began with.
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request.
   */
  protected function withCallerHeaders(Request $request): Request {
    $server = array_merge($request->getServer(), $this->callerParameters);

    return new Request($request->getUri(), $request->getMethod(), $request->getParameters(), $request->getFiles(), $request->getCookies(), $server, $request->getContent());
  }

  /**
   * Returns a copy of a request with only the headers the browser sets itself.
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request.
   */
  protected function withoutCallerHeaders(Request $request): Request {
    $server = ['HTTP_USER_AGENT' => $this->getServerParameter('HTTP_USER_AGENT')];

    // The full URL of the last page can hold credentials, so another host gets
    // its origin only.
    if (preg_match('~^(https?://)(?:[^/?#]*@)?([^/?#]+)~i', (string) ($request->getServer()['HTTP_REFERER'] ?? ''), $matches) === 1) {
      $server['HTTP_REFERER'] = $matches[1] . $matches[2] . '/';
    }

    // A raw body is unreadable without the headers that describe it.
    if ($request->getContent() !== NULL) {
      $server += array_intersect_key($request->getServer(), self::BODY_PARAMETERS);
    }

    return new Request($request->getUri(), $request->getMethod(), $request->getParameters(), $request->getFiles(), $request->getCookies(), $server, $request->getContent());
  }

}
