<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Backend\Drupal;

use DrevOps\BehatSteps\Backend\Drupal\Drush\Commands;
use DrevOps\BehatSteps\Backend\Drupal\Drush15\Commands as Drush15Commands;
use DrevOps\BehatSteps\Backend\Drupal\DrushBackend;
use DrevOps\BehatSteps\Backend\Exception\BootstrapException;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that 'DrushBackend' runs Drush 15 through Drupal's 'dr'.
 */
#[CoversClass(DrushBackend::class)]
#[Group('backends')]
#[Group('drush')]
class DrushBackendDoctorTest extends UnitTestCase {

  /**
   * The body of the 'drush' binary Drush 15 installs.
   */
  protected const string DRUSH_STUB = 'echo "Instead of calling drush, call dr. See https://example.com/drush-15" >&2; exit 1';

  /**
   * The body of a binary that prints each argument on its own line.
   */
  protected const string PRINT_ARGUMENTS = 'printf "%s\n" "$@"';

  /**
   * Tests the command line each binary receives.
   *
   * @param string $binary
   *   The file name of the configured binary.
   * @param string $drush
   *   The body of the 'drush' binary.
   * @param string $global_options
   *   The global options of the backend.
   * @param array<int, string> $expected
   *   The arguments the binary that runs the command must receive.
   */
  #[DataProvider('dataProviderCommandLine')]
  public function testCommandLine(string $binary, string $drush, string $global_options, array $expected): void {
    $root = $this->createProject($drush, static::PRINT_ARGUMENTS);
    $backend = new DrushBackend(NULL, $root, $root . '/bin/' . $binary);
    $backend->setArguments($global_options);

    $output = $backend->drush('config:get', ['system.site'], ['format' => 'json']);

    $expected = array_map(static fn(string $argument): string => str_replace('{root}', (string) realpath($root), $argument), $expected);
    $this->assertSame($expected, explode("\n", trim($output)));
  }

  public static function dataProviderCommandLine(): \Iterator {
    $tail = ['config:get', 'system.site'];

    yield 'drush keeps the root and the uri' => ['drush', static::PRINT_ARGUMENTS, '--uri=http://site', ['--root={root}', '--format=json', '--no-ansi', '--uri=http://site', ...$tail]];
    yield 'the Drush 15 binary hands over to dr' => ['drush', static::DRUSH_STUB, '', ['--format=json', '--no-ansi', ...$tail]];
    yield 'dr is run directly' => ['dr', static::DRUSH_STUB, '', ['--format=json', '--no-ansi', ...$tail]];
    yield 'uri with a value' => ['dr', static::DRUSH_STUB, '--uri=http://site', ['--format=json', '--no-ansi', '--url=http://site', ...$tail]];
    yield 'uri and its value apart' => ['dr', static::DRUSH_STUB, '--uri http://site', ['--format=json', '--no-ansi', '--url', 'http://site', ...$tail]];
    yield 'the short uri option' => ['dr', static::DRUSH_STUB, '-l http://site', ['--format=json', '--no-ansi', '--url', 'http://site', ...$tail]];
    yield 'another option stays' => ['dr', static::DRUSH_STUB, '--uri-other=1 -v', ['--format=json', '--no-ansi', '--uri-other=1', '-v', ...$tail]];
  }

  /**
   * Tests that the binary which runs a command receives its standard input.
   *
   * @param string $drush
   *   The body of the 'drush' binary.
   */
  #[DataProvider('dataProviderStandardInput')]
  public function testStandardInput(string $drush): void {
    $root = $this->createProject($drush, 'cat');
    $backend = new DrushBackend(NULL, $root, $root . '/bin/drush');

    $this->assertSame('a "secret"', $backend->drushResultWithInput('a "secret"', 'php:eval', ['return 1;'])->output);
    $this->assertSame('', $backend->drushResult('php:eval', ['return 1;'])->output);
  }

  public static function dataProviderStandardInput(): \Iterator {
    yield 'drush' => ['cat'];
    yield 'dr after the switch' => [static::DRUSH_STUB];
  }

  public function testBackendKeepsRunningDrAfterTheSwitch(): void {
    $root = $this->createProject(static::DRUSH_STUB, static::PRINT_ARGUMENTS);
    $backend = new DrushBackend(NULL, $root, $root . '/bin/drush');

    $backend->drush('cache:rebuild');

    $this->assertSame($root . '/bin/dr', $backend->binary);
  }

