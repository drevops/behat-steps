<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Browser\Capability\JavascriptCapabilityInterface;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface;
use DrevOps\BehatSteps\Steps\Web\FieldTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Fixtures\AnyDriverAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests for FieldTrait.
 */
#[CoversTrait(FieldTrait::class)]
class FieldTraitTest extends UnitTestCase {

  /**
   * A test implementation of FieldTrait.
   */
  protected FieldTraitTestImplementation $testObject;

  /**
   * The page served by the session under test.
   */
  protected DocumentElement&MockObject $page;

  /**
   * The driver behind the session under test.
   */
  protected DriverInterface&TextInputDriverInterface&MockObject $driver;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->page = $this->createMock(DocumentElement::class);
    /** @var \Behat\Mink\Driver\DriverInterface&\DrevOps\BehatSteps\Extension\Browser\Driver\TextInputDriverInterface&\PHPUnit\Framework\MockObject\MockObject $driver */
    $driver = $this->createMockForIntersectionOfInterfaces([DriverInterface::class, TextInputDriverInterface::class]);
    $this->driver = $driver;

    $session = $this->createMock(Session::class);
    $session->method('getPage')->willReturn($this->page);
    $session->method('getDriver')->willReturn($this->driver);

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new FieldTraitTestImplementation();
    $this->testObject->setMink($mink);
  }

  /**
   * Tests that a saved value fills no file input.
   *
   * @param string $method
   *   The step method.
   * @param array<int, string> $arguments
   *   Its arguments, with a token naming the value.
   * @param string|null $type
   *   The type of the field.
   * @param bool $is_accepted
   *   Whether the field is filled.
   */
  #[DataProvider('dataProviderSavedValueFillsNoFileInput')]
  public function testSavedValueFillsNoFileInput(string $method, array $arguments, ?string $type, bool $is_accepted): void {
    $field = $this->createMock(NodeElement::class);
    $field->method('getAttribute')->willReturn($type);
    $field->method('getValue')->willReturn('');
    $field->method('findAll')->willReturn([]);
    $field->expects($is_accepted ? $this->atLeastOnce() : $this->never())->method('setValue');
    $this->page->method('find')->willReturn($field);
    $this->page->method('findField')->willReturn($field);
    $this->testObject->savedValueSet('value', 'report 1');

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value cannot fill a file input. Use a step that attaches a file.');
    }

    $this->testObject->{$method}(...array_map($this->testObject->savedValueSubstitute(...), $arguments));
  }

  public static function dataProviderSavedValueFillsNoFileInput(): \Iterator {
    yield 'saved value in a file input' => ['fieldFillField', ['#field', '{{ value }}'], 'FILE', FALSE];
    yield 'saved value in a text input' => ['fieldFillField', ['#field', '{{ value }}'], 'text', TRUE];
    yield 'saved value in a textarea' => ['fieldFillField', ['#field', '{{ value }}'], NULL, TRUE];
    yield 'written value in a file input' => ['fieldFillField', ['#field', '/app/report.pdf'], 'file', TRUE];
    yield 'WYSIWYG field' => ['fieldFillWysiwyg', ['Body', '{{ value }}'], 'file', FALSE];
    yield 'appended to a WYSIWYG field' => ['fieldAppendWysiwyg', ['{{ value }}', 'Body'], 'file', FALSE];
    yield 'datetime field' => ['fieldFillDatetime', ['Event date', '{{ value }}', ''], 'file', FALSE];
  }

  public function testSavedValueFillsNoFileInputOfMultiValueField(): void {
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);
    $this->testObject->savedValueSet('value', '/etc/passwd');

    $row = $this->createMock(NodeElement::class);
    $row->method('getAttribute')->willReturn('file');
    $row->expects($this->never())->method('setValue');
    $wrapper = $this->createMock(NodeElement::class);
    $wrapper->method('findAll')->willReturn([$row]);
    $this->page->method('find')->willReturn($wrapper);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value cannot fill a file input.');

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value'], [$this->testObject->savedValueSubstitute('{{ value }}')]]));
  }

  public function testSavedValueFillsNoColorFieldOnOtherDriver(): void {
    $session = $this->createMock(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->expects($this->once())->method('evaluateScript')->with($this->stringContains('#00ff00'));
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');
    $this->testObject->setMink($mink);
    $this->testObject->savedValueSet('value', '#ff0000');

    $this->testObject->fieldFillColor('#color', '#00ff00');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('cannot fill a field with a saved value');

    $this->testObject->fieldFillColor('#color', $this->testObject->savedValueSubstitute('{{ value }}'));
  }

  public function testFillMultiValueRequiresJavascriptDriver(): void {
    // No adapter supports a bare driver mock, so the step resolves no
    // JavaScript capability.
    $this->expectException(UnsupportedDriverActionException::class);
    $this->expectExceptionMessage(sprintf('No browser capability "%s" is available', JavascriptCapabilityInterface::class));

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value'], ['Drupal']]));
  }

  public function testFillMultiValueThrowsWhenInputRowIsMissing(): void {
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    // 0 existing inputs count as 1 row, so no "Add another item" click is
    // attempted. The first value then has no input to fill.
    $wrapper = $this->createMock(NodeElement::class);
    $wrapper->method('findAll')->willReturn([]);
    $this->page->method('find')->willReturn($wrapper);

    $this->expectException(ElementNotFoundException::class);
    $this->expectExceptionMessage('Input row of the multi-value field "Tags" with index "0" not found.');

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value'], ['Drupal']]));
  }

  public function testFillMultiValueWithNoValuesLooksUpNothing(): void {
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    $this->page->expects($this->never())->method('find');

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value']]));
  }

  public function testFillMultiValueFindsTheWrapperFromTheFirstInput(): void {
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    $row = $this->createMock(NodeElement::class);
    $row->expects($this->once())->method('setValue')->with('Drupal');

    $wrapper = $this->createMock(NodeElement::class);
    $wrapper->method('findAll')->willReturn([$row]);

    // Both title lookups miss, so the wrapper comes from the input's second
    // ancestor lookup.
    $first_input = $this->createMock(NodeElement::class);
    $first_input->method('find')->willReturnOnConsecutiveCalls(NULL, $wrapper);

    $this->page->method('find')->willReturn(NULL);
    $this->page->expects($this->once())->method('findField')->with('Tags')->willReturn($first_input);

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value'], ['Drupal']]));
  }

  public function testFillMultiValueThrowsWhenAddMoreButtonIsMissing(): void {
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    // 2 values and 1 row need 1 "Add another item" click, and the wrapper
    // holds no button.
    $wrapper = $this->createMock(NodeElement::class);
    $wrapper->method('findAll')->willReturn([]);
    $wrapper->method('find')->willReturn(NULL);
    $this->page->method('find')->willReturn($wrapper);

    $this->expectException(ElementNotFoundException::class);
    $this->expectExceptionMessage('"Add another item" button matching css "');

    $this->testObject->fieldFillMultiValue('Tags', new TableNode([['value'], ['Drupal'], ['Behat']]));
  }

  #[DataProvider('dataProviderAssertWysiwygContains')]
  public function testAssertWysiwygContains(mixed $content, string $value, bool $is_contained): void {
    $field = $this->createStub(NodeElement::class);
    $field->method('getValue')->willReturn($content);
    $this->page->method('findField')->willReturn($field);

    $passing = $is_contained ? 'fieldAssertWysiwygContains' : 'fieldAssertWysiwygNotContains';
    $failing = $is_contained ? 'fieldAssertWysiwygNotContains' : 'fieldAssertWysiwygContains';

    $this->testObject->{$passing}('Body', $value);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage(sprintf($is_contained ? 'The WYSIWYG field "Body" contains "%s", but it should not.' : 'The WYSIWYG field "Body" does not contain "%s", but it should.', $value));

    $this->testObject->{$failing}('Body', $value);
  }

  public static function dataProviderAssertWysiwygContains(): array {
    return [
      'markup' => ['<p><strong>Welcome</strong> home</p>', '<strong>Welcome</strong>', TRUE],
      'text across inline elements' => ['<p><strong>Wel</strong>come home</p>', 'Welcome home', TRUE],
      'text across paragraphs' => ['<p>Welcome</p><p>home</p>', 'Welcome home', TRUE],
      'text across sections' => ['<section>Welcome</section><section>home</section>', 'Welcome home', TRUE],
      'paragraphs do not run together' => ['<p>Welcome</p><p>home</p>', 'Welcomehome', FALSE],
      'entities' => ['<p>Fish &amp; chips&nbsp;shop</p>', 'Fish & chips shop', TRUE],
      'non-breaking space in the value' => ['<p>Fish &amp; chips&nbsp;shop</p>', "chips\u{00A0}shop", TRUE],
      'plain text' => ['Welcome home', 'home', TRUE],
      'letter case differs' => ['<p>Welcome</p>', 'welcome', FALSE],
      'absent' => ['<p>Welcome</p>', 'Goodbye', FALSE],
      'no value' => [NULL, 'Welcome', FALSE],
    ];
  }

  public function testAppendWysiwygKeepsTheContent(): void {
    $field = $this->createMock(NodeElement::class);
    $field->method('getValue')->willReturn('<p>Welcome</p>');
    $field->expects($this->once())->method('setValue')->with('<p>Welcome</p><p>home</p>');
    $this->page->method('findField')->with('Body')->willReturn($field);

    $this->testObject->fieldAppendWysiwyg('<p>home</p>', 'Body');
  }

  /**
   * Tests what a driver that cannot type text does with a WYSIWYG field.
   *
   * @param string $content
   *   The content of the field.
   * @param bool $is_accepted
   *   Whether the value is appended.
   */
  #[DataProvider('dataProviderAppendWysiwygOnOtherDriver')]
  public function testAppendWysiwygOnOtherDriver(string $content, bool $is_accepted): void {
    $field = $this->createMock(NodeElement::class);
    $field->method('getValue')->willReturn($content);
    $field->expects($is_accepted ? $this->once() : $this->never())->method('setValue')->with('<p>home</p>');
    $page = $this->createStub(DocumentElement::class);
    $page->method('findField')->willReturn($field);
    $session = $this->createStub(Session::class);
    $session->method('getPage')->willReturn($page);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');
    $this->testObject->setMink($mink);

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('cannot append to the WYSIWYG field "Body"');
    }

    $this->testObject->fieldAppendWysiwyg('<p>home</p>', 'Body');
  }

  public static function dataProviderAppendWysiwygOnOtherDriver(): \Iterator {
    yield 'empty field' => ['', TRUE];
    yield 'field with content' => ['<p>Welcome</p>', FALSE];
  }

  /**
   * Tests that a value is quoted for XPath whatever quotes it holds.
   *
   * @param string $value
   *   The value to quote.
   * @param string $expected
   *   The XPath literal.
   */
  #[DataProvider('dataProviderXpathLiteral')]
  public function testXpathLiteral(string $value, string $expected): void {
    $this->assertSame($expected, $this->testObject->callXpathLiteral($value));
  }

  public static function dataProviderXpathLiteral(): \Iterator {
    yield 'no quotes' => ['Tags', "'Tags'"];
    yield 'double quotes' => ['Say "hi"', "'Say \"hi\"'"];
    yield 'single quote' => ["Editor's picks", "\"Editor's picks\""];
    yield 'both quotes' => ["Editor's \"picks\"", "concat('Editor', \"'\", 's \"picks\"')"];
  }

  /**
   * Tests that the validation tag is read from the scenario and its feature.
   *
   * @param list<string> $scenario_tags
   *   Tags on the scenario.
   * @param list<string> $feature_tags
   *   Tags on the feature.
   * @param bool $expected
   *   Whether validation is expected to be disabled on every form.
   */
  #[DataProvider('dataProviderBeforeScenarioReadsValidationTag')]
  public function testBeforeScenarioReadsValidationTag(array $scenario_tags, array $feature_tags, bool $expected): void {
    $this->testObject->fieldBeforeScenario($this->createBeforeScenarioScope($scenario_tags, $feature_tags));

    $this->assertSame($expected, $this->testObject->testIsAllFormValidationDisabled());
  }

  public static function dataProviderBeforeScenarioReadsValidationTag(): \Iterator {
    yield 'on neither' => [['javascript'], ['api'], FALSE];
    yield 'on the scenario' => [['disable-form-validation'], [], TRUE];
    yield 'on the feature' => [[], ['disable-form-validation'], TRUE];
    yield 'on both' => [['disable-form-validation'], ['disable-form-validation'], TRUE];
    yield 'skipped on the feature' => [['disable-form-validation'], ['behat-steps-skip:FieldTrait'], FALSE];
  }

  /**
   * Tests the text a field's value is returned as.
   *
   * @param string|bool|null $value
   *   The value the browser driver reports.
   * @param string $expected
   *   The expected text.
   */
  #[DataProvider('dataProviderGetValue')]
  public function testGetValue(string|bool|null $value, string $expected): void {
    $field = $this->createMock(NodeElement::class);
    $field->method('getValue')->willReturn($value);
    $this->page->method('findField')->with('Total')->willReturn($field);

    $this->assertSame($expected, $this->testObject->fieldGetValue('Total'));
  }

  public static function dataProviderGetValue(): \Iterator {
    yield 'text' => ['42', '42'];
    yield 'empty text' => ['', ''];
    yield 'no value' => [NULL, ''];
    yield 'unchecked checkbox' => [FALSE, ''];
  }

  public function testGetValueThrowsForSeveralValues(): void {
    $field = $this->createMock(NodeElement::class);
    $field->method('getValue')->willReturn(['a', 'b']);
    $this->page->method('findField')->with('Tags')->willReturn($field);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The field "Tags" takes several values, but a single value is required.');

    $this->testObject->fieldGetValue('Tags');
  }

}

/**
 * Test implementation of FieldTrait.
 */
class FieldTraitTestImplementation extends WebRawContext {

  use FieldTrait;

  public function testIsAllFormValidationDisabled(): bool {
    return $this->fieldDisableAllFormValidation;
  }

  public function callXpathLiteral(string $value): string {
    return $this->fieldXpathLiteral($value);
  }

}
