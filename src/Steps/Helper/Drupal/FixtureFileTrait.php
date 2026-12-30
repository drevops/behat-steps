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

      if (is_string($value)) {
        $this->savedValueRequireRelativePath($value, sprintf('the field "%s"', $name));

        // The rewritten cell is parsed as if the step wrote it, so the saved
        // values in it are escaped. One that itself reads as a compound cell
        // is text.
        if ($this->fixtureFileLooksLikeCompoundCell($value)) {
          $written = $this->savedValueReplace($value, static fn(string $saved_value): string => addcslashes($saved_value, '"\\'));

          if ($written !== NULL && !$this->fixtureFileLooksLikeCompoundCell((string) $this->savedValueReplace($value, static fn(): string => ''))) {
            continue;
          }

          $this->fixtureFileRequireSavedText($value, $name);
          $value = $written ?? $value;
        }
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

        if ($this->fixtureFileManagedExists($path)) {
          continue;
        }

        $resolved = $this->fixtureFileResolve($path);

        if ($resolved === NULL) {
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
   * Require the saved values in a compound cell to be text.
   *
   * @param string $value
   *   The cell, as the step received it.
   * @param string $field
   *   The name of the field, for the failure message.
   *
   * @throws \RuntimeException
   *   When a saved value outside the quotes holds a character the parser reads
   *   as syntax, or starts the path of a file that is not a fixture.
   */
  protected function fixtureFileRequireSavedText(string $value, string $field): void {
    $saved_values = [];
    $cell = (string) $this->savedValueReplace($value, static function (string $saved_value) use (&$saved_values): string {
      $placeholder = "\1" . count($saved_values) . "\2";
      $saved_values[$placeholder] = $saved_value;

      return $placeholder;
    });

    $unquoted = preg_replace('/"(?:[^"\\\\]++|\\\\.)*+"/s', '', $cell) ?? throw new \RuntimeException(sprintf('The saved values in the field "%s" cannot be checked: %s.', $field, preg_last_error_msg()));

    foreach ($saved_values as $placeholder => $saved_value) {
      if (!str_contains($unquoted, $placeholder)) {
        continue;
      }

      if (strpbrk($saved_value, '[],;"\\') !== FALSE) {
        throw new \RuntimeException(sprintf('The saved value "%s" in the field "%s" is outside quotes and holds a character that separates values. Quote it in the step.', $saved_value, $field));
      }

      // A saved value outside the quotes can be part of a key.
      $cell = str_replace($placeholder, $saved_value, $cell);
    }

    preg_match_all('/target_id\s*:\s*"([^"\\\\]+)"/i', $cell, $matches);

    foreach ($matches[1] as $path) {
      $this->fixtureFileResolveSavedPath($path, $saved_values, $field);
    }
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
      $path = $matches[2];

      if ($this->fixtureFileManagedExists($path)) {
        return $matches[0];
      }

      $resolved = $this->fixtureFileResolve($path);

      return $resolved === NULL ? $matches[0] : $matches[1] . $resolved . $matches[3];
    };

    return (string) preg_replace_callback('/(target_id\s*:\s*")([^"\\\\]+)(")/i', $callback, $value);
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
