<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Driver;

use Behat\Mink\Exception\DriverException;
use DMore\ChromeDriver\ChromePage;
use DrevOps\BehatSteps\Extension\Http\CredentialScope;

/**
 * Page connection that adds the step headers to the covered hosts only.
 *
 * Chrome applies the headers of 'Network.setExtraHTTPHeaders' to every host.
 * This connection pauses each request to a covered host and adds them to that
 * request instead. Chrome drops the added headers on a redirect and pauses the
 * redirected request again, so each hop is checked on its own.
 */
final class ScopedChromePage extends ChromePage {

  /**
   * The headers to add, keyed by name.
   *
   * @var array<string, string>
   */
  protected array $headers = [];

  /**
   * Constructs a ScopedChromePage object.
   *
   * @param string $url
   *   The WebSocket URL of the page.
   * @param int|float|null $socket_timeout
   *   How long a read waits for the browser, in seconds.
   * @param \DrevOps\BehatSteps\Extension\Http\CredentialScope $scope
   *   The hosts to send the headers to.
   */
  public function __construct(string $url, int|float|null $socket_timeout, protected readonly CredentialScope $scope) {
    parent::__construct($url, $socket_timeout);
  }

  /**
   * Sets the headers to add to the requests that follow.
   *
   * @param array<string, string> $headers
   *   Header values keyed by name, empty to add none.
   */
  public function setHeaders(array $headers): void {
    $should_update = ($this->headers === []) !== ($headers === []);
    $this->headers = $headers;

    if ($should_update) {
      $this->send('Fetch.enable', ['handleAuthRequests' => TRUE, 'patterns' => $this->createPatterns()]);
    }
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $data
   *   The message, as the protocol describes it.
   */
  protected function processResponse(array $data): bool {
    $request = $data['params']['request'] ?? [];

    if (($data['method'] ?? NULL) !== 'Fetch.requestPaused' || $this->headers === [] || !$this->scope->covers((string) ($request['url'] ?? ''))) {
      return parent::processResponse($data);
    }

    $names = array_map(static fn(int|string $name): string => strtolower((string) $name), array_keys($this->headers));
    $kept = array_filter($request['headers'] ?? [], static fn(int|string $name): bool => !in_array(strtolower((string) $name), $names, TRUE), ARRAY_FILTER_USE_KEY);
    $headers = [];

    foreach ($kept + $this->headers as $name => $value) {
      $headers[] = ['name' => (string) $name, 'value' => (string) $value];
    }

    $request_id = $data['params']['requestId'];
    $this->sendWithoutWaiting('Fetch.continueRequest', ['requestId' => $request_id, 'headers' => $headers]);

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  protected function waitFor(callable $is_ready): mixed {
    while (TRUE) {
      try {
        return parent::waitFor($is_ready);
      }
      catch (DriverException $exception) {
        // The page canceled a request while it was paused, so there is nothing
        // left to continue.
        if (!str_contains($exception->getMessage(), 'Invalid InterceptionId')) {
          throw $exception;
        }
      }
    }
  }

  /**
   * Creates the patterns of the requests to pause.
   *
   * @return array<int, array<string, string>>
   *   The patterns, as the protocol describes them.
   */
  protected function createPatterns(): array {
    // The parent class answers the authentication requests of documents.
    $patterns = [['urlPattern' => '*', 'resourceType' => 'Document']];

    if ($this->headers === []) {
      return $patterns;
    }

    foreach ($this->scope->getHosts() as $host) {
      // An IPv6 address has several spellings, so each one is paused and the
      // scope decides which of them get the headers.
      if (str_starts_with($host, '[')) {
        $patterns[] = ['urlPattern' => '*://[*'];

        continue;
      }

      $patterns[] = ['urlPattern' => '*://' . $host . '/*'];
      $patterns[] = ['urlPattern' => '*://' . $host . ':*'];
    }

    return $patterns;
  }

}
