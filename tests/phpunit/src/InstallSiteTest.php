<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the fixture site installation script.
 */
#[CoversFunction('install_site_parameters')]
#[CoversFunction('install_site_parse_database_url')]
class InstallSiteTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    require_once __DIR__ . '/../../../scripts/install-site.php';
  }

  /**
   * Tests that a database URL is parsed into connection details.
   *
   * @param string $url
   *   The database URL.
   * @param array<string, string> $expected
   *   The expected connection details.
   */
  #[DataProvider('dataProviderParseDatabaseUrl')]
  public function testParseDatabaseUrl(string $url, array $expected): void {
    $this->assertSame($expected, install_site_parse_database_url($url));
  }

  public static function dataProviderParseDatabaseUrl(): \Iterator {
    yield 'no port' => ['mysql://user:pass@db/site', ['database' => 'site', 'username' => 'user', 'password' => 'pass', 'host' => 'db', 'port' => '3306', 'prefix' => '']];
    yield 'a port and an encoded password' => ['mysql://user:p%40ss@db:3307/site', ['database' => 'site', 'username' => 'user', 'password' => 'p@ss', 'host' => 'db', 'port' => '3307', 'prefix' => '']];
    yield 'an encoded database name' => ['mysql://user:pass@db/my%2Dsite', ['database' => 'my-site', 'username' => 'user', 'password' => 'pass', 'host' => 'db', 'port' => '3306', 'prefix' => '']];
    yield 'no credentials' => ['mysql://db/site', ['database' => 'site', 'username' => '', 'password' => '', 'host' => 'db', 'port' => '3306', 'prefix' => '']];
  }

  /**
   * Tests that a URL the script cannot install into is rejected.
   *
   * @param string $url
   *   The database URL.
   */
  #[DataProvider('dataProviderParseDatabaseUrlRejects')]
  public function testParseDatabaseUrlRejects(string $url): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The database URL must look like "mysql://user:pass@host/name".');

    install_site_parse_database_url($url);
  }

  public static function dataProviderParseDatabaseUrlRejects(): \Iterator {
    yield 'another database type' => ['sqlite://db/site'];
    yield 'no database' => ['mysql://user:pass@db'];
    yield 'no host' => ['mysql:site'];
    yield 'a malformed URL' => ['mysql:///'];
  }

  public function testParametersInstallStandardIntoTheDatabase(): void {
    $database = install_site_parse_database_url('mysql://user:pass@db/site');

    $parameters = install_site_parameters($database);

    $this->assertFalse($parameters['interactive']);
    $this->assertSame(['profile' => 'standard', 'langcode' => 'en'], $parameters['parameters']);
    $this->assertIsArray($parameters['forms']);
    $settings = $parameters['forms']['install_settings_form'];
    $this->assertSame($database, $settings[$settings['driver']]);
  }

}
