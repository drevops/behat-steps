<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * Reads the pages an XML sitemap or a sitemap index lists.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait SitemapTrait {

  /**
   * Most sitemaps to fetch while following a sitemap index.
   */
  protected const int SITEMAP_FETCH_LIMIT = 1000;

  /**
   * Return the paths of the pages a sitemap lists.
   *
   * The sitemap is fetched as the scenario's visitor, with the session's
   * cookies and the site's basic-auth credentials. A sitemap index is
   * followed to every sitemap it lists, and a sitemap is never returned as a
   * page.
   *
   * Each location keeps its path and query string and drops its scheme, host
   * and fragment, so it resolves against the base URL. The path of the base
   * URL is dropped from a location that starts with it. Paths are
   * de-duplicated in sitemap order, filtered by depth, then cut to the limit.
   * No further sitemap is fetched once the limit is reached.
   *
   * @param string $path
   *   Path or absolute URL of the sitemap.
   * @param int|null $max_depth
   *   Deepest path depth to keep, where `/` is 0 and `/about` is 1, or NULL
   *   for every depth.
   * @param int|null $limit
   *   Most paths to return, or NULL for every path.
   *
   * @return array<int, string>
   *   Page paths, in sitemap order.
   *
   * @throws \RuntimeException
   *   When a sitemap can't be fetched or read, it lists no page to keep, or it
   *   leads to more than 1000 sitemaps.
   */
  public function sitemapGetPaths(string $path, ?int $max_depth = NULL, ?int $limit = NULL): array {
    $paths = [];
    $pending = [$path];
    $visited = [];

    while ($pending !== []) {
      $sitemap = array_shift($pending);

      // An index that lists itself, directly or through another index, is
      // read once.
      if (isset($visited[$sitemap])) {
        continue;
      }

      if (count($visited) >= static::SITEMAP_FETCH_LIMIT) {
        throw new \RuntimeException(sprintf('The sitemap "%s" leads to more than %d sitemaps.', $path, static::SITEMAP_FETCH_LIMIT));
      }

      $visited[$sitemap] = TRUE;
      $parsed = $this->sitemapParse($this->sitemapFetch($sitemap), $sitemap);

      if ($parsed['is_index']) {
        $pending = [...$pending, ...$parsed['locations']];
        continue;
      }

      $paths = $this->sitemapFilterPaths([...$paths, ...$parsed['locations']], $max_depth, $limit);

      if ($limit !== NULL && count($paths) >= $limit) {
        break;
      }
    }

    if ($paths === []) {
      throw new \RuntimeException($max_depth === NULL ? sprintf('The sitemap "%s" lists no pages.', $path) : sprintf('The sitemap "%s" lists no pages with a path depth of at most %d.', $path, $max_depth));
    }

    return $paths;
  }

  /**
   * Fetch a sitemap through the detached HTTP client.
   *
   * @param string $path
   *   Path or absolute URL of the sitemap.
   *
   * @return string
   *   The response body.
   *
   * @throws \RuntimeException
   *   When the request fails or the response status is 400 or above.
   */
  protected function sitemapFetch(string $path): string {
    $browser = $this->httpDetachedClient();
    $browser->setMaxRedirects(10);

    try {
      $browser->request('GET', $this->locatePath($path));
    }
    catch (TransportExceptionInterface $exception) {
      throw new \RuntimeException(sprintf('Unable to fetch the sitemap "%s": %s.', $path, $exception->getMessage()), 0, $exception);
    }

    $response = $browser->getInternalResponse();

    if ($response->getStatusCode() >= 400) {
      throw new \RuntimeException(sprintf('The sitemap "%s" returned HTTP status %d.', $path, $response->getStatusCode()));
    }

    return $response->getContent();
  }

  /**
   * Parse a sitemap or a sitemap index into the paths it lists.
   *
   * Only `loc` elements in the root element's namespace are read, so the
   * `image:loc` and `video:loc` of sitemap extensions are ignored.
   *
   * @param string $xml
   *   The sitemap document.
   * @param string $path
   *   Path of the sitemap, for failure messages.
   *
   * @return array{is_index: bool, locations: array<int, string>}
   *   Whether the document is a sitemap index, and the path of each page or
   *   sitemap it lists.
   *
   * @throws \RuntimeException
   *   When the document isn't XML, or its root is neither `urlset` nor
   *   `sitemapindex`.
   */
  protected function sitemapParse(string $xml, string $path): array {
    $document = new \DOMDocument();
    $previous = libxml_use_internal_errors(TRUE);
    $is_loaded = trim($xml) !== '' && $document->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $document->documentElement;

    if (!$is_loaded || !$root instanceof \DOMElement) {
      throw new \RuntimeException(sprintf('The sitemap "%s" is not valid XML.', $path));
    }

    $entries = ['urlset' => 'url', 'sitemapindex' => 'sitemap'];

    if (!isset($entries[$root->localName])) {
      throw new \RuntimeException(sprintf('The sitemap "%s" has the root element "%s", but it should be "urlset" or "sitemapindex".', $path, $root->localName));
    }

    $xpath = new \DOMXPath($document);
    $prefix = '';

    if ($root->namespaceURI !== NULL) {
      $xpath->registerNamespace('sitemap', $root->namespaceURI);
      $prefix = 'sitemap:';
    }

    $locations = [];

    foreach ($xpath->query(sprintf('/%1$s%2$s/%1$s%3$s/%1$sloc', $prefix, $root->localName, $entries[$root->localName])) ?: [] as $node) {
      $location = $this->sitemapExtractPath(trim((string) $node->nodeValue));

      if ($location !== NULL) {
        $locations[] = $location;
      }
    }

    return ['is_index' => $root->localName === 'sitemapindex', 'locations' => $locations];
  }

  /**
   * Extract the path and query string from a sitemap location.
   *
   * The path is relative to the base URL, so a location under the path of the
   * base URL loses that prefix.
   *
   * @param string $location
   *   The text of a `loc` element.
   *
   * @return string|null
   *   The path with its query string, or NULL for an empty or malformed
   *   location.
   */
  protected function sitemapExtractPath(string $location): ?string {
    $parts = $location === '' ? FALSE : parse_url($location);

    if ($parts === FALSE) {
      return NULL;
    }

    $path = '/' . ltrim($parts['path'] ?? '', '/');
    $prefix = rtrim((string) parse_url((string) $this->getMinkParameter('base_url'), PHP_URL_PATH), '/');

    if ($prefix !== '' && str_starts_with($path . '/', $prefix . '/')) {
      $path = '/' . ltrim(substr($path, strlen($prefix)), '/');
    }

    return isset($parts['query']) ? $path . '?' . $parts['query'] : $path;
  }

  /**
   * De-duplicate sitemap paths, filter them by depth and cut them to a limit.
   *
   * @param array<int, string> $paths
   *   Paths in sitemap order.
   * @param int|null $max_depth
   *   Deepest path depth to keep, or NULL for every depth.
   * @param int|null $limit
   *   Most paths to return, or NULL for every path.
   *
   * @return array<int, string>
   *   The kept paths, in sitemap order.
   */
  protected function sitemapFilterPaths(array $paths, ?int $max_depth, ?int $limit): array {
    $filtered = [];

    foreach (array_unique($paths) as $path) {
      if ($max_depth !== NULL && $this->sitemapGetPathDepth($path) > $max_depth) {
        continue;
      }

      $filtered[] = $path;
    }

    return $limit === NULL ? $filtered : array_slice($filtered, 0, max(0, $limit));
  }

  /**
   * Return the number of non-empty segments in the path of a URL.
   *
   * @param string $path
   *   A path, with or without a query string.
   *
   * @return int
   *   0 for `/`, 1 for `/about` and `/about/`, 2 for `/about/team`.
   */
  protected function sitemapGetPathDepth(string $path): int {
    $segments = explode('/', (string) parse_url($path, PHP_URL_PATH));

    return count(array_filter($segments, static fn(string $segment): bool => $segment !== ''));
  }

}
