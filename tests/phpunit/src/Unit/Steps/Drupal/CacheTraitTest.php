<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\CacheTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the cache steps against the cache and cron capabilities.
 */
#[CoversTrait(CacheTrait::class)]
class CacheTraitTest extends UnitTestCase {

  /**
   * Tests that the page cache steps pass the configured bin and the path on.
   *
   * @param string $method
   *   The step or helper to call.
   * @param array<int, mixed> $args
   *   The arguments to call it with.
   * @param array<string, array<string, mixed>> $config
   *   The trait options, keyed by trait group.
   * @param array<int, mixed> $expected
   *   The arguments the backend must receive.
   */
  #[DataProvider('dataProviderDeletePagePathForwardsTheBinAndThePath')]
  public function testDeletePagePathForwardsTheBinAndThePath(string $method, array $args, array $config, array $expected): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->once())->method('cacheDeletePagePath')->with(...$expected);

    $this->createContext($backend, $config)->{$method}(...$args);
  }

  public static function dataProviderDeletePagePathForwardsTheBinAndThePath(): \Iterator {
    yield 'a path on the default bin' => ['cacheDeletePagePath', ['/about'], [], ['page', '/about', FALSE]];
    yield 'a pattern on the default bin' => ['cacheDeletePagePath', ['/news*', TRUE], [], ['page', '/news*', TRUE]];
    yield 'a path on the configured bin' => ['cacheDeletePagePath', ['/about'], ['cache' => ['page_cache_bin' => 'data']], ['data', '/about', FALSE]];
    yield 'the path step' => ['cacheClearPagePath', ['/about'], [], ['page', '/about', FALSE]];
    yield 'the pattern step' => ['cacheClearPagePathWildcard', ['/news*'], [], ['page', '/news*', TRUE]];
  }

  /**
   * Tests that an argument that cannot match a cached path is rejected.
   *
   * @param string $path
   *   The path or pattern passed to the helper.
   * @param bool $is_pattern
   *   Whether the path is a pattern.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderDeletePagePathRejectsInvalidPath')]
  public function testDeletePagePathRejectsInvalidPath(string $path, bool $is_pattern, string $expected_message): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->never())->method('cacheDeletePagePath');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->createContext($backend)->cacheDeletePagePath($path, $is_pattern);
  }

  public static function dataProviderDeletePagePathRejectsInvalidPath(): \Iterator {
    yield 'an empty path' => ['', FALSE, 'The path must not be empty.'];
    yield 'an empty pattern' => ['', TRUE, 'The path pattern must not be empty.'];
    yield 'a path without a leading slash' => ['about', FALSE, 'The path "about" must start with a leading slash.'];
    yield 'a pattern without a leading slash' => ['news/*', TRUE, 'The path pattern "news/*" must start with a leading slash.'];
    yield 'a path with a query string' => ['/about?page=1', FALSE, 'The path "/about?page=1" must not contain a query string or a fragment.'];
    yield 'a path with a fragment' => ['/about#team', FALSE, 'The path "/about#team" must not contain a query string or a fragment.'];
    yield 'a pattern with a query string' => ['/news*?page=1', TRUE, 'The path pattern "/news*?page=1" must not contain a query string or a fragment.'];
  }

  public function testClearRenderEmptiesTheRenderBin(): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->once())->method('cacheClearBin')->with('render');

    $this->createContext($backend)->cacheClearRender();
  }

  public function testClearAllClearsEveryCache(): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->once())->method('cacheClear');

    $this->createContext($backend)->cacheClearAll();
  }

  public function testInvalidateTagsPassesEveryTag(): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->once())->method('cacheInvalidateTags')->with(['node_list', 'node:12']);

    $this->createContext($backend)->cacheInvalidateTags(new TableNode([['node_list'], ['node:12']]));
  }

  public function testInvalidateTagsRejectsAnEmptyTag(): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->expects($this->never())->method('cacheInvalidateTags');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The cache tag must not be empty.');

    $this->createContext($backend)->cacheInvalidateTags(new TableNode([['node_list'], ['']]));
  }

  /**
   * Tests that the page assertions read both page cache headers.
   *
   * @param array<string, string|array<int, string>> $headers
   *   The response headers.
   * @param bool $is_cacheable
   *   Whether the page is cacheable.
   * @param bool $is_served_from_cache
   *   Whether the page was served from the cache.
   * @param string $expected_headers
   *   The sentence every failure quotes the headers in.
   */
  #[DataProvider('dataProviderAssertPage')]
  public function testAssertPage(array $headers, bool $is_cacheable, bool $is_served_from_cache, string $expected_headers): void {
    $context = $this->createPageContext($headers);

    $this->assertSame($is_cacheable, $context->cacheIsPageCacheable());
    $this->assertSame($is_served_from_cache, $context->cacheIsPageServedFromCache());

    $expected = [
      'cacheAssertPageCacheable' => $is_cacheable ? NULL : 'The page "http://nginx:8080/news" is not cacheable, but it should be. ' . $expected_headers,
      'cacheAssertPageNotCacheable' => $is_cacheable ? 'The page "http://nginx:8080/news" is cacheable, but it should not be. ' . $expected_headers : NULL,
      'cacheAssertPageServedFromCache' => $is_served_from_cache ? NULL : 'The page "http://nginx:8080/news" was not served from the cache, but it should be. ' . $expected_headers,
      'cacheAssertPageNotServedFromCache' => $is_served_from_cache ? 'The page "http://nginx:8080/news" was served from the cache, but it should not be. ' . $expected_headers : NULL,
    ];

    foreach ($expected as $method => $expected_message) {
      $message = NULL;

      try {
        $context->{$method}();
      }
      catch (ExpectationException $exception) {
        $message = $exception->getMessage();
      }

      $this->assertSame($expected_message, $message, $method);
    }
  }

  public static function dataProviderAssertPage(): \Iterator {
    yield 'both caches miss' => [['X-Drupal-Cache' => 'MISS', 'X-Drupal-Dynamic-Cache' => 'MISS'], TRUE, FALSE, 'The header "X-Drupal-Cache" is "MISS" and the header "X-Drupal-Dynamic-Cache" is "MISS".'];
    yield 'the page cache hits' => [['X-Drupal-Cache' => 'HIT', 'X-Drupal-Dynamic-Cache' => 'MISS'], TRUE, TRUE, 'The header "X-Drupal-Cache" is "HIT" and the header "X-Drupal-Dynamic-Cache" is "MISS".'];
    yield 'only the dynamic page cache hits' => [['X-Drupal-Cache' => 'UNCACHEABLE (request policy)', 'X-Drupal-Dynamic-Cache' => 'HIT'], TRUE, TRUE, 'The header "X-Drupal-Cache" is "UNCACHEABLE (request policy)" and the header "X-Drupal-Dynamic-Cache" is "HIT".'];
    yield 'only the page cache stores the page' => [['X-Drupal-Cache' => 'MISS', 'X-Drupal-Dynamic-Cache' => 'UNCACHEABLE (poor cacheability)'], TRUE, FALSE, 'The header "X-Drupal-Cache" is "MISS" and the header "X-Drupal-Dynamic-Cache" is "UNCACHEABLE (poor cacheability)".'];
    yield 'no cache stores the page' => [['X-Drupal-Cache' => 'UNCACHEABLE (request policy)', 'X-Drupal-Dynamic-Cache' => 'UNCACHEABLE (poor cacheability)'], FALSE, FALSE, 'The header "X-Drupal-Cache" is "UNCACHEABLE (request policy)" and the header "X-Drupal-Dynamic-Cache" is "UNCACHEABLE (poor cacheability)".'];
    yield 'only the page cache header' => [['X-Drupal-Cache' => 'HIT'], TRUE, TRUE, 'The header "X-Drupal-Cache" is "HIT".'];
    yield 'control characters' => [['X-Drupal-Cache' => "UNCACHEABLE\e[2J\n(x)"], FALSE, FALSE, 'The header "X-Drupal-Cache" is "UNCACHEABLE [2J (x)".'];
    yield 'a long value' => [['X-Drupal-Cache' => str_repeat('x', 300)], FALSE, FALSE, 'The header "X-Drupal-Cache" is "' . str_repeat('x', 200) . '".'];
    yield 'only the dynamic page cache header' => [['x-drupal-dynamic-cache' => ['MISS']], TRUE, FALSE, 'The header "X-Drupal-Dynamic-Cache" is "MISS".'];
  }

  /**
   * Tests that every page assertion fails without a page cache header.
   *
   * @param string $method
   *   The step method.
   */
  #[DataProvider('dataProviderAssertPageFailsWithoutHeaders')]
  public function testAssertPageFailsWithoutHeaders(string $method): void {
    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The page "http://nginx:8080/news" has neither the header "X-Drupal-Cache" nor the header "X-Drupal-Dynamic-Cache". Check that the module "page_cache" or "dynamic_page_cache" is enabled, that the page answers a GET request and that no proxy removes the headers.');

    $this->createPageContext(['Content-Type' => 'text/html'])->{$method}();
  }

  public static function dataProviderAssertPageFailsWithoutHeaders(): \Iterator {
    yield 'cacheable' => ['cacheAssertPageCacheable'];
    yield 'not cacheable' => ['cacheAssertPageNotCacheable'];
    yield 'served from the cache' => ['cacheAssertPageServedFromCache'];
    yield 'not served from the cache' => ['cacheAssertPageNotServedFromCache'];
  }

  public function testRunCronFailsWhenCronDidNotRun(): void {
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('cronRun')->willReturn(FALSE);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Cron did not run. Another cron run may still hold the lock.');

    $this->createContext($backend)->cacheRunCron();
  }

  /**
   * Creates a context whose scenario lists the given backend.
   *
   * @param \DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface $backend
   *   The backend the scenario lists.
   * @param array<string, array<string, mixed>> $config
   *   The trait options, keyed by trait group.
   */
  protected function createContext(DrupalBackendInterface $backend, array $config = []): CacheTraitTestImplementation {
    $registry = new BackendRegistry(['drupal' => $backend]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new CacheTraitTestImplementation($config);
    $context->setBackendRegistry($registry);

    return $context;
  }

  /**
   * Creates a context whose browser is on a page with the given headers.
   *
   * @param array<string, string|array<int, string>> $headers
   *   The response headers.
   */
  protected function createPageContext(array $headers): CacheTraitTestImplementation {
    $driver = $this->createStub(DriverInterface::class);
    $driver->method('getResponseHeaders')->willReturn($headers);
    $driver->method('getCurrentUrl')->willReturn('http://nginx:8080/news');

    $mink = new Mink(['default' => new Session($driver)]);
    $mink->setDefaultSessionName('default');

    $context = new CacheTraitTestImplementation();
    $context->setMink($mink);

    return $context;
  }

}

/**
 * Test implementation of CacheTrait.
 */
class CacheTraitTestImplementation extends WebRawContext {

  use CacheTrait;

}
