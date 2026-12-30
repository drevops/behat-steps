<?php

/**
 * @file
 * Feature context trait for testing Behat-steps.
 *
 * This is a test for the test framework itself. Consumer project should not
 * use any steps or functions from this file.
 */

declare(strict_types=1);

use Behat\Behat\Hook\Scope\AfterFeatureScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterFeature;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Driver\Selenium2Driver;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\EntityLookupCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\CoreCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\QueueItemCapabilityInterface;
use DrevOps\BehatSteps\Extension\Tag;
use Drupal\Core\Database\Database;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\VarExporter\LazyObjectInterface;

/**
 * Defines application features from the specific context.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\DrupalContext
 */
trait FeatureContextTrait {

  /**
   * The tag that runs a scenario's steps in a nested Behat process.
   */
  protected const string TEST_TRAIT_TAG = 'test-trait';

  /**
   * The tag that clears the watchdog table after a feature.
   */
  protected const string TEST_ERRORCLEANUP_TAG = 'test-errorcleanup';

  /**
   * The tag that shortens the BigPipe wait timeout.
   */
  protected const string TEST_BIGPIPE_TIMEOUT_TAG = 'test-bigpipe-timeout';

  /**
   * The namespaces a capability interface sits in.
   */
  protected const array TEST_CAPABILITY_NAMESPACES = [
    'DrevOps\\BehatSteps\\Backend\\Capability',
    'DrevOps\\BehatSteps\\Backend\\Drupal\\Capability',
  ];

  /**
   * Whether to use center scroll alignment for testing.
   */
  protected bool $testElementScrollCenter = TRUE;

  /**
   * Apply the harness tags of the scenario.
   */
  #[BeforeScenario]
  public function testBeforeScenario(BeforeScenarioScope $scope): void {
    $this->testStopSessions($scope);
    $this->testShortenBigPipeWait($scope);
  }

  /**
   * Clean watchdog after a feature tagged '@test-errorcleanup'.
   */
  #[AfterFeature]
  public static function testAfterFeature(AfterFeatureScope $scope): void {
    if (!Tag::has($scope->getFeature(), self::TEST_ERRORCLEANUP_TAG)) {
      return;
    }

    $database = Database::getConnection();

    if ($database->schema()->tableExists('watchdog')) {
      $database->truncate('watchdog')->execute();
    }
  }

  /**
   * Sleep for the given number of seconds.
   *
   * @code
   * When sleep for 5 seconds
   * @endcode
   */
  #[When('sleep for :seconds second(s)')]
  public function testSleepForSeconds(string $seconds): void {
    sleep($this->stringParseInteger($seconds, 'seconds', 1));
  }

  /**
   * Record a test experimental notice.
   *
   * @code
   * When I record the test experimental notice "test.notice"
   * @endcode
   */
  #[When('I record the test experimental notice :id')]
  public function testRecordExperimentalNotice(string $id): void {
    $this->experimentalRecord($id, 'The test notice was recorded.');
  }

  /**
   * Take a test experimental fallback over a test failure.
   *
   * @code
   * When I take the test experimental fallback "test.fallback"
   * @endcode
   */
  #[When('I take the test experimental fallback :id')]
  public function testTakeExperimentalFallback(string $id): void {
    $this->experimentalFallback($id, 'The test fallback absorbed a failure.', new \RuntimeException('The test failure the fallback absorbs.'));
  }

  /**
   * Assert that a cookie exists.
   */
  #[Given('cookie :name exists')]
  public function testAssertCookieExists(string $name): void {
    $cookies = $this->testGetAllCookies();

    if (!isset($cookies[$name])) {
      throw new \Exception(sprintf('Cookie "%s" does not exist.', $name));
    }
  }

  /**
   * Assert that a cookie does not exist.
   */
  #[Given('cookie :name does not exist')]
  public function testAssertCookieNotExists(string $name): void {
    $cookies = $this->testGetAllCookies();

    if (isset($cookies[$name])) {
      throw new \Exception(sprintf('Cookie "%s" exists, but it should not.', $name));
    }
  }

  /**
   * Set a test cookie with the given name and value.
   */
  #[Given('I set a test cookie with name :name and value :value')]
  public function testSetCookie(string $name, string $value): void {
    $session = $this->getSession();

    $driver = $session->getDriver();

    if (method_exists($driver, 'getWebDriverSession')) {
      $driver->getWebDriverSession()->setCookie([
        'name' => $name,
        'value' => rawurlencode($value),
        'secure' => FALSE,
      ]);
    }

    if (method_exists($driver, 'getClient')) {
      $cookie_jar = $driver->getClient()->getCookieJar();
      $cookie = new Cookie($name, rawurlencode($value));
      $cookie_jar->set($cookie);
    }

    if (method_exists($driver, 'getCookies')) {
      $driver->evaluateScript(sprintf('document.cookie = %s;', json_encode($name . '=' . rawurlencode($value) . '; path=/')));
    }
  }

