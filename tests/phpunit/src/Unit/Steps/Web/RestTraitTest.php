<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Http\SessionHttpClient;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Steps\Web\RestTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for RestTrait.
 */
#[CoversTrait(RestTrait::class)]
class RestTraitTest extends UnitTestCase {

  /**
   * Tests the headers a REST request carries.
   *
   * @param array<string, string> $request_headers
   *   The scenario's request headers.
   * @param array<string, string> $rest_headers
   *   The REST headers.
   * @param array<string, string> $expected
   *   The headers expected on the request, keyed by lowercase name.
   */
  #[DataProvider('dataProviderSendHeaders')]
  public function testSendHeaders(array $request_headers, array $rest_headers, array $expected): void {
    $object = new RestTraitTestImplementation();

    foreach ($request_headers as $name => $value) {
      $object->requestHeadersSet($name, $value);
    }

    foreach ($rest_headers as $name => $value) {
      $object->restSetHeader($name, $value);
    }

    $object->restSend('post', 'http://example.com/api', '{"name": "example"}');

    $this->assertSame('POST', $object->requests[0]['method']);
    $this->assertSame('{"name": "example"}', $object->requests[0]['body']);
    $this->assertSame($expected, array_intersect_key($object->requests[0]['headers'], $expected));
    $this->assertSame(200, $object->restResponseGetStatusCode());
    $this->assertSame('{"status": "ok"}', $object->restResponseGetContent());
  }

  public static function dataProviderSendHeaders(): array {
    return [
      'scenario headers' => [['X-Config-No-Override' => 'system.site'], [], ['x-config-no-override' => 'system.site']],
      'REST headers' => [[], ['Accept' => 'application/json', 'Content-Type' => 'application/json'], ['accept' => 'application/json', 'content-type' => 'application/json']],
      'REST header replaces a scenario header' => [['Authorization' => 'Basic YTpi'], ['Authorization' => 'Bearer t1'], ['authorization' => 'Bearer t1']],
      'REST header replaces a scenario header in another case' => [['authorization' => 'Basic YTpi'], ['Authorization' => 'Bearer t1'], ['authorization' => 'Bearer t1']],
    ];
  }

  public function testBeforeScenarioClearsRestHeaders(): void {
    $object = new RestTraitTestImplementation();
    $object->restSetHeader('X-Custom', 'value');

    $object->restBeforeScenario($this->createBeforeScenarioScope());
    $object->restSend('GET', 'http://example.com/api');

    $this->assertArrayNotHasKey('x-custom', $object->requests[0]['headers']);
  }

  /**
   * Tests the reads that fail before any REST request.
   *
   * @param string $method
   *   The helper to call.
   * @param array<int, string> $arguments
   *   The arguments to call it with.
   */
  #[DataProvider('dataProviderResponseRequiresRequest')]
  public function testResponseRequiresRequest(string $method, array $arguments): void {
    $object = new RestTraitTestImplementation();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No REST request has been sent in this scenario. The REST, JSON and XML steps read the response of "When I send a REST :method request to :url", not the page the browser loaded.');

    $object->{$method}(...$arguments);
  }

  public static function dataProviderResponseRequiresRequest(): array {
    return [
      'content' => ['restResponseGetContent', []],
      'status code' => ['restResponseGetStatusCode', []],
      'header' => ['restResponseFindHeader', ['Content-Type']],
      'time' => ['restGetResponseTime', []],
    ];
  }

  public function testResponseFindsHeader(): void {
    $object = new RestTraitTestImplementation();
    $object->restSend('GET', 'http://example.com/api');

    $this->assertSame('application/json', $object->restResponseFindHeader('content-type'));
    $this->assertNull($object->restResponseFindHeader('X-Nonexistent-Header'));
  }

  /**
   * Tests setting a REST header from a JSON path in the last response.
   *
   * @param string $path
   *   The JSONPath expression.
   * @param string $prefix
   *   The prefix, or an empty string to use the step without one.
   * @param string $expected
   *   The header value expected on the next request.
   */
  #[DataProvider('dataProviderSetHeaderFromJsonPath')]
  public function testSetHeaderFromJsonPath(string $path, string $prefix, string $expected): void {
    $object = new RestTraitTestImplementation();
    $object->responseBody = '{"access_token": "t1", "expires_in": 3600, "ratio": 1.5, "refresh": true, "revoked": false}';
    $object->restSend('POST', 'http://example.com/oauth/token');

    if ($prefix === '') {
      $object->restSetHeaderFromJsonPath('X-Token', $path);
    }
    else {
      $object->restSetHeaderFromJsonPathWithPrefix('X-Token', $path, $prefix);
    }

    $object->restSend('GET', 'http://example.com/api');

    $this->assertSame($expected, $object->requests[1]['headers']['x-token']);
  }

  public static function dataProviderSetHeaderFromJsonPath(): array {
    return [
      'string' => ['$.access_token', '', 't1'],
      'integer' => ['$.expires_in', '', '3600'],
      'float' => ['$.ratio', '', '1.5'],
      'true' => ['$.refresh', '', 'true'],
      'false' => ['$.revoked', '', 'false'],
      'prefix' => ['$.access_token', 'Bearer ', 'Bearer t1'],
      'prefix without a space' => ['$.access_token', 'token=', 'token=t1'],
    ];
  }

