<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Drupal;

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Selector\Xpath\Escaper;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\FixtureDirectoryTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\PageChangeTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\PageTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Fill in media fields through the media library dialog.
 *
 * - Select an existing media item by its name.
 * - Upload a file from the fixtures directory as a new media item.
 *
 * Each step opens the dialog, chooses or adds the item, inserts it and waits
 * for the field to show it. When the field accepts several media types, every
 * type is tried, starting with the one the dialog opens on.
 *
 * An upload reads the file in the browser with the Chrome browser driver, so a
 * browser on another machine or in another container needs the fixtures
 * directory at the same path. Selenium2 sends the file to the browser.
 *
 * An uploaded item is created by the site, so the scenario does not delete it.
 * Tag the scenario with `@behat-steps-entity-cleanup:media` and
 * `@behat-steps-entity-cleanup:file` to delete the item and its file.
 *
 * @title Media library
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait MediaLibraryTrait {

  use FixtureDirectoryTrait;
  use PageChangeTrait;
  use PageTrait;
  use SavedValueTrait;
  use StringTrait;

  /**
   * CSS selector of the open dialog.
   */
  protected const string MEDIA_LIBRARY_DIALOG_SELECTOR = '.media-library-widget-modal';

  /**
   * CSS selector of the form fields of a file that has been uploaded.
   */
  protected const string MEDIA_LIBRARY_ADDED_SELECTOR = '.media-library-widget-modal .js-media-library-add-form-added-media';

  /**
   * XPath of an item of the open library, given the literal of its name.
   *
   * The grid display shows the name in the last element after the preview, and
   * the table display in a column of its own.
   */
  protected const string MEDIA_LIBRARY_ITEM_XPATH = <<<'XPATH'
    //*[@id = "media-library-content"]//*[contains(concat(" ", normalize-space(@class), " "), " js-media-library-item ")][
      .//*[contains(concat(" ", normalize-space(@class), " "), " js-media-library-item-preview ")]/following-sibling::div[last()][normalize-space(.) = %1$s]
      or .//td[contains(concat(" ", normalize-space(@class), " "), " views-field-name ")][normalize-space(.) = %1$s]
    ]
    XPATH;

  /**
   * CSS selector of the link to the next page of items.
   *
   * The mini pager of the Claro theme has no `rel` attribute.
   */
  protected const string MEDIA_LIBRARY_NEXT_PAGE_SELECTOR = '#media-library-content .js-pager__items a[rel="next"], #media-library-content .js-pager__items .pager__item--next a';

  /**
   * The longest text of the dialog's errors a failure message quotes.
   */
  protected const int MEDIA_LIBRARY_ERROR_LENGTH = 200;

  /**
   * Expression telling whether the shown upload form accepts a file name.
   *
   * Drupal passes the extensions of a file input to its client-side
   * validation. An extension can have several parts, such as "tar.gz". An input
   * without extensions is left to the server to validate.
   */
  protected const string MEDIA_LIBRARY_ACCEPTS_SCRIPT = <<<'JS'
    (function (file) {
      var input = document.querySelector('.js-media-library-add-form input[type="file"]');
      var elements = (typeof drupalSettings !== 'undefined' && drupalSettings.file && drupalSettings.file.elements) || {};
      var selector = Object.keys(elements).filter(function (key) {
        var element = document.querySelector(key);
        return element !== null && (element === input || element.contains(input));
      })[0];
      return !selector || elements[selector].split(',').some(function (extension) {
        return file.toLowerCase().endsWith('.' + extension.trim().toLowerCase());
      });
    }(%s))
    JS;

  /**
   * Expression describing the position and the size of the open dialog.
   */
  protected const string MEDIA_LIBRARY_LAYOUT_SCRIPT = <<<'JS'
    (function () {
      var dialog = document.querySelector('.media-library-widget-modal');
      var content = dialog && dialog.querySelector('.ui-dialog-content');
      return JSON.stringify([dialog && dialog.getBoundingClientRect(), content && content.scrollTop, content && content.scrollHeight]);
    }())
    JS;

  /**
   * Select an existing media item in a media library field.
   *
   * The field is named by its label or its ID, and the item by its whole name.
   * An item that is not on the first page of the library is looked for with the
   * library's name filter, on every page of its results.
   *
   * @code
   * When I select the media "Team photo" in the media library field "Image"
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[When('I select the media :name in the media library field :field')]
  public function mediaLibrarySelectMedia(string $name, string $field): void {
    $this->mediaLibraryOpen($field);
    $this->mediaLibraryGetItem($name, $field)->click();
    $this->mediaLibraryApplySelection($field);
  }

  /**
   * Upload a file as a new media item in a media library field.
   *
   * The file is looked for in the directory Mink's `files_path` parameter
   * names. It becomes an item of the first media type that accepts its
   * extension. An empty required text field of the new item, such as the
   * alternative text of an image, is filled in with the file name.
   *
   * @code
   * When I upload the file "photo.jpg" in the media library field "Image"
   * @endcode
   *
   * @actor:person
   * @javascript
   */
  #[When('I upload the file :file in the media library field :field')]
  public function mediaLibraryUploadFile(string $file, string $field): void {
    $path = $this->mediaLibraryGetFixture($file);

    $this->mediaLibraryOpen($field);
    $this->mediaLibraryAttachFile($path, $field);
    $this->mediaLibraryApplySelection($field);
  }

  /**
   * Get a media library field by its label or ID.
   *
   * @param string $field
   *   The label or the ID of the field.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The field's widget.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   */
  public function mediaLibraryGetField(string $field): NodeElement {
    $field = $this->stringFixStepArgument($field);
    $literal = (new Escaper())->escapeLiteral($field);
    $element = $this->getSession()->getPage()->find('xpath', sprintf('//*[contains(concat(" ", normalize-space(@class), " "), " js-media-library-widget ")][@id = %s or legend[normalize-space(.) = %s]]', $literal, $literal));

    if ($element === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), 'media library field', 'id|label', $field);
    }

    return $element;
  }

  /**
   * Open the media library dialog of a field.
   *
   * @param string $field
   *   The label or the ID of the field.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the page has no such field, the field accepts no more media, or the
   *   dialog does not open within the configured timeout.
   */
  public function mediaLibraryOpen(string $field): void {
    $this->browserDriverFor(JavascriptCapabilityInterface::class);

    $button = $this->mediaLibraryGetField($field)->find('css', '.js-media-library-open-button');

    if ($button === NULL || $button->hasAttribute('disabled')) {
      throw new ExpectationException(sprintf('The media library field "%s" does not accept more media.', $field), $this->getSession()->getDriver());
    }

    $button->click();
    $this->pageChangeWaitUntil(fn(): ?NodeElement => $this->pageFindVisibleElement(self::MEDIA_LIBRARY_DIALOG_SELECTOR), $this->mediaLibraryGetTimeout(), sprintf('The media library of the field "%s" did not open', $field));
    $this->mediaLibraryWaitForRequest();
  }

  /**
   * Get the element that selects an item in the open media library.
   *
   * @param string $name
   *   The whole name of the media item.
   * @param string $field
   *   The label or the ID of the field the library is open for.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The element to click.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When no media type of the library has the item.
   */
  public function mediaLibraryGetItem(string $name, string $field): NodeElement {
    $name = $this->stringFixStepArgument($name);

    do {
      $item = $this->mediaLibraryFindItem($name);
    } while ($item === NULL && $this->mediaLibraryOpenNextType());

    if ($item === NULL) {
      throw new ElementNotFoundException($this->getSession()->getDriver(), sprintf('media item of the media library field "%s"', $field), 'name', $name);
    }

    // The table display has no trigger and shows the checkbox instead.
    return $item->find('css', '.js-click-to-select-trigger') ?? $item->find('css', 'input[type="checkbox"]') ?? $item;
  }

  /**
   * Add a file to the open media library as a new media item.
   *
   * @param string $path
   *   The absolute path of the file.
   * @param string $field
   *   The label or the ID of the field the library is open for.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no media type of the library accepts the file, or the library
   *   rejects it.
   */
  public function mediaLibraryAttachFile(string $path, string $field): void {
    $file = basename($path);

    do {
      $input = $this->mediaLibraryFindFileInput($file);
    } while ($input === NULL && $this->mediaLibraryOpenNextType());

    if ($input === NULL) {
      throw new ExpectationException(sprintf('The media library field "%s" has no media type that accepts the file "%s".', $field, $file), $this->getSession()->getDriver());
    }

    $input->attachFile($path);
    $this->mediaLibraryWaitForRequest();

    if ($this->pageFindVisibleElement(self::MEDIA_LIBRARY_ADDED_SELECTOR) === NULL) {
      throw new ExpectationException(sprintf('The file "%s" was not uploaded in the media library field "%s".%s', $file, $field, $this->mediaLibraryFormatErrors()), $this->getSession()->getDriver());
    }

    $this->mediaLibraryFillRequiredInputs($file);
    $this->mediaLibraryRunDialogAction(self::MEDIA_LIBRARY_ADDED_SELECTOR, sprintf('The file "%s" was not saved in the media library field "%s"', $file, $field));
  }

  /**
   * Insert the selected items of the open media library into its field.
   *
   * @param string $field
   *   The label or the ID of the field the library is open for.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the library rejects the selection, or the field does not show it
   *   within the configured timeout.
   */
  public function mediaLibraryApplySelection(string $field): void {
    $count = $this->mediaLibraryCountItems($field);

    $this->mediaLibraryRunDialogAction(self::MEDIA_LIBRARY_DIALOG_SELECTOR, sprintf('The media library did not insert the selection into the field "%s"', $field));
    $this->pageChangeWaitUntil(fn(): bool => $this->mediaLibraryCountItems($field) > $count, $this->mediaLibraryGetTimeout(), sprintf('The media library field "%s" did not show the inserted media', $field));
  }

  /**
   * Count the media items a media library field holds.
   *
   * @param string $field
   *   The label or the ID of the field.
   *
   * @return int
   *   The number of items.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   *   When the page has no such field.
   */
  public function mediaLibraryCountItems(string $field): int {
    return count($this->mediaLibraryGetField($field)->findAll('css', '.js-media-library-item'));
  }

  /**
   * Open the media type after the one the open library shows.
   *
   * The dialog opens on the first media type of the field.
   *
   * @return bool
   *   FALSE when the library shows the last media type, or has only 1.
   */
  protected function mediaLibraryOpenNextType(): bool {
    $is_next = FALSE;

    foreach ($this->getSession()->getPage()->findAll('css', self::MEDIA_LIBRARY_DIALOG_SELECTOR . ' .js-media-library-menu a') as $link) {
      if ($is_next) {
        $link->click();
        $this->mediaLibraryWaitForRequest();

        return TRUE;
      }

      $is_next = $link->hasClass('active');
    }

    return FALSE;
  }

  /**
   * Find an item in the media type the open library shows.
   *
   * @param string $name
   *   The whole name of the media item.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The item, or NULL when the media type does not have it.
   */
  protected function mediaLibraryFindItem(string $name): ?NodeElement {
    $page = $this->getSession()->getPage();
    $xpath = sprintf(self::MEDIA_LIBRARY_ITEM_XPATH, (new Escaper())->escapeLiteral($this->stringNormalizeWhitespace($name)));
    $item = $page->find('xpath', $xpath);
    $filter = $page->find('css', '#media-library-content .views-exposed-form input[name="name"]');
    $submit = $page->find('css', '#media-library-content .views-exposed-form [type="submit"]');

    if ($item === NULL && $filter !== NULL && $submit !== NULL) {
      $this->savedValueRequireTextInput($filter, $name);
      $filter->setValue($name);
      $submit->click();
      $this->mediaLibraryWaitForRequest();
      $item = $page->find('xpath', $xpath);
    }

    // The filter matches a part of a name, so its results can fill more than
    // 1 page.
    while ($item === NULL && ($next = $page->find('css', self::MEDIA_LIBRARY_NEXT_PAGE_SELECTOR)) instanceof NodeElement) {
      $next->click();
      $this->mediaLibraryWaitForRequest();
      $item = $page->find('xpath', $xpath);
    }

    return $item;
  }

  /**
   * Get the path of the fixture to upload.
   *
   * The upload can type the name of the file into a field. The name counts as
   * written when the path in the step holds no saved value.
   *
   * @param string $file
   *   The path, as the step received it.
   *
   * @return string
   *   The absolute path.
   */
  protected function mediaLibraryGetFixture(string $file): string {
    $path = $this->fixtureDirectoryGetFile($file);

    if ($this->savedValueReplace($file, strval(...)) === NULL) {
      $this->savedValueAddWrittenText(basename($path));
    }

    return $path;
  }

  /**
   * Find the file input of the media type the open library shows.
   *
   * @param string $file
   *   The name of the file the input has to accept.
   *
   * @return \Behat\Mink\Element\NodeElement|null
   *   The input, or NULL when the media type takes no such file.
   */
  protected function mediaLibraryFindFileInput(string $file): ?NodeElement {
    $input = $this->getSession()->getPage()->find('css', self::MEDIA_LIBRARY_DIALOG_SELECTOR . ' .js-media-library-add-form input[type="file"]');

    if ($input === NULL || !$this->getSession()->evaluateScript('return ' . sprintf(self::MEDIA_LIBRARY_ACCEPTS_SCRIPT, json_encode($file)) . ';')) {
      return NULL;
    }

    return $input;
  }

  /**
   * Fill in the empty required text fields of the uploaded item.
   *
   * @param string $value
   *   The value to fill in.
   */
  protected function mediaLibraryFillRequiredInputs(string $value): void {
    $selector = sprintf('%1$s input[type="text"][required], %1$s textarea[required]', self::MEDIA_LIBRARY_ADDED_SELECTOR);

    foreach ($this->getSession()->getPage()->findAll('css', $selector) as $input) {
      if ($input->getValue() === '') {
        $this->savedValueRequireTextInput($input, $value);
        $input->setValue($value);
      }
    }
  }

  /**
   * Run the primary action of the open dialog, and wait for it to finish.
   *
   * The primary action is the first button of the dialog: it saves an uploaded
   * item, or inserts the selection.
   *
   * @param string $selector
   *   CSS selector of the element the action removes from the page.
   * @param string $failure
   *   What did not happen, as a sentence without its closing period.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the library reports an error, or the element is still visible after
   *   the configured timeout.
   */
  protected function mediaLibraryRunDialogAction(string $selector, string $failure): void {
    // A browser driver that clicks at coordinates misses a button that moves,
    // so a click that neither finishes the action nor shows an error is
    // repeated.
    $errors = $this->pageChangeWaitUntil(function () use ($selector): string {
      $this->pageFindVisibleElement(self::MEDIA_LIBRARY_DIALOG_SELECTOR . ' .ui-dialog-buttonpane button')?->click();
      $this->mediaLibraryWaitForRequest();

      return $this->pageFindVisibleElement($selector) instanceof NodeElement ? $this->mediaLibraryFormatErrors() : 'done';
    }, $this->mediaLibraryGetTimeout(), $failure);

    if ($errors !== 'done') {
      throw new ExpectationException($failure . '.' . $errors, $this->getSession()->getDriver());
    }
  }

  /**
   * Wait for the AJAX calls to finish and the dialog to stop moving.
   *
   * Drupal positions the dialog again after its content changes.
   */
  protected function mediaLibraryWaitForRequest(): void {
    $this->pageChangeWaitForAjax($this->mediaLibraryGetTimeout());

    $previous = NULL;
    $this->pageChangeWaitUntil(function () use (&$previous): bool {
      $layout = $this->getSession()->evaluateScript('return ' . self::MEDIA_LIBRARY_LAYOUT_SCRIPT . ';');
      $is_still = $layout === $previous;
      $previous = $layout;

      return $is_still;
    }, $this->mediaLibraryGetTimeout(), 'The dialog of the media library did not stop moving');
  }

  /**
   * Format the errors the open dialog shows for a failure message.
   *
   * @return string
   *   The errors with a leading space, or an empty string when there are none.
   */
  protected function mediaLibraryFormatErrors(): string {
    $errors = [];

    foreach ($this->getSession()->getPage()->findAll('css', self::MEDIA_LIBRARY_DIALOG_SELECTOR . ' .messages--error') as $message) {
      $errors[] = $message->getText();
    }

    // The text comes from the site and can hold terminal escape sequences.
    $text = trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub(implode(' ', $errors), 'UTF-8')));

    return $text === '' ? '' : ' The library reported: ' . mb_strimwidth($text, 0, self::MEDIA_LIBRARY_ERROR_LENGTH, '...', 'UTF-8');
  }

  /**
   * Return the longest time to wait for the media library, in seconds.
   *
   * Default: 10.
   */
  public function mediaLibraryGetTimeout(): int {
    return $this->getOptionInt('media_library', 'timeout');
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function mediaLibraryConfigSchema(): array {
    return [
      new Option('timeout', default: 10, description: 'The longest time, in seconds, the media library steps wait for each request of the dialog, such as opening it, uploading a file or inserting the selection.'),
    ];
  }

}
