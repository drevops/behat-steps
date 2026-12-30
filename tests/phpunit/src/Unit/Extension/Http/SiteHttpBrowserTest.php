<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Auth\BasicAuthenticator;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\HttpIdentity;
use DrevOps\BehatSteps\Extension\Http\ScopedCookieJar;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests how every client sends the credentials in the base URL.
 *
 * CI runs this test on the lowest and the newest BrowserKit of each major.
 */
#[CoversClass(SiteHttpBrowser::class)]
#[CoversClass(HttpClientFactory::class)]
class SiteHttpBrowserTest extends UnitTestCase {

  /**
   * The base URL, whose password holds an encoded '@'.
   */
  protected const string BASE_URL = 'https://bob:p%40w@example.com';

  /**
   * The header the credentials in the base URL become.
   */
  protected const string SITE = 'Basic Ym9iOnBAdw==';

  /**
   * The requests the clients sent, in order.
   *
   * @var array<int, array{url: string, authorization: string|null, referer: string|null}>
   */
  protected array $requests = [];

  /**
   * The location each requested URL redirects to, keyed by URL.
   *
   * @var array<string, string>
   */
  protected array $redirects = [];

  /**
   * Tests that the credentials reach the site and no URL.
   *
   * @param string $client
   *   The client to send through.
   * @param string $url
   *   The URL requested.
   * @param array<string, string> $redirects
   *   The redirects, as location keyed by URL.
   * @param array<int, array{string, string|null}> $expected
   *   The URL and the 'Authorization' header of each request sent.
   */
  #[DataProvider('dataProviderCredentialsAreAnOption')]
  public function testCredentialsAreAnOption(string $client, string $url, array $redirects, array $expected): void {
    $this->redirects = $redirects;
    $browser = $this->createBrowser($client);

    $browser->request('GET', $url);

    $this->assertSame($expected, array_map(static fn(array $request): array => [$request['url'], $request['authorization']], $this->requests));
    $this->assertNull(parse_url($browser->getInternalRequest()->getUri(), PHP_URL_USER));
  }

  public static function dataProviderCredentialsAreAnOption(): \Iterator {
    $cases = [
      'the base URL joined with a path' => ['https://bob:p%40w@example.com/a', [], [['https://example.com/a', static::SITE]]],
      'an absolute URL of the site' => ['https://example.com/a', [], [['https://example.com/a', static::SITE]]],
      'an absolute URL in another letter case' => ['https://bob:p%40w@EXAMPLE.com:443/a', [], [['https://example.com/a', static::SITE]]],
      'a relative redirect' => ['https://bob:p%40w@example.com/a', ['https://example.com/a' => '/b'], [['https://example.com/a', static::SITE], ['https://example.com/b', static::SITE]]],
      'an absolute redirect' => ['https://bob:p%40w@example.com/a', ['https://example.com/a' => 'https://example.com/b'], [['https://example.com/a', static::SITE], ['https://example.com/b', static::SITE]]],
      'a redirect that repeats the credentials' => ['https://example.com/a', ['https://example.com/a' => 'https://bob:p%40w@example.com/b'], [['https://example.com/a', static::SITE], ['https://example.com/b', static::SITE]]],
      'a redirect to HTTPS' => ['http://example.com/a', ['http://example.com/a' => 'https://example.com/a'], [['http://example.com/a', NULL], ['https://example.com/a', static::SITE]]],
      'a redirect through another host' => [
        'https://example.com/a',
        ['https://example.com/a' => 'https://sso.test/', 'https://sso.test/' => 'https://example.com/b'],
        [['https://example.com/a', static::SITE], ['https://sso.test/', NULL], ['https://example.com/b', static::SITE]],
      ],
      'a redirect from another host' => ['https://sso.test/', ['https://sso.test/' => 'https://example.com/b'], [['https://sso.test/', NULL], ['https://example.com/b', static::SITE]]],
      'another host' => ['https://cdn.test/a', [], [['https://cdn.test/a', NULL]]],
      'another port of the host' => ['https://example.com:8443/a', [], [['https://example.com:8443/a', NULL]]],
      'a host the site is a prefix of' => ['https://example.com.evil.test/a', [], [['https://example.com.evil.test/a', NULL]]],
    ];

    foreach (['bare', 'detached', 'rest', 'page'] as $client) {
      foreach ($cases as $name => $case) {
        yield $client . ', ' . $name => [$client, ...$case];
      }
    }
  }