  /**
   * Tests that a JSON path read returns the value it matched, NULL included.
   *
   * @param string $body
   *   The response body.
   * @param mixed $expected
   *   The value expected.
   */
  #[DataProvider('dataProviderGetResponseJsonValue')]
  public function testGetResponseJsonValue(string $body, mixed $expected): void {
    $object = new RestTraitTestImplementation();
    $object->responseBody = $body;
    $object->restSend('GET', 'http://example.com/api');

    $this->assertSame($expected, $object->restGetResponseJsonValue('$.token'));
  }

  public static function dataProviderGetResponseJsonValue(): array {
    return [
      'string' => ['{"token": "t1"}', 't1'],
      'integer' => ['{"token": 3600}', 3600],
      'float' => ['{"token": 1.5}', 1.5],
      'true' => ['{"token": true}', TRUE],
      'false' => ['{"token": false}', FALSE],
      'null' => ['{"token": null}', NULL],
    ];
  }

  /**
   * Tests that the steps setting a header fail on a JSON null.
   *
   * @param string $prefix
   *   The header prefix, or an empty string to use the step without a prefix.
   */
  #[DataProvider('dataProviderSetHeaderFromJsonPathFailsOnNull')]
  public function testSetHeaderFromJsonPathFailsOnNull(string $prefix): void {
    $object = new RestTraitTestImplementation();
    $object->responseBody = '{"token": null}';
    $object->restSend('GET', 'http://example.com/api');

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The JSON path "$.token" is null in the REST response, but a value is required.');

    if ($prefix === '') {
      $object->restSetHeaderFromJsonPath('X-Token', '$.token');

      return;
    }

    $object->restSetHeaderFromJsonPathWithPrefix('X-Token', '$.token', $prefix);
  }

  public static function dataProviderSetHeaderFromJsonPathFailsOnNull(): array {
    return [
      'without a prefix' => [''],
      'with a prefix' => ['Bearer '],
    ];
  }

  /**
   * Tests the JSON path reads that fail on the last response.
   *
   * @param string $body
   *   The response body.
   * @param string $path
   *   The JSONPath expression.
   * @param class-string<\Throwable> $expected_exception
   *   The exception class.
   * @param string $expected_message
   *   The exception message.
   */
  #[DataProvider('dataProviderGetResponseJsonValueThrows')]
  public function testGetResponseJsonValueThrows(string $body, string $path, string $expected_exception, string $expected_message): void {
    $object = new RestTraitTestImplementation();
    $object->responseBody = $body;
    $object->restSend('GET', 'http://example.com/api');

    $this->expectException($expected_exception);
    $this->expectExceptionMessage($expected_message);

    $object->restGetResponseJsonValue($path);
  }

  public static function dataProviderGetResponseJsonValueThrows(): array {
    return [
      'not JSON' => ['<html></html>', '$.token', \RuntimeException::class, 'Failed to decode JSON: Syntax error.'],
      'missing' => ['{"token": "t1"}', '$.missing', ExpectationException::class, 'The JSON path "$.missing" was not found.'],
      'container' => ['{"token": {"value": "t1"}}', '$.token', ExpectationException::class, 'The JSON path "$.token" resolves to an array or object, but a scalar value is required for this assertion.'],
      'several' => ['{"tokens": ["t1", "t2"]}', '$.tokens[*]', ExpectationException::class, 'The JSON path "$.tokens[*]" matched 2 values, but a single value is required for this assertion.'],
    ];
  }

  public function testGetResponseJsonValueRequiresRequest(): void {
    $object = new RestTraitTestImplementation();

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No REST request has been sent in this scenario.');

    $object->restGetResponseJsonValue('$.token');
  }

  public function testSendRequestWithBodyFromFile(): void {
    $this->writeFixture('fixtures/items.xml', '<items><item>1</item></items>');
    $object = new RestTraitTestImplementation();
    $object->setMinkParameters(['files_path' => static::$tmp . '/fixtures']);

    $object->restSendRequestWithBodyFromFile('put', 'http://example.com/api/import', 'items.xml');

    $this->assertSame('PUT', $object->requests[0]['method']);
    $this->assertSame('<items><item>1</item></items>', $object->requests[0]['body']);
  }

  public function testSendRequestWithBodyFromFileRequiresFile(): void {
    mkdir(static::$tmp . '/fixtures');
    $object = new RestTraitTestImplementation();
    $object->setMinkParameters(['files_path' => static::$tmp . '/fixtures']);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('items.xml" does not exist.');

    $object->restSendRequestWithBodyFromFile('POST', 'http://example.com/api/import', 'items.xml');
  }

  /**
   * Tests the body and the content type of URL-encoded form fields.
   *
   * @param array<int, list<string>> $rows
   *   The rows of the step's table.
   * @param string $expected_body
   *   The body expected on the request.
   * @param array<string, mixed> $expected_fields
   *   The fields PHP parses from that body.
   */
  #[DataProvider('dataProviderSendRequestWithFormFields')]
  public function testSendRequestWithFormFields(array $rows, string $expected_body, array $expected_fields): void {
    $object = new RestTraitTestImplementation();
    $object->restSetHeader('content-type', 'application/json');

    $object->restSendRequestWithFormFields('post', 'http://example.com/api', new TableNode($rows));

    parse_str($object->requests[0]['body'], $fields);
    $this->assertSame('POST', $object->requests[0]['method']);
    $this->assertSame('application/x-www-form-urlencoded', $object->requests[0]['headers']['content-type']);
    $this->assertSame($expected_body, $object->requests[0]['body']);
    $this->assertSame($expected_fields, $fields);
  }

