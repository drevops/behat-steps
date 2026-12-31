<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Backend\Drupal\Drush14;

use DrevOps\BehatSteps\Backend\Drupal\Drush\Commands as BaseCommands;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;

/**
 * The Drush commands of Drush 14.
 */
class Commands extends BaseCommands {

  /**
   * The ID of the experimental notice 'cancelUser()' records.
   */
  public const string USER_DELETE_NOTICE = 'drush14.user-delete';

  /**
   * {@inheritdoc}
   *
   * Every enabled index indexes up to the limit, as 'search-api:index' does.
   * That command logs at a level Drush 14 does not have, so it fails.
   */
  public function searchIndexItems(int $limit): void {
    if ($limit === 0) {
      return;
    }

    $code = '$indexes = %s::entityTypeManager()->getStorage("search_api_index")->loadByProperties(["status" => TRUE]);'
      . ' foreach ($indexes as $index) { $index->indexItems(%d); }'
      . ' return count($indexes);';

    if ($this->evaluate(sprintf($code, \Drupal::class, $limit)) === 0) {
      throw new \RuntimeException('No active search indexes found.');
    }
  }

  /**
   * {@inheritdoc}
   *
   * 'user:cancel' can fail on an account that exists, so a failure falls back
   * to 'entity:delete', which deletes the account and, through Drupal's own
   * predelete hooks, its nodes. The fallback is experimental, so in strict
   * mode the 'user:cancel' failure is thrown instead.
   */
  protected function cancelUser(EntityStubInterface $stub, array $arguments, array $lookup): void {
    try {
      parent::cancelUser($stub, $arguments, $lookup);
    }
    catch (\RuntimeException $exception) {
      $this->experimentalFallback(static::USER_DELETE_NOTICE, 'Drush 14 "user:cancel" failed on an existing account, so the account was deleted with "entity:delete" instead.', $exception);

      $this->drush('entity:delete', ['user', $this->resolveUserId($stub)], ['yes' => NULL]);
    }
  }

  /**
   * Resolves the id of a user stub, reading it from Drush for a name.
   *
   * 'entity:delete' with no id deletes every entity of the type, so only a
   * positive integer id is returned.
   *
   * @param \DrevOps\BehatSteps\Backend\Entity\EntityStubInterface $stub
   *   The user stub.
   *
   * @return string
   *   The user id.
   *
   * @throws \RuntimeException
   *   When the stub or Drush gives no positive integer id for the account.
   */
  protected function resolveUserId(EntityStubInterface $stub): string {
    [$key, $value] = $this->resolveUserIdentifier($stub);
    $uid = $key === 'uid' ? $value : ($this->readUserInformation($stub)['uid'] ?? NULL);

    if (!is_scalar($uid) || preg_match('/^[1-9]\d*$/', (string) $uid) !== 1) {
      throw new \RuntimeException(sprintf('Cannot delete the user "%s" with "entity:delete": "%s" is not a user id.', $value, is_scalar($uid) ? (string) $uid : get_debug_type($uid)));
    }

    return (string) $uid;
  }

  /**
   * {@inheritdoc}
   *
   * Drush 14 has no 'no-browser' option and never opens a browser.
   */
  protected function getOneTimeLoginOptions(EntityStubInterface $stub): array {
    [$key, $value] = $this->resolveUserIdentifier($stub);

    return [$key => $value];
  }

  /**
   * {@inheritdoc}
   *
   * Drush 14 names the option that prints whole messages 'full', and has no
   * 'extended' option.
   */
  protected function getLogReadOptions(int $count): array {
    return ['format' => 'json', 'count' => (string) $count, 'full' => NULL];
  }

  /**
   * {@inheritdoc}
   *
   * Drush 14 prints only a success message, such as "Created a new user with
   * uid 123", where earlier majors print the account's information.
   */
  protected function parseUserId(string $info): ?int {
    if (preg_match('/Created a new user with uid (\d+)/', $info, $matches) === 1) {
      return (int) $matches[1];
    }

    return parent::parseUserId($info);
  }

  /**
   * Evaluates PHP code on the site and returns the value it returns.
   *
   * @param string $code
   *   The code to evaluate. A value is embedded only as a PHP literal, such as
   *   'var_export()' prints.
   *
   * @return mixed
   *   The value, decoded from JSON.
   *
   * @throws \RuntimeException
   *   When the command exits with a non-zero status or prints no JSON.
   */
  protected function evaluate(string $code): mixed {
    $output = trim($this->drushChecked('php:eval', [$code], ['format' => 'json'])->output);
    $value = json_decode($output, TRUE);

    if ($value === NULL) {
      throw new \RuntimeException(sprintf('Drush did not print the value of the evaluated code. Output: %s', $output));
    }

    return $value;
  }

}
