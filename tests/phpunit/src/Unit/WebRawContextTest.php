<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use Behat\Testwork\Environment\Environment;
use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrushBackendInterface;
use DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException;
use DrevOps\BehatSteps\Backend\Random\RandomGenerator;
use DrevOps\BehatSteps\Extension\Auth\BasicAuthenticatorInterface;
use DrevOps\BehatSteps\Extension\Browser\Adapter\ChromeAdapter;
use DrevOps\BehatSteps\Extension\Context\BackendAwareInterface;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactoryInterface;
use DrevOps\BehatSteps\Extension\Http\HttpIdentity;
use DrevOps\BehatSteps\Extension\Http\ScopedCookieJar;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\PrerequisiteContext;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\SamplePrerequisiteTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\StepPrerequisiteTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpClient\ScopingHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Tests the plumbing every shipped context inherits.
 */
#[CoversClass(WebRawContext::class)]
class WebRawContextTest extends UnitTestCase {

  public function testImplementsBackendAwareInterface(): void {
    $this->assertInstanceOf(BackendAwareInterface::class, new WebRawContext());
  }

  /**
   * Tests that an uninitialized context reports what it is missing.
   *
   * @param string $method
   *   The accessor to call on an uninitialized context.
   * @param string $expected_message
   *   The message the accessor is expected to throw with.
   */
  #[DataProvider('dataProviderUninitializedContextNamesMissingCollaborator')]
  public function testUninitializedContextNamesMissingCollaborator(string $method, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    (new WebRawContext())->{$method}();
  }

  public static function dataProviderUninitializedContextNamesMissingCollaborator(): \Iterator {
    yield 'backend registry' => ['getBackendRegistry', 'The backend registry is available only after Behat has initialized the context.'];
    yield 'basic authenticator' => ['getBasicAuthenticator', 'The basic authenticator is available only after Behat has initialized the context.'];
  }

  public function testTheBackendComesFromTheRegistry(): void {
    $backend = $this->createMock(BackendInterface::class);
    $context = $this->createContext($backend);

    $this->assertSame($backend, $context->getBackend('test'));
    $this->assertSame($backend, $context->backendFor(BackendInterface::class));
  }

  public function testTheRandomGeneratorComesFromTheBackend(): void {
    $random = new RandomGenerator();
    $backend = $this->createMock(BackendInterface::class);
    $backend->method('getRandom')->willReturn($random);

    $this->assertSame($random, $this->createContext($backend)->getRandom());
  }

  public function testBackendForNamesTheCapabilityWhenNoBackendProvidesIt(): void {
    $context = $this->createContext($this->createMock(BackendInterface::class));

    $this->expectException(UnsupportedBackendActionException::class);
    $this->expectExceptionMessage(sprintf('No backend provides "%s".', ContentCapabilityInterface::class));

    $context->backendFor(ContentCapabilityInterface::class);
  }

  public function testBackendForBootstrapsOnceAndReturnsTheBackend(): void {
    $backend = $this->createMock(DrupalBackendInterface::class);
    $backend->method('isBootstrapped')->willReturnOnConsecutiveCalls(FALSE, TRUE);
    $backend->expects($this->once())->method('bootstrap');

    $context = $this->createContext($backend);

    $first = $context->backendFor(ContentCapabilityInterface::class);
    $second = $context->backendFor(ContentCapabilityInterface::class);

    $this->assertSame($backend, $first);
    $this->assertSame($backend, $second);
  }

  public function testHttpClientFactoryIsTheInjectedOne(): void {
    $factory = $this->createMock(HttpClientFactoryInterface::class);
    $context = new WebRawContext();

    $context->setHttpClientFactory($factory);

    $this->assertSame($factory, $context->getHttpClientFactory());
  }

  public function testHttpClientFactoryDefaultsToStandaloneOne(): void {
    $context = new WebRawContext();

    $factory = $context->getHttpClientFactory();

    $this->assertInstanceOf(HttpClientFactory::class, $factory);
    $this->assertSame($factory, $context->getHttpClientFactory());
  }

