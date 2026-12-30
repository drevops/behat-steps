<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Drupal;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\ScenarioScope;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Exception\ExpectationException;
use Behat\Testwork\Hook\HookDispatcher;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\EntityLookupCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\LanguageCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\BlockCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\NodeCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\RedirectCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\TermCapabilityInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\AfterLanguageCreateScope;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\AfterNodeCreateScope;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\AfterTermCreateScope;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\BeforeLanguageCreateScope;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\BeforeNodeCreateScope;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Scope\BeforeTermCreateScope;
use DrevOps\BehatSteps\Extension\Hook\Scope\AfterEntityCreateScope;
use DrevOps\BehatSteps\Extension\Hook\Scope\BeforeEntityCreateScope;
use DrevOps\BehatSteps\Extension\Tag;

/**
 * Creates Drupal entities and removes them when the scenario ends.
 *
 * Holds the registry every entity creation writes to, so the teardown
 * walks it in reverse and deletes a node before the term it references. The
 * same registry records which of several entities the scenario created last.
 *
 * An entity that no step registers, such as one a submitted form creates, is
 * removed only for the entity types that
 * `@behat-steps-entity-cleanup:ENTITY_TYPE_ID` tags name.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait EntityLifecycleTrait {

  use FixtureFileTrait;
  use QueryTrait;

  /**
   * The tag that names an entity type to delete every new entity of.
   */
  protected const string ENTITY_LIFECYCLE_CLEANUP_TAG = 'behat-steps-entity-cleanup';

  /**
   * The tag that names an entity type excluded from cleanup.
   */
  protected const string ENTITY_LIFECYCLE_CLEANUP_SKIP_TAG = 'behat-steps-entity-cleanup-skip';

  /**
   * Tracks every entity stub created during a scenario for cleanup.
   *
   * Users are tracked in the user registry instead, because a user is looked
   * up by name.
   *
   * @var array<int, \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface>
   */
  protected array $entityLifecycleCreatedStubs = [];

  /**
   * The highest id each cleanup tag's entity type had before the scenario.
   *
   * @var array<string, int>
   */
  protected array $entityLifecycleHighestIds = [];

  /**
   * Whether the running parse is for a comparison, which reads no file.
   */
  protected bool $entityLifecycleIsComparing = FALSE;

  /**
   * Records the highest id of each entity type a cleanup tag names.
   *
   * An entity type that '@behat-steps-entity-cleanup-skip:<entity_type_id>'
   * also names is not recorded, so its entities stay.
   *
   * @throws \RuntimeException
   *   When a tag names an entity type that does not exist or has no integer
   *   ids.
   */
  #[BeforeScenario]
  public function entityLifecycleBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope) || !$this->shouldCleanup()) {
      return;
    }

    $entity_types = array_diff(Tag::values($scope, self::ENTITY_LIFECYCLE_CLEANUP_TAG), $this->entityLifecycleSkippedCleanupTypes($scope));

    foreach (array_unique($entity_types) as $entity_type) {
      $this->entityLifecycleRecordHighestId($entity_type);
    }
  }

  /**
   * Removes every entity created during the scenario.
   *
   * Walks 'entityLifecycleCreatedStubs' in reverse order, so a dependent
   * entity such as a node referencing a term is deleted before the entity it
   * references. The entities newer than 'entityLifecycleHighestIds' are
   * looked up after that, so none already deleted is found again.
   *
   * The second pass runs even when the first throws, and that failure is
   * rethrown afterward.
   *
   * '@behat-steps-skip:EntityLifecycleTrait' skips both passes, and
   * '@behat-steps-entity-cleanup-skip:<entity_type_id>' skips 1 entity
   * type.
   *
   * @throws \RuntimeException
   *   When both passes fail. The message names both failures, and the first
   *   is the previous exception.
   */
  #[AfterScenario]
  public function entityLifecycleAfterScenario(AfterScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope) || !$this->shouldCleanup()) {
      return;
    }

    try {
      $this->entityLifecycleCleanCreatedStubs($this->entityLifecycleSkippedCleanupTypes($scope));
    }
    catch (\Throwable $exception) {
      try {
        $this->entityLifecycleCleanNewEntities();
      }
      catch (\Throwable $new_exception) {
        throw new \RuntimeException(sprintf('Removing the registered entities failed: %s' . PHP_EOL . 'Removing the entities of the tagged types failed: %s', $exception->getMessage(), $new_exception->getMessage()), 0, $exception);
      }

      throw $exception;
    }

    $this->entityLifecycleCleanNewEntities();
  }

  /**
   * Creates a node.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The node stub.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The same stub, now flagged as saved.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can create nodes.
   */
  public function entityLifecycleCreateNode(EntityStubInterface $stub): EntityStubInterface {
    $this->entityLifecycleDispatchHooks(BeforeNodeCreateScope::class, $stub);
    $this->entityLifecycleDispatchHooks(BeforeEntityCreateScope::class, $stub);

    $backend = $this->backendFor(NodeCapabilityInterface::class);
    $this->entityLifecycleParseSavedFields($stub, $backend, ['author']);

    $scalars = $this->entityLifecycleCaptureScalarBaseFields($stub);
    $backend->createNode($stub);
    $this->entityLifecycleRestoreScalarBaseFields($stub, $scalars);

    // Register before the post-create hooks run: a hook that throws still
    // leaves the entity behind, and cleanup removes only registered stubs.
    $this->entityLifecycleCreatedStubs[] = $stub;

    $this->entityLifecycleDispatchHooks(AfterNodeCreateScope::class, $stub);
    $this->entityLifecycleDispatchHooks(AfterEntityCreateScope::class, $stub);

    return $stub;
  }

  /**
   * Creates a taxonomy term.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The term stub.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The same stub, now flagged as saved.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can create terms.
   */
  public function entityLifecycleCreateTerm(EntityStubInterface $stub): EntityStubInterface {
    // The backend loads vocabularies by machine name only, so a human label is
    // resolved to one first. The backend reports a clearer failure than this
    // code could, so the resolution is best-effort.
    $vocabulary = $stub->getValue('vocabulary_machine_name');
    $registry = $this->getBackendRegistry();

    if (!empty($vocabulary) && $registry->hasCapability(EntityDefinitionCapabilityInterface::class) && $registry->hasCapability(EntityLookupCapabilityInterface::class)) {
      $stub->setValue('vocabulary_machine_name', $this->entityLifecycleResolveVocabularyMachineName((string) $vocabulary));
    }

    // The backend resolves 'parent' as a term name in the same vocabulary, so
    // it is passed through unchanged. An empty value is removed, because the
    // field pipeline would try to expand the empty string as an entity
    // reference.
    if ($stub->hasValue('parent') && empty($stub->getValue('parent'))) {
      $stub->removeValue('parent');
    }

    $this->entityLifecycleDispatchHooks(BeforeTermCreateScope::class, $stub);
    $this->entityLifecycleDispatchHooks(BeforeEntityCreateScope::class, $stub);

    $backend = $this->backendFor(TermCapabilityInterface::class);
    $this->entityLifecycleParseSavedFields($stub, $backend, ['vocabulary_machine_name']);

    $scalars = $this->entityLifecycleCaptureScalarBaseFields($stub);
    $backend->createTerm($stub);
    $this->entityLifecycleRestoreScalarBaseFields($stub, $scalars);

    // Register before the post-create hooks run: a hook that throws still
    // leaves the term behind, and cleanup removes only registered stubs.
    $this->entityLifecycleCreatedStubs[] = $stub;

    $this->entityLifecycleDispatchHooks(AfterTermCreateScope::class, $stub);
    $this->entityLifecycleDispatchHooks(AfterEntityCreateScope::class, $stub);

    return $stub;
  }

  /**
   * Creates an entity of a type that has no dedicated method.
   *
   * The stub is added to 'entityLifecycleCreatedStubs', so
   * 'entityLifecycleAfterScenario()' removes it after the scenario through the
   * backend's 'deleteEntity()' fallback.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The entity stub.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The same stub, now flagged as saved.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can create content.
   */
  public function entityLifecycleCreate(EntityStubInterface $stub): EntityStubInterface {
    $this->entityLifecycleDispatchHooks(BeforeEntityCreateScope::class, $stub);

    $backend = $this->backendFor(ContentCapabilityInterface::class);
    $this->entityLifecycleParseSavedFields($stub, $backend);

    $scalars = $this->entityLifecycleCaptureScalarBaseFields($stub);
    $backend->createEntity($stub);
    $this->entityLifecycleRestoreScalarBaseFields($stub, $scalars);

    // Register before the post-create hook runs: a hook that throws still
    // leaves the entity behind, and cleanup removes only registered stubs.
    $this->entityLifecycleCreatedStubs[] = $stub;

    $this->entityLifecycleDispatchHooks(AfterEntityCreateScope::class, $stub);

    return $stub;
  }

  /**
   * Creates a language.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   Language stub. Must carry a 'langcode' value.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The same stub. It stays unsaved, and out of the teardown, when the
   *   language already existed.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can manage languages.
   */
  public function entityLifecycleCreateLanguage(EntityStubInterface $stub): EntityStubInterface {
    $this->entityLifecycleDispatchHooks(BeforeLanguageCreateScope::class, $stub);

    $created = $this->backendFor(LanguageCapabilityInterface::class)->createLanguage($stub);

    if (!$created->isSaved()) {
      return $created;
    }

    // Register before the post-create hook runs: a hook that throws still
    // leaves the language behind, and cleanup removes only registered stubs.
    $this->entityLifecycleCreatedStubs[] = $created;

    $this->entityLifecycleDispatchHooks(AfterLanguageCreateScope::class, $created);

    return $created;
  }

  /**
   * Updates the fields of an existing entity.
   *
   * The values are raw Gherkin cells, parsed and expanded as on create. An
   * empty value clears its field. The entity is not registered for cleanup.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub, carrying the entity's id under its id key and the values to
   *   write.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The same stub, now holding the expanded values and flagged as saved.
   *
   * @throws \RuntimeException
   *   When the id names no entity, a value names a field the entity does not
   *   have, or a field is both cleared and given a column value.
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can update content.
   */
  public function entityLifecycleUpdate(EntityStubInterface $stub): EntityStubInterface {
    $backend = $this->backendFor(ContentCapabilityInterface::class);
    $this->entityLifecycleParseClearableFields($stub, $backend);

    return $backend->updateEntity($stub);
  }

  /**
   * Assert that the stored fields of an entity equal the expected values.
   *
   * The values are raw Gherkin cells, written as on create. An empty value
   * expects an empty field. An entity reference matches by the label or the ID
   * of the entity it points to, and a compound value compares only the
   * columns it names. The default revision is read, in its default language.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub of the entity, carrying its id under its id key.
   * @param array<string, mixed> $values
   *   The expected values, keyed by field name.
   * @param string $description
   *   The entity as the failure message names it, such as
   *   '"article" content with the title "Launch"'.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a stored value differs, naming every field that does.
   * @throws \RuntimeException
   *   When the entity does not exist or has no field of a name, or a value is
   *   not one its field accepts.
   */
  public function entityLifecycleAssertFieldsEqual(EntityStubInterface $stub, array $values, string $description): void {
    $backend = $this->backendFor(ContentCapabilityInterface::class);
    $entity_type = $stub->getEntityType();
    $id = $this->queryGetEntityId($stub, $this->backendFor(EntityDefinitionCapabilityInterface::class)->getEntityIdKey($entity_type));

    // The expected values can name the id field, so they are parsed on a stub
    // that does not carry the id.
    $expected = new EntityStub($entity_type, $stub->getBundle() ?? $backend->getEntityBundle($stub), $values);
    $this->entityLifecycleIsComparing = TRUE;

    try {
      $this->entityLifecycleParseClearableFields($expected, $backend);
    }
    finally {
      $this->entityLifecycleIsComparing = FALSE;
    }

    $failures = [];

    foreach ($backend->compareEntityValues($entity_type, $id, $expected->getValues()) as $field_name => $difference) {
      $expectation = $difference['expected'] === NULL ? 'be empty' : sprintf('have the value "%s"', $difference['expected']);
      $actual = $difference['stored'] === NULL ? 'is empty' : sprintf('has the value "%s"', $difference['stored']);
      $failures[] = sprintf('The field "%s" of the %s should %s, but it %s.', $field_name, $description, $expectation, $actual);
    }

    if ($failures !== []) {
      throw new ExpectationException(implode(PHP_EOL, $failures), $this->getSession()->getDriver());
    }
  }

  /**
   * Expands a stub's values, keeping an empty value as a cleared field.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub, mutated in place. An empty value becomes an empty array.
   * @param object $backend
   *   The backend that holds the entity.
   *
   * @throws \RuntimeException
   *   When a field is both cleared and given a column value.
   */
  protected function entityLifecycleParseClearableFields(EntityStubInterface $stub, object $backend): void {
    // The parser drops an empty field value, which on create leaves the field
    // unset, so empty values are set aside and written back as no items.
    $cleared = [];

    foreach ($stub->getValues() as $name => $value) {
      $is_empty = $value === NULL || (is_string($value) && trim($value) === '');

      // A 'field:column' value is 1 column of a field, so it clears nothing.
      if (!$is_empty || str_contains($name, ':')) {
        continue;
      }

      // The clear is written back after the parse, so it would replace the
      // column value without an error.
      foreach (array_keys($stub->getValues()) as $other_name) {
        if (str_starts_with($other_name, $name . ':')) {
          throw new \RuntimeException(sprintf('The field "%s" cannot be both cleared and given a column value.', $name));
        }
      }

      $cleared[] = $name;
      $stub->removeValue($name);
    }

    $this->entityLifecycleParseSavedFields($stub, $backend);

    foreach ($cleared as $name) {
      $stub->setValue($name, []);
    }
  }

  /**
   * Registers an entity created outside the create pipeline for cleanup.
   *
   * The entity joins the same reverse-order teardown. Only the type, bundle
   * and id are kept, so cleanup loads the entity again and tolerates a row
   * the scenario already deleted. A stub carrying no id is not registered.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub a capability create returned, or any stub carrying the id.
   * @param string $id_key
   *   The key the entity type stores its id under, such as 'mid' for media.
   */
  public function entityLifecycleRegister(EntityStubInterface $stub, string $id_key): void {
    $id = $stub->getId() ?? $stub->getValue($id_key);

    if ((!is_int($id) && !is_string($id)) || $id === '') {
      return;
    }

    $this->entityLifecycleCreatedStubs[] = new EntityStub($stub->getEntityType(), $stub->getBundle(), [$id_key => $id]);
  }

  /**
   * Find the newest of several entities whose ids carry no creation order.
   *
   * A config entity records no creation time.
   *
   * The entity the scenario created last wins over any the site already held.
   * Among the rest, the last id in natural order wins.
   *
   * @param array<array-key, \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface> $stubs
   *   The stubs of the entities to choose from, each carrying its id.
   * @param string $id_key
   *   The key the entity type stores its id under, such as 'id' for a block.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface|null
   *   The stub of the newest entity, or NULL when none is given.
   *
   * @throws \RuntimeException
   *   When a stub carries no id.
   */
  public function entityLifecycleFindNewest(array $stubs, string $id_key): ?EntityStubInterface {
    $candidates = [];

    foreach ($stubs as $stub) {
      $candidates[$this->queryGetEntityId($stub, $id_key)] = $stub;
    }

    if ($candidates === []) {
      return NULL;
    }

    foreach (array_reverse($this->entityLifecycleCreatedStubs) as $created) {
      $candidate = $this->entityLifecycleFindCandidate($created, $candidates, $id_key);

      if ($candidate instanceof EntityStubInterface) {
        return $candidate;
      }
    }

    // A colliding machine name gains a growing numeric suffix, so natural
    // order puts 'block_10' after 'block_2'.
    $ids = array_map(strval(...), array_keys($candidates));
    usort($ids, strnatcmp(...));

    return $candidates[end($ids)];
  }

  /**
   * Expands a stub's raw Gherkin values into the storage field shape.
   *
   * A table cell is passed as written: a bare scalar, a comma-separated list,
   * or a compound 'key:"value"' cell. The backend resolves each against the
   * field's own definition before it saves the entity.
   *
   * A consuming context can override this method to parse the values its own
   * way.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub, mutated in place.
   * @param array<int, string> $ignored_properties
   *   Value names to leave untouched, such as base properties the caller
   *   handles itself.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface|null $backend
   *   The backend that will save the entity, so the values are parsed against
   *   the definitions it saves them with. NULL parses with the first backend
   *   in the scenario's order that parses field values.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend is given and none in the scenario's order parses field
   *   values.
   */
  public function entityLifecycleParseFields(EntityStubInterface $stub, array $ignored_properties = [], ?EntityDefinitionCapabilityInterface $backend = NULL): void {
    $backend ??= $this->backendFor(EntityDefinitionCapabilityInterface::class);
    $saved_values = $this->entityLifecycleExtractSavedValues($stub, $backend);

    $backend->parseEntityFields($stub, $ignored_properties);

    if ($saved_values === []) {
      return;
    }

    $this->entityLifecycleCheckSavedRecords($stub, $backend, $saved_values);

    $values = $stub->getValues();
    array_walk_recursive($values, static function (mixed &$value) use ($saved_values): void {
      $value = is_string($value) ? strtr($value, $saved_values) : $value;
    });
    $stub->setValues($values);
  }

  /**
   * Replaces the saved values in a stub's cells with placeholders.
   *
   * The parser reads quotes, commas and 'key:' prefixes as syntax. A
   * placeholder holds none of them, so a saved value stays text.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub, mutated in place.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface $backend
   *   The backend that provides the type of each field.
   *
   * @return array<string, string>
   *   The saved values, keyed by placeholder.
   *
   * @throws \RuntimeException
   *   When a saved value in a file field leads outside the written path.
   */
  protected function entityLifecycleExtractSavedValues(EntityStubInterface $stub, EntityDefinitionCapabilityInterface $backend): array {
    $saved_values = [];
    $types = NULL;
    $field = '';
    $index = 0;
    $written = '';
    $values = $stub->getValues();
    array_walk_recursive($values, static function (mixed $value) use (&$written): void {
      $written .= is_string($value) ? $value . "\n" : '';
    });

    foreach ($values as $name => $value) {
      // A ':column' name is a further column of the field before it.
      $field = str_starts_with($name, ':') ? $field : explode(':', $name)[0];

      if (!is_string($value) || trim($value) === '') {
        continue;
      }

      $cell = $this->savedValueReplace($value, static function (string $saved_value) use (&$saved_values, &$index, $written): string {
        // A cell can hold the same text as a placeholder.
        do {
          $placeholder = sprintf('«%d»', $index++);
        } while (str_contains($written, $placeholder));

        $saved_values[$placeholder] = $saved_value;

        return $placeholder;
      });

      if ($cell === NULL) {
        continue;
      }

      $types ??= $this->entityLifecycleGetFieldTypes($stub, $backend);

      $is_file_uri = $stub->getEntityType() === 'file' && $field === 'uri';

      if ($is_file_uri || $this->fixtureFileIsFileType($types[$field] ?? '')) {
        $this->savedValueRequireRelativePath($value, sprintf('the field "%s"', $field));
      }

      if ($is_file_uri && !$this->entityLifecycleIsComparing && $this->savedValueStartsPath($value)) {
        throw new \RuntimeException(sprintf('The file URI "%s" starts with a saved value. Write its scheme, such as "public://", in the step.', $value));
      }

      $stub->setValue($name, $cell);
    }

    return $saved_values;
  }

  /**
   * Checks the parsed values that a field handler reads as more than text.
   *
   * A file handler opens the path it is given, and a name handler splits a
   * name at a comma.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The parsed stub, with a placeholder in place of each saved value. The
   *   path of a fixture that a saved value starts becomes absolute.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface $backend
   *   The backend that provides the type of each field.
   * @param array<string, string> $saved_values
   *   The saved values, keyed by placeholder.
   *
   * @throws \RuntimeException
   *   When a saved value starts the path of a file that is neither a fixture
   *   nor a managed file, or adds a part to a name.
   */
  protected function entityLifecycleCheckSavedRecords(EntityStubInterface $stub, EntityDefinitionCapabilityInterface $backend, array $saved_values): void {
    $types = $this->entityLifecycleGetFieldTypes($stub, $backend);

    foreach ($stub->getValues() as $name => $value) {
      $field = explode(':', $name)[0];
      $type = $types[$field] ?? '';
      $is_file = !$this->entityLifecycleIsComparing && $this->fixtureFileIsFileType($type);

      if (!$is_file && $type !== 'name') {
        continue;
      }

      $is_list = is_array($value) && array_is_list($value);
      $records = $is_list ? $value : [$value];

      foreach ($records as $index => $record) {
        if (!$is_file) {
          $this->entityLifecycleRequireNamePart($record, $saved_values, $field);

          continue;
        }

        $key = is_array($record) && array_key_exists('target_id', $record) ? 'target_id' : 0;
        $path = is_array($record) ? $record[$key] ?? NULL : $record;
        $resolved = is_string($path) ? $this->fixtureFileResolveSavedPath($path, $saved_values, $field) : NULL;

        if ($resolved !== NULL) {
          $records[$index] = is_array($record) ? [$key => $resolved] + $record : $resolved;
        }
      }

      $stub->setValue($name, $is_list ? $records : $records[0]);
    }
  }

  /**
   * Requires the saved values in a written name to hold no comma.
   *
   * @param mixed $record
   *   The name. An array gives each part of the name its own value.
   * @param array<string, string> $saved_values
   *   The saved values, keyed by placeholder.
   * @param string $field
   *   The name of the field, for the failure message.
   *
   * @throws \RuntimeException
   *   When a saved value in the name holds a comma.
   */
  protected function entityLifecycleRequireNamePart(mixed $record, array $saved_values, string $field): void {
    if (!is_string($record)) {
      return;
    }

    foreach ($saved_values as $placeholder => $saved_value) {
      if (str_contains($record, $placeholder) && str_contains($saved_value, ',')) {
        throw new \RuntimeException(sprintf('The saved value "%s" in the field "%s" holds a comma, which separates the parts of a name. Write each part in the step, as in "family:\"...\", given:\"...\"".', $saved_value, $field));
      }
    }
  }

  /**
   * Returns the types of the fields a stub can hold.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub. Its bundle is a property of it, or a value in it.
   * @param \DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface $backend
   *   The backend that provides the type of each field.
   *
   * @return array<string, string>
   *   The field types, keyed by field name.
   */
  protected function entityLifecycleGetFieldTypes(EntityStubInterface $stub, EntityDefinitionCapabilityInterface $backend): array {
    $types = $backend->getEntityFieldTypes($stub->getEntityType());
    $bundles = array_map($stub->getValue(...), ['type', 'bundle', 'vid', 'vocabulary_machine_name']);
    array_unshift($bundles, $stub->getBundle());

    foreach ($bundles as $bundle) {
      if (is_string($bundle) && $bundle !== '') {
        return $types + $backend->getEntityFieldTypes($stub->getEntityType(), $bundle);
      }
    }

    return $types;
  }

  /**
   * Records the highest id an entity type has.
   *
   * @param string $entity_type
   *   The entity type id a cleanup tag names.
   *
   * @throws \RuntimeException
   *   When the entity type does not exist or has no integer ids.
   */
  protected function entityLifecycleRecordHighestId(string $entity_type): void {
    $backend = $this->backendFor(EntityLookupCapabilityInterface::class);

    try {
      $this->entityLifecycleHighestIds[$entity_type] = $backend->getHighestEntityId($entity_type);
    }
    catch (\RuntimeException $exception) {
      throw new \RuntimeException(sprintf('The tag "@%s:%s" cannot be applied: %s', self::ENTITY_LIFECYCLE_CLEANUP_TAG, $entity_type, $exception->getMessage()), 0, $exception);
    }
  }

  /**
   * Removes the registered entities, the last created first.
   *
   * @param array<int, string> $skip_types
   *   The entity type ids whose entities stay.
   */
  protected function entityLifecycleCleanCreatedStubs(array $skip_types): void {
    foreach (array_reverse($this->entityLifecycleCreatedStubs) as $stub) {
      if (in_array($stub->getEntityType(), $skip_types, TRUE)) {
        continue;
      }

      $this->entityLifecycleDeleteStub($stub);
    }

    $this->entityLifecycleCreatedStubs = [];
  }

  /**
   * Removes the entities with an id above the recorded one, newest first.
   */
  protected function entityLifecycleCleanNewEntities(): void {
    foreach ($this->entityLifecycleHighestIds as $entity_type => $highest_id) {
      $id_key = $this->backendFor(EntityDefinitionCapabilityInterface::class)->getEntityIdKey($entity_type);

      foreach (array_reverse($this->queryEntityStubs($entity_type, $id_key, [$id_key => ['>', $highest_id]])) as $stub) {
        $this->entityLifecycleDeleteStub($stub);
      }
    }

    $this->entityLifecycleHighestIds = [];
  }

  /**
   * Routes a stub to the capability that deletes its entity type.
   *
   * An entity type a capability deletes on its own goes to that capability,
   * and any other to 'deleteEntity()'. A stub whose capability no backend in
   * the scenario's order provides is left behind, so a teardown never fails
   * on it.
   */
  protected function entityLifecycleDeleteStub(EntityStubInterface $stub): void {
    switch ($stub->getEntityType()) {
      case 'language':
      case 'configurable_language':
        $this->entityLifecycleFindBackend(LanguageCapabilityInterface::class)?->deleteLanguage($stub);
        break;

      case 'node':
        $this->entityLifecycleFindBackend(NodeCapabilityInterface::class)?->deleteNode($stub);
        break;

      case 'taxonomy_term':
        $this->entityLifecycleFindBackend(TermCapabilityInterface::class)?->deleteTerm($stub);
        break;

      case 'redirect':
        $this->entityLifecycleFindBackend(RedirectCapabilityInterface::class)?->deleteRedirect($stub);
        break;

      case 'block':
        $this->entityLifecycleFindBackend(BlockCapabilityInterface::class)?->deleteBlock($stub);
        break;

      case 'block_content':
        $this->entityLifecycleFindBackend(BlockCapabilityInterface::class)?->deleteBlockContent($stub);
        break;

      case 'user':
        $this->entityLifecycleFindBackend(UserCapabilityInterface::class)?->deleteUser($stub);
        break;

      default:
        $this->entityLifecycleFindBackend(ContentCapabilityInterface::class)?->deleteEntity($stub);
    }
  }

  /**
   * Finds the backend providing a capability, when the scenario has one.
   *
   * @param class-string<T> $capability
   *   The capability interface.
   *
   * @return T|null
   *   The backend, bootstrapped, or NULL when no backend in the scenario's
   *   order provides the capability.
   *
   * @template T of object
   */
  protected function entityLifecycleFindBackend(string $capability): ?object {
    return $this->getBackendRegistry()->hasCapability($capability) ? $this->backendFor($capability) : NULL;
  }

  /**
   * Finds the candidate a registered stub stands for.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $created
   *   A stub from the registry.
   * @param array<int|string, \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface> $candidates
   *   The candidate stubs, keyed by id.
   * @param string $id_key
   *   The key the entity type stores its id under.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface|null
   *   The candidate, or NULL when the stub stands for none of them.
   */
  protected function entityLifecycleFindCandidate(EntityStubInterface $created, array $candidates, string $id_key): ?EntityStubInterface {
    // A stub from 'entityLifecycleRegister()' holds its id as a value rather
    // than a saved entity.
    $id = $created->getId() ?? $created->getValue($id_key);

    if ((!is_int($id) && !is_string($id)) || !isset($candidates[$id])) {
      return NULL;
    }

    return $candidates[$id]->getEntityType() === $created->getEntityType() ? $candidates[$id] : NULL;
  }

  /**
   * Collects the entity types named in per-type cleanup bypass tags.
   *
   * @param \Behat\Behat\Hook\Scope\ScenarioScope $scope
   *   The scenario scope the hook received.
   *
   * @return array<int, string>
   *   Entity type ids parsed from
   *   '@behat-steps-entity-cleanup-skip:<entity_type_id>' tags.
   */
  protected function entityLifecycleSkippedCleanupTypes(ScenarioScope $scope): array {
    return Tag::values($scope, self::ENTITY_LIFECYCLE_CLEANUP_SKIP_TAG);
  }

  /**
   * Dispatches the hooks registered for a scope.
   *
   * @param class-string<\DrevOps\BehatSteps\Extension\Hook\Scope\BaseEntityScope> $scope_class
   *   The fully-qualified scope class name.
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The entity stub in the create pipeline.
   *
   * @throws \RuntimeException
   *   When the context has not been initialized by Behat.
   */
  protected function entityLifecycleDispatchHooks(string $scope_class, EntityStubInterface $stub): void {
    if (!$this->hookDispatcher instanceof HookDispatcher) {
      throw new \RuntimeException('The hook dispatcher is available only after Behat has initialized the context.');
    }

    $scope = new $scope_class($this->getBackendRegistry()->getEnvironment(), $this, $stub);
    $call_results = $this->hookDispatcher->dispatchScopeHooks($scope);

    foreach ($call_results as $call_result) {
      $exception = $call_result->getException();

      if ($exception instanceof \Throwable) {
        throw $exception;
      }
    }
  }

  /**
   * Expands a stub's values before a save, if the backend parses them.
   *
   * A backend that passes the values to the command line takes them as
   * written, so they are left unparsed. Parsing them would fail a save the
   * backend can perform.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The stub, mutated in place.
   * @param object $backend
   *   The backend that will save the entity.
   * @param array<int, string> $ignored_properties
   *   Value names to leave untouched.
   */
  protected function entityLifecycleParseSavedFields(EntityStubInterface $stub, object $backend, array $ignored_properties = []): void {
    if (!$backend instanceof EntityDefinitionCapabilityInterface) {
      return;
    }

    $this->entityLifecycleParseFields($stub, $ignored_properties, $backend);
  }

  /**
   * Resolves a vocabulary identifier to its machine name.
   *
   * Accepts either the machine name (returned as-is) or the human label
   * (matched by a lookup on the vocabularies). Falls back to the original
   * value when no label matches, so the backend reports a not-found error.
   */
  protected function entityLifecycleResolveVocabularyMachineName(string $identifier): string {
    if ($this->backendFor(EntityDefinitionCapabilityInterface::class)->bundleExists('taxonomy_term', $identifier)) {
      return $identifier;
    }

    return $this->queryEntityIds('taxonomy_vocabulary', ['name' => $identifier])[0] ?? $identifier;
  }

  /**
   * Captures the scalar values on an entity stub.
   *
   * During create, the backend's field-handler pipeline casts scalar
   * base-field values such as 'title', 'name', 'mail' or 'pass' to
   * single-element arrays. Downstream code expects scalars, so the values are
   * captured before the backend call and restored after it.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The entity stub to inspect.
   *
   * @return array<string, scalar>
   *   The scalar values keyed by name.
   */
  protected function entityLifecycleCaptureScalarBaseFields(EntityStubInterface $stub): array {
    return array_filter($stub->getValues(), is_scalar(...));
  }

  /**
   * Restores scalar values previously captured.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The entity stub to mutate.
   * @param array<string, scalar> $scalars
   *   Map of value name to original scalar value.
   */
  protected function entityLifecycleRestoreScalarBaseFields(EntityStubInterface $stub, array $scalars): void {
    foreach ($scalars as $field => $value) {
      $stub->setValue($field, $value);
    }
  }

}
