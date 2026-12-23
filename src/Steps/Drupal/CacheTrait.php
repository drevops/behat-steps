<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Backend\Capability\CacheCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\CronCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite;
use DrevOps\BehatSteps\Steps\Helper\Drupal\StaticCacheTrait;

/**
 * Invalidate Drupal caches, check page caching and run cron.
 *
 * - Clear every cache bin, or target a single path, a path pattern, or the
 *   render cache.
 * - Invalidate cache tags.
 * - Assert that a page is cacheable, and that it came from the cache.
 * - Run cron, which also flushes the caches cron itself invalidates.
 *
 * The page assertions read the `X-Drupal-Cache` header of the internal page
 * cache, which serves anonymous visitors, and the `X-Drupal-Dynamic-Cache`
 * header of the dynamic page cache, which serves logged-in users too. They
 * need a browser driver that can read response headers. The headers of a CDN
 * or a reverse proxy are not read.
 *
 * @title Caches and cron
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait CacheTrait {

  use StaticCacheTrait;

  /**
   * The headers the page caches report their result in.
   */
  protected const array CACHE_PAGE_HEADERS = ['X-Drupal-Cache', 'X-Drupal-Dynamic-Cache'];

  /**
   * Clear every cache bin.
   *
   * @code
   * Given the cache has been cleared
   * @endcode
   *
   * @actor:system
   */
  #[Given('the cache has been cleared')]
  public function cacheClearAll(): void {
    $this->backendFor(CacheCapabilityInterface::class)->cacheClear();
  }

  /**
   * Clear the static caches.
   *
   * Clears the caches the Behat process keeps in memory, such as the entities
   * and the config it loaded. An entity changed by another process, such as a
   * shell command or an HTTP request, then reads as it is stored. The Drush
   * steps clear them after every command on their own.
   *
   * @code
   * Given the static caches have been cleared
   * @endcode
   *
   * @actor:system
   */
  #[Given('the static caches have been cleared')]
  public function cacheClearStatic(): void {
    // staticCacheClear() clears only resolved backends, so resolve 1 first
    // and fail when no backend has the cache capability.
    $this->backendFor(CacheCapabilityInterface::class);

    $this->staticCacheClear();
  }

  /**
   * Clear the page cache for a single path.
   *
   * Deletes the internal page cache entries for the path on any host, with
   * any query string and in any request format. Entries for other paths stay
   * cached.
   *
   * A page cache bin stored outside the database cannot list its entries, so
   * it is emptied whole.
   *
   * @code
   * Given the page cache for the path "/about" has been cleared
   * @endcode
   *
   * @actor:system
   */
  #[Given('the page cache for the path :path has been cleared')]
  public function cacheClearPagePath(string $path): void {
    $this->cacheDeletePagePath($path);
  }

  /**
   * Clear the page cache for all paths matching a glob-style pattern.
   *
   * The pattern matches the whole path, and `*` is its only wildcard. `*`
   * matches any run of characters, including `/`, so "/news*" matches "/news"
   * and "/news/1" but not "/archive/news".
   *
   * Entries are deleted on any host, with any query string and in any request
   * format. A page cache bin stored outside the database cannot list its
   * entries, so it is emptied whole.
   *
   * @code
   * Given the page cache for the paths matching "/news*" has been cleared
   * @endcode
   *
   * @actor:system
   */
  #[Given('the page cache for the paths matching :path_pattern has been cleared')]
  public function cacheClearPagePathWildcard(string $path_pattern): void {
    $this->cacheDeletePagePath($path_pattern, TRUE);
  }

  /**
   * Clear the render cache.
   *
   * @code
   * Given the render cache has been cleared
   * @endcode
   *
   * @actor:system
   */
  #[Given('the render cache has been cleared')]
  public function cacheClearRender(): void {
    $backend = $this->backendFor(CacheCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $backend->cacheClearBin('render');
  }

  /**
   * Invalidate cache tags.
   *
   * Every cached page and page fragment that carries 1 of the tags is built
   * again on its next request.
   *
   * @code
   * Given the following cache tags have been invalidated:
   *   | node_list |
   *   | node:12   |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following cache tags have been invalidated:')]
  public function cacheInvalidateTags(TableNode $tags_table): void {
    $backend = $this->backendFor(CacheCapabilityInterface::class);
    $tags = $tags_table->getColumn(0);

    if (in_array('', $tags, TRUE)) {
      throw new \RuntimeException('The cache tag must not be empty.');
    }

    $backend->cacheInvalidateTags($tags);
  }

  /**
   * Run cron.
   *
   * @code
   * When cron runs
   * @endcode
   *
   * @actor:system
   */
  #[When('cron runs')]
  public function cacheRunCron(): void {
    if (!$this->backendFor(CronCapabilityInterface::class)->cronRun()) {
      throw new \RuntimeException('Cron did not run. Another cron run may still hold the lock.');
    }
  }

  /**
   * Assert that the page is cacheable.
   *
   * A page passes when the internal page cache or the dynamic page cache
   * stored it or served it, so a page built for this request passes too.
   *
   * @code
   * Then the page should be cacheable
   * @endcode
   *
   * @actor:system
   */
  #[Then('the page should be cacheable')]
  public function cacheAssertPageCacheable(): void {
    if (!$this->cacheIsPageCacheable()) {
      throw new ExpectationException(sprintf('The page "%s" is not cacheable, but it should be. %s', $this->getSession()->getCurrentUrl(), $this->cacheFormatPageHeaders()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the page is not cacheable.
   *
   * A page passes when neither the internal page cache nor the dynamic page
   * cache stored it or served it.
   *
   * @code
   * Then the page should not be cacheable
   * @endcode
   *
   * @actor:system
   */
  #[Then('the page should not be cacheable')]
  public function cacheAssertPageNotCacheable(): void {
    if ($this->cacheIsPageCacheable()) {
      throw new ExpectationException(sprintf('The page "%s" is cacheable, but it should not be. %s', $this->getSession()->getCurrentUrl(), $this->cacheFormatPageHeaders()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the page was served from the cache.
   *
   * A page passes when the internal page cache or the dynamic page cache
   * served it. A cacheable page built for this request fails.
   *
   * @code
   * Then the page should be served from the cache
   * @endcode
   *
   * @actor:system
   */
  #[Then('the page should be served from the cache')]
  public function cacheAssertPageServedFromCache(): void {
    if (!$this->cacheIsPageServedFromCache()) {
      throw new ExpectationException(sprintf('The page "%s" was not served from the cache, but it should be. %s', $this->getSession()->getCurrentUrl(), $this->cacheFormatPageHeaders()), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the page was not served from the cache.
   *
   * A page passes when neither the internal page cache nor the dynamic page
   * cache served it.
   *
   * @code
   * Then the page should not be served from the cache
   * @endcode
   *
   * @actor:system
   */
  #[Then('the page should not be served from the cache')]
  public function cacheAssertPageNotServedFromCache(): void {
    if ($this->cacheIsPageServedFromCache()) {
      throw new ExpectationException(sprintf('The page "%s" was served from the cache, but it should not be. %s', $this->getSession()->getCurrentUrl(), $this->cacheFormatPageHeaders()), $this->getSession()->getDriver());
    }
  }

  /**
   * Check whether the internal or the dynamic page cache can hold the page.
   *
   * @return bool
   *   TRUE when either cache reports a hit or a miss.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the response has neither page cache header.
   */
  public function cacheIsPageCacheable(): bool {
    return array_intersect($this->cacheGetPageHeaders(), ['HIT', 'MISS']) !== [];
  }

  /**
   * Check whether the internal or the dynamic page cache served the page.
   *
   * @return bool
   *   TRUE when either cache reports a hit.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the response has neither page cache header.
   */
  public function cacheIsPageServedFromCache(): bool {
    return in_array('HIT', $this->cacheGetPageHeaders(), TRUE);
  }

  /**
   * Get the page cache headers of the response.
   *
   * @return non-empty-array<string, string>
   *   The value of each header the response has, keyed by header name.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the response has neither header.
   */
  public function cacheGetPageHeaders(): array {
    $headers = [];

    foreach (static::CACHE_PAGE_HEADERS as $name) {
      $value = $this->getSession()->getResponseHeader($name);

      if ($value !== NULL) {
        $headers[$name] = $value;
      }
    }

    if ($headers === []) {
      throw new ExpectationException(sprintf('The page "%s" has neither the header "X-Drupal-Cache" nor the header "X-Drupal-Dynamic-Cache". Check that the module "page_cache" or "dynamic_page_cache" is enabled, that the page answers a GET request and that no proxy removes the headers.', $this->getSession()->getCurrentUrl()), $this->getSession()->getDriver());
    }

    return $headers;
  }

  /**
   * Format the page cache headers of the response for a failure message.
   */
  protected function cacheFormatPageHeaders(): string {
    $lines = [];

    foreach ($this->cacheGetPageHeaders() as $name => $value) {
      // The site sends the value, so drop the control characters that could
      // alter the terminal output.
      $printable = trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub($value, 'UTF-8')));
      $lines[] = sprintf('the header "%s" is "%s"', $name, mb_substr($printable, 0, 200));
    }

    return ucfirst(implode(' and ', $lines)) . '.';
  }

  /**
   * Get the cache bin used for the page cache.
   */
  public function cacheGetPageCacheBin(): string {
    return $this->getOptionString('cache', 'page_cache_bin');
  }

  /**
   * Delete the internal page cache entries stored for a path.
   *
   * The path is compared with the whole path of each cached URL, on any host,
   * with any query string and in any request format.
   *
   * Only a bin on the database backend can list its entries, so a bin on any
   * other backend is emptied whole. A bin is also emptied whole on a backend
   * that reaches the site from outside its process.
   *
   * @param string $path
   *   The path, starting with '/'.
   * @param bool $is_pattern
   *   Whether '*' in the path matches any run of characters, including '/'.
   *
   * @throws \RuntimeException
   *   When the path is empty, has no leading slash, carries a query string or
   *   a fragment, or when the page cache bin does not exist. Enable the
   *   `page_cache` module or set the `cache.page_cache_bin` option for the
   *   bin.
   */
  public function cacheDeletePagePath(string $path, bool $is_pattern = FALSE): void {
    $backend = $this->backendFor(CacheCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $noun = $is_pattern ? 'path pattern' : 'path';

    if ($path === '') {
      throw new \RuntimeException(sprintf('The %s must not be empty.', $noun));
    }

    if (!str_starts_with($path, '/')) {
      throw new \RuntimeException(sprintf('The %s "%s" must start with a leading slash.', $noun, $path));
    }

    // A cached URL's path never holds '?' or '#', so such a path matches
    // nothing.
    if (strpbrk($path, '?#') !== FALSE) {
      throw new \RuntimeException(sprintf('The %s "%s" must not contain a query string or a fragment.', $noun, $path));
    }

    $backend->cacheDeletePagePath($this->cacheGetPageCacheBin(), $path, $is_pattern);
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function cacheConfigSchema(): array {
    return [
      new Option('page_cache_bin', default: 'page', description: "The cache bin that holds Drupal's internal page cache, which the steps clearing the page cache for a path delete entries from. The Drush backend empties the whole bin."),
    ];
  }

  /**
   * Declares the prerequisites this trait asserts.
   *
   * The clear-all and static cache steps resolve the same capability
   * themselves and the cron step the cron capability, so only the page and
   * render cache steps check.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite>
   *   The prerequisites this trait declares.
   */
  protected function cachePrerequisites(): array {
    return [
      Prerequisite::capability(CacheCapabilityInterface::class),
    ];
  }

}