  /**
   * Tests that a link and the 'Referer' header carry no credentials.
   */
  #[DataProvider('dataProviderLinkOfPageCarriesNoCredentials')]
  public function testLinkOfPageCarriesNoCredentials(string $client): void {
    $browser = $this->createBrowser($client);

    $browser->request('GET', static::BASE_URL . '/a');
    $browser->clickLink('Next');

    $this->assertSame(['url' => 'https://example.com/next', 'authorization' => static::SITE, 'referer' => 'https://example.com/a'], $this->requests[1]);
  }

  public static function dataProviderLinkOfPageCarriesNoCredentials(): \Iterator {
    yield 'bare' => ['bare'];
    yield 'detached' => ['detached'];
    yield 'rest' => ['rest'];
    yield 'page' => ['page'];
  }

  /**
   * Tests how much of the last page's URL another origin receives.
   */
  #[DataProvider('dataProviderRefererOfAnotherOriginHoldsNoPath')]
  public function testRefererOfAnotherOriginHoldsNoPath(string $client): void {
    $this->redirects = ['https://example.com/go' => 'https://sso.test/login'];
    $browser = $this->createBrowser($client);

    $browser->request('GET', static::BASE_URL . '/a?token=t1');
    $browser->request('GET', 'https://example.com/b');
    $browser->request('GET', 'https://cdn.test/');
    $browser->request('GET', 'https://example.com/a?token=t1');
    $browser->request('GET', 'https://example.com/go');
    $browser->request('GET', 'https://cdn.test/', [], [], ['HTTP_REFERER' => 'https://example.com/own']);

    $this->assertSame([NULL, 'https://example.com/a?token=t1', 'https://example.com/', 'https://cdn.test/', 'https://example.com/a?token=t1', 'https://example.com/', 'https://example.com/own'], array_column($this->requests, 'referer'));
  }

  public static function dataProviderRefererOfAnotherOriginHoldsNoPath(): \Iterator {
    yield from static::dataProviderLinkOfPageCarriesNoCredentials();
  }

  /**
   * Tests a session to which the basic authenticator applies the credentials.
   *
   * @param string $url
   *   The URL visited.
   * @param array<string, string> $redirects
   *   The redirects, as location keyed by URL.
   * @param array<int, array{string, string|null}> $expected
   *   The URL and the 'Authorization' header of each request sent.
   */
  #[DataProvider('dataProviderHeaderStaysOnItsOrigin')]
  public function testHeaderStaysOnItsOrigin(string $url, array $redirects, array $expected): void {
    $this->redirects = $redirects;
    /** @var \Symfony\Component\BrowserKit\AbstractBrowser<object, object> $browser */
    $browser = $this->createBrowser('page');
    $session = new Session(new BrowserKitDriver($browser, static::BASE_URL));
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');
    (new BasicAuthenticator($mink, ['base_url' => static::BASE_URL]))->applyBasicAuth();

    $session->visit($url);

    $this->assertSame($expected, array_map(static fn(array $request): array => [$request['url'], $request['authorization']], $this->requests));
    $this->assertSame($expected[count($expected) - 1][0], $session->getCurrentUrl());
  }

