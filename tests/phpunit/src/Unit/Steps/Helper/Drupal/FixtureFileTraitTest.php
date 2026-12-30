<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Drupal;

use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\DatetimeHandler;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\ImageHandler;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistryInterface;
use DrevOps\BehatSteps\Steps\Helper\Drupal\FixtureFileTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests resolving a fixture file path for a field that stores a file.
 */
#[CoversTrait(FixtureFileTrait::class)]
class FixtureFileTraitTest extends UnitTestCase {

  /**
   * A host composing the trait under test.
   */
  protected FixtureFileTraitTestImplementation $testObject;

  /**
   * Per-test fixtures directory, with trailing separator.
   */
  protected string $fixturesPath;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new FixtureFileTraitTestImplementation();
    $this->testObject->setParameters(['drupal' => ['field_handlers' => ['svg_image' => ImageHandler::class, 'rating' => DatetimeHandler::class]]]);
    $this->fixturesPath = static::$tmp . DIRECTORY_SEPARATOR;
  }

  /**
   * Creates fixture files with placeholder content in the fixtures directory.
   *
   * @param array<int, string> $paths
   *   Paths to create, relative to the per-test fixtures directory. Missing
   *   parent directories are created.
   */
  protected function createFixtureFiles(array $paths): void {
    foreach ($paths as $path) {
      $this->writeFixture($path, 'fixture content');
    }
  }

  #[DataProvider('dataProviderLooksLikeCompoundCell')]
  public function testLooksLikeCompoundCell(string $value, bool $expected): void {
    $this->assertSame($expected, $this->testObject->callLooksLikeCompoundCell($value));
  }

  public static function dataProviderLooksLikeCompoundCell(): array {
    return [
      'plain basename' => ['document.pdf', FALSE],
      'empty string' => ['', FALSE],
      'colon without quote' => ['foo:bar', FALSE],
      'colon with quote in middle' => ['some text with key:"value" inside', FALSE],
      'target_id with quoted value' => ['target_id:"foo.jpg"', TRUE],
      'target_id with spaces' => ['target_id : "foo.jpg"', TRUE],
      'compound with extra columns' => ['target_id:"foo.jpg", alt:"A"', TRUE],
      'token shape' => ['target_id:[node:1]', TRUE],
      'uppercase key' => ['TARGET_ID:"foo.jpg"', TRUE],
      'leading whitespace' => ['  target_id:"foo.jpg"', TRUE],
      'key starting with digit' => ['1key:"foo.jpg"', FALSE],
      'numeric like value' => ['12345', FALSE],
    ];
  }

  #[DataProvider('dataProviderExpandCompoundCellFixtures')]
  public function testExpandCompoundCellFixtures(string $value, array $existing_fixture_files, array $existing_managed_basenames, string $expected_template): void {
    $this->createFixtureFiles($existing_fixture_files);

    $this->testObject->managedBasenames = $existing_managed_basenames;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);

    $expected = str_replace('{FIXTURES}', $this->fixturesPath, $expected_template);
    $actual = $this->testObject->callExpandCompoundCell($value);

    $this->assertSame($expected, $actual);
  }

  public static function dataProviderExpandCompoundCellFixtures(): array {
    return [
      'rewrites target_id to fixture path when file exists' => [
        'target_id:"text.txt", description:"My file"',
        ['text.txt'],
        [],
        'target_id:"{FIXTURES}text.txt", description:"My file"',
      ],
      'leaves cell unchanged when fixture file is missing' => [
        'target_id:"missing.txt", description:"My file"',
        [],
        [],
        'target_id:"missing.txt", description:"My file"',
      ],
      'leaves cell unchanged when managed file already exists' => [
        'target_id:"text.txt", description:"My file"',
        ['text.txt'],
        ['text.txt'],
        'target_id:"text.txt", description:"My file"',
      ],
      'rewrites target_id for a fixture in a subdirectory' => [
        'target_id:"sub/text.txt", description:"My file"',
        ['sub/text.txt'],
        [],
        'target_id:"{FIXTURES}sub/text.txt", description:"My file"',
      ],
      'leaves target_id unchanged when the subdirectory fixture is missing' => [
        'target_id:"sub/missing.txt", description:"My file"',
        [],
        [],
        'target_id:"sub/missing.txt", description:"My file"',
      ],
      'leaves target_id unchanged for a stream wrapper uri' => [
        'target_id:"public://text.txt", description:"My file"',
        ['text.txt'],
        [],
        'target_id:"public://text.txt", description:"My file"',
      ],
      'leaves target_id unchanged for an absolute path' => [
        'target_id:"/var/www/text.txt", description:"My file"',
        ['text.txt'],
        [],
        'target_id:"/var/www/text.txt", description:"My file"',
      ],
      'leaves target_id unchanged when traversal escapes the fixtures directory' => [
        'target_id:"../outside.txt", description:"My file"',
        ['../outside.txt'],
        [],
        'target_id:"../outside.txt", description:"My file"',
      ],
      'leaves cell unchanged when no target_id key present' => [
        'alt:"description only", description:"No file"',
        ['text.txt'],
        [],
        'alt:"description only", description:"No file"',
      ],
      'handles image compound with alt sibling' => [
        'target_id:"image.png", alt:"Some alt"',
        ['image.png'],
        [],
        'target_id:"{FIXTURES}image.png", alt:"Some alt"',
      ],
      'rewrites multiple records separated by semicolons' => [
        'target_id:"text.txt", description:"One"; target_id:"image.png", alt:"Two"',
        ['text.txt', 'image.png'],
        [],
        'target_id:"{FIXTURES}text.txt", description:"One"; target_id:"{FIXTURES}image.png", alt:"Two"',
      ],
    ];
  }

  #[DataProvider('dataProviderExpandEntityFieldsFixtures')]
  public function testExpandEntityFieldsFixtures(array $existing_fixture_files, array $existing_managed_basenames, array $field_types, array $stub_values, callable $expected_factory): void {
    $this->createFixtureFiles($existing_fixture_files);

    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn($field_types);

    $this->testObject->managedBasenames = $existing_managed_basenames;
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);

    $stub = new EntityStub('node', 'article', $stub_values);

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame($expected_factory($this->fixturesPath), $stub->getValues());
  }

  public static function dataProviderExpandEntityFieldsFixtures(): array {
    return [
      'rewrites bare scalar file' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'document.pdf'],
        static fn(string $f): array => ['field_file' => $f . 'document.pdf'],
      ],
      'rewrites every entry in a multi-value scalar file list' => [
        ['document.pdf', 'image.png'],
        [],
        ['field_files' => 'file'],
        ['field_files' => ['document.pdf', 'image.png']],
        static fn(string $f): array => ['field_files' => [$f . 'document.pdf', $f . 'image.png']],
      ],
      'rewrites target_id in a single keyed record' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => ['target_id' => 'document.pdf', 'description' => 'My doc']],
        static fn(string $f): array => ['field_file' => ['target_id' => $f . 'document.pdf', 'description' => 'My doc']],
      ],
      'rewrites target_id in every entry of a multi-value compound list' => [
        ['document.pdf', 'image.png'],
        [],
        ['field_files' => 'file'],
        [
          'field_files' => [
            ['target_id' => 'document.pdf', 'description' => 'A'],
            ['target_id' => 'image.png', 'description' => 'B'],
          ],
        ],
        static fn(string $f): array => [
          'field_files' => [
            ['target_id' => $f . 'document.pdf', 'description' => 'A'],
            ['target_id' => $f . 'image.png', 'description' => 'B'],
          ],
        ],
      ],
      'leaves non-file field values unchanged' => [
        ['document.pdf'],
        [],
        ['title' => 'string'],
        ['title' => 'document.pdf'],
        static fn(string $f): array => ['title' => 'document.pdf'],
      ],
      'leaves missing fixture file unchanged' => [
        [],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'missing.pdf'],
        static fn(string $f): array => ['field_file' => 'missing.pdf'],
      ],
      'leaves managed-file basenames unchanged' => [
        ['document.pdf'],
        ['document.pdf'],
        ['field_file' => 'file'],
        ['field_file' => 'document.pdf'],
        static fn(string $f): array => ['field_file' => 'document.pdf'],
      ],
      'rewrites raw compound cell string in target_id segment' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'target_id:"document.pdf", description:"A"'],
        static fn(string $f): array => ['field_file' => 'target_id:"' . $f . 'document.pdf", description:"A"'],
      ],
      'rewrites a fixture in a subdirectory' => [
        ['sub/document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'sub/document.pdf'],
        static fn(string $f): array => ['field_file' => $f . 'sub/document.pdf'],
      ],
      'rewrites a fixture nested several directories deep' => [
        ['sub/nested/image.png'],
        [],
        ['field_image' => 'image'],
        ['field_image' => 'sub/nested/image.png'],
        static fn(string $f): array => ['field_image' => $f . 'sub/nested/image.png'],
      ],
      'rewrites every entry in a multi-value list of subdirectory fixtures' => [
        ['sub/document.pdf', 'sub/image.png'],
        [],
        ['field_files' => 'file'],
        ['field_files' => ['sub/document.pdf', 'sub/image.png']],
        static fn(string $f): array => ['field_files' => [$f . 'sub/document.pdf', $f . 'sub/image.png']],
      ],
      'leaves missing subdirectory fixture unchanged' => [
        [],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'sub/missing.pdf'],
        static fn(string $f): array => ['field_file' => 'sub/missing.pdf'],
      ],
      'leaves stream wrapper uri unchanged' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => 'public://document.pdf'],
        static fn(string $f): array => ['field_file' => 'public://document.pdf'],
      ],
      'leaves absolute path unchanged' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => '/var/www/document.pdf'],
        static fn(string $f): array => ['field_file' => '/var/www/document.pdf'],
      ],
      'leaves traversal escaping the fixtures directory unchanged' => [
        ['../outside.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => '../outside.pdf'],
        static fn(string $f): array => ['field_file' => '../outside.pdf'],
      ],
      'skips a delta that carries no path and rewrites the rest' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => ['', 'document.pdf']],
        static fn(string $f): array => ['field_file' => ['', $f . 'document.pdf']],
      ],
      'rewrites a keyed record that indexes its path at zero' => [
        ['document.pdf'],
        [],
        ['field_file' => 'file'],
        ['field_file' => [0 => 'document.pdf', 'description' => 'One']],
        static fn(string $f): array => ['field_file' => [0 => $f . 'document.pdf', 'description' => 'One']],
      ],
    ];
  }

  /**
   * Tests which field types have their fixture paths expanded.
   *
   * @param string $field_type
   *   The type of the field.
   * @param array<int, string>|string $value
   *   The value of the field.
   * @param array<int, string>|string $expected
   *   The value expected, with '{FIXTURES}' for the fixtures directory.
   */
  #[DataProvider('dataProviderFieldTypesAreExpanded')]
  public function testFieldTypesAreExpanded(string $field_type, array|string $value, array|string $expected): void {
    $this->createFixtureFiles(['document.pdf', 'sub/image.png']);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_file' => $field_type]);
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $stub = new EntityStub('node', 'article', ['field_file' => $value]);

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame(str_replace('{FIXTURES}', $this->fixturesPath, $expected), $stub->getValue('field_file'));
  }

  public static function dataProviderFieldTypesAreExpanded(): \Iterator {
    $shapes = [
      'plain value' => ['sub/image.png', '{FIXTURES}sub/image.png'],
      'list' => [['document.pdf', 'sub/image.png'], ['{FIXTURES}document.pdf', '{FIXTURES}sub/image.png']],
      'compound cell' => ['target_id:"sub/image.png", alt:"A"', 'target_id:"{FIXTURES}sub/image.png", alt:"A"'],
    ];

    foreach ($shapes as $shape => [$value, $expected]) {
      foreach (['file', 'image', 'supported_image', 'svg_image'] as $field_type) {
        yield sprintf('%s of the type %s', $shape, $field_type) => [$field_type, $value, $expected];
      }

      foreach (['string', 'rating'] as $field_type) {
        yield sprintf('%s of the type %s', $shape, $field_type) => [$field_type, $value, $value];
      }
    }
  }

  /**
   * Tests a file field cell that holds a saved value.
   *
   * @param string $field_type
   *   The type of the field.
   * @param string $cell
   *   The cell, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string|null $expected
   *   The cell expected, or NULL when it is rejected.
   */
  #[DataProvider('dataProviderSavedValueInFileField')]
  public function testSavedValueInFileField(string $field_type, string $cell, string $value, ?string $expected): void {
    $this->createFixtureFiles(['document.pdf', 'private.pdf', 'a"b.pdf', 'sub/a"b.pdf']);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_file' => $field_type]);
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $this->testObject->managedBasenames = ['managed.pdf'];
    $this->testObject->savedValueSet('value', $value);
    $stub = new EntityStub('node', 'article', ['field_file' => $this->testObject->savedValueSubstitute($cell)]);

    if ($expected === NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('A saved value in the field "field_file" must not hold a URL scheme, an absolute path or a ".." segment');
    }

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame(str_replace('{FIXTURES}', $this->fixturesPath, (string) $expected), $stub->getValue('field_file'));
  }

  public static function dataProviderSavedValueInFileField(): \Iterator {
    foreach (['file', 'image', 'supported_image', 'svg_image'] as $field_type) {
      yield 'file name of the type ' . $field_type => [$field_type, '{{ value }}', 'document.pdf', '{FIXTURES}document.pdf'];
      yield 'name in a compound cell of the type ' . $field_type => [$field_type, 'target_id:"{{ value }}", description:"A"', 'document.pdf', 'target_id:"{FIXTURES}document.pdf", description:"A"'];
      yield 'managed file in a compound cell of the type ' . $field_type => [$field_type, 'target_id:"{{ value }}"', 'managed.pdf', 'target_id:"managed.pdf"'];
      yield 'quote in a compound cell of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:"{{ value }}"', 'a", target_id:"private.pdf', 'target_id:"{FIXTURES}document.pdf", description:"a\", target_id:\"private.pdf"'];
      yield 'text beside a token of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", alt:[a:b] ; target_id : "a\\\\{{ value }}"', 'b"c', 'target_id:"{FIXTURES}document.pdf", alt:[a:b] ; target_id : "a\\\\b\"c"'];
      yield 'line break beside a colon of the type ' . $field_type => [$field_type, "target_id:\"document.pdf\", description\n:\n\"{{ value }}\"", 'A', "target_id:\"{FIXTURES}document.pdf\", description\n:\n\"A\""];
      yield 'written control characters of the type ' . $field_type => [$field_type, "target_id:\"document.pdf\", description:\"\x010\x02 {{ value }}\"", 'a"b', "target_id:\"{FIXTURES}document.pdf\", description:\"\x010\x02 a\\\"b\""];
      yield 'written text that reads as a placeholder of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:"«0» {{ value }}"', 'a"b', 'target_id:"{FIXTURES}document.pdf", description:"«0» a\"b"'];
      yield 'fixture with a quote of the type ' . $field_type => [$field_type, 'target_id:"{{ value }}"', 'a"b.pdf', 'target_id:"{FIXTURES}a\"b.pdf"'];
      yield 'fixture with a quote in a written directory of the type ' . $field_type => [$field_type, 'sub/{{ value }}', 'a"b.pdf', '{FIXTURES}sub/a"b.pdf'];
      yield 'compound cell of the type ' . $field_type => [$field_type, '{{ value }}', 'target_id:"private.pdf"', 'target_id:"private.pdf"'];
      yield 'absolute path of the type ' . $field_type => [$field_type, '{{ value }}', '/etc/passwd', NULL];
      yield 'stream wrapper of the type ' . $field_type => [$field_type, 'target_id:"{{ value }}"', 'private://a.pdf', NULL];
      yield 'parent of the type ' . $field_type => [$field_type, '{{ value }}', '../a.pdf', NULL];
    }
  }

  /**
   * Tests a compound cell whose saved value is more than text.
   *
   * @param string $field_type
   *   The type of the field.
   * @param string $cell
   *   The cell, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string $expected_message
   *   The expected failure message.
   */
  #[DataProvider('dataProviderSavedValueInCompoundCellIsRejected')]
  public function testSavedValueInCompoundCellIsRejected(string $field_type, string $cell, string $value, string $expected_message): void {
    $this->createFixtureFiles(['document.pdf']);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_file' => $field_type]);
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $this->testObject->savedValueSet('value', $value);
    $stub = new EntityStub('node', 'article', ['field_file' => $this->testObject->savedValueSubstitute($cell)]);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);
  }

  public static function dataProviderSavedValueInCompoundCellIsRejected(): \Iterator {
    foreach (['file', 'image', 'supported_image', 'svg_image'] as $field_type) {
      yield 'separator outside quotes of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:{{ value }}', 'a, b', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'saved path after a token with a quote of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:[a"b]; target_id:"{{ value }}"', 'composer.json', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'saved value in a token with a quote of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:[{{ value }}"b]; target_id:"composer.json"', 'a', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'path in a token of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"; target_id:[{{ value }}]', 'composer.json', 'The file "[composer.json]" in the field "field_file" is neither a fixture nor a managed file.'];
      yield 'path after an escape of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"; target_id:"\n{{ value }}"', 'composer.json', "The file \"\ncomposer.json\" in the field \"field_file\" is neither a fixture nor a managed file."];
      yield 'escape joined to the value of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"; target_id:"\{{ value }}"', 'n', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'key of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"; {{ value }}:"composer.json"', 'target_id', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'key and path of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"; {{ value }}:"{{ value }}"', 'target_id', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'separator of the type ' . $field_type => [$field_type, 'target_id:"document.pdf"{{ value }} target_id:"composer.json"', ';', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'path under a longer key of the type ' . $field_type => [$field_type, 'xtarget_id:"{{ value }}"', 'composer.json', 'The file "composer.json" in the field "field_file" is neither a fixture nor a managed file.'];
      yield 'separator in a token of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:[{{ value }}]', 'a, b', 'The saved value "a, b" in the field "field_file" is outside quotes and holds a character that separates values. Quote it in the step.'];
      yield 'line break beside every colon of the type ' . $field_type => [$field_type, "target_id:\n\"document.pdf\", description:\n\"{{ value }}\"", 'a, b', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'separator at the end of the type ' . $field_type => [$field_type, 'target_id:"document.pdf", description:"{{ value }}";', 'a', 'The field "field_file" holds a saved value in a cell that cannot be split into columns'];
      yield 'name of no fixture of the type ' . $field_type => [$field_type, 'target_id:"{{ value }}"', 'composer.json', 'The file "composer.json" in the field "field_file" is neither a fixture nor a managed file. When a saved value starts a file path, it has to be one.'];
    }
  }

  /**
   * Tests a scalar cell whose saved value names a fixture with a separator.
   */
  public function testSavedValueWithSeparatorKeepsItsOrigin(): void {
    $this->createFixtureFiles(['a, b.pdf']);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_file' => 'supported_image']);
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $this->testObject->savedValueSet('value', 'a, b.pdf');
    $stub = new EntityStub('node', 'article', ['field_file' => $this->testObject->savedValueSubstitute('{{ value }}')]);

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame('a, b.pdf', $stub->getValue('field_file'));
  }

  public function testFieldTypesOfTheBundleAreRead(): void {
    $this->createFixtureFiles(['document.pdf']);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturnCallback(static fn(string $entity_type, ?string $bundle = NULL): array => $bundle === 'article' ? ['field_file' => 'file'] : []);
    $this->testObject->backend = $backend;
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $stub = new EntityStub('node', 'article', ['field_file' => 'document.pdf']);

    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame($this->fixturesPath . 'document.pdf', $stub->getValue('field_file'));
  }

  public function testNoFilesPathLeavesTheStubAlone(): void {
    $stub = new EntityStub('node', 'article', ['field_file' => 'document.pdf']);

    $this->testObject->minkFilesPath = '';
    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame(['field_file' => 'document.pdf'], $stub->getValues());
  }

  public function testMissingFilesDirectoryLeavesTheStubAlone(): void {
    $stub = new EntityStub('node', 'article', ['field_file' => 'document.pdf']);

    $this->testObject->minkFilesPath = $this->fixturesPath . 'no-such-directory';
    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame(['field_file' => 'document.pdf'], $stub->getValues());
  }

  public function testBackendWithoutTheEntityDefinitionCapabilityLeavesTheStubAlone(): void {
    $this->createFixtureFiles(['document.pdf']);

    $stub = new EntityStub('node', 'article', ['field_file' => 'document.pdf']);

    $this->testObject->backend = $this->createStub(BackendInterface::class);
    $this->testObject->minkFilesPath = rtrim($this->fixturesPath, DIRECTORY_SEPARATOR);
    $this->testObject->fixtureFileExpandEntityFields('node', $stub);

    $this->assertSame(['field_file' => 'document.pdf'], $stub->getValues());
  }

}

