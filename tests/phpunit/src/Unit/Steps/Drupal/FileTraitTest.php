<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Backend\BlackboxBackendInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrushBackendInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\FileTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the file module checks of the managed file steps and the setup hook.
 */
#[CoversTrait(FileTrait::class)]
class FileTraitTest extends UnitTestCase {

  /**
   * Tests that a managed file step or helper fails without the file module.
   *
   * The trait's 'enabled' option switches off its hooks but not a step, so the
   * message names no way to switch the trait off.
   *
   * @param string $method
   *   The step or helper to call.
   * @param array<int, mixed> $args
   *   The arguments to call it with.
   */
  #[DataProvider('dataProviderMissingModuleFails')]
  public function testMissingModuleFails(string $method, array $args): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(FALSE);

    try {
      $this->createContext($drupal)->{$method}(...$args);
      $this->fail(sprintf('%s() ran on a site without the file module.', $method));
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('FileTrait requires that the core "file" module is enabled, for the managed file steps, which does not hold.', $exception->getMessage());
    }
  }

  public static function dataProviderMissingModuleFails(): \Iterator {
    $stub = new EntityStub('file', NULL, ['status' => 1]);

    yield 'fileCreateManagedMultiple' => ['fileCreateManagedMultiple', [new TableNode([['path'], ['document.pdf']])]];
    yield 'fileDeleteManagedMultiple' => ['fileDeleteManagedMultiple', [new TableNode([['filename'], ['document.pdf']])]];
    yield 'fileCreateManaged' => ['fileCreateManaged', ['document.pdf', $stub]];
    yield 'fileCreateEntity' => ['fileCreateEntity', ['document.pdf', $stub]];
    yield 'fileLoadMultiple' => ['fileLoadMultiple', []];
  }

  public function testUnmanagedFileStepsRunWithoutTheModule(): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($this->never())->method('moduleIsEnabled');
    $drupal->method('fileExistsUnmanaged')->willReturnMap([['public://present.txt', TRUE], ['public://missing.txt', FALSE]]);
    $drupal->method('fileReadUnmanaged')->with('public://present.txt')->willReturn('debug=true');

    $context = $this->createContext($drupal);

    $context->fileAssertUnmanagedExists('public://present.txt');
    $context->fileAssertUnmanagedNotExists('public://missing.txt');
    $context->fileAssertUnmanagedContains('public://present.txt', 'debug=true');
    $context->fileAssertUnmanagedNotContains('public://present.txt', 'debug=false');
  }

  /**
   * Tests that a saved value cannot move a file outside the written URI.
   *
   * @param string $method
   *   The step to call.
   * @param array<int, string> $args
   *   The arguments after the URI.
   */
  #[DataProvider('dataProviderSavedValueStaysBelowTheUri')]
  public function testSavedValueStaysBelowTheUri(string $method, array $args): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($this->never())->method('fileExistsUnmanaged');
    $drupal->expects($this->never())->method('fileReadUnmanaged');
    $drupal->expects($this->never())->method('fileWriteUnmanaged');
    $context = $this->createContext($drupal);
    $context->savedValueSet('name', '../../settings.php');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value in the file URI must not hold a URL scheme, an absolute path or a ".." segment');

    $context->{$method}($context->savedValueSubstitute('public://{{ name }}'), ...$args);
  }

  public static function dataProviderSavedValueStaysBelowTheUri(): \Iterator {
    yield 'exists' => ['fileAssertUnmanagedExists', []];
    yield 'not exists' => ['fileAssertUnmanagedNotExists', []];
    yield 'contains' => ['fileAssertUnmanagedContains', ['a']];
    yield 'not contains' => ['fileAssertUnmanagedNotContains', ['a']];
    yield 'create' => ['fileCreateUnmanagedWithContent', ['a']];
  }

  public function testManagedFileRejectsSavedValueWithAbsolutePath(): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);
    $context = $this->createContext($drupal);
    $context->savedValueSet('path', '/etc/passwd');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value in the file path must not hold');

    $context->fileCreateEntity($context->savedValueSubstitute('{{ path }}'), new EntityStub('file', NULL, ['status' => 1]));
  }

  /**
   * Tests that the step writes the scheme of a file URI.
   *
   * @param string $method
   *   The step to call.
   * @param array<int, string> $args
   *   The arguments after the URI.
   */
  #[DataProvider('dataProviderSavedValueStartsNoUri')]
  public function testSavedValueStartsNoUri(string $method, array $args): void {
    $context = $this->createContext($this->createStub(DrupalBackendInterface::class));
    $context->savedValueSet('name', 'files/a.txt');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The file URI "files/a.txt" starts with a saved value. Write its scheme, such as "public://", in the step.');

    $context->{$method}($context->savedValueSubstitute('{{ name }}'), ...$args);
  }

  public static function dataProviderSavedValueStartsNoUri(): \Iterator {
    yield from static::dataProviderSavedValueStaysBelowTheUri();
  }

  /**
   * Tests writing to a destination that already holds a file.
   *
   * @param string $uri
   *   The URI, with a token naming the value.
   * @param bool $is_accepted
   *   Whether the file is written.
   */
  #[DataProvider('dataProviderSavedValueReplacesNoFile')]
  public function testSavedValueReplacesNoFile(string $uri, bool $is_accepted): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->method('fileExistsUnmanaged')->willReturnCallback(static fn(string $uri): bool => $uri === 'public://logo.png');
    $drupal->expects($is_accepted ? $this->once() : $this->never())->method('fileWriteUnmanaged');
    $context = $this->createContext($drupal);
    $context->savedValueSet('name', 'logo.png');
    $context->savedValueSet('other', 'other.png');

    if (!$is_accepted) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('The file "public://logo.png" already exists. A saved value cannot name a file to replace.');
    }

    $context->fileCreateUnmanaged($context->savedValueSubstitute($uri));
  }

  public static function dataProviderSavedValueReplacesNoFile(): \Iterator {
    yield 'existing file' => ['public://{{ name }}', FALSE];
    yield 'new file' => ['public://{{ other }}', TRUE];
    yield 'existing file that the step names' => ['public://logo.png', TRUE];
  }

  /**
   * Tests replacing a file that the scenario has written.
   *
   * @param string $uri
   *   The URI of the first write, with or without a token.
   */
  #[DataProvider('dataProviderSavedValueReplacesFileOfTheScenario')]
  public function testSavedValueReplacesFileOfTheScenario(string $uri): void {
    $is_present = FALSE;
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->method('fileExistsUnmanaged')->willReturnCallback(static function () use (&$is_present): bool {
      return $is_present;
    });
    $drupal->expects($this->exactly(2))->method('fileWriteUnmanaged')->willReturnCallback(static function () use (&$is_present): void {
      $is_present = TRUE;
    });
    $context = $this->createContext($drupal);
    $context->savedValueSet('name', 'logo.png');

    $context->fileCreateUnmanaged($context->savedValueSubstitute($uri));
    $context->fileCreateUnmanaged($context->savedValueSubstitute('public://{{ name }}'));
  }

  public static function dataProviderSavedValueReplacesFileOfTheScenario(): \Iterator {
    yield 'saved name' => ['public://{{ name }}'];
    yield 'written name' => ['public://logo.png'];
  }

  /**
   * Tests a managed file whose destination already holds a file.
   *
   * @param string $path
   *   The path of the fixture, with a token naming the value.
   * @param string|null $uri
   *   The destination, or NULL for the default one.
   */
  #[DataProvider('dataProviderSavedValueReplacesNoManagedFile')]
  public function testSavedValueReplacesNoManagedFile(string $path, ?string $uri): void {
    $this->writeFixture('logo.png', 'content');
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);
    $drupal->method('fileExistsUnmanaged')->willReturn(TRUE);
    $drupal->expects($this->never())->method('fileWriteManaged');
    $context = $this->createContext($drupal);
    $context->setMinkParameters(['files_path' => static::$tmp]);
    $context->savedValueSet('name', 'logo.png');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The file "public://logo.png" already exists. A saved value cannot name a file to replace.');

    $context->fileCreateEntity($context->savedValueSubstitute($path), new EntityStub('file'), $uri === NULL ? NULL : $context->savedValueSubstitute($uri));
  }

  public static function dataProviderSavedValueReplacesNoManagedFile(): \Iterator {
    yield 'saved URI' => ['logo.png', 'public://{{ name }}'];
    yield 'saved path' => ['{{ name }}', NULL];
  }

  public function testManagedFileOfSavedNameIsFixture(): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);
    $context = $this->createContext($drupal);
    $context->setMinkParameters(['files_path' => static::$tmp]);
    $context->savedValueSet('path', 'composer.json');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The file "composer.json" is not in the fixtures directory. When a saved value starts a file path, the file has to be there.');

    $context->fileCreateEntity($context->savedValueSubstitute('{{ path }}'), new EntityStub('file', NULL, ['status' => 1]));
  }

  /**
   * Tests that a failure quotes only the start of a long file.
   *
   * @param string $method
   *   The step to call.
   * @param string $content
   *   The content the step looks for.
   */
  #[DataProvider('dataProviderFailureQuotesTheStartOfTheFile')]
  public function testFailureQuotesTheStartOfTheFile(string $method, string $content): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('fileExistsUnmanaged')->willReturn(TRUE);
    $drupal->method('fileReadUnmanaged')->willReturn(str_repeat('é', 201) . 'secret');
    $context = $this->createContext($drupal);
    $mink = new Mink(['default' => new Session($this->createStub(DriverInterface::class))]);
    $mink->setDefaultSessionName('default');
    $context->setMink($mink);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The file content "' . str_repeat('é', 200) . '..."');

    $context->{$method}('public://present.txt', $content);
  }

  public static function dataProviderFailureQuotesTheStartOfTheFile(): \Iterator {
    yield 'contains' => ['fileAssertUnmanagedContains', 'missing'];
    yield 'not contains' => ['fileAssertUnmanagedNotContains', 'é'];
  }

  public function testWriteUnmanagedWritesThroughTheBackendAndTeardownDeletesTheFiles(): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($this->once())->method('fileWriteUnmanaged')->with('public://sample.txt', 'content');
    $drupal->expects($this->once())->method('fileDeleteUnmanaged')->with('public://sample.txt');

    $context = $this->createContext($drupal);

    $context->fileCreateUnmanagedWithContent('public://sample.txt', 'content');
    $context->fileAfterScenario($this->createAfterScenarioScope());
    $context->fileAfterScenario($this->createAfterScenarioScope());
  }

  public function testTeardownOfScenarioThatWroteNothingTouchesNoBackend(): void {
    $this->expectNotToPerformAssertions();

    // The context holds no backend registry, so resolving a backend would
    // throw.
    (new FileTraitTestImplementation())->fileAfterScenario($this->createAfterScenarioScope());
  }

  public function testSetupHookPreparesTheDirectories(): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($this->exactly(2))->method('filePrepareDirectory')->with($this->logicalOr('private://', 'temporary://'))->willReturn(FALSE);

    $this->createContext($drupal)->fileBeforeScenario($this->createBeforeScenarioScope());
  }

  /**
   * Tests that the setup hook bootstraps nothing without a backend writing files.
   *
   * @param array<string, class-string<\DrevOps\BehatSteps\Backend\BackendInterface>> $backends
   *   The backend interfaces the scenario lists, keyed by name.
   */
  #[DataProvider('dataProviderSetupHookSkipsSuiteWithoutInProcessBackend')]
  public function testSetupHookSkipsSuiteWithoutInProcessBackend(array $backends): void {
    $doubles = [];

    foreach ($backends as $name => $interface) {
      $backend = $this->createMock($interface);
      $backend->expects($this->never())->method('bootstrap');
      $doubles[$name] = $backend;
    }

    $registry = new BackendRegistry($doubles);
    $registry->setScenarioBackends(array_combine(array_keys($doubles), array_keys($doubles)));

    $context = new FileTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $context->fileBeforeScenario($this->createBeforeScenarioScope());
  }

  public static function dataProviderSetupHookSkipsSuiteWithoutInProcessBackend(): \Iterator {
    yield 'drush' => [['drush' => DrushBackendInterface::class]];
    yield 'blackbox' => [['blackbox' => BlackboxBackendInterface::class]];
    yield 'drush and blackbox' => [['drush' => DrushBackendInterface::class, 'blackbox' => BlackboxBackendInterface::class]];
  }

  /**
   * Creates a context backed by the given Drupal backend.
   *
   * @param \DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface $drupal
   *   The backend the scenario lists.
   */
  protected function createContext(DrupalBackendInterface $drupal): FileTraitTestImplementation {
    $registry = new BackendRegistry(['drupal' => $drupal]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new FileTraitTestImplementation();
    $context->setBackendRegistry($registry);

    return $context;
  }

}

/**
 * Test implementation of FileTrait.
 */
class FileTraitTestImplementation extends WebRawContext {

  use FileTrait;

}
