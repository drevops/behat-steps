<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\RegionTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\HttpBrowser;

/**
 * Tests for RegionTrait.
 */
#[CoversTrait(RegionTrait::class)]
class RegionTraitTest extends UnitTestCase {

  /**
   * Tests which fields of a region take a saved value.
   *
   * @param string $type
   *   The type of the field.
   * @param bool $is_accepted
   *   Whether the region fills the field.
   */
  #[DataProvider('dataProviderSavedValueFillsNoFileInput')]
  public function testSavedValueFillsNoFileInput(string $type, bool $is_accepted): void {
    $field = $this->createStub(NodeElement::class);
    $field->method('getAttribute')->willReturn($type);
    $field->method('findAll')->willReturn([]);
    $field->method('getXpath')->willReturn('//input');
    $region = $this->createMock(NodeElement::class);
    $region->method('findField')->willReturn($field);
    $region->expects($is_accepted ? $this->once() : $this->never())->method('fillField')->with('Name', 'text.txt');
    $context = new RegionTraitTestImplementation();
    $context->region = $region;
    $context->savedValueSet('value', 'text.txt');

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value cannot fill a file input. Use a step that attaches a file.');
    }

    $context->regionFillField('Name', $context->savedValueSubstitute('{{ value }}'), 'content');
  }

  public static function dataProviderSavedValueFillsNoFileInput(): \Iterator {
    yield 'text field' => ['text', TRUE];
    yield 'file input' => ['file', FALSE];
  }

  public function testMissingFieldIsNotFilled(): void {
    $region = $this->createMock(NodeElement::class);
    $region->expects($this->never())->method('fillField');
    $context = new RegionTraitTestImplementation();
    $context->region = $region;

    $this->expectException(ElementNotFoundException::class);
    $this->expectExceptionMessage('Form field with id|name|label|value|placeholder "Name" not found.');

    $context->regionFillField('Name', 'text', 'content');
  }

}

/**
 * Test implementation of RegionTrait.
 */
class RegionTraitTestImplementation extends WebRawContext {

  use RegionTrait;

  /**
   * The region that regionGet() returns.
   */
  public ?NodeElement $region = NULL;

  /**
   * {@inheritdoc}
   */
  public function getSession($name = NULL): Session {
    return new Session(new BrowserKitDriver(new HttpBrowser()));
  }

  /**
   * {@inheritdoc}
   */
  public function regionGet(string $region): NodeElement {
    return $this->region ?? throw new \RuntimeException('Set the region double before the trait reaches it.');
  }

}
