<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Adapter;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use DrevOps\BehatSteps\Extension\Browser\Adapter\BrowserKitAdapter;
use DrevOps\BehatSteps\Extension\Http\ScopedCookieJar;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\Response;

/**
 * Tests the capabilities of a BrowserKit-based browser driver.
 */
#[CoversClass(BrowserKitAdapter::class)]
class BrowserKitAdapterTest extends UnitTestCase {

  public function testSupportsOnlyBrowserKitDrivers(): void {
    $this->assertTrue(BrowserKitAdapter::supports($this->createStub(BrowserKitDriver::class)));
    $this->assertFalse(BrowserKitAdapter::supports($this->createStub(DriverInterface::class)));
  }

  public function testCookieGetAllReturnsOneCookiePerNameForTheCurrentUrl(): void {
    $jar = new CookieJar();
    // Another site can set the same name and value.
    $jar->set(new Cookie('session', 'page', NULL, '/', 'other.example.org'));
    $jar->set(new Cookie('session', 'root', NULL, '/', 'example.com'));
    $jar->set(new Cookie('theme', 'dark', NULL, '/', '.example.com'));
    // A longer path is more specific, so it wins for a URL below it.
    $jar->set(new Cookie('session', 'page', NULL, '/page', 'example.com'));
    $jar->set(new Cookie('other', 'elsewhere', NULL, '/', 'other.example.org'));

    $adapter = new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://example.com/page/edit'));

    $this->assertSame([
      ['name' => 'session', 'value' => 'page', 'domain' => 'example.com', 'secure' => FALSE],
      ['name' => 'theme', 'value' => 'dark', 'domain' => '.example.com', 'secure' => FALSE],
    ], $adapter->cookieGetAll());
  }

  public function testHttpClientIsTheDriverClient(): void {
    $driver = $this->createBrowserKitDriver(new CookieJar(), 'http://example.com/');

    $this->assertSame($driver->getClient(), (new BrowserKitAdapter($driver))->httpClient());
  }

  public function testRequestHeaderSetIsPassedToTheDriver(): void {
    $driver = $this->createBrowserKitDriver(new CookieJar(), 'http://example.com/');
    $driver->expects($this->once())->method('setRequestHeader')->with('Accept', 'application/json');

    (new BrowserKitAdapter($driver))->requestHeaderSet('Accept', 'application/json');
  }

  public function testCookieGetAllLeavesOutTheHostCookiesOfTheParentDomain(): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie(['host=1; Path=/', 'shared=2; Path=/; Domain=example.com'], 'http://example.com/');

    $adapter = new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://www.example.com/'));

