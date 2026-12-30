<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\HttpIdentity;
use DrevOps\BehatSteps\Extension\Http\LimitedHttpClient;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * Tests the limits on the size and the total time of a response.
 */
#[CoversClass(LimitedHttpClient::class)]
#[CoversClass(HttpClientFactory::class)]
class LimitedHttpClientTest extends UnitTestCase {

  /**
   * Tests which responses fit the size limit.
   *
   * @param int $max_size
   *   The limit, in bytes.
   * @param bool $is_accepted
   *   Whether a response of 10 bytes is returned.
   */
  #[DataProvider('dataProviderSize')]
  public function testSize(int $max_size, bool $is_accepted): void {
    $sent = 0;
    $body = static function () use (&$sent): \Generator {
      foreach (['01234', '56789'] as $chunk) {
        $sent++;
        yield $chunk;
      }
    };
    $client = new LimitedHttpClient(new MockHttpClient(new MockResponse($body())), $max_size);

    if (!$is_accepted) {
      $this->expectException(TransportExceptionInterface::class);
      $this->expectExceptionMessage('The response is larger than the limit of');
    }

    $this->assertSame('0123456789', $client->request('GET', 'http://example.com/', ['buffer' => FALSE])->getContent());
  }

  public static function dataProviderSize(): \Iterator {
    yield 'above the limit in the first chunk' => [4, FALSE];
    yield 'above the limit in the last chunk' => [9, FALSE];
    yield 'at the limit' => [10, TRUE];
  }

  public function testNoSizeLimit(): void {
    $client = new LimitedHttpClient(new MockHttpClient(new MockResponse('0123456789')), 0);

    $this->assertSame('0123456789', $client->request('GET', 'http://example.com/')->getContent());
  }

