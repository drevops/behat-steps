<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Drupal;

use DrevOps\BehatSteps\Backend\Capability\EntityLookupCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Extension\Drupal\FileFieldTypes;
use DrevOps\BehatSteps\Steps\Helper\Web\FixtureDirectoryTrait;

/**
 * Resolves a fixture file path for a field that stores a file.
 *
 * A feature names a fixture by its path relative to the fixtures directory.
 * The stored value has to be a path the site can read.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait FixtureFileTrait {

  use FixtureDirectoryTrait;
  use QueryTrait;

  /**
   * Expand fixture file paths for the file fields of an entity stub.
   *
   * Covers the 'file', 'image' and 'supported_image' field types, and each
   * type the 'drupal.field_handlers' option maps to a file handler. Rewrites
   * their fixture paths to absolute paths under the Mink 'files_path'. With an
   * absolute path, the backend's 'FileHandler' can read and upload the file
   * during entity creation.
   *
   * A path is taken relative to the fixtures directory, so both
   * 'document.pdf' and 'images/photo.png' resolve. Expansion is skipped when
   * a managed file with the same basename already exists in public:// or
   * private://, so existing files take precedence.
   *
   * @param string $entity_type
   *   The entity type machine name (e.g. 'node', 'media').
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The entity stub mutated in place.
   */
  public function fixtureFileExpandEntityFields(string $entity_type, EntityStubInterface $stub): void {
    if ($this->fixtureDirectoryFind() === NULL) {
      return;
    }

    if (!$this->getBackendRegistry()->hasCapability(EntityDefinitionCapabilityInterface::class)) {
      return;
    }

    $field_types = $this->backendFor(EntityDefinitionCapabilityInterface::class)->getEntityFieldTypes($entity_type, $stub->getBundle());

    foreach ($stub->getValues() as $name => $value) {
      if (!$this->fixtureFileIsFileType($field_types[$name] ?? '')) {
        continue;
      }

      $has_saved_value = FALSE;

      if (is_string($value)) {
        $this->savedValueRequireRelativePath($value, sprintf('the field "%s"', $name));

        $written = $this->savedValueReplace($value, static fn(): string => '');

        // A saved value that itself reads as a compound cell is text.
        if ($written !== NULL && $this->fixtureFileLooksLikeCompoundCell($value)) {
          $expanded = $this->fixtureFileLooksLikeCompoundCell($written) ? $this->fixtureFileExpandSavedCell($value, $name) : NULL;

          if ($expanded !== NULL) {
            $stub->setValue($name, $expanded);
          }

          continue;
        }

        $has_saved_value = $written !== NULL;
      }

      // A stub not yet parsed by 'entityLifecycleParseFields()' still holds
      // the raw compound cell as written in the Behat table
      // (e.g. 'target_id:"foo.jpg", alt:"A"').
      if (is_string($value) && $this->fixtureFileLooksLikeCompoundCell($value)) {
        $rewritten = $this->fixtureFileExpandCompoundCell($value);

        if ($rewritten !== $value) {
          $stub->setValue($name, $rewritten);
        }

        continue;
      }

      // The remaining shapes a stub value takes:
      // - scalar: 'foo.jpg' (treated as single-value)
      // - scalar list: ['foo.jpg', 'bar.jpg'] (multi-value)
      // - keyed record: ['target_id' => 'foo.jpg', 'alt' => 'A']
      //   (single compound)
      // - list of records: [['target_id' => 'foo.jpg', 'alt' => 'A'], ...]
      //   (multi-value compound)
      $is_list = is_array($value) && array_is_list($value);
      $records = $is_list ? $value : [$value];
      $is_mutated = FALSE;

      foreach ($records as $index => $record) {
        $path = is_array($record) ? $record['target_id'] ?? $record[0] ?? NULL : $record;

        if (!is_string($path) || $path === '') {
          continue;
        }

        $resolved = $this->fixtureFileResolveUnmanaged($path);

        if ($resolved === NULL) {
          continue;
        }

        // The parser splits a written path at a separator, but not a saved
        // value that still has its origin.
        if ($has_saved_value && strpbrk($resolved, ',;') !== FALSE) {
          continue;
        }

        if (!is_array($record)) {
          $records[$index] = $resolved;
        }
        elseif (array_key_exists('target_id', $record)) {
          $records[$index]['target_id'] = $resolved;
        }
        else {
          $records[$index][0] = $resolved;
        }

        $is_mutated = TRUE;
      }

      if (!$is_mutated) {
        continue;
      }

      $stub->setValue($name, $is_list ? $records : $records[0]);
    }
  }

  /**
   * Expand the fixture paths in a compound cell that holds saved values.
   *
   * The expanded cell no longer tells which parts of it were saved, so the
   * saved values are checked and escaped here. The columns are split by the
   * syntax 'EntityFieldParser' reads, and a cell outside it is rejected.
   *
   * @param string $value
   *   The cell, as the step received it.
   * @param string $field
   *   The name of the field, for the failure message.
   *
   * @return string|null
   *   The cell with an absolute path in place of each fixture, or NULL when it
   *   names no fixture.
   *
   * @throws \RuntimeException
   *   When a saved value is outside a column value, holds a character the
   *   parser reads as syntax, or starts the path of a file that is neither a
   *   fixture nor a managed file.
   */
  protected function fixtureFileExpandSavedCell(string $value, string $field): ?string {
    $saved_values = [];
    $cell = (string) $this->savedValueReplace($value, static function (string $saved_value) use (&$saved_values): string {
      $placeholder = "\1" . count($saved_values) . "\2";
      $saved_values[$placeholder] = $saved_value;

      return $placeholder;
    });
    $escaped_values = array_map(static fn(string $saved_value): string => addcslashes($saved_value, '"\\'), $saved_values);

    // Each match is 1 column: its key, a quoted string or a '[...]' token
    // without quotes, and the separator that follows.
    preg_match_all('/\G([ \t\n\r\x0B]*([a-z_][a-z0-9_]*)\s*:\s*)("(?:[^"\\\\]++|\\\\["\\\\ntr])*+"|\[[^\]"]*+\])([ \t\n\r\x0B]*(?:([,;])|$))/D', $cell, $columns, PREG_SET_ORDER);

    // The parser reads a cell as text unless a column has only spaces and tabs
    // around its colon.
    $is_compound = preg_grep('/\w[ \t]*:[ \t]*\z/', array_column($columns, 1)) !== [];

    if (!$is_compound || implode('', array_column($columns, 0)) !== $cell || isset($columns[count($columns) - 1][5])) {
      throw new \RuntimeException(sprintf('The field "%s" holds a saved value in a cell that cannot be split into columns: "%s". Write each key in the step, and put each value in quotes.', $field, $value));
    }

    $expanded = '';
    $is_expanded = FALSE;

    foreach ($columns as $column) {
      [, $start, $key, $text, $end] = $column;
      $is_quoted = $text[0] === '"';

      foreach ($is_quoted ? [] : $saved_values as $placeholder => $saved_value) {
        if (str_contains($text, $placeholder) && strpbrk($saved_value, '[],;"\\') !== FALSE) {
          throw new \RuntimeException(sprintf('The saved value "%s" in the field "%s" is outside quotes and holds a character that separates values. Quote it in the step.', $saved_value, $field));
        }
      }

      $resolved = NULL;

      // fixtureFileExpandCompoundCell() matches the end of a key too.
      if (str_ends_with($key, 'target_id')) {
        $path = $is_quoted ? stripcslashes(substr($text, 1, -1)) : $text;
        $resolved = $this->fixtureFileResolveSavedPath($path, $saved_values, $field) ?? $this->fixtureFileResolveUnmanaged(strtr($path, $saved_values));
      }

      $is_expanded = $is_expanded || $resolved !== NULL;
      $text = $resolved === NULL ? strtr($text, $is_quoted ? $escaped_values : $saved_values) : '"' . addcslashes($resolved, '"\\') . '"';
      $expanded .= $start . $text . $end;
    }

    return $is_expanded ? $expanded : NULL;
  }

  /**
   * Resolve a path to a fixture when a saved value starts it.
   *
   * A path whose directory the step writes stays relative to the directory the
   * run started from.
   *
   * @param string $path
   *   The path, with a placeholder in place of each saved value.
   * @param array<string, string> $saved_values
   *   The saved values, keyed by placeholder.
   * @param string $field
   *   The name of the field, for the failure message.
   *
   * @return string|null
   *   The absolute path of the fixture, or NULL when the path stays as it is:
   *   the step wrote its start, or it names a managed file.
   *
   * @throws \RuntimeException
   *   When a saved value starts the path and it names neither.
   */
  protected function fixtureFileResolveSavedPath(string $path, array $saved_values, string $field): ?string {
    $used = array_filter($saved_values, static fn(string $saved_value, string $placeholder): bool => $saved_value !== '' && str_contains($path, $placeholder), ARRAY_FILTER_USE_BOTH);

    if ($used === []) {
      return NULL;
    }

    $start = min(array_map(static fn(string $placeholder): int => (int) strpos($path, $placeholder), array_keys($used)));

    if (strpbrk(substr($path, 0, $start), '/\\') !== FALSE) {
      return NULL;
    }

    $path = strtr($path, $saved_values);

    if ($this->getBackendRegistry()->hasCapability(EntityLookupCapabilityInterface::class) && $this->fixtureFileManagedExists($path)) {
      return NULL;
    }

    return $this->fixtureFileResolve($path) ?? throw new \RuntimeException(sprintf('The file "%s" in the field "%s" is neither a fixture nor a managed file. When a saved value starts a file path, it has to be one.', $path, $field));
  }

  /**
   * Whether a field of a type takes a file path.
   *
   * @param string $field_type
   *   The type of the field.
   *
   * @return bool
   *   TRUE for the file types the backend ships a handler for, and for a type
   *   the 'drupal.field_handlers' option maps to a file handler.
   */
  protected function fixtureFileIsFileType(string $field_type): bool {
    $settings = $this->getParameter('drupal');
    $handlers = is_array($settings) ? $settings['field_handlers'] ?? [] : [];

    return FileFieldTypes::includes($field_type, is_array($handlers) ? $handlers : []);
  }

  /**
   * Detect a raw compound cell string of the shape 'key:"..."' or 'key:[...]'.
   *
   * Mirrors the top-level pattern 'EntityFieldParser' uses to enter compound
   * mode.
   */
  protected function fixtureFileLooksLikeCompoundCell(string $value): bool {
    return preg_match('/^\s*[a-z_][a-z0-9_]*\s*:\s*[\"\[]/i', $value) === 1;
  }

  /**
   * Rewrite each 'target_id:"path"' segment to embed the fixture path.
   *
   * Only the 'target_id' key is rewritten. A value backed by an existing
   * managed file, or resolving to no file under the fixtures directory, is
   * left as written.
   */
  protected function fixtureFileExpandCompoundCell(string $value): string {
    $callback = function (array $matches): string {
      $resolved = $this->fixtureFileResolveUnmanaged($matches[2]);

      return $resolved === NULL ? $matches[0] : $matches[1] . $resolved . $matches[3];
    };

    return (string) preg_replace_callback('/(target_id\s*:\s*")([^"\\\\]+)(")/i', $callback, $value);
  }

  /**
   * Resolve a field value to a fixture unless a managed file has its name.
   *
   * @param string $value
   *   The raw field value, as for fixtureFileResolve().
   *
   * @return string|null
   *   The absolute path to the fixture file, or NULL when the value names a
   *   managed file or no fixture.
   */
  protected function fixtureFileResolveUnmanaged(string $value): ?string {
    return $this->fixtureFileManagedExists($value) ? NULL : $this->fixtureFileResolve($value);
  }

  /**
   * Resolve a field value against the fixtures directory.
   *
   * @param string $value
   *   The raw field value: a path relative to the fixtures directory, a
   *   stream URI or an absolute filesystem path.
   *
   * @return string|null
   *   The absolute path to the fixture file, or NULL when the value does not
   *   resolve to a file inside the fixtures directory.
   */
  protected function fixtureFileResolve(string $value): ?string {
    // The backend's 'FileHandler' resolves stream URIs and absolute paths
    // itself.
    if (str_contains($value, '://')) {
      return NULL;
    }

    if (str_starts_with($value, '/') || str_starts_with($value, '\\') || preg_match('#^[a-z]:[\\\\/]#i', $value) === 1) {
      return NULL;
    }

    return $this->fixtureDirectoryFindFile($value);
  }

  /**
   * Check whether a managed file with the given basename already exists.
   *
   * Mirrors the backend's 'FileHandler::resolveExistingFile()' for bare
   * basenames so the backend's own lookup is not pre-empted.
   *
   * @param string $basename
   *   Candidate basename (no path separators).
   *
   * @return bool
   *   TRUE when a managed file exists at public://basename or
   *   private://basename.
   */
  protected function fixtureFileManagedExists(string $basename): bool {
    if (str_contains($basename, '/') || str_contains($basename, '\\')) {
      return FALSE;
    }

    return $this->queryEntityIds('file', ['uri' => ['IN', ['public://' . $basename, 'private://' . $basename]]]) !== [];
  }

}
