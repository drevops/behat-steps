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
   * @param string $job
   *   The job.
   */
  #[DataProvider('dataProviderJobSetup')]
  public function testJobSetup(string $job): void {
    $scripts = array_column(Yaml::decode($this->readFile('.github/workflows/test.yml'))['jobs'][$job]['steps'], 'run');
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
    yield 'lint' => ['lint'];
    yield 'test' => ['test'];
  }

  /**
   * Reads a file of the repository.
   */
  protected function readFile(string $file): string {
    return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $file);
  }

}