  public static function dataProviderSendRequestWithFormFields(): array {
    return [
      'flat' => [[['name', 'Jane'], ['city', '']], 'name=Jane&city=', ['name' => 'Jane', 'city' => '']],
      'nested' => [[['address[zip]', '3000'], ['address[geo][lat]', '-37.8']], 'address%5Bzip%5D=3000&address%5Bgeo%5D%5Blat%5D=-37.8', ['address' => ['zip' => '3000', 'geo' => ['lat' => '-37.8']]]],
      'repeated' => [[['tags[]', 'a'], ['tags[]', 'b']], 'tags%5B%5D=a&tags%5B%5D=b', ['tags' => ['a', 'b']]],
      'special characters' => [[['q', 'a b&c=d+é']], 'q=a+b%26c%3Dd%2B%C3%A9', ['q' => 'a b&c=d+é']],
      'literal at sign' => [[['handle', '@jane']], 'handle=%40jane', ['handle' => '@jane']],
    ];
  }

  public function testSendRequestWithMultipartFields(): void {
    $this->writeFixture('fixtures/docs/report.txt', "line 1\n\x00\xFF");
    $object = new RestTraitTestImplementation();
    $object->setMinkParameters(['files_path' => static::$tmp . '/fixtures']);
    $object->restSetHeader('Content-Type', 'application/json');

    $object->restSendRequestWithMultipartFields('POST', 'http://example.com/api', new TableNode([
      ['title', 'Report'],
      ['author[handle]', '@@jane'],
      ['tags[]', 'a'],
      ['tags[]', 'b'],
      ['file', '@docs/report.txt'],
    ]));

    $content_type = $object->requests[0]['headers']['content-type'];
    $this->assertStringStartsWith('multipart/form-data; boundary=', $content_type);

    $boundary = trim(substr($content_type, strlen('multipart/form-data; boundary=')), '"');
    $parts = array_slice(explode('--' . $boundary, $object->requests[0]['body']), 1, -1);
    $this->assertCount(5, $parts);
    $this->assertMatchesRegularExpression('#name="?title"?\r\n\r\nReport\r\n$#', $parts[0]);
    $this->assertMatchesRegularExpression('#name="author\[handle\]"\r\n\r\n@jane\r\n$#', $parts[1]);
    $this->assertMatchesRegularExpression('#name="tags\[\]"\r\n\r\na\r\n$#', $parts[2]);
    $this->assertMatchesRegularExpression('#name="tags\[\]"\r\n\r\nb\r\n$#', $parts[3]);
    $this->assertStringContainsString('Content-Type: text/plain', $parts[4]);
    $this->assertMatchesRegularExpression('#filename="?report\.txt"?#', $parts[4]);
    $this->assertStringEndsWith("\r\n\r\nline 1\n\x00\xFF\r\n", $parts[4]);
  }

  /**
   * Tests the multipart files that cannot be sent.
   *
   * @param string $value
   *   The value of the field.
   * @param string $expected_message
   *   The exception message.
   */
  #[DataProvider('dataProviderSendRequestWithMultipartFieldsRequiresFile')]
  public function testSendRequestWithMultipartFieldsRequiresFile(string $value, string $expected_message): void {
    $this->writeFixture('outside.txt', 'outside');
    mkdir(static::$tmp . '/fixtures');
    $object = new RestTraitTestImplementation();
    $object->setMinkParameters(['files_path' => static::$tmp . '/fixtures']);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $object->restSendRequestWithMultipartFields('POST', 'http://example.com/api', new TableNode([['file', $value]]));
  }

  public static function dataProviderSendRequestWithMultipartFieldsRequiresFile(): array {
    return [
      'missing' => ['@missing.pdf', 'missing.pdf" does not exist.'],
      'no path' => ['@', 'A fixture file path cannot be empty.'],
      'outside' => ['@../outside.txt', 'The fixture file "../outside.txt" is outside the configured "files_path".'],
    ];
  }

  /**
   * Tests the URL a request with query parameters goes to.
   *
   * @param string $url
   *   The URL of the step.
   * @param string $expected
   *   The query expected on the request.
   */
  #[DataProvider('dataProviderSendRequestWithQueryParameters')]
  public function testSendRequestWithQueryParameters(string $url, string $expected): void {
    $object = new RestTraitTestImplementation();

    $object->restSendRequestWithQueryParameters('GET', $url, new TableNode([['page', '2'], ['filter[type]', 'a b']]));

    parse_str((string) parse_url($object->requests[0]['url'], PHP_URL_QUERY), $query);
    parse_str($expected, $expected_query);
    $this->assertSame($expected_query, $query);
    $this->assertSame('', $object->requests[0]['body']);
  }

  public static function dataProviderSendRequestWithQueryParameters(): array {
    return [
      'no query' => ['http://example.com/api', 'page=2&filter[type]=a+b'],
      'query' => ['http://example.com/api?sort=name', 'sort=name&page=2&filter[type]=a+b'],
    ];
  }

  /**
   * Tests adding query parameters to a URL.
   *
   * @param string $url
   *   The URL.
   * @param array<int, array{string, string}> $parameters
   *   The parameters.
   * @param string $expected
   *   The URL expected.
   */
  #[DataProvider('dataProviderBuildUrl')]
  public function testBuildUrl(string $url, array $parameters, string $expected): void {
    $this->assertSame($expected, (new RestTraitTestImplementation())->restBuildUrl($url, $parameters));
  }