  public function testStandaloneHttpClientFactoryKeepsCredentialsOutOfTheUrl(): void {
    $context = new WebRawContext();
    $context->setMinkParameters(['base_url' => 'http://bob:pw@example.com']);
    $received = NULL;
    $factory = $context->getHttpClientFactory();
    $this->assertInstanceOf(HttpClientFactory::class, $factory);

    $browser = $factory->withTransport(static function (HttpClientInterface $transport) use (&$received): HttpClientInterface {
      $received = $transport;

      return new MockHttpClient(new MockResponse('Page'));
    })->createBare();
    $browser->request('GET', 'http://bob:pw@example.com/page');

    $this->assertInstanceOf(ScopingHttpClient::class, $received);
    $this->assertSame('http://example.com/page', $browser->getInternalRequest()->getUri());
  }

  public function testHttpPageClientIsTheSessionBrowser(): void {
    $browser = new HttpBrowser(new MockHttpClient());

    $this->assertSame($browser, $this->createBrowserKitContext($browser)->httpPageClient());
  }

  public function testHttpPageClientIsUnsupportedWithoutPhpBrowser(): void {
    $mink = new Mink(['default' => new Session($this->createMock(DriverInterface::class))]);
    $mink->setDefaultSessionName('default');
    $context = new WebRawContext();
    $context->setMink($mink);

    $this->expectException(UnsupportedDriverActionException::class);

    $context->httpPageClient();
  }

  public function testHttpBareClientComesFromTheFactory(): void {
    $browser = new HttpBrowser(new MockHttpClient());
    $factory = $this->createMock(HttpClientFactoryInterface::class);
    $factory->expects($this->once())->method('createBare')->with(['timeout' => 5])->willReturn($browser);
    $context = new WebRawContext();
    $context->setHttpClientFactory($factory);

    $this->assertSame($browser, $context->httpBareClient(['timeout' => 5]));
  }

  public function testHttpDetachedClientCarriesTheSessionIdentity(): void {
    $page = new MockResponse('<html><body>Page</body></html>', ['response_headers' => ['Set-Cookie: SESS=abc; path=/']]);
    $context = $this->createBrowserKitContext(new HttpBrowser(new MockHttpClient($page)));
    $context->getSession()->visit('http://example.com/page');
    $context->requestHeadersSet('X-Token', 't1');

    $basic_authenticator = $this->createMock(BasicAuthenticatorInterface::class);
    $basic_authenticator->method('findCredentials')->willReturn(['username' => 'bob', 'password' => 'pw']);
    $context->setBasicAuthenticator($basic_authenticator);

    $identity = $this->captureDetachedIdentity($context);

    $this->assertSame(['SESS' => 'abc'], $identity->cookies);
    $this->assertSame('http://example.com/page', $identity->cookieUrl);
    $this->assertSame(['X-Token' => 't1'], $identity->headers);
    $this->assertSame(['username' => 'bob', 'password' => 'pw'], $identity->credentials);
  }

  public function testHttpDetachedClientCarriesOnlyTheCookiesOfThePageHost(): void {
    $page = $this->createStub(ChromePage::class);
    $page->method('send')->willReturn([
      'cookies' => [
        ['name' => 'host', 'value' => '1', 'domain' => 'www.example.com', 'secure' => TRUE],
        ['name' => 'parent', 'value' => '2', 'domain' => '.Example.com'],
        ['name' => 'iframe', 'value' => '3', 'domain' => 'widget.example.org'],
        ['name' => 'suffix', 'value' => '4', 'domain' => 'ample.com'],
        ['name' => 'parent_host', 'value' => '4', 'domain' => 'example.com'],
        ['name' => 'unknown', 'value' => '5'],
        ['name' => 'twice', 'value' => '6', 'domain' => '.example.com', 'secure' => TRUE],
        ['name' => 'twice', 'value' => '7', 'domain' => 'www.example.com'],
        ['name' => 'widened', 'value' => '8', 'domain' => 'www.example.com'],
        ['name' => 'widened', 'value' => '9', 'domain' => '.www.example.com'],
      ],
    ]);
    $driver = $this->createStub(ChromeDriver::class);
    $driver->method('getCurrentUrl')->willReturn('http://www.example.com/page');
    (new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY))->setValue($driver, $page);

    $mink = new Mink(['default' => new Session($driver)]);
    $mink->setDefaultSessionName('default');
    $context = new WebRawContext();
    $context->setMink($mink);

    $identity = $this->captureDetachedIdentity($context);

