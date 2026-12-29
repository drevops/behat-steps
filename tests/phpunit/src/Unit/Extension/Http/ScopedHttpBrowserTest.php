<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\ScopedHttpBrowser;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests which hosts receive the headers of a request.
 */
#[CoversClass(ScopedHttpBrowser::class)]
class ScopedHttpBrowserTest extends UnitTestCase {

  /**
   * The server parameters of a session with credentials and a step header.
   */
  protected const array SERVER = ['PHP_AUTH_USER' => 'bob', 'PHP_AUTH_PW' => 'pw', 'HTTP_AUTHORIZATION' => 'Basic Ym9iOnB3', 'HTTP_X_TOKEN' => 't1'];

  /**
   * The requests that reached the transport, in order.
   *
   * @var array<int, array{method: string, url: string, options: array<string, mixed>}>
   */
  protected array $requests = [];

  /**
   * Tests which requests of a redirect chain carry the headers.
   *
   * @param array<int, string> $urls
   *   The URLs of the chain. Each one redirects to the next.
   * @param array<int, bool> $expected
   *   Whether each request is expected to carry the headers.
   */
  #[DataProvider('dataProviderRedirectsFollowTheScope')]
  public function testRedirectsFollowTheScope(array $urls, array $expected): void {
    $browser = $this->createBrowser(array_combine(array_slice($urls, 0, -1), array_slice($urls, 1)));

    $browser->request('GET', $urls[0], [], [], static::SERVER);

    $this->assertSame($urls, array_column($this->requests, 'url'));

    foreach ($expected as $index => $is_expected) {
      $this->assertSame($is_expected ? static::SERVER['HTTP_AUTHORIZATION'] : NULL, $this->readRequestHeader($index, 'Authorization'));
      $this->assertSame($is_expected ? 't1' : NULL, $this->readRequestHeader($index, 'X-Token'));
    }
  }

  public static function dataProviderRedirectsFollowTheScope(): \Iterator {
    yield 'a visit to the site' => [['http://example.com/'], [TRUE]];
    yield 'a visit to a listed host' => [['http://files.test/'], [TRUE]];
    yield 'a visit to another host' => [['http://other.test/'], [FALSE]];
    yield 'within the site' => [['http://example.com/', 'http://example.com/page'], [TRUE, TRUE]];
    yield 'from the site to a listed host' => [['http://example.com/', 'https://files.test/'], [TRUE, TRUE]];
    yield 'from the site to another host' => [['http://example.com/', 'http://other.test/'], [TRUE, FALSE]];
    yield 'from the site to another port' => [['http://example.com/', 'http://example.com:8080/'], [TRUE, FALSE]];
    yield 'to another host and back' => [['http://example.com/', 'http://other.test/', 'http://other.test/next', 'http://example.com/page'], [TRUE, FALSE, FALSE, TRUE]];
    yield 'from another host to the site' => [['http://other.test/', 'http://example.com/'], [FALSE, TRUE]];
  }

  /**
   * Tests a base URL that holds credentials of its own.
   *
   * @param array<string, string> $server
   *   The server parameters of the first request.
   * @param string $expected
   *   The 'Authorization' header expected on the site.
   */
  #[DataProvider('dataProviderBaseUrlCredentialsStayOnTheSite')]
  public function testBaseUrlCredentialsStayOnTheSite(array $server, string $expected): void {
    $browser = $this->createBrowser(['http://example.com/' => 'http://other.test/', 'http://other.test/' => 'http://example.com/page'], 'http://site:pw@example.com');

    $browser->request('GET', 'http://site:pw@example.com/', [], [], $server);

    $this->assertSame(['http://example.com/', 'http://other.test/', 'http://example.com/page'], array_column($this->requests, 'url'));
    $this->assertSame([$expected, NULL, $expected], array_map(fn(int $index): ?string => $this->readRequestHeader($index, 'Authorization'), array_keys($this->requests)));
  }

  public static function dataProviderBaseUrlCredentialsStayOnTheSite(): \Iterator {
    yield 'without a header' => [[], 'Basic ' . base64_encode('site:pw')];
    yield 'with the header of a step' => [static::SERVER, static::SERVER['HTTP_AUTHORIZATION']];
  }

  public function testPersistentHeadersFollowTheScope(): void {
    $browser = $this->createBrowser(['http://example.com/' => 'http://other.test/', 'http://other.test/' => 'http://files.test/']);
    $browser->setServerParameter('HTTP_AUTHORIZATION', 'Bearer t2');

    $browser->request('GET', 'http://example.com/');

    $this->assertSame(['Bearer t2', NULL, 'Bearer t2'], array_map(fn(int $index): ?string => $this->readRequestHeader($index, 'Authorization'), array_keys($this->requests)));
  }

  public function testHistoryKeepsTheHeaders(): void {
    $browser = $this->createBrowser();

    $browser->request('GET', 'http://example.com/', [], [], static::SERVER);
    $browser->request('GET', 'http://other.test/', [], [], static::SERVER);
    $browser->reload();
    $browser->back();

    $tokens = array_map(fn(int $index): ?string => $this->readRequestHeader($index, 'X-Token'), array_keys($this->requests));
    $this->assertSame(['http://example.com/', 'http://other.test/', 'http://other.test/', 'http://example.com/'], array_column($this->requests, 'url'));
    $this->assertSame(['t1', NULL, NULL, 't1'], $tokens);
  }