    $this->assertSame([['name' => 'shared', 'value' => '2', 'domain' => '.example.com', 'secure' => FALSE]], $adapter->cookieGetAll());
    $this->assertNull($adapter->cookieFindAttributes('host'));
  }

  public function testCookieDeleteLeavesTheHostCookieOfTheParentDomain(): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie(['id=host; Path=/page', 'id=shared; Path=/; Domain=example.com'], 'http://example.com/');

    (new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://www.example.com/page')))->cookieDelete('id');

    $this->assertSame(['id' => 'host'], $jar->allValues('http://example.com/page'));
  }

  public function testCookieFindAttributesReadsTheResponseOfDomainCookie(): void {
    $header = 'id=1; Path=/; Domain=example.com; Secure';
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie([$header], 'http://www.example.com/');

    $attributes = (new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://www.example.com/', [$header])))->cookieFindAttributes('id');

    $this->assertSame(['Secure' => TRUE, 'HttpOnly' => FALSE, 'SameSite' => ''], $attributes);
  }

  public function testCookieSetReachesOnlyTheHostOfTheOpenPage(): void {
    $jar = new ScopedCookieJar();

    (new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://example.com:8080/page/edit')))->cookieSet('region', 'a%20b');

    $this->assertSame(['region' => 'a%20b'], $jar->allValues('http://example.com/other', TRUE));
    $this->assertSame([], $jar->allValues('http://other.example.org/'));
    $this->assertSame([], $jar->allValues('http://sub.example.com/'));
    $this->assertFalse($jar->all()[0]->isHttpOnly(), 'The page can read the cookie.');
  }

  public function testCookieDeleteRemovesOnlyTheCookiesTheOpenPageSees(): void {
    $jar = new CookieJar();
    $jar->set(new Cookie('region', 'root', NULL, '/', 'example.com'));
    $jar->set(new Cookie('region', 'page', NULL, '/page', 'example.com'));
    $jar->set(new Cookie('region', 'admin', NULL, '/admin', 'example.com'));
    $jar->set(new Cookie('region', 'elsewhere', NULL, '/', 'other.example.org'));
    $jar->set(new Cookie('theme', 'dark', NULL, '/', 'example.com'));

    (new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'http://example.com/page/edit')))->cookieDelete('region');

    $values = array_map(static fn(Cookie $cookie): string => $cookie->getValue(), $jar->all());
    sort($values);

    $this->assertSame(['admin', 'dark', 'elsewhere'], $values);
  }

  /**
   * Tests the security attributes read for a cookie.
   *
   * @param string $url
   *   The URL of the open page.
   * @param array<int, string> $headers
   *   The 'Set-Cookie' headers of the last response.
   * @param array<string, bool|string|null>|null $expected
   *   The expected attributes.
   */
  #[DataProvider('dataProviderCookieFindAttributes')]
  public function testCookieFindAttributes(string $url, array $headers, ?array $expected): void {
    $jar = new CookieJar();
    $jar->updateFromSetCookie(['id=1; Path=/; HttpOnly; SameSite=Lax; Secure'], $url);

    $this->assertSame($expected, (new BrowserKitAdapter($this->createBrowserKitDriver($jar, $url, $headers)))->cookieFindAttributes('id'));
  }

  public static function dataProviderCookieFindAttributes(): \Iterator {
    $attributes = ['HttpOnly' => TRUE, 'SameSite' => 'Lax'];

    yield 'jar over HTTPS' => ['https://example.com/', [], ['Secure' => TRUE] + $attributes];
    yield 'response over HTTP' => ['http://example.com/', ['id=1; Path=/; HttpOnly; SameSite=Lax; Secure'], ['Secure' => TRUE] + $attributes];
    yield 'response over HTTP in lowercase' => ['http://example.com/', ['id=1;httponly;samesite=Lax;secure'], ['Secure' => TRUE] + $attributes];
    yield 'response over HTTP without the flag' => ['http://example.com/', ['id=1; HttpOnly; SameSite=Lax'], ['Secure' => FALSE] + $attributes];
    yield 'last header wins' => ['http://example.com/', ['id=1; HttpOnly; SameSite=Lax; Secure', 'id=1; HttpOnly; SameSite=Lax'], ['Secure' => FALSE] + $attributes];
    yield 'response setting another cookie' => ['http://example.com/', ['id2=1; HttpOnly; SameSite=Lax; Secure'], ['Secure' => NULL] + $attributes];
    yield 'response setting another value' => ['http://example.com/', ['id=old; HttpOnly; SameSite=Lax; Secure'], ['Secure' => NULL] + $attributes];
    yield 'response setting another path' => ['http://example.com/', ['id=1; HttpOnly; SameSite=Lax', 'id=1; Path=/admin; HttpOnly; SameSite=Lax; Secure'], ['Secure' => FALSE] + $attributes];
    yield 'malformed header' => ['http://example.com/', ['malformed'], ['Secure' => NULL] + $attributes];
    yield 'response setting no cookie' => ['http://example.com/', [], ['Secure' => NULL] + $attributes];
  }

  public function testCookieFindAttributesReadsTheMostSpecificCookie(): void {
    $jar = new CookieJar();
    $jar->set(new Cookie('id', 'root', NULL, '/', 'example.com', FALSE, FALSE));
    $jar->set(new Cookie('id', 'page', NULL, '/page', 'example.com', FALSE, TRUE, FALSE, 'Strict'));

    $adapter = new BrowserKitAdapter($this->createBrowserKitDriver($jar, 'https://example.com/page'));

    $this->assertSame(['Secure' => FALSE, 'HttpOnly' => TRUE, 'SameSite' => 'Strict'], $adapter->cookieFindAttributes('id'));
    $this->assertNull($adapter->cookieFindAttributes('missing'));
  }

  /**
   * Create a BrowserKit driver over a cookie jar, at a URL.
   *
   * @param \Symfony\Component\BrowserKit\CookieJar $jar
   *   The cookie jar the driver's client holds.
   * @param string $url
   *   The URL the driver reports as current.
   * @param array<int, string> $headers
   *   The 'Set-Cookie' headers of the last response.
   *
   * @return \Behat\Mink\Driver\BrowserKitDriver<object, object>&\PHPUnit\Framework\MockObject\MockObject
   *   The driver.
   */
  protected function createBrowserKitDriver(CookieJar $jar, string $url, array $headers = []): BrowserKitDriver&MockObject {
    $client = $this->createStub(AbstractBrowser::class);
    $client->method('getCookieJar')->willReturn($jar);
    $client->method('getInternalResponse')->willReturn(new Response('', 200, ['Set-Cookie' => $headers]));

    $driver = $this->createMock(BrowserKitDriver::class);
    $driver->method('getClient')->willReturn($client);
    $driver->method('getCurrentUrl')->willReturn($url);

    return $driver;
  }

}