    $this->assertSame(['host' => '1', 'parent' => '2', 'unknown' => '5', 'twice' => '7', 'widened' => '9'], $identity->cookies);
    $this->assertSame(['host'], $identity->secureCookies);
    $this->assertSame(['parent' => '.example.com', 'widened' => '.www.example.com'], $identity->cookieDomains);
  }

  public function testHttpDetachedClientCarriesTheCookiesOfAnIpv6Host(): void {
    $page = new MockResponse('<html><body>Page</body></html>', ['response_headers' => ['Set-Cookie: SESS=abc; path=/']]);
    $jar = new ScopedCookieJar();
    $context = $this->createBrowserKitContext(new HttpBrowser(new MockHttpClient($page), NULL, $jar));
    $context->getSession()->visit('http://[0:0:0:0:0:0:0:1]/page');

    $this->assertSame(['SESS' => 'abc'], $this->captureDetachedIdentity($context)->cookies);
  }

  public function testHttpDetachedClientBeforeAnyPageCarriesNoCookies(): void {
    $context = $this->createBrowserKitContext(new HttpBrowser(new MockHttpClient()));

    $identity = $this->captureDetachedIdentity($context);

    $this->assertSame([], $identity->cookies);
    $this->assertNull($identity->cookieUrl);
    $this->assertNull($identity->credentials);
  }

  public function testHttpRestSessionUsesDeclaredSession(): void {
    $rest = new Session($this->createMock(DriverInterface::class));
    $mink = new Mink(['default' => new Session($this->createMock(DriverInterface::class)), 'rest' => $rest]);
    $factory = $this->createMock(HttpClientFactoryInterface::class);
    $factory->expects($this->never())->method('createDetached');
    $context = new WebRawContext();
    $context->setMink($mink);
    $context->setHttpClientFactory($factory);

    $this->assertSame($rest, $context->httpRestSession());
  }

  public function testHttpRestSessionBuildsSessionOnFirstUse(): void {
    $browser = new HttpBrowser(new MockHttpClient());
    $identities = [];
    $factory = $this->createMock(HttpClientFactoryInterface::class);
    $factory->expects($this->once())->method('createDetached')->willReturnCallback(static function (HttpIdentity $identity) use ($browser, &$identities): HttpBrowser {
      $identities[] = $identity;

      return $browser;
    });

    $basic_authenticator = $this->createMock(BasicAuthenticatorInterface::class);
    $basic_authenticator->method('findCredentials')->willReturn(['username' => 'bob', 'password' => 'pw']);

    $mink = new Mink(['default' => new Session($this->createMock(DriverInterface::class))]);
    $context = new WebRawContext();
    $context->setMink($mink);
    $context->setMinkParameters(['base_url' => 'http://example.com']);
    $context->setHttpClientFactory($factory);
    $context->setBasicAuthenticator($basic_authenticator);

    $session = $context->httpRestSession();

    $this->assertSame($session, $context->httpRestSession());
    $this->assertSame($session, $mink->getSession('rest'));
    $driver = $session->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $this->assertSame($browser, $driver->getClient());
    $this->assertCount(1, $identities);
    $this->assertSame([], $identities[0]->cookies);
    $this->assertNull($identities[0]->cookieUrl);
    $this->assertSame([], $identities[0]->headers);
    $this->assertSame(['username' => 'bob', 'password' => 'pw'], $identities[0]->credentials);
  }

  public function testMinkResetsTheRestSession(): void {
    $browser = new HttpBrowser(new MockHttpClient(new MockResponse('', ['response_headers' => ['Set-Cookie: SESS=abc; path=/']])));
    $mink = new Mink(['default' => new Session($this->createStub(DriverInterface::class)), 'rest' => new Session(new BrowserKitDriver($browser))]);
    $context = new WebRawContext();
    $context->setMink($mink);

    $context->httpRestSession();
    $browser->request('GET', 'http://example.com/login');
    $this->assertCount(1, $browser->getCookieJar()->all());

    $mink->resetSessions();
    $this->assertSame([], $browser->getCookieJar()->all());
    $this->assertTrue($browser->getHistory()->isEmpty());
  }

  public function testPrerequisitesHoldWhenEveryDeclarationIsMet(): void {
    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);

    $context = $this->createPrerequisiteContext(['drupal' => $drupal]);
    $context->callAssertPrerequisites(SamplePrerequisiteTrait::class);

    $this->assertTrue($context->callPrerequisitesMet(SamplePrerequisiteTrait::class));
  }

  /**
   * Tests that the first unmet prerequisite fails with its message.
   *
   * @param array<string, class-string<\DrevOps\BehatSteps\Backend\BackendInterface>> $backends
   *   Backend interfaces to stub, keyed by the name the scenario lists each
   *   one under, in order.
   * @param bool $is_enabled
   *   What each stub reports for any module.
   * @param string $trait
   *   The trait whose prerequisites to assert.
   * @param bool $is_hook
   *   Whether a hook asserts the prerequisites, passing its scope.
   * @param class-string<\RuntimeException> $expected_exception
   *   The exception the assertion throws.
   * @param string $expected_message
   *   The whole message it throws with, compared exactly so a switch named
   *   where it should not be fails the test.
   */
  #[DataProvider('dataProviderUnmetPrerequisiteFails')]
  public function testUnmetPrerequisiteFails(array $backends, bool $is_enabled, string $trait, bool $is_hook, string $expected_exception, string $expected_message): void {
    $stubs = [];

    foreach ($backends as $name => $interface) {
      $stub = $this->createStub($interface);
      $stub->method('moduleIsEnabled')->willReturn($is_enabled);
      $stubs[$name] = $stub;
    }

    $context = $this->createPrerequisiteContext($stubs);

    $this->assertFalse($context->callPrerequisitesMet($trait));

    try {
      $context->callAssertPrerequisites($trait, $is_hook ? $this->createBeforeScenarioScope() : NULL);
      $this->fail('An unmet prerequisite did not fail.');
    }
    catch (\RuntimeException $exception) {
      $this->assertInstanceOf($expected_exception, $exception);
      $this->assertSame($expected_message, $exception->getMessage());
    }
  }

  public static function dataProviderUnmetPrerequisiteFails(): \Iterator {
    $switch_off = ' Meet the prerequisite, or switch SamplePrerequisiteTrait off with the "sample_prerequisite.enabled" option or the "@behat-steps-skip:SamplePrerequisiteTrait" tag.';

    yield 'no backend provides the capability, checked by a hook' => [
      ['drush' => DrushBackendInterface::class],
      TRUE,
      SamplePrerequisiteTrait::class,
      TRUE,
      UnsupportedBackendActionException::class,
      'SamplePrerequisiteTrait requires that a backend in the scenario\'s list provides "ContentCapabilityInterface", which does not hold. Backends available to this scenario, in order: drush.' . $switch_off,
    ];
    yield 'no backend listed, checked by a hook' => [
      [],
      TRUE,
      SamplePrerequisiteTrait::class,
      TRUE,
      UnsupportedBackendActionException::class,
      'SamplePrerequisiteTrait requires that a backend in the scenario\'s list provides "ContentCapabilityInterface", which does not hold. Backends available to this scenario, in order: none.' . $switch_off,
    ];
    yield 'a check fails for a trait that switches off, checked by a hook' => [
      ['drupal' => DrupalBackendInterface::class],
      FALSE,
      SamplePrerequisiteTrait::class,
      TRUE,
      \RuntimeException::class,
      'SamplePrerequisiteTrait requires that the "sample" module is enabled, which does not hold.' . $switch_off,
    ];
    yield 'no backend provides the capability, checked by a step' => [
      ['drush' => DrushBackendInterface::class],
      TRUE,
      SamplePrerequisiteTrait::class,
      FALSE,
      UnsupportedBackendActionException::class,
      'SamplePrerequisiteTrait requires that a backend in the scenario\'s list provides "ContentCapabilityInterface", which does not hold. Backends available to this scenario, in order: drush.',
    ];
    yield 'a check fails for a trait that switches off, checked by a step' => [
      ['drupal' => DrupalBackendInterface::class],
      FALSE,
      SamplePrerequisiteTrait::class,
      FALSE,
      \RuntimeException::class,
      'SamplePrerequisiteTrait requires that the "sample" module is enabled, which does not hold.',
    ];
    yield 'a check fails for a trait without a switch, checked by a hook' => [
      ['drupal' => DrupalBackendInterface::class],
      FALSE,
      StepPrerequisiteTrait::class,
      TRUE,
      \RuntimeException::class,
      'StepPrerequisiteTrait requires that the "step" module is enabled, which does not hold.',
    ];
    yield 'a check fails for a trait without a switch, checked by a step' => [
      ['drupal' => DrupalBackendInterface::class],
      FALSE,
      StepPrerequisiteTrait::class,
      FALSE,
      \RuntimeException::class,
      'StepPrerequisiteTrait requires that the "step" module is enabled, which does not hold.',
    ];
  }

  public function testReachedBackendAnswersBeforeFirstInList(): void {
    $drush = $this->createMock(DrushBackendInterface::class);
    $drush->expects($this->never())->method('moduleIsEnabled');

    $drupal = $this->createStub(DrupalBackendInterface::class);
    $drupal->method('moduleIsEnabled')->willReturn(TRUE);

    $this->assertTrue($this->createPrerequisiteContext(['drush' => $drush, 'drupal' => $drupal])->callPrerequisitesMet(SamplePrerequisiteTrait::class));
  }

  #[DataProvider('dataProviderAnyBackendForReusesReachedBackend')]
  public function testAnyBackendForReusesReachedBackend(bool $reach_drupal, string $expected): void {
    $backends = ['drush' => $this->createStub(DrushBackendInterface::class), 'drupal' => $this->createStub(DrupalBackendInterface::class)];
    $context = $this->createPrerequisiteContext($backends);

    if ($reach_drupal) {
      $context->backendFor(ContentCapabilityInterface::class);
    }

    $this->assertSame($backends[$expected], $context->callAnyBackendFor(ModuleCapabilityInterface::class));
  }

  public static function dataProviderAnyBackendForReusesReachedBackend(): \Iterator {
    yield 'a reached backend answers before the first listed' => [TRUE, 'drupal'];
    yield 'the first listed answers when none was reached' => [FALSE, 'drush'];
  }

  /**
   * Builds a context whose Mink session runs on the given BrowserKit browser.
   */
  protected function createBrowserKitContext(HttpBrowser $browser): WebRawContext {
    $mink = new Mink(['default' => new Session(new BrowserKitDriver($browser, 'http://example.com'))]);
    $mink->setDefaultSessionName('default');

    $context = new WebRawContext();
    $context->setMink($mink);

    return $context;
  }

  /**
   * Returns the identity the context hands the factory for a detached browser.
   */
  protected function captureDetachedIdentity(WebRawContext $context): HttpIdentity {
    $captured = NULL;

    $factory = $this->createMock(HttpClientFactoryInterface::class);
    $factory->expects($this->once())->method('createDetached')->willReturnCallback(static function (HttpIdentity $identity) use (&$captured): HttpBrowser {
      $captured = $identity;

      return new HttpBrowser(new MockHttpClient());
    });
    $context->setHttpClientFactory($factory);

    $context->httpDetachedClient();

    $this->assertInstanceOf(HttpIdentity::class, $captured);

    return $captured;
  }

  /**
   * Builds an initialized context over the given backend.
   *
   * @param \DrevOps\BehatSteps\Backend\BackendInterface $backend
   *   The backend the registry hands out.
   */
  protected function createContext(BackendInterface $backend): WebRawContext {
    $backend_registry = new BackendRegistry(['test' => $backend]);
    $backend_registry->setScenarioBackends(['test' => 'test']);
    $backend_registry->setEnvironment($this->createMock(Environment::class));

    $context = new WebRawContext();
    $context->setBackendRegistry($backend_registry);
    $context->setHookDispatcher($this->createHookDispatcher());
    $context->setBasicAuthenticator($this->createMock(BasicAuthenticatorInterface::class));

    return $context;
  }

  /**
   * Builds a context composing traits with prerequisites over backends.
   *
   * @param array<string, \DrevOps\BehatSteps\Backend\BackendInterface> $backends
   *   The backends the scenario lists, in order, keyed by name.
   */
  protected function createPrerequisiteContext(array $backends): PrerequisiteContext {
    $backend_registry = new BackendRegistry($backends);
    $names = array_keys($backends);
    $backend_registry->setScenarioBackends(array_combine($names, $names));

    $context = new PrerequisiteContext();
    $context->setBackendRegistry($backend_registry);

    return $context;
  }

}
