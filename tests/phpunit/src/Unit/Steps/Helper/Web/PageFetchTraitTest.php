<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use DrevOps\BehatSteps\Steps\Helper\Web\PageFetchTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for PageFetchTrait.
 */
#[CoversTrait(PageFetchTrait::class)]
class PageFetchTraitTest extends UnitTestCase {

  /**
   * A test implementation of PageFetchTrait.
   */
  protected PageFetchTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new PageFetchTraitTestImplementation();
    $this->testObject->setMinkParameter('base_url', 'http://nginx:8080');
  }

  #[DataProvider('dataProviderGetStatusFailures')]
  public function testGetStatusFailures(int $min, int $max, array $expected): void {
    $this->testObject->responses = [
      'http://nginx:8080/a' => ['', 200],
      'http://nginx:8080/b' => ['', 299],
      'http://nginx:8080/moved' => ['', 301, '/a'],
      'http://nginx:8080/down' => NULL,
    ];

    $this->assertSame($expected, $this->testObject->pageFetchGetStatusFailures(['/a', '/b', '/moved', '/gone', '/down'], $min, $max));
    $this->assertSame(['http://nginx:8080/a', 'http://nginx:8080/b', 'http://nginx:8080/moved', 'http://nginx:8080/gone', 'http://nginx:8080/down'], $this->testObject->requests);
  }

  public static function dataProviderGetStatusFailures(): \Iterator {
    $a = 'The path "/a" responds with the status code 200.';
    $b = 'The path "/b" responds with the status code 299.';
    $moved = 'The path "/moved" redirects to "http://nginx:8080/a" with the status code 301.';
    $gone = 'The path "/gone" responds with the status code 404.';
    $down = 'Unable to fetch the path "/down": Could not resolve host.';

    yield 'a range' => [200, 299, [$moved, $gone, $down]];
    yield 'a single code' => [200, 200, [$b, $moved, $gone, $down]];
    yield 'a redirect code' => [301, 301, [$a, $b, $gone, $down]];
  }

  #[DataProvider('dataProviderFindRedirect')]
  public function testFindRedirect(string $location, int $status, ?string $expected): void {
    $this->testObject->responses = ['http://nginx:8080/old/page?x=1' => ['', $status, $location]];

    $this->assertSame($expected, $this->testObject->callFindRedirect('/old/page?x=1'));
  }

  public static function dataProviderFindRedirect(): \Iterator {
    yield 'a path' => ['/new', 302, 'http://nginx:8080/new'];
    yield 'a location without a redirect' => ['/new', 201, NULL];
    yield 'an empty location' => ['', 302, NULL];
    yield 'an external URL' => ['https://EXAMPLE.com:443', 302, 'https://example.com/'];
    yield 'another scheme' => ['mailto:jane@example.com', 302, 'mailto:jane@example.com'];
    yield 'a location without a scheme' => ['//example.com/new', 302, 'http://example.com/new'];
    yield 'a relative location' => ['new', 302, 'http://nginx:8080/old/new'];
    yield 'dot segments' => ['../a/./b/..', 302, 'http://nginx:8080/a/'];
    yield 'a fragment alone' => ['#top', 302, 'http://nginx:8080/old/page?x=1#top'];
    yield 'a query string alone' => ['?x=2', 302, 'http://nginx:8080/old/page?x=2'];
  }

  public function testRequestFollowsRedirectsUpToTheLimit(): void {
    $this->testObject->responses = ['http://nginx:8080/loop' => ['', 302, '/loop']];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Unable to fetch the path "/loop": The maximum number (2) of redirections was reached.');

    $this->testObject->callRequest('/loop', 2);
  }

  public function testExtractOrigin(): void {
    $this->assertSame('http://nginx:8080', $this->testObject->callExtractOrigin('http://nginx:8080/a?b=c#d'));
  }

}

/**
 * Test implementation of PageFetchTrait.
 *
 * Scripts the detached client.
 */
class PageFetchTraitTestImplementation extends WebRawContext {

  use PageFetchTrait;

  /**
   * Responses keyed by URL, or NULL for a URL whose host is unreachable.
   *
   * Each holds a body, a status code and an optional location.
   *
   * @var array<string, array{0: string, 1: int, 2?: string}|null>
   */
  public array $responses = [];

  /**
   * URLs the detached client requested.
   *
   * @var list<string>
   */
  public array $requests = [];

  /**
   * Runs 'pageFetchRequest()'.
   */
  public function callRequest(string $path, int $max_redirects): string {
    return $this->pageFetchRequest($path, $max_redirects)->getContent();
  }

  /**
   * Runs 'pageFetchFindRedirect()' on the response of a path.
   */
  public function callFindRedirect(string $path): ?string {
    return $this->pageFetchFindRedirect($this->pageFetchRequest($path), $path);
  }

  /**
   * Runs 'pageFetchExtractOrigin()'.
   */
  public function callExtractOrigin(string $url): string {
    return $this->pageFetchExtractOrigin($url);
  }

  /**
   * {@inheritdoc}
   */
  public function httpDetachedClient(array $options = []): AbstractBrowser {
    return new HttpBrowser(new MockHttpClient(function (string $method, string $url): MockResponse {
      $this->requests[] = $url;

      if (!array_key_exists($url, $this->responses)) {
        return new MockResponse('', ['http_code' => 404]);
      }

      $response = $this->responses[$url];

      if ($response === NULL) {
        return new MockResponse('', ['error' => 'Could not resolve host']);
      }

      return new MockResponse($response[0], ['http_code' => $response[1], 'response_headers' => isset($response[2]) ? ['Location' => $response[2]] : []]);
    }));
  }

}
