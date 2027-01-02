<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Http\SiteHttpBrowser;
use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;
use DrevOps\BehatSteps\Steps\Helper\Web\FixtureDirectoryTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\JsonPathTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\RestResponseTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;
use JsonSchema\Constraints\Factory;
use JsonSchema\SchemaStorage;
use JsonSchema\Uri\Retrievers\FileGetContents;
use JsonSchema\Uri\UriRetriever;
use JsonSchema\Validator;
use Symfony\Component\BrowserKit\Response;
use Symfony\Component\DomCrawler\UriResolver;

/**
 * Assert JSON responses with path, document and schema checks.
 *
 * - Assert response is valid JSON format.
 * - Assert values at JSONPath expressions.
 * - Assert JSONPath existence, type, and element counts.
 * - Compare the response, or the value at a JSONPath, with a JSON document.
 * - Validate the response against a JSON Schema.
 * - Save the value at a JSONPath expression for later steps.
 *
 * The steps read the response of the last REST request, so send one with
 * `When I send a REST :method request to :url` first.
 *
 * JSONPath expressions use the standard `$.path.to[0].value` syntax.
 *
 * The steps that compare JSON are strict about types, so `"42"` and `42`
 * differ, while `1` and `1.0` are the same number. A `should be` step compares
 * everything: key order doesn't matter, array order does. A `should contain`
 * step ignores the keys that aren't listed, and an array matches when it holds
 * a separate item for each listed one, in any order.
 *
 * A string in the expected JSON that is 1 of these placeholders matches a value
 * that changes between runs:
 * - `"@any@"` matches any value, `null` included.
 * - `"@string@"`, `"@integer@"`, `"@number@"`, `"@boolean@"`, `"@array@"` and
 *   `"@object@"` match any value of that type.
 * - `"@pattern:/^[a-z]+$/@"` matches a string against a regular expression.
 *   JSON needs each backslash doubled, as in `"@pattern:/^\\d+$/@"`.
 *
 * Any other name between the `@` signs fails the step. To expect a text that
 * reads like a placeholder, match it with a pattern: `"@pattern:/^@any@$/@"`.
 *
 * PHP rounds an integer beyond 64 bits, so expecting one fails the step. Match
 * it with `"@integer@"`.
 *
 * The JSON path steps require the optional `softcreatr/jsonpath` package:
 * `composer require --dev softcreatr/jsonpath:^2.0`.
 *
 * The JSON Schema steps require the optional `justinrainbow/json-schema`
 * package: `composer require --dev justinrainbow/json-schema`.
 *
 * A document that a schema refers to with `$ref` can load further documents
 * only from `json-schema.org` and from the sites the schema itself names. A
 * site is a scheme, a host and a port, so `http://example.com` and
 * `https://example.com` are 2 sites. A redirect follows the same rule, except
 * from HTTP to HTTPS on the same host. To allow another site, add a reference
 * to 1 of its documents to the schema, for example under `definitions`. A
 * schema whose own ID is a relative path can also load local files.
 *
 * @title JSON responses
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait JsonTrait {

  use FixtureDirectoryTrait;
  use JsonPathTrait;
  use RestResponseTrait;
  use SavedValueTrait;
  use StringTrait;

  /**
   * Names of the placeholders that match any value or any value of 1 type.
   *
   * @var list<string>
   */
  protected const array JSON_PLACEHOLDER_TYPES = ['any', 'string', 'integer', 'number', 'boolean', 'array', 'object'];

  /**
   * The longest value a comparison failure prints, in characters.
   */
  protected const int JSON_VALUE_WIDTH = 200;

  /**
   * The most redirects that the request for a schema document follows.
   */
  protected const int JSON_MAX_REDIRECTS = 20;

  /**
   * The schema keywords whose members are schemas with a name of their own.
   */
  protected const array JSON_SCHEMA_MAPS = [
    'properties',
    'patternProperties',
    'definitions',
    '$defs',
    'dependencies',
    'dependentSchemas',
  ];

  /**
   * Decoded JSON data from the current response.
   *
   * @var array<int|string, mixed>|null
   */
  protected ?array $jsonData = NULL;

  /**
   * Hash of the currently decoded JSON content.
   */
  protected ?string $jsonContentHash = NULL;

  /**
   * JSON content set directly for testing without an HTTP request.
   */
  protected ?string $jsonTestContent = NULL;

  /**
   * Clear cached JSON state before each scenario.
   */
  #[BeforeScenario]
  public function jsonBeforeScenario(BeforeScenarioScope $scope): void {
    $this->jsonResetState();
  }

  /**
   * Clear cached JSON state after each scenario.
   */
  #[AfterScenario]
  public function jsonAfterScenario(AfterScenarioScope $scope): void {
    $this->jsonResetState();
  }

  /**
   * Set the response JSON content from a fixture file.
   *
   * @code
   * Given the response JSON is loaded from the file "json_valid.json"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the response JSON is loaded from the file :filename')]
  public function jsonSetContentFromFile(string $filename): void {
    $content = $this->fixtureDirectoryReadFile($filename);

    $this->jsonResetState();
    $this->jsonTestContent = $content;
  }

  /**
   * Set the response JSON content directly from a PyString.
   *
   * @code
   * Given the response JSON is the following:
   *   """
   *   {"name": "John Doe", "roles": ["admin", "editor"]}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Given('the response JSON is the following:')]
  public function jsonSetContent(PyStringNode $content): void {
    $this->jsonResetState();
    $this->jsonTestContent = $content->getRaw();
  }

  /**
   * Print the last JSON response.
   *
   * @code
   * When I print the last JSON response
   * @endcode
   *
   * @actor:person
   */
  #[When('I print the last JSON response')]
  public function jsonPrintLastResponse(): void {
    $data = $this->jsonDecodeLoose($this->jsonGetContent());

    print OutputSanitizer::escape((string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  }

  /**
   * Save the value at a JSONPath for later steps to use as a token.
   *
   * A JSON boolean is saved as "true" or "false".
   *
   * @code
   * When I save the value of the JSON path "$.id" as "order_id"
   * And I visit "/orders/{{ order_id }}"
   * @endcode
   *
   * @actor:person
   */
  #[When('I save the value of the JSON path :path as :name')]
  public function jsonSaveValue(string $path, string $name): void {
    $value = $this->jsonGetScalar($path);

    if ($value === NULL) {
      throw new ExpectationException(sprintf('The JSON path "%s" is null, but a value is required.', $path), $this->httpRestSession()->getDriver());
    }

    $this->savedValueSet($name, $this->jsonPathFormatScalar($value));
  }

  /**
   * Assert that a response is valid JSON.
   *
   * @code
   * Then the response should be in JSON format
   *
   * # Content set by a fixture step is validated instead of the page content.
   * Given the response JSON is loaded from the file "json_valid.json"
   * Then the response should be in JSON format
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response should be in JSON format')]
  public function jsonAssertResponseJson(): void {
    $this->jsonDecodeLoose($this->jsonGetContent());
  }

  /**
   * Assert that a response is not valid JSON.
   *
   * @code
   * Then the response should not be in JSON format
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response should not be in JSON format')]
  public function jsonAssertResponseNotJson(): void {
    $content = $this->jsonGetContent();

    json_decode($content);

    if (json_last_error() === JSON_ERROR_NONE) {
      throw new ExpectationException('The response is valid JSON, but it should not be.', $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that a JSONPath expression matches at least 1 value.
   *
   * @code
   * Then the JSON path "$.name" should exist
   * Then the JSON path "$.user.roles[0]" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should exist')]
  public function jsonAssertPathExists(string $path): void {
    $matches = $this->jsonQuery($path);

    if (count($matches) === 0) {
      throw new ExpectationException(sprintf('The JSON path "%s" was not found.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that a JSONPath expression matches no values.
   *
   * @code
   * Then the JSON path "$.nonexistent" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not exist')]
  public function jsonAssertPathNotExists(string $path): void {
    $matches = $this->jsonQuery($path);

    if (count($matches) > 0) {
      throw new ExpectationException(sprintf('The JSON path "%s" was found, but it should not exist.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath equals the expected value.
   *
   * @code
   * Then the JSON path "$.name" should have the value "John Doe"
   * Then the JSON path "$.age" should have the value "42"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should have the value :value')]
  public function jsonAssertPathEquals(string $path, string $value): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    if ($actual !== $value) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s", but expected "%s".', $path, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath does not equal the expected value.
   *
   * @code
   * Then the JSON path "$.name" should not have the value "Jane Doe"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not have the value :value')]
  public function jsonAssertPathNotEquals(string $path, string $value): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    if ($actual === $value) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s", but it should not be.', $path, $actual), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath contains the expected text.
   *
   * @code
   * Then the JSON path "$.name" should contain "John"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should contain :value')]
  public function jsonAssertPathContains(string $path, string $value): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    if (!str_contains((string) $actual, $value)) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s" and does not contain "%s".', $path, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath does not contain the expected text.
   *
   * @code
   * Then the JSON path "$.name" should not contain "Jane"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not contain :value')]
  public function jsonAssertPathNotContains(string $path, string $value): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    if (str_contains((string) $actual, $value)) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s" and contains "%s", but it should not.', $path, $actual, $value), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath matches a regular expression.
   *
   * @code
   * Then the JSON path "$.email" should match "/^[^@]+@example\.com$/"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should match :pattern')]
  public function jsonAssertPathMatches(string $path, string $pattern): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    $result = @preg_match($pattern, (string) $actual);

    if ($result === FALSE) {
      throw new \RuntimeException(sprintf('The regular expression "%s" is invalid.', $pattern));
    }

    if ($result === 0) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s" and does not match the pattern "%s".', $path, $actual, $pattern), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath does not match a regular expression.
   *
   * @code
   * Then the JSON path "$.email" should not match "/^admin@/"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not match :pattern')]
  public function jsonAssertPathNotMatches(string $path, string $pattern): void {
    $actual = $this->jsonPathFormatScalar($this->jsonGetScalar($path));

    $result = @preg_match($pattern, (string) $actual);

    if ($result === FALSE) {
      throw new \RuntimeException(sprintf('The regular expression "%s" is invalid.', $pattern));
    }

    if ($result === 1) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s" and matches the pattern "%s", but it should not.', $path, $actual, $pattern), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath is null.
   *
   * @code
   * Then the JSON path "$.deleted_at" should be null
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should be null')]
  public function jsonAssertPathNull(string $path): void {
    $value = $this->jsonGetValue($path);

    if ($value !== NULL) {
      throw new ExpectationException(sprintf('The JSON path "%s" is "%s", but expected null.', $path, $this->jsonPathFormatScalar($value)), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath is boolean true.
   *
   * @code
   * Then the JSON path "$.active" should be true
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should be true')]
  public function jsonAssertPathTrue(string $path): void {
    $value = $this->jsonGetValue($path);

    if ($value !== TRUE) {
      throw new ExpectationException(sprintf('The JSON path "%s" is not true.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath is boolean false.
   *
   * @code
   * Then the JSON path "$.disabled" should be false
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should be false')]
  public function jsonAssertPathFalse(string $path): void {
    $value = $this->jsonGetValue($path);

    if ($value !== FALSE) {
      throw new ExpectationException(sprintf('The JSON path "%s" is not false.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the array or object at a JSONPath has a number of elements.
   *
   * The path must resolve to a single array or object; its elements are then
   * counted. A container path such as `$.items` is required, not `$.items[*]`.
   *
   * @code
   * Then the JSON path "$.items" should have "3" elements
   * Then the JSON path "$.user" should have "2" elements
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should have :count element(s)')]
  public function jsonAssertPathCount(string $path, string $count): void {
    $count = $this->stringParseInteger($count, 'count', 0);

    $value = $this->jsonGetValue($path);

    if (!is_array($value)) {
      throw new ExpectationException(sprintf('The JSON path "%s" is not an array or object.', $path), $this->httpRestSession()->getDriver());
    }

    $actual = count($value);

    if ($actual !== $count) {
      throw new ExpectationException(sprintf('The JSON path "%s" has %d element(s), but expected %d.', $path, $actual, $count), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the response is the expected JSON.
   *
   * Key order is ignored and array order is not. Placeholders such as `@any@`
   * match values that change between runs.
   *
   * @code
   * Then the response JSON should be:
   *   """
   *   {"id": "@integer@", "name": "Jane", "roles": ["editor"]}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response JSON should be:')]
  public function jsonAssertResponseEquals(PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonDecodeLoose($this->jsonGetContent()));

    if ($differences !== []) {
      throw new ExpectationException(sprintf('The response JSON differs from the expected JSON:%s', $this->jsonFormatDifferences($differences)), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the response is not the given JSON.
   *
   * @code
   * Then the response JSON should not be:
   *   """
   *   {"id": "@integer@", "name": "John", "roles": []}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response JSON should not be:')]
  public function jsonAssertResponseNotEquals(PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonDecodeLoose($this->jsonGetContent()));

    if ($differences === []) {
      throw new ExpectationException('The response JSON equals the given JSON, but it should not.', $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the response contains the expected JSON.
   *
   * Keys that are not listed are ignored, and an array matches when it holds
   * each listed item in any order.
   *
   * @code
   * Then the response JSON should contain:
   *   """
   *   {"name": "Jane", "email": "@pattern:/@example\\.com$/@"}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response JSON should contain:')]
  public function jsonAssertResponseContains(PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonDecodeLoose($this->jsonGetContent()), TRUE);

    if ($differences !== []) {
      throw new ExpectationException(sprintf('The response JSON does not contain the expected JSON:%s', $this->jsonFormatDifferences($differences)), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the response does not contain the given JSON.
   *
   * @code
   * Then the response JSON should not contain:
   *   """
   *   {"roles": ["administrator"]}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response JSON should not contain:')]
  public function jsonAssertResponseNotContains(PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonDecodeLoose($this->jsonGetContent()), TRUE);

    if ($differences === []) {
      throw new ExpectationException('The response JSON contains the given JSON, but it should not.', $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath is the expected JSON.
   *
   * @code
   * Then the JSON path "$.user" should be the following JSON:
   *   """
   *   {"id": "@any@", "roles": ["admin", "editor"]}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should be the following JSON:')]
  public function jsonAssertPathEqualsJson(string $path, PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonGetTypedValue($path), FALSE, $path);

    if ($differences !== []) {
      throw new ExpectationException(sprintf('The JSON path "%s" differs from the expected JSON:%s', $path, $this->jsonFormatDifferences($differences)), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath is not the given JSON.
   *
   * @code
   * Then the JSON path "$.user.roles" should not be the following JSON:
   *   """
   *   []
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not be the following JSON:')]
  public function jsonAssertPathNotEqualsJson(string $path, PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonGetTypedValue($path), FALSE, $path);

    if ($differences === []) {
      throw new ExpectationException(sprintf('The JSON path "%s" equals the given JSON, but it should not.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath contains the expected JSON.
   *
   * @code
   * Then the JSON path "$.items" should contain the following JSON:
   *   """
   *   [{"sku": "A-1"}]
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should contain the following JSON:')]
  public function jsonAssertPathContainsJson(string $path, PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonGetTypedValue($path), TRUE, $path);

    if ($differences !== []) {
      throw new ExpectationException(sprintf('The JSON path "%s" does not contain the expected JSON:%s', $path, $this->jsonFormatDifferences($differences)), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the value at a JSONPath does not contain the given JSON.
   *
   * @code
   * Then the JSON path "$.items" should not contain the following JSON:
   *   """
   *   [{"sku": "B-2"}]
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the JSON path :path should not contain the following JSON:')]
  public function jsonAssertPathNotContainsJson(string $path, PyStringNode $json): void {
    $expected = $this->jsonDecodeExpected($json->getRaw());
    $differences = $this->jsonGetDifferences($expected, $this->jsonGetTypedValue($path), TRUE, $path);

    if ($differences === []) {
      throw new ExpectationException(sprintf('The JSON path "%s" contains the given JSON, but it should not.', $path), $this->httpRestSession()->getDriver());
    }
  }

  /**
   * Assert that the response validates against an inline JSON Schema.
   *
   * @code
   * Then the response should match the following JSON schema:
   *   """
   *   {"type": "object", "required": ["name"], "properties": {"name": {"type": "string"}}}
   *   """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response should match the following JSON schema:')]
  public function jsonAssertMatchesSchema(PyStringNode $schema): void {
    $this->jsonRequireWrittenReferences($schema);

    $this->jsonAssertResponseMatchesSchema($schema->getRaw());
  }

  /**
   * Assert that the response validates against a JSON Schema from a file.
   *
   * @code
   * Then the response should match the JSON schema in the file "json_schema.json"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the response should match the JSON schema in the file :filename')]
  public function jsonAssertMatchesSchemaFromFile(string $filename): void {
    $this->jsonAssertResponseMatchesSchema($this->fixtureDirectoryReadFile($filename));
  }

  /**
   * Reset all cached JSON state.
   */
  protected function jsonResetState(): void {
    $this->jsonData = NULL;
    $this->jsonContentHash = NULL;
    $this->jsonTestContent = NULL;
  }

  /**
   * Get the response content, or the content a fixture step set in its place.
   *
   * @return string
   *   The content set by a fixture step, or the last REST response.
   */
  public function jsonGetContent(): string {
    return $this->jsonTestContent ?? $this->restResponseGetContent();
  }

  /**
   * Ensure the JSON response is decoded and cached.
   *
   * Re-decodes the document if the REST response has changed since last decode.
   *
   * @return array<int|string, mixed>
   *   The decoded data.
   */
  protected function jsonEnsureData(): array {
    if ($this->jsonTestContent !== NULL) {
      return $this->jsonData ??= $this->jsonDecode($this->jsonTestContent);
    }

    $content = $this->restResponseGetContent();
    $content_hash = md5($content);

    if ($this->jsonData === NULL || $this->jsonContentHash !== $content_hash) {
      $this->jsonData = $this->jsonDecode($content);
      $this->jsonContentHash = $content_hash;
    }

    return $this->jsonData;
  }

  /**
   * Decode a JSON string into an array.
   *
   * @param string $content
   *   The JSON content to decode.
   *
   * @return array<int|string, mixed>
   *   The decoded data.
   *
   * @throws \RuntimeException
   *   When the content is not valid JSON or decodes to a scalar.
   */
  public function jsonDecode(string $content): array {
    return $this->jsonPathDecode($content);
  }

  /**
   * Decode JSON content as loosely-typed data.
   *
   * Preserves the decoded value's native type (object, array, or scalar) and
   * reports a parse failure as an assertion error.
   *
   * @param string $content
   *   The JSON content to decode.
   *
   * @return mixed
   *   The decoded value.
   */
  public function jsonDecodeLoose(string $content): mixed {
    $data = json_decode($content);

    if (json_last_error() !== JSON_ERROR_NONE) {
      throw new ExpectationException(sprintf('The response is not valid JSON: %s.', json_last_error_msg()), $this->httpRestSession()->getDriver());
    }

    return $data;
  }

  /**
   * Run a JSONPath expression against the decoded response.
   *
   * @param string $path
   *   The JSONPath expression.
   *
   * @return array<int, mixed>
   *   The list of matched values.
   */
  public function jsonQuery(string $path): array {
    return $this->jsonPathQuery($this->jsonEnsureData(), $path);
  }

  /**
   * Get the value a JSONPath expression matches.
   *
   * The expression must match exactly 1 value. A JSON `null` is a match and
   * is returned as NULL.
   *
   * @param string $path
   *   The JSONPath expression.
   *
   * @return mixed
   *   The matched value.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   If the expression matches no value or more than 1.
   */
  public function jsonGetValue(string $path): mixed {
    return $this->jsonPathGetValue($this->jsonEnsureData(), $path);
  }

  /**
   * Get the scalar value a JSONPath expression matches.
   *
   * An integer outside PHP's integer range is returned as a string, so it keeps
   * every digit. When the expression has a filter and a different number in the
   * response rounds to the same float, that float is returned.
   *
   * @param string $path
   *   The JSONPath expression.
   *
   * @return mixed
   *   The matched scalar, or NULL for a JSON `null`.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   If the expression matches no value, more than 1, or an array or object.
   */
  public function jsonGetScalar(string $path): mixed {
    $value = $this->jsonPathGetScalar($this->jsonEnsureData(), $path);

    if (!is_float($value) || abs($value) < PHP_INT_MAX) {
      return $value;
    }

    $content = $this->jsonGetContent();
    $exact = (array) json_decode($content, TRUE, flags: JSON_BIGINT_AS_STRING);

    // A '?' inside a quoted member name does not start a filter.
    if (!str_contains((string) preg_replace('/\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"/', '', $path), '?')) {
      $digits = $this->jsonPathQuery($exact, $path)[0] ?? NULL;

      return is_string($digits) ? $digits : $value;
    }

    // A filter compares the digits as text, so it can match another item. Take
    // the digits only when every number equal to the value has the same ones.
    $rounded_leaves = new \RecursiveIteratorIterator(new \RecursiveArrayIterator((array) json_decode($content, TRUE)));
    $exact_leaves = iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveArrayIterator($exact)), FALSE);
    $digits = NULL;

    foreach (iterator_to_array($rounded_leaves, FALSE) as $index => $leaf) {
      if ($leaf !== $value) {
        continue;
      }

      $digits ??= $exact_leaves[$index];

      if ($exact_leaves[$index] !== $digits) {
        return $value;
      }
    }

    return is_string($digits) ? $digits : $value;
  }

  /**
   * Get the value a JSONPath expression matches, with JSON objects as objects.
   *
   * Unlike jsonGetValue(), an empty JSON object and an empty JSON array come
   * back as different values.
   *
   * @param string $path
   *   The JSONPath expression.
   *
   * @return mixed
   *   The matched value.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   If the expression matches no value or more than 1.
   */
  public function jsonGetTypedValue(string $path): mixed {
    // Fail on an unusable response the same way as the other path lookups.
    $this->jsonEnsureData();

    $document = $this->jsonDecodeLoose($this->jsonGetContent());

    // The array cast below would hide whether the root is an object.
    if ($path === '$') {
      return $document;
    }

    return $this->jsonPathGetValue((array) $document, $path);
  }

  /**
   * Decode the JSON a response is compared with.
   *
   * @param string $content
   *   The JSON, with or without placeholders.
   *
   * @return mixed
   *   The decoded value, with JSON objects as objects.
   *
   * @throws \RuntimeException
   *   When the content is not valid JSON, or holds an invalid placeholder or
   *   an integer beyond the range PHP represents exactly.
   */
  public function jsonDecodeExpected(string $content): mixed {
    $expected = json_decode($content);

    if (json_last_error() !== JSON_ERROR_NONE) {
      throw new \RuntimeException(sprintf('The expected JSON is not valid JSON: %s.', json_last_error_msg()));
    }

    // The flag keeps an integer that PHP would round to a float as a string,
    // so the 2 results differ only when the content holds one.
    if (json_encode($expected) !== json_encode(json_decode($content, flags: JSON_BIGINT_AS_STRING))) {
      throw new \RuntimeException('The expected JSON holds an integer that is too large to compare exactly. Match it with "@integer@".');
    }

    $this->jsonCheckPlaceholders($expected);

    return $expected;
  }

  /**
   * Get the differences between an expected and an actual JSON value.
   *
   * Both values hold JSON objects as objects, as jsonDecodeExpected() and
   * jsonDecodeLoose() return them.
   *
   * @param mixed $expected
   *   The expected value. A string may be a placeholder.
   * @param mixed $actual
   *   The actual value.
   * @param bool $is_subset
   *   TRUE to ignore keys and array items that are not expected.
   * @param string $path
   *   The JSONPath of the values, which each difference starts with.
   *
   * @return list<string>
   *   A sentence per path that differs, or an empty array when the values
   *   match.
   *
   * @throws \RuntimeException
   *   When the expected value holds an invalid placeholder.
   */
  public function jsonGetDifferences(mixed $expected, mixed $actual, bool $is_subset = FALSE, string $path = '$'): array {
    if (is_array($expected) && is_array($actual)) {
      return $is_subset ? $this->jsonGetItemDifferences($expected, $actual, $path) : $this->jsonGetMemberDifferences($expected, $actual, FALSE, $path);
    }

    if (is_object($expected) && is_object($actual)) {
      return $this->jsonGetMemberDifferences($expected, $actual, $is_subset, $path);
    }

    if ($this->jsonIsMatch($expected, $actual)) {
      return [];
    }

    return [sprintf('"%s": expected %s, but got %s.', $path, $this->jsonFormatValue($expected), $this->jsonFormatValue($actual))];
  }

  /**
   * Get the differences between 2 objects, or 2 arrays compared by position.
   *
   * @param array<int, mixed>|object $expected
   *   The expected object or array.
   * @param array<int, mixed>|object $actual
   *   The actual value, of the same type.
   * @param bool $is_subset
   *   TRUE to ignore members that are not expected.
   * @param string $path
   *   The JSONPath of the values.
   *
   * @return list<string>
   *   A sentence per path that differs.
   */
  protected function jsonGetMemberDifferences(array|object $expected, array|object $actual, bool $is_subset, string $path): array {
    $is_list = is_array($expected);
    $expected_members = (array) $expected;
    $actual_members = (array) $actual;
    $differences = [];

    foreach ($expected_members as $key => $value) {
      $member_path = $this->jsonBuildMemberPath($path, $key, $is_list);

      if (!array_key_exists($key, $actual_members)) {
        $differences[] = sprintf('"%s": expected %s, but it is missing.', $member_path, $this->jsonFormatValue($value));

        continue;
      }

      array_push($differences, ...$this->jsonGetDifferences($value, $actual_members[$key], $is_subset, $member_path));
    }

    if ($is_subset) {
      return $differences;
    }

    foreach (array_diff_key($actual_members, $expected_members) as $key => $value) {
      $differences[] = sprintf('"%s": expected no value, but got %s.', $this->jsonBuildMemberPath($path, $key, $is_list), $this->jsonFormatValue($value));
    }

    return $differences;
  }

  /**
   * Get the expected items an array does not hold, in any order.
   *
   * Each expected item takes an actual item of its own. An item already taken
   * is reassigned when its holder matches another one, so the result does not
   * depend on the order of the expected items.
   *
   * @param array<int, mixed> $expected
   *   The expected items.
   * @param array<int, mixed> $actual
   *   The actual items.
   * @param string $path
   *   The JSONPath of the array.
   *
   * @return list<string>
   *   A sentence per expected item without an actual one.
   */
  protected function jsonGetItemDifferences(array $expected, array $actual, string $path): array {
    $candidates = [];

    foreach ($expected as $index => $item) {
      $candidates[$index] = array_keys(array_filter($actual, fn(mixed $value): bool => $this->jsonGetDifferences($item, $value, TRUE) === []));
    }

    $holders = [];
    $differences = [];

    foreach ($expected as $index => $item) {
      $visited = [];

      if ($this->jsonAssignItem($index, $candidates, $holders, $visited)) {
        continue;
      }

      $noun = $candidates[$index] === [] ? 'an item' : 'another item';
      $differences[] = sprintf('"%s": expected %s matching %s, but got %s.', $path, $noun, $this->jsonFormatValue($item), $this->jsonFormatValue($actual));
    }

    return $differences;
  }

  /**
   * Assign an actual item to an expected one, reassigning others if needed.
   *
   * @param int $index
   *   The index of the expected item.
   * @param array<int, list<int>> $candidates
   *   The indexes of the matching actual items, keyed by expected index.
   * @param array<int, int> $holders
   *   The expected index each assigned actual item belongs to.
   * @param array<int, bool> $visited
   *   The actual items this search has already tried.
   *
   * @return bool
   *   TRUE when the expected item has an actual item.
   */
  protected function jsonAssignItem(int $index, array $candidates, array &$holders, array &$visited): bool {
    foreach ($candidates[$index] as $candidate) {
      if (isset($visited[$candidate])) {
        continue;
      }

      $visited[$candidate] = TRUE;

      if (!isset($holders[$candidate]) || $this->jsonAssignItem($holders[$candidate], $candidates, $holders, $visited)) {
        $holders[$candidate] = $index;

        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Check whether a value matches an expected scalar or placeholder.
   *
   * @param mixed $expected
   *   The expected value.
   * @param mixed $actual
   *   The actual value.
   *
   * @return bool
   *   TRUE when the actual value matches.
   */
  protected function jsonIsMatch(mixed $expected, mixed $actual): bool {
    $placeholder = is_string($expected) ? $this->jsonParsePlaceholder($expected) : NULL;

    if ($placeholder !== NULL) {
      return $placeholder['type'] === 'pattern' ? is_string($actual) && $this->jsonIsPatternMatch($placeholder['pattern'], $actual) : $this->jsonIsOfType($actual, $placeholder['type']);
    }

    if (is_int($expected) && is_float($actual)) {
      return $this->jsonIsSameNumber($expected, $actual);
    }

    if (is_float($expected) && is_int($actual)) {
      return $this->jsonIsSameNumber($actual, $expected);
    }

    return $expected === $actual;
  }

  /**
   * Check whether an integer and a float are the same number.
   *
   * JSON has 1 number type, so 1 and 1.0 are the same value.
   *
   * @param int $integer
   *   The integer.
   * @param float $float
   *   The float.
   *
   * @return bool
   *   TRUE when both are the same number.
   */
  protected function jsonIsSameNumber(int $integer, float $float): bool {
    // The loose comparison rounds an integer above 2^53 to the nearest float,
    // so the digits are compared too.
    return $integer == $float && number_format($float, 0, '', '') === (string) $integer;
  }

  /**
   * Check whether a value has the type a placeholder names.
   *
   * @param mixed $value
   *   The value to check.
   * @param string $type
   *   A name from JSON_PLACEHOLDER_TYPES.
   *
   * @return bool
   *   TRUE when the value has the type.
   */
  protected function jsonIsOfType(mixed $value, string $type): bool {
    return match ($type) {
      'string' => is_string($value),
      'integer' => is_int($value) || (is_float($value) && fmod($value, 1.0) === 0.0),
      'number' => is_int($value) || is_float($value),
      'boolean' => is_bool($value),
      'array' => is_array($value),
      'object' => is_object($value),
      default => TRUE,
    };
  }

  /**
   * Check whether a text matches a regular expression.
   *
   * @param string $pattern
   *   The regular expression, with its delimiters.
   * @param string $text
   *   The text to match.
   *
   * @return bool
   *   TRUE when the text matches.
   *
   * @throws \RuntimeException
   *   When the regular expression is invalid.
   */
  protected function jsonIsPatternMatch(string $pattern, string $text): bool {
    $result = @preg_match($pattern, $text);

    if ($result === FALSE) {
      throw new \RuntimeException(sprintf('The regular expression "%s" is invalid.', $pattern));
    }

    return $result === 1;
  }

  /**
   * Check every placeholder in an expected value.
   *
   * A comparison can stop short of a placeholder, and a `should not` step
   * would then pass on a misspelled one.
   *
   * @param mixed $expected
   *   The expected value.
   *
   * @throws \RuntimeException
   *   When a placeholder is unknown or its regular expression is invalid.
   */
  protected function jsonCheckPlaceholders(mixed $expected): void {
    if (is_array($expected) || is_object($expected)) {
      foreach ((array) $expected as $value) {
        $this->jsonCheckPlaceholders($value);
      }

      return;
    }

    $placeholder = is_string($expected) ? $this->jsonParsePlaceholder($expected) : NULL;

    if ($placeholder !== NULL && $placeholder['type'] === 'pattern') {
      $this->jsonIsPatternMatch($placeholder['pattern'], '');
    }
  }

  /**
   * Parse an expected string as a placeholder.
   *
   * @param string $value
   *   The expected string.
   *
   * @return array{type: string, pattern: string}|null
   *   The placeholder name and its regular expression, which is empty for
   *   every name but "pattern", or NULL when the string is not a placeholder.
   *
   * @throws \RuntimeException
   *   When the string has the shape of a placeholder and an unknown name.
   */
  protected function jsonParsePlaceholder(string $value): ?array {
    if (preg_match('/\A@([a-z]+)(?::(.*))?@\z/is', $value, $matches) !== 1) {
      return NULL;
    }

    $type = $matches[1];
    $pattern = $matches[2] ?? '';
    $is_known = isset($matches[2]) ? $type === 'pattern' && $pattern !== '' : in_array($type, static::JSON_PLACEHOLDER_TYPES, TRUE);

    if (!$is_known) {
      throw new \RuntimeException(sprintf('The JSON placeholder "%s" is unknown. Use "@%s@" or "@pattern:/regex/@".', $value, implode('@", "@', static::JSON_PLACEHOLDER_TYPES)));
    }

    return ['type' => $type, 'pattern' => $pattern];
  }

  /**
   * Build the JSONPath of an object member or an array item.
   *
   * @param string $path
   *   The JSONPath of the object or array.
   * @param int|string $key
   *   The key of the member or the index of the item.
   * @param bool $is_list
   *   TRUE for an array item.
   *
   * @return string
   *   The JSONPath.
   */
  protected function jsonBuildMemberPath(string $path, int|string $key, bool $is_list): string {
    if ($is_list) {
      return sprintf('%s[%d]', $path, $key);
    }

    if (preg_match('/\A[a-z_]\w*\z/i', (string) $key) === 1) {
      return sprintf('%s.%s', $path, $key);
    }

    return sprintf("%s['%s']", $path, $this->jsonEscapeControlCharacters(addcslashes((string) $key, "\0..\37'\\")));
  }

  /**
   * Format a JSON value for a failure message, cut to a readable length.
   *
   * @param mixed $value
   *   The value.
   *
   * @return string
   *   The value as JSON.
   */
  protected function jsonFormatValue(mixed $value): string {
    $json = (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

    return mb_strimwidth($this->jsonEscapeControlCharacters($json), 0, static::JSON_VALUE_WIDTH, '...');
  }

  /**
   * Escape the control characters that JSON encoding leaves as they are.
   *
   * @param string $text
   *   The text, with the characters below U+0020 already escaped.
   *
   * @return string
   *   The text with U+007F to U+009F as JSON escape sequences.
   */
  protected function jsonEscapeControlCharacters(string $text): string {
    return (string) preg_replace_callback('/[\x{7F}-\x{9F}]/u', static fn(array $matches): string => sprintf('\u%04x', mb_ord($matches[0], 'UTF-8')), $text);
  }

  /**
   * Format differences as a list, 1 per line.
   *
   * @param list<string> $differences
   *   The differences, as jsonGetDifferences() returns them.
   *
   * @return string
   *   The list, starting with a line break.
   */
  protected function jsonFormatDifferences(array $differences): string {
    return PHP_EOL . '- ' . implode(PHP_EOL . '- ', $differences);
  }

  /**
   * Require every document a schema refers to to be named in the step.
   *
   * The validator loads the document a '$ref' names from any URL or path.
   *
   * @throws \RuntimeException
   *   When a saved value is part of a reference to another document.
   */
  protected function jsonRequireWrittenReferences(PyStringNode $schema): void {
    // Digits keep the schema valid both inside a string and as a number.
    $written = array_map(fn(string $line): string => $this->savedValueReplace($line, static fn(): string => '7305918246') ?? $line, $schema->getStrings());

    if ($written === $schema->getStrings()) {
      return;
    }

    $written_references = $this->jsonCollectReferences(json_decode(implode("\n", $written), TRUE));

    foreach ($this->jsonCollectReferences(json_decode($schema->getRaw(), TRUE)) as $reference) {
      if (!str_starts_with($reference, '#') && !in_array($reference, $written_references, TRUE)) {
        throw new \RuntimeException(sprintf('The JSON schema refers to "%s" through a saved value. Write a reference to another document in the step.', $reference));
      }
    }
  }

  /**
   * Collect the references of a schema and the IDs that can be a base.
   *
   * A local reference can name any part of the schema, so the references in the
   * values of 'enum', 'const' and 'default' count too.
   *
   * @param mixed $schema
   *   The decoded schema, or a part of it.
   * @param string|null $keyword
   *   The key that holds the part, or NULL for the whole schema.
   * @param bool $is_value
   *   Whether the part belongs to a value of 'enum' or 'const'.
   *
   * @return array<int, string>
   *   The references and the IDs.
   */
  protected function jsonCollectReferences(mixed $schema, ?string $keyword = NULL, bool $is_value = FALSE): array {
    $schema = is_array($schema) ? $schema : [];
    $references = [];

    foreach ($schema as $key => $value) {
      if (is_array($value)) {
        $is_nested_value = $is_value || (in_array($key, ['enum', 'const'], TRUE) && !in_array($keyword, static::JSON_SCHEMA_MAPS, TRUE));
        array_push($references, ...$this->jsonCollectReferences($value, is_int($key) ? $keyword : $key, $is_nested_value));
      }
      elseif (is_string($value) && $this->jsonIsReference($key, $value, $schema, $is_value)) {
        $references[] = $value;
      }
    }

    return $references;
  }

  /**
   * Whether a member of a schema is a reference or an ID that can be a base.
   *
   * The validator resolves a relative ID to a local file, and then the
   * references below the ID, so such an ID counts only with a reference below
   * it. A relative ID in the values of 'enum' and 'const' is no base.
   *
   * @param int|string $key
   *   The key of the member.
   * @param string $value
   *   The value of the member.
   * @param array<array-key, mixed> $schema
   *   The part of the decoded schema that holds the member.
   * @param bool $is_value
   *   Whether the part belongs to a value of 'enum' or 'const'.
   */
  protected function jsonIsReference(int|string $key, string $value, array $schema, bool $is_value): bool {
    if ($key === '$ref') {
      return TRUE;
    }

    if (!in_array($key, ['$id', 'id'], TRUE)) {
      return FALSE;
    }

    $is_absolute = preg_match('~^\s*(?:[a-z][a-z0-9+.-]*:|[/\\\\])~i', $value) === 1;

    if ($is_absolute) {
      return TRUE;
    }

    // The search walks the whole part, so it runs only after the other checks.
    return !$is_value && $this->jsonHasReference($schema);
  }

  /**
   * Whether a schema holds a reference at any depth.
   *
   * @param array<array-key, mixed> $schema
   *   The decoded schema.
   */
  protected function jsonHasReference(array $schema): bool {
    $has_reference = FALSE;

    array_walk_recursive($schema, static function (mixed $value, int|string $key) use (&$has_reference): void {
      $has_reference = $has_reference || ($key === '$ref' && is_string($value));
    });

    return $has_reference;
  }

  /**
   * Create the retriever of the documents a schema refers to.
   *
   * A document can refer to further ones. The retriever loads them only from
   * the sites the schema itself names.
   *
   * @param mixed $schema
   *   The decoded schema.
   */
  protected function jsonCreateSchemaRetriever(mixed $schema): UriRetriever {
    // The validator gives a schema without an ID the 'internal' base.
    $origins = ['http://json-schema.org', 'https://json-schema.org', 'internal://provided-schema'];

    foreach ($this->jsonCollectReferences($schema) as $reference) {
      $origins[] = $this->jsonGetSchemaOrigin($reference);
    }

    // The validator resolves a relative ID of the schema to a local file.
    $id = is_array($schema) ? $schema['$id'] ?? $schema['id'] ?? '' : '';

    if (is_string($id) && $id !== '' && !str_starts_with($id, '#') && $this->jsonGetSchemaOrigin($id) === '') {
      $origins[] = 'file://';
    }

    $is_allowed = fn(string $uri): bool => in_array($this->jsonGetSchemaOrigin($uri), array_filter($origins), TRUE);

    $retriever = new class($is_allowed) extends UriRetriever {

      /**
       * Constructs the retriever.
       *
       * @param \Closure $isAllowed
       *   Whether the document at a URI can be loaded.
       */
      public function __construct(protected \Closure $isAllowed) {}

      /**
       * {@inheritdoc}
       */
      public function retrieve($uri, $baseUri = NULL, mixed $translate = TRUE) {
        if (!($this->isAllowed)((string) $uri)) {
          throw new \RuntimeException(sprintf('The JSON schema loads "%s" through another document, but names no document of that site itself. Add a reference to one to the schema, for example under "definitions".', $uri));
        }

        return parent::retrieve($uri, $baseUri, $translate);
      }

    };

    return $retriever->setUriRetriever(new class(fn(string $uri): Response => $this->jsonFetchSchemaDocument($uri, $is_allowed)) extends FileGetContents {

      /**
       * Constructs the retriever.
       *
       * @param \Closure $fetch
       *   Fetches the document at an HTTP URL.
       */
      public function __construct(protected \Closure $fetch) {}

      /**
       * {@inheritdoc}
       */
      public function retrieve($uri) {
        if (preg_match('~^https?://~i', (string) $uri) !== 1) {
          return parent::retrieve($uri);
        }

        $response = ($this->fetch)((string) $uri);
        $type = trim(explode(';', (string) $response->getHeader('Content-Type'))[0]);
        // @phpstan-ignore assign.propertyType
        $this->contentType = $type === '' ? NULL : $type;

        return $response->getContent();
      }

    });
  }

  /**
   * Fetch a schema document, following only the redirects the schema allows.
   *
   * @param string $uri
   *   The HTTP URL of the document.
   * @param \Closure $is_allowed
   *   Whether the document at a URI can be loaded.
   *
   * @return \Symfony\Component\BrowserKit\Response
   *   The response with the document.
   *
   * @throws \RuntimeException
   *   When a redirect leads to a site the schema does not name, there are too
   *   many redirects, or the server returns no document.
   */
  protected function jsonFetchSchemaDocument(string $uri, \Closure $is_allowed): Response {
    $browser = $this->httpBareClient();
    $browser->followRedirects(FALSE);
    $browser->request('GET', $uri);
    $current = $uri;

    for ($count = 0; TRUE; $count++) {
      $response = $browser->getInternalResponse();
      $status = $response->getStatusCode();
      $location = $response->getHeader('Location');

      if ($status >= 200 && $status < 300) {
        return $response;
      }

      if ($status < 300 || $status >= 400 || !is_string($location) || $location === '') {
        throw new \RuntimeException(sprintf('The JSON schema document "%s" cannot be loaded: the server returned the status code %d.', $uri, $status));
      }

      if ($count === static::JSON_MAX_REDIRECTS) {
        throw new \RuntimeException(sprintf('The JSON schema document "%s" was redirected more than %d times.', $uri, static::JSON_MAX_REDIRECTS));
      }

      $target = UriResolver::resolve($location, $current);
      $is_upgrade = $this->jsonGetSchemaOrigin($target) === preg_replace('~^http:~', 'https:', $this->jsonGetSchemaOrigin($current));

      if (!$is_upgrade && !$is_allowed($target)) {
        throw new \RuntimeException(sprintf('The JSON schema document "%s" redirects to "%s", but the schema names no document of that site itself. Add a reference to one to the schema, for example under "definitions".', $uri, $target));
      }

      // Another browser starts a new time limit for each request.
      $browser instanceof SiteHttpBrowser ? $browser->followRedirectTo($target) : $browser->request('GET', $target);
      $current = $target;
    }
  }

  /**
   * Get the scheme and the host of a schema URI.
   *
   * @param string $uri
   *   The URI.
   *
   * @return string
   *   The scheme and the host in lowercase, such as 'https://example.com',
   *   with a port other than the default one, or an empty string for a URI
   *   without a scheme.
   */
  protected function jsonGetSchemaOrigin(string $uri): string {
    $origin = preg_match('~^\s*([a-z][a-z0-9+.-]*):(?://([^/?#]*))?~i', $uri, $matches) === 1 ? strtolower($matches[1] . '://' . ($matches[2] ?? '')) : '';

    return (string) preg_replace('~^(?:(http://.*):80|(https://.*):443)\z~s', '$1$2', $origin);
  }

  /**
   * Assert that the response validates against a JSON schema.
   *
   * @param string $schema_json
   *   The JSON schema as a string.
   */
  public function jsonAssertResponseMatchesSchema(string $schema_json): void {
    if (!class_exists(Validator::class)) {
      // @codeCoverageIgnoreStart
      throw new \RuntimeException('JSON Schema validation requires the "justinrainbow/json-schema" package. Install it with "composer require --dev justinrainbow/json-schema".');
      // @codeCoverageIgnoreEnd
    }

    $data = $this->jsonDecodeLoose($this->jsonGetContent());

    $schema = json_decode($schema_json);

    if (json_last_error() !== JSON_ERROR_NONE) {
      throw new \RuntimeException(sprintf('The provided JSON schema is not valid JSON: %s.', json_last_error_msg()));
    }

    $retriever = $this->jsonCreateSchemaRetriever(json_decode($schema_json, TRUE));
    $validator = new Validator(new Factory(new SchemaStorage($retriever), $retriever));
    $validator->validate($data, $schema);

    if (!$validator->isValid()) {
      $messages = [];

      foreach ($validator->getErrors() as $error) {
        $messages[] = sprintf('[%s] %s', $error['property'], $error['message']);
      }

      throw new ExpectationException(sprintf('The response does not match the JSON schema: %s.', implode('; ', $messages)), $this->httpRestSession()->getDriver());
    }
  }

}
