<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Backend\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\Drush15\Commands;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\Backend\Experimental\ExperimentalRegistry;
use DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\RecordingDrushBackend;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the Drush 15 commands.
 */
#[CoversClass(Commands::class)]
#[Group('backends')]
#[Group('drush')]
class Drush15CommandsTest extends UnitTestCase {

  /**
   * Tests that each command receives the confirmation option it takes.
   *
   * @param string $method
   *   The backend method.
   * @param array<int, mixed> $args
   *   The arguments of the method.
   * @param string $expected_command
   *   The command the method runs.
   * @param array<string, null> $expected_options
   *   The options the command must receive.
   */
  #[DataProvider('dataProviderConfirmationOption')]
  public function testConfirmationOption(string $method, array $args, string $expected_command, array $expected_options): void {
    $backend = $this->createBackend();

    $backend->{$method}(...$args);

    $this->assertSame($expected_command, $backend->invocations[0]['command']);
    $this->assertSame($expected_options, $backend->invocations[0]['options']);
  }

  public static function dataProviderConfirmationOption(): \Iterator {
    yield 'pm:install takes yes' => ['moduleInstall', ['help'], 'pm:install', ['yes' => NULL]];
    yield 'pm:uninstall takes yes' => ['moduleUninstall', ['help'], 'pm:uninstall', ['yes' => NULL]];
    yield 'watchdog:delete takes no yes' => ['logDelete', [[7]], 'watchdog:delete', ['no-interaction' => NULL]];
  }

  /**
   * Tests that a state value is read from the bare JSON 'state:get' prints.
   *
   * @param string $output
   *   The output of 'state:get'.
   * @param mixed $expected
   *   The expected value.
   */
  #[DataProvider('dataProviderStateGet')]
  public function testStateGet(string $output, mixed $expected): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['state:get' => $output];

    $this->assertSame($expected, $backend->stateGet('my.state'));
  }

  public static function dataProviderStateGet(): \Iterator {
    yield 'a string' => ['"on"', 'on'];
    yield 'a missing state' => ['null', NULL];
    yield 'an array with a key named after the state' => ['{"my.state":"inner"}', ['my.state' => 'inner']];
  }

  public function testStateGetReturnsNullWhenTheCommandFails(): void {
    $backend = $this->createBackend();
    $backend->drushExitCode = 1;
    $backend->drushResponses = ['state:get' => '"on"'];

    $this->assertNull($backend->stateGet('my.state'));
  }

  /**
   * Tests that a module lookup returns the value the site prints.
   *
   * @param string $method
   *   The backend method.
   * @param string $output
   *   The output of 'php:eval'.
   * @param bool $expected
   *   The expected answer.
   */
  #[DataProvider('dataProviderModuleLookup')]
  public function testModuleLookup(string $method, string $output, bool $expected): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => $output];

    $this->assertSame($expected, $backend->{$method}('node'));
    $this->assertSame(['php:eval'], array_column($backend->invocations, 'command'));
    $this->assertStringContainsString("'node'", $backend->invocations[0]['arguments'][0]);
  }

  public static function dataProviderModuleLookup(): \Iterator {
    yield 'enabled' => ['moduleIsEnabled', 'true', TRUE];
    yield 'not enabled' => ['moduleIsEnabled', 'false', FALSE];
    yield 'present' => ['moduleIsPresent', 'true', TRUE];
    yield 'not present' => ['moduleIsPresent', 'false', FALSE];
  }

  public function testModuleLookupEmbedsTheNameAsLiteral(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => 'false'];
    $name = "x'); evil('";

    $backend->moduleIsEnabled($name);

    $this->assertSame([sprintf('return %s::moduleHandler()->moduleExists(%s);', \Drupal::class, var_export($name, TRUE))], $backend->invocations[0]['arguments']);
  }

  public function testModuleLookupRejectsOutputWithoutValue(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => 'Something else'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print the value of the evaluated code. Output: Something else');

    $backend->moduleIsEnabled('node');
  }

  public function testSearchIndexItemsPassesTheLimit(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => '1'];

    $backend->searchIndexItems(5);

    $this->assertSame(['php:eval'], array_column($backend->invocations, 'command'));
    $this->assertStringContainsString('->indexItems(5)', $backend->invocations[0]['arguments'][0]);
  }

  public function testSearchIndexItemsWithZeroLimitRunsNothing(): void {
    $backend = $this->createBackend();

    $backend->searchIndexItems(0);

    $this->assertSame([], $backend->invocations);
  }

  public function testSearchIndexItemsRejectsSiteWithoutActiveIndex(): void {
    $backend = $this->createBackend();
    $backend->drushResponses = ['php:eval' => '0'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No active search indexes found.');

    $backend->searchIndexItems(-1);
  }

  public function testLogDeleteLooksUpTheEntryById(): void {
    $backend = $this->createBackend();
    $backend->drushFailures = ['watchdog:delete' => 1];
    $backend->drushExitCode = 1;

    $backend->logDelete([7]);

    $this->assertSame(['watchdog:delete', 'watchdog:show'], array_column($backend->invocations, 'command'));
    $this->assertSame(['id' => '7'], $backend->invocations[1]['options']);
  }

  public function testDeleteUserThrowsTheUserCancelFailure(): void {
    $registry = new ExperimentalRegistry();
    $backend = $this->createBackend();
    $backend->setExperimentalRegistry($registry);
    $backend->drushFailures = ['user:cancel' => 1];

    try {
      $backend->deleteUser(new EntityStub('user', NULL, ['name' => 'alice', 'uid' => 7]));
      $this->fail('The "user:cancel" failure was absorbed.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('Drush command "user:cancel" exited with code 1.', $exception->getMessage());
    }

    $this->assertNotContains('entity:delete', array_column($backend->invocations, 'command'));
    $this->assertSame([], $registry->getNotices());
  }

  protected function createBackend(): RecordingDrushBackend {
    $backend = new RecordingDrushBackend('alias');
    $backend->fakeVersion = 15;

    return $backend;
  }

}
