<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use DrevOps\BehatSteps\Steps\Helper\Web\SitemapTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for SitemapTrait.
 */
#[CoversTrait(SitemapTrait::class)]
class SitemapTraitTest extends UnitTestCase {

  /**
   * A test implementation of SitemapTrait.
   */
  protected SitemapTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new SitemapTraitTestImplementation();
    $this->testObject->setMinkParameter('base_url', 'http://nginx:8080');
  }

  /**
   * Tests the paths a sitemap lists after following, parsing and filtering.
   *
   * @param array<string, string> $sitemaps
   *   Sitemap bodies keyed by the absolute URL they are served from.
   * @param int|null $max_depth
   *   Deepest path depth to keep.
   * @param int|null $limit
   *   Most paths to return.
   * @param list<string> $expected
   *   The expected paths.
   */
  #[DataProvider('dataProviderGetPaths')]
  public function testGetPaths(array $sitemaps, ?int $max_depth, ?int $limit, array $expected): void {
    $this->testObject->sitemaps = $sitemaps;

    $this->assertSame($expected, $this->testObject->sitemapGetPaths('/sitemap.xml', $max_depth, $limit));
  }

  public static function dataProviderGetPaths(): array {
    $pages = static::createUrlset(['https://www.example.com/', 'https://www.example.com/about', 'https://www.example.com/about/team/', 'https://www.example.com/news?page=2#top', 'https://www.example.com/about']);

    return [
      'the path and query of every page in order' => [['http://nginx:8080/sitemap.xml' => $pages], NULL, NULL, ['/', '/about', '/about/team/', '/news?page=2']],
      'pages up to a path depth' => [['http://nginx:8080/sitemap.xml' => $pages], 1, NULL, ['/', '/about', '/news?page=2']],
      'pages at depth 0 only' => [['http://nginx:8080/sitemap.xml' => $pages], 0, NULL, ['/']],
      'a limit applied after the depth filter' => [['http://nginx:8080/sitemap.xml' => $pages], 1, 2, ['/', '/about']],
      'a limit alone' => [['http://nginx:8080/sitemap.xml' => $pages], NULL, 3, ['/', '/about', '/about/team/']],
      'a sitemap without a namespace' => [['http://nginx:8080/sitemap.xml' => '<urlset><url><loc>https://www.example.com/plain</loc></url></urlset>'], NULL, NULL, ['/plain']],
      'extension locations ignored' => [
        ['http://nginx:8080/sitemap.xml' => '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"><url><loc>https://www.example.com/page</loc><image:image><image:loc>https://www.example.com/image.png</image:loc></image:image></url></urlset>'],
        NULL,
        NULL,
        ['/page'],
      ],
      'empty and malformed locations dropped' => [['http://nginx:8080/sitemap.xml' => static::createUrlset(['', 'http:///broken', '/relative'])], NULL, NULL, ['/relative']],
      'an index followed to every sitemap' => [
        [
          'http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/sitemap.xml?page=1', 'https://www.example.com/sitemap.xml?page=2']),
          'http://nginx:8080/sitemap.xml?page=1' => static::createUrlset(['https://www.example.com/one']),
          'http://nginx:8080/sitemap.xml?page=2' => static::createUrlset(['https://www.example.com/two', 'https://www.example.com/one']),
        ],
        NULL,
        NULL,
        ['/one', '/two'],
      ],
      'an index followed until the limit is reached' => [
        [
          'http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/one.xml', 'https://www.example.com/gone.xml']),
          'http://nginx:8080/one.xml' => static::createUrlset(['https://www.example.com/one', 'https://www.example.com/two']),
        ],
        NULL,
        2,
        ['/one', '/two'],
      ],
      'an index followed past pages the depth filter drops' => [
        [
          'http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/deep.xml', 'https://www.example.com/top.xml']),
          'http://nginx:8080/deep.xml' => static::createUrlset(['https://www.example.com/a/b']),
          'http://nginx:8080/top.xml' => static::createUrlset(['https://www.example.com/a']),
        ],
        1,
        1,
        ['/a'],
      ],
      'an index listing itself read once' => [
        [
          'http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/sitemap.xml', 'https://www.example.com/pages.xml']),
          'http://nginx:8080/pages.xml' => static::createUrlset(['https://www.example.com/page']),
        ],
        NULL,
        NULL,
        ['/page'],
      ],
    ];
  }

  public function testGetPathsUnderBaseUrlPath(): void {
    $this->testObject->setMinkParameter('base_url', 'http://nginx:8080/sub/');
    $this->testObject->sitemaps = [
      'http://nginx:8080/sub/sitemap.xml' => static::createIndex(['https://www.example.com/sub/child.xml']),
      'http://nginx:8080/sub/child.xml' => static::createUrlset(['https://www.example.com/sub', 'https://www.example.com/sub/page?a=1', 'https://www.example.com/sub/sub/page', 'https://www.example.com/subway', 'https://www.example.com/other']),
    ];

    $this->assertSame(['/', '/page?a=1', '/sub/page', '/subway', '/other'], $this->testObject->sitemapGetPaths('/sitemap.xml'));
  }

  #[DataProvider('dataProviderGetPathsFails')]
  public function testGetPathsFails(array $sitemaps, ?int $max_depth, string $expected_message): void {
    $this->testObject->sitemaps = $sitemaps;

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->sitemapGetPaths('/sitemap.xml', $max_depth);
  }

  public static function dataProviderGetPathsFails(): array {
    return [
      'a missing sitemap' => [[], NULL, 'The sitemap "/sitemap.xml" returned HTTP status 404.'],
      'an unreachable host' => [['http://nginx:8080/sitemap.xml' => FALSE], NULL, 'Unable to fetch the sitemap "/sitemap.xml": Could not resolve host'],
      'an empty body' => [['http://nginx:8080/sitemap.xml' => " \n"], NULL, 'The sitemap "/sitemap.xml" is not valid XML.'],
      'a body that is not XML' => [['http://nginx:8080/sitemap.xml' => '{"pages": []}'], NULL, 'The sitemap "/sitemap.xml" is not valid XML.'],
      'another root element' => [['http://nginx:8080/sitemap.xml' => '<html><body/></html>'], NULL, 'The sitemap "/sitemap.xml" has the root element "html", but it should be "urlset" or "sitemapindex".'],
      'a missing child sitemap' => [['http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/gone.xml'])], NULL, 'The sitemap "/gone.xml" returned HTTP status 404.'],
      'no pages' => [['http://nginx:8080/sitemap.xml' => static::createUrlset([])], NULL, 'The sitemap "/sitemap.xml" lists no pages.'],
      'no pages within the depth' => [['http://nginx:8080/sitemap.xml' => static::createUrlset(['https://www.example.com/a/b'])], 1, 'The sitemap "/sitemap.xml" lists no pages with a path depth of at most 1.'],
    ];
  }

  public function testGetPathsFailsOnEndlessIndex(): void {
    $this->testObject->sitemaps = ['http://nginx:8080/sitemap.xml' => static::createIndex(['https://www.example.com/0.xml'])];

    for ($i = 0; $i < 1000; $i++) {
      $this->testObject->sitemaps[sprintf('http://nginx:8080/%d.xml', $i)] = static::createIndex([sprintf('https://www.example.com/%d.xml', $i + 1)]);
    }

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The sitemap "/sitemap.xml" leads to more than 1000 sitemaps.');

    $this->testObject->sitemapGetPaths('/sitemap.xml');
  }

  #[DataProvider('dataProviderGetPathDepth')]
  public function testGetPathDepth(string $path, int $expected): void {
    $this->assertSame($expected, $this->testObject->callGetPathDepth($path));
  }

  public static function dataProviderGetPathDepth(): array {
    return [
      'the root' => ['/', 0],
      'an empty path' => ['', 0],
      '1 segment' => ['/about', 1],
      'a trailing slash' => ['/about/', 1],
      '2 segments' => ['/about/team', 2],
      'repeated slashes' => ['/about//team', 2],
      'a query string' => ['/news?section=a/b', 1],
    ];
  }

  /**
   * Creates a sitemap listing the given page locations.
   *
   * @param list<string> $locations
   *   The text of each `loc` element.
   */
  protected static function createUrlset(array $locations): string {
    $urls = array_map(static fn(string $location): string => sprintf('<url><loc>%s</loc></url>', $location), $locations);

    return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . implode('', $urls) . '</urlset>';
  }

  /**
   * Creates a sitemap index listing the given sitemap locations.
   *
   * @param list<string> $locations
   *   The text of each `loc` element.
   */
  protected static function createIndex(array $locations): string {
    $sitemaps = array_map(static fn(string $location): string => sprintf('<sitemap><loc>%s</loc></sitemap>', $location), $locations);

    return '<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . implode('', $sitemaps) . '</sitemapindex>';
  }

}

/**
 * Test implementation of SitemapTrait.
 *
 * Scripts the detached client and exposes the protected helper under test.
 */
class SitemapTraitTestImplementation extends WebRawContext {

  use SitemapTrait;

  /**
   * Sitemap bodies keyed by URL, or FALSE for a URL whose host is unreachable.
   *
   * @var array<string, string|false>
   */
  public array $sitemaps = [];

  /**
   * {@inheritdoc}
   */
  public function httpDetachedClient(array $options = []): AbstractBrowser {
    return new HttpBrowser(new MockHttpClient(function (string $method, string $url): MockResponse {
      $body = $this->sitemaps[$url] ?? NULL;

      if ($body === FALSE) {
        return new MockResponse('', ['error' => 'Could not resolve host']);
      }

      return $body === NULL ? new MockResponse('Not found', ['http_code' => 404]) : new MockResponse($body);
    }));
  }

  public function callGetPathDepth(string $path): int {
    return $this->sitemapGetPathDepth($path);
  }

}
