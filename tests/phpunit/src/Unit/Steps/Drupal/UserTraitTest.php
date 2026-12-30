<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Backend\Random\RandomGenerator;
use DrevOps\BehatSteps\Extension\Hook\Scope\AfterUserCreateScope;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\UserRegistry;
use DrevOps\BehatSteps\Steps\Drupal\UserTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for UserTrait.
 */
#[CoversTrait(UserTrait::class)]
class UserTraitTest extends UnitTestCase {

  /**
   * Tests which role lists name only the anonymous role.
   */
  #[DataProvider('dataProviderIsAnonymousRole')]
  public function testIsAnonymousRole(string $roles, bool $expected): void {
    $this->assertSame($expected, (new UserTraitTestImplementation())->userIsAnonymousRole($roles));
  }

  public static function dataProviderIsAnonymousRole(): \Iterator {
    yield 'machine name' => ['anonymous', TRUE];
    yield 'label' => ['anonymous user', TRUE];
    yield 'capitalized' => ['Anonymous', TRUE];
    yield 'upper case label' => ['ANONYMOUS USER', TRUE];
    yield 'surrounding whitespace' => ['  anonymous  ', TRUE];
    yield 'trailing comma' => ['anonymous,', TRUE];
    yield 'beside another role' => ['anonymous, editor', FALSE];
    yield 'repeated' => ['anonymous, anonymous', FALSE];
    yield 'authenticated' => ['authenticated', FALSE];
    yield 'another role' => ['editor', FALSE];
    yield 'partial name' => ['anonymous editor', FALSE];
    yield 'empty' => ['', FALSE];
  }

  /**
   * Tests that a role list parses into the roles an account can be assigned.
   *
   * @param string $roles
   *   The role list.
   * @param list<string> $expected
   *   The parsed roles, in order.
   */
  #[DataProvider('dataProviderParseRoles')]
  public function testParseRoles(string $roles, array $expected): void {
    $this->assertSame($expected, (new UserTraitTestImplementation())->userParseRoles($roles));
  }

  public static function dataProviderParseRoles(): \Iterator {
    yield 'single role' => ['editor', ['editor']];
    yield 'several roles' => ['editor, admin', ['editor', 'admin']];
    yield 'authenticated skipped' => ['authenticated, editor, Authenticated User', ['editor']];
    yield 'only authenticated' => ['authenticated', []];
    yield 'empty entries skipped' => ['editor, , admin,', ['editor', 'admin']];
    yield 'empty' => ['', []];
  }

  /**
   * Tests that a role list naming the anonymous role fails to parse.
   */
  #[DataProvider('dataProviderParseRolesRejectsAnonymous')]
  public function testParseRolesRejectsAnonymous(string $roles, string $message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    (new UserTraitTestImplementation())->userParseRoles($roles);
  }

  public static function dataProviderParseRolesRejectsAnonymous(): \Iterator {
    yield 'machine name' => ['anonymous', 'The role "anonymous" cannot be assigned to a user.'];
    yield 'label' => ['Anonymous User', 'The role "Anonymous User" cannot be assigned to a user.'];
    yield 'first in a list' => ['anonymous, editor', 'The role "anonymous" cannot be assigned to a user.'];
    yield 'after another role' => ['editor, anonymous', 'The role "anonymous" cannot be assigned to a user.'];
  }

  /**
   * Tests that a saved value names 1 role or permission.
   *
   * @param string $method
   *   The step or helper to call.
   * @param array<int, mixed> $arguments
   *   Its arguments, with a token naming the value.
   * @param string $subject
   *   What the list holds.
   */
  #[DataProvider('dataProviderSavedValueNamesSingleItem')]
  public function testSavedValueNamesSingleItem(string $method, array $arguments, string $subject): void {
    $context = new UserTraitTestImplementation();
    $context->savedValueSet('one', 'editor');
    $context->savedValueSet('several', 'editor, admin');

    $this->assertSame(['editor', 'admin'], $context->userParseRoles($context->savedValueSubstitute('{{ one }}, admin')));

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('A saved value in %s must not hold a comma, but "editor, admin" does.', $subject));