  public static function dataProviderBuildUrl(): array {
    return [
      'no parameters' => ['/api#top', [], '/api#top'],
      'no query' => ['/api', [['page', '2']], '/api?page=2'],
      'query' => ['/api?sort=name', [['page', '2']], '/api?sort=name&page=2'],
      'empty query' => ['/api?', [['page', '2']], '/api?page=2'],
      'trailing ampersand' => ['/api?sort=name&', [['page', '2']], '/api?sort=name&page=2'],
      'fragment' => ['/api?sort=name#top', [['page', '2']], '/api?sort=name&page=2#top'],
      'question mark in the fragment' => ['/api#top?', [['page', '2']], '/api?page=2#top?'],
    ];
  }

  /**
   * Tests the tables that hold no valid fields.
   *
   * @param array<int, list<string>> $rows
   *   The rows of the table.
   * @param string $expected_message
   *   The exception message.
   */
  #[DataProvider('dataProviderParseFieldsThrows')]
  public function testParseFieldsThrows(array $rows, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    (new RestTraitTestImplementation())->restParseFields(new TableNode($rows));
  }

  public static function dataProviderParseFieldsThrows(): array {
    return [
      '1 column' => [[['name']], 'The table must have 2 columns, a name and a value, but it has 1.'],
      '3 columns' => [[['name', 'Jane', 'Doe']], 'The table must have 2 columns, a name and a value, but it has 3.'],
      'empty name' => [[['', 'Jane']], 'The name of the value "Jane" in the table cannot be empty.'],
    ];
  }

  /**
   * Tests the assertions that pass.
   *
   * @param int $code
   *   The status code of the response.
   * @param string $body
   *   The body of the response.
   * @param string $method
   *   The step method.
   * @param array<int, string> $arguments
   *   The arguments of the step.
   */
  #[DataProvider('dataProviderAssertResponse')]
  public function testAssertResponse(int $code, string $body, string $method, array $arguments): void {
    $object = new RestTraitTestImplementation();
    $object->responseCode = $code;
    $object->responseBody = $body;
    $object->restSend('GET', 'http://example.com/api');

    $object->{$method}(...$arguments);

    $this->assertCount(1, $object->requests);
  }

  public static function dataProviderAssertResponse(): array {
    return [
      'success, lowest' => [200, '', 'restAssertResponseStatusCodeInGroup', ['success']],
      'success, highest' => [299, '', 'restAssertResponseStatusCodeInGroup', ['success']],
      'redirection' => [304, '', 'restAssertResponseStatusCodeInGroup', ['redirection']],
      'client error' => [422, '', 'restAssertResponseStatusCodeInGroup', ['client error']],
      'server error' => [503, '', 'restAssertResponseStatusCodeInGroup', ['server error']],
      'exact header' => [200, '', 'restAssertResponseHeaderEquals', ['content-type', 'application/json']],
      'empty body' => [204, '', 'restAssertResponseEmpty', []],
      'whitespace body' => [200, " \n", 'restAssertResponseEmpty', []],
      'time' => [200, '', 'restAssertResponseTimeLessThan', ['30']],
    ];
  }

  /**
   * Tests the assertions that fail.
   *
   * @param int $code
   *   The status code of the response.
   * @param string $body
   *   The body of the response.
   * @param string $method
   *   The step method.
   * @param array<int, string> $arguments
   *   The arguments of the step.
   * @param class-string<\Throwable> $expected_exception
   *   The exception class.
   * @param string $expected_message
   *   The exception message, as a regular expression.
   */
  #[DataProvider('dataProviderAssertResponseThrows')]
  public function testAssertResponseThrows(int $code, string $body, string $method, array $arguments, string $expected_exception, string $expected_message): void {
    $object = new RestTraitTestImplementation();
    $object->responseCode = $code;
    $object->responseBody = $body;
    $object->restSetHeader('Authorization', 'Bearer secret');
    $object->restSend('GET', 'http://example.com/api');

    $this->expectException($expected_exception);
    $this->expectExceptionMessageMatches('/^' . $expected_message . '$/u');

    $object->{$method}(...$arguments);
  }

  public static function dataProviderAssertResponseThrows(): array {
    $status = 'Expected the REST response status code to be 200, but got 422\. ';

    return [
      'status, short body' => [422, '{"error": "bad zip"}', 'restAssertResponseStatusCodeEquals', ['200'], ExpectationException::class, $status . 'The response body is "\{"error": "bad zip"\}"\.'],
      'status, empty body' => [422, '', 'restAssertResponseStatusCodeEquals', ['200'], ExpectationException::class, $status . 'The response body is empty\.'],
      'status, body at the limit' => [422, str_repeat('é', 200), 'restAssertResponseStatusCodeEquals', ['200'], ExpectationException::class, $status . 'The response body is "é{200}"\.'],
      'status, long body' => [422, str_repeat('é', 201), 'restAssertResponseStatusCodeEquals', ['200'], ExpectationException::class, $status . 'The response body starts with "é{200}\.\.\."\.'],
      'status, control characters and invalid UTF-8' => [422, "a\r\n\t\x1B[31mb\xFF", 'restAssertResponseStatusCodeEquals', ['200'], ExpectationException::class, $status . 'The response body is "a \[31mb\?"\.'],
      'group' => [422, 'bad zip', 'restAssertResponseStatusCodeInGroup', ['success'], ExpectationException::class, 'Expected the REST response status code to be in the group "success", but got 422\. The response body is "bad zip"\.'],
      'unknown group' => [200, '', 'restAssertResponseStatusCodeInGroup', ['2xx'], \RuntimeException::class, 'The status code group must be one of "informational", "success", "redirection", "client error", "server error", but "2xx" was given\.'],
      'header in another case' => [200, '', 'restAssertResponseHeaderEquals', ['Content-Type', 'Application\/JSON'], ExpectationException::class, 'The REST response header "Content-Type" is "application\/json", but it should be ".+"\.'],
      'partial header' => [200, '', 'restAssertResponseHeaderEquals', ['Content-Type', 'application'], ExpectationException::class, 'The REST response header "Content-Type" is "application\/json", but it should be "application"\.'],
      'missing header' => [200, '', 'restAssertResponseHeaderEquals', ['X-Missing', ''], ExpectationException::class, 'The REST response does not contain the header "X-Missing"\.'],
      'control character body' => [200, "\x1B", 'restAssertResponseEmpty', [], ExpectationException::class, 'The REST response is not empty, but it should be\. The response body holds only whitespace or control characters\.'],
      'body' => [200, 'ok', 'restAssertResponseEmpty', [], ExpectationException::class, 'The REST response is not empty, but it should be\. The response body is "ok"\.'],
      'time' => [200, '', 'restAssertResponseTimeLessThan', ['0'], ExpectationException::class, 'Expected the REST response to arrive in less than 0 seconds, but it took \d+\.\d{3} seconds\.'],
      'invalid time' => [200, '', 'restAssertResponseTimeLessThan', ['fast'], \RuntimeException::class, 'The response time must be a number, but "fast" was given\.'],
    ];
  }