  public function testBareDrushRunsTheDrBesideIt(): void {
    $root = $this->createProject(static::DRUSH_STUB, static::PRINT_ARGUMENTS);
    $other = $this->writeFixture('other/dr', "#!/bin/sh\nexit 4\n");
    chmod($other, 0755);
    $path = (string) getenv('PATH');
    putenv('PATH=' . dirname($other) . ':' . $root . '/bin:' . $path);

    try {
      $backend = new DrushBackend(NULL, $root, 'drush');
      // The constructor prefers the Drush of the project to the PATH.
      $backend->binary = 'drush';
      $result = $backend->drushResult('cache:rebuild');
    }
    finally {
      putenv('PATH=' . $path);
    }

    $this->assertSame(0, $result->exitCode);
    $this->assertSame($root . '/bin/dr', $backend->binary);
  }

  /**
   * Tests that a command Drush itself failed is not run again through 'dr'.
   *
   * @param string $drush
   *   The body of the 'drush' binary.
   */
  #[DataProvider('dataProviderFailureOfDrushStaysOnDrush')]
  public function testFailureOfDrushStaysOnDrush(string $drush): void {
    $root = $this->createProject($drush, static::PRINT_ARGUMENTS);
    $backend = new DrushBackend(NULL, $root, $root . '/bin/drush');

    $this->assertSame(3, $backend->drushResult('status')->exitCode);
    $this->assertSame($root . '/bin/drush', $backend->binary);
  }

  public static function dataProviderFailureOfDrushStaysOnDrush(): \Iterator {
    yield 'no notice' => ['echo "Command failed." >&2; exit 3'];
    yield 'the notice inside an error' => ['echo "Error: Instead of calling drush, call dr." >&2; exit 3'];
    yield 'the notice beside output' => ['echo "Output"; echo "Instead of calling drush, call dr." >&2; exit 3'];
  }

  public function testMissingDrIsReported(): void {
    $root = $this->createProject(static::DRUSH_STUB, NULL);
    $backend = new DrushBackend(NULL, $root, $root . '/bin/drush');

    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessage(sprintf('Drush 15 and later run through Drupal\'s "dr", and "%s/bin/dr" does not exist.', $root));

    $backend->drush('status');
  }

  public function testAliasIsRejected(): void {
    $root = $this->createProject(static::DRUSH_STUB, static::PRINT_ARGUMENTS);
    $backend = new DrushBackend('self', NULL, $root . '/bin/drush');

    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessage('Drush 15 and later have no site aliases, so the alias "self" cannot be used. Set the "drush.root" option in place of "drush.alias".');

    $backend->drush('status');
  }

  /**
   * Tests that the version is read through the binary that runs Drush.
   *
   * @param string $binary
   *   The file name of the configured binary.
   * @param string $drush
   *   The body of the 'drush' binary.
   * @param int $expected_version
   *   The expected major.
   * @param class-string $expected_commands
   *   The expected commands class.
   */
  #[DataProvider('dataProviderVersion')]
  public function testVersion(string $binary, string $drush, int $expected_version, string $expected_commands): void {
    $root = $this->createProject($drush, 'case "$*" in *php:eval*) echo "\"15.0.1\"";; *) exit 1;; esac');
    $backend = new DrushBackend(NULL, $root, $root . '/bin/' . $binary);

    $this->assertSame($expected_version, $backend->getDrushVersion());
    $this->assertSame($expected_commands, $backend->getCommands()::class);
  }

  public static function dataProviderVersion(): \Iterator {
    yield 'drush' => ['drush', 'echo "{\"drush-version\":\"13.8.1\"}"', 13, Commands::class];
    yield 'the Drush 15 binary' => ['drush', static::DRUSH_STUB, 15, Drush15Commands::class];
    yield 'dr' => ['dr', static::DRUSH_STUB, 15, Drush15Commands::class];
  }

  public function testVersionFailureOfDrushIsThrown(): void {
    $root = $this->createProject('exit 1', static::PRINT_ARGUMENTS);
    $backend = new DrushBackend(NULL, $root, $root . '/bin/drush');

    $this->expectException(\RuntimeException::class);

    $backend->getDrushVersion();
  }

  public function testVersionRejectsOutputOfDrWithoutVersion(): void {
    $root = $this->createProject(static::DRUSH_STUB, 'echo null');
    $backend = new DrushBackend(NULL, $root, $root . '/bin/dr');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Drush did not print its version. Output: null');

    $backend->getDrushVersion();
  }

  /**
   * Creates a project directory holding the 2 binaries.
   *
   * @param string $drush
   *   The shell code of 'bin/drush'.
   * @param string|null $dr
   *   The shell code of 'bin/dr', or NULL to leave it out.
   *
   * @return string
   *   The path to the directory.
   */
  protected function createProject(string $drush, ?string $dr): string {
    $path = $this->writeFixture('bin/drush', "#!/bin/sh\n" . $drush . "\n");
    chmod($path, 0755);

    if ($dr !== NULL) {
      chmod($this->writeFixture('bin/dr', "#!/bin/sh\n" . $dr . "\n"), 0755);
    }

    return dirname($path, 2);
  }

}
