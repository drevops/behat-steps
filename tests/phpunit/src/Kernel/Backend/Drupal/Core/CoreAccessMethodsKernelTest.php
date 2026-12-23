<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Kernel\Backend\Drupal\Core;

use DrevOps\BehatSteps\Backend\Drupal\Core\Core;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel test for reading the access of users and roles on Core.
 */
#[CoversClass(Core::class)]
#[Group('core')]
#[RunTestsInSeparateProcesses]
class CoreAccessMethodsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * @var array<string>
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter'];

  /**
   * The Core backend under test.
   */
  protected Core $core;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'user', 'node', 'filter']);

    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
    Role::create(['id' => 'editor', 'label' => 'Content editor', 'permissions' => ['access content', 'edit any article content']])->save();
    Role::create(['id' => 'boss', 'label' => 'Boss', 'is_admin' => TRUE])->save();

    // The first account passes every access check.
    User::create(['uid' => 1, 'name' => 'root', 'status' => 1])->save();
    User::create(['uid' => 2, 'name' => 'jane', 'status' => 1, 'roles' => ['editor']])->save();
    Node::create(['nid' => 1, 'type' => 'article', 'title' => 'Launch', 'uid' => 1, 'status' => 1])->save();

    $this->core = new Core($this->root);
  }

  #[DataProvider('dataProviderRoleHasPermission')]
  public function testRoleHasPermission(string $role, string $permission, bool $expected): void {
    $this->assertSame($expected, $this->core->roleHasPermission($role, $permission));
  }

  public static function dataProviderRoleHasPermission(): \Iterator {
    yield 'a granted permission' => ['editor', 'access content', TRUE];
    yield 'a permission not granted' => ['editor', 'administer users', FALSE];
    yield 'a role by its label' => ['Content editor', 'access content', TRUE];
    yield 'a permission by its label' => ['editor', 'View published content', TRUE];
    yield 'an administrator role' => ['boss', 'administer users', TRUE];
  }

  #[DataProvider('dataProviderRoleHasPermissionFails')]
  public function testRoleHasPermissionFails(string $role, string $permission, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->core->roleHasPermission($role, $permission);
  }

  public static function dataProviderRoleHasPermissionFails(): \Iterator {
    yield 'an unknown role' => ['missing', 'access content', 'No role "missing" exists.'];
    yield 'an unknown permission' => ['editor', 'fly', 'The permission "fly" does not exist.'];
    yield 'an unknown permission of an administrator role' => ['boss', 'fly', 'The permission "fly" does not exist.'];
  }

  #[DataProvider('dataProviderUserHasEntityAccess')]
  public function testUserHasEntityAccess(int $uid, string $operation, bool $expected): void {
    $this->assertSame($expected, $this->core->userHasEntityAccess(new EntityStub('user', NULL, ['uid' => $uid]), new EntityStub('node', 'article', ['nid' => 1]), $operation));
  }

  public static function dataProviderUserHasEntityAccess(): \Iterator {
    yield 'view' => [2, 'view', TRUE];
    yield 'update' => [2, 'update', TRUE];
    yield 'delete' => [2, 'delete', FALSE];
    yield 'delete as the first account' => [1, 'delete', TRUE];
  }

  #[DataProvider('dataProviderUserHasEntityAccessFails')]
  public function testUserHasEntityAccessFails(int $uid, int $nid, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->core->userHasEntityAccess(new EntityStub('user', NULL, ['uid' => $uid]), new EntityStub('node', 'article', ['nid' => $nid]), 'view');
  }

  public static function dataProviderUserHasEntityAccessFails(): \Iterator {
    yield 'a missing user' => [999, 1, 'No user with id "999" exists.'];
    yield 'a missing entity' => [2, 999, 'No entity of type "node" with the id "999" exists.'];
  }

  public function testAccessReadsRoleSavedInAnotherProcess(): void {
    $user = new EntityStub('user', NULL, ['uid' => 2]);
    $node = new EntityStub('node', 'article', ['nid' => 1]);
    $this->assertTrue($this->core->userHasEntityAccess($user, $node, 'update'));
    $this->assertTrue($this->core->roleHasPermission('editor', 'edit any article content'));

    // A write straight to the storage leaves the caches of this process as
    // they were. The other process empties the persistent bins it shares.
    $storage = \Drupal::service('config.storage');
    $storage->write('user.role.editor', ['permissions' => ['access content']] + $storage->read('user.role.editor'));
    \Drupal::cache('config')->deleteAll();
    \Drupal::cache('access_policy')->deleteAll();

    $this->assertFalse($this->core->userHasEntityAccess($user, $node, 'update'));
    $this->assertFalse($this->core->roleHasPermission('editor', 'edit any article content'));
  }

  public function testAccessReadsEntitySavedInAnotherProcess(): void {
    $user = new EntityStub('user', NULL, ['uid' => 2]);
    $node = Node::load(1);
    $this->assertInstanceOf(Node::class, $node);
    $stub = (new EntityStub('node', 'article', ['nid' => 1]))->markSaved($node);
    $this->assertTrue($this->core->userHasEntityAccess($user, $stub, 'view'));

    \Drupal::database()->update('node_field_data')->fields(['status' => 0])->condition('nid', 1)->execute();
    \Drupal::cache('entity')->deleteAll();

    $this->assertFalse($this->core->userHasEntityAccess($user, $stub, 'view'));
  }

}