  public static function dataProviderHeaderStaysOnItsOrigin(): \Iterator {
    yield 'the same origin' => ['https://bob:p%40w@example.com/a', ['https://example.com/a' => '/b'], [['https://example.com/a', static::SITE], ['https://example.com/b', static::SITE]]];
    yield 'another host' => ['https://example.com/a', ['https://example.com/a' => 'https://evil.test/'], [['https://example.com/a', static::SITE], ['https://evil.test/', NULL]]];
    yield 'another host and back' => [
      'https://example.com/a',
      ['https://example.com/a' => 'https://sso.test/', 'https://sso.test/' => 'https://example.com/b'],
      [['https://example.com/a', static::SITE], ['https://sso.test/', NULL], ['https://example.com/b', static::SITE]],
    ];
    yield 'no encryption' => ['https://example.com/a', ['https://example.com/a' => 'http://example.com/a'], [['https://example.com/a', static::SITE], ['http://example.com/a', NULL]]];
  }

  public function testFailedRedirectLeavesTheNextRequestUntouched(): void {
    $this->redirects = ['https://example.com/a' => '/a'];
    $browser = $this->createBrowser('page');
    $browser->setMaxRedirects(1);

    try {
      $browser->request('GET', 'https://example.com/a');
      $this->fail('The browser followed an endless redirect.');
    }
    catch (\LogicException $exception) {
      $this->assertStringContainsString('redirections was reached', $exception->getMessage());
    }

    $browser->request('GET', 'https://api.test/', [], [], ['HTTP_AUTHORIZATION' => 'Bearer t1']);

    $this->assertSame(['Bearer t1'], array_slice(array_column($this->requests, 'authorization'), -1));
  }

  public function testFollowRedirectToUsesTheGivenUrl(): void {
    $this->redirects = ['https://example.com/a' => '/b'];
    $browser = $this->createBrowser('page');
    $this->assertInstanceOf(SiteHttpBrowser::class, $browser);
    $browser->followRedirects(FALSE);
    $browser->request('GET', 'https://example.com/a');

    $browser->followRedirectTo('https://example.com/c');

    $this->assertSame('https://example.com/c', $browser->getInternalRequest()->getUri());
    $this->expectException(\LogicException::class);
    $this->expectExceptionMessage('The request was not redirected.');

    $browser->followRedirectTo('https://example.com/d');
  }

  /**
   * Tests that credentials the base URL does not hold stay as written.
   *
   * @param string|null $base_url
   *   The base URL.
   * @param string $url
   *   The URL requested, which the browser is expected to report unchanged.
   */
  #[DataProvider('dataProviderOtherCredentialsStayInTheUrl')]
  public function testOtherCredentialsStayInTheUrl(?string $base_url, string $url): void {
    $browser = new SiteHttpBrowser($this->createClient(), NULL, NULL, $base_url);

    $browser->request('GET', $url);

    $this->assertSame($url, $browser->getInternalRequest()->getUri());
  }

  public static function dataProviderOtherCredentialsStayInTheUrl(): \Iterator {
    yield 'another user of the site' => [static::BASE_URL, 'https://alice:pw@example.com/a'];
    yield 'another password' => [static::BASE_URL, 'https://bob:other@example.com/a'];
    yield 'the same credentials on another host' => [static::BASE_URL, 'https://bob:p%40w@api.test/a'];
    yield 'a base URL without credentials' => ['https://example.com', 'https://bob:pw@example.com/a'];
    yield 'no base URL' => [NULL, 'https://bob:pw@example.com/a'];
    yield 'a host the client encodes' => ['https://bob:pw@bücher.example', 'https://bob:pw@bücher.example/a'];
  }

  /**
   * Tests which credentials win when the session options declare their own.
   *
   * @param array<string, mixed> $options
   *   The options of the session.
   * @param string $expected
   *   The 'Authorization' header expected.
   */
  #[DataProvider('dataProviderDeclaredCredentialsReplaceTheSiteOnes')]
  public function testDeclaredCredentialsReplaceTheSiteOnes(array $options, string $expected): void {
    foreach (['bare', 'page'] as $client) {
      $this->createBrowser($client, $options)->request('GET', static::BASE_URL . '/a');
    }

    $this->assertSame([$expected, $expected], array_column($this->requests, 'authorization'));
    $this->assertSame(['https://example.com/a', 'https://example.com/a'], array_column($this->requests, 'url'));
  }

