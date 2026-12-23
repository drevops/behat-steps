<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Backend\Capability;

use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;

/**
 * Capability: read what a user and a role are allowed to do.
 */
interface AccessCapabilityInterface {

  /**
   * Whether a user can perform an operation on an entity.
   *
   * The site's access system answers for the stored user and entity, so a
   * change another process saved is seen.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $user
   *   The user stub. Either the saved-entity slot or a 'uid' value must be
   *   populated so the backend can resolve the account.
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $entity
   *   The stub returned from a previous 'createEntity()' call, or one that
   *   carries the entity type's id key resolving to an existing entity.
   * @param string $operation
   *   The operation: 'view', 'update' or 'delete'.
   *
   * @return bool
   *   TRUE when the user has access, FALSE otherwise.
   *
   * @throws \RuntimeException
   *   When a stub carries no id, or no user or entity has the id.
   */
  public function userHasEntityAccess(EntityStubInterface $user, EntityStubInterface $entity, string $operation): bool;

  /**
   * Whether a role has a permission.
   *
   * @param string $role
   *   The role machine name or label.
   * @param string $permission
   *   The permission machine name or label.
   *
   * @return bool
   *   TRUE when the role has the permission, FALSE otherwise. An
   *   administrator role has every permission.
   *
   * @throws \RuntimeException
   *   When the role does not exist, or the site defines no such permission.
   */
  public function roleHasPermission(string $role, string $permission): bool;

}
