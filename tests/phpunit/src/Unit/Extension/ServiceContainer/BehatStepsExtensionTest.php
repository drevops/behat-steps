<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\ServiceContainer;

use Behat\Behat\Context\ServiceContainer\ContextExtension;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\MinkExtension\ServiceContainer\MinkExtension;
use Behat\Testwork\Exception\ServiceContainer\ExceptionExtension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DMore\ChromeExtension\Behat\ServiceContainer\Driver\ChromeFactory;
use DrevOps\BehatSteps\Extension\Browser\Driver\ScopedChromeDriver;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputSelenium2Driver;
use DrevOps\BehatSteps\Extension\Drupal\ServiceContainer\DrupalBackendProvider;
use DrevOps\BehatSteps\Extension\Generator\ClassGenerator;
use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\ScopedHttpBrowser;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension;
use DrevOps\BehatSteps\Extension\ServiceContainer\Driver\BrowserKitFactory;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\ForeignMinkExtension;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\HeaderSendingDriver;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\HttpClient;

/**
 * Tests the config schema and the services the extension puts in the container.
 */
#[CoversClass(BehatStepsExtension::class)]
class BehatStepsExtensionTest extends UnitTestCase {

  public function testConfigKeyNamesTheExtension(): void {
    $this->assertSame('behat_steps', (new BehatStepsExtension())->getConfigKey());
  }

  /**
   * Tests that the first-party factory displaces Mink's own.
   *
   * @param array<int, class-string<\Behat\Testwork\ServiceContainer\Extension>> $locators
   *   The extensions to activate, in activation order.
   */
  #[DataProvider('dataProviderInitializeRegistersTheFirstPartyBrowserKitFactory')]
  public function testInitializeRegistersTheFirstPartyBrowserKitFactory(array $locators): void {
    $manager = new ExtensionManager([]);

    foreach ($locators as $locator) {
      $manager->activateExtension($locator);
    }

    $mink = $manager->getExtension('mink');
    $this->assertInstanceOf(MinkExtension::class, $mink);
    $before = $this->readBrowserDriverFactories($mink);

    $manager->initializeExtensions();

    $after = $this->readBrowserDriverFactories($mink);
    $this->assertNotInstanceOf(BrowserKitFactory::class, $before['browserkit_http']);
    $this->assertInstanceOf(BrowserKitFactory::class, $after['browserkit_http']);
    $this->assertSame(array_keys($before), array_keys($after));
  }

  public static function dataProviderInitializeRegistersTheFirstPartyBrowserKitFactory(): \Iterator {
    yield 'Mink activated first' => [[MinkExtension::class, BehatStepsExtension::class]];
    yield 'Mink activated last' => [[BehatStepsExtension::class, MinkExtension::class]];
  }

  public function testInitializeBuildsTheBrowserKitSessionOnItsOwnClient(): void {
    $mink = $this->initializeMink(new BehatStepsExtension());
    $container = new ContainerBuilder();

    $mink->load($container, $this->processMinkConfig($mink, ['base_url' => 'http://example.com', 'sessions' => ['default' => ['browserkit_http' => ['http_client_parameters' => ['verify_peer' => FALSE]]]]]));

    $session = $container->getDefinition('mink')->getMethodCalls()[0][1][1];
    $this->assertInstanceOf(Definition::class, $session);
    $driver = $session->getArgument(0);
    $this->assertInstanceOf(Definition::class, $driver);
    $browser = $driver->getArgument(0);
    $this->assertInstanceOf(Definition::class, $browser);
    $session_client = $browser->getArgument(0);
    $this->assertInstanceOf(Definition::class, $session_client);
    $site_client = $session_client->getArgument(0);
    $this->assertInstanceOf(Definition::class, $site_client);
    $client = $site_client->getArgument(0);
    $this->assertInstanceOf(Definition::class, $client);

    $this->assertSame(BrowserKitDriver::class, $driver->getClass());
    $this->assertSame(SiteHttpBrowser::class, $browser->getClass());
    $this->assertSame([HttpClientFactory::class, 'withSiteCredentials'], $site_client->getFactory());
    $this->assertSame([HttpClient::class, 'create'], $client->getFactory());
    $this->assertSame([['verify_peer' => FALSE]], $client->getArguments());
  }

  public function testInitializeSkipsSuiteWithoutMink(): void {
    $manager = new ExtensionManager([]);

    (new BehatStepsExtension())->initialize($manager);

    $this->assertSame([], $manager->getExtensions());
  }

