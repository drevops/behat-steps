<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;
use DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension;
use DrevOps\BehatSteps\Steps\Helper\Web\FixtureDirectoryTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\JsonPathTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\RequestHeadersTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\RestResponseTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Request;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;

/**
 * Test REST APIs with lightweight steps.
 *
 * - Set HTTP headers for subsequent requests, literally or from a JSON path
 *   in the last response.
 * - Send requests with any HTTP method (GET, POST, PUT, PATCH, DELETE), with
 *   a body written inline or read from a fixture file.
 * - Send form fields, multipart fields with files, and query parameters.
 * - Assert the response status code, headers, body content and time.
 *
 * Requests go through the `rest` Mink session, apart from the browser's: they
 * carry no browser cookies, and the browser keeps its page. The JSON and XML
 * steps read the same session.
 *
 * To fake an external API that the site itself calls, see
 * [Mocking external services](https://behat-steps.drevops.com/guides/mocking-services).
 *
 * The JSON path header steps require the optional `softcreatr/jsonpath`
 * package: `composer require --dev softcreatr/jsonpath:^2.0`.
 *
 * Skip processing with tag: `@behat-steps-skip:RestTrait`.
 *
 * @title REST APIs
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait RestTrait {

  use FixtureDirectoryTrait;
  use JsonPathTrait;
  use RequestHeadersTrait;
  use RestResponseTrait;
  use SavedValueTrait;
  use StringTrait;

  /**
   * The first digit of the status codes in each group.
   *
   * @var array<string, int>
   */
  protected const array REST_STATUS_GROUPS = [
    'informational' => 1,
    'success' => 2,
    'redirection' => 3,
    'client error' => 4,
    'server error' => 5,
  ];

  /**
   * The number of redirects a REST request follows before it fails.
   */
  protected const int REST_MAX_REDIRECTS = 20;

  /**
   * The server array keys of the headers that any site can receive.
   */
  protected const array REST_CONTENT_HEADERS = ['HTTP_ACCEPT' => TRUE, 'HTTP_ACCEPT_LANGUAGE' => TRUE];

  /**
   * The headers the REST steps set, sent with REST requests only.
   *
   * @var array<string, string>
   */
  protected array $restHeaders = [];

  /**
   * The seconds the last REST response took, or NULL when none has arrived.
   */
  protected ?float $restResponseTime = NULL;

  /**
   * Reset REST headers before each scenario.
   */
  #[BeforeScenario]
  public function restBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    $this->restHeaders = [];
  }

  /**
   * Set a REST header for subsequent requests.
   *
   * @code
   * Given the REST header "Accept" has the value "application/json"
   * Given the REST header "Authorization" has the value "Bearer abc123"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the REST header :name has the value :value')]
  public function restSetHeader(string $name, string $value): void {
    $this->restHeaders[$name] = $value;
  }

  /**
   * Set a REST header to the value at a JSON path in the last REST response.
   *
   * @code
   * Given the REST header "X-Session-Id" has the value from the JSON path "$.session_id"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the REST header :name has the value from the JSON path :path')]
  public function restSetHeaderFromJsonPath(string $name, string $path): void {
    $this->restHeaders[$name] = $this->restResolveHeaderValue($path);
  }

  /**
   * Set a REST header to a prefix and the value at a JSON path.
   *
   * The prefix is prepended as it is given, so a prefix separated from the
   * value by a space ends with that space.
   *
   * @code
   * Given the REST header "Authorization" has the value from the JSON path "$.access_token" with the prefix "Bearer "
   * @endcode
   *
   * @actor:system
   */
  #[Given('the REST header :name has the value from the JSON path :path with the prefix :prefix')]
  public function restSetHeaderFromJsonPathWithPrefix(string $name, string $path, string $prefix): void {
    $this->restHeaders[$name] = $prefix . $this->restResolveHeaderValue($path);
  }

  /**
   * Send a REST request to a URL.
   *
   * @code
   * When I send a REST "GET" request to "/api/resource"
   * When I send a REST "DELETE" request to "/api/resource/1"
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url')]
  public function restSendRequest(string $method, string $url): void {
    $this->restSend($method, $url);
  }

  /**
   * Send a REST request to a URL with a body.
   *
   * @code
   * When I send a REST "POST" request to "/api/resource" with the body:
   *   """
   *   {"name": "example"}
   *   """
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url with the body:')]
  public function restSendRequestWithBody(string $method, string $url, PyStringNode $body): void {
    $this->restSend($method, $url, $body->getRaw());
  }

  /**
   * Send a REST request to a URL with a body read from a fixture file.
   *
   * The file path is relative to the Mink `files_path` parameter.
   *
   * @code
   * When I send a REST "POST" request to "/api/import" with the body from the file "items.xml"
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url with the body from the file :filename')]
  public function restSendRequestWithBodyFromFile(string $method, string $url, string $filename): void {
    $this->restSend($method, $url, $this->fixtureDirectoryReadFile($filename));
  }

  /**
   * Send a REST request to a URL with URL-encoded form fields.
   *
   * Each row holds a field name and its value. A bracketed name such as
   * `address[zip]` builds a nested value, and a name ending in `[]` can repeat.
   * The request's `Content-Type` replaces one a REST header step set.
   *
   * @code
   * When I send a REST "POST" request to "/api/profile" with the following form fields:
   *   | name         | Jane |
   *   | address[zip] | 3000 |
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url with the following form fields:')]
  public function restSendRequestWithFormFields(string $method, string $url, TableNode $fields): void {
    $this->restSendFormFields($method, $url, $this->restParseFields($fields));
  }

  /**
   * Send a REST request to a URL with multipart fields, files included.
   *
   * Each row holds a field name and its value, named as form fields are. A
   * value starting with `@` sends the fixture file at that path, relative to
   * the Mink `files_path` parameter. Start the value with `@@` to send text
   * starting with `@`: `@@jane` sends `@jane`.
   *
   * @code
   * When I send a REST "POST" request to "/api/documents" with the following multipart fields:
   *   | title  | Report      |
   *   | author | @@jane      |
   *   | file   | @report.pdf |
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url with the following multipart fields:')]
  public function restSendRequestWithMultipartFields(string $method, string $url, TableNode $fields): void {
    $this->restSendMultipartFields($method, $url, $this->restParseFields($fields));
  }

  /**
   * Send a REST request to a URL with query parameters.
   *
   * Each row holds a parameter name and its value, named as form fields are.
   * The parameters follow any the URL already has.
   *
   * @code
   * When I send a REST "GET" request to "/api/items" with the following query parameters:
   *   | page         | 2    |
   *   | filter[type] | book |
   * @endcode
   *
   * @actor:person
   */
  #[When('I send a REST :method request to :url with the following query parameters:')]
  public function restSendRequestWithQueryParameters(string $method, string $url, TableNode $parameters): void {
    $fields = $this->restParseFields($parameters);

    if ($fields !== [] && $this->restHasSavedSite($url)) {
      throw new \RuntimeException(sprintf('The REST request has query parameters, but a saved value takes it to another site: "%s". Write the host in the step, or add it to the "rest.trusted_hosts" option.', $this->restResolveUrl($url)));
    }

    $this->restSendContent($method, $this->restBuildUrl($url, $fields), NULL, NULL, $url);
  }

  /**
   * Print the last REST response.
   *
   * @code
   * When I print the last REST response
   * @endcode
   *
   * @actor:person
   */
  #[When('I print the last REST response')]
  public function restPrintLastResponse(): void {
    print OutputSanitizer::escape($this->restResponseGetContent());
  }

  /**
   * Assert the REST response status code.
   *
   * @code
   * Then the REST response status code should be 200
   * Then the REST response status code should be 404
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response status code should be :code')]
  public function restAssertResponseStatusCodeEquals(string $code): void {
    $code = $this->stringParseInteger($code, 'status code');

    $actual = $this->restResponseGetStatusCode();

    if ($actual !== $code) {
      throw new ExpectationException(sprintf('Expected the REST response status code to be %d, but got %d. %s', $code, $actual, $this->restResponseFormatBody()), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response status code is in a group.
   *
   * The groups are "informational" (1xx), "success" (2xx), "redirection"
   * (3xx), "client error" (4xx) and "server error" (5xx).
   *
   * @code
   * Then the REST response status code should be in the group "success"
   * Then the REST response status code should be in the group "client error"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response status code should be in the group :group')]
  public function restAssertResponseStatusCodeInGroup(string $group): void {
    if (!isset(static::REST_STATUS_GROUPS[$group])) {
      throw new \RuntimeException(sprintf('The status code group must be one of "%s", but "%s" was given.', implode('", "', array_keys(static::REST_STATUS_GROUPS)), $group));
    }

    $actual = $this->restResponseGetStatusCode();

    if (intdiv($actual, 100) !== static::REST_STATUS_GROUPS[$group]) {
      throw new ExpectationException(sprintf('Expected the REST response status code to be in the group "%s", but got %d. %s', $group, $actual, $this->restResponseFormatBody()), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response arrived in less than a number of seconds.
   *
   * The time covers the whole request, any redirects it followed included.
   *
   * @code
   * Then the REST response should arrive in less than 2 seconds
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response should arrive in less than :seconds second(s)')]
  public function restAssertResponseTimeLessThan(string $seconds): void {
    $limit = $this->stringParseNumber($seconds, 'response time', 0);

    $actual = $this->restGetResponseTime();

    if ($actual >= $limit) {
      throw new ExpectationException(sprintf('Expected the REST response to arrive in less than %s seconds, but it took %.3f seconds.', $seconds, $actual), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response has an empty body.
   *
   * A body of only whitespace counts as empty.
   *
   * @code
   * Then the REST response should be empty
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response should be empty')]
  public function restAssertResponseEmpty(): void {
    if ($this->restResponseGetContent() !== '') {
      throw new ExpectationException(sprintf('The REST response is not empty, but it should be. %s', $this->restResponseFormatBody()), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response contains text.
   *
   * @code
   * Then the REST response should contain "success"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response should contain :value')]
  public function restAssertResponseContains(string $value): void {
    $content = $this->restResponseGetContent();

    if (!str_contains($content, $value)) {
      throw new ExpectationException(sprintf('The REST response does not contain "%s".', $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response contains a header.
   *
   * @code
   * Then the REST response should contain the header "Content-Type"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response should contain the header :name')]
  public function restAssertResponseHeaderExists(string $name): void {
    if ($this->restResponseFindHeader($name) === NULL) {
      throw new ExpectationException(sprintf('The REST response does not contain the header "%s".', $name), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert the REST response does not contain a header.
   *
   * @code
   * Then the REST response should not contain the header "Set-Cookie"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response should not contain the header :name')]
  public function restAssertResponseHeaderNotExists(string $name): void {
    if ($this->restResponseFindHeader($name) !== NULL) {
      throw new ExpectationException(sprintf('The REST response contains the header "%s", but it should not.', $name), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert a header of the REST response has an exact value.
   *
   * The comparison is case-sensitive.
   *
   * @code
   * Then the REST response header "Content-Type" should be "application/json"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response header :name should be :value')]
  public function restAssertResponseHeaderEquals(string $name, string $value): void {
    $actual = $this->restResponseFindHeader($name);

    if ($actual === NULL) {
      throw new ExpectationException(sprintf('The REST response does not contain the header "%s".', $name), $this->httpRestSession()->getDriver());
    }

    if ($actual !== $value) {
      throw new ExpectationException(sprintf('The REST response header "%s" is "%s", but it should be "%s".', $name, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert a header of the REST response contains a value.
   *
   * The comparison ignores case.
   *
   * @code
   * Then the REST response header "Content-Type" should contain "application/json"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response header :name should contain :value')]
  public function restAssertResponseHeaderContains(string $name, string $value): void {
    $actual = $this->restResponseFindHeader($name);

    if ($actual === NULL) {
      throw new ExpectationException(sprintf('The REST response does not contain the header "%s".', $name), $this->httpRestSession()->getDriver());
    }

    if (!str_contains(strtolower($actual), strtolower($value))) {
      throw new ExpectationException(sprintf('The REST response header "%s" is "%s" and does not contain "%s".', $name, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert a header of the REST response does not contain a value.
   *
   * The comparison ignores case.
   *
   * @code
   * Then the REST response header "Cache-Control" should not contain "public"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the REST response header :name should not contain :value')]
  public function restAssertResponseHeaderNotContains(string $name, string $value): void {
    $actual = $this->restResponseFindHeader($name);

    if ($actual === NULL) {
      throw new ExpectationException(sprintf('The REST response does not contain the header "%s".', $name), $this->httpRestSession()->getDriver());
    }

    if (str_contains(strtolower($actual), strtolower($value))) {
      throw new ExpectationException(sprintf('The REST response header "%s" is "%s" and contains "%s", but it should not.', $name, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Resolve a relative URL against the Mink base URL.
   *
   * @param string $url
   *   The URL to resolve.
   *
   * @return string
   *   The resolved absolute URL.
   */
  public function restResolveUrl(string $url): string {
    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
      return $url;
    }

    return rtrim($this->getMinkParameter('base_url'), '/') . '/' . ltrim($url, '/');
  }

  /**
   * Send a REST request through the REST session.
   *
   * The request carries the scenario's request headers, such as the one the
   * basic authentication step sets, and the REST headers over them.
   *
   * @param string $method
   *   The HTTP method, in any case.
   * @param string $url
   *   The URL, relative to the Mink base URL or absolute.
   * @param string|null $body
   *   The request body, or NULL to send none.
   */
  public function restSend(string $method, string $url, ?string $body = NULL): void {
    $this->restSendContent($method, $url, $body);
  }

  /**
   * Send a REST request with URL-encoded form fields.
   *
   * @param string $method
   *   The HTTP method, in any case.
   * @param string $url
   *   The URL, relative to the Mink base URL or absolute.
   * @param array<int, array{string, string}> $fields
   *   The name and the value of each field.
   */
  public function restSendFormFields(string $method, string $url, array $fields): void {
    $this->restSendContent($method, $url, $this->restEncodeFields($fields), 'application/x-www-form-urlencoded');
  }

  /**
   * Send a REST request with multipart fields.
   *
   * @param string $method
   *   The HTTP method, in any case.
   * @param string $url
   *   The URL, relative to the Mink base URL or absolute.
   * @param array<int, array{string, string}> $fields
   *   The name and the value of each field. A value starting with `@` names a
   *   fixture file, and one starting with `@@` is text starting with `@`.
   *
   * @throws \RuntimeException
   *   When a fixture file cannot be resolved, as for fixtureDirectoryGetFile().
   */
  public function restSendMultipartFields(string $method, string $url, array $fields): void {
    $parts = [];

    // FormDataPart takes a repeated name only as a list of 1-item arrays.
    foreach ($fields as [$name, $value]) {
      $parts[] = [$name => $this->restCreatePartValue($value)];
    }

    $form = new FormDataPart($parts);

    $this->restSendContent($method, $url, $form->bodyToString(), $form->getPreparedHeaders()->get('Content-Type')?->getBodyAsString());
  }

  /**
   * Build a URL with query parameters added to it.
   *
   * @param string $url
   *   The URL, which can already have a query and a fragment.
   * @param array<int, array{string, string}> $parameters
   *   The name and the value of each parameter.
   *
   * @return string
   *   The URL, its own parameters first.
   */
  public function restBuildUrl(string $url, array $parameters): string {
    if ($parameters === []) {
      return $url;
    }

    [$base, $fragment] = explode('#', $url, 2) + [1 => NULL];
    $separator = '?';

    if (str_contains($base, '?')) {
      $separator = str_ends_with($base, '?') || str_ends_with($base, '&') ? '' : '&';
    }

    return $base . $separator . $this->restEncodeFields($parameters) . ($fragment === NULL ? '' : '#' . $fragment);
  }

  /**
   * Parse a table of names and values into fields.
   *
   * @param \Behat\Gherkin\Node\TableNode $table
   *   The table, with a name and a value in each row and no header row.
   *
   * @return array<int, array{string, string}>
   *   The name and the value of each row, repeated names included.
   *
   * @throws \RuntimeException
   *   When the table does not have 2 columns, or a name is empty.
   */
  public function restParseFields(TableNode $table): array {
    $fields = [];

    foreach ($table->getRows() as $row) {
      if (count($row) !== 2) {
        throw new \RuntimeException(sprintf('The table must have 2 columns, a name and a value, but it has %d.', count($row)));
      }

      if ($row[0] === '') {
        throw new \RuntimeException(sprintf('The name of the value "%s" in the table cannot be empty.', $row[1]));
      }

      $fields[] = [$row[0], $row[1]];
    }

    return $fields;
  }

  /**
   * Get the time the last REST response took to arrive.
   *
   * @return float
   *   The time in seconds, redirects included.
   *
   * @throws \RuntimeException
   *   When no REST response has arrived in the scenario.
   */
  public function restGetResponseTime(): float {
    return $this->restResponseTime ?? throw $this->restResponseCreateMissingException();
  }

  /**
   * Sends a REST request and records the time its response took.
   *
   * @param string $method
   *   The HTTP method, in any case.
   * @param string $url
   *   The URL, relative to the Mink base URL or absolute.
   * @param string|null $body
   *   The request body, or NULL to send none.
   * @param string|null $content_type
   *   The content type of the body, which replaces one a header step set, or
   *   NULL to keep the header as it is.
   * @param string|null $written_url
   *   The URL as the step received it, when $url differs from it.
   *
   * @throws \RuntimeException
   *   When a saved value takes a request with a body to another site.
   */
  protected function restSendContent(string $method, string $url, ?string $body, ?string $content_type = NULL, ?string $written_url = NULL): void {
    $browser = $this->restGetBrowser();
    $server = $this->restCreateServerArray();

    if ($this->restHasSavedSite($written_url ?? $url)) {
      if ($body !== NULL && $body !== '') {
        throw new \RuntimeException(sprintf('The REST request has a body, but a saved value takes it to another site: "%s". Write the host in the step, or add it to the "rest.trusted_hosts" option.', $this->restResolveUrl($url)));
      }

      $server = array_intersect_key($server, self::REST_CONTENT_HEADERS + ['CONTENT_TYPE' => TRUE]);
      $server[SiteHttpBrowser::OMIT_IDENTITY] = TRUE;
    }

    if ($content_type !== NULL) {
      $server['CONTENT_TYPE'] = $content_type;
    }

    $this->restResponseTime = NULL;
    $started = microtime(TRUE);

    $is_following = $browser->isFollowingRedirects();
    $browser->followRedirects(FALSE);

    try {
      $browser->request(strtoupper($method), $this->restResolveUrl($url), [], [], $server, $body);

      if ($is_following) {
        $this->restFollowRedirects($browser, $server);
      }
    }
    finally {
      $browser->followRedirects($is_following);
    }

    $this->restResponseTime = microtime(TRUE) - $started;
  }

  /**
   * Follows the redirects of the last request, up to a limit.
   *
   * A redirect to another site gets no body and only the headers that
   * negotiate content, because the others can hold credentials.
   *
   * @param \Symfony\Component\BrowserKit\AbstractBrowser<covariant object, covariant object> $browser
   *   The browser, which has sent the request.
   * @param array<string, string|true> $server
   *   The server array of the request.
   *
   * @throws \RuntimeException
   *   When the response is still a redirect after the last one allowed.
   */
  protected function restFollowRedirects(AbstractBrowser $browser, array $server): void {
    $negotiation = array_intersect_key($server, self::REST_CONTENT_HEADERS + [SiteHttpBrowser::OMIT_IDENTITY => TRUE]);
    $start = $browser->getInternalRequest()->getUri();

    for ($count = 0; TRUE; $count++) {
      $status = $browser->getInternalResponse()->getStatusCode();
      $location = $browser->getInternalResponse()->getHeader('Location');

      if ($status < 300 || $status >= 400 || !is_string($location) || $location === '') {
        return;
      }

      if ($count === self::REST_MAX_REDIRECTS) {
        throw new \RuntimeException(sprintf('The REST request was redirected more than %d times.', self::REST_MAX_REDIRECTS));
      }

      $current = $browser->getInternalRequest()->getUri();
      $target = preg_match('~^[/\\\\]{2}~', $location) === 1 ? parse_url($current, PHP_URL_SCHEME) . ':' . $location : $location;

      // The browser repeats the marker that an earlier redirect added.
      $is_omitted = !isset($server[SiteHttpBrowser::OMIT_IDENTITY]) && isset($browser->getInternalRequest()->getServer()[SiteHttpBrowser::OMIT_IDENTITY]);

      if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $target) === 1 && ($is_omitted || !$this->restIsTrustedSite($current, $target))) {
        // The browser holds back the session's own credentials only on a
        // redirect that it follows itself, repeating the last request.
        $identity = $this->restIsTrustedSite($start, $target) ? [] : [SiteHttpBrowser::OMIT_IDENTITY => TRUE];
        $request = new Request($current, $browser->getInternalRequest()->getMethod(), [], [], [], $negotiation + $identity);
        (new \ReflectionProperty(AbstractBrowser::class, 'internalRequest'))->setValue($browser, $request);
      }

      $browser->followRedirect();
    }
  }

  /**
   * Whether a saved value takes a request to a site other than the suite's.
   *
   * The site under test can choose a saved value, so the scenario's headers
   * go to another host only when the step names it.
   *
   * @param string $url
   *   The URL as the step received it.
   */
  protected function restHasSavedSite(string $url): bool {
    $written = $this->savedValueReplace($url, static fn(): string => "\0");

    if ($written === NULL || preg_match('~^https?://[^/?#\\\\\0]+([/?#\\\\]|$)~i', $written) === 1) {
      return FALSE;
    }

    return !$this->restIsTrustedSite((string) $this->getMinkParameter('base_url'), $this->restResolveUrl($url));
  }

  /**
   * Whether a URL gets the headers and the body meant for another one.
   *
   * It does on the same site, and on a host of the 'trusted_hosts' option. A
   * change from HTTPS to HTTP never keeps them.
   */
  protected function restIsTrustedSite(string $current, string $target): bool {
    if ($this->restIsSameSite($current, $target)) {
      return TRUE;
    }

    $is_downgrade = strtolower((string) parse_url($current, PHP_URL_SCHEME)) === 'https' && strtolower((string) parse_url($target, PHP_URL_SCHEME)) !== 'https';

    return !$is_downgrade && in_array(strtolower((string) parse_url($target, PHP_URL_HOST)), $this->restGetTrustedHosts(), TRUE);
  }

  /**
   * Whether 2 URLs belong to the same site.
   *
   * The site is the scheme, the host, with or without 'www.', and the port. A
   * change from HTTP to HTTPS stays on the site when both ports are the
   * default ones.
   */
  protected function restIsSameSite(string $current, string $target): bool {
    [$current_scheme, $current_host, $current_port] = $this->restParseSite($current);
    [$target_scheme, $target_host, $target_port] = $this->restParseSite($target);

    if ($current_host === '' || $current_host !== $target_host) {
      return FALSE;
    }

    if ($current_scheme === $target_scheme) {
      return $current_port === $target_port;
    }

    return [$current_scheme, $current_port, $target_scheme, $target_port] === ['http', 80, 'https', 443];
  }

  /**
   * Parses the scheme, the host without 'www.' and the port of a URL.
   *
   * @return array{string, string, int|null}
   *   The scheme and the host in lowercase, and the port, or NULL for a scheme
   *   without a default one.
   */
  protected function restParseSite(string $url): array {
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host = (string) preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    $port = parse_url($url, PHP_URL_PORT);

    return [$scheme, $host, is_int($port) ? $port : ['http' => 80, 'https' => 443][$scheme] ?? NULL];
  }

  /**
   * Get the hosts that a REST request can take its headers and body to.
   *
   * @return array<int, string>
   *   The host names, in lowercase.
   *
   * @throws \RuntimeException
   *   When an entry of the `trusted_hosts` option is not a host name.
   */
  public function restGetTrustedHosts(): array {
    $hosts = [];

    foreach ($this->getOptionArray('rest', 'trusted_hosts') as $host) {
      if (!is_string($host) || preg_match('~^(?:\[[0-9a-f:.]+\]|[^\s/:?#@*\\\\\[\]]+)\z~i', $host) !== 1) {
        throw new \RuntimeException(sprintf('The "rest.trusted_hosts" option holds "%s", which is not a host name. Write each entry as a host such as "api.example.com", without a scheme, a port, a path or a wildcard.', is_scalar($host) ? (string) $host : get_debug_type($host)));
      }

      $hosts[] = strtolower($host);
    }

    return $hosts;
  }

  /**
   * URL-encodes fields, keeping their order and repeated names.
   *
   * @param array<int, array{string, string}> $fields
   *   The name and the value of each field.
   */
  protected function restEncodeFields(array $fields): string {
    $pairs = [];

    foreach ($fields as [$name, $value]) {
      $pairs[] = urlencode($name) . '=' . urlencode($value);
    }

    return implode('&', $pairs);
  }

  /**
   * Creates the value of a multipart field: text, or the file it names.
   *
   * An '@' that a saved value starts with is text.
   *
   * @param string $value
   *   The value, as restSendMultipartFields() takes it.
   */
  protected function restCreatePartValue(string $value): string|DataPart {
    $written = $this->savedValueReplace($value, static fn(): string => ' ') ?? $value;

    if (!str_starts_with($value, '@') || !str_starts_with($written, '@')) {
      return $value;
    }

    if (str_starts_with($value, '@@')) {
      return substr($value, 1);
    }

    $this->savedValueRequireRelativePath($value, 'the file path');

    return DataPart::fromPath($this->fixtureDirectoryGetFile(substr($value, 1)));
  }

  /**
   * Get the scalar at a JSON path in the last REST response.
   *
   * @param string $path
   *   The JSONPath expression, which must match exactly 1 scalar.
   *
   * @return mixed
   *   The matched scalar, or NULL for a JSON `null`.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the expression matches no value, more than 1, or an array or object.
   * @throws \RuntimeException
   *   When no REST request has been sent, or the response is not JSON.
   */
  public function restGetResponseJsonValue(string $path): mixed {
    return $this->jsonPathGetScalar($this->jsonPathDecode($this->restResponseGetContent()), $path);
  }

  /**
   * Resolves a JSON path in the last REST response to a header value.
   *
   * A JSON boolean becomes "true" or "false", and a number its string form.
   *
   * @param string $path
   *   The JSONPath expression.
   *
   * @return string
   *   The header value.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the expression matches a JSON `null`, which a header can't carry.
   */
  protected function restResolveHeaderValue(string $path): string {
    $value = $this->restGetResponseJsonValue($path);

    if ($value === NULL) {
      throw new ExpectationException(sprintf('The JSON path "%s" is null in the REST response, but a value is required.', $path), $this->httpRestSession()->getDriver());
    }

    return $this->jsonPathFormatScalar($value);
  }

  /**
   * Get the BrowserKit browser the REST session drives.
   *
   * @return \Symfony\Component\BrowserKit\AbstractBrowser<covariant object, covariant object>
   *   The browser.
   *
   * @throws \RuntimeException
   *   When the REST session runs a browser driver other than BrowserKit.
   */
  public function restGetBrowser(): AbstractBrowser {
    $driver = $this->httpRestSession()->getDriver();

    if (!$driver instanceof BrowserKitDriver) {
      throw new \RuntimeException(sprintf('The "%s" Mink session must run the BrowserKit browser driver, but it runs "%s".', BehatStepsExtension::REST_SESSION, $driver::class));
    }

    return $driver->getClient();
  }

  /**
   * Convert the stored headers to the server array format for BrowserKit.
   *
   * A REST header replaces a scenario request header of the same name.
   *
   * @return array<string, string>
   *   The server array.
   */
  protected function restCreateServerArray(): array {
    $server = [];

    foreach ([$this->requestHeadersAll(), $this->restHeaders] as $headers) {
      foreach ($headers as $name => $value) {
        $key = strtoupper(str_replace('-', '_', $name));
        $prefix = in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], TRUE) ? '' : 'HTTP_';
        $server[$prefix . $key] = $value;
      }
    }

    return $server;
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function restConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: "If `TRUE`, clears the REST headers before each scenario. If `FALSE`, they aren't cleared, which changes nothing, because Behat builds a new context for each scenario and its headers start empty."),
      new Option('trusted_hosts', default: [], description: 'The hosts, besides the site itself, that keep the headers, the credentials and the body of a REST request when a saved value or a redirect takes the request there. The site is the scheme, host and port the request starts from, with or without `www.`, so list a subdomain, or the host itself when it uses another port. An entry is a whole host name, without a scheme, a port, a path or a wildcard, and it matches every port. Every listed host receives the API tokens and the data of the suite, so list only hosts you control. A redirect to another scheme, host or port drops the `Authorization` and `Cookie` headers even when the list holds its host. A change from HTTPS to HTTP drops the other credentials and the body too, whatever the list holds.'),
    ];
  }

}
