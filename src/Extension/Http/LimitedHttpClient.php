<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * Client that limits the size and the total time of its responses.
 *
 * The size is that of the decoded body, so a compressed response counts as
 * what it unpacks to. The time covers every request since the last call of
 * 'restart()', so a chain of redirects shares 1 limit.
 *
 * @see \DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser::request()
 */
final class LimitedHttpClient implements HttpClientInterface {

  /**
   * The key under Symfony's 'extra' option that holds the size limit in bytes.
   */
  public const string MAX_SIZE = 'max_size';

  /**
   * The size limit, in bytes, of a client whose caller sets none.
   */
  public const int DEFAULT_MAX_SIZE = 512 * 1024 * 1024;

  /**
   * The time limit, in seconds, of a client whose caller sets none.
   */
  public const int DEFAULT_MAX_DURATION = 600;

  /**
   * The memory, in bytes, to keep free beside the body of a response.
   *
   * The caller reads the whole body into memory. A body up to this size is not
   * compared with the memory limit, because PHP counts reusable memory as used.
   */
  protected const int MEMORY_RESERVE = 8 * 1024 * 1024;

  /**
   * The time the running chain of requests started, or NULL before the first.
   */
  protected ?float $startTime = NULL;

  /**
   * Constructs a LimitedHttpClient object.
   *
   * @param \Symfony\Contracts\HttpClient\HttpClientInterface $client
   *   The client to send through.
   * @param int $maxSize
   *   The largest decoded body, in bytes, or 0 for no limit.
   * @param float $maxDuration
   *   The longest time, in seconds, or 0 for no limit.
   */
  public function __construct(
    protected HttpClientInterface $client,
    protected readonly int $maxSize = self::DEFAULT_MAX_SIZE,
    protected readonly float $maxDuration = self::DEFAULT_MAX_DURATION,
  ) {}

  /**
   * Gives the next request the whole time limit.
   */
  public function restart(): void {
    $this->startTime = NULL;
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
   *
   * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
   *   When the response exceeds a limit.
   */
  public function request(string $method, string $url, array $options = []): ResponseInterface {
    if ($this->maxDuration > 0) {
      $this->startTime ??= microtime(TRUE);
      $remaining = $this->maxDuration - (microtime(TRUE) - $this->startTime);

      if ($remaining <= 0) {
        throw new TransportException(sprintf('The request took longer than the limit of %s seconds.', $this->maxDuration));
      }

      $options['max_duration'] = $remaining;
    }

    if ($this->maxSize <= 0) {
      return $this->client->request($method, $url, $options);
    }

    // The body is read twice: here and by the caller.
    $response = $this->client->request($method, $url, ['buffer' => TRUE] + $options);
    $this->requireSize($response);

    return $response;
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
   * Reads a response, up to the size limit.
   *
   * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
   *   When the body is larger than the limit, or larger than MEMORY_RESERVE
   *   and the free memory, or the transfer fails.
   */
  protected function requireSize(ResponseInterface $response): void {
    $size = 0;
    $memory_limit = ini_parse_quantity(ini_get('memory_limit'));
    // stream() throws for an error status that nothing has read yet.
    $response->getStatusCode();

    foreach ($this->client->stream($response) as $chunk) {
      $size += strlen($chunk->getContent());

      if ($size > $this->maxSize) {
        $response->cancel();

        throw new TransportException(sprintf('The response is larger than the limit of %s MB.', round($this->maxSize / 1024 / 1024, 2)));
      }

      if ($memory_limit > 0 && $size > self::MEMORY_RESERVE && memory_get_usage(TRUE) + $size + self::MEMORY_RESERVE > $memory_limit) {
        $response->cancel();

        throw new TransportException(sprintf('The response does not fit in the PHP memory limit of %s.', ini_get('memory_limit')));
      }
    }
  }

}
