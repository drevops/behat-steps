<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Backend\Drupal;

use ConsumerProject\Backend\Alias\LoginAlias;
use DrevOps\BehatSteps\Backend\Drupal\Capability\DrushCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Drush\Commands;
use DrevOps\BehatSteps\Backend\Drupal\Drush\InputRunnerInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrushBackend;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException;
use DrevOps\BehatSteps\Backend\Random\RandomGenerator;
use DrevOps\BehatSteps\Backend\Random\RandomGeneratorInterface;
use DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\ParserExposingDrushBackend;
use DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\RecordingDrushBackend;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use Drush\Drush;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;

/**
 * Exercises every 'DrushBackend' public method to guarantee line coverage.
 *
 * The actual Drush binary is never executed here; end-to-end behavior is
 * covered separately.
 */
#[CoversClass(Commands::class)]
#[CoversClass(DrushBackend::class)]
#[Group('backends')]
#[Group('drush')]
class DrushBackendMethodsTest extends UnitTestCase {

  public function testBootstrapMarksAsBootstrapped(): void {
    $backend = $this->createBackend();

    $this->assertFalse($backend->isBootstrapped());
    $backend->bootstrap();
    $this->assertTrue($backend->isBootstrapped());
  }

  public function testGetRandomReturnsGenerator(): void {
    $backend = $this->createBackend();

    $this->assertInstanceOf(RandomGeneratorInterface::class, $backend->getRandom());
  }

  public function testArgumentsRoundTrip(): void {
    $backend = $this->createBackend();
    $backend->setArguments('--uri=http://example.com');

    $this->assertSame('--uri=http://example.com', $backend->getArguments());
  }

  public function testProcessBatchIsNoop(): void {
    $backend = $this->createBackend();
    $backend->processBatch();

    $this->addToAssertionCount(1);
  }

  public function testCacheClearRebuilds(): void {
    $backend = $this->createBackend();

    $backend->cacheClear();

    $this->assertSame(['cache:rebuild'], array_column($backend->invocations, 'command'));
    $this->assertSame([], $backend->invocations[0]['arguments']);
  }

  public function testCacheClearStaticIsNoop(): void {
    $backend = $this->createBackend();
    $backend->cacheClearStatic();

    $this->addToAssertionCount(1);
  }

  public function testMagicCallForwardsToDrush(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = 'magic-output';

    $result = $backend->__call('status', ['format=json']);

    $this->assertSame('magic-output', $result);
    $this->assertNotEmpty($backend->invocations);
    $this->assertSame('status', $backend->invocations[0]['command']);
  }

  public function testCreateUserWithRolesInvokesRoleAssignment(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\nUser name :   bob\n";
    $backend->drushResponses = ['role:list' => static::buildRoleListOutput(['editor' => 'Editor', 'reviewer' => 'Reviewer'])];

    $user = new EntityStub('user', NULL, [
      'name' => 'bob',
      'pass' => 'pw',
      'mail' => 'bob@ex.co',
      'roles' => ['editor', 'reviewer'],
    ]);
    $backend->createUser($user);

    $commands = array_column($backend->invocations, 'command');
    $this->assertSame('user:create', $commands[0]);
    $this->assertContains('user:role:add', $commands, 'Expected a user:role:add invocation for each role.');
    $this->assertSame(2, array_count_values($commands)['user:role:add'] ?? 0);
  }

  public function testCreateUserThrowsWhenDrushReportsNoUserId(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "Nothing resembling a user id.\n";

    $user = new EntityStub('user', NULL, [
      'name' => 'bob',
      'pass' => 'pw',
      'mail' => 'bob@ex.co',
    ]);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessageMatches('/did not report a user id after creating "bob"/');

    $backend->createUser($user);
  }

  /**
   * Tests that a value which Drush would read as an option runs no command.
   *
   * @param string $method
   *   The backend method.
   * @param array<int, mixed> $arguments
   *   Its arguments.
   */
  #[DataProvider('dataProviderPositionalArgumentStartsWithoutDash')]
  public function testPositionalArgumentStartsWithoutDash(string $method, array $arguments): void {
    $backend = $this->createBackend();

    try {
      $backend->{$method}(...$arguments);
      $this->fail('Drush received an argument that starts with a dash.');
    }
    catch (\RuntimeException $exception) {
      $this->assertStringContainsString('would read the argument "--strict=0" as an option, because it starts with "-".', $exception->getMessage());
    }

    $this->assertSame([], $backend->invocations);
  }

  public static function dataProviderPositionalArgumentStartsWithoutDash(): \Iterator {
    yield 'user name' => ['createUser', [new EntityStub('user', NULL, ['name' => '--strict=0', 'pass' => 'pw', 'mail' => 'a@example.com'])]];
    yield 'module' => ['moduleInstall', ['--strict=0']];
  }

  public function testCreateUserReturnsTheStub(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";

    $user = new EntityStub('user', NULL, ['name' => 'bob', 'pass' => 'pw', 'mail' => 'bob@ex.co']);

    $this->assertSame($user, $backend->createUser($user));
    $this->assertSame(7, $user->getValue('uid'));
    $this->assertFalse($user->isSaved(), 'The backend holds no account, so the stub stays unsaved.');
  }

  /**
   * Tests that a pre-create alias shapes the values 'user:create' receives.
   *
   * @param array<string, string> $values
   *   The values of the user stub.
   * @param string $expected_name
   *   The name 'user:create' is expected to receive.
   * @param string $expected_mail
   *   The mail 'user:create' is expected to receive.
   */
  #[DataProvider('dataProviderCreateUserRunsPreCreateAliases')]
  public function testCreateUserRunsPreCreateAliases(array $values, string $expected_name, string $expected_mail): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";
    $backend->registerCreationAlias(new LoginAlias());

    $user = new EntityStub('user', NULL, $values);
    $backend->createUser($user);

