<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\SiteUrl;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests reading the origin and the credentials of a URL.
 */
#[CoversClass(SiteUrl::class)]
class SiteUrlTest extends UnitTestCase {

  #[DataProvider('dataProviderFindOrigin')]
  public function testFindOrigin(string $url, ?string $expected): void {
    $this->assertSame($expected, SiteUrl::findOrigin($url));
  }

  public static function dataProviderFindOrigin(): \Iterator {
    yield 'page' => ['https://example.com/page?a=1#b', 'https://example.com'];
    yield 'credentials' => ['https://bob:pw@example.com/page', 'https://example.com'];
    yield 'uppercase' => ['HTTPS://Example.COM/Page', 'https://example.com'];
    yield 'port' => ['http://example.com:8080/page', 'http://example.com:8080'];
    yield 'default HTTP port' => ['http://example.com:80', 'http://example.com'];
    yield 'default HTTPS port' => ['https://example.com:443', 'https://example.com'];
    yield 'HTTP port over HTTPS' => ['https://example.com:80', 'https://example.com:80'];
    yield 'no scheme' => ['//example.com/page', 'http://example.com'];
    yield 'path only' => ['/page', NULL];
    yield 'malformed' => ['http://', NULL];
    yield 'empty' => ['', NULL];
  }

  #[DataProvider('dataProviderFindCredentials')]
  public function testFindCredentials(string $url, ?array $expected): void {
    $this->assertSame($expected, SiteUrl::findCredentials($url));
  }

  public static function dataProviderFindCredentials(): \Iterator {
    yield 'username and password' => ['https://bob:pw@example.com', ['username' => 'bob', 'password' => 'pw']];
    yield 'username only' => ['https://bob@example.com', ['username' => 'bob', 'password' => '']];
    yield 'encoded characters' => ['https://b%40b:p%3Aw+1@example.com', ['username' => 'b@b', 'password' => 'p:w+1']];
    yield 'no username' => ['https://:pw@example.com', NULL];
    yield 'no credentials' => ['https://example.com/@bob', NULL];
    yield 'empty' => ['', NULL];
  }

  #[DataProvider('dataProviderRemoveCredentials')]
  public function testRemoveCredentials(string $url, string $expected): void {
    $this->assertSame($expected, SiteUrl::removeCredentials($url));
  }

  public static function dataProviderRemoveCredentials(): \Iterator {
    yield 'username and password' => ['https://bob:pw@example.com/page', 'https://example.com/page'];
    yield 'at sign in the password' => ['https://bob:p@w@example.com/page', 'https://example.com/page'];
    yield 'uppercase scheme' => ['HTTPS://bob:pw@example.com', 'HTTPS://example.com'];
    yield 'no scheme' => ['//bob:pw@example.com/page', '//example.com/page'];
    yield 'at sign in the path' => ['https://example.com/@bob', 'https://example.com/@bob'];
    yield 'at sign in the query' => ['https://example.com?mail=a@b.test', 'https://example.com?mail=a@b.test'];
    yield 'relative path' => ['/page//a@b', '/page//a@b'];
    yield 'empty' => ['', ''];
  }

}
