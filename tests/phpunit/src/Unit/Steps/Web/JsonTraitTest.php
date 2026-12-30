<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Gherkin\Node\PyStringNode;
use Behat\Mink\Driver\BrowserKitDriver;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactory;
use DrevOps\BehatSteps\Steps\Web\JsonTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests for JsonTrait.
 */
#[CoversTrait(JsonTrait::class)]
class JsonTraitTest extends UnitTestCase {

  /**
   * The JSON the save tests read.
   */
  protected const string SAVED_JSON = '{"id": 42, "big_id": 9223372036854775809, "paid": true, "note": null, "items": [1, 2], "orders": [{"id": 9223372036854775809, "ref": "big"}, {"id": 5, "ref": "small"}], "large": 1e30}';

  /**
   * A test implementation of JsonTrait.
   */
  protected JsonTraitTestImplementation $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new JsonTraitTestImplementation();
  }

  /**
   * Tests comparing whole values.
   *
   * @param string $expected
   *   The expected JSON.
   * @param string $actual
   *   The actual JSON.
   * @param list<string> $expected_differences
   *   The differences.
   */
  #[DataProvider('dataProviderGetDifferences')]
  public function testGetDifferences(string $expected, string $actual, array $expected_differences): void {
    $this->assertSame($expected_differences, $this->testObject->jsonGetDifferences($this->testObject->jsonDecodeExpected($expected), $this->testObject->jsonDecodeLoose($actual)));
  }

  public static function dataProviderGetDifferences(): array {
    return [
      'equal' => ['{"a": 1, "b": [true, null]}', '{"a": 1, "b": [true, null]}', []],
      'key order ignored' => ['{"a": 1, "b": 2}', '{"b": 2, "a": 1}', []],
      'array order kept' => ['[1, 2]', '[2, 1]', ['"$[0]": expected 1, but got 2.', '"$[1]": expected 2, but got 1.']],
      'scalar root' => ['42', '42', []],
      'string and number' => ['{"a": "42"}', '{"a": 42}', ['"$.a": expected "42", but got 42.']],
      'number and boolean' => ['{"a": 1}', '{"a": true}', ['"$.a": expected 1, but got true.']],
      'null and false' => ['{"a": null}', '{"a": false}', ['"$.a": expected null, but got false.']],
      'integer and float of the same value' => ['{"a": 1}', '{"a": 1.0}', []],
      'float and integer of the same value' => ['{"a": -7.0}', '{"a": -7}', []],
      'zero and negative zero' => ['0', '-0.0', []],
      'same large integer and float' => ['9007199254740992', '9007199254740992.0', []],
      'large integer and a neighboring float' => ['9007199254740993', '9007199254740992.0', ['"$": expected 9007199254740993, but got 9007199254740992.']],
      'large float and a neighboring integer' => ['9007199254740992.0', '9007199254740993', ['"$": expected 9007199254740992, but got 9007199254740993.']],
      'different numbers' => ['{"a": 1}', '{"a": 1.5}', ['"$.a": expected 1, but got 1.5.']],
      'empty object and empty array' => ['{"a": {}}', '{"a": []}', ['"$.a": expected {}, but got [].']],
      'null and missing' => ['{"a": null}', '{}', ['"$.a": expected null, but it is missing.']],
      'extra key' => ['{}', '{"a": "x/é"}', ['"$.a": expected no value, but got "x/é".']],
      'short array' => ['[1, 2]', '[1]', ['"$[1]": expected 2, but it is missing.']],
      'long array' => ['[1]', '[1, 2]', ['"$[1]": expected no value, but got 2.']],
      'several nested' => [
        '{"user": {"name": "Jane", "roles": ["editor"]}, "id": 1}',
        '{"user": {"name": "John", "roles": ["admin"]}, "id": 1}',
        ['"$.user.name": expected "Jane", but got "John".', '"$.user.roles[0]": expected "editor", but got "admin".'],
      ],
      'keys that need brackets' => [
        '{"odd key": 1, "it\'s": 1, "7": 1}',
        '{"odd key": 2, "it\'s": 2, "7": 2}',
        ['"$[\'odd key\']": expected 1, but got 2.', '"$[\'it\\\'s\']": expected 1, but got 2.', '"$[\'7\']": expected 1, but got 2.'],
      ],
      'key with control characters' => ['{}', '{"a\\n\\u001b[31m": 1}', ['"$[\'a\\n\\033[31m\']": expected no value, but got 1.']],
      'key and value with DEL and C1 characters' => ['{}', '{"a\u007f\u009b": "é\u007f\u009b"}', ['"$[\'a\u007f\u009b\']": expected no value, but got "é\u007f\u009b".']],
      'integer beyond 64 bits in the response' => ['9223372036854775807', '9223372036854775808', ['"$": expected 9223372036854775807, but got 9.223372036854776e+18.']],
      'long value cut' => ['1', '"' . str_repeat('a', 300) . '"', ['"$": expected 1, but got "' . str_repeat('a', 196) . '....']],
    ];
  }

  /**
   * Tests comparing a part of a value.
   *
   * @param string $expected
   *   The expected JSON.
   * @param string $actual
   *   The actual JSON.
   * @param list<string> $expected_differences
   *   The differences.
   */
  #[DataProvider('dataProviderGetDifferencesOfSubset')]
  public function testGetDifferencesOfSubset(string $expected, string $actual, array $expected_differences): void {
    $this->assertSame($expected_differences, $this->testObject->jsonGetDifferences($this->testObject->jsonDecodeExpected($expected), $this->testObject->jsonDecodeLoose($actual), TRUE, '$.x'));
  }

  public static function dataProviderGetDifferencesOfSubset(): array {
    return [
      'extra keys ignored' => ['{"a": {"b": 1}}', '{"a": {"b": 1, "c": 2}, "d": 3}', []],
      'missing key' => ['{"a": {"b": 1}}', '{"a": {}}', ['"$.x.a.b": expected 1, but it is missing.']],
      'items in any order' => ['[3, 1]', '[1, 2, 3]', []],
      'partial item' => ['[{"sku": "A-1"}]', '[{"sku": "B-2"}, {"sku": "A-1", "price": 5}]', []],
      'missing item' => ['[{"sku": "A-1"}]', '[{"sku": "B-2"}]', ['"$.x": expected an item matching {"sku":"A-1"}, but got [{"sku":"B-2"}].']],
      'empty containers' => ['{"a": [], "b": {}}', '{"a": [1], "b": {"c": 1}}', []],
      'repeated item held once' => ['["a", "a"]', '["a", "b"]', ['"$.x": expected another item matching "a", but got ["a","b"].']],
      'repeated item held twice' => ['["a", "a"]', '["a", "b", "a"]', []],
      'placeholder gives way to a value' => ['["@string@", "a"]', '["a", "b"]', []],
      'placeholder with nothing left' => ['["@string@", "a"]', '["a", 1]', ['"$.x": expected another item matching "a", but got ["a",1].']],
      'array and object' => ['[]', '{}', ['"$.x": expected [], but got {}.']],
    ];
  }

  /**
   * Tests the placeholders.
   *
   * @param string $placeholder
   *   The placeholder, as written in JSON.
   * @param string $actual
   *   The actual JSON.
   * @param bool $expected
   *   Whether the placeholder matches.
   */
  #[DataProvider('dataProviderPlaceholders')]
  public function testPlaceholders(string $placeholder, string $actual, bool $expected): void {
    $differences = $this->testObject->jsonGetDifferences($this->testObject->jsonDecodeExpected($placeholder), $this->testObject->jsonDecodeLoose($actual));

    $this->assertSame($expected, $differences === []);
  }

  public static function dataProviderPlaceholders(): array {
    return [
      'any string' => ['"@any@"', '"x"', TRUE],
      'any null' => ['"@any@"', 'null', TRUE],
      'any object' => ['"@any@"', '{"a": 1}', TRUE],
      'string' => ['"@string@"', '""', TRUE],
      'string not number' => ['"@string@"', '1', FALSE],
      'integer' => ['"@integer@"', '-7', TRUE],
      'integer with zero fraction' => ['"@integer@"', '7.0', TRUE],
      'integer beyond 64 bits' => ['"@integer@"', '9223372036854775808', TRUE],
      'integer not decimal' => ['"@integer@"', '7.5', FALSE],
      'integer not numeric string' => ['"@integer@"', '"7"', FALSE],
      'number integer' => ['"@number@"', '7', TRUE],
      'number decimal' => ['"@number@"', '7.5', TRUE],
      'number not string' => ['"@number@"', '"7.5"', FALSE],
      'boolean' => ['"@boolean@"', 'false', TRUE],
      'boolean not null' => ['"@boolean@"', 'null', FALSE],
      'array' => ['"@array@"', '[]', TRUE],
      'array not object' => ['"@array@"', '{}', FALSE],
      'object' => ['"@object@"', '{}', TRUE],
      'object not array' => ['"@object@"', '[]', FALSE],
      'pattern' => ['"@pattern:/^\\\\d+$/@"', '"123"', TRUE],
      'pattern no match' => ['"@pattern:/^\\\\d+$/@"', '"12a"', FALSE],
      'pattern not number' => ['"@pattern:/^\\\\d+$/@"', '123', FALSE],
      'pattern with an at sign' => ['"@pattern:/^[a-z]+@example\\\\.com$/@"', '"jane@example.com"', TRUE],
      'text shaped as a placeholder' => ['"@pattern:/^@any@$/@"', '"@any@"', TRUE],
      'text around a placeholder is literal' => ['"id @any@"', '"id 5"', FALSE],
      'email is literal' => ['"jane@example.com"', '"jane@example.com"', TRUE],
    ];
  }

  /**
   * Tests decoding invalid expected JSON.
   *
   * @param string $content
   *   The expected JSON.
   * @param string $expected_message
   *   The exception message.
   */
  #[DataProvider('dataProviderDecodeExpectedThrows')]
  public function testDecodeExpectedThrows(string $content, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->jsonDecodeExpected($content);
  }

  public static function dataProviderDecodeExpectedThrows(): array {
    return [
      'invalid JSON' => ['{broken', 'The expected JSON is not valid JSON: Syntax error.'],
      'empty' => ['', 'The expected JSON is not valid JSON: Syntax error.'],
      'unknown placeholder' => ['{"a": [{"b": "@strng@"}]}', 'The JSON placeholder "@strng@" is unknown. Use "@any@", "@string@", "@integer@", "@number@", "@boolean@", "@array@", "@object@" or "@pattern:/regex/@".'],
      'placeholder in another case' => ['"@Any@"', 'The JSON placeholder "@Any@" is unknown.'],
      'pattern without an expression' => ['"@pattern@"', 'The JSON placeholder "@pattern@" is unknown.'],
      'pattern with an empty expression' => ['"@pattern:@"', 'The JSON placeholder "@pattern:@" is unknown.'],
      'type with an empty argument' => ['"@any:@"', 'The JSON placeholder "@any:@" is unknown.'],
      'integer beyond 64 bits' => ['{"id": 9223372036854775808}', 'The expected JSON holds an integer that is too large to compare exactly. Match it with "@integer@".'],
      'type with an argument' => ['"@string:5@"', 'The JSON placeholder "@string:5@" is unknown.'],
      'invalid pattern' => ['["@pattern:abc@"]', 'The regular expression "abc" is invalid.'],
    ];
  }

  /**
   * Tests getting a value with its JSON type.
   *
   * @param string $path
   *   The JSONPath expression.
   * @param string $expected
   *   The value as JSON.
   */
  #[DataProvider('dataProviderGetTypedValue')]
  public function testGetTypedValue(string $path, string $expected): void {
    $this->testObject->jsonSetContent(new PyStringNode(['{"empty": {}, "list": [], "items": [{"id": 1, "meta": {}}, {"id": 2}]}'], 1));

    $this->assertSame($expected, json_encode($this->testObject->jsonGetTypedValue($path)));
  }

  public static function dataProviderGetTypedValue(): array {
    return [
      'root' => ['$', '{"empty":{},"list":[],"items":[{"id":1,"meta":{}},{"id":2}]}'],
      'empty object' => ['$.empty', '{}'],
      'empty array' => ['$.list', '[]'],
      'nested' => ['$.items[0]', '{"id":1,"meta":{}}'],
      'filter' => ['$.items[?(@.id==2)]', '{"id":2}'],
      'recursive' => ['$..meta', '{}'],
    ];
  }

  /**
   * Tests that each comparison step fails when its expectation is broken.
   *
   * @param string $method
   *   The step method.
   * @param list<string> $arguments
   *   The arguments before the JSON.
   * @param string $json
   *   The JSON the step takes.
   * @param string $expected_message
   *   The exception message.
   */
  #[DataProvider('dataProviderComparisonStepsThrow')]
  public function testComparisonStepsThrow(string $method, array $arguments, string $json, string $expected_message): void {
    $this->testObject->jsonSetContent(new PyStringNode(['{"user": {"name": "John"}}'], 1));

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->{$method}(...[...$arguments, new PyStringNode([$json], 1)]);
  }

  public static function dataProviderComparisonStepsThrow(): array {
    $line = PHP_EOL . '- "$.user.name": expected "Jane", but got "John".';

    return [
      'response equals' => ['jsonAssertResponseEquals', [], '{"user": {"name": "Jane"}}', 'The response JSON differs from the expected JSON:' . $line],
      'response not equals' => ['jsonAssertResponseNotEquals', [], '{"user": {"name": "John"}}', 'The response JSON equals the given JSON, but it should not.'],
      'response contains' => ['jsonAssertResponseContains', [], '{"user": {"name": "Jane"}}', 'The response JSON does not contain the expected JSON:' . $line],
      'response not contains' => ['jsonAssertResponseNotContains', [], '{"user": {}}', 'The response JSON contains the given JSON, but it should not.'],
      'path equals' => ['jsonAssertPathEqualsJson', ['$.user'], '{"name": "Jane"}', 'The JSON path "$.user" differs from the expected JSON:' . $line],
      'path not equals' => ['jsonAssertPathNotEqualsJson', ['$.user'], '{"name": "John"}', 'The JSON path "$.user" equals the given JSON, but it should not.'],
      'path contains' => ['jsonAssertPathContainsJson', ['$.user'], '{"name": "Jane"}', 'The JSON path "$.user" does not contain the expected JSON:' . $line],
      'path not contains' => ['jsonAssertPathNotContainsJson', ['$.user'], '{}', 'The JSON path "$.user" contains the given JSON, but it should not.'],
      'missing path' => ['jsonAssertPathNotEqualsJson', ['$.missing'], '{}', 'The JSON path "$.missing" was not found.'],
    ];
  }

  /**
   * Tests that a saved value cannot name the document of a schema reference.
   *
   * @param string $schema
   *   The schema, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string|null $expected_reference
   *   The reference the failure names, or NULL when the schema is accepted.
   */
  #[DataProvider('dataProviderSchemaReference')]
  public function testSchemaReference(string $schema, string $value, ?string $expected_reference): void {
    $this->testObject->jsonSetContent(new PyStringNode(['{"id": 42}'], 1));
    $this->testObject->savedValueSet('value', $value);

    if ($expected_reference !== NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('The JSON schema refers to "%s" through a saved value. Write a reference to another document in the step.', $expected_reference));
    }

    $this->testObject->jsonAssertMatchesSchema(new PyStringNode([$this->testObject->savedValueSubstitute($schema)], 1));
    $this->addToAssertionCount(1);
  }

  public static function dataProviderSchemaReference(): \Iterator {
    yield 'value of a constraint' => ['{"properties": {"id": {"enum": [{{ value }}]}}}', '42', NULL];
    yield 'reference inside the schema' => ['{"definitions": {"id": {"enum": [{{ value }}]}}, "properties": {"id": {"$ref": "#/definitions/id"}}}', '42', NULL];
    yield 'member of an enum value' => ['{"properties": {"id": {"enum": [{"$ref": "{{ value }}"}, 42]}}}', 'abc', 'abc'];
    yield 'ID in an enum value' => ['{"definitions": {"a": {"enum": [{"id": "{{ value }}", "$ref": "#literal"}]}}}', 'abc', NULL];
    yield 'ID of a property named as a keyword' => ['{"properties": {"enum": {"id": "{{ value }}", "$ref": "#/definitions/a"}}, "definitions": {"a": {}}}', 'abc', 'abc'];
    yield 'member of a default value' => ['{"default": {"$ref": "{{ value }}"}}', 'abc', 'abc'];
    yield 'absolute ID of the schema' => ['{"$id": "{{ value }}"}', 'file:///etc/passwd', 'file:///etc/passwd'];
    yield 'ID that is a word' => ['{"default": {"id": "{{ value }}"}}', 'abc', NULL];
    yield 'relative ID above a reference' => ['{"$id": "{{ value }}", "properties": {"id": {"$ref": "#/definitions/a"}}, "definitions": {"a": {}}}', 'docs/a.json', 'docs/a.json'];
    yield 'property named as a keyword' => ['{"properties": {"enum": {"$ref": "{{ value }}"}}}', 'file:///etc/passwd', 'file:///etc/passwd'];
    yield 'escaped written reference' => ['{"definitions": {"other": {"$ref": "file:///app/a\u002ejson"}}, "title": "{{ value }}"}', 'abc', NULL];
    yield 'reference to a URL' => ['{"$ref": "{{ value }}"}', 'http://169.254.169.254/latest', 'http://169.254.169.254/latest'];
    yield 'part of a reference' => ['{"$ref": "file:///app/{{ value }}"}', 'a.json', 'file:///app/a.json'];
    yield 'reference added next to a value' => ['{"title": "{{ value }}"}', 'a", "$ref": "file:///etc/passwd', 'file:///etc/passwd'];
    yield 'escaped reference' => ['{"title": "{{ value }}"}', 'a", "\u0024ref": "file:///etc/passwd', 'file:///etc/passwd'];
  }

  /**
   * Tests which documents a document that the schema refers to can load.
   *
   * @param string $nested
   *   The reference inside the document, with '{TMP}' for its directory.
   * @param string $definitions
   *   The definitions of the schema, as JSON.
   * @param string|null $expected_message
   *   A part of the failure, or NULL when the schema loads.
   */
  #[DataProvider('dataProviderNestedSchemaReference')]
  public function testNestedSchemaReference(string $nested, string $definitions, ?string $expected_message): void {
    $this->writeFixture('second.json', '{"type": "integer"}');
    $this->writeFixture('first.json', (string) json_encode(['allOf' => [['$ref' => str_replace('{TMP}', static::$tmp, $nested)]]]));
    $this->testObject->jsonSetContent(new PyStringNode(['{"id": 42}'], 1));
    $schema = sprintf('{"definitions": %s, "properties": {"id": {"$ref": "file://%s/first.json"}}}', $definitions, static::$tmp);

    if ($expected_message !== NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage($expected_message);
    }

    $this->testObject->jsonAssertMatchesSchema(new PyStringNode([$schema], 1));
    $this->addToAssertionCount(1);
  }

  public static function dataProviderNestedSchemaReference(): \Iterator {
    yield 'same site' => ['file://{TMP}/second.json', '{}', NULL];
    yield 'relative' => ['second.json', '{}', NULL];
    yield 'another site' => ['http://schemas.test/a.json', '{}', 'The JSON schema loads "http://schemas.test/a.json" through another document, but names no document of that site itself.'];
    yield 'another scheme' => ['php://memory', '{}', 'The JSON schema loads "php://memory'];
  }

  /**
   * Tests the redirects of a document that the schema refers to.
   *
   * @param string $reference
   *   The URL in the schema.
   * @param array<string, \Symfony\Component\HttpClient\Response\MockResponse> $responses
   *   The responses, keyed by URL.
   * @param string|null $expected_message
   *   The failure, or NULL when the schema loads.
   */
  #[DataProvider('dataProviderSchemaDocumentRedirect')]
  public function testSchemaDocumentRedirect(string $reference, array $responses, ?string $expected_message): void {
    $this->testObject->jsonSetContent(new PyStringNode(['{"id": 42}'], 1));
    $this->testObject->responses = $responses;
    $message = NULL;

    try {
      $this->testObject->jsonAssertMatchesSchema(new PyStringNode([sprintf('{"$ref": "%s"}', $reference)], 1));
    }
    catch (\RuntimeException $exception) {
      $message = $exception->getMessage();
    }

    $this->assertSame($expected_message, $message);
    $this->assertSame(array_keys($responses), array_values(array_unique($this->testObject->requests)));
  }

  public static function dataProviderSchemaDocumentRedirect(): \Iterator {
    $url = 'https://schemas.test/a.json';
    $document = static fn(string $type = 'application/schema+json; charset=utf-8'): MockResponse => new MockResponse('{"type": "object"}', ['response_headers' => ['Content-Type: ' . $type]]);
    $redirect = static fn(string $location): MockResponse => new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: ' . $location]]);

    yield 'no redirect' => [$url, [$url => $document()], NULL];
    yield 'path' => [$url, [$url => $redirect('/b.json'), 'https://schemas.test/b.json' => $document()], NULL];
    yield 'default port' => [$url, [$url => $redirect('https://schemas.test:443/b.json'), 'https://schemas.test/b.json' => $document()], NULL];
    yield 'change to HTTPS' => ['http://schemas.test/a.json', ['http://schemas.test/a.json' => $redirect($url), $url => $document()], NULL];
    yield 'another site' => [$url, [$url => $redirect('https://other.test/b.json')], 'The JSON schema document "https://schemas.test/a.json" redirects to "https://other.test/b.json", but the schema names no document of that site itself. Add a reference to one to the schema, for example under "definitions".'];
    yield 'change to HTTP' => [$url, [$url => $redirect('http://schemas.test/b.json')], 'The JSON schema document "https://schemas.test/a.json" redirects to "http://schemas.test/b.json", but the schema names no document of that site itself. Add a reference to one to the schema, for example under "definitions".'];
    yield 'missing document' => [$url, [$url => new MockResponse('', ['http_code' => 404])], 'The JSON schema document "https://schemas.test/a.json" cannot be loaded: the server returned the status code 404.'];
    yield 'other media type' => [$url, [$url => $document('text/html')], 'Media type application/schema+json expected, but text/html given'];
  }

  public function testSchemaDocumentRedirectLoopFails(): void {
    $url = 'https://schemas.test/a.json';
    $this->testObject->jsonSetContent(new PyStringNode(['{"id": 42}'], 1));
    $this->testObject->responses = [$url => ['http_code' => 302, 'response_headers' => ['Location: ' . $url]]];

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The JSON schema document "https://schemas.test/a.json" was redirected more than 20 times.');

    $this->testObject->jsonAssertMatchesSchema(new PyStringNode([sprintf('{"$ref": "%s"}', $url)], 1));
  }

  /**
   * Tests that a schema with a relative ID can load local documents.
   *
   * @param string $schema
   *   The schema.
   * @param bool $expected
   *   Whether the retriever refuses a local document.
   */
  #[DataProvider('dataProviderSchemaIdAllowsLocalDocuments')]
  public function testSchemaIdAllowsLocalDocuments(string $schema, bool $expected): void {
    $file = $this->writeFixture('local.json', '{}');

    $this->assertSame($expected, $this->testObject->callRefusesSchemaDocument($schema, 'file://' . $file));
  }

  public static function dataProviderSchemaIdAllowsLocalDocuments(): \Iterator {
    yield 'relative ID' => ['{"$id": "schemas/a.json"}', FALSE];
    yield 'relative ID of an older draft' => ['{"id": "schemas/a.json"}', FALSE];
    yield 'absolute ID' => ['{"$id": "https://schemas.test/a.json"}', TRUE];
    yield 'fragment' => ['{"$id": "#a"}', TRUE];
    yield 'no ID' => ['{}', TRUE];
  }

  public function testPrintLastResponseEscapesControlCharacters(): void {
    $this->testObject->jsonSetContent(new PyStringNode(["{\"name\": \"a\u{9B}31mb\"}"], 1));

    $this->expectOutputString("{\n    \"name\": \"a 31mb\"\n}");

    $this->testObject->jsonPrintLastResponse();
  }

  /**
   * Tests the text a JSON scalar is saved as.
   *
   * @param string $path
   *   The JSON path.
   * @param string $expected
   *   The expected saved value.
   */
  #[DataProvider('dataProviderSaveValue')]
  public function testSaveValue(string $path, string $expected): void {
    $this->testObject->jsonSetContent(new PyStringNode([static::SAVED_JSON], 1));

    $this->testObject->jsonSaveValue($path, 'saved');

    $this->assertSame($expected, $this->testObject->savedValueSubstitute('{{ saved }}'));
  }

  public static function dataProviderSaveValue(): \Iterator {
    yield 'number' => ['$.id', '42'];
    yield 'integer outside the native range' => ['$.big_id', '9223372036854775809'];
    yield 'integer outside the native range in a list' => ['$.orders[0].id', '9223372036854775809'];
    yield 'filter on an integer outside the native range' => ['$.orders[?(@.id > 100)].ref', 'big'];
    yield 'integer a filter on itself selects' => ['$.orders[?(@.id > 100)].id', '9223372036854775809'];
    yield 'large float' => ['$.large', '1.0E+30'];
    yield 'boolean' => ['$.paid', 'true'];
    yield 'array item' => ['$.items[1]', '2'];
  }

  /**
   * Tests a large integer when another value looks like the same number.
   *
   * @param string $json
   *   The response JSON.
   * @param string $path
   *   The JSON path.
   * @param string $expected
   *   The expected saved value.
   */
  #[DataProvider('dataProviderSaveValueWithSimilarIntegers')]
  public function testSaveValueWithSimilarIntegers(string $json, string $path, string $expected): void {
    $this->testObject->jsonSetContent(new PyStringNode([$json], 1));

    $this->testObject->jsonSaveValue($path, 'saved');

    $this->assertSame($expected, $this->testObject->savedValueSubstitute('{{ saved }}'));
  }

  public static function dataProviderSaveValueWithSimilarIntegers(): \Iterator {
    $orders = '{"orders": [{"rank": 9223372036854775809, "id": 9223372036854775809}, {"rank": -9223372036854775809, "id": 9223372036854775810}]}';
    yield 'by position' => [$orders, '$.orders[1].id', '9223372036854775810'];
    yield 'by filter' => [$orders, '$.orders[?(@.rank > 0)].id', '9.2233720368548E+18'];
    yield 'question mark in a member name' => ['{"id?": 9223372036854775809, "other": 9223372036854775810}', "$['id?']", '9223372036854775809'];
    yield 'float beside a text with digits' => ['{"orders": [{"rank": 1, "id": 9223372036854775808.0}], "note": "9223372036854775809"}', '$.orders[?(@.rank > 0)].id', '9.2233720368548E+18'];
    yield 'float beside an integer' => ['{"orders": [{"rank": 1, "id": 9223372036854775808.0}], "other": 9223372036854775809}', '$.orders[?(@.rank > 0)].id', '9.2233720368548E+18'];
    yield 'integer beside a text with other digits' => ['{"orders": [{"rank": 1, "id": 9223372036854775809}], "note": "9223372036854775810"}', '$.orders[?(@.rank > 0)].id', '9223372036854775809'];
  }

  /**
   * Tests that a path without a scalar value fails.
   *
   * @param string $path
   *   The JSON path.
   * @param string $expected_message
   *   The expected failure message.
   */
  #[DataProvider('dataProviderSaveValueFails')]
  public function testSaveValueFails(string $path, string $expected_message): void {
    $this->testObject->jsonSetContent(new PyStringNode([static::SAVED_JSON], 1));

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->jsonSaveValue($path, 'saved');
  }

  public static function dataProviderSaveValueFails(): \Iterator {
    yield 'null' => ['$.note', 'The JSON path "$.note" is null, but a value is required.'];
    yield 'array' => ['$.items', 'The JSON path "$.items" resolves to an array or object'];
    yield 'missing' => ['$.missing', 'The JSON path "$.missing" was not found.'];
  }

}

