<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\DriverInterface;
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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('getCurrentUrl')->willReturn('http://example.com/page');
    $session->method('evaluateScript')->willReturnCallback(function (string $script): ?string {
      $this->scripts[] = $script;

      return NULL;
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
      'return window.localStorage.setItem("theme", "\"dark\"");',
      'return window.sessionStorage.setItem("draft", "Hello");',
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