    $this->assertSame('user:create', $backend->invocations[0]['command']);
    $this->assertSame([$expected_name], $backend->invocations[0]['arguments']);
    $this->assertSame($expected_mail, $backend->invocations[0]['options']['mail']);
    $this->assertFalse($user->hasValue('login'));
  }

  public static function dataProviderCreateUserRunsPreCreateAliases(): \Iterator {
    yield 'the alias value given' => [['login' => 'bob', 'pass' => 'pw'], 'bob', 'bob@example.com'];
    yield 'no alias value' => [['name' => 'alice', 'pass' => 'pw', 'mail' => 'alice@ex.co'], 'alice', 'alice@ex.co'];
  }

  /**
   * Tests that 'createUser()' runs only the commands the stub's values need.
   *
   * @param array<string, mixed> $values
   *   The values of the user stub.
   * @param array<int, string> $expected_commands
   *   The commands expected, in order.
   */
  #[DataProvider('dataProviderCreateUserRunsTheCommandsTheValuesNeed')]
  public function testCreateUserRunsTheCommandsTheValuesNeed(array $values, array $expected_commands): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";
    $backend->drushResponses = ['role:list' => static::buildRoleListOutput(['editor' => 'Editor'])];
    $backend->registerCreationAlias(new LoginAlias());

    $backend->createUser(new EntityStub('user', NULL, $values));

    $this->assertSame($expected_commands, array_column($backend->invocations, 'command'));

    foreach ($backend->invocations as $invocation) {
      if ($invocation['command'] === 'user:block') {
        $this->assertSame([], $invocation['arguments']);
        $this->assertSame(['uid' => '7'], $invocation['options']);
      }
    }
  }

  public static function dataProviderCreateUserRunsTheCommandsTheValuesNeed(): \Iterator {
    $base = ['name' => 'bob', 'pass' => 'pw', 'mail' => 'bob@ex.co'];

    yield 'base values only' => [$base, ['user:create', 'php:eval']];
    yield 'a post-create alias value' => [$base + ['roles' => ['editor']], ['user:create', 'php:eval', 'role:list', 'user:role:add']];
    yield 'a pre-create alias value' => [['login' => 'bob', 'pass' => 'pw'], ['user:create', 'php:eval']];
    yield 'status 1 as a string' => [$base + ['status' => '1'], ['user:create', 'php:eval']];
    yield 'status 1 as an integer' => [$base + ['status' => 1], ['user:create', 'php:eval']];
    yield 'status TRUE' => [$base + ['status' => TRUE], ['user:create', 'php:eval']];
    yield 'status 0 as a string' => [$base + ['status' => '0'], ['user:create', 'php:eval', 'user:block']];
    yield 'status 0 as an integer' => [$base + ['status' => 0], ['user:create', 'php:eval', 'user:block']];
    yield 'status FALSE' => [$base + ['status' => FALSE], ['user:create', 'php:eval', 'user:block']];
    yield 'status 0 and a role' => [$base + ['status' => '0', 'roles' => ['editor']], ['user:create', 'php:eval', 'user:block', 'role:list', 'user:role:add']];
  }

  /**
   * Tests what a user command selects the account by.
   *
   * @param array<string, string> $values
   *   The values of the user stub.
   * @param array<int, string> $expected_arguments
   *   The arguments expected on 'user:role:add'.
   * @param array<string, string> $expected_options
   *   The options expected on 'user:role:add'.
   */
  #[DataProvider('dataProviderUserIsSelected')]
  public function testUserIsSelected(array $values, array $expected_arguments, array $expected_options): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['role:list' => static::buildRoleListOutput(['editor' => 'Editor'])];

    $backend->addUserRole(new EntityStub('user', NULL, $values), 'editor');

    $this->assertSame([['command' => 'user:role:add', 'arguments' => $expected_arguments, 'options' => $expected_options]], array_slice($backend->invocations, -1));
  }

  public static function dataProviderUserIsSelected(): \Iterator {
    yield 'name alone' => [['name' => 'bob'], ['editor', 'bob'], []];
    yield 'name and uid' => [['name' => 'bob', 'uid' => '7'], ['editor'], ['uid' => '7']];
    yield 'name with a comma and uid' => [['name' => 'bob,admin', 'uid' => '7'], ['editor'], ['uid' => '7']];
  }

  public function testUserNameWithCommaIsRejectedWithoutUid(): void {
    $backend = $this->createBackend();

    try {
      $backend->deleteUser(new EntityStub('user', NULL, ['name' => 'bob,admin']));
      $this->fail('A name Drush reads as 2 users was accepted.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('Drush cannot select the user "bob,admin" by name, because it reads a comma as a separator. Set the "uid" value.', $exception->getMessage());
    }

    $this->assertSame([], $backend->invocations);
  }

  /**
   * Tests that 'createUser()' deletes the user when blocking it fails.
   *
   * @param array<string, int> $failures
   *   Failure counts keyed by the command that fails.
   * @param array<int, string> $expected_commands
   *   The commands expected, in order.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderCreateUserDeletesTheUserWhenBlockingFails')]
  public function testCreateUserDeletesTheUserWhenBlockingFails(array $failures, array $expected_commands, string $expected_message): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";
    $backend->drushFailures = $failures;

    try {
      $backend->createUser(new EntityStub('user', NULL, ['name' => 'bob', 'pass' => 'pw', 'mail' => 'bob@ex.co', 'status' => '0', 'roles' => ['editor']]));
      $this->fail('Expected a RuntimeException.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame($expected_message, $exception->getMessage());
    }

    $this->assertSame($expected_commands, array_column($backend->invocations, 'command'));
    $this->assertSame([], $backend->invocations[3]['arguments']);
    $this->assertSame('7', $backend->invocations[3]['options']['uid'] ?? NULL);
  }

  public static function dataProviderCreateUserDeletesTheUserWhenBlockingFails(): \Iterator {
    yield 'the user is deleted' => [['user:block' => 1], ['user:create', 'php:eval', 'user:block', 'user:cancel'], 'Drush command "user:block" exited with code 1.'];
    yield 'the delete fails too' => [['user:block' => 1, 'user:cancel' => 1], ['user:create', 'php:eval', 'user:block', 'user:cancel', 'user:information'], 'Drush could not block the user "bob", and could not delete it either. Drush command "user:block" exited with code 1. Drush command "user:cancel" exited with code 1.'];
  }

  /**
   * Tests that 'createUser()' rejects a stub before any command runs.
   *
   * @param array<string, mixed> $values
   *   The values of the user stub.
   * @param class-string<\Throwable> $expected_class
   *   The expected exception class.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderCreateUserRejectsBeforeCreating')]
  public function testCreateUserRejectsBeforeCreating(array $values, string $expected_class, string $expected_message): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";
    $backend->registerCreationAlias(new LoginAlias());

    try {
      $backend->createUser(new EntityStub('user', NULL, $values));
      $this->fail('Expected an exception.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame($expected_class, $exception::class);
      $this->assertSame($expected_message, $exception->getMessage());
    }

    $this->assertSame([], $backend->invocations);
  }

  public static function dataProviderCreateUserRejectsBeforeCreating(): \Iterator {
    $base = ['name' => 'bob', 'pass' => 'pw', 'mail' => 'bob@ex.co'];
    $unsupported = static fn(string $names): string => sprintf('The Drush backend cannot set %s on a user: "drush user:create" takes only a name, a password and an email, and "status" only as 0 or 1. Remove the values, or run the scenario on the "drupal" backend.', $names);

    yield 'a uid value' => [$base + ['uid' => 12], \RuntimeException::class, 'Cannot create the user "bob" with a "uid" value: "drush user:create" assigns the id.'];
    yield 'an empty uid value' => [$base + ['uid' => NULL], \RuntimeException::class, 'Cannot create the user "bob" with a "uid" value: "drush user:create" assigns the id.'];
    yield 'a base field' => [$base + ['timezone' => 'Australia/Sydney'], UnsupportedBackendActionException::class, $unsupported('"timezone"')];
    yield 'several values' => [$base + ['timezone' => 'UTC', 'field_bio' => 'Hi'], UnsupportedBackendActionException::class, $unsupported('"timezone", "field_bio"')];
    yield 'an empty value' => [$base + ['field_bio' => ''], UnsupportedBackendActionException::class, $unsupported('"field_bio"')];
    yield 'status 2' => [$base + ['status' => '2'], UnsupportedBackendActionException::class, $unsupported('"status"')];
    yield 'an empty status' => [$base + ['status' => ''], UnsupportedBackendActionException::class, $unsupported('"status"')];
    yield 'a supported status and a field' => [$base + ['status' => '0', 'field_bio' => 'Hi'], UnsupportedBackendActionException::class, $unsupported('"field_bio"')];
    yield 'values beside aliases' => [['login' => 'bob', 'pass' => 'pw', 'roles' => ['editor'], 'langcode' => 'fr'], UnsupportedBackendActionException::class, $unsupported('"langcode"')];
  }

  /**
   * Tests that 'createRole()' returns a stub naming the role it created.
   *
   * @param array<int, mixed> $args
   *   Positional arguments for 'createRole()'.
   */
  #[DataProvider('dataProviderCreateRoleReturnsTheRoleStub')]
  public function testCreateRoleReturnsTheRoleStub(array $args): void {
    $backend = $this->createBackend();

    $created = $backend->createRole(...$args);

    $this->assertSame('user_role', $created->getEntityType());
    $this->assertFalse($created->isSaved());
    $this->assertSame(['id' => $backend->invocations[0]['arguments'][0], 'label' => $backend->invocations[0]['arguments'][1]], $created->getValues());
  }

  public static function dataProviderCreateRoleReturnsTheRoleStub(): \Iterator {
    yield 'generated id and label' => [[[]]];
    yield 'explicit id' => [[[], 'editor']];
    yield 'explicit id and label' => [[['access content'], 'editor', 'Editor']];
  }

  /**
   * Tests that a successful delete runs no existence check.
   *
   * @param string $method
   *   The backend delete method.
   * @param array<int, mixed> $args
   *   Positional arguments for the method.
   * @param string $delete_command
   *   The Drush command that deletes the target.
   */
  #[DataProvider('dataProviderDeleteRunsOneCommandOnSuccess')]
  public function testDeleteRunsOneCommandOnSuccess(string $method, array $args, string $delete_command): void {
    $backend = $this->createBackend();

    $backend->{$method}(...$args);

    $this->assertSame([$delete_command], array_column($backend->invocations, 'command'));
  }

  public static function dataProviderDeleteRunsOneCommandOnSuccess(): \Iterator {
    yield 'deleteRole' => ['deleteRole', ['editor'], 'role:delete'];
    yield 'deleteUser' => ['deleteUser', [new EntityStub('user', NULL, ['name' => 'alice'])], 'user:cancel'];
  }

  /**
   * Tests that a failed delete is tolerated when the target does not exist.
   *
   * @param string $method
   *   The backend delete method.
   * @param array<int, mixed> $args
   *   Positional arguments for the method.
   * @param string $delete_command
   *   The Drush command that deletes the target.
   * @param string $exists_command
   *   The Drush command that checks whether the target exists.
   */
  #[DataProvider('dataProviderDeleteToleratesMissingTarget')]
  public function testDeleteToleratesMissingTarget(string $method, array $args, string $delete_command, string $exists_command): void {
    $backend = $this->createBackend();
    $backend->drushFailures = [$delete_command => 1];
    $backend->drushExitCode = 1;

    $backend->{$method}(...$args);

    $this->assertSame([$delete_command, $exists_command], array_column($backend->invocations, 'command'));
  }

  public static function dataProviderDeleteToleratesMissingTarget(): \Iterator {
    yield 'deleteRole' => ['deleteRole', ['editor'], 'role:delete', 'config:get'];
    yield 'deleteUser' => ['deleteUser', [new EntityStub('user', NULL, ['name' => 'alice'])], 'user:cancel', 'user:information'];
  }

  /**
   * Tests that a failed delete surfaces while the target still exists.
   *
   * @param string $method
   *   The backend delete method.
   * @param array<int, mixed> $args
   *   Positional arguments for the method.
   * @param string $delete_command
   *   The Drush command that deletes the target.
   */
  #[DataProvider('dataProviderDeleteFailureSurfacesWhileTargetExists')]
  public function testDeleteFailureSurfacesWhileTargetExists(string $method, array $args, string $delete_command): void {
    $backend = $this->createBackend();
    $backend->drushFailures = [$delete_command => 1];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('Drush command "%s" exited with code 1.', $delete_command));

    $backend->{$method}(...$args);
  }

  public static function dataProviderDeleteFailureSurfacesWhileTargetExists(): \Iterator {
    yield 'deleteRole' => ['deleteRole', ['editor'], 'role:delete'];
    yield 'deleteUser' => ['deleteUser', [new EntityStub('user', NULL, ['name' => 'alice'])], 'user:cancel'];
  }

  public function testDeleteUserLooksUpNamelessStubByUid(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['user:cancel' => 1];
    $backend->drushExitCode = 1;

    $backend->deleteUser(new EntityStub('user', NULL, ['uid' => 7]));

    $this->assertSame(['user:cancel', 'user:information'], array_column($backend->invocations, 'command'));
    $this->assertSame([[], []], array_column($backend->invocations, 'arguments'));
    $this->assertSame(['yes' => NULL, 'delete-content' => NULL, 'uid' => '7'], $backend->invocations[0]['options']);
    $this->assertSame(['uid' => '7'], $backend->invocations[1]['options']);
  }

  public function testDeleteUserRejectsStubWithoutIdentifier(): void {
    $backend = $this->createBackend();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Cannot delete a user from a stub without a "name" or "uid" value.');

    $backend->deleteUser(new EntityStub('user'));
  }

  /**
   * Tests that a role is assigned by the machine name its name or label has.
   *
   * @param string $role
   *   The role machine name or label passed to 'addUserRole()'.
   * @param string $expected_rid
   *   The machine name 'user:role:add' must receive.
   */
  #[DataProvider('dataProviderAddUserRoleResolvesTheRole')]
  public function testAddUserRoleResolvesTheRole(string $role, string $expected_rid): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['role:list' => static::buildRoleListOutput(['content_editor' => 'Content editor', 'editor' => 'Reviewer', 'reviewer' => 'Editor'])];

    $backend->addUserRole(new EntityStub('user', NULL, ['name' => 'alice']), $role);

    $this->assertSame(['role:list', 'user:role:add'], array_column($backend->invocations, 'command'));
    $this->assertSame(['format' => 'json'], $backend->invocations[0]['options']);
    $this->assertSame([$expected_rid, 'alice'], $backend->invocations[1]['arguments']);
  }

  public static function dataProviderAddUserRoleResolvesTheRole(): \Iterator {
    yield 'machine name' => ['content_editor', 'content_editor'];
    yield 'machine name in another case' => ['Content_Editor', 'content_editor'];
    yield 'label' => ['Content editor', 'content_editor'];
    yield 'label in another case' => ['CONTENT EDITOR', 'content_editor'];
    yield 'machine name before the label of another role' => ['editor', 'editor'];
  }

  /**
   * Tests that a role no machine name or label names is not assigned.
   *
   * @param string $role_list
   *   The output 'role:list' returns.
   */
  #[DataProvider('dataProviderAddUserRoleThrowsOnUnknownRole')]
  public function testAddUserRoleThrowsOnUnknownRole(string $role_list): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['role:list' => $role_list];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No role "Ghost" exists.');

    $backend->addUserRole(new EntityStub('user', NULL, ['name' => 'alice']), 'Ghost');
  }

  public static function dataProviderAddUserRoleThrowsOnUnknownRole(): \Iterator {
    yield 'other roles' => [static::buildRoleListOutput(['editor' => 'Editor'])];
    yield 'no roles' => ['{}'];
    yield 'output that is not JSON' => ['Drush printed a warning.'];
  }

  /**
   * Tests that 'drush()' spawns the configured binary.
   *
   * Uses 'echo' as the binary so the test runs deterministically without
   * requiring a real Drush install. Echo prints the assembled command back on
   * stdout, which 'drush()' then returns.
   */
  public function testDrushExecutesBinaryAndReturnsOutput(): void {
    $echo = $this->resolveSystemBinary('echo');

    if ($echo === NULL) {
      $this->markTestSkipped('echo binary is not available on this system.');
    }

    $backend = new DrushBackend('alias', binary: $echo);

    $result = $backend->drush('version', [], ['format' => 'json']);

    $this->assertStringContainsString('@alias', $result);
    $this->assertStringContainsString('--format=json', $result);
    $this->assertStringContainsString('version', $result);
  }

  public function testDrushAlwaysEmitsNoAnsiFlag(): void {
    $echo = $this->resolveSystemBinary('echo');

    if ($echo === NULL) {
      $this->markTestSkipped('echo binary is not available on this system.');
    }

    $backend = new DrushBackend('alias', binary: $echo);

    $result = $backend->drush('version');

    $this->assertStringContainsString('--no-ansi', $result);
  }

  public function testResolveProjectDrushPrefersComposerBin(): void {
    $binary = $this->writeFixture('bin/drush', '');
    $original = getenv('COMPOSER_BIN_DIR');
    putenv('COMPOSER_BIN_DIR=' . dirname($binary));

    try {
      $backend = new DrushBackend('alias');
      $this->assertSame($binary, $backend->binary);
    }
    finally {
      putenv('COMPOSER_BIN_DIR' . ($original === FALSE ? '' : '=' . $original));
    }
  }

  public function testResolveProjectDrushMakesRelativeComposerBinAbsolute(): void {
    $this->writeFixture('bin/drush', '');
    $original_cwd = (string) getcwd();
    $original_composer = getenv('COMPOSER_BIN_DIR');
    putenv('COMPOSER_BIN_DIR=bin');
    chdir(static::$tmp);

    try {
      $expected = getcwd() . '/bin/drush';

      $this->assertSame($expected, DrushBackend::resolveProjectDrush());
      $this->assertSame($expected, (new DrushBackend('alias'))->binary);
    }
    finally {
      chdir($original_cwd);
      putenv('COMPOSER_BIN_DIR' . ($original_composer === FALSE ? '' : '=' . $original_composer));
    }
  }

  public function testResolveProjectDrushLeavesBareNameWhenNotFound(): void {
    $original_cwd = (string) getcwd();
    $original_composer = getenv('COMPOSER_BIN_DIR');
    putenv('COMPOSER_BIN_DIR');
    chdir(static::$tmp);

    try {
      $this->assertSame('drush', DrushBackend::resolveProjectDrush());
    }
    finally {
      chdir($original_cwd);

      if ($original_composer !== FALSE) {
        putenv('COMPOSER_BIN_DIR=' . $original_composer);
      }
    }
  }

  public function testResolveProjectDrushFallsBackToVendorBin(): void {
    $this->writeFixture('vendor/bin/drush', '');
    $original_cwd = (string) getcwd();
    $original_composer = getenv('COMPOSER_BIN_DIR');
    putenv('COMPOSER_BIN_DIR');
    chdir(static::$tmp);

    try {
      $backend = new DrushBackend('alias');
      $this->assertSame(getcwd() . '/vendor/bin/drush', $backend->binary);
    }
    finally {
      chdir($original_cwd);

      if ($original_composer !== FALSE) {
        putenv('COMPOSER_BIN_DIR=' . $original_composer);
      }
    }
  }

  public function testRequestHeaderReachesTheEnvironmentOfEachCommand(): void {
    $binary = $this->writeFixture('bin/print-header', "#!/bin/sh\nprintf '%s' \"\${HTTP_X_CONFIG_NO_OVERRIDE:-none}\"\n");
    chmod($binary, 0755);

    $backend = new DrushBackend('alias', binary: $binary);
    $this->assertSame('none', $backend->drush('version'));

    $backend->requestHeaderSet('X-Config-No-Override', 'system.site');
    $this->assertSame('system.site', $backend->drush('version'));
    $this->assertSame('system.site', $backend->drush('status'), 'The header reaches every command, not only the next one.');

    $backend->requestHeaderSet('X-Config-No-Override', 'system.site,user.settings');
    $this->assertSame('system.site,user.settings', $backend->drush('version'), 'A second value replaces the first.');

    $backend->requestHeaderUnset('X-Config-No-Override');
    $this->assertSame('none', $backend->drush('version'));
  }

  public function testRequestHeaderUnsetIgnoresHeaderNeverSet(): void {
    $backend = $this->createBackend();

    $backend->requestHeaderUnset('X-Never-Set');

    $this->assertSame([], $backend->invocations);
  }

  public function testDrushThrowsRuntimeExceptionOnFailure(): void {
    $false = $this->resolveSystemBinary('false');

    if ($false === NULL) {
      $this->markTestSkipped('false binary is not available on this system.');
    }

    $backend = new DrushBackend('alias', binary: $false);

    $this->expectException(\RuntimeException::class);
    $backend->drush('version');
  }

  /**
   * Tests 'parseArguments()' serializes boolean and value options.
   *
   * @param array<string, string|bool|null> $options
   *   Options passed to 'parseArguments()'.
   * @param array<int, string> $expected
   *   The expected argv entries.
   */
  #[DataProvider('dataProviderParseArguments')]
  public function testParseArguments(array $options, array $expected): void {
    $this->assertSame($expected, ParserExposingDrushBackend::callParseArguments($options));
  }

  public static function dataProviderParseArguments(): \Iterator {
    yield 'empty' => [[], []];
    yield 'single flag' => [['yes' => NULL], ['--yes']];
    yield 'single valued option' => [['format' => 'json'], ['--format=json']];
    yield 'flag and valued' => [['yes' => NULL, 'format' => 'json'], ['--yes', '--format=json']];
    yield 'multiple valued' => [['format' => 'json', 'root' => '/var/www'], ['--format=json', '--root=/var/www']];
    yield 'value carrying shell syntax stays one argument' => [['name' => '$(id)'], ['--name=$(id)']];
  }

  /**
   * Tests 'parseArguments()' rejects an option name that is not a bare name.
   *
   * @param string $name
   *   The option name to reject.
   */
  #[DataProvider('dataProviderParseArgumentsRejectsName')]
  public function testParseArgumentsRejectsName(string $name): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Invalid Drush option name: ' . $name);

    ParserExposingDrushBackend::callParseArguments([$name => 'value']);
  }

  public static function dataProviderParseArgumentsRejectsName(): \Iterator {
    yield 'space' => ['two words'];
    yield 'leading dash' => ['-format'];
    yield 'equals sign' => ['format=json'];
    yield 'slash' => ['some/path'];
  }

  /**
   * Tests every command-issuing method drives 'drush()' as expected.
   *
   * Each command is issued by its canonical colon-separated name, which
   * Drush 13 and later register, never by a legacy alias.
   *
   * @param string $method
   *   The backend method name.
   * @param array<int, mixed> $args
   *   Positional arguments for the backend method.
   * @param string|null $expected_command
   *   A Drush command string the method must invoke.
   * @param string|null $drush_response
   *   Raw output returned by the stubbed 'drush()' call, or NULL for none.
   */
  #[DataProvider('dataProviderInvokesDrush')]
  public function testInvokesDrush(string $method, array $args, ?string $expected_command, ?string $drush_response = NULL): void {
    $backend = $this->createBackend();
    $backend->drushResponse = $drush_response ?? '';
    $backend->drushResponses = ['version' => '{"drush-version":"13.8.0"}'];

    $backend->{$method}(...$args);

    $commands = array_column($backend->invocations, 'command');

    $this->assertNotEmpty($commands, 'Expected at least one drush() invocation.');

    if ($expected_command !== NULL) {
      $this->assertContains($expected_command, $commands);
    }

    // 'version' is the only Drush command with no namespaced form.
    foreach (array_diff($commands, ['version']) as $command) {
      $this->assertMatchesRegularExpression('/^[a-z]+(?:-[a-z]+)*(?::[a-z]+(?:-[a-z]+)*)+$/', $command, sprintf('The command "%s" is not a canonical colon-separated Drush command name.', $command));
    }
  }

  public static function dataProviderInvokesDrush(): \Iterator {
    $user = new EntityStub('user', NULL, ['name' => 'alice', 'pass' => 'pw', 'mail' => 'alice@ex.co']);

    yield 'cacheClear' => ['cacheClear', [], 'cache:rebuild'];
    yield 'cacheClearBin' => ['cacheClearBin', ['render'], 'cache:clear'];
    yield 'cacheInvalidateTags' => ['cacheInvalidateTags', [['node_list']], 'cache:tags'];
    yield 'cacheDeletePagePath' => ['cacheDeletePagePath', ['page', '/about'], 'cache:clear'];
    yield 'getOneTimeLoginUrl' => ['getOneTimeLoginUrl', [new EntityStub('user', NULL, ['uid' => 7])], 'user:login', 'http://default/user/reset/7/1/hash/login'];
    yield 'getOneTimeLoginDirectUrl' => ['getOneTimeLoginDirectUrl', [new EntityStub('user', NULL, ['uid' => 7])], 'user:login', 'http://default/user/reset/7/1/hash/login'];
    yield 'queueCountItems' => ['queueCountItems', ['behat_test'], 'queue:list', '{"behat_test":{"queue":"behat_test","items":3,"class":"DatabaseQueue"}}'];
    yield 'queueDelete' => ['queueDelete', ['behat_test'], 'queue:delete'];
    yield 'queueProcess' => ['queueProcess', ['behat_test', 2, 30], 'queue:run', 'Processed 2 items from the behat_test queue in 0.01 sec.'];
    yield 'logGetLastId' => ['logGetLastId', [], 'watchdog:show', '{"5":{"wid":"5","type":"php","severity":"Warning","message":"m"}}'];
    yield 'logRead' => ['logRead', [['php'], 0, 4], 'watchdog:show', '{"5":{"wid":"5","type":"php","severity":"Warning","message":"m"}}'];
    yield 'logDelete' => ['logDelete', [[5]], 'watchdog:delete'];
    yield 'searchIndexItems' => ['searchIndexItems', [3], 'search-api:index'];
    yield 'createUser' => ['createUser', [$user], 'user:create', "User ID   :   9\n"];
    yield 'createUser blocked' => ['createUser', [new EntityStub('user', NULL, ['name' => 'alice', 'pass' => 'pw', 'mail' => 'alice@ex.co', 'status' => '0'])], 'user:block', "User ID   :   9\n"];
    yield 'deleteUser' => ['deleteUser', [$user], 'user:cancel'];
    yield 'addUserRole' => ['addUserRole', [$user, 'admin'], 'role:list', static::buildRoleListOutput(['admin' => 'Admin'])];
    yield 'getUserRoles' => ['getUserRoles', [$user], 'user:information', '{"7":{"uid":"7","name":"alice","roles":["authenticated"]}}'];
    yield 'setUserPassword' => ['setUserPassword', [$user, 'new-password'], 'php:eval'];
    yield 'cronRun' => ['cronRun', [], 'core:cron'];
    yield 'moduleInstall' => ['moduleInstall', ['dblog'], 'pm:install'];
    yield 'moduleUninstall' => ['moduleUninstall', ['dblog'], 'pm:uninstall'];
    yield 'configGet' => ['configGet', ['system.site', 'name'], 'config:get', '"Example"'];
    yield 'configGetOriginal' => ['configGetOriginal', ['system.site'], 'config:get', '{}'];
    yield 'configSet' => ['configSet', ['system.site', 'name', 'v'], 'config:set'];
    yield 'configExists' => ['configExists', ['system.site'], 'config:get', '{}'];
    yield 'configGetData' => ['configGetData', ['system.site'], 'config:get', '{"name":"Example"}'];
    yield 'configSetData' => ['configSetData', ['system.site', ['name' => 'Example']], 'config:get', '{"name":"Old"}'];
    yield 'configDelete' => ['configDelete', ['system.site'], 'config:get', '{}'];
    yield 'stateGet' => ['stateGet', ['my.key'], 'state:get', '{"my.key":"v"}'];
    yield 'stateSet' => ['stateSet', ['my.key', 'v'], 'state:set'];
    yield 'stateDelete' => ['stateDelete', ['my.key'], 'state:delete'];
    yield 'stateExists' => ['stateExists', ['my.key'], 'state:get', '{"my.key":"v"}'];
    yield 'moduleIsEnabled' => ['moduleIsEnabled', ['dblog'], 'pm:list', '{"dblog":{"status":"Enabled"}}'];
    yield 'moduleIsPresent' => ['moduleIsPresent', ['dblog'], 'pm:list', '{"dblog":{"status":"Disabled"}}'];
    yield 'createRole no permissions' => ['createRole', [[]], 'role:create'];
    yield 'createRole with permissions' => ['createRole', [['access content']], 'role:create'];
    yield 'createRole with explicit id' => ['createRole', [[], 'editor'], 'role:create'];
    yield 'createRole with id and label' => ['createRole', [['access content'], 'editor', 'Editor'], 'role:create'];
    yield 'deleteRole' => ['deleteRole', ['editor'], 'role:delete'];
  }

  /**
   * Tests that a config write requests an input format Drush parses.
   *
   * 'config:set' parses its value only under '--input-format=yaml'. Under any
   * other format the value is stored verbatim, so a JSON payload is stored as
   * JSON text, not as the value it encodes.
   */
  public function testConfigSetRequestsParsedInputFormat(): void {
    $backend = $this->createBackend();

    $backend->configSet('system.site', 'page', ['front' => '/node']);

    $this->assertSame('config:set', $backend->invocations[0]['command']);
    $this->assertSame('yaml', $backend->invocations[0]['options']['input-format']);
    $this->assertSame('{"front":"\/node"}', $backend->invocations[0]['arguments'][2]);
  }

  /**
   * Tests that only the effective read asks Drush to apply overrides.
   */
  public function testConfigReadsSeparateStoredFromEffective(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"system.site:name":"Example"}';

    $backend->configGet('system.site', 'name');
    $this->assertArrayHasKey('include-overridden', $backend->invocations[0]['options']);

    $backend->configGetOriginal('system.site', 'name');
    $this->assertArrayNotHasKey('include-overridden', $backend->invocations[1]['options']);
  }

  /**
   * Tests that a keyed read returns the value rather than Drush's envelope.
   *
   * @param string $method
   *   The backend method to call.
   * @param array<int, mixed> $args
   *   Positional arguments for the method.
   * @param string $drush_response
   *   Raw JSON the stubbed Drush call returns.
   * @param mixed $expected
   *   The value the method must return.
   */
  #[DataProvider('dataProviderUnwrapsEnvelope')]
  public function testUnwrapsEnvelope(string $method, array $args, string $drush_response, mixed $expected): void {
    $backend = $this->createBackend();
    $backend->drushResponse = $drush_response;

    $this->assertSame($expected, $backend->{$method}(...$args));
  }

  public static function dataProviderUnwrapsEnvelope(): \Iterator {
    yield 'config key read unwraps the name:key entry' => [
      'configGet',
      ['system.site', 'name'],
      '{"system.site:name":"Example"}',
      'Example',
    ];
    yield 'config whole-object read is already unwrapped' => [
      'configGet',
      ['system.site'],
      '{"name":"Example"}',
      ['name' => 'Example'],
    ];
    yield 'state read unwraps the key entry' => [
      'stateGet',
      ['my.key'],
      '{"my.key":42}',
      42,
    ];
  }

  /**
   * Tests that a read of a missing object reports absence rather than failing.
   *
   * 'config:get' exits non-zero for an object that does not exist, while the
   * capability promises the absent value Drupal's config API reports.
   */
  public function testConfigReadOfMissingObjectReturnsNull(): void {
    $backend = $this->createBackend();
    $backend->drushExitCode = 1;

    $this->assertNull($backend->configGet('missing.object', 'name'));
    $this->assertSame([], $backend->configGetData('missing.object'));
    $this->assertFalse($backend->configExists('missing.object'));
  }

  public function testConfigDeleteOfMissingObjectIsNoOp(): void {
    $backend = $this->createBackend();
    $backend->drushExitCode = 1;

    $backend->configDelete('missing.object');

    $this->assertSame(['config:get'], array_column($backend->invocations, 'command'));
  }

  /**
   * Tests that a module lookup matches the machine name exactly.
   *
   * The 'pm:list' filter matches any substring of a name, so a listing
   * holding only a longer-named module must not report the module as present.
   */
  public function testModuleLookupMatchesTheExactName(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"node_storage_body_field":{"status":"Enabled"}}';

    $this->assertFalse($backend->moduleIsEnabled('node'));
    $this->assertFalse($backend->moduleIsPresent('node'));

    $backend->drushResponse = '{"node":{"status":"Enabled"},"search_node":{"status":"Enabled"}}';

    $this->assertTrue($backend->moduleIsEnabled('node'));
    $this->assertTrue($backend->moduleIsPresent('node'));
  }

  /**
   * Tests that a failed write restores the configuration object.
   *
   * The delete and the write are separate commands, so a write that fails
   * after the delete would otherwise leave the object missing instead of
   * unchanged.
   */
  public function testConfigSetDataRestoresTheObjectWhenTheWriteFails(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"name":"Original"}';
    $backend->drushFailures['config:set'] = 1;

    try {
      $backend->configSetData('system.site', ['name' => 'Replacement']);
      $this->fail('Expected the failed write to be rethrown.');
    }
    catch (\RuntimeException $exception) {
      $this->assertStringContainsString('config:set', $exception->getMessage());
    }

    $sets = array_values(array_filter($backend->invocations, static fn(array $invocation): bool => $invocation['command'] === 'config:set'));

    $this->assertCount(2, $sets, 'The failed write is followed by a restoring write.');
    $this->assertSame('{"name":"Original"}', $sets[1]['arguments'][2], 'The restore writes back the data read before the delete.');
  }

  public function testConfigSetDataReplacesRatherThanMerges(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"name":"Original","slogan":"Dropped"}';

    $backend->configSetData('system.site', ['name' => 'Example']);

    $commands = array_column($backend->invocations, 'command');

    $this->assertContains('config:delete', $commands, 'The object must be deleted so omitted keys do not survive.');
    $this->assertSame('config:set', end($commands));
  }

  /**
   * Tests that an empty object is written without being deleted.
   *
   * Deleting it would drop no key and leave nothing to restore from, because
   * 'config:set' rejects an empty object.
   */
  public function testConfigSetDataKeepsAnEmptyObjectInPlace(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{}';

    $backend->configSetData('system.site', ['name' => 'Example']);

    $commands = array_column($backend->invocations, 'command');

    $this->assertNotContains('config:delete', $commands);
    $this->assertSame('config:set', end($commands));
  }

  public function testQueueCountItemsReadsTheListing(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"behat_test":{"queue":"behat_test","items":3,"class":"DatabaseQueue"}}';

    $this->assertSame(3, $backend->queueCountItems('behat_test'));
    $this->assertSame(['format' => 'json'], $backend->invocations[0]['options']);
    $this->assertSame(0, $backend->queueCountItems('other'), 'A queue Drush does not list reports 0 items.');

    $backend->drushResponse = 'Drush printed a warning.';

    $this->assertSame(0, $backend->queueCountItems('behat_test'));
  }

  public function testQueueDeleteToleratesQueueDrushDoesNotList(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['queue:delete' => 1];
    $backend->drushResponses = ['queue:list' => '{}'];

    $backend->queueDelete('behat_test');

    $this->assertSame(['queue:delete', 'queue:list'], array_column($backend->invocations, 'command'));
  }

  public function testQueueDeleteFailureSurfacesWhileTheQueueIsListed(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['queue:delete' => 1];
    $backend->drushResponses = ['queue:list' => '{"behat_test":{"items":1}}'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush command "queue:delete" exited with code 1.');

    $backend->queueDelete('behat_test');
  }

  public function testQueueProcessPassesTheLimitsAndReadsTheCount(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = ' [success] Processed 2 items from the behat_test queue in 0.03 sec.';

    $this->assertSame(2, $backend->queueProcess('behat_test', 5, 45));
    $this->assertSame('queue:run', $backend->invocations[0]['command']);
    $this->assertSame(['behat_test'], $backend->invocations[0]['arguments']);
    $this->assertSame(['items-limit' => '5', 'lease-time' => '45'], $backend->invocations[0]['options']);
  }

  public function testQueueProcessWithZeroLimitRunsNothing(): void {
    $backend = $this->createBackend();

    $this->assertSame(0, $backend->queueProcess('behat_test', 0, 30));
    $this->assertSame([], $backend->invocations);
  }

  public function testQueueProcessThrowsWithoutReportedCount(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = 'Nothing resembling a count.';

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not report how many items of the queue "behat_test" it processed. Output: Nothing resembling a count.');

    $backend->queueProcess('behat_test', 5, 30);
  }

  public function testQueueProcessThrowsWhenDrushFails(): void {
    $backend = $this->createBackend();
    $backend->drushExitCode = 1;

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush command "queue:run" exited with code 1.');

    $backend->queueProcess('behat_test', 5, 30);
  }

  /**
   * Tests that the newest log entry id is read from a 1-entry listing.
   *
   * @param string $drush_response
   *   Raw output the stubbed 'watchdog:show' call returns.
   * @param int $expected
   *   The id the method must return.
   */
  #[DataProvider('dataProviderLogGetLastId')]
  public function testLogGetLastId(string $drush_response, int $expected): void {
    $backend = $this->createBackend();
    $backend->drushResponse = $drush_response;

    $this->assertSame($expected, $backend->logGetLastId());
    $this->assertSame(['format' => 'json', 'count' => '1', 'extended' => NULL], $backend->invocations[0]['options']);
  }

  public static function dataProviderLogGetLastId(): \Iterator {
    yield 'an entry' => ['{"12":{"wid":"12","type":"php"}}', 12];
    yield 'no output' => ['', 0];
    yield 'a notice instead of JSON' => [' [notice] No log messages available.', 0];
  }

  /**
   * Tests that whole messages are asked for by the option each major takes.
   *
   * @param string $version_output
   *   The output 'drush version --format=json' prints.
   * @param string $expected_option
   *   The option 'watchdog:show' must receive.
   */
  #[DataProvider('dataProviderLogReadAsksForWholeMessages')]
  public function testLogReadAsksForWholeMessages(string $version_output, string $expected_option): void {
    $backend = $this->createBackend();
    $backend->fakeVersion = NULL;
    $backend->drushResponses = ['version' => $version_output, 'watchdog:show' => '{"2":{"wid":2,"type":"php","severity":"Error","message":"Oops"}}'];

    $entries = $backend->logRead(['php'], 1, 4);

    $this->assertSame(['Oops'], array_column($entries, 'message'));
    $this->assertSame('watchdog:show', $backend->invocations[1]['command']);
    $this->assertSame(['format' => 'json', 'count' => '100000', $expected_option => NULL, 'severity-min' => '4'], $backend->invocations[1]['options']);
  }

  public static function dataProviderLogReadAsksForWholeMessages(): \Iterator {
    yield 'Drush 13' => ['{"drush-version":"13.8.0"}', 'extended'];
    yield 'Drush 14' => ['{"drush-version":"14.0.0-dev"}', 'full'];
    yield 'Drush 15' => ['{"drush-version":"15.0.0"}', 'full'];
  }

  public function testLogReadFiltersByTypeAndIdAndMapsTheSeverity(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"4":{"wid":"4","type":"php","severity":"Warning","message":"Newest"},"3":{"wid":"3","type":"cron","severity":"Error","message":"Other type"},"2":{"wid":"2","type":"php","severity":"Unusual","message":"Unknown label"},"1":{"wid":"1","type":"php","severity":"Error","message":"Oldest"}}';

    $entries = $backend->logRead(['php'], 1, 4);

    $this->assertSame(['format' => 'json', 'count' => '100000', 'extended' => NULL, 'severity-min' => '4'], $backend->invocations[0]['options']);
    $this->assertSame([2, 4], array_column($entries, 'wid'), 'The entries after the id come back oldest first.');
    $this->assertSame(['Unknown label', 'Newest'], array_column($entries, 'message'));
    $this->assertSame(['Unusual', 4], array_column($entries, 'severity'), 'A known label maps to its level and an unknown one stays as printed.');
    $this->assertSame([[], []], array_column($entries, 'variables'));
  }

  public function testLogReadDropsEntriesBelowTheSeverity(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = '{"3":{"wid":"3","type":"php","severity":"Emergency","message":"Down"},"2":{"wid":"2","type":"php","severity":"Error","message":"Oops"}}';

    $entries = $backend->logRead(['php'], 1, 0);

    $this->assertSame(['Down'], array_column($entries, 'message'));
  }

  public function testLogReadRejectsReadThatOverflowsItsCount(): void {
    $backend = $this->createBackendReadingTwoLogEntries();
    $backend->drushResponse = '{"9":{"wid":"9","type":"php","severity":"Error","message":"Newest"},"8":{"wid":"8","type":"php","severity":"Error","message":"Older"}}';

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The log holds more than 2 entries newer than the id 5, which is more than 1 read fetches.');

    $backend->logRead(['php'], 5, 4);
  }

  public function testLogReadAcceptsFullReadReachingTheWatermark(): void {
    $backend = $this->createBackendReadingTwoLogEntries();
    $backend->drushResponse = '{"6":{"wid":"6","type":"php","severity":"Error","message":"Newest"},"5":{"wid":"5","type":"php","severity":"Error","message":"Watermark"}}';

    $this->assertSame([6], array_column($backend->logRead(['php'], 5, 4), 'wid'));
  }

  public function testLogReadWithNoTypesReadsNothing(): void {
    $backend = $this->createBackend();

    $this->assertSame([], $backend->logRead([], 0, 4));
    $this->assertSame([], $backend->invocations);
  }

  public function testLogDeleteToleratesMissingEntry(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['watchdog:delete' => 1];
    $backend->drushExitCode = 1;

    $backend->logDelete([7]);

    $this->assertSame(['watchdog:delete', 'watchdog:show-one'], array_column($backend->invocations, 'command'));
    $this->assertSame([['7'], ['7']], array_column($backend->invocations, 'arguments'));
    $this->assertSame(['yes' => NULL], $backend->invocations[0]['options']);
  }

  public function testLogDeleteFailureSurfacesWhileTheEntryExists(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['watchdog:delete' => 1];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush command "watchdog:delete" exited with code 1.');

    $backend->logDelete([7]);
  }

  /**
   * Tests that the one-time login path is read from the printed link.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The user stub.
   * @param array<string, string> $expected_options
   *   The option naming the user that 'user:login' must receive.
   */
  #[DataProvider('dataProviderGetOneTimeLoginUrl')]
  public function testGetOneTimeLoginUrl(EntityStub $stub, array $expected_options): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['user:login' => "http://default/sub/user/reset/7/1700000000/abc-DEF_1/login\n"];

    $this->assertSame('/sub/user/reset/7/1700000000/abc-DEF_1', $backend->getOneTimeLoginUrl($stub));
    $this->assertSame('user:login', $backend->invocations[0]['command']);
    $this->assertSame($expected_options + ['no-browser' => NULL], $backend->invocations[0]['options']);
  }

  public static function dataProviderGetOneTimeLoginUrl(): \Iterator {
    yield 'a uid value' => [new EntityStub('user', NULL, ['uid' => 7, 'name' => 'alice']), ['uid' => '7']];
    yield 'a name value' => [new EntityStub('user', NULL, ['name' => 'alice']), ['name' => 'alice']];
  }

  /**
   * Tests that the browser flag goes to the Drush majors that take it.
   *
   * @param string $version_output
   *   The output 'drush version --format=json' prints.
   * @param array<string, string|null> $expected_options
   *   The options 'user:login' must receive.
   */
  #[DataProvider('dataProviderGetOneTimeLoginUrlPassesNoBrowserOnlyBelowDrush14')]
  public function testGetOneTimeLoginUrlPassesNoBrowserOnlyBelowDrush14(string $version_output, array $expected_options): void {
    $backend = $this->createBackend();
    $backend->fakeVersion = NULL;
    $backend->drushResponses = ['version' => $version_output, 'user:login' => 'http://default/user/reset/7/1/hash/login'];

    $backend->getOneTimeLoginUrl(new EntityStub('user', NULL, ['uid' => 7]));

    $this->assertSame('version', $backend->invocations[0]['command']);
    $this->assertSame(['format' => 'json'], $backend->invocations[0]['options']);
    $this->assertSame($expected_options, $backend->invocations[1]['options']);
  }

  public static function dataProviderGetOneTimeLoginUrlPassesNoBrowserOnlyBelowDrush14(): \Iterator {
    yield 'Drush 13' => ['{"drush-version":"13.8.0"}', ['uid' => '7', 'no-browser' => NULL]];
    yield 'Drush 14' => ['{"drush-version":"14.0.0-dev"}', ['uid' => '7']];
    yield 'Drush 15' => ['{"drush-version":"15.0.0"}', ['uid' => '7']];
  }

  public function testGetOneTimeLoginUrlReadsTheDrushVersionOnce(): void {
    $backend = $this->createBackend();
    $backend->fakeVersion = NULL;
    $backend->drushResponses = ['version' => '{"drush-version":"13.8.0"}', 'user:login' => 'http://default/user/reset/7/1/hash/login'];

    $backend->getOneTimeLoginUrl(new EntityStub('user', NULL, ['uid' => 7]));
    $backend->getOneTimeLoginUrl(new EntityStub('user', NULL, ['uid' => 8]));

    $this->assertSame(['version', 'user:login', 'user:login'], array_column($backend->invocations, 'command'));
  }

  public function testGetOneTimeLoginUrlRejectsMissingDrushVersion(): void {
    $backend = $this->createBackend();
    $backend->fakeVersion = NULL;
    $backend->drushResponses = ['version' => 'Drush printed a warning.'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print its version. Output: Drush printed a warning.');

    $backend->getOneTimeLoginUrl(new EntityStub('user', NULL, ['uid' => 7]));
  }

  public function testGetOneTimeLoginUrlRejectsStubWithoutIdentifier(): void {
    $backend = $this->createBackend();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Cannot resolve a user from the stub: neither the saved entity, a "uid" value nor a "name" value is set.');

    $backend->getOneTimeLoginUrl(new EntityStub('user'));
  }

  #[DataProvider('dataProviderGetOneTimeLoginDirectUrl')]
  public function testGetOneTimeLoginDirectUrl(string $link, string $expected): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['user:login' => $link];

    $this->assertSame($expected, $backend->getOneTimeLoginDirectUrl(new EntityStub('user', NULL, ['uid' => 7])));
    $this->assertSame('user:login', $backend->invocations[0]['command']);
    $this->assertSame(['uid' => '7', 'no-browser' => NULL], $backend->invocations[0]['options']);
  }

  public static function dataProviderGetOneTimeLoginDirectUrl(): \Iterator {
    yield 'a link ending in /login' => ["http://default/sub/user/reset/7/1700000000/abc-DEF_1/login\n", '/sub/user/reset/7/1700000000/abc-DEF_1/login'];
    yield 'a link without /login' => ['http://default/user/reset/7/1700000000/abc', '/user/reset/7/1700000000/abc/login'];
  }

  public function testGetOneTimeLoginDirectUrlRejectsOutputWithoutLink(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['version' => '{"drush-version":"13.8.0"}'];
    $backend->drushResponse = 'Drush printed a warning.';

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print a one-time login link. Output: Drush printed a warning.');

    $backend->getOneTimeLoginDirectUrl(new EntityStub('user', NULL, ['uid' => 7]));
  }

  public function testGetOneTimeLoginUrlRejectsOutputWithoutLink(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['version' => '{"drush-version":"13.8.0"}'];
    $backend->drushResponse = 'Drush printed a warning.';

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print a one-time login link. Output: Drush printed a warning.');

    $backend->getOneTimeLoginUrl(new EntityStub('user', NULL, ['uid' => 7]));
  }

  /**
   * Tests that the roles are read from the account Drush prints.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStub $stub
   *   The user stub.
   * @param array<int, string> $expected_arguments
   *   The arguments 'user:information' must receive.
   * @param array<string, string> $expected_options
   *   The options 'user:information' must receive.
   */
  #[DataProvider('dataProviderGetUserRoles')]
  public function testGetUserRoles(EntityStub $stub, array $expected_arguments, array $expected_options): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['user:information' => '{"7":{"uid":"7","name":"alice","roles":["authenticated","editor"]}}'];

    $this->assertSame(['authenticated', 'editor'], $backend->getUserRoles($stub));
    $this->assertSame([['command' => 'user:information', 'arguments' => $expected_arguments, 'options' => $expected_options]], $backend->invocations);
  }

  public static function dataProviderGetUserRoles(): \Iterator {
    yield 'a uid value' => [new EntityStub('user', NULL, ['uid' => 7, 'name' => 'alice']), [], ['uid' => '7', 'format' => 'json']];
    yield 'a name value' => [new EntityStub('user', NULL, ['name' => 'alice']), ['alice'], ['format' => 'json']];
  }

  public function testGetUserRolesReadsNoRolesFromAnAccountWithoutList(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['user:information' => '{"7":{"uid":"7","name":"alice","roles":"authenticated"}}'];

    $this->assertSame([], $backend->getUserRoles(new EntityStub('user', NULL, ['uid' => 7])));
  }

  public function testGetUserRolesRejectsOutputWithoutAnAccount(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['user:information' => 'Drush printed a warning.'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print the account of the user "7". Output: Drush printed a warning.');

    $backend->getUserRoles(new EntityStub('user', NULL, ['uid' => 7]));
  }

  public function testGetUserRolesRejectsStubWithoutIdentifier(): void {
    $backend = $this->createBackend();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Cannot resolve a user from the stub: neither the saved entity, a "uid" value nor a "name" value is set.');

    $backend->getUserRoles(new EntityStub('user'));
  }

  /**
   * Tests that a password reaches Drush through its standard input only.
   *
   * @param array<string, mixed> $values
   *   The values of the user stub.
   * @param array<string, string> $expected
   *   What the input is expected to identify the account by.
   */
  #[DataProvider('dataProviderSetUserPasswordSendsTheStandardInput')]
  public function testSetUserPasswordSendsTheStandardInput(array $values, array $expected): void {
    $backend = $this->createBackend();

    $backend->setUserPassword(new EntityStub('user', NULL, $values), 'correct "horse"');

    $this->assertSame([$expected + ['pass' => base64_encode('correct "horse"')]], array_map(static fn(string $input): mixed => json_decode($input, TRUE), $backend->inputs));
    $this->assertSame(['php:eval'], array_column($backend->invocations, 'command'));
    $this->assertStringNotContainsString('horse', (string) json_encode($backend->invocations));
  }

  public static function dataProviderSetUserPasswordSendsTheStandardInput(): \Iterator {
    yield 'id' => [['uid' => 7], ['uid' => '7']];
    yield 'id and name' => [['uid' => 7, 'name' => 'alice'], ['uid' => '7']];
    yield 'name' => [['name' => 'alice'], ['name' => 'alice']];
    yield 'name starting with a dash' => [['name' => '--strict=0'], ['name' => '--strict=0']];
  }

  public function testCreateUserSendsThePasswordThroughTheStandardInput(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";

    $backend->createUser(new EntityStub('user', NULL, ['name' => 'bob', 'pass' => 'correct horse', 'mail' => 'bob@ex.co']));

    $this->assertSame(['{"uid":"7","pass":"' . base64_encode('correct horse') . '"}'], $backend->inputs);
    $this->assertSame(['command' => 'user:create', 'arguments' => ['bob'], 'options' => ['mail' => 'bob@ex.co']], $backend->invocations[0]);
    $this->assertStringNotContainsString('horse', (string) json_encode($backend->invocations));
  }

  public function testSetUserPasswordAcceptsAnswerAfterNotice(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => "Deprecated: a notice.\nchanged\n"];

    $backend->setUserPassword(new EntityStub('user', NULL, ['uid' => 7]), "correct \xff horse");

    $this->assertCount(1, $backend->inputs);
  }

  public function testCreateUserWithoutPasswordSetsNone(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";

    $backend->createUser(new EntityStub('user', NULL, ['name' => 'bob', 'mail' => 'bob@ex.co']));

    $this->assertSame(['user:create'], array_column($backend->invocations, 'command'));
  }

  public function testCreateUserDeletesTheUserWhenThePasswordIsNotSet(): void {
    $backend = $this->createBackend();
    $backend->drushResponse = "User ID   :   7\n";
    $backend->drushResponses = ['php:eval' => '"no input"'];

    try {
      $backend->createUser(new EntityStub('user', NULL, ['name' => 'bob', 'pass' => 'correct horse', 'mail' => 'bob@ex.co']));
      $this->fail('A user without a password was created.');
    }
    catch (\RuntimeException $exception) {
      $this->assertStringContainsString('the command received no standard input', $exception->getMessage());
    }

    $this->assertSame(['user:create', 'php:eval', 'user:cancel'], array_column($backend->invocations, 'command'));
  }

  /**
   * Tests the answers of Drush that leave the password unchanged.
   *
   * @param int $exit_code
   *   The exit code.
   * @param string $output
   *   The output.
   * @param string $expected
   *   The expected exception message.
   */
  #[DataProvider('dataProviderSetUserPasswordFails')]
  public function testSetUserPasswordFails(int $exit_code, string $output, string $expected): void {
    $backend = $this->createBackend();
    $backend->inputExitCode = $exit_code;
    $backend->drushResponses = ['php:eval' => $output];

    try {
      $backend->setUserPassword(new EntityStub('user', NULL, ['uid' => 7]), 'correct horse');
      $this->fail('An unchanged password was accepted.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame($expected, $exception->getMessage());
    }
  }

  public static function dataProviderSetUserPasswordFails(): \Iterator {
    yield 'no such user' => [0, '"missing"', 'Cannot set the password of the user "7": the user does not exist.'];
    yield 'input not forwarded' => [0, '"no input"', 'Cannot set the password of the user "7": the command received no standard input. Set the site alias up to forward it, as "kubectl.interactive: true" does for Kubernetes.'];
    yield 'answer inside a line' => [0, 'Nothing changed', 'Drush did not set the password of the user "7". It exited with code 0. Output: Nothing changed'];
    yield 'other output' => [0, 'A notice.', 'Drush did not set the password of the user "7". It exited with code 0. Output: A notice.'];
    yield 'failure that repeats the password' => [1, 'Bad value: correct horse', 'Drush did not set the password of the user "7". It exited with code 1. Output: Bad value: [password]'];
    yield 'failure after the change' => [1, '"changed"', 'Drush did not set the password of the user "7". It exited with code 1. Output: "changed"'];
  }

  public function testSetUserPasswordNeedsRunnerThatPassesInput(): void {
    $runner = $this->createMock(DrushCapabilityInterface::class);
    $runner->expects($this->never())->method('drush');
    $runner->expects($this->never())->method('drushResult');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('does not implement "%s".', InputRunnerInterface::class));

    (new Commands($runner, new RandomGenerator()))->setUserPassword(new EntityStub('user', NULL, ['uid' => 7]), 'correct horse');
  }

  /**
   * Tests what the evaluated code does with its standard input.
   *
   * @param string $input
   *   The standard input.
   * @param string $expected
   *   What the code prints.
   * @param bool|null $is_simulated
   *   Whether Drush simulates its commands, or NULL when it cannot tell.
   */
  #[DataProvider('dataProviderPasswordCode')]
  public function testPasswordCode(string $input, string $expected, ?bool $is_simulated = FALSE): void {
    $code = (new \ReflectionClassConstant(Commands::class, 'PASSWORD_CODE'))->getValue();
    $site = <<<'CODE'
class Account { public function __construct(public int $id) {} public function isAnonymous() { return $this->id === 0; } public function setPassword($pass) { echo $this->id, ":", $pass, " "; return $this; } public function save() {} }
class Drupal { public static function entityTypeManager() { return new self(); } public function getStorage($type) { return $this; } public function load($id) { return $id === "9" ? NULL : new Account((int) $id); } public function loadByProperties($properties) { return $properties["name"] === "alice" ? [7 => new Account(7)] : []; } }
CODE;

    if ($is_simulated !== NULL) {
      $site .= ' class DrushDouble { public static function simulate() { return ' . var_export($is_simulated, TRUE) . '; } } class_alias("DrushDouble", "' . Drush::class . '");';
    }

    $process = new Process([PHP_BINARY, '-r', $site . ' echo eval(' . var_export((string) $code, TRUE) . ');']);
    $process->setInput($input);
    $process->mustRun();

    $this->assertSame($expected, $process->getOutput());
  }

  public static function dataProviderPasswordCode(): \Iterator {
    yield 'id' => ['{"uid":"7","pass":"YSBi"}', '7:a b changed'];
    yield 'name' => ['{"name":"alice","pass":"YSBi"}', '7:a b changed'];
    yield 'simulated run' => ['{"uid":"7","pass":"YSBi"}', 'changed', TRUE];
    yield 'Drush without a simulation helper' => ['{"uid":"7","pass":"YSBi"}', '7:a b changed', NULL];
    yield 'missing id' => ['{"uid":"9","pass":"YSBi"}', 'missing'];
    yield 'missing name' => ['{"name":"bob","pass":"YSBi"}', 'missing'];
    yield 'anonymous user' => ['{"uid":"0","pass":"YSBi"}', 'missing'];
    yield 'no input' => ['', 'no input'];
  }

  public function testCacheInvalidateTagsJoinsTheTags(): void {
    $backend = $this->createBackend();

    $backend->cacheInvalidateTags(['node_list', 'rendered']);

    $this->assertSame([['node_list,rendered']], array_column($backend->invocations, 'arguments'));
  }

  public function testCacheInvalidateTagsRejectsAnOption(): void {
    $backend = $this->createBackend();
    $message = NULL;

    try {
      $backend->cacheInvalidateTags(['--simulate', 'rendered']);
    }
    catch (\RuntimeException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame('Drush would read the cache tag "--simulate" as an option, because it starts with "-".', $message);
    $this->assertSame([], $backend->invocations);
  }

  public function testCacheInvalidateTagsWithNoTagsRunsNothing(): void {
    $backend = $this->createBackend();

    $backend->cacheInvalidateTags([]);

    $this->assertSame([], $backend->invocations);
  }

  public function testCacheDeletePagePathEmptiesTheBin(): void {
    $backend = $this->createBackend();

    $backend->cacheDeletePagePath('page', '/about*', TRUE);

    $this->assertSame([['bin', 'page']], array_column($backend->invocations, 'arguments'));
  }

  public function testSearchIndexItemsPassesTheLimit(): void {
    $backend = $this->createBackend();

    $backend->searchIndexItems(3);

    $this->assertSame(['limit' => '3'], $backend->invocations[0]['options']);
  }

  public function testSearchIndexItemsWithZeroLimitRunsNothing(): void {
    $backend = $this->createBackend();

    $backend->searchIndexItems(0);

    $this->assertSame([], $backend->invocations);
  }

  /**
   * Returns the first executable location for a system utility, or NULL.
   */
  protected function resolveSystemBinary(string $name): ?string {
    foreach (['/bin/' . $name, '/usr/bin/' . $name] as $candidate) {
      if (is_executable($candidate)) {
        return $candidate;
      }
    }

    return NULL;
  }

  protected function createBackend(): RecordingDrushBackend {
    return new RecordingDrushBackend('alias');
  }

  /**
   * Builds a backend whose commands read at most 2 log entries at a time.
   */
  protected function createBackendReadingTwoLogEntries(): RecordingDrushBackend {
    $backend = $this->createBackend();

    $backend->setCommands(new class($backend, $backend->getRandom()) extends Commands {

      protected const int LOG_READ_COUNT = 2;

    });

    return $backend;
  }

  /**
   * Builds the output 'drush role:list --format=json' prints for roles.
   *
   * @param array<string, string> $labels
   *   The role labels keyed by machine name.
   */
  protected static function buildRoleListOutput(array $labels): string {
    $roles = [];

    foreach ($labels as $rid => $label) {
      $roles[$rid] = ['rid' => $rid, 'label' => $label, 'perms' => []];
    }

    return (string) json_encode($roles);
  }

}
