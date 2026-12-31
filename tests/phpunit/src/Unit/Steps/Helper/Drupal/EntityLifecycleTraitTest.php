<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Drupal;

use Behat\Testwork\Call\CallCenter;
use Behat\Testwork\Call\Callee;
use Behat\Testwork\Call\Handler\RuntimeCallHandler;
use Behat\Testwork\Environment\Environment;
use Behat\Testwork\Environment\EnvironmentManager;
use Behat\Testwork\Hook\HookDispatcher;
use Behat\Testwork\Hook\HookRepository;
use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Capability\CacheCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\EntityLookupCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\LanguageCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\RoleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\BatchCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\DrushCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\NodeCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\TermCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\FieldClassifierInterface;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\ImageHandler;
use DrevOps\BehatSteps\Backend\Drupal\Core\Field\Parser\EntityFieldParser;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException;
use DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface;
use DrevOps\BehatSteps\Extension\Auth\FastLogoutInterface;
use DrevOps\BehatSteps\Extension\Auth\UrlLoginInterface;
use DrevOps\BehatSteps\Extension\Context\UserAwareInterface;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Call\AfterLanguageCreate;
use DrevOps\BehatSteps\Extension\Drupal\Hook\Call\BeforeLanguageCreate;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistryInterface;
use DrevOps\BehatSteps\Extension\Registry\UserRegistry;
use DrevOps\BehatSteps\Extension\Registry\UserRegistryInterface;
use DrevOps\BehatSteps\Steps\Helper\Drupal\AuthTrait;
use DrevOps\BehatSteps\Steps\Helper\Drupal\EntityLifecycleTrait;
use DrevOps\BehatSteps\Steps\Helper\Drupal\StaticCacheTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\ListedHookReader;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\RegistryExposingContext;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\ThrowingHookReader;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the Drupal scenario lifecycle the step traits compose.
 *
 * The cleanup hooks read the opt-out and the skip tags from the host context,
 * so the run covers that class too.
 */
#[CoversTrait(AuthTrait::class)]
#[CoversTrait(EntityLifecycleTrait::class)]
#[CoversTrait(StaticCacheTrait::class)]
#[CoversClass(WebRawContext::class)]
class EntityLifecycleTraitTest extends UnitTestCase {

  /**
   * The entity type each capability delete of 1 entity type removes.
   */
  protected const ENTITY_TYPE_DELETES = [
    'BlockCapabilityInterface::deleteBlock' => 'block',
    'BlockCapabilityInterface::deleteBlockContent' => 'block_content',
    'LanguageCapabilityInterface::deleteLanguage' => 'configurable_language',
    'NodeCapabilityInterface::deleteNode' => 'node',
    'RedirectCapabilityInterface::deleteRedirect' => 'redirect',
    'TermCapabilityInterface::deleteTerm' => 'taxonomy_term',
    'UserCapabilityInterface::deleteUser' => 'user',
  ];

  /**
   * The cleanup opt-out value to restore, NULL when it was unset.
   */
  protected ?string $originalDisableCleanup;

  protected function setUp(): void {
    parent::setUp();

    $original = getenv('BEHAT_STEPS_DISABLE_CLEANUP');
    $this->originalDisableCleanup = $original === FALSE ? NULL : $original;
    putenv('BEHAT_STEPS_DISABLE_CLEANUP');
  }

  protected function tearDown(): void {
    if ($this->originalDisableCleanup === NULL) {
      putenv('BEHAT_STEPS_DISABLE_CLEANUP');
    }
    else {
      putenv('BEHAT_STEPS_DISABLE_CLEANUP=' . $this->originalDisableCleanup);
    }

    parent::tearDown();
  }

  public function testImplementsUserAwareInterface(): void {
    $this->assertInstanceOf(UserAwareInterface::class, new RegistryExposingContext());
  }

  public function testUninitializedContextNamesTheMissingUserRegistry(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The user registry is available only after Behat has initialized the context.');

    (new RegistryExposingContext())->authGetUserRegistry();
  }

  public function testNodeCreationDelegatesAndTracksTheStub(): void {
    $backend = $this->createContentBackend();
    $stub = new EntityStub('node', 'page', ['title' => 'A title']);
    $backend->expects($this->once())->method('createNode')->with($stub)->willReturn($stub);

    $context = $this->createContext($backend);

    $this->assertSame($stub, $context->entityLifecycleCreateNode($stub));
    $this->assertSame([$stub], $context->testGetCreatedStubs());
  }

  public function testTermCreationDelegatesAndTracksTheStub(): void {
    $backend = $this->createContentBackend();
    $stub = new EntityStub('taxonomy_term', 'tags', ['name' => 'A term']);
    $backend->expects($this->once())->method('createTerm')->with($stub)->willReturn($stub);

    $context = $this->createContext($backend);

    $this->assertSame($stub, $context->entityLifecycleCreateTerm($stub));
    $this->assertSame([$stub], $context->testGetCreatedStubs());
  }

  public function testAnEmptyTermParentIsDropped(): void {
    $backend = $this->createContentBackend();
    $stub = new EntityStub('taxonomy_term', 'tags', ['name' => 'A term', 'parent' => '']);
    $backend->method('createTerm')->willReturn($stub);

    $this->createContext($backend)->entityLifecycleCreateTerm($stub);

    $this->assertFalse($stub->hasValue('parent'));
  }

  public function testNamedTermParentIsKept(): void {
    $backend = $this->createContentBackend();
    $stub = new EntityStub('taxonomy_term', 'tags', ['name' => 'A term', 'parent' => 'Another term']);
    $backend->method('createTerm')->willReturn($stub);

    $this->createContext($backend)->entityLifecycleCreateTerm($stub);

    $this->assertSame('Another term', $stub->getValue('parent'));
  }

  public function testGenericEntityCreationDelegatesAndTracksTheStub(): void {
    $backend = $this->createContentBackend();
    $stub = new EntityStub('block_content', 'basic', ['info' => 'A block']);
    $backend->expects($this->once())->method('createEntity')->with($stub)->willReturn($stub);

    $context = $this->createContext($backend);

    $this->assertSame($stub, $context->entityLifecycleCreate($stub));
    $this->assertSame([$stub], $context->testGetCreatedStubs());
  }

  public function testScalarValuesSurviveTheBackendCall(): void {
    $stub = new EntityStub('node', 'page', ['title' => 'A title']);

    $backend = $this->createContentBackend();
    $backend->method('createNode')->willReturnCallback(static function (EntityStub $stub): EntityStub {
      // The backend expands base fields into the storage shape.
      $stub->setValue('title', [['value' => 'A title']]);

      return $stub;
    });

    $this->createContext($backend)->entityLifecycleCreateNode($stub);

    $this->assertSame('A title', $stub->getValue('title'));
  }

  /**
   * Tests that a create hands the stub to the backend to parse first.
   *
   * @param string $method
   *   The lifecycle method that creates the entity.
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The stub to create.
   * @param string $create
   *   The backend method that saves the entity.
   * @param array<int, string> $ignored
   *   The values the parse leaves as written.
   */
  #[DataProvider('dataProviderCreationParsesTheValuesThroughTheBackend')]
  public function testCreationParsesTheValuesThroughTheBackend(string $method, EntityStub $stub, string $create, array $ignored): void {
    $backend = $this->createBackend([ContentCapabilityInterface::class, NodeCapabilityInterface::class, TermCapabilityInterface::class, EntityDefinitionCapabilityInterface::class]);
    $backend->expects($this->once())->method('parseEntityFields')->with($stub, $ignored);
    $backend->method($create)->willReturn($stub);

    $this->createContext($backend)->{$method}($stub);
  }

