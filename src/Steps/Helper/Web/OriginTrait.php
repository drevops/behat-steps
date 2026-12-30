<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Exception\DriverException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Browser\Capability\RequestHeaderCapabilityInterface;
use DrevOps\BehatSteps\Extension\Http\SiteUrl;

/**
 * Reads the origin of the open page and returns to an origin at teardown.
 *
 * An origin is the scheme, host and port of a URL. A browser keeps cookies
 * and storage per site, so state set on one is reachable only from its pages.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait OriginTrait {

  /**
   * Get the origin of the open page.
   *
   * @return string
   *   The origin, such as 'https://example.com:8080'.
   *
   * @throws \RuntimeException
   *   When no page of a website is open.
   */
  public function originGet(): string {
    $origin = $this->originFind();

    if ($origin === NULL) {
      throw new \RuntimeException('The browser has no page of a website open. Visit a page before this step.');
    }

    return $origin;
  }

  /**
   * Find the origin of the open page.
   *
   * @return string|null
   *   The origin, or NULL when no page of a website is open.
   */
  public function originFind(): ?string {
    try {
      $url = $this->getSession()->getCurrentUrl();
    }
    catch (DriverException) {
      // A BrowserKit session throws until it has opened a page.
      return NULL;
    }

    // A URL can carry credentials, and an origin appears in failure messages.
    return preg_match('#^(https?://)(?:[^/?\#]*@)?([^/?\#]+)#i', $url, $matches) === 1 ? strtolower($matches[1] . $matches[2]) : NULL;
  }

  /**
   * Open a page of an origin, unless the main window already shows one.
   *
   * @param string $origin
   *   The origin, as 'originGet()' returns it.
   *
   * @throws \RuntimeException
   *   When the browser ends up on another origin.
   */
  protected function originVisit(string $origin): void {
    $session = $this->getSession();

    // The scenario may have ended in a popup or an iframe.
    if ($this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      $session->switchToWindow();
      $session->switchToIFrame();
    }

    if ($this->originFind() === $origin) {
      return;
    }

    if (SiteUrl::findOrigin($origin) !== SiteUrl::findOrigin((string) $this->getMinkParameter('base_url'))) {
      $this->originDropIdentity();
    }

    // Any response of the origin gives access to its state, a 404 included,
    // and this path runs no page logic.
    $session->visit($origin . '/robots.txt');

    if ($this->originFind() !== $origin) {
      throw new \RuntimeException(sprintf('The browser could not return to "%s" to remove what the scenario set there.', $origin));
    }
  }

  /**
   * Remove the credentials and the step headers from the browser session.
   *
   * The session can send them to every host, and the scenario has ended, so no
   * later step needs them.
   */
  protected function originDropIdentity(): void {
    try {
      $this->getSession()->setBasicAuth(FALSE);
    }
    catch (UnsupportedDriverActionException) {
      // Such a browser takes credentials from the URL, and an origin has none.
    }

    if (!$this->browserDriverHas(RequestHeaderCapabilityInterface::class)) {
      return;
    }

    foreach (array_keys($this->requestHeadersAll()) as $name) {
      $this->browserDriverFor(RequestHeaderCapabilityInterface::class)->requestHeaderSet($name, '');
    }
  }

  /**
   * Clean up each origin, continuing past one that fails.
   *
   * @param array<string, array<int, mixed>> $items
   *   What to remove, keyed by origin.
   * @param \Closure $clean
   *   Removes 1 item from the open page's origin.
   *
   * @throws \Exception
   *   The failure of the origin that failed, or a \RuntimeException naming
   *   each failure when there are several.
   */
  protected function originCleanEach(array $items, \Closure $clean): void {
    $failures = [];

    foreach ($items as $origin => $origin_items) {
      try {
        $this->originVisit($origin);
        array_map($clean, $origin_items);
      }
      catch (\Exception $exception) {
        $failures[] = $exception;
      }
    }

    if (count($failures) > 1) {
      throw new \RuntimeException(implode(PHP_EOL, array_map(static fn(\Exception $failure): string => $failure->getMessage(), $failures)), 0, $failures[0]);
    }

    if ($failures !== []) {
      throw $failures[0];
    }
  }

}
