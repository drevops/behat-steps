<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Element\TraversableElement;
use DrevOps\BehatSteps\Steps\Helper\Web\HeadingTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for HeadingTrait.
 */
#[CoversTrait(HeadingTrait::class)]
class HeadingTraitTest extends UnitTestCase {

  /**
   * A test implementation of HeadingTrait.
   */
  protected HeadingTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new HeadingTraitTestImplementation();
  }

  #[DataProvider('dataProviderFind')]
  public function testFind(array $texts, string $heading, ?int $expected_index): void {
    $headings = array_map(function (string $text): NodeElement {
      $element = $this->createStub(NodeElement::class);
      $element->method('getText')->willReturn($text);

      return $element;
    }, $texts);

    $container = $this->createMock(TraversableElement::class);
    $container->expects($this->once())->method('findAll')->with('css', 'h1, h2, h3, h4, h5, h6')->willReturn($headings);

    $found = $this->testObject->headingFind($container, $heading);

    $this->assertSame($expected_index === NULL ? NULL : $headings[$expected_index], $found);
  }

  public static function dataProviderFind(): array {
    return [
      'exact match' => [['Latest news', 'About'], 'About', 1],
      'whitespace around the text is ignored' => [['  Latest news '], 'Latest news', 0],
      'first of 2 matches' => [['About', 'About'], 'About', 0],
      'partial text does not match' => [['Latest news'], 'Latest', NULL],
      'case differs' => [['About'], 'about', NULL],
      'no headings' => [[], 'About', NULL],
    ];
  }

  /**
   * Tests matching a heading at the level its tag and attributes give it.
   *
   * @param string $tag
   *   The tag name of the element.
   * @param array<string, string> $attributes
   *   The attributes of the element.
   * @param int $level
   *   The level to look for.
   * @param bool $expected
   *   Whether the element matches.
   */
  #[DataProvider('dataProviderFindWithLevel')]
  public function testFindWithLevel(string $tag, array $attributes, int $level, bool $expected): void {
    $other = $this->createStub(NodeElement::class);
    $other->method('getText')->willReturn('Other');

    $element = $this->createStub(NodeElement::class);
    $element->method('getText')->willReturn(' About ');
    $element->method('getTagName')->willReturn($tag);
    $element->method('getAttribute')->willReturnCallback(static fn(string $name): ?string => $attributes[$name] ?? NULL);

    $container = $this->createMock(TraversableElement::class);
    $container->expects($this->once())->method('findAll')->with('css', 'h1, h2, h3, h4, h5, h6, [role]')->willReturn([$other, $element]);

    $this->assertSame($expected ? $element : NULL, $this->testObject->headingFindWithLevel($container, 'About', $level));
  }

  public static function dataProviderFindWithLevel(): array {
    return [
      'tag level' => ['h3', [], 3, TRUE],
      'uppercase tag' => ['H3', [], 3, TRUE],
      'another tag level' => ['h3', [], 2, FALSE],
      'aria-level on a tag' => ['h2', ['aria-level' => '4'], 4, TRUE],
      'aria-level hides the tag level' => ['h2', ['aria-level' => '4'], 2, FALSE],
      'aria-level above 6' => ['h2', ['aria-level' => '7'], 7, TRUE],
      'invalid aria-level on a tag' => ['h3', ['aria-level' => 'x'], 3, TRUE],
      'zero aria-level on a tag' => ['h3', ['aria-level' => '0'], 3, TRUE],
      'aria-level with a leading zero' => ['h2', ['aria-level' => '03'], 3, TRUE],
      'negative aria-level on a tag' => ['h3', ['aria-level' => '-1'], 3, TRUE],
      'empty role on a tag' => ['h3', ['role' => ''], 3, TRUE],
      'heading role on a tag' => ['h3', ['role' => 'heading'], 3, TRUE],
      'another role on a tag' => ['h3', ['role' => 'presentation'], 3, FALSE],
      'heading role with a level' => ['div', ['role' => 'heading', 'aria-level' => '3'], 3, TRUE],
      'uppercase heading role' => ['div', ['role' => 'Heading', 'aria-level' => '3'], 3, TRUE],
      'heading role without a level' => ['div', ['role' => 'heading'], 2, TRUE],
      'heading role listed first' => ['div', ['role' => 'heading note'], 2, TRUE],
      'heading role listed second' => ['div', ['role' => 'note heading'], 2, FALSE],
    ];
  }

}

/**
 * Test implementation of HeadingTrait.
 */
class HeadingTraitTestImplementation {

  use HeadingTrait;

}
