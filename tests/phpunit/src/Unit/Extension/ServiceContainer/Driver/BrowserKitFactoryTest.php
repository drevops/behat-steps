<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\ServiceContainer\Driver;

use Behat\Mink\Driver\BrowserKitDriver;
use Behat\MinkExtension\ServiceContainer\Driver\BrowserKitFactory as UpstreamBrowserKitFactory;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Extension\Http\ScopedCookieJar;
use DrevOps\BehatSteps\Extension\Http\SessionHttpClient;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Extension\ServiceContainer\Driver\BrowserKitFactory;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Tests the 'browserkit_http' driver and the options it records.
 */
#[CoversClass(BrowserKitFactory::class)]
class BrowserKitFactoryTest extends UnitTestCase {

  public function testTheFactoryClaimsMinkBrowserKitName(): void {
    $this->assertSame('browserkit_http', (new BrowserKitFactory())->getDriverName());
  }

  public function testTheDriverRunsNoJavascript(): void {
    $this->assertFalse((new BrowserKitFactory())->supportsJavascript());
  }

  public function testTheConfigKeepsMinkOptions(): void {
    $children = $this->buildConfigTree()->getChildren();

    $this->assertArrayHasKey('http_client_parameters', $children);
  }

  /**
   * Tests that only the browser differs from the session Mink builds.
   *
   * @param array<string, mixed> $config
   *   The driver configuration of the session.
   */
  #[DataProvider('dataProviderTheDriverIsTheOneMinkBuilds')]
  public function testTheDriverIsTheOneMinkBuilds(array $config): void {
    $expected = (new UpstreamBrowserKitFactory())->buildDriver($config);
    $browser = $expected->getArgument(0);
    $this->assertInstanceOf(Definition::class, $browser);
    $client = new Definition(HttpClientInterface::class, [$browser->getArgument(0), $config['http_client_parameters'] ?? [], '%mink.base_url%']);
    $client->setFactory([HttpClientFactory::class, 'withSiteCredentials']);
    $browser->setClass(SiteHttpBrowser::class);
    $session_client = new Definition(SessionHttpClient::class, [$client, $config['http_client_parameters'] ?? []]);
    $browser->setArguments([$session_client, NULL, new Definition(ScopedCookieJar::class), '%mink.base_url%']);

    $this->assertEquals($expected, (new BrowserKitFactory())->buildDriver($config));
  }

  public static function dataProviderTheDriverIsTheOneMinkBuilds(): \Iterator {
    yield 'a session without options' => [[]];
    yield 'a session with options' => [['http_client_parameters' => ['verify_peer' => FALSE, 'timeout' => 30]]];
  }

  public function testTheDriverSendsThroughClientCarryingTheSessionOptions(): void {
    $driver = (new BrowserKitFactory())->buildDriver(['http_client_parameters' => ['verify_peer' => FALSE]]);

    $this->assertSame(BrowserKitDriver::class, $driver->getClass());
    $this->assertSame('%mink.base_url%', $driver->getArgument(1));

    $browser = $driver->getArgument(0);
    $this->assertInstanceOf(Definition::class, $browser);
    $this->assertSame(SiteHttpBrowser::class, $browser->getClass());

    $session_client = $browser->getArgument(0);
    $this->assertInstanceOf(Definition::class, $session_client);
    $this->assertSame(SessionHttpClient::class, $session_client->getClass());
    $this->assertSame(['verify_peer' => FALSE], $session_client->getArgument(1));

    $site_client = $session_client->getArgument(0);
    $this->assertInstanceOf(Definition::class, $site_client);

    $client = $site_client->getArgument(0);
    $this->assertInstanceOf(Definition::class, $client);
    $this->assertSame([HttpClient::class, 'create'], $client->getFactory());
    $this->assertSame([['verify_peer' => FALSE]], $client->getArguments());
  }

  /**
   * Tests that the container builds a session from the definition.
   *
   * @param string $base_url
   *   The base URL Mink holds, which is empty when the suite sets none.
   */
  #[DataProvider('dataProviderTheContainerBuildsTheSession')]
  public function testTheContainerBuildsTheSession(string $base_url): void {
    $container = new ContainerBuilder();
    $container->setParameter('mink.base_url', $base_url);
    $container->setDefinition('driver', (new BrowserKitFactory())->buildDriver([])->setPublic(TRUE));
    $container->compile();

    $driver = $container->get('driver');

    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $this->assertInstanceOf(SiteHttpBrowser::class, $driver->getClient());
  }

  public static function dataProviderTheContainerBuildsTheSession(): \Iterator {
    yield 'a base URL with credentials' => ['https://bob:pw@example.com'];
    yield 'a base URL without credentials' => ['https://example.com'];
    yield 'no base URL' => [''];
  }

  /**
   * Tests the options recorded from the sessions the factory built.
   *
   * @param array<int, array<string, mixed>> $sessions
   *   The driver configuration of each session built.
   * @param array<string, mixed> $expected
   *   The options expected back.
   */
  #[DataProvider('dataProviderClientOptionsAreReadFromTheSessions')]
  public function testClientOptionsAreReadFromTheSessions(array $sessions, array $expected): void {
    $factory = new BrowserKitFactory();

    foreach ($sessions as $session) {
      $factory->buildDriver($session);
    }

    $this->assertSame($expected, $factory->getClientOptions());
  }

  public static function dataProviderClientOptionsAreReadFromTheSessions(): \Iterator {
    yield 'no session built' => [[], []];
    yield 'a session without options' => [[[]], []];
    yield 'a session with options' => [
      [['http_client_parameters' => ['verify_peer' => FALSE, 'timeout' => 30]]],
      ['timeout' => 30, 'verify_peer' => FALSE],
    ];
    yield 'sessions with the same options in a different order' => [
      [
        ['http_client_parameters' => ['timeout' => 30, 'headers' => ['X-B' => '2', 'X-A' => '1']]],
        ['http_client_parameters' => ['headers' => ['X-A' => '1', 'X-B' => '2'], 'timeout' => 30]],
      ],
      ['headers' => ['X-A' => '1', 'X-B' => '2'], 'timeout' => 30],
    ];
  }

  public function testSessionsWithDifferentOptionsAreRejected(): void {
    $factory = new BrowserKitFactory();
    $factory->buildDriver(['http_client_parameters' => ['timeout' => 30]]);
    $factory->buildDriver(['http_client_parameters' => ['timeout' => 60]]);

    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The 2 "browserkit_http" sessions declare different "http_client_parameters".');

    $factory->getClientOptions();
  }

  public function testExcludedSessionKeepsItsOwnOptions(): void {
    $factory = new BrowserKitFactory();
    $factory->buildDriver(['http_client_parameters' => ['timeout' => 30]]);
    $excluded = $factory->buildDriver(['http_client_parameters' => ['timeout' => 60]]);

    $this->assertSame(['timeout' => 30], $factory->getClientOptions($excluded));
  }

  /**
   * Builds the options tree the factory declares for a session.
   */
  protected function buildConfigTree(): ArrayNode {
    $builder = new ArrayNodeDefinition('browserkit_http');

    (new BrowserKitFactory())->configure($builder);

    $node = $builder->getNode(TRUE);
    $this->assertInstanceOf(ArrayNode::class, $node);

    return $node;
  }

}
