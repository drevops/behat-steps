<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterStepScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\BeforeStepScope;
use Behat\Behat\Hook\Scope\StepScope;
use Behat\Hook\AfterStep;
use Behat\Hook\BeforeScenario;
use Behat\Hook\BeforeStep;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Helper\Web\PageTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Wait for time to pass, AJAX to finish or the page to change.
 *
 * - Wait a fixed number of seconds.
 * - Wait for jQuery and Drupal AJAX activity to settle, on demand or around
 *   every step that navigates or submits.
 * - Wait for an element to appear or disappear, a text to appear or the path
 *   to change.
 *
 * A wait on `jQuery.active` alone misses `Drupal.ajax` updates, so an
 * assertion following a click can read the page before the update applies.
 * The wait here watches both, and a page without `Drupal` takes the jQuery
 * check alone.
 *
 * An element or a text appears once it is visible, not when it is only in the
 * markup. A browser driver that cannot run JavaScript never changes the page
 * by itself, so there a step waiting for an element, a text or a path checks
 * the page once and does not wait. Such a browser driver does not know what is
 * visible, so an element counts as visible while it is in the markup.
 *
 * Skip the automatic waits with tag: `@behat-steps-skip:WaitTrait`.
 *
 * @title Waits
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait WaitTrait {

  use PageTrait;
  use StringTrait;

  /**
   * Step text that changes the page, and so warrants an AJAX wait around it.
   */
  protected const string WAIT_STEP_PATTERN = '/\b(follow|press|click|submit|attach)\b/i';

  /**
   * How long to pause between 2 checks of the page, in microseconds.
   */
  protected const int WAIT_POLL_INTERVAL = 100000;

  /**
   * Expression listing the AJAX work the page has not finished.
   */
  protected const string WAIT_PENDING_AJAX_SCRIPT = <<<'JS'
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
   * Whether the scenario takes the automatic waits.
   */
  protected bool $waitAroundSteps = FALSE;

  /**
   * Resolve whether this scenario waits for AJAX around page-changing steps.
   *
   * Step scopes carry no scenario tags, so the decision is made here and read
   * by the step hooks below.
   */
  #[BeforeScenario]
  public function waitBeforeScenario(BeforeScenarioScope $scope): void {
    $this->waitAroundSteps = !$this->skipTag(__TRAIT__, $scope) && Tag::has($scope, Tag::JAVASCRIPT);
  }

  /**
   * Wait for AJAX before a step that navigates or submits.
   *
   * The after-step wait fires only on steps matching the pattern, so AJAX
   * from a non-matching step is still in flight at the next click. A select
   * or keystroke bound to a Drupal behavior is one such step, so this hook
   * settles the AJAX first.
   */
  #[BeforeStep]
  public function waitBeforeStep(BeforeStepScope $scope): void {
    $this->waitAroundStep($scope);
  }

  /**
   * Wait for AJAX after a step that navigates or submits.
   */
  #[AfterStep]
  public function waitAfterStep(AfterStepScope $scope): void {
    $this->waitAroundStep($scope);
  }

  /**
   * Wait for the AJAX calls to finish, using the configured timeout.
   *
   * @code
   * When I wait for AJAX to finish
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[When('I wait for AJAX to finish')]
  public function waitForAjaxDefault(): void {
    $this->waitForAjaxWithin($this->waitGetAjaxTimeout());
  }

  /**
   * Wait for a specified number of seconds.
   *
   * @code
   * When I wait for 5 seconds
   * When I wait for 1 second
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s)')]
  public function waitSeconds(string $seconds): void {
    sleep($this->stringParseInteger($seconds, 'number of seconds', 0));
  }

  /**
   * Wait for the AJAX calls to finish.
   *
   * @code
   * When I wait for 5 seconds for AJAX to finish
   * When I wait for 1 second for AJAX to finish
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s) for AJAX to finish')]
  public function waitForAjax(string $seconds): void {
    $this->waitForAjaxWithin($this->stringParseInteger($seconds, 'number of seconds', 0));
  }

  /**
   * Wait for an element to appear, using the configured timeout.
   *
   * @code
   * When I wait for the element ".results" to appear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for the element :selector to appear')]
  public function waitForElementToAppearDefault(string $selector): void {
    $this->waitForElementToAppearWithin($selector, $this->waitGetTimeout());
  }

  /**
   * Wait for an element to appear, for up to a number of seconds.
   *
   * @code
   * When I wait for 10 seconds for the element ".results" to appear
   * When I wait for 1 second for the element ".results" to appear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s) for the element :selector to appear')]
  public function waitForElementToAppear(string $seconds, string $selector): void {
    $this->waitForElementToAppearWithin($selector, $this->stringParseInteger($seconds, 'number of seconds', 0));
  }

  /**
   * Wait for an element to disappear, using the configured timeout.
   *
   * @code
   * When I wait for the element ".spinner" to disappear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for the element :selector to disappear')]
  public function waitForElementToDisappearDefault(string $selector): void {
    $this->waitForElementToDisappearWithin($selector, $this->waitGetTimeout());
  }

  /**
   * Wait for an element to disappear, for up to a number of seconds.
   *
   * @code
   * When I wait for 10 seconds for the element ".spinner" to disappear
   * When I wait for 1 second for the element ".spinner" to disappear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s) for the element :selector to disappear')]
  public function waitForElementToDisappear(string $seconds, string $selector): void {
    $this->waitForElementToDisappearWithin($selector, $this->stringParseInteger($seconds, 'number of seconds', 0));
  }

  /**
   * Wait for a text to appear on the page, using the configured timeout.
   *
   * @code
   * When I wait for the text "Saved" to appear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for the text :text to appear')]
  public function waitForTextToAppearDefault(string $text): void {
    $this->waitForTextToAppearWithin($text, $this->waitGetTimeout());
  }

  /**
   * Wait for a text to appear on the page, for up to a number of seconds.
   *
   * @code
   * When I wait for 10 seconds for the text "Saved" to appear
   * When I wait for 1 second for the text "Saved" to appear
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s) for the text :text to appear')]
  public function waitForTextToAppear(string $seconds, string $text): void {
    $this->waitForTextToAppearWithin($text, $this->stringParseInteger($seconds, 'number of seconds', 0));
  }

  /**
   * Wait for the page to be at a path, using the configured timeout.
   *
   * Note that "<front>" is supported as path.
   *
   * @code
   * When I wait for the path to be "/dashboard"
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for the path to be :path')]
  public function waitForPathToBeDefault(string $path): void {
    $this->waitForPathToBeWithin($path, $this->waitGetTimeout());
  }

  /**
   * Wait for the page to be at a path, for up to a number of seconds.
   *
   * Note that "<front>" is supported as path.
   *
   * @code
   * When I wait for 10 seconds for the path to be "/dashboard"
   * When I wait for 1 second for the path to be "/dashboard"
   * @endcode
   *
   * @actor:person
   */
  #[When('I wait for :seconds second(s) for the path to be :path')]
  public function waitForPathToBe(string $seconds, string $path): void {
    $this->waitForPathToBeWithin($path, $this->stringParseInteger($seconds, 'number of seconds', 0));
  }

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
  public function waitForAjaxWithin(int $seconds): void {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    if ($this->getSession()->wait($seconds * 1000, self::WAIT_PENDING_AJAX_SCRIPT . '.length === 0')) {
      return;
    }

    $pending = (array) $this->getSession()->evaluateScript('return ' . self::WAIT_PENDING_AJAX_SCRIPT . ';');

    // The last calls can finish between the wait and this read.
    if ($pending === []) {
      return;
    }

    throw new \RuntimeException(sprintf('The AJAX calls on the page "%s" did not finish within %s. Still pending: %s.', $this->getSession()->getCurrentUrl(), $this->waitFormatSeconds($seconds), implode(', ', $pending)));
  }

  /**
   * Wait for an element to be visible within a number of seconds.
   *
   * On a browser driver that cannot run JavaScript, the element has to be in
   * the markup, and the page is checked once.
   *
   * @param string $selector
   *   The CSS selector.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no matching element is visible after the time is up.
   */
  public function waitForElementToAppearWithin(string $selector, int $seconds): void {
    $this->waitUntil(fn(): bool => $this->waitFindElement($selector) instanceof NodeElement, $seconds, sprintf('The element "%s" did not appear', $selector));
  }

  /**
   * Wait for no matching element to be visible within a number of seconds.
   *
   * On a browser driver that cannot run JavaScript, the element has to be
   * absent from the markup, and the page is checked once.
   *
   * @param string $selector
   *   The CSS selector.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a matching element is still visible after the time is up.
   */
  public function waitForElementToDisappearWithin(string $selector, int $seconds): void {
    $this->waitUntil(fn(): bool => !$this->waitFindElement($selector) instanceof NodeElement, $seconds, sprintf('The element "%s" did not disappear', $selector));
  }

  /**
   * Wait for the page to show a text within a number of seconds.
   *
   * The text matches in the same letter case, and any run of whitespace counts
   * as 1 space.
   *
   * @param string $text
   *   The text to look for.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the page does not show the text after the time is up.
   */
  public function waitForTextToAppearWithin(string $text, int $seconds): void {
    $normalized_text = $this->stringNormalizeWhitespace($text);

    $this->waitUntil(fn(): bool => str_contains($this->stringNormalizeWhitespace($this->getSession()->getPage()->getText()), $normalized_text), $seconds, sprintf('The text "%s" did not appear', $text));
  }

  /**
   * Wait for the page to be at a path within a number of seconds.
   *
   * @param string $path
   *   The path. "<front>" and "/" both name the front page.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the page is at another path after the time is up.
   */
  public function waitForPathToBeWithin(string $path, int $seconds): void {
    $this->waitUntil(fn(): bool => $this->pageIsAtPath($path), $seconds, sprintf('The path did not become "%s"', $path));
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
   * @code
   * $this->waitUntil(fn(): bool => $this->cartCountItems() === 3, 10, 'The cart did not reach 3 items');
   * @endcode
   *
   * @param callable(\Behat\Mink\Element\DocumentElement): bool $condition
   *   Receives the page, and returns TRUE once the wait is over.
   * @param int $seconds
   *   The longest time to wait, in seconds.
   * @param string $failure
   *   What did not happen, as a sentence without its closing period.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the condition does not hold after the time is up.
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the condition needs an action the browser driver does not support.
   */
  public function waitUntil(callable $condition, int $seconds, string $failure): void {
    $is_polling = $this->browserDriverHas(JavascriptCapabilityInterface::class);
    $page = $this->getSession()->getPage();
    $end = microtime(TRUE) + $seconds;

    do {
      $last_exception = NULL;

      try {
        // With no time to wait, Mink checks the condition once.
        if ($page->waitFor(0, $condition)) {
          return;
        }
      }
      catch (UnsupportedDriverActionException $exception) {
        throw $exception;
      }
      catch (\Exception $exception) {
        $last_exception = $exception;
      }

      if ($is_polling) {
        usleep(self::WAIT_POLL_INTERVAL);
      }
    } while ($is_polling && microtime(TRUE) < $end);

    $message = $is_polling ? sprintf('%s within %s.', $failure, $this->waitFormatSeconds($seconds)) : $failure . '. The page was checked once, because the browser driver cannot run JavaScript.';

    if ($last_exception instanceof \Exception) {
      $message .= ' The last check failed: ' . $last_exception->getMessage();
    }

    throw new ExpectationException($message, $this->getSession()->getDriver(), $last_exception);
  }

  /**
   * Find the first element a wait counts as visible.
   *
   * @param string $selector
   *   The CSS selector.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The first visible element or, on a browser driver that cannot run
   *   JavaScript, the first element in the markup. NULL when there is none.
   */
  protected function waitFindElement(string $selector): ?NodeElement {
    if ($this->browserDriverHas(JavascriptCapabilityInterface::class)) {
      return $this->pageFindVisibleElement($selector);
    }

    return $this->getSession()->getPage()->find('css', $selector);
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
  protected function waitFormatSeconds(int $seconds): string {
    return sprintf('%d %s', $seconds, $seconds === 1 ? 'second' : 'seconds');
  }

  /**
   * Wait for AJAX around a step when the step changes the page.
   *
   * @param \Behat\Behat\Hook\Scope\StepScope $scope
   *   The step scope the hook received.
   */
  protected function waitAroundStep(StepScope $scope): void {
    if (!$this->waitAroundSteps || !$this->getSession()->isStarted()) {
      return;
    }

    // The same verbs appear inside quoted arguments, as in 'I fill in
    // "Search" with "Click here"', so the arguments are stripped before
    // matching.
    $text = preg_replace('/"[^"]*"/', '', $scope->getStep()->getText());

    if (preg_match(self::WAIT_STEP_PATTERN, (string) $text) !== 1) {
      return;
    }

    $this->waitForAjaxWithin($this->waitGetAjaxTimeout());
  }

  /**
   * Return the configured AJAX timeout, in seconds.
   */
  public function waitGetAjaxTimeout(): int {
    return $this->getOptionInt('wait', 'ajax_timeout');
  }

  /**
   * Return the configured timeout for an element, a text or a path, in seconds.
   */
  public function waitGetTimeout(): int {
    return $this->getOptionInt('wait', 'timeout');
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function waitConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, waits for AJAX before and after every step of a `@javascript` scenario whose text, outside its quoted values, holds `follow`, `press`, `click`, `submit` or `attach`. If `FALSE`, only the wait steps wait.'),
      new Option('ajax_timeout', default: 5, description: "The longest time, in seconds, to wait for jQuery's AJAX calls and animations and Drupal's AJAX requests to finish, in the automatic waits and in `I wait for AJAX to finish`."),
      new Option('timeout', default: 5, description: 'The longest time, in seconds, the steps that wait for an element, a text or a path wait when they name no number of seconds. On a browser driver that cannot run JavaScript they check the page once instead.'),
    ];
  }

}
