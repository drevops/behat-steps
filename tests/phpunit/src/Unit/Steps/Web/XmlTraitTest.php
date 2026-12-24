<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\PyStringNode;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Web\XmlTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\HttpBrowser;

/**
 * Tests for XmlTrait.
 */
#[CoversTrait(XmlTrait::class)]
class XmlTraitTest extends UnitTestCase {

  /**
   * A test implementation of XmlTrait.
   */
  protected XmlTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new XmlTraitTestImplementation();
  }

  public function testPrintLastResponseEscapesControlCharacters(): void {
    $document = new \DOMDocument('1.0', 'UTF-8');
    $document->loadXML("<?xml version=\"1.0\" encoding=\"UTF-8\"?><root>a\u{9B}31mb</root>");
    $this->testObject->testSetDocument($document, '<root/>');

    $this->expectOutputRegex('#<root>a 31mb</root>#');

    $this->testObject->xmlPrintLastResponse();
  }

  public function testPrintLastResponseThrowsWhenSaveFails(): void {
    $this->testObject->testSetDocument(new UnserializableDomDocument(), '<root/>');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Failed to format the XML response.');

    $this->testObject->xmlPrintLastResponse();
  }

  /**
   * Tests that a schema with a saved value loads no other document.
   *
   * @param string $method
   *   The step method.
   * @param string $schema
   *   The schema, with '%s' in place of the file it refers to.
   * @param bool $has_saved_value
   *   Whether a saved value holds the name of the file.
   */
  #[DataProvider('dataProviderSchemaReference')]
  public function testSchemaReference(string $method, string $schema, bool $has_saved_value): void {
    $this->writeFixture('note.xsd', '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:element name="note" type="xs:string"/></xs:schema>');
    $this->writeFixture('note.rng', '<element name="note" xmlns="http://relaxng.org/ns/structure/1.0"><text/></element>');
    $document = new \DOMDocument();
    $document->loadXML('<note>text</note>');
    $this->testObject->testSetDocument($document, '<note/>');
    $this->testObject->savedValueSet('directory', static::$tmp);
    $line = $has_saved_value ? $this->testObject->savedValueSubstitute(sprintf($schema, '{{ directory }}')) : sprintf($schema, static::$tmp);
    $has_failed = FALSE;

    libxml_use_internal_errors(TRUE);

    try {
      $this->testObject->{$method}(new PyStringNode([$line], 1));
    }
    catch (ExpectationException) {
      $has_failed = TRUE;
    }
    finally {
      libxml_use_internal_errors(FALSE);
    }

    $this->assertSame($has_saved_value, $has_failed);
  }

  public static function dataProviderSchemaReference(): \Iterator {
    $xsd = '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:include schemaLocation="%s/note.xsd"/></xs:schema>';
    $relax_ng = '<externalRef href="%s/note.rng" xmlns="http://relaxng.org/ns/structure/1.0"/>';

    yield 'written XSD reference' => ['xmlAssertMatchesXsd', $xsd, FALSE];
    yield 'saved XSD reference' => ['xmlAssertMatchesXsd', $xsd, TRUE];
    yield 'written RelaxNG reference' => ['xmlAssertMatchesRelaxNg', $relax_ng, FALSE];
    yield 'saved RelaxNG reference' => ['xmlAssertMatchesRelaxNg', $relax_ng, TRUE];
  }

  public function testSchemaAcceptsSavedValue(): void {
    $document = new \DOMDocument();
    $document->loadXML('<note>42</note>');
    $this->testObject->testSetDocument($document, '<note/>');
    $this->testObject->savedValueSet('id', '42');

    $this->testObject->xmlAssertMatchesRelaxNg(new PyStringNode([$this->testObject->savedValueSubstitute('<element name="note" xmlns="http://relaxng.org/ns/structure/1.0"><value>{{ id }}</value></element>')], 1));

    $this->addToAssertionCount(1);
  }

}

/**
 * Test implementation of XmlTrait.
 */
class XmlTraitTestImplementation extends WebRawContext {

  use XmlTrait;

  /**
   * {@inheritdoc}
   */
  public function httpRestSession(): Session {
    return new Session(new BrowserKitDriver(new HttpBrowser()));
  }

  /**
   * Installs a document as the one loaded for the test content.
   *
   * Content and document set together make xmlEnsureDocument() keep the
   * document instead of loading the content.
   *
   * @param \DOMDocument $document
   *   The document to install.
   * @param string $content
   *   The test content the document stands for.
   */
  public function testSetDocument(\DOMDocument $document, string $content): void {
    $this->xmlTestContent = $content;
    $this->xmlDocument = $document;
  }

}

/**
 * A document whose saveXML() always fails.
 */
class UnserializableDomDocument extends \DOMDocument {

  /**
   * {@inheritdoc}
   */
  // phpcs:ignore Drupal.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
  public function saveXML(?\DOMNode $node = NULL, int $options = 0): string|false {
    return FALSE;
  }

}