/**
 * Test implementation of JsonTrait.
 */
class JsonTraitTestImplementation extends WebRawContext {

  use JsonTrait;

  /**
   * The responses to the requests for schema documents, keyed by URL.
   *
   * @var array<string, \Symfony\Component\HttpClient\Response\MockResponse|array<string, mixed>>
   */
  public array $responses = [];

  /**
   * The URLs of the requests for schema documents.
   *
   * @var array<int, string>
   */
  public array $requests = [];

  /**
   * Whether the retriever of a schema refuses to load a document.
   */
  public function callRefusesSchemaDocument(string $schema, string $uri): bool {
    try {
      $this->jsonCreateSchemaRetriever(json_decode($schema, TRUE))->retrieve($uri);
    }
    catch (\RuntimeException $exception) {
      if (!str_contains($exception->getMessage(), 'through another document')) {
        throw $exception;
      }

      return TRUE;
    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function httpBareClient(array $options = []): AbstractBrowser {
    return (new HttpClientFactory(new MockHttpClient(function (string $method, string $url): MockResponse {
      $this->requests[] = $url;
      $response = $this->responses[$url];

      return $response instanceof MockResponse ? $response : new MockResponse('', $response);
    })))->createBare($options);
  }

  /**
   * {@inheritdoc}
   */
  public function httpRestSession(): Session {
    return new Session(new BrowserKitDriver(new HttpBrowser(new MockHttpClient())));
  }

}
