<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Exception\DriverException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Steps\Helper\Web\OriginTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Fixtures\AnyDriverAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests reading the open page's origin and returning to one.
 */
#[CoversTrait(OriginTrait::class)]
class OriginTraitTest extends UnitTestCase {

  /**
   * URL the session reports, or NULL when it has opened no page.
   */
  protected ?string $url = NULL;

  /**
   * Calls the session received, as method and argument pairs.
   *
   * @var array<int, array{0: string, 1: string|null}>
   */
  protected array $calls = [];

  /**
   * Origins that send the browser to another site.
   *
   * @var array<int, string>
   */
  protected array $redirected = [];

  /**
   * Whether the browser driver takes credentials.
   */
  protected bool $isBasicAuthSupported = TRUE;

  /**
   * Tests the origin found for a URL.
   *
   * @param string|null $url
   *   The URL the session reports, or NULL for none.
   * @param string|null $expected
   *   The expected origin.
   */
  #[DataProvider('dataProviderFind')]
  public function testFind(?string $url, ?string $expected): void {
    $this->url = $url;

    $this->assertSame($expected, $this->createContext()->originFind());
  }

  public static function dataProviderFind(): \Iterator {
    yield 'page' => ['http://example.com/page?a=1#b', 'http://example.com'];
    yield 'port' => ['https://example.com:8443/', 'https://example.com:8443'];
    yield 'query without a path' => ['http://example.com?a=/', 'http://example.com'];
    yield 'uppercase' => ['HTTP://Example.com/Page', 'http://example.com'];
    yield 'credentials' => ['https://user:p@ss@example.com:8443/page', 'https://example.com:8443'];
    yield 'at sign in the path' => ['http://example.com/@user', 'http://example.com'];
    yield 'blank page' => ['about:blank', NULL];
    yield 'inline page' => ['data:text/html,http://example.com', NULL];
    yield 'browser page' => ['chrome-error://chromewebdata/', NULL];
    yield 'empty' => ['', NULL];
    yield 'no page' => [NULL, NULL];
  }

  public function testGetFailsWithoutPage(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The browser has no page of a website open. Visit a page before this step.');

    $this->createContext()->originGet();
  }

  public function testCleanEachStaysOnTheOpenOrigin(): void {
    $this->url = 'http://a.example/page';
    $cleaned = [];

    $this->createContext()->callCleanEach(['http://a.example' => ['one', 'two']], static function (string $item) use (&$cleaned): void {
      $cleaned[] = $item;
    });

    $this->assertSame(['one', 'two'], $cleaned);
    $this->assertSame([], $this->calls);
  }

  public function testCleanEachReturnsToTheMainWindowOfRealBrowser(): void {
    $this->url = 'http://a.example/page';
    $context = $this->createContext();
    $context->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    $context->callCleanEach(['http://b.example' => ['one']], static function (): void {});

    $this->assertSame([['switchToWindow', NULL], ['switchToIFrame', NULL], ['setBasicAuth', NULL], ['visit', 'http://b.example/robots.txt']], $this->calls);
  }

  /**
   * Tests that the visit to another origin carries no identity.
   *
   * @param string $origin
   *   The origin to return to.
   * @param bool $is_supported
   *   Whether the browser driver takes credentials.
   * @param array<int, string> $expected
   *   The methods the session receives.
   */
  #[DataProvider('dataProviderCleanEachDropsIdentity')]
  public function testCleanEachDropsIdentity(string $origin, bool $is_supported, array $expected): void {
    $this->url = 'https://example.com/page';
    $this->isBasicAuthSupported = $is_supported;
    $context = $this->createContext();
    $context->setMinkParameters(['base_url' => 'https://user:pass@Example.com']);
    $context->requestHeadersSet('X-Token', 't1');

    $context->callCleanEach([$origin => ['one']], static function (): void {});

    $this->assertSame($expected, array_column($this->calls, 0));
  }

  public static function dataProviderCleanEachDropsIdentity(): \Iterator {
    yield 'another host' => ['https://evil.test', TRUE, ['setBasicAuth', 'setRequestHeader', 'visit']];
    yield 'another host without credentials support' => ['https://evil.test', FALSE, ['setRequestHeader', 'visit']];
    yield 'another port of the site' => ['https://example.com:8443', TRUE, ['setBasicAuth', 'setRequestHeader', 'visit']];
    yield 'the site without encryption' => ['http://example.com', TRUE, ['setBasicAuth', 'setRequestHeader', 'visit']];
  }

  public function testCleanEachContinuesPastFailure(): void {
    $this->url = 'http://a.example/page';
    $this->redirected = ['http://b.example'];
    $cleaned = [];
    $message = NULL;

    try {
      $this->createContext()->callCleanEach(['http://b.example' => ['one'], 'http://c.example' => ['two']], static function (string $item) use (&$cleaned): void {
        $cleaned[] = $item;
      });
    }
    catch (\RuntimeException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame(['two'], $cleaned);
    $this->assertSame('The browser could not return to "http://b.example" to remove what the scenario set there.', $message);
  }

  public function testCleanEachNamesEveryFailure(): void {
    $this->redirected = ['http://b.example', 'http://c.example'];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessageMatches('#"http://b\.example".+"http://c\.example"#s');

    $this->createContext()->callCleanEach(['http://b.example' => ['one'], 'http://c.example' => ['two']], static function (): void {});
  }

  /**
   * Create a context over a session that follows this test's URL.
   *
   * @return \DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web\OriginTraitTestImplementation
   *   The context.
   */
  protected function createContext(): OriginTraitTestImplementation {
    $driver = $this->createStub(BrowserKitDriver::class);
    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($driver);
    $session->method('getCurrentUrl')->willReturnCallback(fn(): string => $this->url ?? throw new DriverException('Unable to access the request before visiting a page'));
    $session->method('visit')->willReturnCallback(function (string $url): void {
      $this->calls[] = ['visit', $url];
      $this->url = in_array(dirname($url), $this->redirected, TRUE) ? 'http://login.example/' : $url;
    });

    $driver->method('setRequestHeader')->willReturnCallback(function (string $name): void {
      $this->calls[] = ['setRequestHeader', $name];
    });
    $session->method('setBasicAuth')->willReturnCallback(function () use ($driver): void {
      if (!$this->isBasicAuthSupported) {
        throw new UnsupportedDriverActionException('Basic auth is not supported by %s', $driver);
      }

      $this->calls[] = ['setBasicAuth', NULL];
    });

    foreach (['switchToWindow', 'switchToIFrame'] as $method) {
      $session->method($method)->willReturnCallback(function (?string $name = NULL) use ($method): void {
        $this->calls[] = [$method, $name];
      });
    }

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $context = new OriginTraitTestImplementation();
    $context->setMink($mink);

    return $context;
  }

}

/**
 * Test implementation of OriginTrait.
 */
class OriginTraitTestImplementation extends WebRawContext {

  use OriginTrait;

  /**
   * Run the protected cleanup.
   *
   * @param array<string, array<int, mixed>> $items
   *   What to remove, keyed by origin.
   * @param \Closure $clean
   *   Removes 1 item.
   */
  public function callCleanEach(array $items, \Closure $clean): void {
    $this->originCleanEach($items, $clean);
  }

}
