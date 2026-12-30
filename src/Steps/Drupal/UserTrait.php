<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Backend\Capability\AccessCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\RoleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\UserActivityCapabilityInterface;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;
use DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite;
use DrevOps\BehatSteps\Steps\Helper\Drupal\AuthTrait;
use DrevOps\BehatSteps\Steps\Helper\Drupal\QueryTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\TableTransposeTrait;

/**
 * Manage Drupal users with role and permission assignments.
 *
 * - Create user accounts
 * - Create user roles
 * - Visit user profile pages for editing and deletion.
 * - Log in through a one-time login link.
 * - Assert user roles.
 * - Assert whether a user can view, update or delete an entity.
 * - Assert whether a role has a permission.
 * - Assert user account status (active/inactive).
 *
 * @title Users
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait UserTrait {

  use AuthTrait;
  use QueryTrait;
  use SavedValueTrait;
  use StringTrait;
  use TableTransposeTrait;

  /**
   * The operations the entity access steps accept.
   *
   * @var array<int, string>
   */
  protected const array USER_ACCESS_OPERATIONS = ['view', 'update', 'delete'];

  /**
   * Remove users specified in a table.
   *
   * @code
   * Given the following users do not exist:
   *   | name |
   *   | John |
   *   | Jane |
   * @endcode
   *
   * @code
   *  Given the following users do not exist:
   *    | mail             |
   *    | john@example.com |
   *    | jane@example.com |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following users do not exist:')]
  public function userDeleteMultiple(TableNode $table): void {
    foreach ($table->getHash() as $user_hash) {
      $this->userDelete($user_hash);
    }
  }

  /**
   * Create users with vertical field format.
   *
   * Supports both single and multiple entity creation using vertical table
   * format where fields are listed in rows instead of columns.
   *
   * @param \Behat\Gherkin\Node\TableNode $table
   *   Vertical format table with field names in first column.
   *
   * @code
   *   Given the following users with fields exist:
   *     | name  | [TEST] user1         | [TEST] user2         |
   *     | mail  | user1@example.com    | user2@example.com    |
   *     | roles | editor               | author               |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following users with fields exist:')]
  public function userCreateMultipleWithFields(TableNode $table): void {
    foreach ($this->tableTransposeVertical($table) as $values) {
      $this->userCreate($values);
    }
  }

  /**
   * Create users from a table of field values.
   *
   * Each row becomes 1 user; each column is a base property or a field.
   *
   * A `roles` column takes a comma-separated list, assigned after the account
   * is saved. A row without a `pass` column gets a random password.
   *
   * @code
   *   Given the following users exist:
   *     | name         | mail              | roles  |
   *     | [TEST] user1 | user1@example.com | editor |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following users exist:')]
  public function userCreateMultiple(TableNode $table): void {
    $this->backendFor(UserCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    foreach ($table->getHash() as $values) {
      $this->userCreate($values);
    }
  }

  /**
   * Log the current user out so the session is anonymous.
   *
   * @code
   * Given I am an anonymous user
   * @endcode
   *
   * @actor:person
   */
  #[Given('I am an anonymous user')]
  public function userLogoutSession(): void {
    $this->authLogout(TRUE);
  }

  /**
   * Set a password for a user.
   *
   * @code
   * Given the password for the user "John" is "password"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the password for the user :name is :password')]
  public function userSetPassword(string $name, string $password): void {
    if ($password === '') {
      throw new \RuntimeException('Password must not be empty.');
    }

    $this->backendFor(UserCapabilityInterface::class)->setUserPassword($this->userGetByName($name), $password);
  }

  /**
   * Set last access time for a user.
   *
   * @code
   * Given the last access time for the user "John" is "Friday, 22 November 2024 13:46:14"
   * @endcode
   *
   * @code
   * Given the last access time for the user "John" is "1732319174"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the last access time for the user :name is :datetime')]
  public function userSetLastAccessTime(string $name, string $datetime): void {
    $user = $this->userGetByName($name);
    $timestamp = $this->userParseTimestamp($datetime);

    $this->backendFor(UserActivityCapabilityInterface::class)->setUserLastAccessTime($user, $timestamp);
  }

  /**
   * Set last login time for a user.
   *
   * @code
   * Given the last login time for the user "John" is "Friday, 22 November 2024 13:46:14"
   * @endcode
   *
   * @code
   * Given the last login time for the user "John" is "1732319174"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the last login time for the user :name is :datetime')]
  public function userSetLastLoginTime(string $name, string $datetime): void {
    $user = $this->userGetByName($name);
    $timestamp = $this->userParseTimestamp($datetime);

    $this->backendFor(UserActivityCapabilityInterface::class)->setUserLastLoginTime($user, $timestamp);
  }

  /**
   * Create a single role with specified permissions.
   *
   * @code
   * Given the role "Content Manager" has the permissions "access content, create article content, edit any article content"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the role :role has the permission(s) :permissions')]
  public function userCreateRole(string $role, string $permissions): void {
    $this->userCreateRoleWithPermissions($role, $this->userParsePermissions($permissions));
  }

  /**
   * Create multiple roles from the specified table.
   *
   * @code
   * Given the following roles exist:
   *   | name              | permissions                              |
   *   | Content Editor    | access content, create article content   |
   *   | Content Approver  | access content, edit any article content |
   * @endcode
   *
   * @actor:system
   */
  #[Given('the following roles exist:')]
  public function userCreateRoleMultiple(TableNode $table): void {
    foreach ($table->getHash() as $hash) {
      if (!isset($hash['name'])) {
        throw new \RuntimeException('Missing required column "name".');
      }

      $this->userCreateRoleWithPermissions($hash['name'], $this->userParsePermissions($hash['permissions'] ?: ''));
    }
  }

  /**
   * Create a user with the roles and log in as them.
   *
   * Several roles are given as a comma-separated list. The `authenticated`
   * role is implied by having an account, so it is not assigned.
   *
   * The `anonymous` role on its own logs the current user out instead, so
   * an Examples table can list it beside the roles of real accounts.
   *
   * @code
   * Given I am logged in as a user with the role "editor"
   * Given I am logged in as a user with the roles "editor, admin"
   * Given I am logged in as a user with the role "anonymous"
   * @endcode
   *
   * @actor:person
   */
  #[Given('I am logged in as a user with the role(s) :roles')]
  public function userLoginWithRoles(string $roles): void {
    if ($this->userIsAnonymousRole($roles)) {
      $this->authLogout(TRUE);

      return;
    }

    $this->userCreateAndLogin($roles);
  }

  /**
   * Create a user with the roles and fields, and log in as them.
   *
   * @code
   *   Given I am logged in as a user with the role "editor" and I have the following fields:
   *     | field_user_name    | John  |
   *     | field_user_surname | Smith |
   * @endcode
   *
   * @actor:person
   */
  #[Given('I am logged in as a user with the role(s) :roles and I have the following fields:')]
  public function userLoginWithRolesAndFields(string $roles, TableNode $fields): void {
    $this->userCreateAndLogin($roles, $fields->getRowsHash());
  }

  /**
   * Create a role carrying the permissions, then log in as a user with it.
   *
   * Several permissions are given as a comma-separated list.
   *
   * @code
   * Given I am logged in as a user with the permission "administer nodes"
   * Given I am logged in as a user with the permissions "administer nodes, access content"
   * @endcode
   *
   * @actor:person
   */
  #[Given('I am logged in as a user with the permission(s) :permissions')]
  public function userLoginWithPermissions(string $permissions): void {
    $stub = $this->userCreateWithPermissions(array_filter($this->userParsePermissions($permissions)));

    $this->authLogin($stub);
  }

  /**
   * Log in as an existing user created earlier in the scenario.
   *
   * @code
   * Given I am logged in as the user "[TEST] user1"
   * @endcode
   *
   * @actor:person
   */
  #[Given('I am logged in as the user :name')]
  public function userLoginAs(string $name): void {
    $this->authLogin($this->authGetUserRegistry()->getUser($name));
  }

  /**
   * Log the current user out.
   *
   * @code
   * When I log out
   * @endcode
   *
   * @actor:person
   */
  #[When('I log out')]
  public function userLogout(): void {
    $this->authLogout(TRUE);
  }

  /**
   * Visit the profile page of the specified user.
   *
   * @code
   * When I visit the profile page of the user "John"
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit the profile page of the user :name')]
  public function userVisitProfilePage(string $name): void {
    $this->userVisitActionPage($name);
  }

  /**
   * Visit the profile page of the current user.
   *
   * @code
   * When I visit my own profile page
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit my own profile page')]
  public function userVisitOwnProfilePage(): void {
    $this->userVisitActionPage('current');
  }

  /**
   * Visit the profile edit page of the specified user.
   *
   * @code
   * When I visit the profile edit page of the user "John"
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit the profile edit page of the user :name')]
  public function userVisitProfileEditPage(string $name): void {
    $this->userVisitActionPage($name, 'edit-form');
  }

  /**
   * Visit the profile edit page of the current user.
   *
   * @code
   * When I visit my own profile edit page
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit my own profile edit page')]
  public function userVisitOwnProfileEditPage(): void {
    $this->userVisitActionPage('current', 'edit-form');
  }

  /**
   * Visit the profile delete page of the specified user.
   *
   * @code
   * When I visit the profile delete page of the user "John"
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit the profile delete page of the user :name')]
  public function userVisitProfileDeletePage(string $name): void {
    $this->userVisitActionPage($name, 'cancel-form');
  }

  /**
   * Visit the profile delete page of the current user.
   *
   * @code
   * When I visit my own profile delete page
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit my own profile delete page')]
  public function userVisitOwnProfileDeletePage(): void {
    $this->userVisitActionPage('current', 'cancel-form');
  }

  /**
   * Visit the password reset link for a user.
   *
   * @code
   * When I visit the password reset link for the user "admin"
   * When I visit the password reset link for the user "test_user"
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit the password reset link for the user :name')]
  public function userVisitPasswordResetLink(string $name): void {
    $user = $this->userGetByName($name);
    $this->userVisitPasswordResetLinkForUser($user);
  }

  /**
   * Visit the password reset link for the currently logged-in user.
   *
   * @code
   * When I visit my own password reset link
   * @endcode
   *
   * @actor:person
   */
  #[When('I visit my own password reset link')]
  public function userVisitOwnPasswordResetLink(): void {
    $current_user = $this->authGetUserRegistry()->getCurrentUser();

    if (!$current_user instanceof EntityStubInterface) {
      throw new \RuntimeException('Current user is not logged in.');
    }

    $user = $this->userGetByName((string) $current_user->getValue('name'));
    $this->userVisitPasswordResetLinkForUser($user);
  }

  /**
   * Log in as a user through their one-time login link.
   *
   * The link logs the user in without the confirmation page the password
   * reset link shows, and the browser lands where the site redirects a
   * one-time login. Later steps act as the user, as after
   * `Given I am logged in as the user :name`.
   *
   * @code
   * When I log in through the one-time login link for the user "test_user"
   * @endcode
   *
   * @actor:person
   */
  #[When('I log in through the one-time login link for the user :name')]
  public function userLoginThroughOneTimeLink(string $name): void {
    $this->backendFor(UserCapabilityInterface::class);

    $this->userLoginThroughOneTimeLinkForUser($this->userGetLoginStub($name));
  }

  /**
   * Assert that a user has roles assigned.
   *
   * @code
   * Then the user "John" should have the roles "administrator, editor" assigned
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should have the role(s) :roles assigned')]
  public function userAssertHasRoles(string $name, string $roles): void {
    $held = $this->backendFor(UserCapabilityInterface::class)->getUserRoles($this->userGetByName($name));

    $roles = $this->stringSplitCommaSeparated($roles);

    if (count(array_intersect($roles, $held)) !== count($roles)) {
      throw new ExpectationException(sprintf('The user "%s" does not have role(s) "%s", but has roles "%s".', $name, implode('", "', $roles), implode('", "', $held)), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user does not have roles assigned.
   *
   * @code
   * Then the user "John" should not have the roles "administrator, editor" assigned
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should not have the role(s) :roles assigned')]
  public function userAssertNotHasRoles(string $name, string $roles): void {
    $held = $this->backendFor(UserCapabilityInterface::class)->getUserRoles($this->userGetByName($name));

    $roles = $this->stringSplitCommaSeparated($roles);

    if (count(array_intersect($roles, $held)) > 0) {
      throw new ExpectationException(sprintf('The user "%s" should not have role(s) "%s", but has "%s".', $name, implode('", "', $roles), implode('", "', $held)), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user with an email address exists.
   *
   * Performs a case-insensitive match against the user mail property.
   *
   * @code
   * Then the user with the email "alice@example.com" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user with the email :address should exist')]
  public function userAssertExistsWithMail(string $address): void {
    if (!$this->userExistsByMail($address)) {
      throw new ExpectationException(sprintf('The user with the email "%s" is expected to exist, but they do not.', $address), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user with an email address does not exist.
   *
   * Performs a case-insensitive match against the user mail property.
   *
   * @code
   * Then the user with the email "alice@example.com" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user with the email :address should not exist')]
  public function userAssertNotExistsWithMail(string $address): void {
    if ($this->userExistsByMail($address)) {
      throw new ExpectationException(sprintf('The user with the email "%s" is expected to not exist, but they do.', $address), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user is blocked.
   *
   * @code
   * Then the user "John" should be blocked
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should be blocked')]
  public function userAssertBlocked(string $name): void {
    $user = $this->userGetByName($name);

    if ($this->userIsActive($user)) {
      throw new ExpectationException(sprintf('The user "%s" is expected to be blocked, but they are not.', $name), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user is not blocked.
   *
   * @code
   * Then the user "John" should not be blocked
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should not be blocked')]
  public function userAssertNotBlocked(string $name): void {
    $user = $this->userGetByName($name);

    if (!$this->userIsActive($user)) {
      throw new ExpectationException(sprintf('The user "%s" is expected to not be blocked, but they are.', $name), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user has access to content with the specified title.
   *
   * The site's access system answers, so no page is visited. The operation is
   * `view`, `update` or `delete`. When several nodes share the title, the
   * newest is checked.
   *
   * @code
   * Then the user "jane" should have the "update" access to the "article" content with the title "Launch"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should have the :operation access to the :content_type content with the title :title')]
  public function userAssertContentAccessAllowedWithTitle(string $name, string $operation, string $content_type, string $title): void {
    if (!$this->userHasEntityAccess($name, $operation, 'node', $title, $content_type)) {
      throw new ExpectationException(sprintf('The user "%s" does not have the "%s" access to the "%s" content with the title "%s", but they should.', $name, $operation, $content_type, $title), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user has no access to content with the specified title.
   *
   * @code
   * Then the user "jane" should not have the "delete" access to the "article" content with the title "Launch"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should not have the :operation access to the :content_type content with the title :title')]
  public function userAssertContentAccessNotAllowedWithTitle(string $name, string $operation, string $content_type, string $title): void {
    if ($this->userHasEntityAccess($name, $operation, 'node', $title, $content_type)) {
      throw new ExpectationException(sprintf('The user "%s" has the "%s" access to the "%s" content with the title "%s", but they should not.', $name, $operation, $content_type, $title), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user has access to an entity with the specified label.
   *
   * The site's access system answers, so no page is visited. The operation is
   * `view`, `update` or `delete`. When several entities share the label, the
   * newest is checked.
   *
   * @code
   * Then the user "jane" should have the "update" access to the "media" entity with the label "Logo"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should have the :operation access to the :entity_type entity with the label :label')]
  public function userAssertEntityAccessAllowedWithLabel(string $name, string $operation, string $entity_type, string $label): void {
    if (!$this->userHasEntityAccess($name, $operation, $entity_type, $label)) {
      throw new ExpectationException(sprintf('The user "%s" does not have the "%s" access to the "%s" entity with the label "%s", but they should.', $name, $operation, $entity_type, $label), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a user has no access to an entity with the specified label.
   *
   * @code
   * Then the user "jane" should not have the "delete" access to the "taxonomy_term" entity with the label "Jazz"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the user :name should not have the :operation access to the :entity_type entity with the label :label')]
  public function userAssertEntityAccessNotAllowedWithLabel(string $name, string $operation, string $entity_type, string $label): void {
    if ($this->userHasEntityAccess($name, $operation, $entity_type, $label)) {
      throw new ExpectationException(sprintf('The user "%s" has the "%s" access to the "%s" entity with the label "%s", but they should not.', $name, $operation, $entity_type, $label), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a role has a permission.
   *
   * The role and the permission are each given by machine name or label. An
   * administrator role has every permission. A permission the site does not
   * define fails the step.
   *
   * @code
   * Then the role "editor" should have the permission "create article content"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the role :role should have the permission :permission')]
  public function userAssertRoleHasPermission(string $role, string $permission): void {
    if (!$this->backendFor(AccessCapabilityInterface::class)->roleHasPermission($role, $permission)) {
      throw new ExpectationException(sprintf('The role "%s" does not have the permission "%s", but it should.', $role, $permission), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a role does not have a permission.
   *
   * A permission the site does not define fails the step.
   *
   * @code
   * Then the role "editor" should not have the permission "administer users"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the role :role should not have the permission :permission')]
  public function userAssertRoleNotHasPermission(string $role, string $permission): void {
    if ($this->backendFor(AccessCapabilityInterface::class)->roleHasPermission($role, $permission)) {
      throw new ExpectationException(sprintf('The role "%s" has the permission "%s", but it should not.', $role, $permission), $this->getSession()->getDriver());
    }
  }

  /**
   * Check whether a user can perform an operation on an entity.
   *
   * @param string $name
   *   The user name.
   * @param string $operation
   *   The operation: 'view', 'update' or 'delete'.
   * @param string $entity_type
   *   The entity type id.
   * @param string $label
   *   The label of the entity, such as the title of a node. When several
   *   entities share it, the newest is checked.
   * @param string|null $bundle
   *   The bundle to restrict the lookup to, or NULL for every bundle.
   *
   * @return bool
   *   TRUE when the user has access, FALSE otherwise.
   *
   * @throws \RuntimeException
   *   When the operation is another one, or the user or the entity does not
   *   exist.
   */
  public function userHasEntityAccess(string $name, string $operation, string $entity_type, string $label, ?string $bundle = NULL): bool {
    $backend = $this->backendFor(AccessCapabilityInterface::class);

    // The access system denies an operation it does not know, so a misspelled
    // one would read as no access.
    if (!in_array($operation, self::USER_ACCESS_OPERATIONS, TRUE)) {
      throw new \RuntimeException(sprintf('The operation must be 1 of "%s", but "%s" was given.', implode('", "', self::USER_ACCESS_OPERATIONS), $operation));
    }

    $user = $this->userGetByName($name);
    $id = $this->queryFindNewestEntityIdByLabel($entity_type, $label, $bundle);

    if ($id === NULL) {
      $noun = $bundle === NULL ? sprintf('"%s"', $entity_type) : sprintf('"%s" "%s"', $bundle, $entity_type);

      throw new \RuntimeException(sprintf('The %s entity with the label "%s" does not exist.', $noun, $label));
    }

    $id_key = $this->backendFor(EntityDefinitionCapabilityInterface::class)->getEntityIdKey($entity_type);

    return $backend->userHasEntityAccess($user, new EntityStub($entity_type, $bundle, [$id_key => $id]), $operation);
  }

  /**
   * Create a user carrying the roles and extra fields, and log in as them.
   *
   * @param string $roles
   *   A single role, or several as a comma-separated list.
   * @param array<string, mixed> $extra_fields
   *   Additional values to set on the account.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can manage users.
   * @throws \RuntimeException
   *   When the roles name the 'anonymous' role. No account is created then.
   */
  public function userCreateAndLogin(string $roles, array $extra_fields = []): void {
    $backend = $this->backendFor(UserCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    // An invalid role list fails before the account is saved.
    $this->userParseRoles($roles);

    $stub = $this->userBuildStub($extra_fields);
    $this->authCreateUser($stub);

    $this->userAssignRoles($backend, $stub, $roles);

    $this->authLogin($stub);
  }

  /**
   * Create a user.
   *
   * The user is removed after the scenario.
   *
   * @param array<string, mixed> $values
   *   The base properties and field values, keyed by name. A "roles" value
   *   takes a comma-separated list, assigned after the account is saved. A
   *   user without a "pass" value gets a random password.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The stub of the created user.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can manage users.
   * @throws \RuntimeException
   *   When the "roles" value names the 'anonymous' role. No account is
   *   created then.
   */
  public function userCreate(array $values): EntityStubInterface {
    $backend = $this->backendFor(UserCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $roles = '';

    if (isset($values['roles'])) {
      $roles = (string) $values['roles'];
      unset($values['roles']);
    }

    // An invalid role list fails before the account is saved.
    $this->userParseRoles($roles);

    // An account cannot be created with an empty password, so an empty
    // 'pass' value counts as no password given.
    if (empty($values['pass'])) {
      $values['pass'] = $this->getRandom()->name();
      $this->savedValueAddWrittenText($values['pass']);
    }

    $stub = new EntityStub('user', NULL, $values);
    $this->authCreateUser($stub);

    $this->userAssignRoles($backend, $stub, $roles);

    return $stub;
  }

  /**
   * Create a user with a new role carrying permissions.
   *
   * The user and the role are removed after the scenario.
   *
   * @param array<int, string> $permissions
   *   The permissions.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The stub of the created user.
   *
   * @throws \DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException
   *   When no backend in the scenario's order can manage roles or users.
   */
  public function userCreateWithPermissions(array $permissions): EntityStubInterface {
    $this->assertPrerequisites(__TRAIT__);

    $created = $this->backendFor(RoleCapabilityInterface::class)->createRole($permissions);
    $role_id = (string) $created->getValue('id');
    $this->authRoles[] = $role_id;

    $stub = $this->userBuildStub();
    $this->authCreateUser($stub);

    $this->backendFor(UserCapabilityInterface::class)->addUserRole($stub, $role_id);

    return $stub;
  }

  /**
   * Create a role with permissions, replacing a role with the same ID.
   *
   * The role ID is the lowercased role name. The role is removed after the
   * scenario.
   *
   * @param string $role
   *   The role name.
   * @param array<int, string> $permissions
   *   The permissions. A blank entry grants nothing.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The stub of the created role, carrying its 'id' and 'label'.
   */
  public function userCreateRoleWithPermissions(string $role, array $permissions): EntityStubInterface {
    $backend = $this->backendFor(RoleCapabilityInterface::class);

    $rid = strtolower($role);
    $role = trim($role);

    $backend->deleteRole($rid);
    $created = $backend->createRole(array_values(array_filter($permissions)), $rid, $role);

    $this->authRoles[] = (string) $created->getValue('id');

    return $created;
  }

  /**
   * Delete the users with an email address or, without one, a name.
   *
   * The users are also dropped from the user registry.
   *
   * @param array<string, string> $values
   *   The values, with a "mail" or a "name" key. Values with neither delete
   *   no user.
   */
  public function userDelete(array $values): void {
    $backend = $this->backendFor(UserCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $users = [];

    if (isset($values['mail'])) {
      $users = $this->userLoadMultiple(['mail' => $values['mail']]);
    }
    elseif (isset($values['name'])) {
      $users = $this->userLoadMultiple(['name' => $values['name']]);
    }

    foreach (array_keys($users) as $uid) {
      $backend->deleteUser(new EntityStub('user', NULL, ['uid' => $uid]));
      $this->userUnregister((string) $uid);
    }
  }

  /**
   * Drop the user carrying an id from the user registry.
   *
   * @param string $uid
   *   The user ID.
   */
  protected function userUnregister(string $uid): void {
    $registry = $this->authGetUserRegistry();

    foreach ($registry->getUsers() as $name => $user) {
      if ((string) ($user->getId() ?? $user->getValue('uid')) === $uid) {
        $registry->removeUser($name);
      }
    }
  }

  /**
   * Assign the roles named in a comma-separated list to a saved account.
   *
   * @param \DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface $backend
   *   The backend that performs the assignment.
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The saved user stub.
   * @param string $roles
   *   A single role, or several as a comma-separated list. An empty string
   *   assigns nothing.
   *
   * @throws \RuntimeException
   *   When the list names the 'anonymous' role. No role is assigned then.
   */
  public function userAssignRoles(UserCapabilityInterface $backend, EntityStubInterface $stub, string $roles): void {
    foreach ($this->userParseRoles($roles) as $role) {
      $backend->addUserRole($stub, $role);
    }
  }

  /**
   * Parse a permission list into the permissions it names.
   *
   * @param string $permissions
   *   A single permission, or several as a comma-separated list.
   *
   * @return array<int, string>
   *   The permissions, in list order.
   *
   * @throws \RuntimeException
   *   When a saved value in the list holds a comma.
   */
  protected function userParsePermissions(string $permissions): array {
    $this->savedValueRequireSingleItem($permissions, 'the permissions');

    return $this->stringSplitCommaSeparated($permissions);
  }

  /**
   * Parse a role list into the roles an account can be assigned.
   *
   * @param string $roles
   *   A single role, or several as a comma-separated list.
   *
   * @return list<string>
   *   The roles, in list order, without 'authenticated' or empty entries.
   *
   * @throws \RuntimeException
   *   When the list names the 'anonymous' role, or a saved value in it holds a
   *   comma.
   */
  public function userParseRoles(string $roles): array {
    $this->savedValueRequireSingleItem($roles, 'the roles');

    $parsed = [];

    foreach (array_filter($this->stringSplitCommaSeparated($roles)) as $role) {
      if ($this->userIsAnonymousRole($role)) {
        throw new \RuntimeException(sprintf('The role "%s" cannot be assigned to a user.', $role));
      }

      // Every account carries 'authenticated', and the role is not assignable
      // in its own right.
      if (in_array(strtolower($role), ['authenticated', 'authenticated user'], TRUE)) {
        continue;
      }

      $parsed[] = $role;
    }

    return $parsed;
  }

  /**
   * Check whether a role list names only the 'anonymous' role.
   *
   * @param string $roles
   *   A single role, or several as a comma-separated list.
   *
   * @return bool
   *   TRUE when the list holds 1 role, 'anonymous' or 'anonymous user' in any
   *   case.
   */
  public function userIsAnonymousRole(string $roles): bool {
    $roles = array_values(array_filter($this->stringSplitCommaSeparated($roles)));

    return count($roles) === 1 && in_array(strtolower($roles[0]), ['anonymous', 'anonymous user'], TRUE);
  }

  /**
   * Build a user stub with a random name, password and email.
   *
   * @param array<string, mixed> $extra_fields
   *   Additional values to set on the account.
   */
  public function userBuildStub(array $extra_fields = []): EntityStubInterface {
    $name = (string) $this->getRandom()->name(8);

    $stub = new EntityStub('user', NULL, [
      'name' => $name,
      'pass' => (string) $this->getRandom()->name(16),
      'mail' => $name . '@example.com',
    ]);
    array_map($this->savedValueAddWrittenText(...), array_filter($stub->getValues(), is_string(...)));

    foreach ($extra_fields as $field => $value) {
      $stub->setValue($field, $value);
    }

    return $stub;
  }

  /**
   * Visit the password reset link for a user.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $user
   *   The user stub, carrying its 'uid'.
   *
   * @throws \RuntimeException
   *   When the user does not exist.
   */
  public function userVisitPasswordResetLinkForUser(EntityStubInterface $user): void {
    $path = $this->backendFor(UserCapabilityInterface::class)->getOneTimeLoginUrl($user);

    $this->visitPath($path);
  }

  /**
   * Log in as a user through their one-time login link.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $user
   *   The user stub, carrying its 'uid' and 'name'. It becomes the current
   *   user.
   *
   * @throws \RuntimeException
   *   When the user does not exist, or the authenticator cannot log in
   *   through a URL.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the link does not log the user in.
   */
  public function userLoginThroughOneTimeLinkForUser(EntityStubInterface $user): void {
    $path = $this->backendFor(UserCapabilityInterface::class)->getOneTimeLoginDirectUrl($user);

    $this->authLoginWithUrl($user, $path);
  }

  /**
   * Return the stub to log a user in as.
   *
   * @param string $name
   *   The user name.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The stub the scenario registered when it created the user, or a stub
   *   carrying the 'uid' and 'name' of an existing user.
   *
   * @throws \RuntimeException
   *   When no user with the specified name exists.
   */
  protected function userGetLoginStub(string $name): EntityStubInterface {
    $user = $this->userGetByName($name);
    $registered = $this->authGetUserRegistry()->getUsers()[$name] ?? NULL;

    if ($registered instanceof EntityStubInterface) {
      return $registered;
    }

    $user->setValue('name', $name);

    return $user;
  }

  /**
   * Check whether a user with the given email address exists.
   *
   * Performs a case-insensitive match against the user mail property.
   *
   * @param string $mail
   *   The email address to check.
   *
   * @return bool
   *   TRUE if a user with the email exists, FALSE otherwise.
   */
  public function userExistsByMail(string $mail): bool {
    return $this->queryEntityIds('user', ['mail' => ['LIKE', $mail]]) !== [];
  }

  /**
   * Load multiple users with specified conditions.
   *
   * @param array<string, string> $conditions
   *   Conditions keyed by field names.
   *
   * @return array<int|string, \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface>
   *   A stub per matching user carrying its 'uid', keyed by ID, or an empty
   *   array when none match.
   */
  public function userLoadMultiple(array $conditions = []): array {
    return $this->queryEntityStubs('user', 'uid', $conditions);
  }

  /**
   * Return the user with a name.
   *
   * @param string $name
   *   The user name.
   *
   * @return \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface
   *   The stub of the user, carrying its 'uid'.
   *
   * @throws \RuntimeException
   *   When no user with the specified name exists.
   */
  public function userGetByName(string $name): EntityStubInterface {
    $uid = $this->queryFindNewestEntityId('user', ['name' => $name]);

    if ($uid === NULL) {
      throw new \RuntimeException(sprintf('The user "%s" does not exist.', $name));
    }

    return new EntityStub('user', NULL, ['uid' => $uid]);
  }

  /**
   * Check whether the account of a user is active.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $user
   *   The user stub, carrying its 'uid'.
   *
   * @return bool
   *   TRUE when the user exists and is not blocked, FALSE otherwise.
   */
  protected function userIsActive(EntityStubInterface $user): bool {
    $conditions = ['uid' => $this->queryGetEntityId($user, 'uid'), 'status' => 1, 'default_langcode' => 1];

    return $this->queryEntityIds('user', $conditions) !== [];
  }

  /**
   * Parse a Unix timestamp or a date into a Unix timestamp.
   *
   * @param string $datetime
   *   A Unix timestamp, or a date 'strtotime()' reads.
   *
   * @return int
   *   The Unix timestamp.
   *
   * @throws \RuntimeException
   *   When the value is neither.
   */
  protected function userParseTimestamp(string $datetime): int {
    $timestamp = is_numeric($datetime) ? (int) $datetime : strtotime($datetime);

    if ($timestamp === FALSE) {
      throw new \RuntimeException('Invalid date format.');
    }

    return $timestamp;
  }

  /**
   * Visit a page of a user.
   *
   * @param string $name
   *   The user name, or 'current' for the user logged in.
   * @param string $rel
   *   The link relationship of the page, such as 'edit-form', or 'canonical'
   *   for the profile page.
   */
  public function userVisitActionPage(string $name, string $rel = 'canonical'): void {
    if ($name === 'current') {
      $user = $this->authGetUserRegistry()->getCurrentUser();

      if (!$user instanceof EntityStubInterface) {
        throw new \RuntimeException('Current user is not logged in.');
      }

      // A stub the backend saved carries the entity; one the Drush backend
      // created carries the id as a value instead.
      $uid = $user->getId() ?? $user->getValue('uid');

      if ($uid === NULL || $uid === '' || (int) $uid === 0) {
        throw new \RuntimeException(sprintf('The current user "%s" carries no id, so the profile path cannot be built.', (string) $user->getValue('name')));
      }
    }
    else {
      $uid = $this->queryGetEntityId($this->userGetByName($name), 'uid');
    }

    $this->visitPath($this->backendFor(ContentCapabilityInterface::class)->getEntityUrl(new EntityStub('user', NULL, ['uid' => $uid]), $rel));
  }

  /**
   * Declares the prerequisites this trait asserts.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite>
   *   The prerequisites this trait declares.
   */
  protected function userPrerequisites(): array {
    return [
      Prerequisite::capability(UserCapabilityInterface::class),
    ];
  }

}
