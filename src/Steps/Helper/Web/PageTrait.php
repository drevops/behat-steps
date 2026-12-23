<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Element\NodeElement;

/**
 * Reads the path and the visible elements of the page in the browser.
 *
 * @phpstan-require-extends \Behat\MinkExtension\Context\RawMinkContext
 */
trait PageTrait {

  /**
   * Find the first visible element on the page matching a CSS selector.
   *
   * @param string $selector
   *   The CSS selector.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The first visible element, or NULL when no matching element is visible.
   */
  public function pageFindVisibleElement(string $selector): ?NodeElement {
    foreach ($this->getSession()->getPage()->findAll('css', $selector) as $element) {
      if ($element->isVisible()) {
        return $element;
      }
    }

    return NULL;
  }

  /**
   * Get the path of the page's URL.
   *
   * @return string
   *   The path, or an empty string when the URL carries none.
   *
   * @throws \RuntimeException
   *   When the session holds no URL, or the URL cannot be parsed.
   */
  public function pageGetPath(): string {
    $url = $this->getSession()->getCurrentUrl();

    if ($url === '') {
      throw new \RuntimeException('Current path is empty.');
    }

    $path = parse_url($url, PHP_URL_PATH);

    if ($path === FALSE) {
      throw new \RuntimeException('Current path is not a valid URL.');
    }

    return (string) $path;
  }

  /**
   * Check whether the page's URL is at a path.
   *
   * "<front>" and "/" both name the front page, and a leading slash is
   * optional on either side.
   *
   * @param string $path
   *   The path to compare the URL's path against.
   *
   * @return bool
   *   TRUE when the URL is at the path.
   */
  public function pageIsAtPath(string $path): bool {
    return $this->pageIsSamePath($this->pageGetPath(), $path);
  }

  /**
   * Check whether 2 paths name the same page.
   *
   * @param string $current_path
   *   The path of a URL, empty for a URL without one.
   * @param string $path
   *   The path to compare it against.
   *
   * @return bool
   *   TRUE when both paths name the same page.
   */
  protected function pageIsSamePath(string $current_path, string $path): bool {
    $normalized_current_path = ($current_path === '' || $current_path === '/') ? '<front>' : $current_path;
    $normalized_path = ($path === '/' || $path === '<front>') ? '<front>' : $path;

    return ltrim($normalized_current_path, '/') === ltrim($normalized_path, '/');
  }

}