  public static function dataProviderDeclaredCredentialsReplaceTheSiteOnes(): \Iterator {
    yield 'basic' => [['auth_basic' => ['api', 'secret']], 'Basic ' . base64_encode('api:secret')];
    yield 'bearer' => [['auth_bearer' => 't1'], 'Bearer t1'];
    yield 'header' => [['headers' => ['Authorization' => 'Bearer t2']], 'Bearer t2'];
    yield 'none' => [['timeout' => 5], static::SITE];
  }

  /**
   * Tests that credentials of another user in the URL are the ones sent.
   */
  #[DataProvider('dataProviderCredentialsOfAnotherUserAreSent')]
  public function testCredentialsOfAnotherUserAreSent(string $client): void {
    // HttpClient versions differ in whether the URL keeps the credentials.
    $this->redirects = ['https://example.com/a' => 'https://sso.test/', 'https://alice:pw@example.com/a' => 'https://sso.test/'];
    $browser = $this->createBrowser($client);

    $browser->request('GET', 'https://alice:pw@example.com/a');
    $browser->request('GET', 'https://alice:pw@example.com/b', [], [], ['HTTP_AUTHORIZATION' => 'Bearer t1']);

    $this->assertSame(['Basic ' . base64_encode('alice:pw'), NULL, 'Bearer t1'], array_column($this->requests, 'authorization'));
  }

  public static function dataProviderCredentialsOfAnotherUserAreSent(): \Iterator {
    yield 'bare' => ['bare'];
    yield 'detached' => ['detached'];
    yield 'rest' => ['rest'];
    yield 'page' => ['page'];
  }

  /**
   * Tests that the credentials of an API do not follow a redirect to the site.
   *
   * @param array<string, mixed> $options
   *   The options the session declares.
   */
  #[DataProvider('dataProviderDeclaredCredentialsDoNotFollowRedirectToTheSite')]
  public function testDeclaredCredentialsDoNotFollowRedirectToTheSite(array $options): void {
    $this->redirects = ['https://api.test/a' => 'https://example.com/b', 'https://example.com/b' => '/c'];

    $this->createBrowser('page', $options)->request('GET', 'https://api.test/a');

    $this->assertCount(3, $this->requests);
    $this->assertSame([static::SITE, static::SITE], array_slice(array_column($this->requests, 'authorization'), 1));
  }

  public static function dataProviderDeclaredCredentialsDoNotFollowRedirectToTheSite(): \Iterator {
    yield 'basic' => [['auth_basic' => ['api', 'secret']]];
    yield 'bearer' => [['auth_bearer' => 't1']];
    yield 'header' => [['headers' => ['Authorization' => 'Bearer t2']]];
  }

  public function testPersistentHeaderStaysOffLaterRedirects(): void {
    $this->redirects = ['https://api.test/a' => 'https://sso.test/', 'https://sso.test/' => '/b'];
    $browser = $this->createBrowser('page');
    $browser->setServerParameter('HTTP_AUTHORIZATION', 'Bearer t1');

    $browser->request('GET', 'https://api.test/a');
    $browser->request('GET', 'https://api.test/c');

    $this->assertSame(['Bearer t1', NULL, NULL, 'Bearer t1'], array_column($this->requests, 'authorization'));
  }

  public function testPersistentHeaderStaysOnItsOrigin(): void {
    $this->redirects = ['https://example.com/a' => 'https://sso.test/'];
    $browser = $this->createBrowser('page');
    $browser->setServerParameter('HTTP_AUTHORIZATION', 'Bearer t1');

    $browser->request('GET', 'https://example.com/a');
    $browser->request('GET', 'https://example.com/b');

    $this->assertSame(['Bearer t1', NULL, 'Bearer t1'], array_column($this->requests, 'authorization'));
  }