  public static function dataProviderCreationParsesTheValuesThroughTheBackend(): \Iterator {
    yield 'node' => ['entityLifecycleCreateNode', new EntityStub('node', 'page', ['title' => 'A title']), 'createNode', ['author']];
    yield 'term' => ['entityLifecycleCreateTerm', new EntityStub('taxonomy_term', 'tags', ['name' => 'A term']), 'createTerm', ['vocabulary_machine_name']];
    yield 'other entity' => ['entityLifecycleCreate', new EntityStub('block_content', 'basic', ['info' => 'A block']), 'createEntity', []];
  }

  public function testParseFieldsRefusesBackendThatDoesNotParse(): void {
    $this->expectException(UnsupportedBackendActionException::class);

    $this->createContext($this->createContentBackend())->entityLifecycleParseFields(new EntityStub('node', 'page', ['title' => 'A title']));
  }

  public function testParseFieldsKeepsSavedValuesAsText(): void {
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_tags' => 'entity_reference', 'title' => 'string']);
    $backend->method('parseEntityFields')->willReturnCallback(static function (EntityStub $stub): void {
      $stub->setValue('field_tags', explode(', ', (string) $stub->getValue('field_tags')));
    });
    $context = $this->createContext($backend);
    $context->savedValueSet('tag', 'one, two; "three"');
    $stub = new EntityStub('node', 'page', [
      'title' => 'Written «0»',
      'field_tags' => $context->savedValueSubstitute('first, {{ tag }}, a {{ tag }}'),
      'field_empty' => '',
    ]);

    $context->entityLifecycleParseFields($stub);

    $this->assertSame(['title' => 'Written «0»', 'field_tags' => ['first', 'one, two; "three"', 'a one, two; "three"'], 'field_empty' => ''], $stub->getValues());
  }

  /**
   * Tests that a saved value before a colon does not become a column name.
   *
   * @param string $cell
   *   The cell, with a token naming the value.
   * @param string $expected
   *   The expected text.
   */
  #[DataProvider('dataProviderParseFieldsKeepsSavedValueBeforeColonAsText')]
  public function testParseFieldsKeepsSavedValueBeforeColonAsText(string $cell, string $expected): void {
    $classifier = $this->createStub(FieldClassifierInterface::class);
    $classifier->method('fieldIsConfigurable')->willReturn(TRUE);
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_a' => 'string']);
    $backend->method('parseEntityFields')->willReturnCallback(static function (EntityStub $stub) use ($classifier): void {
      $stub->setValues((new EntityFieldParser('node', $classifier))->parse($stub->getValues()));
    });
    $context = $this->createContext($backend);
    $context->savedValueSet('value', 'status');
    $stub = new EntityStub('node', 'page', ['field_a' => $context->savedValueSubstitute($cell)]);

    $context->entityLifecycleParseFields($stub);

    $this->assertSame(['field_a' => [$expected]], $stub->getValues());
  }

  public static function dataProviderParseFieldsKeepsSavedValueBeforeColonAsText(): \Iterator {
    yield 'quoted text after the colon' => ['{{ value }}: "open"', 'status: "open"'];
    yield 'token after the colon' => ['{{ value }}: [a:b]', 'status: [a:b]'];
    yield 'text before the saved value' => ['Order {{ value }}: "open"', 'Order status: "open"'];
  }

