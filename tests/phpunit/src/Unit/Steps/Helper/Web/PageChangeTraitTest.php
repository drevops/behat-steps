<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Helper\Web\PageChangeTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;

/**
 * Tests for PageChangeTrait.
 */
#[CoversTrait(PageChangeTrait::class)]
class PageChangeTraitTest extends UnitTestCase {

  /**
   * A test implementation of PageChangeTrait.
   */
  protected PageChangeTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $page = $this->createStub(DocumentElement::class);
    $page->method('waitFor')->willReturnCallback(static fn(int $timeout, callable $callback): mixed => $callback($page));

    $session = $this->createStub(Session::class);
    $session->method('getPage')->willReturn($page);
    $session->method('getDriver')->willReturn($this->createStub(BrowserKitDriver::class));

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new PageChangeTraitTestImplementation();
    $this->testObject->setMink($mink);
  }

  public function testWaitUntilReturnsWhatTheConditionReturned(): void {
    $element = $this->createStub(NodeElement::class);

    $this->assertSame($element, $this->testObject->pageChangeWaitUntil(static fn(): NodeElement => $element, 5, 'The element did not appear'));
  }

  public function testWaitUntilNamesTheExceptionOfTheLastCheck(): void {
    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The element did not appear. The page was checked once, because the browser driver cannot run JavaScript. The last check failed: The element is gone.');

    $this->testObject->pageChangeWaitUntil(static fn(): never => throw new \RuntimeException('The element is gone.'), 5, 'The element did not appear');
  }

}

/**
 * Test implementation of PageChangeTrait.
 */
class PageChangeTraitTestImplementation extends WebRawContext {

  use PageChangeTrait;

}
