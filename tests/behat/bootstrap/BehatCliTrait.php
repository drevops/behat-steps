<?php

/**
 * @file
 * Trait to test Behat script by using Behat cli.
 *
 * phpcs:disable Drupal.Commenting.DocComment.MissingShort
 */

declare(strict_types=1);

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Exception\AssertionException;

/**
 * Additional shortcut steps for BehatCliContext.
 */
trait BehatCliTrait {

  /**
   * The tag naming the traits the generated context composes.
   */
  protected const string BEHAT_CLI_TRAIT_TAG = 'test-trait';

  /**
   * Traits every generated context composes, on top of the ones under test.
   *
   * @var array<int, string>
   */
  protected const array BEHAT_CLI_BASELINE_TRAITS = [
    'Web\\PathTrait',
    'Drupal\\ContentTrait',
    'Drupal\\UserTrait',
  ];

  /**
   * Traits the generated class composes whatever the tag names.
   *
   * @var array<int, string>
   */
  protected const array BEHAT_CLI_INHERENT_TRAITS = ['Helper\\Drupal\\AuthTrait', 'Helper\\Drupal\\StaticCacheTrait'];

  /**
   * Base URL of the fixture site.
   */
  protected const string BEHAT_CLI_BASE_URL = 'http://nginx:8080';

  /**
   * Message selectors every generated configuration declares.
   *
   * The message steps appear as setup throughout the generated scenarios, and
   * they have no default selector of their own.
   */
  protected const string BEHAT_CLI_MESSAGE_SELECTORS = "'message' => ['selectors' => ['default' => '.messages', 'error' => '.messages.messages--error', 'success' => '.messages.messages--status', 'warning' => '.messages.messages--warning']],";

  /**
   * Backend list the generated extension configuration declares.
   *
   * @var array<int, string>
   */
  protected array $behatCliConfiguredBackends = ['drupal', 'blackbox'];

  /**
   * Body of the 'steps' section the generated configuration declares.
   */
  protected string $behatCliStepsConfig = '';

  /**
   * Arguments the generated configuration passes to 'FeatureContext'.
   */
  protected string $behatCliContextArguments = '';

  /**
   * Top-level extension options the generated configuration declares.
   */
  protected string $behatCliExtensionOptions = '';

  /**
   * Base URL the generated configuration declares.
   */
  protected string $behatCliBaseUrl = self::BEHAT_CLI_BASE_URL;

  /**
   * JavaScript session the generated configuration declares.
   */
  protected string $behatCliJavascriptSession = 'selenium2';

  #[BeforeScenario]
  public function behatCliBeforeScenario(BeforeScenarioScope $scope): void {
    $this->behatCliConfiguredBackends = ['drupal', 'blackbox'];
    $this->behatCliStepsConfig = '';
    $this->behatCliContextArguments = '';
    $this->behatCliExtensionOptions = '';
    $this->behatCliBaseUrl = self::BEHAT_CLI_BASE_URL;
    $this->behatCliJavascriptSession = 'selenium2';
    $this->behatCliCopyFixtures();

    $traits = [];

    // A trait tag reads @test-trait:PathTrait or @test-trait:Drupal\\UserTrait.
    foreach (Tag::values($scope, self::BEHAT_CLI_TRAIT_TAG) as $value) {
      $tags = array_map(static fn(string $name): string => trim(str_replace('\\\\', '\\', $name)), explode(',', $value));
      $traits = array_merge($traits, $tags);
    }

    $traits = array_filter($traits);
    $traits = array_unique($traits);

    if (empty($traits)) {
      return;
    }

    $this->behatCliWriteFeatureContextFile($traits);
  }