  /**
   * Tests that a saved value cannot name a file outside the fixtures.
   *
   * @param string $entity_type
   *   The entity type.
   * @param string $name
   *   The column of the cell.
   * @param string $type
   *   The type of the field.
   * @param bool $is_accepted
   *   Whether the cell is accepted.
   */
  #[DataProvider('dataProviderParseFieldsChecksFilePaths')]
  public function testParseFieldsChecksFilePaths(string $entity_type, string $name, string $type, bool $is_accepted): void {
    $backend = $this->createBackend([EntityDefinitionCapabilityInterface::class]);
    $backend->method('getEntityFieldTypes')->willReturn([explode(':', $name)[0] => $type]);
    $backend->expects($is_accepted ? $this->once() : $this->never())->method('parseEntityFields');
    $context = $this->createContext($backend);
    $context->savedValueSet('path', '/etc/passwd');

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('A saved value in the field "%s" must not hold a URL scheme, an absolute path or a ".." segment', explode(':', $name)[0]));
    }

    $context->entityLifecycleParseFields(new EntityStub($entity_type, NULL, [$name => $context->savedValueSubstitute('{{ path }}')]));
  }

  public static function dataProviderParseFieldsChecksFilePaths(): \Iterator {
    yield 'file' => ['node', 'field_a', 'file', FALSE];
    yield 'image' => ['node', 'field_a', 'image', FALSE];
    yield 'supported image' => ['node', 'field_a', 'supported_image', FALSE];
    yield 'column of a file' => ['node', 'field_a:target_id', 'file', FALSE];
    yield 'text' => ['node', 'field_a', 'string', TRUE];
    yield 'URI of a file entity' => ['file', 'uri', 'uri', FALSE];
    yield 'URI of another entity' => ['node', 'uri', 'uri', TRUE];
  }

  /**
   * Tests a file field whose cell starts with a saved value.
   *
   * @param array<string, string> $types
   *   The field types of the bundle.
   * @param string $cell
   *   The cell, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string|null $expected
   *   The value expected on the stub, with '{TMP}' for the fixtures directory,
   *   or NULL when the cell is rejected.
   */
  #[DataProvider('dataProviderParseFieldsResolvesSavedFile')]
  public function testParseFieldsResolvesSavedFile(array $types, string $cell, string $value, ?string $expected): void {
    $this->writeFixture('document.pdf', 'content');
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturnCallback(static fn(string $entity_type, ?string $bundle = NULL): array => $bundle === 'article' ? $types : []);
    $context = $this->createContext($backend);
    $context->setMinkParameters(['files_path' => static::$tmp]);
    $context->setParameters(['drupal' => ['field_handlers' => ['svg_image' => ImageHandler::class]]]);
    $context->savedValueSet('value', $value);
    $stub = new EntityStub('node', 'article', ['field_a' => $context->savedValueSubstitute($cell)]);

    if ($expected === NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('The file "%s" in the field "field_a" is neither a fixture nor a managed file.', $value));
    }

    $context->entityLifecycleParseFields($stub);

    $this->assertSame(str_replace('{TMP}', static::$tmp, (string) $expected), $stub->getValue('field_a'));
  }

  public static function dataProviderParseFieldsResolvesSavedFile(): \Iterator {
    yield 'fixture' => [['field_a' => 'file'], '{{ value }}', 'document.pdf', '{TMP}/document.pdf'];
    yield 'no fixture' => [['field_a' => 'file'], '{{ value }}', 'composer.json', NULL];
    yield 'no fixture in a mapped type' => [['field_a' => 'svg_image'], '{{ value }}', 'composer.json', NULL];
    yield 'below a written directory' => [['field_a' => 'file'], 'docs/{{ value }}', 'a.pdf', 'docs/a.pdf'];
    yield 'text' => [['field_a' => 'string'], '{{ value }}', 'composer.json', 'composer.json'];
  }

  public function testParseFieldsRejectsSavedStartOfFileUri(): void {
    $context = $this->createContext($this->createStub(DrupalBackendInterface::class));
    $context->savedValueSet('value', 'a.txt');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The file URI "a.txt" starts with a saved value. Write its scheme, such as "public://", in the step.');

    $context->entityLifecycleParseFields(new EntityStub('file', NULL, ['uri' => $context->savedValueSubstitute('{{ value }}')]));
  }

  public function testParseFieldsKeepsSavedValueInOnePartOfName(): void {
    $backend = $this->createStub(DrupalBackendInterface::class);
    $backend->method('getEntityFieldTypes')->willReturn(['field_name' => 'name']);
    $context = $this->createContext($backend);
    $context->savedValueSet('family', 'Doe');
    $context->savedValueSet('full', 'Doe, Jane');
    $stub = new EntityStub('node', 'page', ['field_name' => $context->savedValueSubstitute('{{ family }}, Jane')]);

    $context->entityLifecycleParseFields($stub);
    $this->assertSame('Doe, Jane', $stub->getValue('field_name'));

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The saved value "Doe, Jane" in the field "field_name" holds a comma, which separates the parts of a name.');

    $context->entityLifecycleParseFields(new EntityStub('node', 'page', ['field_name' => $context->savedValueSubstitute('{{ full }}')]));
  }

  public function testCreationParsesWithTheBackendThatSavesTheEntity(): void {
    $stub = new EntityStub('node', 'page', ['title' => 'A title']);

    $parser = $this->createBackend([EntityDefinitionCapabilityInterface::class]);
    $parser->expects($this->never())->method('parseEntityFields');

    $saver = $this->createBackend([NodeCapabilityInterface::class, EntityDefinitionCapabilityInterface::class]);
    $saver->expects($this->once())->method('parseEntityFields')->with($stub, ['author']);
    $saver->method('createNode')->willReturn($stub);

    $environment = $this->createMock(Environment::class);
    $environment->method('bindCallee')->willReturnCallback(static fn(Callee $callee): mixed => $callee->getCallable());

    // The backend listed first parses fields but cannot create a node.
    $backend_registry = new BackendRegistry(['parser' => $parser, 'saver' => $saver]);
    $backend_registry->setScenarioBackends(['parser' => 'parser', 'saver' => 'saver']);
    $backend_registry->setEnvironment($environment);

    $context = $this->createContext($saver);
    $context->setBackendRegistry($backend_registry);

    $context->entityLifecycleCreateNode($stub);
  }

  public function testUserCreationRegistersTheUser(): void {
    $backend = $this->createBackend([UserCapabilityInterface::class]);
    $stub = new EntityStub('user', NULL, ['name' => 'alice']);
    $backend->expects($this->once())->method('createUser')->with($stub);

    $user_registry = new UserRegistry();
    $context = $this->createContext($backend, $user_registry);

    $this->assertSame($stub, $context->authCreateUser($stub));
    $this->assertSame($stub, $user_registry->getUser('alice'));
  }

  public function testLanguageCreationTracksTheSavedStub(): void {
    $backend = $this->createBackend([LanguageCapabilityInterface::class]);
    $stub = (new EntityStub('language', NULL, ['langcode' => 'fr']))->markSaved(new \stdClass());
    $backend->method('createLanguage')->willReturn($stub);

    $context = $this->createContext($backend);

    $this->assertSame($stub, $context->entityLifecycleCreateLanguage($stub));
    $this->assertSame([$stub], $context->testGetCreatedStubs());
  }

  public function testAnExistingLanguageIsNotTracked(): void {
    $backend = $this->createBackend([LanguageCapabilityInterface::class]);
    $stub = new EntityStub('language', NULL, ['langcode' => 'fr']);
    $backend->method('createLanguage')->willReturn($stub);

    $context = $this->createContext($backend);

    $this->assertSame($stub, $context->entityLifecycleCreateLanguage($stub));
    $this->assertSame([], $context->testGetCreatedStubs());
  }

  /**
   * Tests that creation is refused when the backend lacks the capability.
   *
   * @param string $method
   *   The creation method to call.
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The stub to pass to it.
   * @param class-string $capability
   *   The capability the creation is expected to ask for.
   */
  #[DataProvider('dataProviderCreationRefusesIncapableBackend')]
  public function testCreationRefusesIncapableBackend(string $method, EntityStub $stub, string $capability): void {
    $context = $this->createContext($this->createMock(BackendInterface::class));

    $this->expectException(UnsupportedBackendActionException::class);
    $this->expectExceptionMessage(sprintf('No backend provides "%s". Backends available to this scenario, in order: test.', $capability));

    $context->{$method}($stub);
  }

  public static function dataProviderCreationRefusesIncapableBackend(): \Iterator {
    yield 'node' => ['entityLifecycleCreateNode', new EntityStub('node'), NodeCapabilityInterface::class];
    yield 'term' => ['entityLifecycleCreateTerm', new EntityStub('taxonomy_term'), TermCapabilityInterface::class];
    yield 'entity' => ['entityLifecycleCreate', new EntityStub('block_content'), ContentCapabilityInterface::class];
    yield 'user' => ['authCreateUser', new EntityStub('user'), UserCapabilityInterface::class];
    yield 'language' => ['entityLifecycleCreateLanguage', new EntityStub('language'), LanguageCapabilityInterface::class];
  }

  public function testLanguageCreationRunsItsHooks(): void {
    $stub = (new EntityStub('language', NULL, ['langcode' => 'fr']))->markSaved(new \stdClass());
    $backend = $this->createBackend([LanguageCapabilityInterface::class]);
    $calls = new \ArrayObject();

    $backend->method('createLanguage')->willReturnCallback(static function () use ($stub, $calls): EntityStub {
      $calls->append('create');

      return $stub;
    });

    $manager = new EnvironmentManager();
    $manager->registerEnvironmentReader(new ListedHookReader([
      new BeforeLanguageCreate(static function () use ($calls): void {
        $calls->append('before');
      }),
      new AfterLanguageCreate(static function () use ($calls): void {
        $calls->append('after');
      }),
    ]));

    $call_center = new CallCenter();
    $call_center->registerCallHandler(new RuntimeCallHandler());

    $context = $this->createContext($backend, NULL, NULL, new HookDispatcher(new HookRepository($manager), $call_center));

    $context->entityLifecycleCreateLanguage($stub);

    $this->assertSame(['before', 'create', 'after'], $calls->getArrayCopy());
  }

  public function testHookExceptionSurfacesFromDispatcher(): void {
    $manager = new EnvironmentManager();
    $manager->registerEnvironmentReader(new ThrowingHookReader());

    $call_center = new CallCenter();
    $call_center->registerCallHandler(new RuntimeCallHandler());

    $dispatcher = new HookDispatcher(new HookRepository($manager), $call_center);

    $context = $this->createContext($this->createContentBackend(), NULL, NULL, $dispatcher);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The hook failed.');

    $context->entityLifecycleCreateNode(new EntityStub('node', 'page', ['title' => 'A title']));
  }

  public function testHooksCannotBeDispatchedBeforeInitialization(): void {
    $context = new RegistryExposingContext();
    $context->setBackendRegistry($this->createMock(BackendRegistryInterface::class));

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The hook dispatcher is available only after Behat has initialized the context.');

    $context->entityLifecycleCreate(new EntityStub('block_content'));
  }

  public function testHooksCannotBeDispatchedBeforeScenarioStarts(): void {
    $context = new RegistryExposingContext();
    $context->setBackendRegistry(new BackendRegistry());
    $context->setHookDispatcher($this->createHookDispatcher());

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The Behat environment is available only once a scenario has started.');

    $context->entityLifecycleCreate(new EntityStub('block_content'));
  }

  public function testCreatedEntitiesAreRemovedInReverseOrder(): void {
    $node = new EntityStub('node', 'page', ['title' => 'A node']);
    $term = new EntityStub('taxonomy_term', 'tags', ['name' => 'A term']);
    $media = new EntityStub('media', 'image');

    $deleted = [];
    $backend = $this->createContentBackend();
    $backend->method('deleteNode')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'node';
    });
    $backend->method('deleteTerm')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'term';
    });
    $backend->method('deleteEntity')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'entity';
    });

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([$term, $node, $media]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());

    $this->assertSame(['entity', 'node', 'term'], $deleted);
    $this->assertSame([], $context->testGetCreatedStubs());
  }

  /**
   * Tests that both language entity types route to the language capability.
   *
   * @param string $entity_type
   *   The entity type of the tracked stub.
   */
  #[DataProvider('dataProviderLanguageIsRemovedThroughLanguageCapability')]
  public function testLanguageIsRemovedThroughLanguageCapability(string $entity_type): void {
    $backend = $this->createBackend([LanguageCapabilityInterface::class, ContentCapabilityInterface::class]);
    $backend->expects($this->once())->method('deleteLanguage');
    $backend->expects($this->never())->method('deleteEntity');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub($entity_type, NULL, ['langcode' => 'fr'])]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());
  }

  public static function dataProviderLanguageIsRemovedThroughLanguageCapability(): \Iterator {
    yield 'language' => ['language'];
    yield 'configurable_language' => ['configurable_language'];
  }

  public function testDeleteLanguageFailureSurfaces(): void {
    $backend = $this->createBackend([LanguageCapabilityInterface::class]);
    $backend->expects($this->once())->method('deleteLanguage')->willThrowException(new \RuntimeException('Cannot operate on a language without a non-empty "langcode" value.'));

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('language')]);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Cannot operate on a language without a non-empty "langcode" value.');

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());
  }

  public function testLanguageIsLeftBehindByIncapableBackend(): void {
    $backend = $this->createContentBackend();
    $backend->expects($this->never())->method('deleteEntity');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('language', NULL, ['langcode' => 'fr'])]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([], $context->testGetCreatedStubs());
  }

  public function testEntitiesAreLeftBehindByIncapableBackend(): void {
    $context = $this->createContext($this->createMock(BackendInterface::class));
    $context->testSetCreatedStubs([new EntityStub('node', 'page')]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([], $context->testGetCreatedStubs());
  }

  /**
   * Tests that a backend without the per-type capability leaves the entity.
   *
   * The generic content capability does not stand in for an entity type a
   * capability deletes on its own.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The tracked stub.
   */
  #[DataProvider('dataProviderTypedEntitiesAreLeftBehindByContentOnlyBackend')]
  public function testTypedEntitiesAreLeftBehindByContentOnlyBackend(EntityStub $stub): void {
    $backend = $this->createBackend([ContentCapabilityInterface::class]);
    $backend->expects($this->never())->method('deleteEntity');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([$stub]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([], $context->testGetCreatedStubs());
  }

  public static function dataProviderTypedEntitiesAreLeftBehindByContentOnlyBackend(): \Iterator {
    yield 'node' => [new EntityStub('node', 'page')];
    yield 'term' => [new EntityStub('taxonomy_term', 'tags')];
    yield 'block' => [new EntityStub('block', NULL, ['id' => 'stark_branding'])];
    yield 'content block' => [new EntityStub('block_content', 'basic')];
    yield 'user' => [new EntityStub('user', NULL, ['uid' => 7])];
  }

  /**
   * Tests that the teardown reaches every capability deleting 1 entity type.
   *
   * A capability method that deletes 1 entity type from a stub, as
   * 'deleteNode()' does, takes that type's stubs away from 'deleteEntity()'.
   * A new one fails here until 'ENTITY_TYPE_DELETES' names its entity type
   * and 'entityLifecycleDeleteStub()' routes the type to it.
   *
   * @param class-string $capability
   *   The capability interface declaring the delete.
   * @param string $method
   *   The delete method.
   */
  #[DataProvider('dataProviderTeardownReachesEveryEntityTypeDelete')]
  public function testTeardownReachesEveryEntityTypeDelete(string $capability, string $method): void {
    $key = static::reflect($capability)->getShortName() . '::' . $method;
    $this->assertArrayHasKey($key, static::ENTITY_TYPE_DELETES, sprintf('%s() deletes 1 entity type. Name the type in ENTITY_TYPE_DELETES and route its stubs to the method in entityLifecycleDeleteStub().', $key));

    $backend = $this->createBackend([$capability]);
    $backend->expects($this->once())->method($method);

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub(static::ENTITY_TYPE_DELETES[$key], NULL, ['id' => '1'])]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());
  }

  public static function dataProviderTeardownReachesEveryEntityTypeDelete(): \Iterator {
    $generic = ['deleteEntity', 'deleteConfigEntity'];

    foreach (static::discoverSourceTypes() as [$type]) {
      if (!interface_exists($type) || !str_contains($type, '\\Capability\\')) {
        continue;
      }

      foreach (static::reflect($type)->getMethods() as $method) {
        $parameters = $method->getParameters();
        $parameter_type = $parameters === [] ? NULL : $parameters[0]->getType();

        if (!str_starts_with($method->getName(), 'delete') || in_array($method->getName(), $generic, TRUE) || count($parameters) !== 1 || (string) $parameter_type !== EntityStubInterface::class) {
          continue;
        }

        yield static::reflect($type)->getShortName() . '::' . $method->getName() => [$type, $method->getName()];
      }
    }
  }

  public function testNothingIsDeletedWhenNoEntityWasCreated(): void {
    $backend = $this->createContentBackend();
    $backend->expects($this->never())->method('deleteEntity');

    $this->createContext($backend)->entityLifecycleAfterScenario($this->createAfterScenarioScope());
  }

  public function testCreatedUsersAreDeletedWithoutDrainingTheBatch(): void {
    $backend = $this->createBackend([UserCapabilityInterface::class, BatchCapabilityInterface::class]);
    $backend->expects($this->once())->method('deleteUser');
    $backend->expects($this->never())->method('processBatch');

    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $this->createContext($backend, $user_registry)->authAfterScenario($this->createAfterScenarioScope());

    $this->assertFalse($user_registry->hasUsers());
  }

  public function testUsersAreLeftBehindByIncapableBackend(): void {
    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $this->createContext($this->createMock(BackendInterface::class), $user_registry)->authAfterScenario($this->createAfterScenarioScope());

    $this->assertTrue($user_registry->hasUsers());
  }

  public function testSessionIsResetWhenAuthenticatorSupportsFastLogout(): void {
    /** @var \DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface&\DrevOps\BehatSteps\Extension\Auth\FastLogoutInterface&\PHPUnit\Framework\MockObject\MockObject $authenticator */
    $authenticator = $this->createMockForIntersectionOfInterfaces([AuthenticatorInterface::class, FastLogoutInterface::class]);
    $authenticator->expects($this->once())->method('fastLogout');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authAfterScenario($this->createAfterScenarioScope());
  }

  public function testKnownUserIsLoggedOutWithoutFastLogout(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->expects($this->once())->method('logout');

    $user_registry = new UserRegistry();
    $user_registry->setCurrentUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $this->createContext($this->createMock(BackendInterface::class), $user_registry, $authenticator)->authAfterScenario($this->createAfterScenarioScope());
  }

  public function testAnAnonymousSessionIsLeftAloneWhenTheAuthenticatorHasNoFastLogout(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->expects($this->never())->method('logout');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authAfterScenario($this->createAfterScenarioScope());
  }

  public function testCreatedRolesAreDeleted(): void {
    $backend = $this->createBackend([RoleCapabilityInterface::class]);
    $backend->expects($this->exactly(2))->method('deleteRole');

    $context = $this->createContext($backend);
    $context->testSetRoles(['editor', 'reviewer']);

    $context->authAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([], $context->testGetRoles());
  }

  public function testRolesAreLeftBehindByIncapableBackend(): void {
    $context = $this->createContext($this->createMock(BackendInterface::class));
    $context->testSetRoles(['editor']);

    $context->authAfterScenario($this->createAfterScenarioScope());

    $this->assertSame(['editor'], $context->testGetRoles());
  }

  public function testNoRoleIsDeletedWhenNoneWasCreated(): void {
    $backend = $this->createBackend([RoleCapabilityInterface::class]);
    $backend->expects($this->never())->method('deleteRole');

    $this->createContext($backend)->authAfterScenario($this->createAfterScenarioScope());
  }

  public function testUsersAreDeletedBeforeRoles(): void {
    $deleted = [];

    $backend = $this->createBackend([UserCapabilityInterface::class, RoleCapabilityInterface::class]);
    $backend->method('deleteUser')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'user';
    });
    $backend->method('deleteRole')->willReturnCallback(static function (string $role_name) use (&$deleted): void {
      $deleted[] = 'role';
    });

    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $context = $this->createContext($backend, $user_registry);
    $context->testSetRoles(['editor']);

    $context->authAfterScenario($this->createAfterScenarioScope());

    $this->assertSame(['user', 'role'], $deleted);
  }

  public function testRolesAreDeletedWhenUserCleanupFails(): void {
    $backend = $this->createBackend([UserCapabilityInterface::class, RoleCapabilityInterface::class]);
    $backend->method('deleteUser')->willThrowException(new \RuntimeException('The user could not be deleted.'));
    $backend->expects($this->once())->method('deleteRole')->with('editor');

    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $context = $this->createContext($backend, $user_registry);
    $context->testSetRoles(['editor']);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The user could not be deleted.');

    $context->authAfterScenario($this->createAfterScenarioScope());
  }

  public function testBothCleanupFailuresAreReported(): void {
    $users_failure = new \RuntimeException('The user could not be deleted.');

    $backend = $this->createBackend([UserCapabilityInterface::class, RoleCapabilityInterface::class]);
    $backend->method('deleteUser')->willThrowException($users_failure);
    $backend->method('deleteRole')->willThrowException(new \RuntimeException('The role could not be deleted.'));

    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $context = $this->createContext($backend, $user_registry);
    $context->testSetRoles(['editor']);

    try {
      $context->authAfterScenario($this->createAfterScenarioScope());
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('Removing the created users failed: The user could not be deleted.' . PHP_EOL . 'Removing the created roles failed: The role could not be deleted.', $exception->getMessage());
      $this->assertSame($users_failure, $exception->getPrevious());

      return;
    }

    $this->fail('A failure in both the user and the role cleanup did not fail the teardown.');
  }

  public function testStaticCachesAreClearedOnBackendTheScenarioReached(): void {
    $backend = $this->createBackend([CacheCapabilityInterface::class]);
    $backend->expects($this->once())->method('cacheClearStatic');

    $context = $this->createContext($backend);
    $context->backendFor(CacheCapabilityInterface::class);

    $context->staticCacheAfterScenario($this->createAfterScenarioScope());
  }

  public function testStaticCachesAreClearedOnEveryBackendTheScenarioReached(): void {
    $drush = $this->createBackend([CacheCapabilityInterface::class, DrushCapabilityInterface::class]);
    $drush->expects($this->once())->method('cacheClearStatic');
    $unreached = $this->createBackend([CacheCapabilityInterface::class]);
    $unreached->expects($this->never())->method('cacheClearStatic');
    $drupal = $this->createBackend([CacheCapabilityInterface::class, ContentCapabilityInterface::class]);
    $drupal->expects($this->once())->method('cacheClearStatic');

    $context = $this->createContext(['drush' => $drush, 'unreached' => $unreached, 'drupal' => $drupal]);
    $context->backendFor(DrushCapabilityInterface::class);
    $context->backendFor(ContentCapabilityInterface::class);

    $context->staticCacheClear();
  }

  public function testStaticCachesAreSkippedOnBackendTheScenarioNeverReached(): void {
    $backend = $this->createBackend([CacheCapabilityInterface::class]);
    $backend->expects($this->never())->method('cacheClearStatic');

    $this->createContext($backend)->staticCacheAfterScenario($this->createAfterScenarioScope());
  }

  public function testStaticCachesAreSkippedOnAnIncapableBackend(): void {
    $this->expectNotToPerformAssertions();

    $this->createContext($this->createMock(BackendInterface::class))->staticCacheAfterScenario($this->createAfterScenarioScope());
  }

  /**
   * Tests which values of the opt-out variable disable cleanup.
   *
   * @param string $value
   *   The value of the cleanup opt-out variable.
   * @param bool $expected_cleanup
   *   Whether cleanup is expected to run.
   */
  #[DataProvider('dataProviderCleanupOptOut')]
  public function testCleanupOptOut(string $value, bool $expected_cleanup): void {
    putenv('BEHAT_STEPS_DISABLE_CLEANUP=' . $value);

    $backend = $this->createContentBackend();
    $backend->expects($expected_cleanup ? $this->once() : $this->never())->method('deleteNode');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('node', 'page')]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope());
  }

  public static function dataProviderCleanupOptOut(): \Iterator {
    yield 'empty value still cleans up' => ['', TRUE];
    yield 'unrecognized value still cleans up' => ['maybe', TRUE];
    yield 'zero still cleans up' => ['0', TRUE];
    yield 'one disables cleanup' => ['1', FALSE];
    yield 'true disables cleanup' => ['TRUE', FALSE];
    yield 'yes disables cleanup' => ['yes', FALSE];
    yield 'on disables cleanup' => [' On ', FALSE];
  }

  /**
   * Tests that the skip tag disables entity cleanup from either level.
   *
   * @param list<string> $scenario_tags
   *   Tags on the scenario.
   * @param list<string> $feature_tags
   *   Tags on the feature.
   */
  #[DataProvider('dataProviderTheSkipTagDisablesEntityCleanup')]
  public function testTheSkipTagDisablesEntityCleanup(array $scenario_tags, array $feature_tags): void {
    $backend = $this->createContentBackend();
    $backend->expects($this->never())->method('deleteNode');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('node', 'page')]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope($scenario_tags, $feature_tags));

    $this->assertCount(1, $context->testGetCreatedStubs());
  }

  public static function dataProviderTheSkipTagDisablesEntityCleanup(): \Iterator {
    yield 'on the scenario' => [['behat-steps-skip:EntityLifecycleTrait'], []];
    yield 'on the feature' => [[], ['behat-steps-skip:EntityLifecycleTrait']];
  }

  public function testTheAuthSkipTagLeavesEntityCleanupRunning(): void {
    $backend = $this->createContentBackend();
    $backend->expects($this->once())->method('deleteNode');

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('node', 'page')]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-skip:AuthTrait']));

    $this->assertSame([], $context->testGetCreatedStubs());
  }

  /**
   * Tests that the cleanup opt-out and the skip tag both keep the auth state.
   *
   * @param string $opt_out
   *   The value of the cleanup opt-out variable.
   * @param list<string> $scenario_tags
   *   Tags on the scenario.
   * @param list<string> $feature_tags
   *   Tags on the feature.
   */
  #[DataProvider('dataProviderAuthCleanupIsSkipped')]
  public function testAuthCleanupIsSkipped(string $opt_out, array $scenario_tags, array $feature_tags): void {
    putenv('BEHAT_STEPS_DISABLE_CLEANUP=' . $opt_out);

    $backend = $this->createBackend([UserCapabilityInterface::class, RoleCapabilityInterface::class]);
    $backend->expects($this->never())->method('deleteUser');
    $backend->expects($this->never())->method('deleteRole');

    // The normal path calls 'fastLogout()' even for a scenario that created
    // no users, so the 'never()' expectation proves the early return ran.
    /** @var \DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface&\DrevOps\BehatSteps\Extension\Auth\FastLogoutInterface&\PHPUnit\Framework\MockObject\MockObject $authenticator */
    $authenticator = $this->createMockForIntersectionOfInterfaces([AuthenticatorInterface::class, FastLogoutInterface::class]);
    $authenticator->expects($this->never())->method('fastLogout');

    $user_registry = new UserRegistry();
    $user_registry->addUser(new EntityStub('user', NULL, ['name' => 'alice']));

    $context = $this->createContext($backend, $user_registry, $authenticator);
    $context->testSetRoles(['editor']);

    $context->authAfterScenario($this->createAfterScenarioScope($scenario_tags, $feature_tags));

    $this->assertTrue($user_registry->hasUsers());
    $this->assertSame(['editor'], $context->testGetRoles());
  }

  public static function dataProviderAuthCleanupIsSkipped(): \Iterator {
    yield 'the cleanup opt-out' => ['1', [], []];
    yield 'the skip tag on the scenario' => ['', ['behat-steps-skip:AuthTrait'], []];
    yield 'the skip tag on the feature' => ['', [], ['behat-steps-skip:AuthTrait']];
  }

  public function testTheEntitySkipTagLeavesRoleCleanupRunning(): void {
    $backend = $this->createBackend([RoleCapabilityInterface::class]);
    $backend->expects($this->once())->method('deleteRole');

    $context = $this->createContext($backend);
    $context->testSetRoles(['editor']);

    $context->authAfterScenario($this->createAfterScenarioScope(['behat-steps-skip:EntityLifecycleTrait']));

    $this->assertSame([], $context->testGetRoles());
  }

  public function testTheEntityCleanupSkipTagSparesOnlyTheNamedType(): void {
    $deleted = [];

    $backend = $this->createContentBackend();
    $backend->method('deleteNode')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'node';
    });
    $backend->method('deleteTerm')->willReturnCallback(static function (EntityStub $stub) use (&$deleted): void {
      $deleted[] = 'term';
    });

    $context = $this->createContext($backend);
    $context->testSetCreatedStubs([new EntityStub('taxonomy_term', 'tags'), new EntityStub('node', 'page')]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup-skip:node']));

    $this->assertSame(['term'], $deleted);
  }

  /**
   * Tests which entity types the cleanup tags delete the new entities of.
   *
   * @param list<string> $scenario_tags
   *   Tags on the scenario.
   * @param list<string> $feature_tags
   *   Tags on the feature.
   * @param list<string> $expected
   *   The entities deleted, in order, as 'type:id'.
   */
  #[DataProvider('dataProviderTheCleanupTagDeletesNewEntities')]
  public function testTheCleanupTagDeletesNewEntities(array $scenario_tags, array $feature_tags, array $expected): void {
    $deleted = new \ArrayObject();
    $context = $this->createContext($this->createLookupBackend($deleted));

    $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope($scenario_tags, $feature_tags));
    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope($scenario_tags, $feature_tags));

    $this->assertSame($expected, $deleted->getArrayCopy());
  }

  public static function dataProviderTheCleanupTagDeletesNewEntities(): \Iterator {
    $node = 'behat-steps-entity-cleanup:node';
    $media = 'behat-steps-entity-cleanup:media';

    yield 'no tag' => [[], [], []];
    yield 'a tag without a type' => [['behat-steps-entity-cleanup:'], [], []];
    yield 'on the scenario' => [[$node], [], ['node:12', 'node:11']];
    yield 'on the feature' => [[], [$node], ['node:12', 'node:11']];
    yield 'repeated for another type' => [[$node, $media], [], ['node:12', 'node:11', 'media:6']];
    yield 'on both lines for different types' => [[$media], [$node], ['node:12', 'node:11', 'media:6']];
    yield 'on both lines for the same type' => [[$node], [$node], ['node:12', 'node:11']];
    yield 'beside the skip tag of the type' => [[$node, $media, 'behat-steps-entity-cleanup-skip:node'], [], ['media:6']];
    yield 'beside the skip tag of the trait' => [[$node, 'behat-steps-skip:EntityLifecycleTrait'], [], []];
  }

  public function testTheCleanupTagLooksUpEntitiesAfterTheRegisteredOnesAreDeleted(): void {
    $calls = new \ArrayObject();
    $backend = $this->createLookupBackend($calls, TRUE);

    $context = $this->createContext($backend);
    $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:media']));
    $context->testSetCreatedStubs([new EntityStub('node', 'page', ['nid' => 20])]);

    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup:media']));

    $this->assertSame(['node:20', 'find:media', 'media:6'], $calls->getArrayCopy());
  }

  public function testTheCleanupOptOutKeepsTheEntitiesOfTheCleanupTag(): void {
    putenv('BEHAT_STEPS_DISABLE_CLEANUP=1');

    $backend = $this->createBackend([EntityLookupCapabilityInterface::class, NodeCapabilityInterface::class]);
    $backend->expects($this->never())->method('getHighestEntityId');
    $backend->expects($this->never())->method('findEntityIds');
    $backend->expects($this->never())->method('deleteNode');

    $context = $this->createContext($backend);
    $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:node']));
    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup:node']));
  }

  public function testTheCleanupTagRejectsTypeTheBackendRefuses(): void {
    $refusal = new \RuntimeException('Unknown entity type "nonexistent".');

    $backend = $this->createBackend([EntityLookupCapabilityInterface::class]);
    $backend->method('getHighestEntityId')->willThrowException($refusal);
    $backend->expects($this->never())->method('findEntityIds');

    $context = $this->createContext($backend);

    try {
      $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:nonexistent']));
      $this->fail('The tag accepted an entity type the backend refuses.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('The tag "@behat-steps-entity-cleanup:nonexistent" cannot be applied: Unknown entity type "nonexistent".', $exception->getMessage());
      $this->assertSame($refusal, $exception->getPrevious());
    }

    // Behat runs the teardown after a failed setup hook as well.
    $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup:nonexistent']));
  }

  public function testTheCleanupTagRefusesBackendWithoutLookup(): void {
    $this->expectException(UnsupportedBackendActionException::class);

    $this->createContext($this->createContentBackend())->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:node']));
  }

  public function testTheCleanupTagRunsWhenRegisteredEntityFailsToDelete(): void {
    $deleted = new \ArrayObject();
    $backend = $this->createLookupBackend($deleted);
    $backend->method('deleteTerm')->willThrowException(new \RuntimeException('The term could not be deleted.'));

    $context = $this->createContext($backend);
    $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:node']));
    $context->testSetCreatedStubs([new EntityStub('taxonomy_term', 'tags')]);

    try {
      $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup:node']));
      $this->fail('A failure to delete a registered entity did not fail the teardown.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('The term could not be deleted.', $exception->getMessage());
    }

    $this->assertSame(['node:12', 'node:11'], $deleted->getArrayCopy());
  }

  public function testBothEntityCleanupFailuresAreReported(): void {
    $term_failure = new \RuntimeException('The term could not be deleted.');

    $backend = $this->createLookupBackend(new \ArrayObject());
    $backend->method('deleteTerm')->willThrowException($term_failure);
    $backend->method('deleteUser')->willThrowException(new \RuntimeException('The user could not be deleted.'));

    $context = $this->createContext($backend);
    $context->entityLifecycleBeforeScenario($this->createBeforeScenarioScope(['behat-steps-entity-cleanup:user']));
    $context->testSetCreatedStubs([new EntityStub('taxonomy_term', 'tags')]);

    try {
      $context->entityLifecycleAfterScenario($this->createAfterScenarioScope(['behat-steps-entity-cleanup:user']));
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('Removing the registered entities failed: The term could not be deleted.' . PHP_EOL . 'Removing the entities of the tagged types failed: The user could not be deleted.', $exception->getMessage());
      $this->assertSame($term_failure, $exception->getPrevious());

      return;
    }

    $this->fail('A failure in both cleanup passes did not fail the teardown.');
  }

  /**
   * Tests that a stub carrying no usable id is not registered for cleanup.
   *
   * @param array<string, mixed> $values
   *   The values of the stub.
   */
  #[DataProvider('dataProviderStubWithoutIdIsNotRegisteredForCleanup')]
  public function testStubWithoutIdIsNotRegisteredForCleanup(array $values): void {
    $context = $this->createContext($this->createContentBackend());
    $context->entityLifecycleRegister(new EntityStub('node', 'page', $values), 'nid');

    $this->assertSame([], $context->testGetCreatedStubs());
  }

  public static function dataProviderStubWithoutIdIsNotRegisteredForCleanup(): \Iterator {
    yield 'no id' => [['title' => 'A title']];
    yield 'an empty id' => [['nid' => '']];
    yield 'an id that is not a scalar' => [['nid' => ['5']]];
  }

  /**
   * Tests that a registered stub keeps only the type, bundle and id.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The stub to register.
   * @param string $id_key
   *   The id key of its entity type.
   * @param string|null $expected_bundle
   *   The bundle the registered stub carries.
   * @param array<string, mixed> $expected_values
   *   The values the registered stub carries.
   */
  #[DataProvider('dataProviderRegisterKeepsOnlyTheId')]
  public function testRegisterKeepsOnlyTheId(EntityStub $stub, string $id_key, ?string $expected_bundle, array $expected_values): void {
    $context = $this->createContext($this->createContentBackend());
    $context->entityLifecycleRegister($stub, $id_key);

    $registered = $context->testGetCreatedStubs();

    $this->assertCount(1, $registered);
    $this->assertSame($stub->getEntityType(), $registered[0]->getEntityType());
    $this->assertSame($expected_bundle, $registered[0]->getBundle());
    $this->assertSame($expected_values, $registered[0]->getValues());
    $this->assertFalse($registered[0]->isSaved(), 'Cleanup loads the entity again, so it tolerates a row the scenario already deleted.');
  }

  public static function dataProviderRegisterKeepsOnlyTheId(): \Iterator {
    yield 'an id under the id key' => [new EntityStub('media', 'image', ['mid' => '7', 'name' => 'Logo']), 'mid', 'image', ['mid' => '7']];
    yield 'a saved entity' => [
      (new EntityStub('menu'))->markSaved(new class() {

        public function id(): string {
          return 'footer';
        }

      }),
      'id',
      NULL,
      ['id' => 'footer'],
    ];
  }

  /**
   * Tests which of 3 same-label menus is the newest.
   *
   * @param array<int, string> $registered
   *   The ids of the menus the scenario created, in creation order.
   * @param string $expected
   *   The id of the menu expected to be the newest.
   */
  #[DataProvider('dataProviderFindNewest')]
  public function testFindNewest(array $registered, string $expected): void {
    $context = new RegistryExposingContext();
    $stubs = $this->createMenuStubs(['shared', 'shared_2', 'shared_10']);

    foreach ($registered as $id) {
      $context->entityLifecycleRegister($stubs[$id], 'id');
    }

    $this->assertSame($expected, $context->entityLifecycleFindNewest($stubs, 'id')?->getValue('id'));
  }

  public static function dataProviderFindNewest(): array {
    return [
      'none created by the scenario' => [[], 'shared_10'],
      'one created by the scenario' => [['shared_2'], 'shared_2'],
      'several created by the scenario' => [['shared_10', 'shared'], 'shared'],
    ];
  }

  public function testFindNewestMatchesSavedStub(): void {
    $context = new RegistryExposingContext();
    $context->testSetCreatedStubs([
      (new EntityStub('menu'))->markSaved(new class() {

        public function id(): string {
          return 'shared';
        }

      }),
    ]);

    $this->assertSame('shared', $context->entityLifecycleFindNewest($this->createMenuStubs(['shared', 'shared_2']), 'id')?->getValue('id'));
  }

  public function testFindNewestSkipsStubOfAnotherTypeWithTheSameId(): void {
    $context = new RegistryExposingContext();
    $context->entityLifecycleRegister(new EntityStub('date_format', NULL, ['id' => 'shared']), 'id');

    $this->assertSame('shared_2', $context->entityLifecycleFindNewest($this->createMenuStubs(['shared', 'shared_2']), 'id')?->getValue('id'));
  }

  public function testFindNewestReadsTheIdsTheStubsCarry(): void {
    $stubs = array_values($this->createMenuStubs(['shared_10', 'shared_2']));

    $this->assertSame('shared_10', (new RegistryExposingContext())->entityLifecycleFindNewest($stubs, 'id')?->getValue('id'));
  }

  public function testFindNewestReturnsNullForNoStubs(): void {
    $this->assertNull((new RegistryExposingContext())->entityLifecycleFindNewest([], 'id'));
  }

  public function testFindNewestRejectsStubWithoutId(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The "menu" stub carries no id under the key "id".');

    (new RegistryExposingContext())->entityLifecycleFindNewest([new EntityStub('menu')], 'id');
  }

  public function testLoginDelegatesToTheAuthenticator(): void {
    $user = new EntityStub('user', NULL, ['name' => 'alice']);

    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->expects($this->once())->method('login')->with($user);

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLogin($user);
  }

  public function testLoginWithUrlDelegatesToTheAuthenticator(): void {
    $user = new EntityStub('user', NULL, ['name' => 'alice']);

    /** @var \DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface&\DrevOps\BehatSteps\Extension\Auth\UrlLoginInterface&\PHPUnit\Framework\MockObject\MockObject $authenticator */
    $authenticator = $this->createMockForIntersectionOfInterfaces([AuthenticatorInterface::class, UrlLoginInterface::class]);
    $authenticator->expects($this->once())->method('loginWithUrl')->with($user, '/user/reset/7/1/hash/login');
    $authenticator->expects($this->never())->method('login');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLoginWithUrl($user, '/user/reset/7/1/hash/login');
  }

  public function testLoginWithUrlRejectsAnAuthenticatorWithoutUrlLogin(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('The authenticator "%s" cannot log in through a URL.', $authenticator::class));

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLoginWithUrl(new EntityStub('user'), '/login');
  }

  public function testLogoutDelegatesToTheAuthenticator(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->expects($this->once())->method('logout');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLogout();
  }

  public function testFastLogoutIsUsedWhenAskedForAndSupported(): void {
    /** @var \DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface&\DrevOps\BehatSteps\Extension\Auth\FastLogoutInterface&\PHPUnit\Framework\MockObject\MockObject $authenticator */
    $authenticator = $this->createMockForIntersectionOfInterfaces([AuthenticatorInterface::class, FastLogoutInterface::class]);
    $authenticator->expects($this->once())->method('fastLogout');
    $authenticator->expects($this->never())->method('logout');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLogout(TRUE);
  }

  public function testFastLogoutFallsBackWhenUnsupported(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->expects($this->once())->method('logout');

    $this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authLogout(TRUE);
  }

  public function testIsLoggedInDelegatesToTheAuthenticator(): void {
    $authenticator = $this->createMock(AuthenticatorInterface::class);
    $authenticator->method('isLoggedIn')->willReturn(TRUE);

    $this->assertTrue($this->createContext($this->createMock(BackendInterface::class), NULL, $authenticator)->authIsLoggedIn());
  }

  /**
   * Builds an initialized context over the given backends.
   *
   * @param \DrevOps\BehatSteps\Backend\BackendInterface|array<string, \DrevOps\BehatSteps\Backend\BackendInterface> $backends
   *   The backend the registry returns, or several keyed by name in the
   *   scenario's order.
   * @param \DrevOps\BehatSteps\Extension\Registry\UserRegistryInterface|null $user_registry
   *   The user registry, when the test inspects it.
   * @param \DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface|null $authenticator
   *   The authenticator, when the test inspects it.
   * @param \Behat\Testwork\Hook\HookDispatcher|null $dispatcher
   *   The hook dispatcher, when the test needs one that finds hooks.
   */
  protected function createContext(BackendInterface|array $backends, ?UserRegistryInterface $user_registry = NULL, ?AuthenticatorInterface $authenticator = NULL, ?HookDispatcher $dispatcher = NULL): RegistryExposingContext {
    $environment = $this->createMock(Environment::class);
    $environment->method('bindCallee')->willReturnCallback(static fn(Callee $callee): mixed => $callee->getCallable());

    $backends = is_array($backends) ? $backends : ['test' => $backends];
    $names = array_keys($backends);

    $backend_registry = new BackendRegistry($backends);
    $backend_registry->setScenarioBackends(array_combine($names, $names));
    $backend_registry->setEnvironment($environment);

    $context = new RegistryExposingContext();
    $context->setBackendRegistry($backend_registry);
    $context->setHookDispatcher($dispatcher ?? $this->createHookDispatcher());
    $context->authSetUserRegistry($user_registry ?? new UserRegistry());
    $context->authSetAuthenticator($authenticator ?? $this->createMock(AuthenticatorInterface::class));

    return $context;
  }

  /**
   * Builds a backend double implementing the given capabilities.
   *
   * @param array<int, class-string> $capabilities
   *   The capability interfaces the backend should satisfy.
   *
   * @return \DrevOps\BehatSteps\Backend\BackendInterface&\PHPUnit\Framework\MockObject\MockObject
   *   The backend double.
   */
  protected function createBackend(array $capabilities): BackendInterface&MockObject {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\PHPUnit\Framework\MockObject\MockObject $backend */
    $backend = $this->createMockForIntersectionOfInterfaces([BackendInterface::class, ...$capabilities]);

    return $backend;
  }

  /**
   * Builds a backend double that creates content, nodes and terms.
   *
   * @return \DrevOps\BehatSteps\Backend\BackendInterface&\PHPUnit\Framework\MockObject\MockObject
   *   The backend double.
   */
  protected function createContentBackend(): BackendInterface&MockObject {
    return $this->createBackend([ContentCapabilityInterface::class, NodeCapabilityInterface::class, TermCapabilityInterface::class]);
  }

  /**
   * Builds a backend double that holds entities created during a scenario.
   *
   * @param \ArrayObject<int, string> $deleted
   *   Collects each deleted node and media item as 'type:id'.
   * @param bool $should_record_lookups
   *   Collect each lookup as 'find:type' too.
   *
   * @return \DrevOps\BehatSteps\Backend\BackendInterface&\PHPUnit\Framework\MockObject\MockObject
   *   The backend double.
   */
  protected function createLookupBackend(\ArrayObject $deleted, bool $should_record_lookups = FALSE): BackendInterface&MockObject {
    $id_keys = ['node' => 'nid', 'media' => 'mid', 'user' => 'uid'];
    $highest_ids = ['node' => 10, 'media' => 5, 'user' => 1];
    $new_ids = ['node' => ['11', '12'], 'media' => ['6'], 'user' => ['2']];

    $backend = $this->createBackend([
      ContentCapabilityInterface::class,
      EntityDefinitionCapabilityInterface::class,
      EntityLookupCapabilityInterface::class,
      NodeCapabilityInterface::class,
      TermCapabilityInterface::class,
      UserCapabilityInterface::class,
    ]);
    $backend->method('getEntityIdKey')->willReturnCallback(static fn(string $entity_type): string => $id_keys[$entity_type]);
    $backend->method('getHighestEntityId')->willReturnCallback(static fn(string $entity_type): int => $highest_ids[$entity_type]);
    $backend->method('findEntityIds')->willReturnCallback(static function (string $entity_type, array $conditions) use ($deleted, $should_record_lookups, $id_keys, $highest_ids, $new_ids): array {
      if ($should_record_lookups) {
        $deleted->append('find:' . $entity_type);
      }

      return $conditions === [$id_keys[$entity_type] => ['>', $highest_ids[$entity_type]]] ? $new_ids[$entity_type] : [];
    });

    $record = static function (EntityStub $stub) use ($deleted, $id_keys): void {
      $deleted->append($stub->getEntityType() . ':' . $stub->getValue($id_keys[$stub->getEntityType()]));
    };
    $backend->method('deleteNode')->willReturnCallback($record);
    $backend->method('deleteEntity')->willReturnCallback($record);

    return $backend;
  }

  /**
   * Builds the stubs of menus that share 1 label.
   *
   * @param array<int, string> $ids
   *   The menu ids.
   *
   * @return array<string, \DrevOps\BehatSteps\Backend\Entity\EntityStub>
   *   The stubs, keyed by id.
   */
  protected function createMenuStubs(array $ids): array {
    $stubs = [];

    foreach ($ids as $id) {
      $stubs[$id] = new EntityStub('menu', NULL, ['id' => $id]);
    }

    return $stubs;
  }

}
