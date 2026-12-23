<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use Behat\MinkExtension\Context\RawMinkContext;
use DrevOps\BehatSteps\Steps\Helper\Web\PageTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for PageTrait.
 */
#[CoversTrait(PageTrait::class)]
class PageTraitTest extends UnitTestCase {

  #[DataProvider('dataProviderFindVisibleElement')]
  public function testFindVisibleElement(array $visibilities, ?int $expected_index): void {
    $elements = array_map(function (bool $is_visible): NodeElement {
      $element = $this->createStub(NodeElement::class);
      $element->method('isVisible')->willReturn($is_visible);

      return $element;
    }, $visibilities);

    $page = $this->createMock(DocumentElement::class);
    $page->expects($this->once())->method('findAll')->with('css', '.item')->willReturn($elements);

    $session = $this->createStub(Session::class);
    $session->method('getPage')->willReturn($page);

    $found = $this->createContext($session)->pageFindVisibleElement('.item');

    $this->assertSame($expected_index === NULL ? NULL : $elements[$expected_index], $found);
  }

  public static function dataProviderFindVisibleElement(): array {
    return [
      'no match' => [[], NULL],
      'only hidden matches' => [[FALSE, FALSE], NULL],
      'a visible match after a hidden one' => [[FALSE, TRUE], 1],
      'first of 2 visible matches' => [[TRUE, TRUE], 0],
    ];
  }

  #[DataProvider('dataProviderGetPath')]
  public function testGetPath(string $url, string $expected): void {
    $this->assertSame($expected, $this->createContextAt($url)->pageGetPath());
  }

  public static function dataProviderGetPath(): array {
    return [
      'path' => ['http://example.com/about', '/about'],
      'query and fragment are dropped' => ['http://example.com/about?a=1#top', '/about'],
      'no path' => ['http://example.com', ''],
    ];
  }

  #[DataProvider('dataProviderGetPathThrows')]
  public function testGetPathThrows(string $url, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->createContextAt($url)->pageGetPath();
  }

  public static function dataProviderGetPathThrows(): array {
    return [
      'no URL' => ['', 'Current path is empty.'],
      'malformed URL' => ['http:///about', 'Current path is not a valid URL.'],
    ];
  }

  #[DataProvider('dataProviderIsAtPath')]
  public function testIsAtPath(string $url, string $path, bool $expected): void {
    $this->assertSame($expected, $this->createContextAt($url)->pageIsAtPath($path));
  }

  public static function dataProviderIsAtPath(): array {
    return [
      'same path' => ['http://example.com/about', '/about', TRUE],
      'no leading slash' => ['http://example.com/about', 'about', TRUE],
      'another path' => ['http://example.com/about', '/contact', FALSE],
      'front page by name' => ['http://example.com/', '<front>', TRUE],
      'front page by slash' => ['http://example.com', '/', TRUE],
      'not the front page' => ['http://example.com/about', '<front>', FALSE],
    ];
  }

  /**
   * Creates a context whose session is at a URL.
   */
  protected function createContextAt(string $url): PageTraitTestImplementation {
    $session = $this->createStub(Session::class);
    $session->method('getCurrentUrl')->willReturn($url);

    return $this->createContext($session);
  }

  /**
   * Creates a context on a session.
   */
  protected function createContext(Session $session): PageTraitTestImplementation {
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $context = new PageTraitTestImplementation();
    $context->setMink($mink);

    return $context;
  }

}

/**
 * Test implementation of PageTrait.
 */
class PageTraitTestImplementation extends RawMinkContext {

  use PageTrait;

}
