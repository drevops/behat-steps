<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Steps\Drupal\MediaLibraryTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Fixtures\AnyDriverAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;

/**
 * Tests for MediaLibraryTrait.
 */
#[CoversTrait(MediaLibraryTrait::class)]
class MediaLibraryTraitTest extends UnitTestCase {

  /**
   * CSS selector of the form fields of an uploaded file.
   */
  protected const string ADDED = '.media-library-widget-modal .js-media-library-add-form-added-media';

  /**
   * CSS selector of the open dialog.
   */
  protected const string DIALOG = '.media-library-widget-modal';

  /**
   * A test implementation of MediaLibraryTrait.
   */
  protected MediaLibraryTraitTestImplementation $testObject;

  /**
   * The page served by the session under test.
   */
  protected DocumentElement&Stub $page;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->page = $this->createStub(DocumentElement::class);
    $this->page->method('waitFor')->willReturnCallback(fn(int $timeout, callable $callback): mixed => $callback($this->page));

    $session = $this->createStub(Session::class);
    $session->method('getPage')->willReturn($this->page);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('evaluateScript')->willReturn(TRUE);

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new MediaLibraryTraitTestImplementation();
    $this->testObject->setMink($mink);
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);
  }

  #[DataProvider('dataProviderOpenFailsWhenTheFieldIsFull')]
  public function testOpenFailsWhenTheFieldIsFull(bool $has_button): void {
    $button = $this->createStub(NodeElement::class);
    $button->method('hasAttribute')->willReturn(TRUE);

    $widget = $this->createStub(NodeElement::class);
    $widget->method('find')->willReturn($has_button ? $button : NULL);
    $this->page->method('find')->willReturn($widget);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The media library field "Media" does not accept more media.');

    $this->testObject->mediaLibraryOpen('Media');
  }

  public static function dataProviderOpenFailsWhenTheFieldIsFull(): array {
    return [
      'disabled button' => [TRUE],
      'no button' => [FALSE],
    ];
  }

  #[DataProvider('dataProviderAttachFileFailsWhenTheLibraryRejectsIt')]
  public function testAttachFileFailsWhenTheLibraryRejectsIt(bool $is_uploaded, string $expected_message): void {
    $this->page->method('find')->willReturn($this->createStub(NodeElement::class));
    $this->setUpError('The file is too large.');

    if ($is_uploaded) {
      $this->testObject->visible[static::ADDED] = $this->createStub(NodeElement::class);
    }

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->mediaLibraryAttachFile('/fixtures/photo.jpg', 'Media');
  }

  public static function dataProviderAttachFileFailsWhenTheLibraryRejectsIt(): array {
    return [
      'on upload' => [FALSE, 'The file "photo.jpg" was not uploaded in the media library field "Media". The library reported: The file is too large.'],
      'on save' => [TRUE, 'The file "photo.jpg" was not saved in the media library field "Media". The library reported: The file is too large.'],
    ];
  }

  #[DataProvider('dataProviderApplySelectionFailsWhenTheDialogStaysOpen')]
  public function testApplySelectionFailsWhenTheDialogStaysOpen(?string $error, string $expected_message): void {
    $element = $this->createStub(NodeElement::class);
    $element->method('findAll')->willReturn([]);
    $this->page->method('find')->willReturn($element);
    $this->testObject->visible[static::DIALOG] = $this->createStub(NodeElement::class);

    $this->setUpError($error);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->mediaLibraryApplySelection('Media');
  }

  public static function dataProviderApplySelectionFailsWhenTheDialogStaysOpen(): array {
    return [
      'with an error' => ["No items\n selected.", 'The media library did not insert the selection into the field "Media". The library reported: No items selected.'],
      'with control characters' => ["No\x1b[31m items", 'The library reported: No [31m items'],
      'with a long error' => [str_repeat('a', 300), 'The library reported: ' . str_repeat('a', 197) . '...'],
      'without an error' => [NULL, 'The media library did not insert the selection into the field "Media" within 1 second.'],
    ];
  }

  public function testAttachFileRepeatsClickWithoutEffect(): void {
    $clicks = new \ArrayObject();
    $button = $this->createStub(NodeElement::class);
    $button->method('click')->willReturnCallback(function () use ($clicks): void {
      $clicks->append(TRUE);

      if (count($clicks) === 2) {
        $this->testObject->visible = [];
      }
    });
    $this->page->method('find')->willReturn($button);
    $this->setUpError(NULL);
    $this->testObject->visible[static::ADDED] = $this->createStub(NodeElement::class);

    $this->testObject->mediaLibraryAttachFile('/fixtures/photo.jpg', 'Media');

    $this->assertCount(2, $clicks);
  }

  #[DataProvider('dataProviderGetItemReturnsWhatSelectsTheItem')]
  public function testGetItemReturnsWhatSelectsTheItem(?string $selector): void {
    $target = $this->createStub(NodeElement::class);
    $item = $this->createStub(NodeElement::class);
    $item->method('find')->willReturnCallback(static fn(string $type, string $locator): ?NodeElement => $locator === $selector ? $target : NULL);
    $this->page->method('find')->willReturnCallback(static fn(string $type): ?NodeElement => $type === 'xpath' ? $item : NULL);

    $this->assertSame($selector === NULL ? $item : $target, $this->testObject->mediaLibraryGetItem('Team photo', 'Media'));
  }

  public static function dataProviderGetItemReturnsWhatSelectsTheItem(): array {
    return [
      'grid display' => ['.js-click-to-select-trigger'],
      'table display' => ['input[type="checkbox"]'],
      'neither' => [NULL],
    ];
  }

  #[DataProvider('dataProviderGetItemMatchesTheNameOnly')]
  public function testGetItemMatchesTheNameOnly(string $item, string $name, bool $is_found): void {
    $document = new \DOMDocument();
    $document->loadHTML('<div id="media-library-content">' . $item . '</div>', LIBXML_NOERROR);
    $xpath = new \DOMXPath($document);
    $element = $this->createStub(NodeElement::class);
    $this->page->method('find')->willReturnCallback(static fn(string $type, string $locator): ?NodeElement => $type === 'xpath' && $xpath->evaluate(sprintf('count(%s)', $locator)) === 1.0 ? $element : NULL);
    $this->page->method('findAll')->willReturn([]);

    if (!$is_found) {
      $this->expectException(ElementNotFoundException::class);
      $this->expectExceptionMessage(sprintf('Media item of the media library field "Media" with name "%s" not found.', $name));
    }

    $this->assertSame($element, $this->testObject->mediaLibraryGetItem($name, 'Media'));
  }

  public static function dataProviderGetItemMatchesTheNameOnly(): array {
    $grid = '<div class="js-media-library-item"><article><div class="js-media-library-item-preview">Preview</div><div>Draft</div><div><div> Team  photo </div></div></article></div>';
    $table = '<table><tr class="media-library-item js-media-library-item"><td class="views-field views-field-name">Team photo</td><td class="views-field views-field-uid">admin</td></tr></table>';

    return [
      'grid, name' => [$grid, 'Team photo', TRUE],
      'grid, part of the name' => [$grid, 'Team', FALSE],
      'grid, preview' => [$grid, 'Preview', FALSE],
      'grid, status' => [$grid, 'Draft', FALSE],
      'table, name' => [$table, 'Team photo', TRUE],
      'table, author' => [$table, 'admin', FALSE],
    ];
  }

  /**
   * Tests whether the name of an uploaded file counts as a saved value.
   *
   * @param string $file
   *   The path in the step, with a token naming the value.
   * @param bool $expected
   *   Whether the name may hold a saved value.
   */
  #[DataProvider('dataProviderUploadedNameOfWrittenPathIsWritten')]
  public function testUploadedNameOfWrittenPathIsWritten(string $file, bool $expected): void {
    $path = $this->writeFixture('images/photo.jpg', '');
    $registry = new SavedValueRegistry();
    $registry->set('field', 'Media');
    $registry->set('name', 'photo');
    $this->testObject->setMinkParameters(['files_path' => dirname($path, 2)]);
    $this->testObject->savedValueSetRegistry($registry);

    try {
      $this->testObject->mediaLibraryUploadFile($registry->substitute($file), $registry->substitute('{{ field }}'));
      $this->fail('The page has no media library.');
    }
    catch (ElementNotFoundException) {
      $this->assertSame($expected, $registry->mayHoldSavedValue('photo.jpg'));
    }
  }

  public static function dataProviderUploadedNameOfWrittenPathIsWritten(): \Iterator {
    yield 'written path' => ['images/photo.jpg', FALSE];
    yield 'path with a saved value' => ['images/{{ name }}.jpg', TRUE];
  }

  public function testGetItemFillsNoFileInputWithSavedName(): void {
    $filter = $this->createMock(NodeElement::class);
    $filter->method('getAttribute')->willReturn('file');
    $filter->expects($this->never())->method('setValue');
    $this->page->method('find')->willReturnCallback(static fn(string $type): ?NodeElement => $type === 'css' ? $filter : NULL);
    $this->testObject->savedValueSet('name', 'Team photo');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value cannot fill a file input. Use a step that attaches a file.');

    $this->testObject->mediaLibraryGetItem($this->testObject->savedValueSubstitute('{{ name }}'), 'Media');
  }

  /**
   * Shows an error in the dialog, or none for NULL.
   */
  protected function setUpError(?string $text): void {
    $message = $this->createStub(NodeElement::class);
    $message->method('getText')->willReturn((string) $text);
    $this->page->method('findAll')->willReturnCallback(static fn(string $type, string $locator): array => $text !== NULL && str_ends_with($locator, '.messages--error') ? [$message] : []);
  }

}

/**
 * Test implementation of MediaLibraryTrait.
 */
class MediaLibraryTraitTestImplementation extends WebRawContext {

  use MediaLibraryTrait;

  /**
   * The visible elements of the page, keyed by CSS selector.
   *
   * @var array<string, \Behat\Mink\Element\NodeElement>
   */
  public array $visible = [];

  /**
   * {@inheritdoc}
   */
  public function pageFindVisibleElement(string $selector): ?NodeElement {
    if (str_ends_with($selector, ' button')) {
      return $this->getSession()->getPage()->find('css', $selector);
    }

    return $this->visible[$selector] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function pageChangeWaitForAjax(int $seconds): void {}

  /**
   * {@inheritdoc}
   */
  public function mediaLibraryGetTimeout(): int {
    return 1;
  }

}
