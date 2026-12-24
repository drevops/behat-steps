<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Adapter;

use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DrevOps\BehatSteps\Extension\Browser\Adapter\ChromeAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests the CDP transport of the Chrome browser driver adapter.
 */
#[CoversClass(ChromeAdapter::class)]
class ChromeAdapterTest extends UnitTestCase {

  public function testClockCommandsGoThroughThePageConnection(): void {
    $page = $this->createMock(ChromePage::class);
    $page->expects($this->once())->method('send')->with('Emulation.setTimezoneOverride', ['timezoneId' => 'Australia/Melbourne'])->willReturn([]);

    (new ChromeAdapter($this->createChromeDriver($page)))->clockSetTimezone('Australia/Melbourne');
  }

  public function testDriverWithoutPageFails(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The Chrome browser driver has no page connection.');

    (new ChromeAdapter($this->createChromeDriver(NULL)))->clockReset();
  }

  public function testCookieSetNamesTheOpenPage(): void {
    $page = $this->createMock(ChromePage::class);
    $page->expects($this->once())->method('send')->with('Network.setCookie', [
      'name' => 'region',
      'value' => 'a%20b',
      'url' => 'http://example.com/page',
      'path' => '/',
    ])->willReturn(['success' => TRUE]);

    (new ChromeAdapter($this->createChromeDriver($page)))->cookieSet('region', 'a%20b');
  }

  public function testRejectedCookieFails(): void {
    $page = $this->createStub(ChromePage::class);
    $page->method('send')->willReturn(['success' => FALSE]);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The browser rejected the cookie "__Secure-id".');

    (new ChromeAdapter($this->createChromeDriver($page)))->cookieSet('__Secure-id', '1');
  }

  public function testCookieDeleteNamesTheDomainAndPathOfEachMatch(): void {
    $sent = [];
    $page = $this->createStub(ChromePage::class);
    $page->method('send')->willReturnCallback(static function (string $method, array $params) use (&$sent): array {
      $sent[] = [$method, $params];

      return $method !== 'Network.getCookies' ? [] : [
        'cookies' => [
          ['name' => 'region', 'domain' => 'www.example.com', 'path' => '/'],
          ['name' => 'other', 'domain' => 'www.example.com', 'path' => '/'],
          ['name' => 'region', 'domain' => '.example.com', 'path' => '/page'],
        ],
      ];
    });

    (new ChromeAdapter($this->createChromeDriver($page)))->cookieDelete('region');

    $this->assertSame([
      ['Network.getCookies', ['urls' => ['http://example.com/page']]],
      ['Network.deleteCookies', ['name' => 'region', 'domain' => 'www.example.com', 'path' => '/']],
      ['Network.deleteCookies', ['name' => 'region', 'domain' => '.example.com', 'path' => '/page']],
    ], $sent);
  }

  public function testCookieGetAllReportsTheDomainAndTheSecureFlag(): void {
    $cookies = [['name' => 'plain', 'value' => 'a'], ['name' => 'guarded', 'value' => 'b', 'domain' => '.example.com', 'secure' => TRUE]];
    $page = $this->createMock(ChromePage::class);
    $page->expects($this->once())->method('send')->with('Network.getCookies', [])->willReturn(['cookies' => $cookies]);
    $expected = [['name' => 'plain', 'value' => 'a', 'domain' => '', 'secure' => FALSE], ['name' => 'guarded', 'value' => 'b', 'domain' => '.example.com', 'secure' => TRUE]];

    $this->assertSame($expected, (new ChromeAdapter($this->createChromeDriver($page)))->cookieGetAll());
  }

  public function testCookieFindAttributes(): void {
    $page = $this->createStub(ChromePage::class);
    $page->method('send')->willReturn([
      'cookies' => [
        ['name' => 'plain', 'secure' => FALSE, 'httpOnly' => FALSE],
        ['name' => 'guarded', 'secure' => TRUE, 'httpOnly' => TRUE, 'sameSite' => 'Lax'],
      ],
    ]);
    $adapter = new ChromeAdapter($this->createChromeDriver($page));

    $this->assertSame(['Secure' => FALSE, 'HttpOnly' => FALSE, 'SameSite' => ''], $adapter->cookieFindAttributes('plain'));
    $this->assertSame(['Secure' => TRUE, 'HttpOnly' => TRUE, 'SameSite' => 'Lax'], $adapter->cookieFindAttributes('guarded'));
    $this->assertNull($adapter->cookieFindAttributes('missing'));
  }

  /**
   * Create a Chrome browser driver holding a page connection.
   *
   * @param \DMore\ChromeDriver\ChromePage|null $page
   *   The page connection, or NULL for a driver that has not started.
   *
   * @return \DMore\ChromeDriver\ChromeDriver
   *   The driver.
   */
  protected function createChromeDriver(?ChromePage $page): ChromeDriver {
    $driver = $this->createStub(ChromeDriver::class);
    $driver->method('getCurrentUrl')->willReturn('http://example.com/page');
    (new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY))->setValue($driver, $page);

    return $driver;
  }

}