  /**
   * Tests what a redirected REST request sends to the redirect's target.
   *
   * @param int $code
   *   The status code of the redirect.
   * @param string $location
   *   The redirect's target.
   * @param string $expected_url
   *   The URL expected on the second request.
   * @param string $expected_method
   *   The method expected on the second request.
   * @param string|null $expected_token
   *   The X-Token header expected on it, or NULL for none.
   * @param string $expected_body
   *   The body expected on it.
   */
  #[DataProvider('dataProviderRedirect')]
  public function testRedirect(int $code, string $location, string $expected_url, string $expected_method, ?string $expected_token, string $expected_body): void {
    $object = new RestTraitTestImplementation();
    $object->redirects = [[$code, $location]];
    $object->restSetHeader('X-Token', 't1');
    $object->restSetHeader('Accept', 'application/json');

    $object->restSend('POST', 'https://www.example.com/api', 'secret body');

    $this->assertCount(2, $object->requests);
    $this->assertSame($expected_url, $object->requests[1]['url']);
    $this->assertSame($expected_method, $object->requests[1]['method']);
    $this->assertSame($expected_token, $object->requests[1]['headers']['x-token'] ?? NULL);
    $this->assertSame('application/json', $object->requests[1]['headers']['accept']);
    $this->assertSame($expected_body, $object->requests[1]['body']);
    $this->assertSame(200, $object->restResponseGetStatusCode());
  }

  public static function dataProviderRedirect(): array {
    return [
      'path' => [307, '/v2', 'https://www.example.com/v2', 'POST', 't1', 'secret body'],
      'same host' => [308, 'https://www.example.com/v2', 'https://www.example.com/v2', 'POST', 't1', 'secret body'],
      'host without www' => [307, 'https://example.com/v2', 'https://example.com/v2', 'POST', 't1', 'secret body'],
      'subdomain' => [307, 'https://api.example.com/v2', 'https://api.example.com/v2', 'POST', NULL, ''],
      'another port' => [307, 'https://www.example.com:8443/v2', 'https://www.example.com:8443/v2', 'POST', NULL, ''],
      'default port' => [307, 'https://www.example.com:443/v2', 'https://www.example.com/v2', 'POST', 't1', 'secret body'],
      'same host with GET' => [302, 'https://www.example.com/v2', 'https://www.example.com/v2', 'GET', 't1', ''],
      'another host' => [307, 'https://evil.test/v2', 'https://evil.test/v2', 'POST', NULL, ''],
      'another host with GET' => [303, 'https://evil.test/v2', 'https://evil.test/v2', 'GET', NULL, ''],
      'another host without a scheme' => [307, '//evil.test/v2', 'https://evil.test/v2', 'POST', NULL, ''],
      'host with the site as its suffix' => [307, 'https://evilexample.com/v2', 'https://evilexample.com/v2', 'POST', NULL, ''],
      'site as a subdomain of another host' => [307, 'https://example.com.evil.test/', 'https://example.com.evil.test/', 'POST', NULL, ''],
      'no encryption' => [307, 'http://www.example.com/v2', 'http://www.example.com/v2', 'POST', NULL, ''],
    ];
  }

  #[DataProvider('dataProviderIsSameSiteComparesSchemes')]
  public function testIsSameSiteComparesSchemes(string $current, string $target, bool $expected): void {
    $this->assertSame($expected, (new RestTraitTestImplementation())->callIsSameSite($current, $target));
  }

  public static function dataProviderIsSameSiteComparesSchemes(): \Iterator {
    yield 'uppercase target' => ['https://example.com/', 'HTTPS://example.com/', TRUE];
    yield 'uppercase current URL' => ['HTTPS://example.com/', 'https://example.com/', TRUE];
    yield 'uppercase current URL and no encryption' => ['HTTPS://example.com/', 'http://example.com/', FALSE];
    yield 'encryption added' => ['http://example.com/', 'https://www.example.com/', TRUE];
    yield 'encryption added on another port' => ['http://example.com/', 'https://example.com:8443/', FALSE];
    yield 'encryption added to another port' => ['http://example.com:8080/', 'https://example.com/', FALSE];
    yield 'same port' => ['http://example.com:8080/', 'http://example.com:8080/', TRUE];
    yield 'another port' => ['http://example.com:8080/', 'http://example.com:8081/', FALSE];
    yield 'another scheme' => ['http://example.com/', 'ftp://example.com/', FALSE];
    yield 'no host' => ['/a', '/b', FALSE];
  }

