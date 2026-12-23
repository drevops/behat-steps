<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\Selenium2Driver;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\WaitTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;

/**
 * Tests for WaitTrait.
 */
#[CoversTrait(WaitTrait::class)]
class WaitTraitTest extends UnitTestCase {

  /**
   * A test implementation of WaitTrait.
   */
  protected WaitTraitTestImplementation $testObject;

  /**
   * The page served by the session under test.
   */
  protected DocumentElement&Stub $page;

  /**
   * The session under test.
   */
  protected Session&Stub $session;

  public function testUntilPollsUntilTheConditionHolds(): void {
    $this->setUpSession(TRUE);
    $calls = new \ArrayObject();

    $this->testObject->waitUntil(static function () use ($calls): bool {
      $calls->append(TRUE);

      return count($calls) === 3;
    }, 5, 'The condition did not hold');

    $this->assertCount(3, $calls);
  }

  public function testUntilRetriesAfterAnException(): void {
    $this->setUpSession(TRUE);
    $calls = new \ArrayObject();

    $this->testObject->waitUntil(static function () use ($calls): bool {
      $calls->append(TRUE);

      if (count($calls) === 1) {
        throw new \RuntimeException('Stale element.');
      }

      return TRUE;
    }, 5, 'The condition did not hold');

    $this->assertCount(2, $calls);
  }

  #[DataProvider('dataProviderUntilFails')]
  public function testUntilFails(bool $has_javascript, int $seconds, ?string $exception_message, string $expected_message): void {
    $this->setUpSession($has_javascript);

    $condition = static function () use ($exception_message): bool {
      if ($exception_message !== NULL) {
        throw new \RuntimeException($exception_message);
      }

      return FALSE;
    };

    try {
      $this->testObject->waitUntil($condition, $seconds, 'The condition did not hold');
      self::fail('The wait passed.');
    }
    catch (ExpectationException $exception) {
      $this->assertSame($expected_message, $exception->getMessage());
      $this->assertSame($exception_message, $exception->getPrevious()?->getMessage());
    }
  }

  public static function dataProviderUntilFails(): array {
    return [
      'no time to wait' => [TRUE, 0, NULL, 'The condition did not hold within 0 seconds.'],
      '1 second' => [TRUE, 1, NULL, 'The condition did not hold within 1 second.'],
      'the last check threw' => [TRUE, 0, 'Invalid selector.', 'The condition did not hold within 0 seconds. The last check failed: Invalid selector.'],
      'no JavaScript' => [FALSE, 60, NULL, 'The condition did not hold. The page was checked once, because the browser driver cannot run JavaScript.'],
      'no JavaScript and the check threw' => [FALSE, 60, 'Invalid selector.', 'The condition did not hold. The page was checked once, because the browser driver cannot run JavaScript. The last check failed: Invalid selector.'],
    ];
  }

  #[DataProvider('dataProviderUntilChecksOnce')]
  public function testUntilChecksOnce(bool $has_javascript, int $seconds): void {
    $this->setUpSession($has_javascript);
    $calls = new \ArrayObject();

    try {
      $this->testObject->waitUntil(static function () use ($calls): bool {
        $calls->append(TRUE);

        return FALSE;
      }, $seconds, 'The condition did not hold');
      self::fail('The wait passed.');
    }
    catch (ExpectationException) {
      $this->assertCount(1, $calls);
    }
  }

  public static function dataProviderUntilChecksOnce(): array {
    return [
      'no JavaScript' => [FALSE, 60],
      'no time to wait' => [TRUE, 0],
    ];
  }

  public function testUntilRethrowsAnUnsupportedActionAtOnce(): void {
    $this->setUpSession(TRUE);
    $driver = $this->session->getDriver();

    $this->expectException(UnsupportedDriverActionException::class);

    $this->testObject->waitUntil(static fn(): bool => throw new UnsupportedDriverActionException('No action for %s.', $driver), 60, 'The condition did not hold');
  }

  #[DataProvider('dataProviderForElement')]
  public function testForElement(bool $has_javascript, ?bool $is_visible, bool $is_shown): void {
    $this->setUpSession($has_javascript);

    $elements = [];

    if ($is_visible !== NULL) {
      $element = $this->createStub(NodeElement::class);
      $element->method('isVisible')->willReturn($is_visible);
      $elements[] = $element;
    }

    $this->page->method('findAll')->willReturn($elements);
    $this->page->method('find')->willReturn($elements[0] ?? NULL);

    $passing = $is_shown ? 'waitForElementToAppearWithin' : 'waitForElementToDisappearWithin';
    $failing = $is_shown ? 'waitForElementToDisappearWithin' : 'waitForElementToAppearWithin';

    $this->testObject->{$passing}('.item', 0);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($is_shown ? 'The element ".item" did not disappear' : 'The element ".item" did not appear');

    $this->testObject->{$failing}('.item', 0);
  }

  public static function dataProviderForElement(): array {
    return [
      'visible' => [TRUE, TRUE, TRUE],
      'hidden' => [TRUE, FALSE, FALSE],
      'absent' => [TRUE, NULL, FALSE],
      'no JavaScript, in the markup' => [FALSE, FALSE, TRUE],
      'no JavaScript, absent' => [FALSE, NULL, FALSE],
    ];
  }

