<?php

/**
 * @file
 * Merge coverage files from subprocess Behat runs with the main coverage file.
 *
 * Usage:
 * php merge-coverage.php [coverage_root_path].
 *
 * Where coverage_root_path is the optional path to the coverage root directory.
 * Defaults to '/app/.logs/coverage'.
 *
 * The merged coverage is written to 'behat_cli/phpcov.php' under the
 * coverage root, and the Cobertura and HTML reports generated from it go to
 * 'behat_cli/' as well.
 */

declare(strict_types=1);

use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Report\Cobertura;
use SebastianBergmann\CodeCoverage\Report\Html\Facade;

// The fixture site's php-code-coverage serialized the coverage files, and
// they unserialize only against that installation. The fixture's autoloader
// is therefore preferred over the project's own.
$autoloader = __DIR__ . '/../build/vendor/autoload.php';

if (!file_exists($autoloader)) {
  $autoloader = __DIR__ . '/../vendor/autoload.php';
}

require_once $autoloader;

define('COVERAGE_ROOT_PATH', $argv[1] ?? '/app/.logs/coverage');

define('SOURCE_MAIN_COVERAGE_FILE', COVERAGE_ROOT_PATH . '/behat/phpcov.php');
define('SOURCE_SUBPROCESS_COVERAGE_DIR', COVERAGE_ROOT_PATH . '/behat_cli/phpcov');

define('OUTPUT_MERGED_COVERAGE_FILE', COVERAGE_ROOT_PATH . '/behat_cli/phpcov.php');
define('OUTPUT_COBERTURA_REPORT_FILE', COVERAGE_ROOT_PATH . '/behat_cli/cobertura.xml');
define('OUTPUT_HTML_REPORT_DIR', COVERAGE_ROOT_PATH . '/behat_cli/.coverage-html');

if (!file_exists(SOURCE_MAIN_COVERAGE_FILE)) {
  echo sprintf('Main coverage file not found: %s%s', SOURCE_MAIN_COVERAGE_FILE, PHP_EOL);
  exit(1);
}

try {
  $main_coverage = @include SOURCE_MAIN_COVERAGE_FILE;
}
catch (\Throwable $exception) {
  echo 'Error loading main Behat coverage file: ' . $exception->getMessage() . PHP_EOL;
  echo 'Skipping coverage merge.' . PHP_EOL;
  exit(0);
}

if (!$main_coverage instanceof CodeCoverage) {
  echo 'Invalid main Behat coverage file format or unserialization failed.' . PHP_EOL;
  echo 'This may be due to version incompatibility. Skipping coverage merge.' . PHP_EOL;
  exit(0);
}

/**
 * Load the coverage object from a subprocess coverage file.
 *
 * PHP keeps every string literal of an included file in memory until the
 * script ends, and each file holds its whole coverage as 1 literal. The literal
 * is therefore read as text. A file in another format is included.
 *
 * @param string $file
 *   Path to a file written by the PHP report of php-code-coverage.
 *
 * @return mixed
 *   The unserialized value.
 */
function load_subprocess_coverage(string $file): mixed {
  $marker = 'END_OF_COVERAGE_SERIALIZATION';
  $parts = explode($marker, (string) file_get_contents($file));

  if (count($parts) !== 3) {
    return include $file;
  }

  // The quote and the line break that end the opening marker's line, and the
  // line break before the closing marker, are not part of the value.
  return unserialize(trim($parts[1], "'\r\n"));
}

$subprocess_files = [];

if (is_dir(SOURCE_SUBPROCESS_COVERAGE_DIR)) {
  $subprocess_files = glob(SOURCE_SUBPROCESS_COVERAGE_DIR . '/*.php');
}

if (empty($subprocess_files)) {
  echo 'No subprocess coverage files found, skipping merge.' . PHP_EOL;
  exit(0);
}

echo 'Merging ' . count($subprocess_files) . ' subprocess coverage files...' . PHP_EOL;

foreach ($subprocess_files as $file) {
  try {
    $subprocess_coverage = load_subprocess_coverage($file);

    if ($subprocess_coverage instanceof CodeCoverage) {
      $main_coverage->merge($subprocess_coverage);
      echo '  Merged: ' . basename($file) . PHP_EOL;
    }
  }
  catch (\Exception $exception) {
    echo '  Error merging ' . basename($file) . ': ' . $exception->getMessage() . PHP_EOL;
  }
}

$output_dir = dirname(OUTPUT_MERGED_COVERAGE_FILE);

if (!is_dir($output_dir)) {
  mkdir($output_dir, 0755, TRUE);
}

file_put_contents(OUTPUT_MERGED_COVERAGE_FILE, '<?php' . PHP_EOL . 'return \\unserialize(' . var_export(serialize($main_coverage), TRUE) . ');' . PHP_EOL);

echo sprintf('Coverage merged and saved to: %s%s', OUTPUT_MERGED_COVERAGE_FILE, PHP_EOL);

$cobertura_report = new Cobertura();
file_put_contents(OUTPUT_COBERTURA_REPORT_FILE, $cobertura_report->process($main_coverage));
echo sprintf('Cobertura report generated: %s%s', OUTPUT_COBERTURA_REPORT_FILE, PHP_EOL);

$html_report = new Facade();
$html_report->process($main_coverage, OUTPUT_HTML_REPORT_DIR);
echo sprintf('HTML report generated: %s%s', OUTPUT_HTML_REPORT_DIR, PHP_EOL);
