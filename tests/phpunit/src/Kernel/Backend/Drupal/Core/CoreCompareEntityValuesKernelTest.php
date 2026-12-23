<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Kernel\Backend\Drupal\Core;

use DrevOps\BehatSteps\Backend\Drupal\Core\Core;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\FieldComparator;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel test for 'Core::compareEntityValues()' across field types.
 *
 * Every expected value is parsed first, as a table cell is before it reaches
 * the backend.
 */
#[CoversClass(Core::class)]
#[CoversClass(FieldComparator::class)]
#[Group('core')]
#[RunTestsInSeparateProcesses]
class CoreCompareEntityValuesKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * @var array<string>
   */
  protected static $modules = ['system', 'user', 'entity_test', 'field', 'text', 'filter', 'options', 'link', 'datetime', 'datetime_range', 'file'];

  /**
   * The Core backend under test.
   */
  protected Core $core;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'user', 'filter']);
    $this->config('system.date')->set('timezone.default', 'Australia/Sydney')->save();

    $this->core = new Core($this->root);
  }

  /**
   * Tests the comparison of a field of each type.
   *
   * @param string $type
   *   The field type.
   * @param array<string, mixed> $storage_settings
   *   The settings of the field storage.
   * @param mixed $stored
   *   The value to store.
   * @param array<string, array{string, string|null}|null> $cases
   *   The expected and the stored text of the difference, or NULL for a
   *   match, keyed by the cell to compare.
   */
  #[DataProvider('dataProviderCompareEntityValuesByFieldType')]
  public function testCompareEntityValuesByFieldType(string $type, array $storage_settings, mixed $stored, array $cases): void {
    $this->createField($type, $storage_settings);
    $entity = EntityTest::create(['name' => 'Launch', 'field_value' => $stored]);
    $entity->save();

    foreach ($cases as $cell => $expected) {
      $expected = $expected === NULL ? [] : ['field_value' => ['expected' => $expected[0], 'stored' => $expected[1]]];

      $this->assertSame($expected, $this->compareCell('field_value', (string) $cell, $entity->id()), sprintf('The cell "%s" is compared with the stored value.', $cell));
    }
  }

  public static function dataProviderCompareEntityValuesByFieldType(): \Iterator {
    yield 'text' => ['string', [], ['007'], [
      '007' => NULL,
      '"007"' => NULL,
      '7' => ['7', '007'],
      '007, 008' => ['007, 008', '007'],
    ],
    ];
    yield 'several texts' => ['string', [], ['first', 'second, third'], [
      'first, "second, third"' => NULL,
      '"second, third", first' => ['second, third, first', 'first, second, third'],
      'first' => ['first', 'first, second, third'],
    ],
    ];
    yield 'an unset text' => ['string', [], [], [
      'first' => ['first', NULL],
    ],
    ];
    yield 'formatted text' => ['text_long', [], [['value' => "One\r\nTwo", 'format' => 'plain_text']], [
      '"One\nTwo"' => NULL,
      'value:"One\nTwo", format:"plain_text"' => NULL,
      'value:"One\nTwo", format:"full_html"' => ["value:\"One\nTwo\", format:\"full_html\"", "value:\"One\nTwo\", format:\"plain_text\""],
    ],
    ];
    yield 'integer' => ['integer', [], [10, 20], [
      '10, 20' => NULL,
      '10, 21' => ['10, 21', '10, 20'],
      '10, many' => ['10, many', '10, 20'],
    ],
    ];
    yield 'decimal' => ['decimal', ['precision' => 10, 'scale' => 2], ['10.25'], [
      '10.25' => NULL,
      '10.250' => NULL,
      '10.26' => ['10.26', '10.25'],
    ],
    ];
    yield 'decimal with more digits than a float holds' => ['decimal', ['precision' => 20, 'scale' => 10], ['10000000'], [
      '+010000000.0' => NULL,
      '10000000.0000000001' => ['10000000.0000000001', '10000000'],
    ],
    ];
    yield 'negative and zero decimals' => ['decimal', ['precision' => 10, 'scale' => 2], ['-0.5', '0'], [
      '-.50, -0.0' => NULL,
      '0.5, 0' => ['0.5, 0', '-0.5, 0'],
    ],
    ];
    yield 'float' => ['float', [], [0.5], [
      '0.50' => NULL,
      '0.6' => ['0.6', '0.5'],
    ],
    ];
    yield 'boolean' => ['boolean', [], [1, 0], [
      '1, 0' => NULL,
      'yes, no' => NULL,
      'On, Off' => NULL,
      'no, no' => ['0, 0', '1, 0'],
    ],
    ];
    yield 'list' => ['list_string', ['allowed_values' => ['s' => 'Small', 'l' => 'Large']], ['s', 'l'], [
      'Small, Large' => NULL,
      's, l' => NULL,
      'Large' => ['l', 's, l'],
    ],
    ];
    yield 'date' => ['datetime', ['datetime_type' => 'date'], ['2024-07-15', '2024-07-16'], [
      '2024-07-15, 16 July 2024' => NULL,
      '2024-07-16' => ['2024-07-16', '2024-07-15, 2024-07-16'],
    ],
    ];
    yield 'date and time in the timezone of the site' => ['datetime', ['datetime_type' => 'datetime'], ['2024-07-15T00:30:00'], [
      '2024-07-15 10:30' => NULL,
      '2024-07-15 11:30' => ['2024-07-15T01:30:00', '2024-07-15T00:30:00'],
    ],
    ];
    yield 'date range' => ['daterange', ['datetime_type' => 'date'], [['value' => '2024-07-15', 'end_value' => '2024-07-20']], [
      'value:"2024-07-15", end_value:"2024-07-20"' => NULL,
      'value:"2024-07-15"' => NULL,
      '2024-07-15, 2024-07-20' => NULL,
      'value:"2024-07-15", end_value:"2024-07-21"' => ['value:"2024-07-15", end_value:"2024-07-21"', 'value:"2024-07-15", end_value:"2024-07-20"'],
    ],
    ];
    yield 'link' => ['link', [], [['uri' => 'https://example.com', 'title' => 'More', 'options' => ['query' => ['a' => 'b']]], ['uri' => 'https://example.org', 'title' => '']], [
      'https://example.com, https://example.org' => NULL,
      'uri:"https://example.com", title:"More"; uri:"https://example.org", title:""' => NULL,
      'uri:"https://example.com", options:"query[a]=b"; uri:"https://example.org"' => NULL,
      'uri:"https://example.com", title:"Less"; uri:"https://example.org"' => ['uri:"https://example.com", title:"Less"; uri:"https://example.org"', 'uri:"https://example.com", title:"More"; uri:"https://example.org", title:""'],
    ],
    ];
  }

  public function testCompareEntityValuesMatchesReferenceByLabelOrId(): void {
    $this->createField('entity_reference', ['target_type' => 'entity_test']);

    // The newest target shares its label with one the entity does not
    // reference.
    $news = EntityTest::create(['name' => 'News']);
    $news->save();
    EntityTest::create(['name' => 'News'])->save();
    $tech = EntityTest::create(['name' => 'Tech']);
    $tech->save();

    $entity = EntityTest::create(['name' => 'Launch', 'field_value' => [$news, $tech]]);
    $entity->save();

    $this->assertSame([], $this->compareCell('field_value', 'News, Tech', $entity->id()));
    $this->assertSame([], $this->compareCell('field_value', sprintf('%s, Tech', $news->id()), $entity->id()));
    $this->assertSame(['field_value' => ['expected' => 'Tech, News', 'stored' => 'News, Tech']], $this->compareCell('field_value', 'Tech, News', $entity->id()));
    $this->assertSame(['field_value' => ['expected' => 'Missing', 'stored' => 'News, Tech']], $this->compareCell('field_value', 'Missing', $entity->id()));

    $tech_id = $tech->id();
    $tech->delete();
    $this->assertSame(['field_value' => ['expected' => 'News, Tech', 'stored' => 'News, ' . $tech_id]], $this->compareCell('field_value', 'News, Tech', $entity->id()), 'A reference to a deleted entity shows its ID.');
  }

  public function testCompareEntityValuesMatchesFileWithoutUploadingIt(): void {
    $this->createField('file', []);

    $file = File::create(['uri' => 'public://report.txt', 'filename' => 'report.txt']);
    $file->save();
    $entity = EntityTest::create(['name' => 'Launch', 'field_value' => [['target_id' => $file->id(), 'description' => 'Annual']]]);
    $entity->save();

    $this->assertSame([], $this->compareCell('field_value', 'report.txt', $entity->id()));
    $this->assertSame([], $this->compareCell('field_value', 'target_id:"public://report.txt", description:"Annual"', $entity->id()));
    $this->assertSame(['field_value' => ['expected' => 'other.txt', 'stored' => 'report.txt']], $this->compareCell('field_value', 'other.txt', $entity->id()));
    $this->assertCount(1, File::loadMultiple());
  }

  public function testCompareEntityValuesReadsBaseFields(): void {
    Role::create(['id' => 'editor', 'label' => 'Editor'])->save();
    Role::create(['id' => 'reviewer', 'label' => 'Chief, reviewer'])->save();
    $account = User::create(['name' => 'jane', 'mail' => 'jane@example.com', 'status' => 1, 'roles' => ['editor', 'reviewer']]);
    $account->save();
    $entity = EntityTest::create(['name' => 'Launch', 'user_id' => $account->id()]);
    $entity->save();

    $values = ['uid' => (string) $account->id(), 'mail' => 'jane@example.com', 'status' => 'yes', 'roles' => 'Editor, "Chief, reviewer"'];
    $this->assertSame([], $this->core->compareEntityValues('user', $account->id(), $values));
    $this->assertSame(['roles' => ['expected' => 'editor', 'stored' => 'Editor, Chief, reviewer']], $this->core->compareEntityValues('user', $account->id(), ['roles' => 'editor']));
    $this->assertSame([], $this->core->compareEntityValues('entity_test', $entity->id(), ['user_id' => 'jane', 'type' => 'entity_test']));
  }

  public function testCompareEntityValuesReportsEveryDifference(): void {
    $this->createField('string', []);
    $entity = EntityTest::create(['name' => 'Launch', 'field_value' => ['set']]);
    $entity->save();

    $expected = [
      'name' => ['expected' => 'Landing', 'stored' => 'Launch'],
      'field_value' => ['expected' => NULL, 'stored' => 'set'],
    ];

    $this->assertSame($expected, $this->core->compareEntityValues('entity_test', $entity->id(), ['name' => 'Landing', 'type' => 'entity_test', 'field_value' => []]));
  }

  public function testCompareEntityValuesReadsChangeSavedInAnotherProcess(): void {
    $entity = EntityTest::create(['name' => 'Launch']);
    $entity->save();

    EntityTest::load($entity->id());
    \Drupal::database()->update('entity_test')->fields(['name' => 'Changed'])->condition('id', $entity->id())->execute();
    \Drupal::cache('entity')->deleteAll();

    $this->assertSame([], $this->core->compareEntityValues('entity_test', $entity->id(), ['name' => 'Changed']));
  }

  public function testCompareEntityValuesReadsReferencedLabelSavedInAnotherProcess(): void {
    $this->createField('entity_reference', ['target_type' => 'entity_test']);
    $target = EntityTest::create(['name' => 'News']);
    $target->save();
    $entity = EntityTest::create(['name' => 'Launch', 'field_value' => [$target]]);
    $entity->save();

    $this->assertSame([], $this->compareCell('field_value', 'News', $entity->id()));
    \Drupal::database()->update('entity_test')->fields(['name' => 'Updates'])->condition('id', $target->id())->execute();

    $this->assertSame([], $this->compareCell('field_value', 'Updates', $entity->id()));
  }

  /**
   * Tests that a comparison that cannot be made fails naming the reason.
   *
   * @param int|string $id
   *   The entity id.
   * @param array<string, mixed> $values
   *   The expected values.
   * @param string $expected_message
   *   The message the comparison throws.
   */
  #[DataProvider('dataProviderCompareEntityValuesFails')]
  public function testCompareEntityValuesFails(int|string $id, array $values, string $expected_message): void {
    $this->createField('string', []);
    EntityTest::create(['name' => 'Launch', 'field_value' => ['set']])->save();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->core->compareEntityValues('entity_test', $id, $values);
  }

  public static function dataProviderCompareEntityValuesFails(): \Iterator {
    yield 'an entity that does not exist' => [999, ['name' => 'Launch'], 'Cannot compare the entity of type "entity_test" with the id "999" because it does not exist.'];
    yield 'a field the entity does not have' => [1, ['field_missing' => []], 'Cannot compare the entity of type "entity_test" with the id "1" because it has no field "field_missing".'];
    yield 'a column the field does not have' => [1, ['field_value' => [['value' => 'set', 'missing' => 'x']]], 'The field "field_value" has no column "missing".'];
  }

  /**
   * Compares a table cell with the stored value of a field.
   *
   * @param string $field_name
   *   The field name.
   * @param string $cell
   *   The cell, as a table writes it.
   * @param int|string|null $id
   *   The entity id.
   *
   * @return array<string, array{expected: string|null, stored: string|null}>
   *   The differences.
   */
  protected function compareCell(string $field_name, string $cell, int|string|null $id): array {
    $stub = new EntityStub('entity_test', 'entity_test', [$field_name => $cell]);
    $this->core->parseEntityFields($stub);

    return $this->core->compareEntityValues('entity_test', (string) $id, $stub->getValues());
  }

  /**
   * Creates the unlimited field 'field_value' on the 'entity_test' type.
   *
   * @param string $type
   *   The field type.
   * @param array<string, mixed> $settings
   *   The settings of the field storage.
   */
  protected function createField(string $type, array $settings): void {
    FieldStorageConfig::create(['field_name' => 'field_value', 'entity_type' => 'entity_test', 'type' => $type, 'cardinality' => -1, 'settings' => $settings])->save();
    FieldConfig::create(['field_name' => 'field_value', 'entity_type' => 'entity_test', 'bundle' => 'entity_test'])->save();
  }

}
