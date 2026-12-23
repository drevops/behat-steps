<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Backend\Drupal\Core\Field;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\file\FileInterface;
use Drupal\user\UserInterface;

/**
 * Compares the stored value of a field with an expected one.
 *
 * The items compare in order, and their number has to match. An expected item
 * that names columns compares those columns only. A bare one compares every
 * column its field handler fills.
 */
final class FieldComparator {

  /**
   * The schema column types whose values compare as numbers.
   *
   * @var array<int, string>
   */
  protected const array NUMERIC_COLUMN_TYPES = ['int', 'serial', 'float', 'numeric'];

  /**
   * Compares the items of a field with an expected value.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface<\Drupal\Core\Field\FieldItemInterface> $items
   *   The stored items.
   * @param mixed $value
   *   The expected value, in any shape the field handlers accept. An empty
   *   array expects an empty field.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Core\Field\FieldHandlerInterface|null $handler
   *   The handler that expands the value into its storage shape, or NULL to
   *   compare it as written.
   *
   * @return array{expected: string|null, stored: string|null}|null
   *   The expected and the stored value as text, each NULL when empty. NULL
   *   when the 2 match.
   *
   * @throws \RuntimeException
   *   When the value names a column the field does not have.
   */
  public function compare(FieldItemListInterface $items, mixed $value, ?FieldHandlerInterface $handler = NULL): ?array {
    $storage = $items->getFieldDefinition()->getFieldStorageDefinition();
    $main_property = $storage->getMainPropertyName();

    $expected = $this->buildExpectedRecords($storage, $value, $handler);
    $columns = array_keys(array_merge([], ...$expected));

    if ($columns === []) {
      $columns = $main_property === NULL ? array_keys($storage->getColumns()) : [$main_property];
    }

    $stored = $this->readStoredRecords($items, $columns, $main_property);

    if ($this->recordsMatch($storage, $expected, $stored)) {
      return NULL;
    }

    $is_compound = $columns !== [$main_property];
    $displayed = array_map(static fn(array $record): array => array_map(static fn(array $forms): string => $forms[0], $record), $stored);

    $expected_text = $this->describeRecords($expected, $is_compound);
    $stored_text = $this->describeRecords($displayed, $is_compound);

    return ['expected' => $expected_text, 'stored' => $stored_text];
  }

  /**
   * Builds the columns each expected item has to hold.
   *
   * @param \Drupal\Core\Field\FieldStorageDefinitionInterface $storage
   *   The storage definition of the field.
   * @param mixed $value
   *   The expected value.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Core\Field\FieldHandlerInterface|null $handler
   *   The handler that expands the value, or NULL to take it as written.
   *
   * @return array<int, array<string, string>>
   *   A record per item, keyed by column.
   */
  protected function buildExpectedRecords(FieldStorageDefinitionInterface $storage, mixed $value, ?FieldHandlerInterface $handler): array {
    // The parser splits the cell of a configurable field only.
    if (is_string($value) && $storage->isMultiple()) {
      $value = array_map(static fn(?string $item): string => trim((string) $item), str_getcsv($value, ',', '"', ''));
    }

    $given = is_array($value) && array_is_list($value) ? $value : [$value];
    $expanded = $handler instanceof FieldHandlerInterface ? array_values($handler->expand($value)) : $given;
    $main_property = $storage->getMainPropertyName() ?? 'value';
    $records = [];

    foreach ($expanded as $delta => $item) {
      $record = is_array($item) ? $item : [$main_property => $item];
      $named = $given[$delta] ?? NULL;

      if (is_array($named)) {
        $this->requireColumns($storage, array_map(strval(...), array_keys($named)));
        $record = array_replace($named, array_intersect_key($record, $named));
      }
      else {
        // A handler sets the columns a bare value says nothing about to NULL
        // or an empty value.
        $filled = array_filter($record, static fn(mixed $column): bool => !in_array($column, [NULL, '', []], TRUE));
        $record = $filled === [] ? [$main_property => ''] : $filled;
      }

      $records[] = array_map($this->formatValue(...), $record);
    }

    return $records;
  }

  /**
   * Requires that a field has every named column.
   *
   * @param \Drupal\Core\Field\FieldStorageDefinitionInterface $storage
   *   The storage definition of the field.
   * @param array<int, string> $columns
   *   The column names.
   *
   * @throws \RuntimeException
   *   When the field has no column of a name.
   */
  protected function requireColumns(FieldStorageDefinitionInterface $storage, array $columns): void {
    $unknown = array_diff($columns, $storage->getPropertyNames());

    if ($unknown !== []) {
      throw new \RuntimeException(sprintf('The field "%s" has no column "%s".', $storage->getName(), reset($unknown)));
    }
  }

