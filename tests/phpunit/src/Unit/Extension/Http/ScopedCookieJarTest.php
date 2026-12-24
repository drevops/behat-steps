<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\ScopedCookieJar;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\Cookie;

/**
 * Tests which hosts a cookie jar sends a cookie to.
 */
#[CoversClass(ScopedCookieJar::class)]
class ScopedCookieJarTest extends UnitTestCase {

  /**
   * Tests the scope of a cookie received in a response.
   *
   * @param string $header
   *   The 'Set-Cookie' header.
   * @param string $response_url
   *   The URL of the response.
   * @param string $request_url
   *   The URL of the next request.
   * @param bool $expected
   *   Whether the request is expected to carry the cookie.
   */
  #[DataProvider('dataProviderReceivedCookieScope')]
  public function testReceivedCookieScope(string $header, string $response_url, string $request_url, bool $expected): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie([$header], $response_url);

    $this->assertSame($expected ? ['id' => '1'] : [], $jar->allValues($request_url));
  }

  public static function dataProviderReceivedCookieScope(): \Iterator {
    yield 'no domain, same host' => ['id=1', 'http://example.com/', 'http://example.com/page', TRUE];
    yield 'no domain, same host in another letter case' => ['id=1', 'http://Example.com/', 'http://EXAMPLE.com/', TRUE];
    yield 'no domain, another port' => ['id=1', 'http://example.com:8080/', 'http://example.com/', TRUE];
    yield 'no domain, subdomain' => ['id=1', 'http://example.com/', 'http://files.example.com/', FALSE];
    yield 'no domain, parent domain' => ['id=1', 'http://www.example.com/', 'http://example.com/', FALSE];
    yield 'empty domain, subdomain' => ['id=1; Domain=', 'http://example.com/', 'http://files.example.com/', FALSE];
    yield 'domain, same host' => ['id=1; Domain=example.com', 'http://example.com/', 'http://example.com/', TRUE];
    yield 'domain, subdomain' => ['id=1; Domain=example.com', 'http://example.com/', 'http://files.example.com/', TRUE];
    yield 'domain with a leading dot, subdomain' => ['id=1; Domain=.example.com', 'http://example.com/', 'http://files.example.com/', TRUE];
    yield 'domain in another letter case, subdomain' => ['id=1; domain=Example.COM', 'http://example.com/', 'http://files.example.com/', TRUE];
    yield 'domain of the parent, sibling' => ['id=1; Domain=example.com', 'http://www.example.com/', 'http://files.example.com/', TRUE];
    yield 'domain, host with the same ending' => ['id=1; Domain=example.com', 'http://example.com/', 'http://badexample.com/', FALSE];
    yield 'domain of another site' => ['id=1; Domain=example.org', 'http://example.com/', 'http://example.org/', FALSE];
    yield 'domain below the host' => ['id=1; Domain=files.example.com', 'http://example.com/', 'http://files.example.com/', FALSE];
    yield 'top-level domain' => ['id=1; Domain=com', 'http://example.com/', 'http://example.com/', FALSE];
    yield 'single-label host, same host' => ['id=1; Domain=localhost', 'http://localhost/', 'http://localhost/', TRUE];
    yield 'single-label host, subdomain' => ['id=1; Domain=localhost', 'http://localhost/', 'http://sub.localhost/', FALSE];
    yield 'IP address, same host' => ['id=1; Domain=10.0.0.1', 'http://10.0.0.1/', 'http://10.0.0.1/', TRUE];
    yield 'ending of an IP address' => ['id=1; Domain=0.0.1', 'http://10.0.0.1/', 'http://10.0.0.1/', FALSE];
    yield 'secure over HTTP' => ['id=1; Secure', 'https://example.com/', 'http://example.com/', FALSE];
    yield 'path, page above it' => ['id=1; Path=/admin', 'http://example.com/', 'http://example.com/page', FALSE];
    yield 'expired' => ['id=1; Expires=Thu, 01 Jan 2015 00:00:00 GMT', 'http://example.com/', 'http://example.com/', FALSE];
    yield 'malformed' => ['malformed', 'http://example.com/', 'http://example.com/', FALSE];
  }

  public function testReceivedCookieKeepsItsAttributes(): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie(['id=a%20b; Path=/page; Domain=example.com; Expires=Fri, 01 Jan 2100 00:00:00 GMT; Secure; HttpOnly; SameSite=Lax'], 'https://example.com/');

    $this->assertCount(1, $jar->all());
    $cookie = $jar->all()[0];
    $this->assertSame('a%20b', $cookie->getRawValue());
    $this->assertSame('/page', $cookie->getPath());
    $this->assertSame('.example.com', $cookie->getDomain());
    $this->assertSame('4102444800', $cookie->getExpiresTime());
    $this->assertTrue($cookie->isSecure());
    $this->assertTrue($cookie->isHttpOnly());
    $this->assertSame('Lax', $cookie->getSameSite());
  }

  public function testHeaderWithSeveralCookiesIsSplit(): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie(['a=1; Expires=Fri, 01 Jan 2100 00:00:00 GMT, b=2; Domain=example.com', 'c=3'], 'http://example.com/');

    $this->assertEquals(['a' => '1', 'b' => '2', 'c' => '3'], $jar->allValues('http://example.com/'));
    $this->assertSame(['b' => '2'], $jar->allValues('http://files.example.com/'));
  }

  public function testCookieReceivedWithoutUrlReachesEveryHost(): void {
    $jar = new ScopedCookieJar();
    $jar->updateFromSetCookie(['id=1']);

    $this->assertSame(['id' => '1'], $jar->allValues('http://example.com/'));
  }

  public function testGetAppliesTheScope(): void {
    $jar = new ScopedCookieJar();
    $jar->set(new Cookie('host', '1', NULL, '/', 'example.com'));
    $jar->set(new Cookie('domain', '2', NULL, '/', '.example.com'));

    $this->assertSame('1', $jar->get('host', '/', 'example.com')?->getValue());
    $this->assertNotInstanceOf(Cookie::class, $jar->get('host', '/', 'files.example.com'));
    $this->assertSame('2', $jar->get('domain', '/', 'files.example.com')?->getValue());
    $this->assertSame('1', $jar->get('host')?->getValue());
  }

}