  /**
   * Create FeatureContext.php file.
   *
   * @param array $traits
   *   Optional array of trait classes.
   *
   * @return string
   *   Path to written file.
   */
  public function behatCliWriteFeatureContextFile(array $traits = []): string {
    $tokens = [
      '{{USE_DECLARATION}}' => '',
      '{{USE_IN_CLASS}}' => '',
    ];

    // Navigation and session steps appear in nearly every generated scenario
    // as setup for the trait under test, so the baseline carries them.
    $qualified_traits = [];

    foreach (array_merge(static::BEHAT_CLI_BASELINE_TRAITS, $traits) as $trait) {
      $qualified_traits[] = str_contains((string) $trait, '\\') ? $trait : 'Web\\' . $trait;
    }

    foreach (array_diff(array_unique($qualified_traits), static::BEHAT_CLI_INHERENT_TRAITS) as $qualified) {
      // 2 contexts can hold the same short name, so each import carries a
      // context-qualified alias and 1 tag can name both.
      $alias = str_replace('\\', '_', (string) $qualified);

      $tokens['{{USE_DECLARATION}}'] .= sprintf("use DrevOps\\BehatSteps\\Steps\\%s as %s;\n", $qualified, $alias);
      $tokens['{{USE_IN_CLASS}}'] .= sprintf("use %s;\n", $alias);
    }

    $content = <<<'EOL'
<?php

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use DrevOps\BehatSteps\Backend\Drupal\Capability\CoreCapabilityInterface;
use DrevOps\BehatSteps\Extension\Context\UserAwareInterface;
use DrevOps\BehatSteps\WebRawContext;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Helper\Drupal\AuthTrait;
use DrevOps\BehatSteps\Steps\Helper\Drupal\StaticCacheTrait;
{{USE_DECLARATION}}

// A trait tag names a trait from either half, and the generated class
// composes only the traits under test. The class therefore starts from the
// step-free root and adds the Drupal lifecycle a Drupal trait requires.
class FeatureContext extends WebRawContext implements UserAwareInterface {
  use AuthTrait;
  use StaticCacheTrait;

  {{USE_IN_CLASS}}

  use FeatureContextTrait;

  /**
   * The tag that logs an error after the last step result has been composed.
   */
  protected const string TEST_WATCHDOG_TEARDOWN_TAG = 'test-watchdog-teardown';

  /**
   * Log an error after the last step result has been composed.
   */
  #[AfterScenario]
  public function testAfterScenario(AfterScenarioScope $scope): void {
    if (!Tag::has($scope, self::TEST_WATCHDOG_TEARDOWN_TAG)) {
      return;
    }

    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::logger('php')->log('warning', 'test');
  }

  #[Given('I throw test exception with message :message')]
  public function throwTestException($message) {
    throw new \RuntimeException($message);
  }

}
EOL;

    $content = strtr($content, $tokens);
    $content = preg_replace('/\{\{[^\}]+\}\}/', '', $content);

    $filename = 'features/bootstrap/FeatureContext.php';
    $this->createFileInWorkingDir($filename, $content);

    $trait_content = file_get_contents(__DIR__ . '/FeatureContextTrait.php');

    if ($trait_content === FALSE) {
      throw new \RuntimeException(sprintf('Unable to access file "%s"', __DIR__ . '/FeatureContextTrait.php'));
    }

    $this->createFileInWorkingDir('features/bootstrap/FeatureContextTrait.php', $trait_content);

    if (static::behatCliIsDebug()) {
      static::behatCliPrintFileContents($filename, 'FeatureContext.php');
    }

    return $filename;
  }

  #[Given('/^scenario steps(?: tagged with "([^"]*)")?:$/')]
  public function behatCliWriteScenarioSteps(PyStringNode $content, ?string $tags = NULL): void {
    $content = strtr((string) $content, ["'''" => '"""']);

    $content_lines = explode("\n", $content);

    foreach ($content_lines as $key => $content_line) {
      $content_lines[$key] = str_repeat(' ', 4) . trim($content_line);
    }

    $content = implode("\n", $content_lines);

    $tokens = [
      '{{SCENARIO_CONTENT}}' => $content,
      '{{ADDITIONAL_TAGS}}' => $tags ?? '',
    ];

    $content = <<<'EOL'
Feature: Stub feature';
  {{ADDITIONAL_TAGS}}
  Scenario: Stub scenario title
{{SCENARIO_CONTENT}}
EOL;

    // A '{{ name }}' token in the steps is for the nested run to resolve.
    $content = strtr($content, $tokens);

    $filename = 'features/stub.feature';
    $this->createFileInWorkingDir($filename, $content);

    if (static::behatCliIsDebug()) {
      static::behatCliPrintFileContents($filename, 'Feature Stub');
    }
  }

  /**
   * Narrow the generated configuration's backend list.
   *
   * Runs before 'some behat configuration', so a scenario can exercise a
   * configuration that lists no in-process Drupal backend.
   */
  #[Given('a configuration listing the backend(s) :backends')]
  public function behatCliSetConfiguredBackends(string $backends): void {
    $this->behatCliConfiguredBackends = array_map(trim(...), explode(',', $backends));
  }

