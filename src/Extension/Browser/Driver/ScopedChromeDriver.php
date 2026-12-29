<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Driver;

use DMore\ChromeDriver\ChromeDriver;
use DMore\ChromeDriver\ChromePage;
use DMore\ChromeDriver\DevToolsConnection;
use DMore\ChromeDriver\HttpClient;
use DrevOps\BehatSteps\Extension\Browser\Adapter\ChromeAdapter;
use DrevOps\BehatSteps\Extension\Http\CredentialScope;
use WebSocket\Exception\ExceptionInterface;

/**
 * Chrome driver that sends the step headers to the covered hosts only.
 *
 * Basic-auth credentials are a header here too, because the parent class sets
 * them through 'setRequestHeader()'.
 */
final class ScopedChromeDriver extends ChromeDriver {

  /**
   * The method of the page connection that this driver relies on.
   */
  public const string REQUIRED_PAGE_METHOD = 'sendWithoutWaiting';

  /**
   * The step headers, keyed by name.
   *
   * @var array<string, string>
   */
  protected array $scopedHeaders = [];

  /**
   * Constructs a ScopedChromeDriver object.
   *
   * @param string $api_url
   *   The URL of the DevTools endpoint.
   * @param \DMore\ChromeDriver\HttpClient|null $http_client
   *   The client for that endpoint, or NULL for a new one.
   * @param string|null $base_url
   *   The site's base URL.
   * @param array<string, mixed> $options
   *   The driver options.
   * @param \DrevOps\BehatSteps\Extension\Http\CredentialScope $scope
   *   The hosts to send the headers to.
   */
  public function __construct(string $api_url, ?HttpClient $http_client, ?string $base_url, array $options, protected readonly CredentialScope $scope) {
    parent::__construct($api_url, $http_client, $base_url, $options);
  }

  /**
   * {@inheritdoc}
   *
   * @param string $name
   *   The header name.
   * @param string $value
   *   The header value. An empty string clears the header.
   */
  public function setRequestHeader($name, $value): void {
    $this->ensureStarted();

    // Header names ignore letter case.
    $headers = array_filter($this->scopedHeaders, static fn(int|string $key): bool => strcasecmp((string) $key, $name) !== 0, ARRAY_FILTER_USE_KEY);

    if ($value !== '') {
      $headers[$name] = $value;
    }

    $this->scopedHeaders = $headers;
    $this->sendRequestHeaders();
  }

  /**
   * {@inheritdoc}
   *
   * @param string $name
   *   The header name.
   */
  public function unsetRequestHeader($name): void {
    $this->setRequestHeader($name, '');
  }

  /**
   * {@inheritdoc}
   */
  public function reset(): void {
    $this->scopedHeaders = [];

    parent::reset();

    try {
      $this->sendRequestHeaders();
    }
    catch (ExceptionInterface) {
      // The parent class ignores a lost connection here too.
    }
  }

  /**
   * {@inheritdoc}
   *
   * @param string $window_id
   *   The window to connect to.
   */
  protected function connectToWindow($window_id): void {
    parent::connectToWindow($window_id);

    $property = new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY);
    $page = $property->getValue($this);

    // The parent class builds the connection itself, so it is replaced after.
    if (!$page instanceof ChromePage || $page instanceof ScopedChromePage) {
      return;
    }

    $url = (new \ReflectionProperty(DevToolsConnection::class, 'url'))->getValue($page);
    $timeout = (new \ReflectionProperty(DevToolsConnection::class, 'socket_timeout'))->getValue($page);
    $page->close();

    $scoped = new ScopedChromePage((string) $url, $timeout, $this->scope);
    $scoped->connect();
    $property->setValue($this, $scoped);
    $this->sendRequestHeaders();
  }

  /**
   * {@inheritdoc}
   */
  protected function sendRequestHeaders(): void {
    $page = (new \ReflectionProperty(ChromeDriver::class, ChromeAdapter::PAGE_PROPERTY))->getValue($this);

    if ($page instanceof ScopedChromePage) {
      $page->setHeaders($this->scopedHeaders);
    }
  }

}
