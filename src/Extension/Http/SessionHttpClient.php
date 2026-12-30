<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * Client that can leave the headers and credentials of its session out.
 *
 * The wrapped client adds the options of a declared session to every request.
 * The connection options, such as a proxy, always apply.
 *
 * @see \DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser::doRequest()
 */
final class SessionHttpClient implements HttpClientInterface {

  /**
   * Whether requests go without the session's headers and credentials.
   */
  protected bool $isIdentityOmitted = FALSE;

  /**
   * Constructs a SessionHttpClient object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client that adds the session's options.
   * @param array<array-key, mixed> $options
   *   The options of the session.
   */
  public function __construct(protected HttpClientInterface $client, protected readonly array $options) {}

  /**
   * Sets whether requests go without the session's headers and credentials.
   */
  public function omitIdentity(bool $is_omitted): void {
    $this->isIdentityOmitted = $is_omitted;
  }

  /**
   * {@inheritdoc}
   *
   * @param string $method
   *   The HTTP method.
   * @param string $url
   *   The URL.
   * @param array<array-key, mixed> $options
   *   Symfony HttpClient options.
   */
  public function request(string $method, string $url, array $options = []): ResponseInterface {
    if ($this->isIdentityOmitted) {
      // A NULL option and a header without values replace the defaults.
      $options += ['auth_basic' => NULL, 'auth_bearer' => NULL] + (isset($this->options['auth_ntlm']) ? ['auth_ntlm' => NULL] : []);
      $options['headers'] = $this->addEmptyHeaders(is_array($options['headers'] ?? NULL) ? $options['headers'] : []);
    }

    return $this->client->request($method, $url, $options);
  }

  /**
   * {@inheritdoc}
   */
  public function stream(ResponseInterface|iterable $responses, ?float $timeout = NULL): ResponseStreamInterface {
    return $this->client->stream($responses, $timeout);
  }

  /**
   * {@inheritdoc}
   *
   * @param array<array-key, mixed> $options
   *   Symfony HttpClient options.
   */
  public function withOptions(array $options): static {
    $clone = clone $this;
    $clone->client = $this->client->withOptions($options);

    return $clone;
  }

  /**
   * Adds each header of the session that a request does not set, without value.
   *
   * @param array<array-key, mixed> $headers
   *   The headers of the request, keyed by name.
   *
   * @return array<array-key, mixed>
   *   The headers to send.
   */
  protected function addEmptyHeaders(array $headers): array {
    $session_headers = $this->options['headers'] ?? [];
    $names = array_map(static fn(int|string $name): string => strtolower((string) $name), array_keys($headers));

    foreach (is_iterable($session_headers) ? $session_headers : [] as $name => $value) {
      // A header is a name with a value, or a whole 'Name: value' line.
      $name = strtolower(trim(is_int($name) && is_string($value) ? explode(':', $value, 2)[0] : (string) $name));

      if (!in_array($name, $names, TRUE)) {
        $headers[$name] = [];
      }
    }

    return $headers;
  }

}
