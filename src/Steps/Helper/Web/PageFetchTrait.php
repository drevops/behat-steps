<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Symfony\Component\BrowserKit\Response;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * Requests pages as the scenario's visitor and reads how they respond.
 *
 * Every request goes through the detached client, so the page in the browser
 * stays where it was.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait PageFetchTrait {

  /**
   * How long a request can go without receiving data, in seconds.
   */
  protected const int PAGE_FETCH_TIMEOUT = 30;

  /**
   * Get a line for each path that responds with a status code out of a range.
   *
   * Every path is requested, and a redirect is not followed.
   *
   * @param array<int, string> $paths
   *   The paths or absolute URLs to request.
   * @param int $min
   *   The lowest expected status code.
   * @param int $max
   *   The highest expected status code.
   *
   * @return array<int, string>
   *   A sentence per failing path, naming the path and its response or why it
   *   can't be fetched, in the order of the paths.
   */
  public function pageFetchGetStatusFailures(array $paths, int $min, int $max): array {
    $failures = [];

    foreach ($paths as $path) {
      $failure = $this->pageFetchFindStatusFailure($path, $min, $max);

      if ($failure !== NULL) {
        $failures[] = $failure;
      }
    }

    return $failures;
  }

  /**
   * Find what is wrong with the status code a path responds with.
   *
   * @param string $path
   *   The path or absolute URL to request.
   * @param int $min
   *   The lowest expected status code.
   * @param int $max
   *   The highest expected status code.
   *
   * @return string|null
   *   A sentence naming the path and its response, or NULL when the status
   *   code is in the range.
   */
  protected function pageFetchFindStatusFailure(string $path, int $min, int $max): ?string {
    try {
      $response = $this->pageFetchRequest($path);
    }
    catch (\RuntimeException $exception) {
      return $exception->getMessage();
    }

    $status = $response->getStatusCode();

    if ($status >= $min && $status <= $max) {
      return NULL;
    }

    $location = $this->pageFetchFindRedirect($response, $path);

    if ($location !== NULL) {
      return sprintf('The path "%s" redirects to "%s" with the status code %d.', $path, $location, $status);
    }

    return sprintf('The path "%s" responds with the status code %d.', $path, $status);
  }

  /**
   * Fetch a path through the detached client, leaving the page untouched.
   *
   * @param string $path
   *   A path or an absolute URL.
   * @param int $max_redirects
   *   The most redirects to follow. By default the first response is returned.
   *
   * @return \Symfony\Component\BrowserKit\Response
   *   The response.
   *
   * @throws \RuntimeException
   *   When the request fails.
   */
  protected function pageFetchRequest(string $path, int $max_redirects = 0): Response {
    $browser = $this->httpDetachedClient(['timeout' => self::PAGE_FETCH_TIMEOUT]);
    // BrowserKit follows no redirect at -1, and throws on the first one at 0.
    $browser->setMaxRedirects($max_redirects > 0 ? $max_redirects : -1);

    try {
      $browser->request('GET', $this->locatePath($path));
    }
    catch (TransportExceptionInterface | \LogicException $exception) {
      // BrowserKit throws a logic exception past the redirect limit.
      throw new \RuntimeException(sprintf('Unable to fetch the path "%s": %s.', $path, rtrim($exception->getMessage(), '.')), 0, $exception);
    }

    return $browser->getInternalResponse();
  }

  /**
   * Find the URL a response redirects to.
   *
   * @param \Symfony\Component\BrowserKit\Response $response
   *   The response.
   * @param string $path
   *   The requested path or absolute URL, which a relative location resolves
   *   against.
   *
   * @return string|null
   *   The normalized absolute URL, or NULL when the response does not
   *   redirect.
   */
  protected function pageFetchFindRedirect(Response $response, string $path): ?string {
    $location = $response->getHeader('Location');
    $status = $response->getStatusCode();

    if ($status < 300 || $status >= 400 || !is_string($location) || $location === '') {
      return NULL;
    }

    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $location) === 1) {
      return $this->pageFetchNormalizeUrl($location);
    }

    $url = $this->pageFetchNormalizeUrl($this->locatePath($path));
    $origin = $this->pageFetchExtractOrigin($url);

    if (str_starts_with($location, '//')) {
      return $this->pageFetchNormalizeUrl(parse_url($url, PHP_URL_SCHEME) . ':' . $location);
    }

    if (str_starts_with($location, '#')) {
      return explode('#', $url)[0] . $location;
    }

    $base_path = (string) parse_url($url, PHP_URL_PATH);
    $path_length = strcspn($location, '?#');
    $location_path = substr($location, 0, $path_length);

    if ($location_path === '') {
      $location_path = $base_path;
    }
    elseif (!str_starts_with($location_path, '/')) {
      $location_path = substr($base_path, 0, (int) strrpos($base_path, '/') + 1) . $location_path;
    }

    return $origin . $this->pageFetchNormalizePath($location_path) . substr($location, $path_length);
  }

  /**
   * Resolve the `.` and `..` segments of an absolute path.
   *
   * @param string $path
   *   The path, starting with a slash.
   *
   * @return string
   *   The path without dot segments.
   */
  protected function pageFetchNormalizePath(string $path): string {
    $segments = [];
    $parts = explode('/', substr($path, 1));

    foreach ($parts as $part) {
      if ($part === '..') {
        array_pop($segments);
      }
      elseif ($part !== '.') {
        $segments[] = $part;
      }
    }

    // A path ending in a dot segment names a directory.
    if ($segments !== [] && in_array(end($parts), ['.', '..'], TRUE)) {
      $segments[] = '';
    }

    return '/' . implode('/', $segments);
  }

  /**
   * Normalize an absolute URL for comparison.
   *
   * The scheme and the host take lower case, credentials and a default port
   * are dropped, and an empty path becomes `/`.
   *
   * @param string $url
   *   The absolute URL.
   *
   * @return string
   *   The normalized URL, or the URL unchanged when it names no host.
   */
  protected function pageFetchNormalizeUrl(string $url): string {
    $parts = parse_url($url);

    if ($parts === FALSE || !isset($parts['scheme'], $parts['host'])) {
      return $url;
    }

    $scheme = strtolower($parts['scheme']);
    $default_port = ['http' => 80, 'https' => 443][$scheme] ?? NULL;
    $port = isset($parts['port']) && $parts['port'] !== $default_port ? ':' . $parts['port'] : '';
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

    return $scheme . '://' . strtolower($parts['host']) . $port . ($parts['path'] ?? '/') . $query . $fragment;
  }

  /**
   * Extract the scheme, host and port of a normalized URL.
   *
   * @param string $url
   *   The normalized absolute URL.
   *
   * @return string
   *   The origin, without a trailing slash.
   */
  protected function pageFetchExtractOrigin(string $url): string {
    return (string) preg_replace('#^([a-z][a-z0-9+.-]*://[^/?\#]+).*$#s', '$1', $url);
  }

}
