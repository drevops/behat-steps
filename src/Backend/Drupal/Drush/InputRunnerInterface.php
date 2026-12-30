<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Backend\Drupal\Drush;

/**
 * Runs a Drush command that reads its standard input.
 */
interface InputRunnerInterface {

  /**
   * Executes a Drush command without failing on a non-zero exit.
   *
   * @param string $input
   *   The text the command reads from its standard input. It appears in no
   *   argument of the process.
   * @param string $command
   *   The Drush command to execute.
   * @param array<int, string> $arguments
   *   Positional arguments to pass to Drush.
   * @param array<string, string|bool|null> $options
   *   Options to pass to Drush.
   *
   * @return \DrevOps\BehatSteps\Backend\Drupal\Drush\DrushResult
   *   The exit code together with the captured stdout and stderr.
   */
  public function drushResultWithInput(string $input, string $command, array $arguments = [], array $options = []): DrushResult;

}
