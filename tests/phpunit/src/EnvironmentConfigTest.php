<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests;

use Drupal\Component\Serialization\Yaml;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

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

  public function testReleaseAgeCoversLockFileMaintenance(): void {
    $config = json_decode($this->readFile('renovate.json'), TRUE, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('7 days', $config['minimumReleaseAge']);
    $this->assertTrue($config['minimumReleaseAgePackageManagerSync']);
    $this->assertTrue($config['lockFileMaintenance']['enabled']);
    $this->assertArrayNotHasKey('minimumReleaseAge', $config['lockFileMaintenance']);
    $this->assertSame([], array_column($config['packageRules'], 'minimumReleaseAge'));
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
