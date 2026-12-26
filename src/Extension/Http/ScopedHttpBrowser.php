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
 * Browser that sends the headers of its requests to the covered hosts only.
 *
 * A request to any other host carries only the headers that the browser sets
 * itself. The history keeps every header, so a redirect chain or a history
 * step that returns to a covered host sends them there again.
 *
 * BrowserKit versions differ in the headers they drop on a redirect to another
 * host, so this class does not rely on the parent for it.
 */
final class ScopedHttpBrowser extends HttpBrowser {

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
   * @var array<string, mixed>
   */
  protected array $callerParameters = [];

  /**
   * Whether the browser is following a redirect.
   */
  protected bool $isFollowing = FALSE;

  /**
   * Constructs a ScopedHttpBrowser object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface|null $client
   *   The client to send through, or NULL for a new one.
   * @param \Symfony\Component\BrowserKit\History|null $history
   *   The history, or NULL for an empty one.
   * @param \Symfony\Component\BrowserKit\CookieJar|null $cookie_jar
   *   The cookie jar, or NULL for an empty one.
   * @param \DrevOps\BehatSteps\Extension\Http\CredentialScope $scope
   *   The hosts to send the headers to.
   */
  public function __construct(?HttpClientInterface $client, ?History $history, ?CookieJar $cookie_jar, protected readonly CredentialScope $scope) {
    parent::__construct($client, $history, $cookie_jar);
  }

  /**
   * {@inheritdoc}
   *
   * @param string $method
   *   The request method.
   * @param string $uri
   *   The URL to request.
   * @param array<array-key, mixed> $parameters
   *   The request parameters.
   * @param array<array-key, mixed> $files
   *   The files to send.
   * @param array<string, mixed> $server
   *   The server parameters, which hold the headers.
   * @param string|null $content
   *   The raw body.
   * @param bool $changeHistory
   *   Whether the request becomes a history entry.
   */
  public function request(string $method, string $uri, array $parameters = [], array $files = [], array $server = [], ?string $content = NULL, bool $changeHistory = TRUE): Crawler {
    if ($this->isFollowing) {
      $server += $this->callerParameters;
    }
    else {
      $this->callerParameters = array_diff_key($server, self::REQUEST_PARAMETERS);
    }

    return parent::request($method, $uri, $parameters, $files, $server, $content, $changeHistory);
  }

  /**
   * {@inheritdoc}
   */
  public function followRedirect(): Crawler {
    $original = $this->isFollowing;
    $this->isFollowing = TRUE;

    try {
      return parent::followRedirect();
    }
    finally {
      $this->isFollowing = $original;
    }
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\BrowserKit\Request $request
   *   The request to send.
   */
  protected function doRequest(object $request): Response {
    return parent::doRequest($this->scope->covers($request->getUri()) ? $request : $this->withoutCallerHeaders($request));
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
