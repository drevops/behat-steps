<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Then;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\PageFetchTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\RobotsTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SitemapTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Check a site for broken pages, redirects, crawler rules and images.
 *
 * - Assert the status code of every page in a sitemap.
 * - Assert where a path redirects and with which status code.
 * - Assert whether `robots.txt` allows or blocks a path for a crawler.
 * - Assert that every image on the page loaded, lazy images included.
 *
 * The sitemap, redirect and `robots.txt` steps send their own requests as the
 * scenario's visitor, so the page in the browser stays where it was. The image
 * step needs a browser driver that runs JavaScript.
 *
 * @title Page health
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait PageHealthTrait {

  use PageFetchTrait;
  use RobotsTrait;
  use SitemapTrait;
  use StringTrait;

  /**
   * Script collecting the images that are not loaded into a global variable.
   *
   * It takes the longest time to wait, in milliseconds. A lazy image without
   * a rendered box is left out, because the browser never requests it.
   */
  protected const string PAGE_HEALTH_IMAGES_SCRIPT = <<<'JS'
    (function (timeout) {
      var deadline = Date.now() + timeout;
      var left = window.pageXOffset;
      var top = window.pageYOffset;
      var visited = [];
      window.behatStepsUnloadedImages = null;

      function images() {
        return Array.prototype.slice.call(document.images);
      }
      function isRendered(image) {
        return image.getClientRects().length > 0;
      }
      function hasSource(image) {
        return Boolean(image.currentSrc) || image.hasAttribute('src') || image.hasAttribute('srcset');
      }
      function isPending(image) {
        if (!hasSource(image)) {
          return isRendered(image);
        }
        return !image.complete && (image.loading !== 'lazy' || isRendered(image));
      }
      function isBroken(image) {
        return hasSource(image) && image.complete && image.naturalWidth === 0;
      }
      function report(image) {
        return {
          source: hasSource(image) ? image.currentSrc || image.getAttribute('src') || image.getAttribute('srcset') : '',
          markup: image.outerHTML,
          broken: isBroken(image)
        };
      }
      function settle() {
        if (images().some(isPending) && Date.now() < deadline) {
          setTimeout(settle, 100);
          return;
        }
        window.scrollTo({left: left, top: top, behavior: 'instant'});
        window.behatStepsUnloadedImages = images().filter(function (image) {
          return isPending(image) || isBroken(image);
        }).map(report);
      }
      function scroll() {
        var next = images().filter(function (image) {
          return visited.indexOf(image) === -1;
        })[0];
        if (!next || Date.now() >= deadline) {
          settle();
          return;
        }
        visited.push(next);
        next.scrollIntoView({behavior: 'instant', block: 'center', inline: 'center'});
        setTimeout(scroll, 50);
      }
      scroll();
    }(%d));
    JS;

  /**
   * Assert that every page in a sitemap responds with a status code.
   *
   * A sitemap index is followed to every sitemap it lists. Each page's path is
   * resolved against the base URL, whatever host the sitemap names. Every page
   * is requested before the step fails, and a redirect is not followed.
   *
   * @code
   * Then the pages in the sitemap "/sitemap.xml" should respond with the status code 200
   * @endcode
   *
   * @actor:system
   */
  #[Then('the pages in the sitemap :path should respond with the status code :code')]
  public function pageHealthAssertSitemapStatusCodeEquals(string $path, string $code): void {
    $code = $this->stringParseInteger($code, 'status code', 100);

    $this->pageHealthAssertStatusCodeEquals($this->sitemapGetPaths($path), $code);
  }

  /**
   * Assert that a number of pages in a sitemap respond with a status code.
   *
   * The pages are taken in sitemap order.
   *
   * @code
   * Then the pages in the sitemap "/sitemap.xml" with a limit of 50 pages should respond with the status code 200
   * @endcode
   *
   * @actor:system
   */
  #[Then('the pages in the sitemap :path with a limit of :count page(s) should respond with the status code :code')]
  public function pageHealthAssertSitemapStatusCodeEqualsWithLimit(string $path, string $count, string $code): void {
    $limit = $this->stringParseInteger($count, 'count', 1);
    $code = $this->stringParseInteger($code, 'status code', 100);

    $this->pageHealthAssertStatusCodeEquals($this->sitemapGetPaths($path, NULL, $limit), $code);
  }

  /**
   * Assert that a path redirects to a destination with a status code.
   *
   * Only the first redirect is read, so a chain fails unless its first hop is
   * the destination. The destination is a path or an absolute URL, and its
   * query string and trailing slash count.
   *
   * @code
   * Then the path "/old-page" should redirect to "/new-page" with the status code 301
   * Then the path "/promo" should redirect to "https://example.com/promo" with the status code 302
   * @endcode
   *
   * @actor:system
   */
  #[Then('the path :path should redirect to :destination with the status code :code')]
  public function pageHealthAssertRedirectEquals(string $path, string $destination, string $code): void {
    $code = $this->stringParseInteger($code, 'status code', 300);
    $response = $this->pageFetchRequest($path);
    $location = $this->pageFetchFindRedirect($response, $path);

    if ($location === NULL) {
      throw new ExpectationException(sprintf('The path "%s" responds with the status code %d and does not redirect, but it should redirect to "%s" with the status code %d.', $path, $response->getStatusCode(), $destination, $code), $this->getSession()->getDriver());
    }

    if ($location !== $this->pageFetchNormalizeUrl($this->locatePath($destination)) || $response->getStatusCode() !== $code) {
      throw new ExpectationException(sprintf('The path "%s" redirects to "%s" with the status code %d, but it should redirect to "%s" with the status code %d.', $path, $location, $response->getStatusCode(), $destination, $code), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that `robots.txt` allows a path for a crawler.
   *
   * The rules are read as RFC 9309 defines them. The crawler is named by its
   * product token, and the `*` rules apply when no group names it.
   *
   * @code
   * Then the path "/about" should be allowed for the crawler "Googlebot"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the path :path should be allowed for the crawler :name')]
  public function pageHealthAssertPathAllowed(string $path, string $name): void {
    $access = $this->pageHealthGetCrawlerAccess($path, $name);

    if (!$access['is_allowed']) {
      throw new ExpectationException(sprintf('The path "%s" is blocked for the crawler "%s" because %s, but it should be allowed.', $path, $name, $access['reason']), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that `robots.txt` blocks a path for a crawler.
   *
   * @code
   * Then the path "/admin/" should be blocked for the crawler "Googlebot"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the path :path should be blocked for the crawler :name')]
  public function pageHealthAssertPathBlocked(string $path, string $name): void {
    $access = $this->pageHealthGetCrawlerAccess($path, $name);

    if ($access['is_allowed']) {
      throw new ExpectationException(sprintf('The path "%s" is allowed for the crawler "%s" because %s, but it should be blocked.', $path, $name, $access['reason']), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that every image on the page is loaded.
   *
   * Each `img` element is scrolled into view, so a lazy image loads, and the
   * page then returns to where it was. A hidden lazy image is left out,
   * because the browser never requests it. A page without images passes.
   *
   * @code
   * Then all images on the page should be loaded
   * @endcode
   *
   * @actor:system
   */
  #[Then('all images on the page should be loaded')]
  public function pageHealthAssertImagesLoaded(): void {
    $images = $this->pageHealthGetUnloadedImages($this->pageHealthGetImageTimeout());

    if ($images !== []) {
      throw new ExpectationException('The following images on the page are not loaded, but they should be:' . PHP_EOL . implode(PHP_EOL, $images), $this->getSession()->getDriver());
    }
  }

  /**
   * Return the longest time to wait for the images on the page, in seconds.
   *
   * Default: 10.
   */
  public function pageHealthGetImageTimeout(): int {
    return $this->getOptionInt('page_health', 'image_timeout');
  }

  /**
   * Assert that every path responds with a status code.
   *
   * Every path is requested before the assertion fails.
   *
   * @param array<int, string> $paths
   *   The paths to request.
   * @param int $code
   *   The expected status code.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a path responds with another status code or can't be fetched.
   */
  public function pageHealthAssertStatusCodeEquals(array $paths, int $code): void {
    $failures = $this->pageFetchGetStatusFailures($paths, $code, $code);

    if ($failures !== []) {
      throw new ExpectationException(sprintf('%d of %d pages do not respond with the status code %d, but they should:', count($failures), count($paths), $code) . PHP_EOL . '  ' . implode(PHP_EOL . '  ', $failures), $this->getSession()->getDriver());
    }
  }

  /**
   * Get whether `robots.txt` allows a path for a crawler, and why.
   *
   * The file is read from the root of the host the path resolves to. A status
   * code from 400 to 499 means the site has no rules, so every path is
   * allowed.
   *
   * @param string $path
   *   A path or an absolute URL.
   * @param string $name
   *   The product token of the crawler.
   *
   * @return array{is_allowed: bool, reason: string}
   *   Whether the path is allowed, and a clause saying what decided it.
   *
   * @throws \RuntimeException
   *   When the file can't be fetched or the site fails to serve it.
   */
  public function pageHealthGetCrawlerAccess(string $path, string $name): array {
    $url = $this->pageFetchNormalizeUrl($this->locatePath($path));
    $origin = $this->pageFetchExtractOrigin($url);
    $robots_url = $origin . '/robots.txt';
    $response = $this->pageFetchRequest($robots_url, 5);
    $status = $response->getStatusCode();

    if ($status >= 500 || ($status >= 300 && $status < 400)) {
      throw new \RuntimeException(sprintf('The file "%s" returned HTTP status %d.', $robots_url, $status));
    }

    if ($status >= 400) {
      return ['is_allowed' => TRUE, 'reason' => sprintf('the file "%s" returned HTTP status %d', $robots_url, $status)];
    }

    $rule = $this->robotsFindRule($response->getContent(), $name, explode('#', substr($url, strlen($origin)))[0]);

    if ($rule === NULL) {
      return ['is_allowed' => TRUE, 'reason' => sprintf('no rule in the file "%s" applies to it', $robots_url)];
    }

    $reason = sprintf('the rule "%s: %s" in the file "%s" matches it', $rule['is_allowed'] ? 'Allow' : 'Disallow', $rule['pattern'], $robots_url);

    return ['is_allowed' => $rule['is_allowed'], 'reason' => $reason];
  }

  /**
   * Get a line for each image on the page that is not loaded.
   *
   * @param int $seconds
   *   The longest time to wait for the images, in seconds.
   *
   * @return array<int, string>
   *   A line per source, naming it and saying what went wrong, in page order.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \RuntimeException
   *   When the page doesn't report its images.
   */
  public function pageHealthGetUnloadedImages(int $seconds): array {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    $session = $this->getSession();
    $session->executeScript(sprintf(self::PAGE_HEALTH_IMAGES_SCRIPT, $seconds * 1000));

    // The script stops by itself at the timeout, so the wait outlasts it.
    $session->wait(($seconds + 5) * 1000, 'Array.isArray(window.behatStepsUnloadedImages)');

    $images = json_decode((string) $session->evaluateScript('return JSON.stringify(window.behatStepsUnloadedImages);'), TRUE);

    if (!is_array($images)) {
      throw new \RuntimeException(sprintf('The page did not report its images within %d seconds.', $seconds + 5));
    }

    $lines = [];

    foreach ($images as $image) {
      $lines[] = $this->pageHealthFormatImage($image['source'], $image['markup'], $image['broken'], $seconds);
    }

    return array_values(array_unique($lines));
  }

  /**
   * Format a line for an image that is not loaded.
   *
   * @param string $source
   *   The source of the image, empty when it has none.
   * @param string $markup
   *   The markup of the image.
   * @param bool $is_broken
   *   Whether the source failed, rather than still loading.
   * @param int $seconds
   *   How long the image had to load, in seconds.
   *
   * @return string
   *   The line.
   */
  protected function pageHealthFormatImage(string $source, string $markup, bool $is_broken, int $seconds): string {
    if ($source === '') {
      return sprintf('  The image %s has no source.', mb_strimwidth($markup, 0, 160, '...'));
    }

    // An inline source holds the whole image.
    $source = mb_strimwidth($source, 0, 255, '...');

    return $is_broken ? sprintf('  The source "%s" failed to load.', $source) : sprintf('  The source "%s" did not load within %d second%s.', $source, $seconds, $seconds === 1 ? '' : 's');
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function pageHealthConfigSchema(): array {
    return [
      new Option('image_timeout', default: 10, description: 'The longest time, in seconds, `all images on the page should be loaded` waits for the images on the page to load, counted from the first image it scrolls to.'),
    ];
  }

}