  public function testRedirectToAnotherSiteDropsTheCredentialsOfTheSession(): void {
    if (!(new \ReflectionClass(AbstractBrowser::class))->hasMethod('isCrossOriginRedirect')) {
      $this->markTestSkipped('This BrowserKit version does not track the origin of a redirect.');
    }

    $object = new RestTraitTestImplementation();
    $object->clientOptions = ['auth_basic' => 'bob:pw'];
    $object->redirects = [[307, '/v2'], [307, 'https://evil.test/v3']];

    $object->restSend('POST', 'https://www.example.com/api', 'secret body');

    $basic = 'Basic ' . base64_encode('bob:pw');
    $this->assertSame([$basic, $basic, NULL], array_map(static fn(array $request): ?string => $request['headers']['authorization'] ?? NULL, $object->requests));
  }

  /**
   * Tests that a saved value takes no header to another site.
   *
   * @param string $url
   *   The URL of the step, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string|null $expected_token
   *   The X-Token header expected on the request, or NULL for none.
   */
  #[DataProvider('dataProviderSavedUrl')]
  public function testSavedUrl(string $url, string $value, ?string $expected_token): void {
    $object = new RestTraitTestImplementation(['rest' => ['trusted_hosts' => ['Trusted.test']]]);
    $object->setMinkParameters(['base_url' => 'https://example.com']);
    $object->restSetHeader('X-Token', 't1');
    $object->restSetHeader('Accept', 'application/json');
    $object->restSetHeader('Content-Type', 'text/plain');
    $object->savedValueSet('value', $value);

    $object->restSend('POST', $object->savedValueSubstitute($url));
    $object->restSend('GET', $object->savedValueSubstitute($url));

    $this->assertCount(2, $object->requests);

    foreach ($object->requests as $request) {
      $this->assertSame($expected_token, $request['headers']['x-token'] ?? NULL);
      $this->assertSame('application/json', $request['headers']['accept']);
      $this->assertSame('text/plain', $request['headers']['content-type']);
    }
  }

  public static function dataProviderSavedUrl(): \Iterator {
    yield 'path' => ['{{ value }}', '/api', 't1'];
    yield 'URL of the site' => ['{{ value }}', 'https://example.com/api', 't1'];
    yield 'URL of a subdomain' => ['{{ value }}', 'https://api.example.com/', NULL];
    yield 'URL of another port' => ['{{ value }}', 'https://example.com:8443/', NULL];
    yield 'port of the site' => ['https://example.com:{{ value }}/', '8443', NULL];
    yield 'URL of a trusted host' => ['{{ value }}', 'https://trusted.test:8443/', 't1'];
    yield 'URL of a trusted host without encryption' => ['{{ value }}', 'http://trusted.test/', NULL];
    yield 'URL of a subdomain of a trusted host' => ['{{ value }}', 'https://a.trusted.test/', NULL];
    yield 'URL of another site' => ['{{ value }}', 'https://evil.test/api', NULL];
    yield 'host of another site' => ['https://{{ value }}/api', 'evil.test', NULL];
    yield 'end of a host' => ['https://example.com{{ value }}/api', '.evil.test', NULL];
    yield 'user of a URL' => ['https://example.com{{ value }}', '@evil.test/', NULL];
    yield 'path on a written site' => ['https://api.test/{{ value }}', 'items', 't1'];
  }

  /**
   * Tests which sites a saved value takes a body or query parameters to.
   *
   * @param string $url
   *   The URL of the step, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param bool $is_accepted
   *   Whether the request is sent.
   */
  #[DataProvider('dataProviderSavedUrlTakesData')]
  public function testSavedUrlTakesData(string $url, string $value, bool $is_accepted): void {
    $object = new RestTraitTestImplementation(['rest' => ['trusted_hosts' => ['trusted.test']]]);
    $object->setMinkParameters(['base_url' => 'https://example.com']);
    $object->savedValueSet('value', $value);
    $url = $object->savedValueSubstitute($url);
    $sends = [
      static fn() => $object->restSend('POST', $url, 'body'),
      static fn() => $object->restSendFormFields('POST', $url, [['name', 'body']]),
      static fn() => $object->restSendMultipartFields('POST', $url, [['name', 'body']]),
      static fn() => $object->restSendRequestWithQueryParameters('GET', $url, new TableNode([['name', 'value']])),
    ];

    foreach ($sends as $send) {
      try {
        $send();
        $this->assertTrue($is_accepted);
      }
      catch (\RuntimeException $exception) {
        $this->assertFalse($is_accepted, $exception->getMessage());
        $this->assertMatchesRegularExpression('~^The REST request has (a body|query parameters), but a saved value takes it to another site: "https://~', $exception->getMessage());
      }
    }

    $this->assertCount($is_accepted ? 4 : 0, $object->requests);
  }

  public static function dataProviderSavedUrlTakesData(): \Iterator {
    yield 'path' => ['{{ value }}', '/api', TRUE];
    yield 'URL of the site' => ['{{ value }}', 'https://www.example.com/api', TRUE];
    yield 'path on a written site' => ['https://api.test/{{ value }}', 'items', TRUE];
    yield 'URL of a trusted host' => ['{{ value }}', 'https://trusted.test/', TRUE];
    yield 'URL of a subdomain' => ['{{ value }}', 'https://api.example.com/', FALSE];
    yield 'URL of another port' => ['{{ value }}', 'https://example.com:8443/', FALSE];
    yield 'URL of another site' => ['{{ value }}', 'https://evil.test/', FALSE];
  }