  /**
   * Declare the extension's 'steps' section for the generated configuration.
   *
   * The body is written into the generated 'behat.php' verbatim, so it reads as
   * the inside of a PHP array literal.
   */
  #[Given('a configuration with the step options:')]
  public function behatCliSetStepsConfig(PyStringNode $body): void {
    $this->behatCliStepsConfig = trim((string) $body);
  }

  /**
   * Declare the arguments the generated configuration gives 'FeatureContext'.
   *
   * The body is written into the generated 'behat.php' verbatim, so it reads as
   * the inside of a PHP array literal.
   */
  #[Given('a context with the arguments:')]
  public function behatCliSetContextArguments(PyStringNode $body): void {
    $this->behatCliContextArguments = trim((string) $body);
  }

  /**
   * Declare top-level options of the generated extension configuration.
   *
   * The body is written into the generated 'behat.php' verbatim, so it reads as
   * the inside of a PHP array literal.
   */
  #[Given('a configuration with the extension options:')]
  public function behatCliSetExtensionOptions(PyStringNode $body): void {
    $this->behatCliExtensionOptions = trim((string) $body);
  }

  /**
   * Declare the base URL of the generated configuration.
   */
  #[Given('a configuration with the base URL :url')]
  public function behatCliSetBaseUrl(string $url): void {
    $this->behatCliBaseUrl = $url;
  }

  /**
   * Declare the JavaScript session of the generated configuration.
   *
   * The session is "selenium2", or "chrome" for headless Chrome driven over the
   * DevTools Protocol.
   */
  #[Given('a configuration with the JavaScript session :session')]
  public function behatCliSetJavascriptSession(string $session): void {
    $this->behatCliJavascriptSession = $session;
  }

  /**
   * Render the backend list as the PHP array literal the config holds.
   */
  protected function behatCliRenderConfiguredBackends(): string {
    return sprintf("['%s']", implode("', '", $this->behatCliConfiguredBackends));
  }

  /**
   * Render the Drush backend section when the backend list names the backend.
   */
  protected function behatCliRenderDrushBackend(): string {
    if (!in_array('drush', $this->behatCliConfiguredBackends, TRUE)) {
      return '';
    }

    $build = static::behatCliGetRootPath() . '/build';

    // Drush does not bootstrap without a request URI, as in behat.php.
    return sprintf("\n    'drush' => ['root' => %s, 'binary' => %s, 'global_options' => '--uri=http://nginx:8080'],", var_export($build . '/web', TRUE), var_export($build . '/vendor/bin/drush', TRUE));
  }

  /**
   * Render the 'steps' section as the PHP array literal the config holds.
   */
  protected function behatCliRenderStepsConfig(): string {
    return sprintf("[\n    %s\n    %s\n  ]", self::BEHAT_CLI_MESSAGE_SELECTORS, $this->behatCliStepsConfig);
  }

  /**
   * Render the context arguments as the argument list the config holds.
   */
  protected function behatCliRenderContextArguments(): string {
    if ($this->behatCliContextArguments === '') {
      return '';
    }

    return sprintf(', [%s]', $this->behatCliContextArguments);
  }

  /**
   * Render the top-level extension options as entries of the config array.
   */
  protected function behatCliRenderExtensionOptions(): string {
    if ($this->behatCliExtensionOptions === '') {
      return '';
    }

    return "\n    " . $this->behatCliExtensionOptions;
  }