  public function testBodyLargerThanTheFreeMemoryIsRejected(): void {
    $body = static function (): \Generator {
      for ($i = 0; $i < 80; $i++) {
        yield str_repeat('a', 250 * 1024);
      }
    };
    $client = new LimitedHttpClient(new MockHttpClient(new MockResponse($body())));
    $memory_limit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(TRUE) + 27 * 1024 * 1024));

    try {
      $client->request('GET', 'http://example.com/');
      $this->fail('A body that does not fit in the memory was accepted.');
    }
    catch (TransportExceptionInterface $exception) {
      $this->assertStringStartsWith('The response does not fit in the PHP memory limit of ', $exception->getMessage());
    }
    finally {
      ini_set('memory_limit', $memory_limit);
    }
  }

  /**
   * Tests a page that fits in the memory, but not when it is parsed.
   *
   * @param string $text
   *   The character that fills the page.
   * @param int $free
   *   The free memory, in megabytes.
   * @param int $expected
   *   The number of links the page has for the caller.
   */
  #[DataProvider('dataProviderPageLargerThanTheParserTakes')]
  public function testPageLargerThanTheParserTakes(string $text, int $free, int $expected): void {
    $body = '<a href="/">Home</a>' . str_repeat($text, 9 * 1024 * 1024);
    $transport = new MockHttpClient(new MockResponse($body, ['response_headers' => ['Content-Type: text/html']]));
    $browser = (new HttpClientFactory($transport, 'http://example.com'))->createBare();
    $memory_limit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(TRUE) + $free * 1024 * 1024));

    try {
      $crawler = $browser->request('GET', 'http://example.com/');
      $size = strlen($browser->getInternalResponse()->getContent());
    }
    finally {
      ini_set('memory_limit', $memory_limit);
    }

    $this->assertCount($expected, $crawler->filterXPath('//a'));
    $this->assertSame(strlen($body), $size);
  }

  public static function dataProviderPageLargerThanTheParserTakes(): \Iterator {
    yield 'other encoding, too little memory' => ["\xff", 110, 0];
    yield 'other encoding, enough memory' => ["\xff", 200, 1];
    yield 'UTF-8, too little memory' => ['a', 40, 0];
    yield 'UTF-8, enough memory' => ['a', 100, 1];
  }

  public function testErrorStatusIsReturned(): void {
    $client = new LimitedHttpClient(new MockHttpClient(new MockResponse('Missing', ['http_code' => 404])));

    $response = $client->request('GET', 'http://example.com/');

    $this->assertSame(404, $response->getStatusCode());
    $this->assertSame('Missing', $response->getContent(FALSE));
  }

  public function testRequestsShareTheTimeLimitUntilRestart(): void {
    $durations = [];
    $transport = new MockHttpClient(static function (string $method, string $url, array $options) use (&$durations): MockResponse {
      $durations[] = $options['max_duration'];
      usleep(20000);

      return new MockResponse('body');
    });
    $client = new LimitedHttpClient($transport, maxDuration: 100);

    $client->request('GET', 'http://example.com/1');
    $client->request('GET', 'http://example.com/2');
    $client->restart();
    $client->request('GET', 'http://example.com/3');

    $this->assertEqualsWithDelta(100, $durations[0], 0.01);
    $this->assertLessThan(99.99, $durations[1]);
    $this->assertEqualsWithDelta(100, $durations[2], 0.01);
  }

  public function testRequestAfterTheTimeLimitIsNotSent(): void {
    $transport = new MockHttpClient(static function (): MockResponse {
      usleep(20000);

      return new MockResponse('body');
    });
    $client = new LimitedHttpClient($transport, maxDuration: 0.01);
    $client->request('GET', 'http://example.com/1');

    try {
      $client->request('GET', 'http://example.com/2');
      $this->fail('A request was sent after the time limit.');
    }
    catch (TransportExceptionInterface $exception) {
      $this->assertSame('The request took longer than the limit of 0.01 seconds.', $exception->getMessage());
    }

    $this->assertSame(1, $transport->getRequestsCount());
  }

  public function testClientWithOptionsKeepsTheLimits(): void {
    $client = (new LimitedHttpClient(new MockHttpClient(new MockResponse('0123456789')), 4))->withOptions(['timeout' => 3]);

    $this->expectException(TransportExceptionInterface::class);
    $client->request('GET', 'http://example.com/');
  }

  public function testStreamReadsFromTheClient(): void {
    $client = new LimitedHttpClient(new MockHttpClient(new MockResponse('body')), 0);
    $content = '';

    foreach ($client->stream($client->request('GET', 'http://example.com/')) as $chunk) {
      $content .= $chunk->getContent();
    }

    $this->assertSame('body', $content);
  }

  /**
   * Tests the time limit of the browsers a factory builds.
   *
   * @param float|null $declared
   *   The limit the site's session declares.
   * @param array<string, mixed> $options
   *   The options of the browser.
   * @param float|null $expected
   *   The limit expected on the request, or NULL for none.
   */
  #[DataProvider('dataProviderFactoryLimitsTheTime')]
  public function testFactoryLimitsTheTime(?float $declared, array $options, ?float $expected): void {
    $durations = [];
    $transport = new MockHttpClient(static function (string $method, string $url, array $options) use (&$durations): MockResponse {
      $durations[] = $options['max_duration'] ?? 0;

      return new MockResponse('body');
    });
    $factory = new HttpClientFactory($transport, 'http://example.com', $declared);

    $factory->createBare($options)->request('GET', 'http://example.com/');
    $factory->createDetached(new HttpIdentity(), $options)->request('GET', 'http://example.com/');

    $this->assertCount(2, $durations);
    $this->assertEqualsWithDelta($expected ?? 0, $durations[0], 0.1);
    $this->assertEqualsWithDelta($expected ?? 0, $durations[1], 0.1);
  }

  public static function dataProviderFactoryLimitsTheTime(): \Iterator {
    yield 'default' => [NULL, [], 600.0];
    yield 'limit of the session' => [900.0, [], 900.0];
    yield 'limit of the caller' => [900.0, ['max_duration' => 30], 30.0];
    yield 'no limit' => [NULL, ['max_duration' => 0], NULL];
  }

  public function testFactoryLimitsTheSize(): void {
    $factory = new HttpClientFactory(new MockHttpClient(new MockResponse('0123456789')), 'http://example.com');

    $this->expectException(TransportExceptionInterface::class);
    $factory->createDetached(new HttpIdentity(), ['extra' => ['max_size' => 9]])->request('GET', 'http://example.com/');
  }

  public function testRedirectsShareTheTimeLimit(): void {
    $durations = [];
    $transport = new MockHttpClient(static function (string $method, string $url, array $options) use (&$durations): MockResponse {
      $durations[] = $options['max_duration'];
      usleep(20000);

      return count($durations) === 1 ? new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: /b']]) : new MockResponse('body');
    });
    $browser = (new HttpClientFactory($transport, 'http://example.com'))->createBare(['max_duration' => 100]);

    $browser->request('GET', 'http://example.com/a');
    $browser->request('GET', 'http://example.com/c');

    $this->assertCount(3, $durations);
    $this->assertLessThan(99.99, $durations[1]);
    $this->assertEqualsWithDelta(100, $durations[2], 0.01);
  }

  public function testRedirectToGivenUrlSharesTheTimeLimit(): void {
    $durations = [];
    $transport = new MockHttpClient(static function (string $method, string $url, array $options) use (&$durations): MockResponse {
      $durations[] = $options['max_duration'];
      usleep(20000);

      return new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: /b']]);
    });
    $browser = (new HttpClientFactory($transport, 'http://example.com'))->createBare(['max_duration' => 100]);
    $this->assertInstanceOf(SiteHttpBrowser::class, $browser);
    $browser->followRedirects(FALSE);

    $browser->request('GET', 'http://example.com/a');
    $browser->followRedirectTo('http://example.com/b');

    $this->assertCount(2, $durations);
    $this->assertLessThan(99.99, $durations[1]);
  }

}
