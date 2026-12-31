<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests;

use Drupal\Component\Serialization\Yaml;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;

/**
 * Tests what the Docker Compose stack and the CI jobs expose.
 */
#[CoversNothing]
class EnvironmentConfigTest extends UnitTestCase {

  public function testStackPublishesPortsOnTheLoopbackAddressOnly(): void {
    preg_match_all('/^    ports:\n((?:      - .*\n)+)/m', $this->readFile('docker-compose.yml'), $matches);
    $ports = array_filter(explode("\n", implode('', $matches[1])));

    $this->assertNotSame([], $ports);

    foreach ($ports as $port) {
      $this->assertStringStartsWith('      - "127.0.0.1:', $port);
    }
  }

  public function testDocumentedBrowserServicePublishesOnTheLoopbackAddressOnly(): void {
    $page = $this->readFile('docs/content/installation.md');

    $this->assertStringContainsString('- "127.0.0.1::7900"', $page);
    $this->assertStringNotContainsString('- "7900"', $page);
  }

  public function testOnlyTheCliServiceReceivesTheGitHubToken(): void {
    $services = preg_split('/^(?=  \S+:$)/m', $this->readFile('docker-compose.yml')) ?: [];
    $holders = array_values(array_filter($services, static fn(string $service): bool => str_contains($service, 'GITHUB_TOKEN')));

    $this->assertCount(1, $holders);
    $this->assertStringStartsWith("  cli:\n", $holders[0]);
  }

  public function testDocumentedConfigOverrideExampleNeedsSetting(): void {
    $this->assertMatchesRegularExpression('/Settings::get\(.config_no_override_allowed., FALSE\).*HTTP_X_CONFIG_NO_OVERRIDE.\] \?\?/s', $this->readFile('docs/content/drupal-steps/config-override.md'));
  }

  /**
   * Tests the setup steps of a CI job.
   *
   * @param string $name
   *   The workflow file and the job.
   */
  #[DataProvider('dataProviderJobSetup')]
  public function testJobSetup(string $name): void {
    $scripts = array_column($this->readWorkflowJobs()[$name]['steps'], 'run');
    $script = implode("\n", $scripts);

    preg_match_all('/^.*COMPOSER_AUTH .*composer .*$/m', $script, $installs);
    $this->assertCount(1, $installs[0]);
    $this->assertStringContainsString('--no-scripts --no-plugins', $installs[0][0], 'No plugin runs while the token is set.');
    $this->assertMatchesRegularExpression('/checksum=[0-9a-f]{64} /', $script);

    $check_position = strpos($script, 'sha256sum -c -');
    $chmod_position = strpos($script, 'chmod +x /usr/local/bin/ahoy');
    $this->assertIsInt($check_position);
    $this->assertIsInt($chmod_position);
    $this->assertLessThan($chmod_position, $check_position);
  }

  public static function dataProviderJobSetup(): \Iterator {
    yield 'lint' => ['lint.yml lint'];
    yield 'test' => ['test.yml test'];
  }

  public function testJobsThatRunPackageCodeHoldNoDeploymentAccess(): void {
    $jobs = array_filter($this->readWorkflowJobs(), static fn(array $job): bool => preg_match('/\b(?:npm|npx)\b/', implode("\n", array_column($job['steps'], 'run'))) === 1);

    $this->assertSame(['release-docs.yml build', 'test.yml docs'], array_keys($jobs));

    foreach ($jobs as $name => $job) {
      $this->assertNotContains('write', $job['permissions'], $name);
      $this->assertStringNotContainsString('secrets.', Yaml::encode($job), $name);
    }
  }

  /**
   * Tests that a deployment job runs no code of the repository or a package.
   *
   * @param string $name
   *   The workflow file and the job.
   * @param string $build
   *   The job that builds the site.
   * @param string[] $actions
   *   The actions the job runs.
   */
  #[DataProvider('dataProviderDeploymentJobRunsActionsOnly')]
  public function testDeploymentJobRunsActionsOnly(string $name, string $build, array $actions): void {
    $job = $this->readWorkflowJobs()[$name];

    $this->assertSame($build, $job['needs']);
    $this->assertSame([], array_column($job['steps'], 'run'));
    $this->assertSame($actions, array_map(static fn(string $action): string => explode('@', $action)[0], array_column($job['steps'], 'uses')));
  }

  public static function dataProviderDeploymentJobRunsActionsOnly(): \Iterator {
    yield 'Netlify' => ['test.yml docs-deploy', 'docs', ['actions/download-artifact', 'nwtgck/actions-netlify']];
    yield 'GitHub Pages' => ['release-docs.yml deploy', 'build', ['actions/deploy-pages']];
  }

  /**
   * Tests that a workflow behind a required check runs on every 4.x change.
   *
   * @param string $file
   *   The workflow file.
   */
  #[DataProvider('dataProviderRequiredChecksRunOnTheMaintenanceBranch')]
  public function testRequiredChecksRunOnTheMaintenanceBranch(string $file): void {
    preg_match_all('/^  (push|pull_request):\n(?:    .*\n)*?    branches:\n((?:      - .*\n)+)/m', $this->readFile('.github/workflows/' . $file), $matches);

    $this->assertEqualsCanonicalizing(['push', 'pull_request'], $matches[1]);

    foreach ($matches[2] as $branches) {
      $this->assertStringContainsString("- main\n", $branches);
      $this->assertStringContainsString("- 4.x\n", $branches);
    }
  }

  public static function dataProviderRequiredChecksRunOnTheMaintenanceBranch(): \Iterator {
    yield 'test' => ['test.yml'];
    yield 'lint' => ['lint.yml'];
    yield 'security' => ['audit.yml'];
  }