  /**
   * Tests the redirects to a host of the 'trusted_hosts' option.
   *
   * @param string $location
   *   The target of the redirect.
   * @param string|null $expected_token
   *   The X-Token header expected on the second request, or NULL for none.
   * @param string $expected_body
   *   The body expected on it.
   */
  #[DataProvider('dataProviderRedirectToTrustedHost')]
  public function testRedirectToTrustedHost(string $location, ?string $expected_token, string $expected_body): void {
    $object = new RestTraitTestImplementation(['rest' => ['trusted_hosts' => ['api.example.com', '[::1]']]]);
    $object->isSiteBrowser = TRUE;
    $object->redirects = [[307, $location]];
    $object->restSetHeader('X-Token', 't1');
    $object->restSetHeader('Authorization', 'Bearer t2');

    $object->restSend('POST', 'https://www.example.com/api', 'body');

    $this->assertSame($expected_token, $object->requests[1]['headers']['x-token'] ?? NULL);
    $this->assertArrayNotHasKey('authorization', $object->requests[1]['headers']);
    $this->assertSame($expected_body, $object->requests[1]['body']);
  }

  public static function dataProviderRedirectToTrustedHost(): \Iterator {
    yield 'listed host' => ['https://API.example.com/v2', 't1', 'body'];
    yield 'listed address' => ['https://[::1]/v2', 't1', 'body'];
    yield 'listed host without encryption' => ['http://api.example.com/v2', NULL, ''];
    yield 'other host' => ['https://files.example.com/v2', NULL, ''];
  }

  /**
   * Tests that an entry which is no host name is rejected.
   *
   * @param mixed $host
   *   The entry.
   * @param string $name
   *   The entry as the message names it.
   */
  #[DataProvider('dataProviderTrustedHostIsHostName')]
  public function testTrustedHostIsHostName(mixed $host, string $name): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('The "rest.trusted_hosts" option holds "%s", which is not a host name.', $name));

    (new RestTraitTestImplementation(['rest' => ['trusted_hosts' => [$host]]]))->restGetTrustedHosts();
  }

  public static function dataProviderTrustedHostIsHostName(): \Iterator {
    yield 'URL' => ['https://api.example.com', 'https://api.example.com'];
    yield 'port' => ['api.example.com:8080', 'api.example.com:8080'];
    yield 'wildcard' => ['*.example.com', '*.example.com'];
    yield 'empty' => ['', ''];
    yield 'list' => [['api.example.com'], 'array'];
  }

  /**
   * Tests which requests take the headers of the declared session.
   *
   * @param string $value
   *   The saved URL.
   * @param array<int, array{int, string}> $redirects
   *   The redirects of the site.
   * @param array<int, string|null> $expected
   *   The X-Api-Key header expected on each request.
   */
  #[DataProvider('dataProviderSessionHeadersStayOnTheSite')]
  public function testSessionHeadersStayOnTheSite(string $value, array $redirects, array $expected): void {
    $object = new RestTraitTestImplementation();
    $object->clientOptions = ['headers' => ['X-Api-Key' => 'k1']];
    $object->isSiteBrowser = TRUE;
    $object->redirects = $redirects;
    $object->setMinkParameters(['base_url' => 'https://example.com']);
    $object->savedValueSet('value', $value);

    $object->restSend('GET', $object->savedValueSubstitute('{{ value }}'));

    $this->assertSame($expected, array_map(static fn(array $request): ?string => $request['headers']['x-api-key'] ?? NULL, $object->requests));
  }

  public static function dataProviderSessionHeadersStayOnTheSite(): \Iterator {
    yield 'site' => ['https://example.com/api', [], ['k1']];
    yield 'another site' => ['https://api.test/', [], [NULL]];
    yield 'redirect within another site' => ['https://api.test/', [[302, '/v2']], [NULL, NULL]];
    yield 'redirect to another site' => ['https://example.com/api', [[302, 'https://api.test/']], ['k1', NULL]];
  }

  /**
   * Tests the session's headers on a redirect back to a listed host.
   *
   * @param string $value
   *   The saved URL that the request starts from.
   * @param array<int, string> $locations
   *   The redirects.
   * @param array<int, string|null> $expected
   *   The X-Api-Key header expected on each request.
   */
  #[DataProvider('dataProviderSessionHeadersReturnToListedHost')]
  public function testSessionHeadersReturnToListedHost(string $value, array $locations, array $expected): void {
    $object = new RestTraitTestImplementation(['rest' => ['trusted_hosts' => ['example.com']]]);
    $object->clientOptions = ['headers' => ['X-Api-Key' => 'k1']];
    $object->isSiteBrowser = TRUE;
    $object->redirects = array_map(static fn(string $location): array => [302, $location], $locations);
    $object->setMinkParameters(['base_url' => 'https://example.com']);
    $object->savedValueSet('value', $value);

    $object->restSend('GET', $object->savedValueSubstitute('{{ value }}'));

    $this->assertSame($expected, array_map(static fn(array $request): ?string => $request['headers']['x-api-key'] ?? NULL, $object->requests));
  }

  public static function dataProviderSessionHeadersReturnToListedHost(): \Iterator {
    yield 'from the site' => ['https://example.com/start', ['https://outside.test/', 'https://example.com/final'], ['k1', NULL, 'k1']];
    yield 'within another site' => ['https://example.com/start', ['https://outside.test/', 'https://outside.test/2'], ['k1', NULL, NULL]];
    yield 'from a saved site' => ['https://outside.test/', ['https://example.com/final'], [NULL, NULL]];
  }

  public function testMultipartFieldRejectsSavedParentDirectory(): void {
    $object = new RestTraitTestImplementation();
    $object->savedValueSet('name', '../report.txt');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('A saved value in the file path must not hold a URL scheme, an absolute path or a ".." segment');

    $object->restSendMultipartFields('POST', 'http://example.com/upload', [['file', $object->savedValueSubstitute('@{{ name }}')]]);
  }

  public function testRedirectLoopFails(): void {
    $object = new RestTraitTestImplementation();
    $object->redirects = array_fill(0, 30, [302, '/again']);

    try {
      $object->restSend('GET', 'http://example.com/api');
      $this->fail('The request followed an endless redirect.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame('The REST request was redirected more than 20 times.', $exception->getMessage());
    }

    $this->assertCount(21, $object->requests);
    $this->assertTrue($object->restGetBrowser()->isFollowingRedirects());
  }

  public function testRedirectIsNotFollowedWhenTheBrowserDoesNotFollow(): void {
    $object = new RestTraitTestImplementation();
    $object->redirects = [[302, '/v2']];
    $object->restGetBrowser()->followRedirects(FALSE);

    $object->restSend('GET', 'http://example.com/api');

    $this->assertSame(302, $object->restResponseGetStatusCode());
    $this->assertFalse($object->restGetBrowser()->isFollowingRedirects());
  }

  public function testMultipartFieldTakesSavedValueAsText(): void {
    $this->writeFixture('fixtures/report.txt', 'file content');
    $this->writeFixture('fixtures/report.csv', 'file content');
    $object = new RestTraitTestImplementation();
    $object->setMinkParameters(['files_path' => static::$tmp . '/fixtures']);
    $object->savedValueSet('handle', '@report.txt');
    $object->savedValueSet('name', 'report');

    $object->restSendRequestWithMultipartFields('POST', 'http://example.com/api', new TableNode([
      ['handle', $object->savedValueSubstitute('{{ handle }}')],
      ['file', $object->savedValueSubstitute('@{{ name }}.csv')],
    ]));

    $body = $object->requests[0]['body'];
    $this->assertMatchesRegularExpression('#name="?handle"?\r\n\r\n@report\.txt\r\n#', $body);
    $this->assertSame(1, substr_count($body, 'file content'));
  }

  public function testPrintLastResponseEscapesControlCharacters(): void {
    $object = new RestTraitTestImplementation();
    $object->responseBody = "a\x1B[31mb\n::error::c";
    $object->restSend('GET', 'http://example.com/api');

    $this->expectOutputString("a [31mb\n\\::error::c");

    $object->restPrintLastResponse();
  }

  public function testGetBrowserRequiresBrowserKitSession(): void {
    $driver = $this->createMock(DriverInterface::class);
    $object = new RestTraitTestImplementation();
    $object->session = new Session($driver);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('The "rest" Mink session must run the BrowserKit browser driver, but it runs "%s".', $driver::class));

    $object->restGetBrowser();
  }

}

