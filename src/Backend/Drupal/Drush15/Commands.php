<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Backend\Drupal\Drush15;

use DrevOps\BehatSteps\Backend\Drupal\Drush\Commands as BaseCommands;
use DrevOps\BehatSteps\Backend\Drupal\Drush\DrushResult;
use DrevOps\BehatSteps\Backend\Drupal\Drush14\Commands as Drush14Commands;
use DrevOps\BehatSteps\Backend\Entity\EntityStubInterface;

/**
 * The Drush commands of Drush 15.
 *
 * Drush 15 adds its commands to Drupal's 'dr'. An operation neither of them
 * has a command for runs through 'php:eval'.
 */
class Commands extends Drush14Commands {

  /**
   * The commands that take a 'yes' option.
   *
   * @var array<int, string>
   */
  protected const array CONFIRMABLE_COMMANDS = ['pm:install', 'pm:uninstall'];

  /**
   * {@inheritdoc}
   *
   * 'state:get' prints the bare value, so an array that holds a key named
   * after the state is returned whole.
   */
  public function stateGet(string $name): mixed {
    $result = $this->drushResult('state:get', [$name], ['format' => 'json']);

    return $result->exitCode === 0 ? json_decode(trim($result->output), TRUE) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function moduleIsEnabled(string $module_name): bool {
    return $this->evaluate(sprintf('return %s::moduleHandler()->moduleExists(%s);', \Drupal::class, var_export($module_name, TRUE))) === TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function moduleIsPresent(string $module_name): bool {
    return $this->evaluate(sprintf('return array_key_exists(%s, %s::service("extension.list.module")->getList());', var_export($module_name, TRUE), \Drupal::class)) === TRUE;
  }

  /**
   * {@inheritdoc}
   *
   * 'user:cancel' is the only command run, so its failure on an account that
   * exists is thrown.
   */
  protected function cancelUser(EntityStubInterface $stub, array $arguments, array $lookup): void {
    BaseCommands::cancelUser($stub, $arguments, $lookup);
  }

  /**
   * {@inheritdoc}
   */
  protected function logEntryExists(int|string $id): bool {
    return $this->drushResult('watchdog:show', [], ['id' => (string) $id])->exitCode === 0;
  }

  /**
   * {@inheritdoc}
   */
  protected function drush(string $command, array $arguments = [], array $options = []): string {
    return parent::drush($command, $arguments, $this->mapOptions($command, $options));
  }

  /**
   * {@inheritdoc}
   */
  protected function drushResult(string $command, array $arguments = [], array $options = []): DrushResult {
    return parent::drushResult($command, $arguments, $this->mapOptions($command, $options));
  }

  /**
   * Maps the 'yes' option to the one a command takes.
   *
   * @param string $command
   *   The Drush command the options are for.
   * @param array<string, string|bool|null> $options
   *   The options keyed by name.
   *
   * @return array<string, string|bool|null>
   *   The options, with 'no-interaction' in place of 'yes' for a command that
   *   does not take 'yes'.
   */
  protected function mapOptions(string $command, array $options): array {
    if (!array_key_exists('yes', $options) || in_array($command, static::CONFIRMABLE_COMMANDS, TRUE)) {
      return $options;
    }

    unset($options['yes']);

    return ['no-interaction' => NULL] + $options;
  }

}
