<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Browser;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Browser\AllowedHostsTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Fixtures\AllowedHostsObject;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the host check around a visit.
 */
#[CoversTrait(AllowedHostsTrait::class)]
class AllowedHostsTraitTest extends UnitTestCase {

  /**
   * Tests which visits go through.
   *
   * @param array<int, string>|null $allowed_hosts
   *   The 'allowed_hosts' parameter.
   * @param string $url
   *   The URL to visit.
   * @param string $page_url
   *   The URL of the page it leads to.
   */
  #[DataProvider('dataProviderVisitIsAllowed')]
  public function testVisitIsAllowed(?array $allowed_hosts, string $url, string $page_url): void {
    $visited = new \ArrayObject();

    $this->createHost($allowed_hosts, $page_url, $visited)->callVisitAllowedHost($url);

    $this->assertSame([$url], $visited->getArrayCopy());
  }

  public static function dataProviderVisitIsAllowed(): \Iterator {
    yield 'option off, any host' => [NULL, 'http://other.com/a', 'http://elsewhere.com/b'];
    yield 'empty list, base URL host' => [[], 'http://site.com/a', 'http://site.com/b'];
    yield 'base URL host in another case' => [[], 'http://SITE.com/a', 'http://site.com/a'];
    yield 'base URL host on another port and scheme' => [[], 'https://site.com:8443/a', 'https://site.com:8443/a'];
    yield 'listed host' => [['sso.com'], 'http://sso.com/a', 'http://sso.com/a'];
    yield 'listed host in another case' => [['SSO.com'], 'http://sso.com/a', 'http://sso.com/a'];
    yield 'listed IPv6 address' => [['[::1]'], 'http://[::1]:8080/a', 'http://[::1]:8080/a'];
    yield 'backslash in the path' => [['sso.com'], 'http://sso.com/a\\b', 'http://sso.com/a/b'];
    yield 'redirect to a listed host' => [['sso.com'], 'http://site.com/a', 'http://sso.com/a'];
  }

  /**
   * Tests which visits fail, and whether the URL was opened first.
   *
   * @param string $url
   *   The URL to visit.
   * @param string $page_url
   *   The URL of the page it leads to.
   * @param string $expected_host
   *   The host the message is expected to name.
   * @param int $expected_visits
   *   The number of pages expected to be visited.
   */
  #[DataProvider('dataProviderVisitFails')]
  public function testVisitFails(string $url, string $page_url, string $expected_host, int $expected_visits): void {
    $visited = new \ArrayObject();
    $host = $this->createHost(['sso.com'], $page_url, $visited);

    try {
      $host->callVisitAllowedHost($url);
      $this->fail('Expected the visit to fail.');
    }
    catch (ExpectationException $exception) {
      $this->assertSame(sprintf('The host "%s" is not allowed. Add it to the "allowed_hosts" option to visit it.', $expected_host), $exception->getMessage());
    }

    $this->assertCount($expected_visits, $visited);
  }

  public static function dataProviderVisitFails(): \Iterator {
    yield 'another host' => ['http://other.com/a', 'http://other.com/a', 'other.com', 0];
    yield 'redirect to another host' => ['http://site.com/a', 'http://other.com/a', 'other.com', 1];
    yield 'subdomain of a listed host' => ['http://a.sso.com/', 'http://a.sso.com/', 'a.sso.com', 0];
    yield 'host ending in a listed host' => ['http://evilsso.com/', 'http://evilsso.com/', 'evilsso.com', 0];
    yield 'listed host as the user name' => ['http://sso.com@other.com/', 'http://other.com/', 'other.com', 0];
    yield 'listed host after a backslash' => ['http://other.com\\@sso.com/', 'http://other.com/', 'other.com', 0];
    yield 'listed host before a backslash' => ['http://sso.com\\@other.com/', 'http://sso.com/', 'other.com', 0];
    yield 'page without a host' => ['http://site.com/a', 'about:blank', '', 1];
  }

  /**
   * Builds an object on the site 'http://site.com:8080'.
   *
   * @param array<int, string>|null $allowed_hosts
   *   The 'allowed_hosts' parameter.
   * @param string $page_url
   *   The URL the session reports after a visit.
   * @param \ArrayObject<int, string> $visited
   *   Collects every URL the session visits.
   */
  protected function createHost(?array $allowed_hosts, string $page_url, \ArrayObject $visited): AllowedHostsObject {
    $session = $this->createMock(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('getCurrentUrl')->willReturn($page_url);
    $session->method('visit')->willReturnCallback(static function (string $url) use ($visited): void {
      $visited->append($url);
    });

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $host = new AllowedHostsObject();
    $host->setMink($mink);
    $host->setMinkParameters(['base_url' => 'http://user:pass@site.com:8080']);
    $host->setParameters(['allowed_hosts' => $allowed_hosts]);

    return $host;
  }

}