    $arguments = array_map($context->savedValueSubstitute(...), $arguments);
    $context->{$method}(...($method === 'userCreateRoleMultiple' ? [new TableNode([['name', 'permissions'], array_values($arguments)])] : $arguments));
  }

  public static function dataProviderSavedValueNamesSingleItem(): \Iterator {
    yield 'roles' => ['userParseRoles', ['{{ several }}'], 'the roles'];
    yield 'permissions of a role' => ['userCreateRole', ['Editor', '{{ several }}'], 'the permissions'];
    yield 'permissions in a table' => ['userCreateRoleMultiple', ['Editor', '{{ several }}'], 'the permissions'];
    yield 'permissions of a new user' => ['userLoginWithPermissions', ['{{ several }}'], 'the permissions'];
  }

  /**
   * Tests which credentials of a created user a later step takes as written.
   *
   * @param array<string, string> $values
   *   The values of the user, with their tokens.
   * @param string $key
   *   The value to check.
   * @param bool $expected
   *   Whether the value may hold a saved value.
   */
  #[DataProvider('dataProviderCreatedUserKeepsTheOriginOfItsValues')]
  public function testCreatedUserKeepsTheOriginOfItsValues(array $values, string $key, bool $expected): void {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface&\PHPUnit\Framework\MockObject\MockObject $backend */
    $backend = $this->createMockForIntersectionOfInterfaces([BackendInterface::class, UserCapabilityInterface::class]);
    $backend->method('getRandom')->willReturn(new RandomGenerator());
    $registry = new SavedValueRegistry();
    $registry->set('value', 'jane');
    $context = $this->createContext($backend, $registry);

    $stub = $context->userCreate(array_map($registry->substitute(...), $values));
    $registry->clearSubstitutions();

    $this->assertSame($expected, $registry->mayHoldSavedValueOfScenario((string) $stub->getValue($key)));
  }

  public static function dataProviderCreatedUserKeepsTheOriginOfItsValues(): \Iterator {
    yield 'saved name' => [['name' => '{{ value }}'], 'name', TRUE];
    yield 'saved password' => [['name' => 'john', 'pass' => '{{ value }}'], 'pass', TRUE];
    yield 'value built from a saved one' => [['name' => 'john', 'mail' => '{{ value }}@example.com'], 'login', TRUE];
    yield 'written name beside a saved email' => [['name' => 'john', 'mail' => '{{ value }}@example.com'], 'name', FALSE];
    yield 'random password beside a saved email' => [['name' => 'john', 'mail' => '{{ value }}@example.com'], 'pass', FALSE];
    yield 'value built from a written one' => [['name' => 'john', 'mail' => 'john@example.com'], 'login', FALSE];
  }

  public function testBuiltStubHoldsNoSavedValue(): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', 'jane');
    $registry->substitute('{{ value }}');
    $backend = $this->createStub(BackendInterface::class);
    $backend->method('getRandom')->willReturn(new RandomGenerator());
    $context = $this->createContext($backend, $registry);

    foreach ($context->userBuildStub()->getValues() as $value) {
      $this->assertFalse($registry->mayHoldSavedValueOfScenario((string) $value));
    }
  }

  /**
   * Tests that roles reach the backend in list order.
   */
  public function testAssignRoles(): void {
    $assigned = [];
    $backend = $this->createMock(UserCapabilityInterface::class);
    $backend->method('addUserRole')->willReturnCallback(static function (EntityStubInterface $stub, string $role) use (&$assigned): void {
      $assigned[] = $role;
    });

    (new UserTraitTestImplementation())->userAssignRoles($backend, new EntityStub('user'), 'editor, authenticated, admin');

    $this->assertSame(['editor', 'admin'], $assigned);
  }

  /**
   * Tests that a list naming the anonymous role assigns none of its roles.
   */
  #[DataProvider('dataProviderAssignRolesRejectsAnonymous')]
  public function testAssignRolesRejectsAnonymous(string $roles, string $message): void {
    $backend = $this->createMock(UserCapabilityInterface::class);
    $backend->expects($this->never())->method('addUserRole');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    (new UserTraitTestImplementation())->userAssignRoles($backend, new EntityStub('user'), $roles);
  }

  public static function dataProviderAssignRolesRejectsAnonymous(): \Iterator {
    yield from static::dataProviderParseRolesRejectsAnonymous();
  }

  /**
   * Tests that a user the scenario created logs in as its registered stub.
   */
  public function testGetLoginStubReturnsTheRegisteredStub(): void {
    $registered = new EntityStub('user', NULL, ['uid' => 7, 'name' => 'alice', 'pass' => 'secret']);
    $user_registry = new UserRegistry();
    $user_registry->addUser($registered);

    $context = new UserTraitTestImplementation();
    $context->authSetUserRegistry($user_registry);

    $this->assertSame($registered, $context->callGetLoginStub('alice'));
  }

  /**
   * Tests that an existing user the scenario did not create carries its name.
   */
  public function testGetLoginStubNamesAnUnregisteredUser(): void {
    $context = new UserTraitTestImplementation();
    $context->authSetUserRegistry(new UserRegistry());

    $stub = $context->callGetLoginStub('admin');

    $this->assertSame(['uid' => 1, 'name' => 'admin'], $stub->getValues());
  }

  /**
   * Tests that a missing user fails before the registry is read.
   */
  public function testGetLoginStubRejectsMissingUser(): void {
    $context = new UserTraitTestImplementation();
    $context->authSetUserRegistry(new UserRegistry());

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The user "nobody" does not exist.');

    $context->callGetLoginStub('nobody');
  }

  /**
   * Creates a context with a backend and a saved value registry.
   */
  protected function createContext(BackendInterface $backend, SavedValueRegistry $registry): UserTraitTestImplementation {
    $backend_registry = new BackendRegistry(['test' => $backend]);
    $backend_registry->setScenarioBackends(['test' => 'test']);

    $context = new UserTraitTestImplementation();
    $context->setBackendRegistry($backend_registry);
    $context->authSetUserRegistry(new UserRegistry());
    $context->savedValueSetRegistry($registry);

    return $context;
  }

}

/**
 * Test implementation of UserTrait.
 */
class UserTraitTestImplementation extends WebRawContext {

  use UserTrait;

  /**
   * {@inheritdoc}
   *
   * Stands for a hook of a project that adds a login name.
   */
  protected function entityLifecycleDispatchHooks(string $scope_class, EntityStubInterface $stub): void {
    if ($scope_class === AfterUserCreateScope::class) {
      $stub->setValue('login', strtoupper((string) $stub->getValue('mail')));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function userGetByName(string $name): EntityStubInterface {
    $uids = ['alice' => 7, 'admin' => 1];

    if (!isset($uids[$name])) {
      throw new \RuntimeException(sprintf('The user "%s" does not exist.', $name));
    }

    return new EntityStub('user', NULL, ['uid' => $uids[$name]]);
  }

  /**
   * Runs 'userGetLoginStub()'.
   */
  public function callGetLoginStub(string $name): EntityStubInterface {
    return $this->userGetLoginStub($name);
  }

}
