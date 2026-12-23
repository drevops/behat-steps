<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Gherkin\Node\TableNode;

/**
 * Reads a vertical Gherkin table as 1 set of values per entity.
 *
 * A vertical table names a field per row and carries 1 column of values per
 * entity. It reads better than a wide horizontal table when an entity has
 * many fields.
 */
trait TableTransposeTrait {

  /**
   * Transpose a vertical table format (field/value columns) to entity arrays.
   *
   * Supports both a single entity and multiple entities:
   *
   * Single entity (2 columns):
   *   | name  | John  |
   *   | age   | 30    |
   *
   * Multiple entities (3+ columns):
   *   | name  | John      | Jane      |
   *   | age   | 30        | 25        |
   *
   * Returns:
   *   Single entity: [['name' => 'John', 'age' => '30']]
   *   Multiple entities: [['name' => 'John', 'age' => '30'], ['name' => 'Jane', 'age' => '25']]
   *
   * @param \Behat\Gherkin\Node\TableNode $table
   *   The vertical format table.
   *
   * @return array<int, array<string, string>>
   *   Array of entity data arrays. Each entity is an associative array.
   *
   * @throws \RuntimeException
   *   If the table has no rows or fewer than 2 columns, or a field name is
   *   blank or repeated.
   */
  public function tableTransposeVertical(TableNode $table): array {
    $rows = $table->getRows();

    if ($rows === []) {
      throw new \RuntimeException('Vertical table must have at least 1 row.');
    }

    $first_row = $rows[0];

    if (count($first_row) < 2) {
      throw new \RuntimeException('Vertical table must have at least 2 columns (field name and value).');
    }

    $field_names = array_column($rows, 0);

    foreach ($field_names as $field_name) {
      if (trim((string) $field_name) === '') {
        throw new \RuntimeException('Field names cannot be empty.');
      }
    }

    $duplicate_fields = array_filter(array_count_values($field_names), static fn(int $count): bool => $count > 1);

    if (!empty($duplicate_fields)) {
      throw new \RuntimeException(sprintf('Duplicate field names found: %s.', implode(', ', array_keys($duplicate_fields))));
    }

    $num_entities = count($first_row) - 1;

    $entities = array_fill(0, $num_entities, []);

    foreach ($rows as $row) {
      $field_name = array_shift($row);

      foreach ($row as $index => $value) {
        $entities[$index][$field_name] = $value;
      }
    }

    return $entities;
  }

  /**
   * Transpose a vertical table that describes 1 entity.
   *
   * @param \Behat\Gherkin\Node\TableNode $table
   *   The table, with a field name and a value in each row.
   *
   * @return array<string, string>
   *   The values keyed by field name.
   *
   * @throws \RuntimeException
   *   If the table has no rows or does not have exactly 2 columns, or a field
   *   name is blank or repeated.
   */
  public function tableTransposeFields(TableNode $table): array {
    $records = $this->tableTransposeVertical($table);

    if (count($records) > 1) {
      throw new \RuntimeException(sprintf('The table of fields must have 2 columns, a field name and a value, but it has %d.', count($records) + 1));
    }

    return $records[0];
  }

  /**
   * Convert vertical format entities to horizontal TableNode.
   *
   * @param array<int, array<string, string>> $entities
   *   Array of entity data arrays from tableTransposeVertical().
   *
   * @return \Behat\Gherkin\Node\TableNode
   *   TableNode in horizontal format (first row is headers, subsequent rows
   *   are values). Returns empty TableNode if input is empty.
   */
  public function tableTransposeHorizontal(array $entities): TableNode {
    if (empty($entities)) {
      return new TableNode([]);
    }

    $field_names = array_keys($entities[0]);
    $rows = [$field_names];

    foreach ($entities as $entity) {
      $rows[] = array_values($entity);
    }

    return new TableNode($rows);
  }

}
