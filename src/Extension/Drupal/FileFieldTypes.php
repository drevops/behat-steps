<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\Core\Field\FileHandler;

/**
 * Lists the field types that take the path of a file as their value.
 */
final class FileFieldTypes {

  /**
   * The field types that a shipped file handler serves.
   */
  protected const array SHIPPED = ['file', 'image', 'supported_image'];

  /**
   * Whether a field type takes the path of a file.
   *
   * @param string $field_type
   *   The type of the field.
   * @param array<array-key, mixed> $handlers
   *   The handler classes of the 'drupal.field_handlers' option, keyed by field
   *   type.
   *
   * @return bool
   *   TRUE for a type that a shipped file handler serves, and for one that the
   *   option maps to a subclass of the file handler.
   */
  public static function includes(string $field_type, array $handlers): bool {
    $handler = $handlers[$field_type] ?? NULL;

    return in_array($field_type, self::SHIPPED, TRUE) || (is_string($handler) && is_a($handler, FileHandler::class, TRUE));
  }

}