  #[Given('some behat configuration')]
  public function behatCliWriteBehatConfig(): void {
    $content = <<<'EOL'
<?php

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Behat\MinkExtension\Context\MinkContext;
use Behat\MinkExtension\ServiceContainer\MinkExtension;
use DMore\ChromeExtension\Behat\ServiceContainer\ChromeExtension;
use DrevOps\BehatPhpServer\PhpServerContext;
use DrevOps\BehatScreenshotExtension\Context\ScreenshotContext;
use DrevOps\BehatScreenshotExtension\ServiceContainer\BehatScreenshotExtension;
use DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension;
use DVDoug\Behat\CodeCoverage\Extension as CodeCoverageExtension;

$suite = (new Suite('default'))
  ->addContext('FeatureContext'{{CONTEXT_ARGUMENTS}})
  ->addContext(MinkContext::class)
  ->addContext(ScreenshotContext::class)
  ->addContext(PhpServerContext::class, ['webroot' => '%paths.base%/tests/behat/fixtures', 'protocol' => 'http', 'host' => '0.0.0.0', 'port' => 8888, 'debug' => TRUE]);

$profile = (new Profile('default'))
  ->withSuite($suite)
  ->withExtension(new Extension(ChromeExtension::class))
  ->withExtension(new Extension(MinkExtension::class, [
    'base_url' => {{BASE_URL}},
    'files_path' => '%paths.base%/tests/behat/fixtures',
    'browser_name' => 'chrome',
    'javascript_session' => {{JAVASCRIPT_SESSION}},
    'sessions' => [
      'browserkit_http' => ['browserkit_http' => NULL],{{CHROME_SESSION}}
      'selenium2' => [
        'selenium2' => [
          'wd_host' => 'http://chrome:4444/wd/hub',
          'capabilities' => [
            'browser' => 'chrome',
            'extra_capabilities' => [
              'goog:chromeOptions' => ['args' => ['--disable-gpu', '--disable-extensions', '--disable-infobars', '--disable-popup-blocking', '--disable-translate', '--no-first-run', '--test-type']],
            ],
          ],
        ],
      ],
    ],
  ]))
  ->withExtension(new Extension(BehatStepsExtension::class, [
    'backends' => {{CONFIGURED_BACKENDS}},
    'drupal' => ['drupal_root' => {{DRUPAL_ROOT}}],{{DRUSH_BACKEND}}
    'regions' => ['content' => '#content', 'sidebar' => '#sidebar', 'footer' => '#footer'],
    'steps' => {{STEPS_CONFIG}},{{EXTENSION_OPTIONS}}
  ]))
  ->withExtension(new Extension(BehatScreenshotExtension::class, ['dir' => '%paths.base%/.logs/screenshots', 'purge' => FALSE, 'on_failed' => TRUE, 'always_fullscreen' => TRUE, 'info_types' => ['url', 'feature', 'step', 'datetime']])){{COVERAGE_EXTENSION}};

return (new Config())->withProfile($profile);

EOL;

    $root = static::behatCliGetRootPath();
    $coverage_extension = '';

    if (static::behatCliIsCoverageEnabled()) {
      // Each subprocess writes its own coverage file, so the names cannot
      // collide.
      $coverage_id = md5($this->workingDir);
      $coverage_target = sprintf('%s/.logs/coverage/behat_cli/phpcov/%s.php', $root, $coverage_id);
      $coverage_extension = sprintf("\n  ->withExtension(new Extension(CodeCoverageExtension::class, ['filter' => ['include' => ['directories' => [%s => NULL]]], 'reports' => ['text' => ['showColors' => TRUE, 'showOnlySummary' => TRUE], 'php' => ['target' => %s]]]))", var_export($root . '/src', TRUE), var_export($coverage_target, TRUE));
    }

    $content = strtr($content, [
      '{{COVERAGE_EXTENSION}}' => $coverage_extension,
      '{{BASE_URL}}' => var_export($this->behatCliBaseUrl, TRUE),
      '{{CHROME_SESSION}}' => $this->behatCliJavascriptSession === 'chrome' ? "\n      'chrome' => ['chrome' => ['api_url' => 'http://chrome_headless:9222']]," : '',
      '{{JAVASCRIPT_SESSION}}' => var_export($this->behatCliJavascriptSession, TRUE),
      '{{DRUPAL_ROOT}}' => var_export($root . '/build/web', TRUE),
      '{{CONFIGURED_BACKENDS}}' => $this->behatCliRenderConfiguredBackends(),
      '{{DRUSH_BACKEND}}' => $this->behatCliRenderDrushBackend(),
      '{{STEPS_CONFIG}}' => $this->behatCliRenderStepsConfig(),
      '{{CONTEXT_ARGUMENTS}}' => $this->behatCliRenderContextArguments(),
      '{{EXTENSION_OPTIONS}}' => $this->behatCliRenderExtensionOptions(),
    ]);

    $filename = 'behat.php';
    $this->createFileInWorkingDir($filename, $content);

    if (static::behatCliIsDebug()) {
      static::behatCliPrintFileContents($filename, 'Behat Config');
    }
  }