  #[DataProvider('dataProviderForText')]
  public function testForText(string $page_text, string $text, bool $expected): void {
    $this->setUpSession(TRUE);
    $this->page->method('getText')->willReturn($page_text);

    if (!$expected) {
      $this->expectException(ExpectationException::class);
      $this->expectExceptionMessage(sprintf('The text "%s" did not appear within 0 seconds.', $text));
    }

    $this->testObject->waitForTextToAppearWithin($text, 0);

    $this->addToAssertionCount(1);
  }

  public static function dataProviderForText(): array {
    return [
      'contained' => ['Changes saved today', 'Changes saved', TRUE],
      'whitespace differs' => ["Changes \n saved", 'Changes  saved', TRUE],
      'letter case differs' => ['Changes saved', 'changes saved', FALSE],
      'absent' => ['Changes lost', 'Changes saved', FALSE],
    ];
  }

  #[DataProvider('dataProviderForPath')]
  public function testForPath(string $path, bool $expected): void {
    $this->setUpSession(TRUE);
    $this->session->method('getCurrentUrl')->willReturn('http://example.com/dashboard');

    if (!$expected) {
      $this->expectException(ExpectationException::class);
      $this->expectExceptionMessage(sprintf('The path did not become "%s" within 0 seconds.', $path));
    }

    $this->testObject->waitForPathToBeWithin($path, 0);

    $this->addToAssertionCount(1);
  }

  public static function dataProviderForPath(): array {
    return [
      'same path' => ['/dashboard', TRUE],
      'another path' => ['/form', FALSE],
    ];
  }

  #[DataProvider('dataProviderForAjax')]
  public function testForAjax(bool $is_finished, array $pending, ?string $expected_message): void {
    $this->setUpSession(TRUE);
    $this->session->method('wait')->willReturn($is_finished);
    $this->session->method('evaluateScript')->willReturn($pending);
    $this->session->method('getCurrentUrl')->willReturn('http://example.com/form');

    if ($expected_message !== NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage($expected_message);
    }

    $this->testObject->waitForAjaxWithin(2);

    $this->addToAssertionCount(1);
  }

  public static function dataProviderForAjax(): array {
    return [
      'finished in time' => [TRUE, [], NULL],
      'finished right after the wait' => [FALSE, [], NULL],
      'still pending' => [FALSE, ['2 jQuery requests', '1 jQuery animation'], 'The AJAX calls on the page "http://example.com/form" did not finish within 2 seconds. Still pending: 2 jQuery requests, 1 jQuery animation.'],
    ];
  }

  public function testTimeoutComesFromTheOption(): void {
    $context = new WaitTraitTestImplementation(['wait' => ['timeout' => 9]]);

    $this->assertSame(9, $context->waitGetTimeout());
  }

  #[DataProvider('dataProviderStepsPassTheirTimeout')]
  public function testStepsPassTheirTimeout(string $method, array $arguments, int $expected): void {
    $context = new WaitTraitRecordingTestImplementation(['wait' => ['timeout' => 9]]);

    $context->{$method}(...$arguments);

    $this->assertSame([$expected], $context->waits);
  }

  public static function dataProviderStepsPassTheirTimeout(): array {
    return [
      'element to appear, configured' => ['waitForElementToAppearDefault', ['.item'], 9],
      'element to appear, own' => ['waitForElementToAppear', ['3', '.item'], 3],
      'element to disappear, configured' => ['waitForElementToDisappearDefault', ['.item'], 9],
      'element to disappear, own' => ['waitForElementToDisappear', ['3', '.item'], 3],
      'text to appear, configured' => ['waitForTextToAppearDefault', ['Saved'], 9],
      'text to appear, own' => ['waitForTextToAppear', ['3', 'Saved'], 3],
      'path, configured' => ['waitForPathToBeDefault', ['/form'], 9],
      'path, own' => ['waitForPathToBe', ['3', '/form'], 3],
    ];
  }

  /**
   * Puts the context under test on a session.
   *
   * @param bool $has_javascript
   *   Whether the session's browser driver can run JavaScript.
   */
  protected function setUpSession(bool $has_javascript): void {
    $this->page = $this->createStub(DocumentElement::class);
    $this->page->method('waitFor')->willReturnCallback(fn(int $timeout, callable $callback): mixed => $callback($this->page));
    $this->session = $this->createStub(Session::class);
    $this->session->method('getPage')->willReturn($this->page);
    $this->session->method('getDriver')->willReturn($this->createStub($has_javascript ? Selenium2Driver::class : BrowserKitDriver::class));

    $mink = new Mink(['default' => $this->session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new WaitTraitTestImplementation();
    $this->testObject->setMink($mink);
  }

}

/**
 * Test implementation of WaitTrait.
 */
class WaitTraitTestImplementation extends WebRawContext {

  use WaitTrait;

}

/**
 * Records the timeout of each wait instead of waiting.
 */
class WaitTraitRecordingTestImplementation extends WebRawContext {

  use WaitTrait;

  /**
   * The timeouts of the waits, in seconds.
   *
   * @var array<int, int>
   */
  public array $waits = [];

  /**
   * {@inheritdoc}
   */
  public function waitUntil(callable $condition, int $seconds, string $failure): void {
    $this->waits[] = $seconds;
  }

}