  public function testScorecardRunsOnTheDefaultBranchOnly(): void {
    $this->assertSame("\${{ github.event_name != 'pull_request' && github.ref == 'refs/heads/main' }}", $this->readWorkflowJobs()['audit.yml audit']['if']);
  }

  /**
   * Tests which tags publish the documentation.
   *
   * @param string $tag
   *   The pushed tag.
   * @param string[] $tags
   *   The tags of the repository.
   * @param string $input
   *   The version typed in a manual run.
   * @param string $expected
   *   The output of the check.
   */
  #[DataProvider('dataProviderReleaseDocsCheck')]
  public function testReleaseDocsCheck(string $tag, array $tags, string $input, string $expected): void {
    $refs = implode(' ', array_map(static fn(string $name): string => escapeshellarg('refs/tags/' . $name), $tags));
    $process = $this->runReleaseDocsCheck(sprintf("gh() { printf '%%s\\n' %s; }", $refs), $tag, $input);

    $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
    $this->assertStringEndsWith('publish=' . $expected . "\n", $process->getOutput());
  }

  public static function dataProviderReleaseDocsCheck(): \Iterator {
    yield 'latest major' => ['5.0.0', ['3.14.4', '4.4.0', '5.0.0'], '', 'true'];
    yield 'older major' => ['4.4.1', ['4.4.0', '4.4.1', '5.0.0'], '', 'false'];
    yield 'pre-release of an older major' => ['4.5.0-rc1', ['4.5.0-rc1', '5.0.0'], '', 'false'];
    yield 'older major before the newer one is released' => ['4.4.1', ['3.14.4', '4.4.0', '4.4.1'], '', 'true'];
    yield 'older major after a pre-release of the newer one' => ['4.4.1', ['4.4.1', '5.0.0-rc1'], '', 'true'];
    yield 'pre-release of the latest major' => ['5.0.0-rc1', ['4.4.0', '5.0.0-rc1'], '', 'true'];
    yield 'majors compare as numbers' => ['9.1.0', ['10.0.0', '9.1.0'], '', 'false'];
    yield 'newer major listed first' => ['10.0.0', ['10.0.0', '9.1.0'], '', 'true'];
    yield 'tag that is not a version' => ['docs-preview', ['5.0.0', 'docs-preview'], '', 'true'];
    yield 'manual run from an older major' => ['main', ['4.4.1', '5.0.0'], '4.4.1', 'true'];
  }

  public function testReleaseDocsCheckFailsWithoutTheTags(): void {
    $process = $this->runReleaseDocsCheck('gh() { return 1; }', '4.4.1', '');

    $this->assertNotSame(0, $process->getExitCode());
    $this->assertStringNotContainsString('publish=', $process->getOutput());
  }

  public function testReleaseDocsBuildWaitsForTheCheck(): void {
    $build = $this->readWorkflowJobs()['release-docs.yml build'];

    $this->assertSame('check', $build['needs']);
    $this->assertSame("needs.check.outputs.publish == 'true'", $build['if']);
  }

  /**
   * Tests that the 3.x to 4.0 migration fetches its files from '4.x'.
   *
   * @param string $file
   *   The file that names the URLs.
   */
  #[DataProvider('dataProviderMigrationFetchesFromTheMaintenanceBranch')]
  public function testMigrationFetchesFromTheMaintenanceBranch(string $file): void {
    preg_match_all('~raw\.githubusercontent\.com/drevops/behat-steps/([^/]+)/~', $this->readFile($file), $matches);

    $this->assertSame(['4.x'], array_unique($matches[1]));
  }

  public static function dataProviderMigrationFetchesFromTheMaintenanceBranch(): \Iterator {
    yield 'skill' => ['.claude/skills/migrate-behat-steps/SKILL.md'];
    yield 'page' => ['docs/content/migrating.md'];
  }

  public function testReleaseAgeCoversLockFileMaintenance(): void {
    $config = json_decode($this->readFile('renovate.json'), TRUE, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('7 days', $config['minimumReleaseAge']);
    $this->assertTrue($config['minimumReleaseAgePackageManagerSync']);
    $this->assertTrue($config['lockFileMaintenance']['enabled']);
    $this->assertArrayNotHasKey('minimumReleaseAge', $config['lockFileMaintenance']);
    $this->assertSame([], array_column($config['packageRules'], 'minimumReleaseAge'));
  }

  /**
   * Runs the script of the 'check' job of the docs release.
   *
   * @param string $gh
   *   The shell function that stands in for the GitHub CLI.
   * @param string $tag
   *   The pushed tag.
   * @param string $input
   *   The version typed in a manual run.
   */
  protected function runReleaseDocsCheck(string $gh, string $tag, string $input): Process {
    $script = $this->readWorkflowJobs()['release-docs.yml check']['steps'][0]['run'];
    $process = new Process(['bash', '-e', '-c', $gh . "\n" . $script], NULL, [
      'GITHUB_OUTPUT' => '/dev/stdout',
      'GITHUB_REPOSITORY' => 'drevops/behat-steps',
      'INPUTS_VERSION' => $input,
      'REF_NAME' => $tag,
    ]);
    $process->run();

    return $process;
  }

  /**
   * Reads the jobs of every workflow, keyed by workflow file and job.
   *
   * @return array<string, array<string, mixed>>
   *   The jobs.
   */
  protected function readWorkflowJobs(): array {
    $jobs = [];

    foreach (glob(dirname(__DIR__, 3) . '/.github/workflows/*.yml') ?: [] as $file) {
      foreach (Yaml::decode((string) file_get_contents($file))['jobs'] as $id => $job) {
        $jobs[basename($file) . ' ' . $id] = $job;
      }
    }

    return $jobs;
  }

  /**
   * Reads a file of the repository.
   */
  protected function readFile(string $file): string {
    return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $file);
  }

}