  #[Then('it should fail with an error:')]
  public function behatCliAssertFailWithError(PyStringNode $expected_message): void {
    $this->itShouldPassOrFailWith('fail', $expected_message);
    // An assertion failure is an ExpectationException or its
    // ElementNotFoundException subclass where a Mink session is available,
    // and an AssertionException where it is not. A non-assertion failure is
    // a \RuntimeException.
    $output = $this->getOutput();
    $has_valid_exception = str_contains((string) $output, ' (' . ExpectationException::class . ')')
      || str_contains((string) $output, ' (' . ElementNotFoundException::class . ')')
      || str_contains((string) $output, ' (' . AssertionException::class . ')');

    if (!$has_valid_exception) {
      throw new \RuntimeException('The output does not contain an assertion exception string as expected.');
    }

    if (str_contains((string) $output, ' (RuntimeException)')) {
      throw new \RuntimeException('The output contains "(RuntimeException)" string but it should not.');
    }
  }

  #[Then('it should fail with an exception:')]
  public function behatCliAssertFailWithException(PyStringNode $expected_message): void {
    $this->itShouldPassOrFailWith('fail', $expected_message);

    // A non-assertion failure is a \RuntimeException.
    if (!str_contains($this->getOutput(), ' (RuntimeException)')) {
      throw new \RuntimeException('The output does not contain an "(RuntimeException)" string as expected.');
    }

    if (str_contains($this->getOutput(), ' (Exception)')) {
      throw new \RuntimeException('The output contains "(Exception)" string but it should not.');
    }
  }

  #[Then('it should fail with a :exception exception:')]
  public function behatCliAssertFailWithCustomException(string $exception, PyStringNode $expected_message): void {
    $this->itShouldPassOrFailWith('fail', $expected_message);

    if (!str_contains($this->getOutput(), ' (' . $exception . ')')) {
      throw new \RuntimeException(sprintf('The output does not contain an "(%s)" string as expected.', $exception));
    }
  }

  /**
   * Checks whether last command output does not contain provided string.
   *
   * @param \Behat\Gherkin\Node\PyStringNode $text
   *   PyString text instance.
   */
  #[Then('the output should not contain:')]
  public function theOutputShouldNotContain(PyStringNode $text): void {
    if (str_contains($this->getOutput(), $this->getExpectedOutput($text))) {
      throw new \RuntimeException(sprintf('Output contains "%s", but it should not.', $this->getExpectedOutput($text)));
    }
  }

  /**
   * Print the contents of a file.
   */
  protected static function behatCliPrintFileContents(string $filename, ?string $title = NULL) {
    if (!is_readable($filename)) {
      throw new \RuntimeException(sprintf('Unable to access file "%s"', $filename));
    }

    $content = file_get_contents($filename);

    print sprintf('-------------------- %s START --------------------', $title ?? '') . PHP_EOL;
    print $filename . PHP_EOL;
    print_r($content);
    print PHP_EOL;
    print sprintf('-------------------- %s FINISH --------------------', $title ?? '') . PHP_EOL;
  }

  /**
   * Helper to check if debug mode is enabled.
   */
  protected static function behatCliIsDebug(): bool {
    // TRUE enables debug messages for this trait.
    return FALSE;
  }

  /**
   * Helper to check if code coverage is enabled.
   */
  protected static function behatCliIsCoverageEnabled(): bool {
    return ini_get('pcov.enabled') === '1' && !empty(ini_get('pcov.directory'));
  }

  /**
   * Returns the repository root, derived from this file's location.
   */
  protected static function behatCliGetRootPath(): string {
    return dirname(__DIR__, 3);
  }

  /**
   * Copy fixtures to the working directory.
   */
  protected function behatCliCopyFixtures() {
    $fixture_path = 'tests/behat/fixtures';
    $fixture_path_abs = static::behatCliGetRootPath() . '/' . $fixture_path;

    if (is_dir($fixture_path_abs)) {
      $dst = $this->workingDir . '/' . $fixture_path;
      mkdir($dst, 0777, TRUE);

      foreach (glob($fixture_path_abs . '/*') as $file) {
        // Subdirectories are skipped for speed.
        if (is_file($file)) {
          $filename = basename($file);
          copy($file, $dst . '/' . $filename);
        }
      }
    }
  }

}
