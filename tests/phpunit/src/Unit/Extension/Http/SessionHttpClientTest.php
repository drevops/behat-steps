<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Http;

use DrevOps\BehatSteps\Extension\Http\SessionHttpClient;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests leaving the headers and credentials of a session out of a request.
 */
#[CoversClass(SessionHttpClient::class)]
#[CoversClass(SiteHttpBrowser::class)]
class SessionHttpClientTest extends UnitTestCase {

  /**
   * The headers of each request sent, keyed by name.
   *
   * @var array<int, array<string, string>>
   */
  protected array $requests = [];

  /**
   * Tests the headers that a request carries with and without the identity.
   *
   * @param array<string, mixed> $options
   *   The options of the session.
   * @param array<string, string> $expected
   *   The session's headers expected on a request with its identity.
   */
  #[DataProvider('dataProviderIdentityIsOmitted')]
  public function testIdentityIsOmitted(array $options, array $expected): void {
    $client = new SessionHttpClient($this->createClient()->withOptions($options), $options);

    $client->request('GET', 'https://example.com/');
    $client->omitIdentity(TRUE);
    $client->request('GET', 'https://api.test/', ['headers' => ['X-Own' => '1', 'Accept' => 'text/plain']]);
    $client->omitIdentity(FALSE);
    $client->request('GET', 'https://example.com/');

    $this->assertSame($expected, array_intersect_key($this->requests[0], $expected));
    $this->assertSame(['x-own' => '1', 'accept' => 'text/plain'], array_intersect_key($this->requests[1], $expected + ['x-own' => '', 'accept' => '']));
    $this->assertSame($this->requests[0], $this->requests[2]);
  }

  public static function dataProviderIdentityIsOmitted(): \Iterator {
    yield 'headers by name' => [['headers' => ['X-Api-Key' => 'k1', 'X-Other' => 'o']], ['x-api-key' => 'k1', 'x-other' => 'o']];
    yield 'header line' => [['headers' => ['X-Api-Key: k1']], ['x-api-key' => 'k1']];
    yield 'basic credentials' => [['auth_basic' => ['bob', 'pw']], ['authorization' => 'Basic ' . base64_encode('bob:pw')]];
    yield 'bearer token' => [['auth_bearer' => 't1'], ['authorization' => 'Bearer t1']];
  }

  public function testOptionsAndStreamReachTheClient(): void {
    $client = new SessionHttpClient($this->createClient(), []);
    $derived = $client->withOptions(['headers' => ['X-Derived' => '1']]);

    $response = $derived->request('GET', 'https://example.com/');

    $this->assertNotSame($client, $derived);
    $this->assertSame('1', $this->requests[0]['x-derived']);
    $content = '';

    foreach ($derived->stream($response) as $chunk) {
      $content .= $chunk->getContent();
    }

    $this->assertSame('body', $content);
  }

  public function testBrowserOmitsTheIdentityOfMarkedRequest(): void {
    $options = ['headers' => ['X-Api-Key' => 'k1']];
    $browser = new SiteHttpBrowser(new SessionHttpClient($this->createClient()->withOptions($options), $options), NULL, NULL, 'https://example.com');

    $browser->request('GET', 'https://api.test/', [], [], [SiteHttpBrowser::OMIT_IDENTITY => TRUE]);
    $browser->request('GET', 'https://example.com/');

    $this->assertSame([NULL, 'k1'], array_map(static fn(array $headers): ?string => $headers['x-api-key'] ?? NULL, $this->requests));
  }

  /**
   * Creates a client that records the headers of each request.
   */
  protected function createClient(): MockHttpClient {
    return new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
      $headers = [];

      foreach (array_filter($options['normalized_headers']) as $name => $lines) {
        $headers[$name] = substr((string) $lines[0], strlen((string) $name) + 2);
      }

      $this->requests[] = $headers;

      return new MockResponse('body');
    });
  }

}
