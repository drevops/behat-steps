<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Mink\Exception\DriverException;

/**
 * Reads the last response of the REST session.
 *
 * Every reader throws the same \RuntimeException when no REST request has
 * been sent.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait RestResponseTrait {

  /**
   * The most characters of the response body a failure message quotes.
   */
  protected const int REST_RESPONSE_EXCERPT_LENGTH = 200;

  /**
   * Get the content of the last REST response.
   *
   * @return string
   *   The response body.
   *
   * @throws \RuntimeException
   *   When no REST request has been sent in the scenario.
   */
  public function restResponseGetContent(): string {
    try {
      return $this->httpRestSession()->getPage()->getContent();
    }
    catch (DriverException $exception) {
      throw $this->restResponseCreateMissingException($exception);
    }
  }

  /**
   * Get the status code of the last REST response.
   *
   * @return int
   *   The HTTP status code.
   *
   * @throws \RuntimeException
   *   When no REST request has been sent in the scenario.
   */
  public function restResponseGetStatusCode(): int {
    try {
      return $this->httpRestSession()->getStatusCode();
    }
    catch (DriverException $exception) {
      throw $this->restResponseCreateMissingException($exception);
    }
  }

  /**
   * Find a header of the last REST response.
   *
   * @param string $name
   *   The header name, in any case.
   *
   * @return string|null
   *   The header's first value, or NULL when the response has no such header.
   *
   * @throws \RuntimeException
   *   When no REST request has been sent in the scenario.
   */
  public function restResponseFindHeader(string $name): ?string {
    try {
      return $this->httpRestSession()->getResponseHeader($name);
    }
    catch (DriverException $exception) {
      throw $this->restResponseCreateMissingException($exception);
    }
  }

  /**
   * Format the body of the last REST response for a failure message.
   *
   * @return string
   *   A sentence quoting the start of the body on 1 line, or saying that the
   *   body is empty or holds only whitespace or control characters.
   */
  protected function restResponseFormatBody(): string {
    $content = $this->restResponseGetContent();

    if ($content === '') {
      return 'The response body is empty.';
    }

    // A response can hold invalid UTF-8 and terminal escape sequences.
    $body = trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', mb_scrub($content, 'UTF-8')));

    if ($body === '') {
      return 'The response body holds only whitespace or control characters.';
    }

    if (mb_strlen($body, 'UTF-8') <= static::REST_RESPONSE_EXCERPT_LENGTH) {
      return sprintf('The response body is "%s".', $body);
    }

    return sprintf('The response body starts with "%s...".', mb_substr($body, 0, static::REST_RESPONSE_EXCERPT_LENGTH, 'UTF-8'));
  }

  /**
   * Create the exception for a read before any REST request.
   *
   * @param \Behat\Mink\Exception\DriverException|null $previous
   *   The exception the browser driver threw, or NULL when it threw none.
   */
  protected function restResponseCreateMissingException(?DriverException $previous = NULL): \RuntimeException {
    return new \RuntimeException('No REST request has been sent in this scenario. The REST, JSON and XML steps read the response of "When I send a REST :method request to :url", not the page the browser loaded.', 0, $previous);
  }

}