  /**
   * Set scroll alignment to top.
   */
  #[Given('I set scroll to top alignment')]
  public function testSetScrollToTopAlignment(): void {
    $this->testElementScrollCenter = FALSE;
  }

  /**
   * Assert the viewport width is approximately the specified value.
   *
   * Allows a tolerance of 20px to account for scrollbar width differences
   * between resizeWindow() (outer size) and window.innerWidth (inner size).
   */
  #[Then('the viewport should have the width of :width')]
  public function testAssertViewportWidth(string $width): void {
    $current = $this->responsiveGetCurrentDimensions();
    $expected = $this->stringParseInteger($width, 'width', 1);
    $tolerance = 20;

    if (abs($current['width'] - $expected) > $tolerance) {
      throw new \RuntimeException(sprintf('Expected viewport width within %dpx of %d, but got %d.', $tolerance, $expected, $current['width']));
    }
  }

  /**
   * Assert the order the scenario resolves backends in.
   */
  #[Then('the scenario backend order should be :order')]
  public function testAssertBackendOrder(string $order): void {
    $actual = implode(', ', array_keys($this->getBackendRegistry()->getScenarioBackends()));

    if ($actual !== $order) {
      throw new \RuntimeException(sprintf('Expected the backend order "%s", but it was "%s".', $order, $actual));
    }
  }

  /**
   * Assert which backend class a capability resolves to.
   *
   * The capability is named by the part before 'CapabilityInterface', so
   * 'Cache' names 'CacheCapabilityInterface', and is looked up under each
   * capability namespace.
   */
  #[Then('the :capability capability should resolve to the :expected backend')]
  public function testAssertCapabilityResolvesTo(string $capability, string $expected): void {
    $interface = $this->testFindCapabilityInterface($capability);

    if ($interface === NULL) {
      throw new \RuntimeException(sprintf('There is no "%s" capability interface.', $capability));
    }

    $backend = $this->backendFor($interface);
    // A lazy backend can be a generated subclass of its class.
    $actual = $backend instanceof LazyObjectInterface ? (string) get_parent_class($backend) : $backend::class;

    if ($actual !== $expected) {
      throw new \RuntimeException(sprintf('Expected the "%s" capability to resolve to "%s", but it resolved to "%s".', $capability, $expected, $actual));
    }
  }

  /**
   * Find the capability interface a short name refers to.
   *
   * @return class-string|null
   *   The interface, or NULL when no capability namespace declares it.
   */
  protected function testFindCapabilityInterface(string $capability): ?string {
    foreach (static::TEST_CAPABILITY_NAMESPACES as $namespace) {
      $interface = sprintf('%s\\%sCapabilityInterface', $namespace, $capability);

      if (interface_exists($interface)) {
        return $interface;
      }
    }

    return NULL;
  }

  /**
   * Get a list of cookies.
   *
   * @return array<string, string>
   *   List of cookies.
   */
  protected function testGetAllCookies(): array {
    $cookie_list = [];

    $driver = $this->getSession()->getDriver();

    if ($driver instanceof Selenium2Driver) {
      $cookies = $driver->getWebDriverSession()->getAllCookies();

      foreach ($cookies as $cookie) {
        $cookie_list[$cookie['name']] = $cookie['value'];
      }
    }
    elseif (method_exists($driver, 'getCookies')) {
      foreach ($driver->getCookies() as $cookie) {
        $cookie_list[$cookie['name']] = rawurldecode((string) $cookie['value']);
      }
    }
    else {
      /** @var \Behat\Mink\Driver\BrowserKitDriver $driver */
      // @phpstan-ignore-next-line
      $cookie_list = $driver->getClient()->getCookieJar()->allValues($driver->getCurrentUrl());
    }

    return $cookie_list;
  }

  /**
   * Clear watchdog table.
   */
  #[Given('the watchdog is cleared')]
  public function testClearWatchdogTable(): void {
    $this->backendFor(CoreCapabilityInterface::class);

    $database = Database::getConnection();

    if ($database->schema()->tableExists('watchdog')) {
      $database->truncate('watchdog')->execute();
    }
  }