  /**
   * Reads the columns of the stored items.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface<\Drupal\Core\Field\FieldItemInterface> $items
   *   The stored items.
   * @param array<int, string> $columns
   *   The columns to read.
   * @param string|null $main_property
   *   The main property of the field, or NULL when it has none.
   *
   * @return array<int, array<string, non-empty-array<int, string>>>
   *   A record per item, keyed by column. Each column holds every form its
   *   value can be written in, the one to display first.
   */
  protected function readStoredRecords(FieldItemListInterface $items, array $columns, ?string $main_property): array {
    $records = [];

    foreach ($items as $item) {
      $values = $item->getValue();

      // A computed item, such as a path without an alias, can hold a value in
      // another column only.
      if ($item->isEmpty() || ($main_property !== NULL && in_array($values[$main_property] ?? NULL, [NULL, ''], TRUE))) {
        continue;
      }

      $record = [];

      foreach ($columns as $column) {
        $stored = $this->formatValue($values[$column] ?? NULL);
        $record[$column] = $column === $main_property ? [...$this->readReferenceForms($item), $stored] : [$stored];
      }

      $records[] = $record;
    }

    return $records;
  }

  /**
   * Reads the forms that name the entity an item references, besides its ID.
   *
   * @param \Drupal\Core\Field\FieldItemInterface $item
   *   The stored item.
   *
   * @return array<int, string>
   *   The label, then the account name of a user or the URI of a file. Empty
   *   when the item references no entity, or one that no longer exists.
   */
  protected function readReferenceForms(FieldItemInterface $item): array {
    $property = $item->getProperties(TRUE)['entity'] ?? NULL;
    $entity = $property?->getValue();

    if (!$entity instanceof EntityInterface) {
      return [];
    }

    // The property holds a cached copy, which misses a change another process
    // saved.
    $entity = \Drupal::entityTypeManager()->getStorage($entity->getEntityTypeId())->loadUnchanged((string) $entity->id());

    if (!$entity instanceof EntityInterface) {
      return [];
    }

    $forms = [(string) $entity->label()];

    if ($entity instanceof UserInterface) {
      $forms[] = $entity->getAccountName();
    }

    if ($entity instanceof FileInterface) {
      $forms[] = (string) $entity->getFileUri();
    }

    return array_values(array_filter($forms, static fn(string $form): bool => $form !== ''));
  }

  /**
   * Checks whether the stored records hold the expected ones.
   *
   * @param \Drupal\Core\Field\FieldStorageDefinitionInterface $storage
   *   The storage definition of the field.
   * @param array<int, array<string, string>> $expected
   *   The expected records.
   * @param array<int, array<string, non-empty-array<int, string>>> $stored
   *   The stored records.
   */
  protected function recordsMatch(FieldStorageDefinitionInterface $storage, array $expected, array $stored): bool {
    if (count($expected) !== count($stored)) {
      return FALSE;
    }

    $schema = $storage->getColumns();

    foreach ($expected as $delta => $record) {
      foreach ($record as $column => $value) {
        $forms = $stored[$delta][$column];

        if (in_array($value, $forms, TRUE)) {
          continue;
        }

        $stored_value = end($forms);
        $is_numeric = in_array($schema[$column]['type'] ?? NULL, self::NUMERIC_COLUMN_TYPES, TRUE);

        if (!$is_numeric || $this->normalizeNumber($value) !== $this->normalizeNumber($stored_value)) {
          return FALSE;
        }
      }
    }

    return TRUE;
  }

  /**
   * Normalizes a decimal number, so '10.50' and '10.5' are the same text.
   *
   * A decimal column can hold more digits than a float, so the number stays
   * text.
   *
   * @param string $value
   *   The value.
   *
   * @return string
   *   The number without a plus sign or padding zeros. Any other text is
   *   returned as is.
   */
  protected function normalizeNumber(string $value): string {
    if (preg_match('/^([+-]?)0*(\d*)(?:\.(\d*?)0*)?$/D', $value, $matches) !== 1 || !is_numeric($value)) {
      return $value;
    }

    $integer = $matches[2] === '' ? '0' : $matches[2];
    $fraction = $matches[3] ?? '';
    $number = $fraction === '' ? $integer : $integer . '.' . $fraction;

    return $matches[1] === '-' && $number !== '0' ? '-' . $number : $number;
  }

  /**
   * Describes records the way a table cell writes them.
   *
   * @param array<int, array<string, string>> $records
   *   The records, keyed by column.
   * @param bool $is_compound
   *   Whether to name the columns of each record.
   *
   * @return string|null
   *   The text, or NULL when there are no records.
   */
  protected function describeRecords(array $records, bool $is_compound): ?string {
    if ($records === []) {
      return NULL;
    }

    if (!$is_compound) {
      return implode(', ', array_merge(...array_map(array_values(...), $records)));
    }

    $descriptions = [];

    foreach ($records as $record) {
      $descriptions[] = implode(', ', array_map(static fn(string $column, string $value): string => sprintf('%s:"%s"', $column, $value), array_keys($record), $record));
    }

    return implode('; ', $descriptions);
  }

  /**
   * Formats a column value as text.
   *
   * A browser submits a line break as '\r\n', so every line break is written
   * as '\n'.
   *
   * @param mixed $value
   *   The value.
   *
   * @return string
   *   The text, empty for NULL. A nested value is written as JSON.
   */
  protected function formatValue(mixed $value): string {
    if (is_bool($value)) {
      return $value ? '1' : '0';
    }

    if ($value === NULL || is_scalar($value)) {
      return str_replace("\r\n", "\n", (string) $value);
    }

    return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  }

}
