<?php

/**
 * @file
 * Fixture site installation.
 *
 * Installs Drupal's Standard profile into the fixture site's database through
 * core's own installer. 'dr install' takes no database, so it cannot install
 * into MariaDB.
 *
 * The installer keeps global state, so scripts/provision.php runs this script
 * as a process of its own.
 *
 * Usage:
 *   php scripts/install-site.php <web-root> <database-url>
 */

declare(strict_types=1);

// @codeCoverageIgnoreStart
if (basename((string) $_SERVER['SCRIPT_FILENAME']) === 'install-site.php') {
  $arguments = array_slice((array) $_SERVER['argv'], 1);

  if (count($arguments) !== 2) {
    fwrite(STDERR, 'Usage: php scripts/install-site.php <web-root> <database-url>' . PHP_EOL);
    exit(1);
  }

  install_site((string) $arguments[0], (string) $arguments[1]);
}

// @codeCoverageIgnoreEnd

/**
 * Installs the site into an emptied database.
 *
 * @param string $web_root
 *   Absolute path to the docroot.
 * @param string $database_url
 *   The database URL, such as 'mysql://user:pass@host/name'.
 *
 * @throws \RuntimeException
 *   When the settings file cannot be created.
 *
 * @codeCoverageIgnore
 */
function install_site(string $web_root, string $database_url): void {
  $database = install_site_parse_database_url($database_url);

  install_site_empty_database($database);

  chdir($web_root);

  if (!copy('sites/default/default.settings.php', 'sites/default/settings.php')) {
    throw new \RuntimeException('Unable to create sites/default/settings.php');
  }

  $class_loader = require $web_root . '/autoload.php';

  require_once $web_root . '/core/includes/install.core.inc';

  install_drupal($class_loader, install_site_parameters($database));

  echo '    Installed the site.' . PHP_EOL;
}

/**
 * Parses a database URL into the connection details Drupal takes.
 *
 * @param string $url
 *   The database URL.
 *
 * @return array{database: string, username: string, password: string, host: string, port: string, prefix: string}
 *   The connection details.
 *
 * @throws \InvalidArgumentException
 *   When the URL is not a MySQL URL naming a host and a database.
 */
function install_site_parse_database_url(string $url): array {
  $parts = parse_url($url);
  $database = is_array($parts) ? rawurldecode(trim($parts['path'] ?? '', '/')) : '';

  if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'mysql' || !isset($parts['host']) || $database === '') {
    throw new \InvalidArgumentException('The database URL must look like "mysql://user:pass@host/name".');
  }

  return [
    'database' => $database,
    'username' => rawurldecode($parts['user'] ?? ''),
    'password' => rawurldecode($parts['pass'] ?? ''),
    'host' => $parts['host'],
    'port' => (string) ($parts['port'] ?? 3306),
    'prefix' => '',
  ];
}

/**
 * Builds the settings for a non-interactive installation.
 *
 * @param array{database: string, username: string, password: string, host: string, port: string, prefix: string} $database
 *   The connection details.
 *
 * @return array<string, mixed>
 *   The settings 'install_drupal()' takes.
 */
function install_site_parameters(array $database): array {
  $driver = 'Drupal\mysql\Driver\Database\mysql';

  return [
    'interactive' => FALSE,
    'site_path' => 'sites/default',
    'parameters' => ['profile' => 'standard', 'langcode' => 'en'],
    'forms' => [
      'install_settings_form' => ['driver' => $driver, $driver => $database],
      'install_configure_form' => [
        'site_name' => 'Fixture site',
        'site_mail' => 'admin@example.com',
        'account' => [
          'name' => 'admin',
          'mail' => 'admin@example.com',
          'pass' => ['pass1' => 'admin', 'pass2' => 'admin'],
        ],
        // A programmatic form submission unchecks a checkbox with NULL.
        'enable_update_status_module' => NULL,
        'enable_update_status_emails' => NULL,
      ],
    ],
  ];
}

/**
 * Drops every table of the database.
 *
 * The installer rejects a database that already holds a site.
 *
 * @param array{database: string, username: string, password: string, host: string, port: string, prefix: string} $database
 *   The connection details.
 *
 * @codeCoverageIgnore
 */
function install_site_empty_database(array $database): void {
  $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', $database['host'], $database['port'], $database['database']);
  $connection = new \PDO($dsn, $database['username'], $database['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
  $statement = $connection->query('SHOW TABLES');
  $tables = $statement === FALSE ? [] : $statement->fetchAll(\PDO::FETCH_COLUMN);

  foreach ($tables as $table) {
    $connection->exec(sprintf('DROP TABLE `%s`', str_replace('`', '``', (string) $table)));
  }
}