  /**
   * Tests that credentials among the options of a client replace the site ones.
   *
   * @param array<string, mixed> $declared
   *   The options the session declares.
   * @param array<string, mixed> $options
   *   The options of the client.
   * @param string $expected
   *   The 'Authorization' header expected.
   */
  #[DataProvider('dataProviderClientOptionsReplaceTheSiteCredentials')]
  public function testClientOptionsReplaceTheSiteCredentials(array $declared, array $options, string $expected): void {
    $factory = new HttpClientFactory(HttpClientFactory::createTransport($declared, static::BASE_URL, $this->createClient()), static::BASE_URL);

    $factory->createBare($options)->request('GET', static::BASE_URL . '/a');
    $factory->createDetached(new HttpIdentity(), $options)->request('GET', static::BASE_URL . '/a');

    $this->assertSame([$expected, $expected], array_column($this->requests, 'authorization'));
  }

  public static function dataProviderClientOptionsReplaceTheSiteCredentials(): \Iterator {
    yield 'bearer' => [[], ['auth_bearer' => 't1'], 'Bearer t1'];
    yield 'basic' => [[], ['auth_basic' => ['api', 'secret']], 'Basic ' . base64_encode('api:secret')];
    yield 'basic over a declared bearer' => [['auth_bearer' => 't1'], ['auth_basic' => ['api', 'secret']], 'Basic ' . base64_encode('api:secret')];
    yield 'none' => [[], ['timeout' => 5], static::SITE];
  }

  public function testIdentityReplacesDeclaredCredentials(): void {
    $this->createBrowser('detached', ['auth_bearer' => 't1'])->request('GET', static::BASE_URL . '/a');
    $this->createBrowser('detached', ['auth_basic' => ['api', 'secret']])->request('GET', static::BASE_URL . '/a');

    $this->assertSame([static::SITE, static::SITE], array_column($this->requests, 'authorization'));
  }

  /**
   * Creates the browser behind a client.
   *
   * @param string $client
   *   The client: 'bare', 'detached', 'rest' or 'page'.
   * @param array<string, mixed> $options
   *   The options the 'browserkit_http' session declares.
   *
   * @return \Symfony\Component\BrowserKit\AbstractBrowser<covariant object, covariant object>
   *   The browser.
   */
  protected function createBrowser(string $client, array $options = []): AbstractBrowser {
    if ($client === 'page') {
      return new SiteHttpBrowser(HttpClientFactory::withSiteCredentials($this->createClient()->withOptions($options), $options, static::BASE_URL), NULL, new ScopedCookieJar(), static::BASE_URL);
    }

    $factory = new HttpClientFactory(HttpClientFactory::createTransport($options, static::BASE_URL, $this->createClient()), static::BASE_URL);

    if ($client === 'bare') {
      return $factory->createBare();
    }

    if ($client === 'detached') {
      return $factory->createDetached(new HttpIdentity(credentials: ['username' => 'bob', 'password' => 'p@w']));
    }

    $context = new WebRawContext();
    $context->setMink(new Mink());
    $context->setMinkParameters(['base_url' => static::BASE_URL]);
    $context->setHttpClientFactory($factory);
    $driver = $context->httpRestSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);

    return $driver->getClient();
  }

  /**
   * Creates a client that records each request and answers with a page.
   */
  protected function createClient(): MockHttpClient {
    return new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
      $this->requests[] = [
        'url' => $url,
        'authorization' => $this->findHeader($options, 'authorization'),
        'referer' => $this->findHeader($options, 'referer'),
      ];

      if (isset($this->redirects[$url])) {
        return new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: ' . $this->redirects[$url]]]);
      }

      return new MockResponse('<html><body><a href="/next">Next</a></body></html>', ['response_headers' => ['Content-Type: text/html']]);
    });
  }

  /**
   * Finds the value of a header among the options of a request.
   *
   * @param array<string, mixed> $options
   *   The options of the request.
   * @param string $name
   *   The header name, in lowercase.
   */
  protected function findHeader(array $options, string $name): ?string {
    $line = $options['normalized_headers'][$name][0] ?? NULL;

    return is_string($line) ? explode(': ', $line, 2)[1] : NULL;
  }

}