  public function testInitializeLeavesForeignExtensionUnderMinkKey(): void {
    $foreign = new ForeignMinkExtension();

    (new BehatStepsExtension())->initialize(new ExtensionManager([$foreign]));

    $this->assertSame([], $foreign->driverFactories);
  }

  public function testInitializeAddsNoAjaxTimeoutToMinkConfiguration(): void {
    $mink = $this->initializeMink(new BehatStepsExtension());

    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('Unrecognized option "ajax_timeout" under "mink"');

    $this->processMinkConfig($mink, ['ajax_timeout' => 5, 'sessions' => ['default' => ['browserkit_http' => NULL]]]);
  }

  /**
   * Tests that the transport carries the options the sessions declare.
   *
   * @param array<string, mixed> $sessions
   *   The Mink sessions the suite declares.
   * @param array<string, mixed> $expected
   *   The options the transport is expected to carry.
   */
  #[DataProvider('dataProviderProcessDefinesTheTransportFromTheSessions')]
  public function testProcessDefinesTheTransportFromTheSessions(array $sessions, array $expected): void {
    $extension = new BehatStepsExtension();
    $mink = $this->initializeMink($extension);
    $container = $this->load([], $extension);

    $mink->load($container, $this->processMinkConfig($mink, ['base_url' => 'http://example.com', 'sessions' => $sessions]));
    $extension->process($container);

    $transport = $container->getDefinition(BehatStepsExtension::TRANSPORT_SERVICE);
    $this->assertSame([HttpClientFactory::class, 'createTransport'], $transport->getFactory());
    $this->assertSame([$expected, 'http://example.com'], $transport->getArguments());
    $this->assertSame($expected['max_duration'] ?? NULL, $container->getDefinition('behat_steps.http_client_factory')->getArgument(2));
  }

