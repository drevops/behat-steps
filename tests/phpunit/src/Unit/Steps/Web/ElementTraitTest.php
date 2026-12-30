<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\ElementTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests for ElementTrait.
 */
#[CoversTrait(ElementTrait::class)]
class ElementTraitTest extends UnitTestCase {

  /**
   * A test implementation of ElementTrait.
   */
  protected ElementTraitTestImplementation $testObject;

  /**
   * The page served by the session under test.
   */
  protected DocumentElement&MockObject $page;

  /**
   * The driver of the session under test.
   */
  protected DriverInterface&MockObject $driver;

  /**
   * The Mink instance holding the session under test.
   */
  protected Mink $mink;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->page = $this->createMock(DocumentElement::class);
    $this->driver = $this->createMock(DriverInterface::class);

    $session = $this->createMock(Session::class);
    $session->method('getPage')->willReturn($this->page);
    $session->method('getDriver')->willReturn($this->driver);

    $this->mink = new Mink(['default' => $session]);
    $this->mink->setDefaultSessionName('default');

    $this->testObject = new ElementTraitTestImplementation();
    $this->testObject->setMink($this->mink);
  }

  public function testAssertHeadingExistsThrowsWhenNoHeadingMatches(): void {
    $heading = $this->createMock(NodeElement::class);
    $heading->method('getText')->willReturn(' Archive ');
    $this->page->method('findAll')->with('css', 'h1, h2, h3, h4, h5, h6')->willReturn([$heading]);

    $this->expectException(ElementNotFoundException::class);
    $this->expectExceptionMessage('Heading with text "Latest news" not found.');

    $this->testObject->elementAssertHeadingExists('Latest news');
  }

  /**
   * Tests that the scroll alignment follows the configured option.
   *
   * @param array<string, mixed> $config
   *   The context's config argument.
   * @param string $expected
   *   The call the script sent to the browser has to make.
   */
  #[DataProvider('dataProviderScrollToFollowsTheAlignmentOption')]
  public function testScrollToFollowsTheAlignmentOption(array $config, string $expected): void {
    $this->driver->expects($this->once())->method('evaluateScript')->with($this->stringContains($expected));

    $context = new ElementTraitTestImplementation($config);
    $context->setMink($this->mink);

    $context->elementScrollTo('#footer');
  }

  public static function dataProviderScrollToFollowsTheAlignmentOption(): array {
    return [
      'centered by default' => [[], 'element.scrollIntoView({ behavior: "auto", block: "center", inline: "center" });'],
      'aligned to the top when switched off' => [['element' => ['scroll_into_view_center' => FALSE]], 'element.scrollIntoView(true);'],
    ];
  }

  public function testKeyboardFocusFailureMarksCutMarkup(): void {
    $this->page->method('find')->willReturn($this->createStub(NodeElement::class));
    $this->driver->expects($this->once())->method('evaluateScript')->with($this->stringContains("html.length > 200 ? html.substring(0, 200) + '...' : html"))->willReturn('<a href="/a">A</a>');

    $this->expectException(ExpectationException::class);

    $this->testObject->elementAssertHasKeyboardFocus('#field');
  }

  public function testSaveAttributeKeepsAnEmptyValue(): void {
    $element = $this->createMock(NodeElement::class);
    $element->method('getAttribute')->with('alt')->willReturn('');
    $this->page->method('find')->willReturn($element);

    $this->testObject->elementSaveAttribute('alt', 'img', 'alt_text');

    $this->assertSame('[]', $this->testObject->savedValueSubstitute('[{{ alt_text }}]'));
  }

  public function testSaveAttributeThrowsWhenTheAttributeIsMissing(): void {
    $element = $this->createMock(NodeElement::class);
    $element->method('getAttribute')->with('alt')->willReturn(NULL);
    $this->page->method('find')->willReturn($element);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The attribute "alt" does not exist on the element "img".');

    $this->testObject->elementSaveAttribute('alt', 'img', 'alt_text');
  }

  /**
   * Tests asserting the order of texts.
   *
   * @param string $content
   *   The text of the page.
   * @param array<int, list<string>> $rows
   *   The rows of the table.
   * @param class-string<\Throwable>|null $expected_exception
   *   The expected exception class, or NULL when the assertion passes.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderAssertTextsExistInOrder')]
  public function testAssertTextsExistInOrder(string $content, array $rows, ?string $expected_exception = NULL, string $expected_message = ''): void {
    $this->page->method('getText')->willReturn($content);

    if ($expected_exception === NULL) {
      $this->expectNotToPerformAssertions();
    }
    else {
      $this->expectException($expected_exception);
      $this->expectExceptionMessage($expected_message);
    }

    $this->testObject->elementAssertTextsExistInOrder(new TableNode($rows));
  }

  public static function dataProviderAssertTextsExistInOrder(): array {
    return [
      'in order' => ['Alpha Bravo Charlie', [['Alpha'], ['Bravo'], ['Charlie']]],
      '1 text' => ['Alpha Bravo', [['Bravo']]],
      'other text in between' => ['Alpha x Bravo', [['Alpha'], ['Bravo']]],
      'repeated' => ['Alpha Bravo Alpha', [['Alpha'], ['Bravo'], ['Alpha']]],
      'whitespace on the page' => ["Alpha\n\tOne Bravo", [['Alpha One'], ['Bravo']]],
      'multibyte' => ['Ābele Bērzs Ābele', [['Ābele'], ['Bērzs'], ['Ābele']]],
      'repeated too few times' => ['Alpha Bravo', [['Alpha'], ['Alpha']], ExpectationException::class, 'The text "Alpha" was not found after the text "Alpha".'],
      'overlapping' => ['Alpha One', [['Alpha One'], ['One']], ExpectationException::class, 'The text "One" was not found after the text "Alpha One".'],
      'first out of place' => ['Charlie Bravo Alpha', [['Alpha'], ['Bravo'], ['Charlie']], ExpectationException::class, 'The text "Bravo" was not found after the text "Alpha".'],
      'first missing' => ['Bravo', [['Alpha'], ['Bravo']], ExpectationException::class, 'The text "Alpha" was not found.'],
      'later missing' => ['Alpha', [['Alpha'], ['Bravo']], ExpectationException::class, 'The text "Bravo" was not found.'],
      'empty cell' => ['Alpha', [['Alpha'], ['']], \RuntimeException::class, 'The text in the row 2 of the table must not be empty.'],
      'form feed cell' => ['Alpha', [["\f"]], \RuntimeException::class, 'The text in the row 1 of the table must not be empty.'],
      '2 columns' => ['Alpha Bravo', [['Alpha', 'Bravo']], \RuntimeException::class, 'The table of texts must have 1 column, but 2 were given.'],
    ];
  }

}

/**
 * Test implementation of ElementTrait.
 */
class ElementTraitTestImplementation extends WebRawContext {

  use ElementTrait;

}