/**
 * Test implementation of RestTrait.
 */
class RestTraitTestImplementation extends WebRawContext {

  use RestTrait;

  /**
   * The session httpRestSession() returns.
   */
  public ?Session $session = NULL;

  /**
   * The body of every response the REST session's browser receives.
   */
  public string $responseBody = '{"status": "ok"}';

  /**
   * The status code of every response the REST session's browser receives.
   */
  public int $responseCode = 200;

  /**
   * The redirects the first responses are, as a status code and a target.
   *
   * @var array<int, array{int, string}>
   */
  public array $redirects = [];

  /**
   * The default options of the REST session's HTTP client.
   *
   * @var array<string, mixed>
   */
  public array $clientOptions = [];

  /**
   * Whether the REST session runs the browser of a declared session.
   */
  public bool $isSiteBrowser = FALSE;

  /**
   * The requests the REST session's browser received.
   *
   * @var array<int, array{method: string, url: string, body: string, headers: array<string, string>}>
   */
  public array $requests = [];

  /**
   * Calls the protected restIsSameSite().
   */
  public function callIsSameSite(string $current, string $target): bool {
    return $this->restIsSameSite($current, $target);
  }

  /**
   * {@inheritdoc}
   */
  public function httpRestSession(): Session {
    $client = (new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
      $headers = [];

      foreach (array_filter($options['normalized_headers']) as $name => $lines) {
        $headers[$name] = substr((string) $lines[0], strlen($name) + 2);
      }

      $this->requests[] = [
        'method' => $method,
        'url' => $url,
        'body' => is_string($options['body'] ?? NULL) ? $options['body'] : '',
        'headers' => $headers,
      ];

      $redirect = array_shift($this->redirects);

      if ($redirect !== NULL) {
        return new MockResponse('', ['http_code' => $redirect[0], 'response_headers' => ['Location: ' . $redirect[1]]]);
      }

      return new MockResponse($this->responseBody, ['http_code' => $this->responseCode, 'response_headers' => ['Content-Type: application/json']]);
    }))->withOptions($this->clientOptions);
    $browser = $this->isSiteBrowser ? new SiteHttpBrowser(new SessionHttpClient($client, $this->clientOptions), NULL, NULL, 'https://example.com') : new HttpBrowser($client);
    $this->session ??= new Session(new BrowserKitDriver($browser));

    return $this->session;
  }

}
