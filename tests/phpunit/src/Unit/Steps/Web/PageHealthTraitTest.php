<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Driver\Selenium2Driver;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\PageHealthTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for PageHealthTrait.
 */
#[CoversTrait(PageHealthTrait::class)]
class PageHealthTraitTest extends UnitTestCase {

  /**
   * A test implementation of PageHealthTrait.
   */
  protected PageHealthTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = static::createHealth($this->createStub(BrowserKitDriver::class));
    $this->testObject->responses = [
      'http://nginx:8080/sitemap.xml' => ['<urlset><url><loc>https://www.example.com/a</loc></url><url><loc>https://www.example.com/gone</loc></url><url><loc>https://www.example.com/moved</loc></url><url><loc>https://www.example.com/down</loc></url></urlset>', 200],
      'http://nginx:8080/a' => ['A', 200],
      'http://nginx:8080/moved' => ['', 301, '/a'],
      'http://nginx:8080/down' => NULL,
    ];
  }

  public function testAssertSitemapStatusCodeListsEveryFailure(): void {
    try {
      $this->testObject->pageHealthAssertSitemapStatusCodeEquals('/sitemap.xml', '200');
      self::fail('The assertion passed.');
    }
    catch (ExpectationException $exception) {
      $this->assertSame(implode(PHP_EOL, [
        '3 of 4 pages do not respond with the status code 200, but they should:',
        '  The path "/gone" responds with the status code 404.',
        '  The path "/moved" redirects to "http://nginx:8080/a" with the status code 301.',
        '  Unable to fetch the path "/down": Could not resolve host.',
      ]), $exception->getMessage());
    }

    $this->assertSame(['http://nginx:8080/sitemap.xml', 'http://nginx:8080/a', 'http://nginx:8080/gone', 'http://nginx:8080/moved', 'http://nginx:8080/down'], $this->testObject->requests);
  }

  public function testAssertSitemapStatusCodeWithLimit(): void {
    $this->testObject->pageHealthAssertSitemapStatusCodeEqualsWithLimit('/sitemap.xml', '1', '200');

    $this->assertSame(['http://nginx:8080/sitemap.xml', 'http://nginx:8080/a'], $this->testObject->requests);
  }

  #[DataProvider('dataProviderAssertRedirectEquals')]
  public function testAssertRedirectEquals(string $location, string $destination): void {
    $this->testObject->responses = ['http://nginx:8080/old/page?x=1' => ['', 302, $location]];

    $this->testObject->pageHealthAssertRedirectEquals('/old/page?x=1', $destination, '302');

    $this->assertSame(['http://nginx:8080/old/page?x=1'], $this->testObject->requests);
  }

  public static function dataProviderAssertRedirectEquals(): array {
    return [
      'a path' => ['/new', '/new'],
      'an absolute URL for a path' => ['http://nginx:8080/new', '/new'],
      'a query string and a fragment' => ['/new?a=1#top', '/new?a=1#top'],
      'an external URL' => ['https://EXAMPLE.com:443', 'https://example.com/'],
      'a location without a scheme' => ['//example.com/new', 'http://example.com/new'],
      'a relative location' => ['new', '/old/new'],
      'a parent directory' => ['../new', '/new'],
      'a parent directory above the root' => ['../../../new?a=../b', '/new?a=../b'],
      'a parent directory alone' => ['..', '/'],
      'the current directory' => ['./new/.', '/old/new/'],
      'dot segments in a path' => ['/a/./b/../c', '/a/c'],
      'a fragment alone' => ['#top', '/old/page?x=1#top'],
      'a query string alone' => ['?x=2', '/old/page?x=2'],
      'credentials' => ['http://user:pass@nginx:8080/new', '/new'],
    ];
  }

  #[DataProvider('dataProviderAssertRedirectEqualsFails')]
  public function testAssertRedirectEqualsFails(string $path, string $destination, string $code, string $expected_message): void {
    $this->testObject->responses['http://nginx:8080/empty'] = ['', 302];

    try {
      $this->testObject->pageHealthAssertRedirectEquals($path, $destination, $code);
      self::fail('The assertion passed.');
    }
    catch (ExpectationException $exception) {
      $this->assertSame($expected_message, $exception->getMessage());
    }
  }

  public static function dataProviderAssertRedirectEqualsFails(): array {
    return [
      'another destination' => ['/moved', '/b', '301', 'The path "/moved" redirects to "http://nginx:8080/a" with the status code 301, but it should redirect to "/b" with the status code 301.'],
      'another host' => ['/moved', 'https://example.com/a', '301', 'The path "/moved" redirects to "http://nginx:8080/a" with the status code 301, but it should redirect to "https://example.com/a" with the status code 301.'],
      'another status code' => ['/moved', '/a', '302', 'The path "/moved" redirects to "http://nginx:8080/a" with the status code 301, but it should redirect to "/a" with the status code 302.'],
      'no redirect' => ['/a', '/b', '301', 'The path "/a" responds with the status code 200 and does not redirect, but it should redirect to "/b" with the status code 301.'],
      'no location' => ['/empty', '/b', '302', 'The path "/empty" responds with the status code 302 and does not redirect, but it should redirect to "/b" with the status code 302.'],
    ];
  }

  #[DataProvider('dataProviderGetCrawlerAccess')]
  public function testGetCrawlerAccess(array $responses, string $base_url, string $path, bool $is_allowed, string $reason): void {
    $this->testObject->responses = $responses;
    $this->testObject->setMinkParameter('base_url', $base_url);

    $this->assertSame(['is_allowed' => $is_allowed, 'reason' => $reason], $this->testObject->pageHealthGetCrawlerAccess($path, 'Googlebot'));
  }

  public static function dataProviderGetCrawlerAccess(): array {
    $rules = "User-agent: *\nDisallow: /admin\nAllow: /admin/help";

    return [
      'a blocked path' => [['http://nginx/robots.txt' => [$rules, 200]], 'http://nginx', '/admin/x', FALSE, 'the rule "Disallow: /admin" in the file "http://nginx/robots.txt" matches it'],
      'an allowed path' => [['http://nginx/robots.txt' => [$rules, 200]], 'http://nginx', '/admin/help', TRUE, 'the rule "Allow: /admin/help" in the file "http://nginx/robots.txt" matches it'],
      'a path without a rule' => [['http://nginx/robots.txt' => [$rules, 200]], 'http://nginx', '/#/admin', TRUE, 'no rule in the file "http://nginx/robots.txt" applies to it'],
      'no file' => [[], 'http://nginx', '/admin', TRUE, 'the file "http://nginx/robots.txt" returned HTTP status 404'],
      'a base URL with a path and credentials' => [['http://nginx/robots.txt' => ["User-agent: *\nDisallow: /site/admin", 200]], 'http://user:pass@nginx/site', '/admin', FALSE, 'the rule "Disallow: /site/admin" in the file "http://nginx/robots.txt" matches it'],
      'another host' => [['https://example.com/robots.txt' => [$rules, 200]], 'http://nginx', 'https://example.com/admin', FALSE, 'the rule "Disallow: /admin" in the file "https://example.com/robots.txt" matches it'],
      'a redirected file' => [['http://nginx/robots.txt' => ['', 301, '/other.txt'], 'http://nginx/other.txt' => [$rules, 200]], 'http://nginx', '/admin', FALSE, 'the rule "Disallow: /admin" in the file "http://nginx/robots.txt" matches it'],
    ];
  }

  /**
   * Tests the failures to read the file.
   *
   * @param array{0: string, 1: int, 2?: string}|null $response
   *   The response of the file, or NULL for an unreachable host.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderGetCrawlerAccessFails')]
  public function testGetCrawlerAccessFails(?array $response, string $expected_message): void {
    $this->testObject->responses = ['http://nginx:8080/robots.txt' => $response];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->pageHealthGetCrawlerAccess('/admin', 'Googlebot');
  }

  public static function dataProviderGetCrawlerAccessFails(): array {
    return [
      'an unreachable host' => [NULL, 'Unable to fetch the path "http://nginx:8080/robots.txt": Could not resolve host.'],
      'a server error' => [['', 503], 'The file "http://nginx:8080/robots.txt" returned HTTP status 503.'],
      'a redirect loop' => [['', 302, '/robots.txt'], 'Unable to fetch the path "http://nginx:8080/robots.txt": The maximum number (5) of redirections was reached.'],
      'a redirect without a location' => [['', 302], 'The file "http://nginx:8080/robots.txt" returned HTTP status 302.'],
    ];
  }

  #[DataProvider('dataProviderAssertPathAccess')]
  public function testAssertPathAccess(string $method, string $path, ?string $expected_message): void {
    $this->testObject->responses = ['http://nginx:8080/robots.txt' => ["User-agent: *\nDisallow: /admin", 200]];

    if ($expected_message !== NULL) {
      $this->expectException(ExpectationException::class);
      $this->expectExceptionMessage($expected_message);
    }

    $this->testObject->{$method}($path, 'Googlebot');

    $this->assertSame(['http://nginx:8080/robots.txt'], $this->testObject->requests);
  }

  public static function dataProviderAssertPathAccess(): array {
    return [
      'a blocked path is blocked' => ['pageHealthAssertPathBlocked', '/admin', NULL],
      'an open path is allowed' => ['pageHealthAssertPathAllowed', '/about', NULL],
      'an open path is not blocked' => ['pageHealthAssertPathBlocked', '/about', 'The path "/about" is allowed for the crawler "Googlebot" because no rule in the file "http://nginx:8080/robots.txt" applies to it, but it should be blocked.'],
      'a blocked path is not allowed' => ['pageHealthAssertPathAllowed', '/admin', 'The path "/admin" is blocked for the crawler "Googlebot" because the rule "Disallow: /admin" in the file "http://nginx:8080/robots.txt" matches it, but it should be allowed.'],
    ];
  }

  #[DataProvider('dataProviderGetUnloadedImages')]
  public function testGetUnloadedImages(array $images, int $seconds, array $expected): void {
    $health = static::createHealth($this->createStub(Selenium2Driver::class), json_encode($images));

    $this->assertSame($expected, $health->pageHealthGetUnloadedImages($seconds));
  }

  public static function dataProviderGetUnloadedImages(): array {
    return [
      'none' => [[], 10, []],
      'a source listed once' => [
        [['source' => '/a.png', 'markup' => '<img>', 'broken' => TRUE], ['source' => '/a.png', 'markup' => '<img class="b">', 'broken' => TRUE]],
        10,
        ['  The source "/a.png" failed to load.'],
      ],
      'a slow source' => [[['source' => '/a.png', 'markup' => '<img>', 'broken' => FALSE]], 10, ['  The source "/a.png" did not load within 10 seconds.']],
      'a slow source after 1 second' => [[['source' => '/a.png', 'markup' => '<img>', 'broken' => FALSE]], 1, ['  The source "/a.png" did not load within 1 second.']],
      'no source' => [[['source' => '', 'markup' => '<img alt="Logo">', 'broken' => FALSE]], 10, ['  The image <img alt="Logo"> has no source.']],
      'a long inline source' => [[['source' => 'data:' . str_repeat('a', 300), 'markup' => '<img>', 'broken' => TRUE]], 10, ['  The source "data:' . str_repeat('a', 247) . '..." failed to load.']],
    ];
  }

  public function testAssertImagesLoadedPasses(): void {
    $health = static::createHealth($this->createStub(Selenium2Driver::class), '[]');
    $health->pageHealthAssertImagesLoaded();

    $this->assertSame(10, $health->pageHealthGetImageTimeout());
  }

  public function testAssertImagesLoadedFails(): void {
    $health = static::createHealth($this->createStub(Selenium2Driver::class), '[{"source": "/a.png", "markup": "<img>", "broken": true}]');

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The following images on the page are not loaded, but they should be:' . PHP_EOL . '  The source "/a.png" failed to load.');

    $health->pageHealthAssertImagesLoaded();
  }

  public function testGetUnloadedImagesFailsWithoutReport(): void {
    $health = static::createHealth($this->createStub(Selenium2Driver::class), 'null');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The page did not report its images within 15 seconds.');

    $health->pageHealthGetUnloadedImages(10);
  }

  public function testGetUnloadedImagesNeedsJavascript(): void {
    $this->expectException(UnsupportedDriverActionException::class);

    $this->testObject->pageHealthGetUnloadedImages(10);
  }

  /**
   * Creates a test implementation over a scripted session.
   *
   * @param \Behat\Mink\Driver\DriverInterface $driver
   *   The browser driver of the session.
   * @param string|false $report
   *   The JSON the page reports its images with.
   */
  protected static function createHealth(DriverInterface $driver, string|false $report = 'null'): PageHealthTraitTestImplementation {
    $mink = new Mink(['default' => new ScriptedImageSession($driver, (string) $report)]);
    $mink->setDefaultSessionName('default');

    $health = new PageHealthTraitTestImplementation();
    $health->setMink($mink);
    $health->setMinkParameter('base_url', 'http://nginx:8080');

    return $health;
  }

}

