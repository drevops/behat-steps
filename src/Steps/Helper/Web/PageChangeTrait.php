<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;

/**
 * Waits for the page in the browser to change.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait PageChangeTrait {

  /**
   * How long to pause between 2 checks of the page, in microseconds.
   */
  protected const int PAGE_CHANGE_POLL_INTERVAL = 100000;

  /**
   * Expression listing the AJAX work the page has not finished.
   */
  protected const string PAGE_CHANGE_PENDING_AJAX_SCRIPT = <<<'JS'
    (function() {
      function count(number, noun) {
        return number + ' ' + noun + (number === 1 ? '' : 's');
      }
      var pending = [];
      if (typeof jQuery !== 'undefined') {
        if (jQuery.active !== 0) {
          pending.push(count(jQuery.active, 'jQuery request'));
        }
        var animated = jQuery(':animated').length;
        if (animated !== 0) {
          pending.push(count(animated, 'jQuery animation'));
        }
      }
      if (typeof Drupal !== 'undefined' && typeof Drupal.ajax !== 'undefined' && typeof Drupal.ajax.instances !== 'undefined') {
        Drupal.ajax.instances.forEach(function (instance) {
          if (instance && instance.ajaxing === true) {
            pending.push('a Drupal request' + (instance.url ? ' to the URL "' + instance.url + '"' : ''));
          }
        });
      }
      return pending;
    }())
    JS;

  /**
   * Wait for the AJAX calls to finish within a number of seconds.
   *
   * @param int $seconds
   *   The longest time to wait, in seconds.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \RuntimeException
   *   When the AJAX calls are still running after the time is up. The message
   *   names the page, the timeout and what is still pending.
   */
  public function pageChangeWaitForAjax(int $seconds): void {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    if ($this->getSession()->wait($seconds * 1000, self::PAGE_CHANGE_PENDING_AJAX_SCRIPT . '.length === 0')) {
      return;
    }

    $pending = (array) $this->getSession()->evaluateScript('return ' . self::PAGE_CHANGE_PENDING_AJAX_SCRIPT . ';');

    // The last calls can finish between the wait and this read.
    if ($pending === []) {
      return;
    }

    throw new \RuntimeException(sprintf('The AJAX calls on the page "%s" did not finish within %s. Still pending: %s.', $this->getSession()->getCurrentUrl(), $this->pageChangeFormatSeconds($seconds), implode(', ', $pending)));
  }

  /**
   * Wait until a condition holds, for up to a number of seconds.
   *
   * A condition that throws counts as not met, because an element can go away
   * between finding it and reading it. The failure message carries the
   * exception of the last check.
   *
   * On a browser driver that cannot run JavaScript the page never changes by
   * itself, so the condition is checked once.
   *
   * @param callable(\Behat\Mink\Element\DocumentElement): (T|null) $condition
   *   Receives the page, and returns a truthy value once the wait is over.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   * @param string $failure
   *   What did not happen, as a sentence without its closing period.
   *
   * @return T
   *   What the condition returned.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the condition does not hold after the time is up.
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the condition needs an action the browser driver does not support.
   *
   * @template T
   */
  public function pageChangeWaitUntil(callable $condition, int $seconds, string $failure): mixed {
    $is_polling = $this->browserDriverHas(JavascriptCapabilityInterface::class);
    $page = $this->getSession()->getPage();
    $end = microtime(TRUE) + $seconds;

    do {
      $last_exception = NULL;

      try {
        // With no time to wait, Mink checks the condition once.
        $result = $page->waitFor(0, $condition);

        if ($result) {
          return $result;
        }
      }
      catch (UnsupportedDriverActionException $exception) {
        throw $exception;
      }
      catch (\Exception $exception) {
        $last_exception = $exception;
      }

      if ($is_polling) {
        usleep(self::PAGE_CHANGE_POLL_INTERVAL);
      }
    } while ($is_polling && microtime(TRUE) < $end);

    $message = $is_polling ? sprintf('%s within %s.', $failure, $this->pageChangeFormatSeconds($seconds)) : $failure . '. The page was checked once, because the browser driver cannot run JavaScript.';

    if ($last_exception instanceof \Exception) {
      $message .= ' The last check failed: ' . $last_exception->getMessage();
    }

    throw new ExpectationException($message, $this->getSession()->getDriver(), $last_exception);
  }

  /**
   * Format a number of seconds for a message.
   *
   * @param int $seconds
   *   The number of seconds.
   *
   * @return string
   *   The number with its unit, such as "1 second".
   */
  protected function pageChangeFormatSeconds(int $seconds): string {
    return sprintf('%d %s', $seconds, $seconds === 1 ? 'second' : 'seconds');
  }

}