  public static function dataProviderProcessDefinesTheTransportFromTheSessions(): \Iterator {
    yield 'a session without options' => [['default' => ['browserkit_http' => NULL]], []];
    yield 'a session with options' => [['default' => ['browserkit_http' => ['http_client_parameters' => ['verify_peer' => FALSE]]]], ['verify_peer' => FALSE]];
    yield 'a session with a time limit' => [['default' => ['browserkit_http' => ['http_client_parameters' => ['max_duration' => 900]]]], ['max_duration' => 900]];
    yield '2 sessions with the same options' => [
      [
        'default' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 30]]],
        'other' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 30]]],
      ],
      ['timeout' => 30],
    ];
    yield 'a REST session with its own options' => [
      [
        'default' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 30]]],
        'rest' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 60, 'verify_peer' => FALSE]]],
      ],
      ['timeout' => 30],
    ];
    yield 'a REST session named in another case' => [
      [
        'default' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 30]]],
        'REST' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 60]]],
      ],
      ['timeout' => 30],
    ];
    yield 'only a REST session' => [['rest' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 60]]]], []];
  }

  public function testProcessRejectsSessionsWithDifferentOptions(): void {
    $extension = new BehatStepsExtension();
    $mink = $this->initializeMink($extension);
    $container = $this->load([], $extension);

    $mink->load($container, $this->processMinkConfig($mink, [
      'base_url' => 'http://example.com',
      'sessions' => [
        'default' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 30]]],
        'slow' => ['browserkit_http' => ['http_client_parameters' => ['timeout' => 60]]],
      ],
    ]));

    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The 2 "browserkit_http" sessions declare different "http_client_parameters".');

    $extension->process($container);
  }

  /**
   * Tests the classes each session is built from.
   *
   * @param array<int, string>|null $hosts
   *   The 'credential_hosts' option.
   * @param class-string $expected_browser
   *   The browser class expected for the BrowserKit session.
   * @param class-string $expected_chrome
   *   The driver class expected for the Chrome session.
   */
  #[DataProvider('dataProviderProcessLimitsTheSessions')]
  public function testProcessLimitsTheSessions(?array $hosts, string $expected_browser, string $expected_chrome): void {
    if (!(new \ReflectionClass(ChromePage::class))->hasMethod(ScopedChromeDriver::REQUIRED_PAGE_METHOD)) {
      $this->markTestSkipped('This Chrome driver version cannot be limited to a list of hosts.');
    }

    $drivers = $this->processSessions(['credential_hosts' => $hosts], [
      'default' => ['browserkit_http' => NULL],
      'REST' => ['browserkit_http' => NULL],
      'chrome' => ['chrome' => ['api_url' => 'http://chrome.test:9222']],
      'selenium2' => ['selenium2' => NULL],
    ]);

    $browser = $drivers['default']->getArgument(0);
    $rest_browser = $drivers['REST']->getArgument(0);
    $this->assertInstanceOf(Definition::class, $browser);
    $this->assertInstanceOf(Definition::class, $rest_browser);
    $this->assertSame($expected_browser, $browser->getClass());
    $this->assertSame($expected_chrome, $drivers['chrome']->getClass());
    $this->assertSame(SiteHttpBrowser::class, $rest_browser->getClass());
    $this->assertSame(TextInputSelenium2Driver::class, $drivers['selenium2']->getClass());
    $this->assertEquals([['setSavedValueRegistry', [new Reference('behat_steps.saved_value_registry')]]], $drivers['selenium2']->getMethodCalls());

    if ($hosts === NULL) {
      return;
    }

    $scope = $browser->getArgument(4);
    $this->assertInstanceOf(Definition::class, $scope);
    $this->assertSame($scope, $drivers['chrome']->getArgument(4));
    $this->assertSame(CredentialScope::class, $scope->getClass());
    $this->assertSame(['http://example.com', $hosts], $scope->getArguments());
  }

  public static function dataProviderProcessLimitsTheSessions(): \Iterator {
    yield 'no list' => [NULL, SiteHttpBrowser::class, ChromeDriver::class];
    yield 'an empty list' => [[], ScopedHttpBrowser::class, ScopedChromeDriver::class];
    yield 'a listed host' => [['files.example.com'], ScopedHttpBrowser::class, ScopedChromeDriver::class];
  }

  public function testProcessLimitsSessionWithNumericName(): void {
    $drivers = $this->processSessions(['credential_hosts' => []], ['123' => ['browserkit_http' => NULL], 'default' => ['browserkit_http' => NULL]]);
    $browser = $drivers['123']->getArgument(0);

    $this->assertInstanceOf(Definition::class, $browser);
    $this->assertSame(ScopedHttpBrowser::class, $browser->getClass());
  }

  /**
   * Tests that a host with characters outside ASCII is rejected.
   *
   * @param string $base_url
   *   The site's base URL.
   * @param array<int, string> $hosts
   *   The 'credential_hosts' option.
   */
  #[DataProvider('dataProviderProcessRejectsHostThatIsNotEncoded')]
  public function testProcessRejectsHostThatIsNotEncoded(string $base_url, array $hosts): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The "credential_hosts" setting under "behat_steps" cannot match the host "bücher.test", because it has characters outside ASCII. Write the host in its encoded form, which starts with "xn--".');

    $this->processSessions(['credential_hosts' => $hosts], ['default' => ['browserkit_http' => NULL]], NULL, $base_url);
  }

  public static function dataProviderProcessRejectsHostThatIsNotEncoded(): \Iterator {
    yield 'in the list' => ['http://example.com', ['xn--bcher-kva.test', 'bücher.test']];
    yield 'in the base URL' => ['http://bob:pw@bücher.test:8080', []];
  }

  public function testProcessRejectsDriverItCannotLimit(): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage(sprintf('The "credential_hosts" setting under "behat_steps" cannot limit the session "default", because its browser driver "%s" is not one that Behat Steps can limit.', HeaderSendingDriver::class));

    $this->processSessions(['credential_hosts' => []], ['default' => ['browserkit_http' => NULL]], HeaderSendingDriver::class);
  }

  public function testProcessDefinesTheTransportWithoutMink(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load([], $extension);

    $extension->process($container);

    $this->assertSame([[], NULL], $container->getDefinition(BehatStepsExtension::TRANSPORT_SERVICE)->getArguments());
  }

  public function testBlackboxBackendIsAlwaysRegistered(): void {
    $container = $this->load([]);

    $this->assertTrue($container->hasDefinition('behat_steps.backend.blackbox'));
    $this->assertFalse($container->hasDefinition('behat_steps.backend.drupal'));
    $this->assertFalse($container->hasDefinition('behat_steps.backend.drush'));
  }

  public function testServicesFileIsLoaded(): void {
    $container = $this->load([]);

    $this->assertTrue($container->hasDefinition('behat_steps.backend_registry'));
    $this->assertTrue($container->hasDefinition('behat_steps.authenticator'));
    $this->assertTrue($container->hasDefinition('behat_steps.user_registry'));
    $this->assertTrue($container->hasDefinition('behat_steps.context.initializer'));
    $this->assertTrue($container->hasDefinition('behat_steps.context.attribute_reader'));
    $this->assertTrue($container->hasDefinition('behat_steps.listener.backend'));
    $this->assertTrue($container->hasDefinition('behat_steps.listener.skip_tag'));
    $this->assertTrue($container->hasDefinition('behat_steps.region_selector'));
    $this->assertTrue($container->hasDefinition('behat_steps.http_client_factory'));
    $this->assertSame([['priority' => -100]], $container->getDefinition('behat_steps.failure_stringer')->getTag(ExceptionExtension::STRINGER_TAG));
  }

  public function testDrupalBackendIsRegisteredWithItsRoot(): void {
    $container = $this->load(['drupal' => ['drupal_root' => 'web']]);

    $this->assertTrue($container->hasDefinition('behat_steps.backend.drupal'));
    $this->assertSame(DrupalBackendProvider::resolveDirectoryPath('web'), $container->getParameter('behat_steps.backend.drupal.drupal_root'));
  }

  public function testDrushBackendIsRegisteredWithItsRoot(): void {
    $container = $this->load(['drush' => ['root' => 'web']]);

    $this->assertTrue($container->hasDefinition('behat_steps.backend.drush'));
    $this->assertSame(DrupalBackendProvider::resolveDirectoryPath('web'), $container->getParameter('behat_steps.backend.drush.root'));
    $this->assertNull($container->getParameter('behat_steps.backend.drush.alias'));
  }

  public function testTheDrupalProviderSettingsAreInTheTree(): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The child config "drupal_root" under "behat_steps.drupal" must be configured');

    $this->load(['drupal' => []]);
  }

  /**
   * Tests that the configured region map reaches the container.
   *
   * @param array<string, mixed> $config
   *   The extension configuration, before schema normalization.
   * @param array<string, string> $expected
   *   The region map expected on the container parameter.
   */
  #[DataProvider('dataProviderRegionsReachTheContainer')]
  public function testRegionsReachTheContainer(array $config, array $expected): void {
    $container = $this->load($config);

    $this->assertSame($expected, $container->getParameter('behat_steps.regions'));

    // The same map is surfaced through 'behat_steps.parameters', so a context
    // using ParametersTrait resolves the value the 'region' selector uses.
    $parameters = $container->getParameter('behat_steps.parameters');
    $this->assertIsArray($parameters);
    $this->assertSame($expected, $parameters['regions']);
  }

  public static function dataProviderRegionsReachTheContainer(): \Iterator {
    yield 'configured map is exposed' => [
      ['regions' => ['Header' => '#header', 'Content' => '#main']],
      ['Header' => '#header', 'Content' => '#main'],
    ];

    yield 'no regions yields an empty map' => [
      [],
      [],
    ];
  }

  /**
   * Tests that the steps section reaches the parameters untouched.
   *
   * A group there may name a trait only 1 of the registered contexts
   * composes, so the extension validates nothing about its contents.
   *
   * @param array<string, mixed> $config
   *   The extension configuration, before schema normalization.
   * @param array<string, mixed> $expected
   *   The expected steps section.
   */
  #[DataProvider('dataProviderStepsSectionIsPassedThrough')]
  public function testStepsSectionIsPassedThrough(array $config, array $expected): void {
    $parameters = $this->load($config)->getParameter('behat_steps.parameters');

    $this->assertIsArray($parameters);
    $this->assertSame($expected, $parameters['steps']);
  }

  public static function dataProviderStepsSectionIsPassedThrough(): \Iterator {
    yield 'one group' => [
      ['steps' => ['javascript' => ['enabled' => FALSE]]],
      ['javascript' => ['enabled' => FALSE]],
    ];

    yield 'nested values are kept as written' => [
      ['steps' => ['mapping' => ['groups' => ['paths' => ['Home' => '/']]]]],
      ['mapping' => ['groups' => ['paths' => ['Home' => '/']]]],
    ];

    yield 'a group no context composes is kept' => [
      ['steps' => ['nonexistent' => ['enabled' => FALSE]]],
      ['nonexistent' => ['enabled' => FALSE]],
    ];

    yield 'the AJAX timeout in the wait group' => [
      ['steps' => ['wait' => ['ajax_timeout' => 10]]],
      ['wait' => ['ajax_timeout' => 10]],
    ];

    yield 'no steps section yields an empty map' => [
      [],
      [],
    ];
  }

  /**
   * Tests the values the schema falls back to.
   *
   * @param string $name
   *   The configuration key to read.
   * @param mixed $expected
   *   The value the schema is expected to default to.
   */
  #[DataProvider('dataProviderSchemaDefaults')]
  public function testSchemaDefaults(string $name, mixed $expected): void {
    $parameters = $this->load([])->getParameter('behat_steps.parameters');

    $this->assertIsArray($parameters);
    $this->assertSame($expected, $parameters[$name]);
  }

  public static function dataProviderSchemaDefaults(): \Iterator {
    yield 'login_field' => ['login_field', 'name'];
    yield 'login_wait' => ['login_wait', 0];
    yield 'allowed_hosts' => ['allowed_hosts', NULL];
    yield 'credential_hosts' => ['credential_hosts', NULL];
    yield 'steps' => ['steps', []];
    yield 'text' => [
      'text',
      [
        'login_url' => '/user',
        'logout_url' => '/user/logout',
        'logout_confirm_url' => '/user/logout/confirm',
        'login' => 'Log in',
        'logout' => 'Log out',
        'password_field' => 'Password',
        'username_field' => 'Username',
      ],
    ];
    yield 'selectors' => [
      'selectors',
      [
        'login_form_selector' => 'form#user-login,form#user-login-form',
        'logged_in_selector' => 'body.logged-in,body.user-logged-in',
      ],
    ];
  }

  /**
   * Tests that each option listing hosts reaches the parameters.
   *
   * @param array<array-key, string>|null $hosts
   *   The option's value.
   * @param array<int, string>|null $expected
   *   The value the parameters are expected to hold.
   */
  #[DataProvider('dataProviderHostListsReachTheParameters')]
  public function testHostListsReachTheParameters(?array $hosts, ?array $expected): void {
    $container = $this->load(['allowed_hosts' => $hosts, 'credential_hosts' => $hosts]);
    $parameters = $container->getParameter('behat_steps.parameters');

    $this->assertIsArray($parameters);
    $this->assertSame($expected, $parameters['allowed_hosts']);
    $this->assertSame($expected, $parameters['credential_hosts']);
    $this->assertSame($expected, $container->getParameter(BehatStepsExtension::CREDENTIAL_HOSTS_PARAMETER));
  }

  public static function dataProviderHostListsReachTheParameters(): \Iterator {
    yield 'no value' => [NULL, NULL];
    yield 'an empty list' => [[], []];
    yield 'host names' => [['sso.example.com', 'localhost', 'my_service'], ['sso.example.com', 'localhost', 'my_service']];
    yield 'IP addresses' => [['127.0.0.1', '[::1]'], ['127.0.0.1', '[::1]']];
    yield 'a keyed list' => [['sso' => 'sso.example.com'], ['sso.example.com']];
  }

  #[DataProvider('dataProviderMalformedAllowedHostsAreRejected')]
  public function testMalformedAllowedHostsAreRejected(mixed $hosts, string $expected_message): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->load(['allowed_hosts' => $hosts]);
  }

  public static function dataProviderMalformedAllowedHostsAreRejected(): \Iterator {
    $message = 'The "allowed_hosts" list under "behat_steps" holds %s, which is not a host name.';

    yield 'a string' => ['sso.example.com', 'The "allowed_hosts" setting under "behat_steps" is not a list. Write each host as an entry of a list.'];
    yield 'a boolean' => [FALSE, 'The "allowed_hosts" setting under "behat_steps" is not a list.'];
    yield 'a scheme' => [['https://sso.example.com'], sprintf($message, '"https://sso.example.com"')];
    yield 'a port' => [['sso.example.com:8080'], sprintf($message, '"sso.example.com:8080"')];
    yield 'a path' => [['sso.example.com/login'], sprintf($message, '"sso.example.com/login"')];
    yield 'a wildcard' => [['*.example.com'], sprintf($message, '"*.example.com"')];
    yield 'a trailing line break' => [["sso.example.com\n"], sprintf($message, "\"sso.example.com\n\"")];
    yield 'an empty name' => [[''], sprintf($message, '""')];
    yield 'an IPv6 address with too few groups' => [['[1]'], sprintf($message, '"[1]"')];
    yield 'an IPv6 address with too many colons' => [['[:::]'], sprintf($message, '"[:::]"')];
    yield 'an IPv4 address in brackets' => [['[127.0.0.1]'], sprintf($message, '"[127.0.0.1]"')];
    yield 'an IPv6 address without brackets' => [['::1'], sprintf($message, '"::1"')];
    yield 'a malformed entry after a valid one' => [['sso.example.com', 8080], sprintf($message, 'a value of the type "int"')];
  }

  public function testMessageSelectorsAtTheirFormerPathAreRejected(): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The "selectors: messages:" setting under "behat_steps" moved to "steps: message: selectors:". Move each severity selector across.');

    $this->load(['selectors' => ['messages' => ['error' => '.messages--error']]]);
  }

  /**
   * Tests that a 'log_in' or 'log_out' text key fails, naming its replacement.
   *
   * @param array<string, mixed> $config
   *   The extension configuration, before schema normalization.
   * @param string $expected_message
   *   The message the configuration is expected to fail with.
   */
  #[DataProvider('dataProviderRenamedTextKeysAreRejected')]
  public function testRenamedTextKeysAreRejected(array $config, string $expected_message): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->load($config);
  }

  public static function dataProviderRenamedTextKeysAreRejected(): \Iterator {
    $log_in = 'The "text: log_in:" setting under "behat_steps" moved to "text: login:". Rename the key; its value is unchanged.';
    $log_out = 'The "text: log_out:" setting under "behat_steps" moved to "text: logout:". Rename the key; its value is unchanged.';

    yield 'log_in' => [['text' => ['log_in' => 'Sign in']], $log_in];
    yield 'log_out' => [['text' => ['log_out' => 'Sign out']], $log_out];
    yield 'log_in with no value' => [['text' => ['log_in' => NULL]], $log_in];
    yield 'log_out with no value' => [['text' => ['log_out' => NULL]], $log_out];
    yield 'log_in beside login' => [['text' => ['login' => 'Sign in', 'log_in' => 'Sign in']], $log_in];
    yield 'log_out beside logout' => [['text' => ['logout' => 'Sign out', 'log_out' => 'Sign out']], $log_out];
    yield 'log-in spelled with a dash' => [['text' => ['log-in' => 'Sign in']], $log_in];
  }

  public function testTextTheTreeDoesNotDeclareIsKept(): void {
    $parameters = $this->load(['text' => ['acme_greeting' => 'Hello']])->getParameter('behat_steps.parameters');

    $this->assertIsArray($parameters);
    $this->assertSame('Hello', $parameters['text']['acme_greeting']);
  }

  /**
   * Tests that a 'drivers' key fails, naming 'backends' in its place.
   *
   * @param array<string, mixed> $config
   *   The extension configuration, before schema normalization.
   */
  #[DataProvider('dataProviderDriversKeyIsRejected')]
  public function testDriversKeyIsRejected(array $config): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The "drivers" setting under "behat_steps" moved to "backends". Rename the key; its entries are unchanged.');

    $this->load($config);
  }

  public static function dataProviderDriversKeyIsRejected(): \Iterator {
    yield 'a list' => [['drivers' => ['drupal', 'blackbox']]];
    yield 'a keyed list' => [['drivers' => ['api' => 'drupal']]];
    yield 'a scalar' => [['drivers' => 'drupal']];
    yield 'no value' => [['drivers' => NULL]];
    yield 'beside a backends list' => [['backends' => ['blackbox'], 'drivers' => ['blackbox']]];
  }

  public function testSelectorTheTreeDoesNotDeclareIsKept(): void {
    $parameters = $this->load(['selectors' => ['acme_banner' => '.acme-banner']])->getParameter('behat_steps.parameters');

    $this->assertIsArray($parameters);
    $this->assertSame('.acme-banner', $parameters['selectors']['acme_banner']);
  }

  public function testProcessSwapsInTheContextClassGenerator(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load([], $extension);

    $extension->process($container);

    $this->assertSame(ClassGenerator::class, $container->getDefinition(ContextExtension::CLASS_GENERATOR_TAG . '.simple')->getClass());
  }

  public function testProcessRegistersTheTaggedBackends(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['drupal' => ['drupal_root' => 'web']], $extension);

    $extension->process($container);

    $calls = $container->getDefinition('behat_steps.backend_registry')->getMethodCalls();
    $names = array_map(static fn(array $call): string => $call[0], $calls);

    $this->assertSame(['registerBackend', 'registerBackend'], $names);
  }

  public function testTheConfiguredBackendListReachesTheContainer(): void {
    $container = $this->load(['backends' => ['blackbox', 'api' => 'drupal'], 'drupal' => ['drupal_root' => 'web']]);

    $this->assertSame(['blackbox', 'api' => 'drupal'], $container->getParameter(BehatStepsExtension::BACKENDS_PARAMETER));
  }

  public function testAnOmittedBackendListReachesTheContainerAsEmpty(): void {
    $this->assertSame([], $this->load([])->getParameter(BehatStepsExtension::BACKENDS_PARAMETER));
  }

  /**
   * Tests that the experimental mode reaches the container.
   *
   * @param array<string, mixed> $config
   *   The extension configuration.
   * @param bool $expected
   *   Whether the container is expected to hold strict mode.
   */
  #[DataProvider('dataProviderTheExperimentalModeReachesTheContainer')]
  public function testTheExperimentalModeReachesTheContainer(array $config, bool $expected): void {
    $container = $this->load($config);

    $this->assertSame($expected, $container->getParameter(BehatStepsExtension::EXPERIMENTAL_STRICT_PARAMETER));
  }

  public static function dataProviderTheExperimentalModeReachesTheContainer(): \Iterator {
    yield 'left out' => [[], FALSE];
    yield 'a section without strict' => [['experimental' => []], FALSE];
    yield 'strict off' => [['experimental' => ['strict' => FALSE]], FALSE];
    yield 'strict on' => [['experimental' => ['strict' => TRUE]], TRUE];
  }

  /**
   * Tests the backend lists the configuration may declare.
   *
   * @param array<array-key, mixed> $backends
   *   The 'backends' list the configuration declares.
   */
  #[DataProvider('dataProviderProcessAcceptsValidBackendList')]
  public function testProcessAcceptsValidBackendList(array $backends): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['backends' => $backends, 'drupal' => ['drupal_root' => 'web']], $extension);

    $extension->process($container);

    $this->assertTrue($container->hasDefinition('behat_steps.backend_registry'));
  }

  public static function dataProviderProcessAcceptsValidBackendList(): \Iterator {
    yield 'bare entries' => [['drupal', 'blackbox']];
    yield 'aliased entries' => [['api' => 'drupal']];
    yield 'bare and aliased mixed' => [['blackbox', 'api' => 'drupal']];
    yield 'a name carrying a hyphen, an underscore and a digit' => [['api-2_b' => 'drupal']];
    yield 'a name matched without regard to case' => [['Drupal']];
    yield 'an omitted list' => [[]];
  }

  /**
   * Tests the backend lists the configuration may not declare.
   *
   * @param array<array-key, mixed> $backends
   *   The 'backends' list the configuration declares.
   * @param string $expected_message
   *   Part of the message the build is expected to fail with.
   */
  #[DataProvider('dataProviderProcessRejectsInvalidBackendList')]
  public function testProcessRejectsInvalidBackendList(array $backends, string $expected_message): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['drupal' => ['drupal_root' => 'web']], $extension);
    $container->setParameter(BehatStepsExtension::BACKENDS_PARAMETER, $backends);

    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage($expected_message);

    $extension->process($container);
  }

  public static function dataProviderProcessRejectsInvalidBackendList(): \Iterator {
    yield 'an unregistered backend' => [['ghost'], 'The "backends" list under "behat_steps" names the backend "ghost", which is not registered. Registered backends: blackbox, drupal.'];
    yield 'an unregistered backend behind an alias' => [['api' => 'ghost'], 'which is not registered'];
    yield 'a tag name carrying a space' => [['my backend' => 'drupal'], 'so that "@backend:my backend" is a valid tag'];
    yield 'a tag name carrying a colon' => [['my:backend' => 'drupal'], 'so that "@backend:my:backend" is a valid tag'];
    yield 'a tag name carrying a trailing newline' => [["api\n" => 'drupal'], 'A backend name may hold only letters, digits'];
    yield 'an entry that is not a name' => [[['drupal']], 'holds an entry that is not a backend name'];
    yield 'an empty entry' => [[''], 'holds an entry that is not a backend name'];
    yield 'the same name twice' => [['drupal', 'drupal'], 'names "drupal" twice'];
    yield 'two names differing only by case' => [['drupal', 'Drupal'], 'names "drupal" twice'];
    yield 'two aliases differing only by case' => [['api' => 'drupal', 'API' => 'blackbox'], 'names "api" twice'];
  }

  public function testTheSameBackendMayCarryTwoDistinctNames(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['backends' => ['api' => 'drupal', 'web' => 'drupal'], 'drupal' => ['drupal_root' => 'web']], $extension);

    $extension->process($container);

    $this->assertTrue($container->hasDefinition('behat_steps.backend_registry'));
  }

  public function testProcessSkipsValidationWithoutTheBackendsParameter(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['drupal' => ['drupal_root' => 'web']], $extension);
    $container->getParameterBag()->remove(BehatStepsExtension::BACKENDS_PARAMETER);

    $extension->process($container);

    $this->assertTrue($container->hasDefinition('behat_steps.backend_registry'));
  }

  public function testProcessSkipsValidationWhenTheParameterIsNotList(): void {
    $extension = new BehatStepsExtension();
    $container = $this->load(['drupal' => ['drupal_root' => 'web']], $extension);
    $container->setParameter(BehatStepsExtension::BACKENDS_PARAMETER, 'drupal');

    $extension->process($container);

    $this->assertTrue($container->hasDefinition('behat_steps.backend_registry'));
  }

  public function testTheSchemaRefusesBackendListThatIsNotList(): void {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('behat_steps.backends');

    $this->load(['backends' => 'drupal']);
  }

  /**
   * Runs a raw configuration array through the schema and into a container.
   *
   * @param array<string, mixed> $config
   *   The extension configuration, before schema normalization.
   * @param \DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension|null $extension
   *   The extension to load with, when the test needs it afterwards.
   */
  protected function load(array $config, ?BehatStepsExtension $extension = NULL): ContainerBuilder {
    $extension ??= new BehatStepsExtension();

    $builder = new ArrayNodeDefinition(BehatStepsExtension::CONFIG_KEY);
    $extension->configure($builder);
    $tree = $builder->getNode(TRUE);

    $container = new ContainerBuilder();
    $extension->load($container, $tree->finalize($tree->normalize($config)));

    return $container;
  }

  /**
   * Returns Mink's extension after the given extension initialized against it.
   *
   * @param \DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension $extension
   *   The extension to initialize.
   */
  protected function initializeMink(BehatStepsExtension $extension): MinkExtension {
    $mink = new MinkExtension();

    $extension->initialize(new ExtensionManager([$mink]));

    return $mink;
  }

  /**
   * Processes the extension against Mink sessions and returns their drivers.
   *
   * @param array<string, mixed> $config
   *   The extension configuration.
   * @param array<array-key, mixed> $sessions
   *   The Mink sessions, before schema normalization.
   * @param class-string|null $driver_class
   *   The driver class to give every session first, or NULL to keep Mink's.
   * @param string $base_url
   *   The site's base URL.
   *
   * @return array<array-key, \Symfony\Component\DependencyInjection\Definition>
   *   The driver definitions, keyed by session name.
   */
  protected function processSessions(array $config, array $sessions, ?string $driver_class = NULL, string $base_url = 'http://example.com'): array {
    $extension = new BehatStepsExtension();
    $mink = $this->initializeMink($extension);
    $mink->registerDriverFactory(new ChromeFactory());
    $container = $this->load($config, $extension);
    $mink->load($container, $this->processMinkConfig($mink, ['base_url' => $base_url, 'sessions' => $sessions]));

    $drivers = [];

    foreach ($container->getDefinition('mink')->getMethodCalls() as [, [$name, $session]]) {
      $this->assertInstanceOf(Definition::class, $session);
      $driver = $session->getArgument(0);
      $this->assertInstanceOf(Definition::class, $driver);
      $drivers[$name] = $driver_class === NULL ? $driver : $driver->setClass($driver_class);
    }

    $extension->process($container);

    return $drivers;
  }

  /**
   * Runs a raw Mink configuration array through Mink's schema.
   *
   * @param \Behat\MinkExtension\ServiceContainer\MinkExtension $mink
   *   The Mink extension whose schema to apply.
   * @param array<string, mixed> $config
   *   The Mink configuration, before schema normalization.
   *
   * @return array<string, mixed>
   *   The processed configuration.
   */
  protected function processMinkConfig(MinkExtension $mink, array $config): array {
    $builder = new ArrayNodeDefinition('mink');
    $mink->configure($builder);
    $tree = $builder->getNode(TRUE);

    $processed = $tree->finalize($tree->normalize($config));
    $this->assertIsArray($processed);

    return $processed;
  }

  /**
   * Returns the driver factories Mink's extension holds, keyed by driver name.
   *
   * @param \Behat\MinkExtension\ServiceContainer\MinkExtension $mink
   *   The Mink extension to read.
   *
   * @return array<string, \Behat\MinkExtension\ServiceContainer\Driver\DriverFactory>
   *   The registered factories.
   */
  protected function readBrowserDriverFactories(MinkExtension $mink): array {
    $factories = (new \ReflectionProperty(MinkExtension::class, 'driverFactories'))->getValue($mink);
    $this->assertIsArray($factories);

    return $factories;
  }

}
