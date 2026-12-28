<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Driver;

use Behat\Mink\Exception\DriverException;
use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DMore\ChromeDriver\DevToolsConnection;
use DrevOps\BehatSteps\Extension\Browser\Adapter\ChromeAdapter;
use DrevOps\BehatSteps\Extension\Browser\Driver\ScopedChromeDriver;
use DrevOps\BehatSteps\Extension\Browser\Driver\ScopedChromePage;
use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use WebSocket\Client;
use WebSocket\Message\Text;

/**
 * Tests which requests Chrome is told to add the step headers to.
 */
#[CoversClass(ScopedChromeDriver::class)]
#[CoversClass(ScopedChromePage::class)]
class ScopedChromeDriverTest extends UnitTestCase {

  /**
   * The messages sent to the browser, in order.
   *
   * @var array<int, array<string, mixed>>
   */
  protected array $sent = [];

  /**
   * The messages the browser has yet to deliver, in order.
   *
   * @var array<int, array<string, mixed>>
   */
  protected array $pending = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    if (!(new \ReflectionClass(ChromePage::class))->hasMethod(ScopedChromeDriver::REQUIRED_PAGE_METHOD)) {
      $this->markTestSkipped('This Chrome driver version cannot be limited to a list of hosts.');
    }
  }

  public function testHeadersPauseTheRequestsToTheCoveredHosts(): void {
    $driver = $this->createDriver();

    $driver->setRequestHeader('X-Token', 't1');
    $driver->setRequestHeader('X-Other', 'o1');
    $driver->unsetRequestHeader('x-token');
    $driver->unsetRequestHeader('X-Other');

    $document = ['urlPattern' => '*', 'resourceType' => 'Document'];
    $covered = [['urlPattern' => '*://example.com/*'], ['urlPattern' => '*://example.com:*'], ['urlPattern' => '*://files.test/*'], ['urlPattern' => '*://files.test:*']];
    $this->assertSame([
      ['method' => 'Fetch.enable', 'params' => ['handleAuthRequests' => TRUE, 'patterns' => [$document, ...$covered]]],
      ['method' => 'Fetch.enable', 'params' => ['handleAuthRequests' => TRUE, 'patterns' => [$document]]],
    ], $this->sent);
  }

  public function testHeadersPauseTheRequestsToEverySpellingOfAnAddress(): void {
    $driver = $this->createDriver('http://[::ffff:127.0.0.1]:8080');
    $driver->setRequestHeader('X-Token', 't1');

    $this->pending[] = ['method' => 'Fetch.requestPaused', 'params' => ['requestId' => 'r1', 'request' => ['url' => 'http://[::ffff:7f00:1]:8080/style.css', 'headers' => []]]];
    $this->pending[] = ['method' => 'Fetch.requestPaused', 'params' => ['requestId' => 'r2', 'request' => ['url' => 'http://[::1]:8080/style.css', 'headers' => []]]];
    $this->readPage($driver)->send('Page.reload');

    $this->assertContains(['urlPattern' => '*://[*'], $this->sent[0]['params']['patterns']);
    $this->assertSame(['requestId' => 'r1', 'headers' => [['name' => 'X-Token', 'value' => 't1']]], $this->sent[2]['params']);
    $this->assertSame(['requestId' => 'r2'], $this->sent[3]['params']);
  }

  /**
   * Tests the headers a paused request continues with.
   *
   * @param array<string, string> $headers
   *   The step headers, set in order.
   * @param string $url
   *   The URL of the paused request.
   * @param array<string, string>|null $expected
   *   The headers expected, or NULL when the request continues unchanged.
   */
  #[DataProvider('dataProviderPausedRequestContinues')]
  public function testPausedRequestContinues(array $headers, string $url, ?array $expected): void {
    $driver = $this->createDriver();

    foreach ($headers as $name => $value) {
      $driver->setRequestHeader($name, $value);
    }

    $this->pending[] = ['method' => 'Fetch.requestPaused', 'params' => ['requestId' => 'r1', 'request' => ['url' => $url, 'headers' => ['Accept' => '*/*', 'x-token' => 'page']]]];
    $this->readPage($driver)->send('Page.reload');

    $sent = array_column($this->sent, 'params', 'method');
    $this->assertArrayHasKey('Fetch.continueRequest', $sent);
    $params = $sent['Fetch.continueRequest'];
    $this->assertIsArray($params);
    $this->assertSame('r1', $params['requestId']);
    $this->assertSame($expected, isset($params['headers']) ? array_column($params['headers'], 'value', 'name') : NULL);
  }

  public static function dataProviderPausedRequestContinues(): \Iterator {
    yield 'to the site' => [['X-Token' => 't1'], 'http://example.com/page', ['Accept' => '*/*', 'X-Token' => 't1']];
    yield 'to a listed host' => [['X-Other' => 'o1'], 'https://files.test/page', ['Accept' => '*/*', 'x-token' => 'page', 'X-Other' => 'o1']];
    yield 'to another host' => [['X-Token' => 't1'], 'http://other.test/page', NULL];
    yield 'without step headers' => [[], 'http://example.com/page', NULL];
    yield 'with a cleared header' => [['X-Token' => 't1', 'x-token' => ''], 'http://example.com/page', NULL];
    yield 'with a header set in 2 letter cases' => [['X-Token' => 't1', 'X-TOKEN' => 't2'], 'http://example.com/page', ['Accept' => '*/*', 'X-TOKEN' => 't2']];
  }

  public function testBasicAuthIsLimitedToo(): void {
    $driver = $this->createDriver();
    $driver->setBasicAuth('bob', 'pw');

    $this->pending[] = ['method' => 'Fetch.requestPaused', 'params' => ['requestId' => 'r1', 'request' => ['url' => 'http://example.com/', 'headers' => []]]];
    $this->readPage($driver)->send('Page.reload');

    $this->assertNotContains('Network.setExtraHTTPHeaders', array_column($this->sent, 'method'));
    $this->assertSame([['name' => 'Authorization', 'value' => 'Basic ' . base64_encode('bob:pw')]], $this->sent[2]['params']['headers']);
  }

  public function testCanceledRequestIsIgnored(): void {
    $driver = $this->createDriver();
    $this->pending[] = ['id' => 99, 'error' => ['code' => -32602, 'message' => 'Invalid InterceptionId.']];

    $this->assertSame(['ok' => TRUE], $this->readPage($driver)->send('Page.reload'));
  }

  public function testOtherBrowserErrorIsThrown(): void {
    $driver = $this->createDriver();
    $this->pending[] = ['id' => 99, 'error' => ['code' => -32000, 'message' => 'Not attached to an active page']];

    $this->expectException(DriverException::class);
    $this->expectExceptionMessage('Not attached to an active page');

    $this->readPage($driver)->send('Page.reload');
  }

  /**
   * Creates a started driver whose page talks to a scripted browser.
   *
   * @param string $base_url
   *   The site's base URL.
   */
  protected function createDriver(string $base_url = 'http://example.com'): ScopedChromeDriver {
    $scope = new CredentialScope($base_url, ['files.test']);
    $client = $this->createStub(Client::class);
    $client->method('text')->willReturnCallback(function (string $message): Text {
      $payload = json_decode($message, TRUE);
      $this->assertIsArray($payload);
      $this->sent[] = array_diff_key($payload, ['id' => TRUE]);
      $this->pending[] = ['id' => $payload['id'], 'result' => ['ok' => TRUE]];

      return new Text($message);
    });
    $client->method('receive')->willReturnCallback(fn(): Text => new Text((string) json_encode(array_shift($this->pending))));

    $page = new ScopedChromePage('ws://chrome.test/page', NULL, $scope);
    (new \ReflectionProperty(DevToolsConnection::class, 'client'))->setValue($page, $client);

    $driver = new ScopedChromeDriver('http://chrome.test', NULL, $base_url, [], $scope);
    (new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY))->setValue($driver, $page);
    (new \ReflectionProperty(ChromeDriver::class, 'is_started'))->setValue($driver, TRUE);

    return $driver;
  }

  /**
   * Returns the page connection a driver holds.
   *
   * @param \DrevOps\BehatSteps\Extension\Browser\Driver\ScopedChromeDriver $driver
   *   The driver.
   */
  protected function readPage(ScopedChromeDriver $driver): ScopedChromePage {
    $page = (new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY))->getValue($driver);
    $this->assertInstanceOf(ScopedChromePage::class, $page);

    return $page;
  }

}