/**
 * Host composing the trait under test.
 *
 * Exposes the protected helper methods under the test and stubs the
 * Drupal-dependent 'fixtureFileManagedExists()' so unit tests can simulate
 * pre-existing managed files without bootstrapping Drupal.
 */
class FixtureFileTraitTestImplementation extends WebRawContext {

  use FixtureFileTrait;

  /**
   * Basenames the stubbed 'fixtureFileManagedExists()' reports as managed.
   *
   * @var string[]
   */
  public array $managedBasenames = [];

  /**
   * Value returned by 'getMinkParameter(\'files_path\')'.
   */
  public string $minkFilesPath = '';

  /**
   * Holds the stubbed backend instance once the test sets it.
   */
  public ?BackendInterface $backend = NULL;

  public function callLooksLikeCompoundCell(string $value): bool {
    return $this->fixtureFileLooksLikeCompoundCell($value);
  }

  public function callExpandCompoundCell(string $value): string {
    return $this->fixtureFileExpandCompoundCell($value);
  }

  public function getMinkParameter(mixed $name): mixed {
    return $name === 'files_path' ? $this->minkFilesPath : NULL;
  }

  /**
   * {@inheritdoc}
   *
   * Serves the stubbed backend from a single-backend registry, so the helper
   * resolves through the same capability walk it uses in a run.
   */
  public function getBackendRegistry(): BackendRegistryInterface {
    if (!$this->backend instanceof BackendInterface) {
      throw new \RuntimeException('Set the backend double before the helper reaches it.');
    }

    $backend_registry = new BackendRegistry(['drupal' => $this->backend]);
    $backend_registry->setScenarioBackends(['drupal' => 'drupal']);

    return $backend_registry;
  }

  /**
   * {@inheritdoc}
   */
  protected function fixtureFileManagedExists(string $basename): bool {
    return in_array($basename, $this->managedBasenames, TRUE);
  }

}
