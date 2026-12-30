<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\StorageTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Fixtures\AnyDriverAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;

/**
 * Tests the scripts and the teardown of the browser storage steps.
 */
#[CoversTrait(StorageTrait::class)]
class StorageTraitTest extends UnitTestCase {

  /**
   * A test implementation of StorageTrait.
   */
  protected StorageTraitTestImplementation $testObject;

  /**
   * Scripts the session evaluated.
   *
   * @var array<int, string>
   */
  protected array $scripts = [];

  /**
   * Whether the current document belongs to the open page's site.
   */
  protected bool $isSameOrigin = TRUE;

  /**
   * The value of each stored item, or NULL when there is none.
   */
  protected ?string $stored = NULL;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('getCurrentUrl')->willReturn('http://example.com/page');
    $session->method('evaluateScript')->willReturnCallback(function (string $script): bool|string|null {
      $this->scripts[] = $script;

      return str_contains($script, 'setItem') ? $this->isSameOrigin : $this->stored;
    });

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new StorageTraitTestImplementation();
    $this->testObject->setMink($mink);
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);
  }

  public function testTeardownRemovesTheItemsOnce(): void {
    $this->testObject->storageSetLocalItem('theme', '"dark"');
    $this->testObject->storageSetSessionItem('draft', 'Hello');
    $this->testObject->storageAfterScenario($this->createAfterScenarioScope());
    $this->testObject->storageAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([
      'return window.location.origin === "http:\/\/example.com" && (window.localStorage.setItem("theme", "\"dark\""), true);',
      'return window.location.origin === "http:\/\/example.com" && (window.sessionStorage.setItem("draft", "Hello"), true);',
      'return window.localStorage.removeItem("theme");',
      'return window.sessionStorage.removeItem("draft");',
    ], $this->scripts);
  }

  public function testSkippedTeardownKeepsTheItems(): void {
    $this->testObject->storageSetLocalItem('theme', 'dark');
    $this->testObject->storageAfterScenario($this->createAfterScenarioScope(['behat-steps-skip:StorageTrait']));
    $this->testObject->storageAfterScenario($this->createAfterScenarioScope());

    $this->assertCount(1, $this->scripts, 'A skipped teardown also forgets the items.');
  }

  public function testIframeOfAnotherSiteReceivesNoItem(): void {
    $this->isSameOrigin = FALSE;

    try {
      $this->testObject->storageSetLocalItem('theme', 'dark');
      $this->fail('An item was set in a document of another site.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('The local storage item "theme" was not set, because the current document does not belong to "http://example.com".', $exception->getMessage());
    }

    $this->testObject->storageAfterScenario($this->createAfterScenarioScope());

    $this->assertCount(1, $this->scripts, 'The teardown removes nothing.');
  }

  public function testFailureQuotesTheStartOfLongValue(): void {
    $this->stored = 'abcdefghijklmnopq';

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The local storage item "token" has the value "abcd... (17 characters)", but it should have the value "".');

    $this->testObject->storageAssertValueEquals('local', 'token', '');
  }

  public function testUnknownAreaRunsNoScript(): void {
    try {
      $this->testObject->storageFindValue('cache', 'theme');
      $this->fail('An unknown storage area was accepted.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('The storage area must be "local" or "session", but "cache" was given.', $exception->getMessage());
      $this->assertSame([], $this->scripts);
    }
  }

}

/**
 * Test implementation of StorageTrait.
 */
class StorageTraitTestImplementation extends WebRawContext {

  use StorageTrait;

}