  /**
   * Assert that a user exists.
   */
  #[Then('user :name should exist')]
  public function testUserExists(string $name): void {
    $users = $this->userLoadMultiple(['name' => $name]);
    $user = reset($users);

    if (!$user) {
      throw new \Exception(sprintf('User "%s" does not exist in DB.', $name));
    }

    try {
      $this->authGetUserRegistry()->getUser($name);
    }
    catch (\Exception $exception) {
      throw new \Exception(sprintf('User "%s" exists in DB, but does not exist in test variables', $name), previous: $exception);
    }
  }

  /**
   * Assert that a user does not exist.
   */
  #[Then('user :name should not exist')]
  public function testUserNotExists(string $name): void {
    $users = $this->userLoadMultiple(['name' => $name]);
    $user = reset($users);

    if ($user) {
      throw new \Exception(sprintf('User "%s" exists in DB, but it should not.', $name));
    }

    try {
      $this->authGetUserRegistry()->getUser($name);
    }
    catch (\Exception) {
      return;
    }

    throw new \Exception(sprintf('User "%s" does not exist in DB, but exists in test variables', $name));
  }

  /**
   * Set watchdog error level for testing.
   */
  #[Given('set watchdog error level :level')]
  #[Given('set watchdog error level :level of type :type')]
  public function testSetWatchdogError(string $level, string $type = 'php'): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::logger($type)->log($level, 'test');
  }

  /**
   * Install a module.
   */
  #[Given('I install a :name module')]
  public function testInstallModule(string $name): void {
    $backend = $this->backendFor(ModuleCapabilityInterface::class);

    if ($backend->moduleIsEnabled($name)) {
      return;
    }

    $backend->moduleInstall($name);
  }

  /**
   * Uninstall a module.
   */
  #[Given('I uninstall a :name module')]
  public function testUninstallModule(string $name): void {
    $backend = $this->backendFor(ModuleCapabilityInterface::class);

    if (!$backend->moduleIsEnabled($name)) {
      throw new \RuntimeException(sprintf('Module "%s" does not exist.', $name));
    }

    $backend->moduleUninstall($name);
  }

  /**
   * Send a test email.
   */
  #[When('I send test email to :email with')]
  #[When('I send test email to :email with:')]
  public function testSendEmail(string $email, PyStringNode $string): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::service('plugin.manager.mail')->mail(
      'mysite_core',
      'test_email',
      $email,
      $this->testGetDefaultLangcode(),
      ['body' => (string) $string],
      NULL
    );
  }

  /**
   * Send a test email with CC.
   */
  #[When('I send test email to :to with cc :cc with')]
  #[When('I send test email to :to with cc :cc with:')]
  public function testSendEmailWithCc(string $to, string $cc, PyStringNode $string): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::service('plugin.manager.mail')->mail(
      'mysite_core',
      'test_email_with_cc',
      $to,
      $this->testGetDefaultLangcode(),
      [
        'subject' => 'Test Email',
        'body' => (string) $string,
        'headers' => [
          'Cc' => $cc,
        ],
      ],
      NULL
    );
  }

  /**
   * Send a test email with BCC.
   */
  #[When('I send test email to :to with bcc :bcc with')]
  #[When('I send test email to :to with bcc :bcc with:')]
  public function testSendEmailWithBcc(string $to, string $bcc, PyStringNode $string): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::service('plugin.manager.mail')->mail(
      'mysite_core',
      'test_email_with_bcc',
      $to,
      $this->testGetDefaultLangcode(),
      [
        'subject' => 'Test Email',
        'body' => (string) $string,
        'headers' => [
          'Bcc' => $bcc,
        ],
      ],
      NULL
    );
  }

  /**
   * Send a test email with both CC and BCC.
   */
  #[When('I send test email to :to with cc :cc and bcc :bcc with')]
  #[When('I send test email to :to with cc :cc and bcc :bcc with:')]
  public function testSendEmailWithCcAndBcc(string $to, string $cc, string $bcc, PyStringNode $string): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::service('plugin.manager.mail')->mail(
      'mysite_core',
      'test_email_with_cc_bcc',
      $to,
      $this->testGetDefaultLangcode(),
      [
        'subject' => 'Test Email',
        'body' => (string) $string,
        'headers' => [
          'Cc' => $cc,
          'Bcc' => $bcc,
        ],
      ],
      NULL
    );
  }

  /**
   * Send a test email with an attachment.
   */
  #[When('I send test email to :email with subject :subject and attachment :attachment and body:')]
  public function testSendEmailWithAttachment(string $email, string $subject, string $attachment, PyStringNode $body): void {
    $this->backendFor(CoreCapabilityInterface::class);

    \Drupal::service('plugin.manager.mail')->mail(
      'mysite_core',
      'test_email_with_attachment',
      $email,
      $this->testGetDefaultLangcode(),
      [
        'subject' => $subject,
        'body' => (string) $body,
        'attachments' => [
          ['filename' => $attachment, 'content' => 'Attachment content for ' . $attachment],
        ],
      ],
      NULL
    );
  }

  /**
   * Assert that a file object exists.
   */
  #[Then(':file_name file object exists')]
  public function testAssertFileObjectExists(string $file_name): void {
    $file_name = basename($file_name);
    $files = $this->fileLoadMultiple(['filename' => $file_name]);

    if (empty($files)) {
      throw new \Exception(sprintf('"%s" file does not exist in DB, but it should', $file_name));
    }

    $fid = array_key_first($files);
    $stored = $this->backendFor(ContentCapabilityInterface::class)->getEntityValues('file', $fid, ['filename'])['filename'][0]['value'] ?? NULL;

    if ($file_name !== $stored) {
      throw new \Exception(sprintf('"%s" file does not exist in DB, but it should', $file_name));
    }
  }

  /**
   * Get the default langcode of the site.
   */
  protected function testGetDefaultLangcode(): string {
    return (string) $this->backendFor(ConfigCapabilityInterface::class)->configGet('system.site', 'default_langcode');
  }

  /**
   * Assert that a file object does not exist.
   */
  #[Then('no :file_name file object exists')]
  public function testAssertFileObjectNotExists(string $file_name): void {
    $file_name = basename($file_name);
    $files = $this->fileLoadMultiple(['filename' => $file_name]);

    if ($files) {
      throw new \Exception(sprintf('"%s" file does exist in DB, but it should not', $file_name));
    }
  }

  /**
   * Assert that an entity exists with the specified UUID.
   */
  #[Then(':entity_type entity exists with UUID :uuid')]
  public function testAssertEntityExistsByUuid(string $entity_type, string $uuid): void {
    $ids = $this->backendFor(EntityLookupCapabilityInterface::class)->findEntityIds($entity_type, ['uuid' => $uuid]);

    if ($ids === []) {
      throw new \Exception(sprintf('Entity of type "%s" does not exist in DB with UUID "%s", but it should', $entity_type, $uuid));
    }
  }

  /**
   * Assert that the mailsystem formatter has the expected value.
   */
  #[Then('the mailsystem formatter should be :expected')]
  public function testAssertMailsystemFormatter(string $expected): void {
    $formatter = $this->backendFor(ConfigCapabilityInterface::class)->configGet('mailsystem.settings', 'defaults.formatter');

    if ($formatter !== $expected) {
      throw new \Exception(sprintf('Expected mailsystem formatter to be "%s", but got "%s".', $expected, $formatter));
    }
  }

  /**
   * Tests the 'tableTransposeVertical()' helper.
   */
  #[When('I call transposeVerticalTable with:')]
  public function testCallTableTransposeVertical(TableNode $table): void {
    $result = $this->tableTransposeVertical($table);

    if (empty($result)) {
      throw new \Exception('transposeVerticalTable returned empty result.');
    }

    foreach ($result as $entity) {
      if (!is_array($entity)) {
        throw new \Exception('transposeVerticalTable returned invalid entity data.');
      }
    }
  }

  /**
   * Add items to a Drupal queue for testing.
   */
  #[Given('I add :count item(s) to the :queue queue')]
  public function testAddItemsToQueue(string $count, string $queue): void {
    $count = $this->stringParseInteger($count, 'count', 1);

    $backend = $this->backendFor(QueueItemCapabilityInterface::class);

    for ($i = 0; $i < $count; $i++) {
      $backend->queueAddItem($queue, ['data' => 'test_item_' . $i]);
    }
  }

  /**
   * Stop Mink sessions before a scenario that spawns a nested Behat run.
   *
   * Mink keeps the Selenium2/Chrome connection open after a @javascript
   * scenario in the parent process, so a child process hangs while it opens
   * its own.
   *
   * @see \Behat\MinkExtension\Listener\SessionsListener::prepareDefaultMinkSession()
   */
  protected function testStopSessions(BeforeScenarioScope $scope): void {
    if (Tag::values($scope, self::TEST_TRAIT_TAG) === []) {
      return;
    }

    $this->getMink()->stopSessions();
  }

  /**
   * Shorten the BigPipe wait timeout for the timeout coverage scenario.
   *
   * Scenarios tagged '@test-bigpipe-timeout' use a short timeout so they can
   * exercise the wait timing out quickly; every other scenario keeps the
   * trait's default.
   */
  protected function testShortenBigPipeWait(BeforeScenarioScope $scope): void {
    if (!Tag::has($scope, self::TEST_BIGPIPE_TIMEOUT_TAG)) {
      return;
    }

    $this->bigPipeWaitTimeout = 2000;
  }

}