  public function testRequestWithoutHeadersReusesNone(): void {
    $browser = $this->createBrowser(['http://example.com/plain' => 'http://example.com/target']);

    $browser->request('GET', 'http://example.com/', [], [], static::SERVER);
    $browser->request('GET', 'http://example.com/plain');

    $this->assertSame('t1', $this->readRequestHeader(0, 'X-Token'));
    $this->assertNull($this->readRequestHeader(1, 'X-Token'));
    $this->assertNull($this->readRequestHeader(2, 'X-Token'));
  }

  public function testFormSentToAnotherHostCarriesItsFieldsOnly(): void {
    $browser = $this->createBrowser();

    $browser->request('POST', 'http://other.test/submit', ['name' => 'value'], [], static::SERVER);

    $this->assertSame('POST', $this->requests[0]['method']);
    $this->assertSame('name=value', $this->requests[0]['options']['body']);
    $this->assertSame('application/x-www-form-urlencoded', $this->readRequestHeader(0, 'Content-Type'));
    $this->assertNull($this->readRequestHeader(0, 'Authorization'));
    $this->assertNull($this->readRequestHeader(0, 'X-Token'));
  }

  public function testRawBodySentToAnotherHostKeepsItsType(): void {
    $browser = $this->createBrowser();

    $browser->request('POST', 'http://other.test/submit', [], [], static::SERVER + ['CONTENT_TYPE' => 'application/json'], '{"a":1}');

    $this->assertSame('{"a":1}', $this->requests[0]['options']['body']);
    $this->assertSame('application/json', $this->readRequestHeader(0, 'Content-Type'));
    $this->assertNull($this->readRequestHeader(0, 'X-Token'));
  }

  public function testRedirectToAnotherHostDropsTheBodyType(): void {
    $browser = $this->createBrowser(['http://example.com/submit' => 'http://other.test/done']);

    $browser->request('POST', 'http://example.com/submit', [], [], static::SERVER + ['CONTENT_TYPE' => 'application/json'], '{"a":1}');

    $this->assertSame('GET', $this->requests[1]['method']);
    $this->assertSame('application/json', $this->readRequestHeader(0, 'Content-Type'));
    $this->assertNull($this->readRequestHeader(1, 'Content-Type'));
    $this->assertNull($this->readRequestHeader(1, 'X-Token'));
  }

  /**
   * Tests the Referer header a host receives.
   *
   * @param string $page
   *   The URL of the site's page.
   * @param string $url
   *   The URL requested after it.
   * @param string $expected
   *   The Referer expected.
   */
  #[DataProvider('dataProviderRefererOfAnotherHostHoldsNoCredentials')]
  public function testRefererOfAnotherHostHoldsNoCredentials(string $page, string $url, string $expected): void {
    $browser = $this->createBrowser();

    $browser->request('GET', $page);
    $browser->request('GET', $url);

    $this->assertSame($expected, $this->readRequestHeader(1, 'Referer'));
  }

  public static function dataProviderRefererOfAnotherHostHoldsNoCredentials(): \Iterator {
    yield 'the site' => ['http://example.com/page?token=1', 'http://example.com/next', 'http://example.com/page?token=1'];
    yield 'another host' => ['http://bob:pw@example.com/page?token=1', 'http://other.test/', 'http://example.com/'];
  }

  public function testAnotherHostReceivesTheBrowserName(): void {
    $browser = $this->createBrowser();

    $browser->request('GET', 'http://other.test/', [], [], ['HTTP_USER_AGENT' => 'step-agent']);

    $this->assertSame('Symfony BrowserKit', $this->readRequestHeader(0, 'User-Agent'));
  }

  /**
   * Creates a browser that covers the site and 1 listed host.
   *
   * @param array<string, string> $redirects
   *   The URL each URL redirects to.
   * @param string $base_url
   *   The site's base URL.
   */
  protected function createBrowser(array $redirects = [], string $base_url = 'http://example.com'): ScopedHttpBrowser {
    $client = new MockHttpClient(function (string $method, string $url, array $options) use ($redirects): MockResponse {
      $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

      return isset($redirects[$url]) ? new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: ' . $redirects[$url]]]) : new MockResponse('Response body');
    });

    return new ScopedHttpBrowser(HttpClientFactory::withSiteCredentials($client, [], $base_url), NULL, NULL, $base_url, new CredentialScope($base_url, ['files.test']));
  }

  /**
   * Returns the value of a header a recorded request carried.
   *
   * @param int $index
   *   The position of the request.
   * @param string $name
   *   The header name.
   *
   * @return string|null
   *   The header value, or NULL when the request carried no such header.
   */
  protected function readRequestHeader(int $index, string $name): ?string {
    $lines = $this->requests[$index]['options']['normalized_headers'][strtolower($name)] ?? [];

    if (!is_array($lines) || !isset($lines[0]) || !is_string($lines[0])) {
      return NULL;
    }

    return explode(': ', $lines[0], 2)[1] ?? NULL;
  }

}
