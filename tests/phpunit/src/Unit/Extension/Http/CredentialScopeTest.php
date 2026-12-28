<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests which URLs the credentials and step headers are sent to.
 */
#[CoversClass(CredentialScope::class)]
class CredentialScopeTest extends UnitTestCase {

  /**
   * Tests whether a URL is covered.
   *
   * @param string|null $base_url
   *   The site's base URL.
   * @param array<int, string> $hosts
   *   The listed hosts.
   * @param string $url
   *   The URL requested.
   * @param bool $expected
   *   Whether the URL is expected to be covered.
   */
  #[DataProvider('dataProviderCovers')]
  public function testCovers(?string $base_url, array $hosts, string $url, bool $expected): void {
    $this->assertSame($expected, (new CredentialScope($base_url, $hosts))->covers($url));
  }

  public static function dataProviderCovers(): \Iterator {
    yield 'the site' => ['http://example.com:8080', [], 'http://example.com:8080/page', TRUE];
    yield 'the site without a path' => ['http://example.com', [], 'http://example.com', TRUE];
    yield 'the site with credentials in the base URL' => ['http://bob:pw@example.com', [], 'http://example.com/page', TRUE];
    yield 'the site with credentials in the URL' => ['http://example.com', [], 'http://bob:pw@example.com/page', TRUE];
    yield 'the site in another letter case' => ['http://Example.com', [], 'HTTP://EXAMPLE.com/page', TRUE];
    yield 'the site with its default HTTP port' => ['http://example.com', [], 'http://example.com:80/page', TRUE];
    yield 'the site with its default HTTPS port' => ['https://example.com:443', [], 'https://example.com/page', TRUE];
    yield 'the site on an IPv6 address' => ['http://[::1]:8080', [], 'http://[0:0:0:0:0:0:0:1]:8080/page', TRUE];
    yield 'the site without a scheme in the base URL' => ['//example.com:8080', [], 'http://example.com:8080/page', TRUE];
    yield 'another scheme of a site without a scheme in the base URL' => ['//example.com', [], 'https://example.com/page', FALSE];
    yield 'another port of the site' => ['http://example.com:8080', [], 'http://example.com:8081/page', FALSE];
    yield 'another scheme of the site' => ['https://example.com', [], 'http://example.com/page', FALSE];
    yield 'a subdomain of the site' => ['http://example.com', [], 'http://www.example.com/page', FALSE];
    yield 'a host that starts with the site host' => ['http://example.com', [], 'http://example.com.test/page', FALSE];
    yield 'the site host as the user name' => ['http://example.com', [], 'http://example.com@other.test/page', FALSE];
    yield 'the site host before a backslash' => ['http://example.com', [], 'http://other.test\\@example.com/page', FALSE];
    yield 'the site host after a backslash' => ['http://example.com', [], 'http://example.com\\@other.test/page', FALSE];
    yield 'a listed host' => ['http://example.com', ['files.test'], 'http://files.test/page', TRUE];
    yield 'a listed host on another scheme and port' => ['http://example.com', ['files.test'], 'https://files.test:8443/page', TRUE];
    yield 'a listed host in another letter case' => ['http://example.com', ['Files.test'], 'http://FILES.test/page', TRUE];
    yield 'a subdomain of a listed host' => ['http://example.com', ['files.test'], 'http://a.files.test/page', FALSE];
    yield 'the site host listed too' => ['http://example.com:8080', ['example.com'], 'https://example.com/page', TRUE];
    yield 'a listed host without a site' => [NULL, ['files.test'], 'http://files.test/page', TRUE];
    yield 'any other host without a site' => [NULL, ['files.test'], 'http://example.com/page', FALSE];
    yield 'an unlisted host without a site or a list' => [NULL, [], 'http://example.com/page', FALSE];
    yield 'an empty base URL and an empty URL' => ['', [], '', FALSE];
    yield 'a scheme that is not HTTP' => ['http://example.com', ['files.test'], 'ftp://files.test/page', FALSE];
    yield 'a URL without a scheme' => ['http://example.com', [], '//example.com/page', FALSE];
    yield 'a malformed URL' => ['http://example.com', [], 'http:///page', FALSE];
  }

  /**
   * Tests the list of covered hosts.
   *
   * @param string|null $base_url
   *   The site's base URL.
   * @param array<int, string> $hosts
   *   The listed hosts.
   * @param array<int, string> $expected
   *   The hosts expected.
   */
  #[DataProvider('dataProviderGetHosts')]
  public function testGetHosts(?string $base_url, array $hosts, array $expected): void {
    $this->assertSame($expected, (new CredentialScope($base_url, $hosts))->getHosts());
  }

  public static function dataProviderGetHosts(): \Iterator {
    yield 'the site only' => ['http://bob:pw@Example.com:8080/sub', [], ['example.com']];
    yield 'the site and a listed host' => ['http://example.com', ['Files.test'], ['example.com', 'files.test']];
    yield 'the site listed too' => ['http://example.com', ['example.com', 'files.test'], ['example.com', 'files.test']];
    yield 'the site without a scheme' => ['//example.com:8080', [], ['example.com']];
    yield 'no site' => [NULL, ['files.test'], ['files.test']];
  }

}