/**
 * A session whose page reports its images at once.
 */
class ScriptedImageSession extends Session {

  public function __construct(
    DriverInterface $driver,
    protected string $report,
  ) {
    parent::__construct($driver);
  }

  /**
   * {@inheritdoc}
   */
  public function executeScript(string $script): void {}

  /**
   * {@inheritdoc}
   */
  public function wait(int $time, string $condition = 'false'): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function evaluateScript(string $script): mixed {
    return $this->report;
  }

}

/**
 * Test implementation of PageHealthTrait.
 *
 * Scripts the detached client.
 */
class PageHealthTraitTestImplementation extends WebRawContext {

  use PageHealthTrait;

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
   * {@inheritdoc}
   */
  public function httpDetachedClient(array $options = []): AbstractBrowser {
    return new HttpBrowser(new MockHttpClient(function (string $method, string $url): MockResponse {
      $this->requests[] = $url;

      if (!array_key_exists($url, $this->responses)) {
        return new MockResponse('Not found', ['http_code' => 404]);
      }

      $response = $this->responses[$url];

      if ($response === NULL) {
        return new MockResponse('', ['error' => 'Could not resolve host']);
      }

      return new MockResponse($response[0], ['http_code' => $response[1], 'response_headers' => isset($response[2]) ? ['Location' => $response[2]] : []]);
    }));
  }

}
